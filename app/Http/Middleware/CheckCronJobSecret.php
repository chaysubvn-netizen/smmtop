<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Site;

class CheckCronJobSecret
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $site = Site::getCurrentSite();
        $expectedSecret = (string) ($site?->cron_job_secret ?? '');

        if (!$site || $expectedSecret === '') {
            abort(404);
        }

        // Get secret from query parameter
        $secret = (string) $request->get('secret', '');

        // Check if secret matches using timing-safe comparison
        if ($secret === '' || !hash_equals($expectedSecret, $secret)) {
            // Return 404 instead of JSON error to hide cronjob endpoint
            abort(404);
        }

        return $next($request);
    }
}
