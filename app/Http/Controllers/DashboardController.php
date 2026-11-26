<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $shipmentQuery = Shipment::query();
        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $shipmentQuery)->count();
        $inTransit = (clone $shipmentQuery)->where('current_status', 'IN_TRANSIT')->count();
        $delivered = (clone $shipmentQuery)->where('current_status', 'DELIVERED')->count();
        $delayed = (clone $shipmentQuery)->where('is_delayed', true)->count();

        // Exception count
        $exceptionQuery = ShipmentException::where('status', 'OPEN');
        if ($user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $openExceptions = $exceptionQuery->count();

        $delayRate = $totalShipments > 0 ? round(($delayed / $totalShipments) * 100, 1) : 0;
        $exceptionRate = $totalShipments > 0 ? round(($openExceptions / $totalShipments) * 100, 1) : 0;

        // Status Distribution
        $statusCounts = (clone $shipmentQuery)
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();

        $allStatuses = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];
        $statusDistribution = [];
        foreach ($allStatuses as $st) {
            $statusDistribution[$st] = (int) ($statusCounts[$st] ?? 0);
        }

        // Carrier Distribution
        $carrierCounts = (clone $shipmentQuery)
            ->join('carriers', 'shipments.carrier_id', '=', 'carriers.id')
            ->select('carriers.name', DB::raw('count(shipments.id) as count'))
            ->groupBy('carriers.name')
            ->orderByDesc('count')
            ->take(6)
            ->pluck('count', 'name')
            ->toArray();

        // Recent Shipments
        $recentShipmentsQuery = (clone $shipmentQuery)
            ->with(['carrier', 'originLocation', 'destinationLocation', 'trackingEvents.location', 'exceptions'])
            ->latest('id');

        $recentShipments = $user->isCustomer()
            ? $recentShipmentsQuery->take(10)->get()
            : $recentShipmentsQuery->take(5)->get();

        // Carrier Reliability Scorecard (Admin & Operator Visibility)
        $carrierScorecard = [];
        if (! $user->isCustomer()) {
            $carrierScorecard = Carrier::withCount([
                'shipments',
                'shipments as in_transit_count' => fn ($q) => $q->where('current_status', 'IN_TRANSIT'),
                'shipments as delivered_count' => fn ($q) => $q->where('current_status', 'DELIVERED'),
                'shipments as delayed_count' => fn ($q) => $q->where('is_delayed', true),
            ])
            ->where('is_active', true)
            ->orderByDesc('shipments_count')
            ->get()
            ->map(function ($carrier) {
                $total = (int) $carrier->shipments_count;
                $delayed = (int) $carrier->delayed_count;
                $onTime = max(0, $total - $delayed);
                $onTimeRate = $total > 0 ? round(($onTime / $total) * 100, 1) : 100.0;

                $tier = match (true) {
                    $total === 0 => ['label' => 'No Data', 'code' => 'TIER_ND', 'badge' => 'bg-slate-100 text-slate-700 border-slate-300'],
                    $onTimeRate >= 95.0 => ['label' => 'Tier A+ (Elite SLA)', 'code' => 'TIER_A_PLUS', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-300'],
                    $onTimeRate >= 80.0 => ['label' => 'Tier A (Reliable)', 'code' => 'TIER_A', 'badge' => 'bg-[#E6F4F1] text-[#0A3D32] border-[#0A3D32]/30'],
                    $onTimeRate >= 60.0 => ['label' => 'Tier B (Under Observation)', 'code' => 'TIER_B', 'badge' => 'bg-amber-100 text-amber-800 border-amber-300'],
                    default => ['label' => 'Tier C (High Risk)', 'code' => 'TIER_C', 'badge' => 'bg-rose-100 text-rose-800 border-rose-300'],
                };

                return [
                    'id' => $carrier->id,
                    'name' => $carrier->name,
                    'code' => $carrier->code,
                    'transport_mode' => $carrier->transport_mode,
                    'total_shipments' => $total,
                    'in_transit' => (int) $carrier->in_transit_count,
                    'delivered' => (int) $carrier->delivered_count,
                    'delayed' => $delayed,
                    'on_time_rate' => $onTimeRate,
                    'tier' => $tier,
                ];
            })
            ->values()
            ->toArray();
        }

        $stats = [
            'total_shipments' => $totalShipments,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'delayed' => $delayed,
            'open_exceptions' => $openExceptions,
            'delay_rate' => $delayRate,
            'exception_rate' => $exceptionRate,
            'active_carriers' => Carrier::active()->count(),
            'total_locations' => Location::count(),
            'total_users' => User::count(),
            'status_distribution' => $statusDistribution,
            'carrier_distribution' => $carrierCounts,
            'carrier_scorecard' => $carrierScorecard,
            'pending_exceptions' => ! $user->isCustomer() ? $this->exceptionService->getPendingActionQueue() : [],
            'locations_catalog' => ! $user->isCustomer() ? Location::orderBy('name')->get(['id', 'name', 'code', 'city', 'country', 'type', 'latitude', 'longitude']) : [],
            'recent_shipments' => $recentShipments,
            'recent_audits' => ! $user->isCustomer() ? AuditLog::with('user')->latest('id')->take(8)->get() : [],
            'synced_at' => now()->toIso8601String(),
        ];

        return Inertia::render('Dashboard/Index', [
            'stats' => $stats,
        ]);
    }
}
