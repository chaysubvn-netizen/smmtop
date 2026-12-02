<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Site;

class AdminApiAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $site = Site::getCurrentSite();
        if (!$site) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site not found.'
            ], 404);
        }

        $apiKey = (string) $request->header('X-Api-Key', '');
        $expectedKey = (string) ($site->admin_api_key ?? '');

        if ($apiKey === '' || $expectedKey === '' || !hash_equals($expectedKey, $apiKey)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid or missing API Key.'
            ], 401);
        }

        return $next($request);
    }
}
