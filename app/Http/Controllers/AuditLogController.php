<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Display a paginated listing of system audit logs with filters.
     * Restricted strictly to administrators.
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Akses terbatas. Audit log sistem hanya dapat diakses oleh Administrator.');
        }

        $query = AuditLog::with('user:id,name,email,role')
            ->latest('id');

        // Filter by action keyword
        if ($action = $request->input('action')) {
            $query->where('action', 'like', "%{$action}%");
        }

        // Filter by auditable entity type
        if ($entity = $request->input('entity')) {
            $query->where('auditable_type', 'like', "%{$entity}%");
        }

        // Search actor name, email, IP address, or ID
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('auditable_id', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Date range filters
        if ($fromDate = $request->input('from_date')) {
            $query->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate = $request->input('to_date')) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $logs = $query->paginate(15)->withQueryString();

        // Aggregate stats for dashboard cards
        $stats = [
            'total_logs' => AuditLog::count(),
            'total_mutations_today' => AuditLog::whereDate('created_at', today())->count(),
            'unique_actors_count' => AuditLog::distinct('user_id')->count('user_id'),
            'critical_exceptions_count' => AuditLog::where('action', 'like', '%EXCEPTION%')->count(),
        ];

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'filters' => $request->only(['action', 'entity', 'search', 'from_date', 'to_date']),
            'stats' => $stats,
        ]);
    }
}
