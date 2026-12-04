<?php

namespace App\Http\Middleware;

use App\Models\SystemSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Handle an incoming request.
     * Redirects visitors to /maintenance if APP_MAINTENANCE is set to true or DB setting is active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isMaintenance = filter_var(config('app.maintenance_enabled', env('APP_MAINTENANCE', false)), FILTER_VALIDATE_BOOLEAN)
            || filter_var(SystemSetting::get('maintenance_mode', false), FILTER_VALIDATE_BOOLEAN);

        if ($request->is('maintenance')) {
            $request->attributes->set('maintenanceActive', $isMaintenance);

            return $next($request);
        }

        if ($isMaintenance) {
            // Bypass health check, build assets, and favicon
            if ($request->is('up') || $request->is('build/*') || $request->is('favicon.svg')) {
                return $next($request);
            }

            // Allow authenticated system administrators to continue accessing for testing
            if (auth()->check() && auth()->user()->role === 'admin') {
                return $next($request);
            }

            // Return structured 503 response for API requests
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'maintenance',
                    'message' => 'Delixie platform is currently undergoing scheduled maintenance. Please check back shortly.',
                    'retry_after' => 300,
                ], 503);
            }

            return redirect()->route('maintenance');
        }

        return $next($request);
    }
}
