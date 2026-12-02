<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Site;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\View\Errors\MaintenanceViewDataBuilder;

class CheckMaintenance
{
    /**
     * Routes that should be excluded from maintenance check
     */
    protected $except = [
        'install*',
        'webhook/*',
        'admin/*', // Admin routes (already protected by admin middleware)
        'api/*', // API routes
        'maintenance/login', // Maintenance login route
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip maintenance check for excluded routes first (install, webhook, api, maintenance/login, maintenance/verify-2fa)
        // These are public routes that should always be accessible
        foreach ($this->except as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        // Get site settings
        $site = Site::getCurrentSite();

        // Check if maintenance mode is enabled
        if ($site && $site->maintenance_enabled) {
            // Check if user is authenticated and is admin
            // Note: This middleware runs in append (after session middleware)
            // So Auth::check() will work properly

            $isAdmin = false;

            // Check if user is authenticated and is admin
            if (Auth::check()) {
                $user = Auth::user();
                if ($user && isset($user->role) && $user->role === 'admin') {
                    $isAdmin = true;
                }
            }

            // If user is admin, allow access
            if ($isAdmin) {
                return $next($request);
            }

            // For all other users (including admin not logged in, or regular users)
            // Show maintenance page
            $data = (new MaintenanceViewDataBuilder())->build($site, $request);
            return response()->view('errors.maintenance', $data, 503);
        }

        return $next($request);
    }
}

