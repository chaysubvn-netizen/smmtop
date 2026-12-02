<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Skip security headers for preview routes (they set their own permissive headers)
        if ($request->routeIs('admin.system-settings.preview-auth')) {
            return $response;
        }

        // Vite uses a WebSocket connection for HMR in the local environment.
        $connectSources = app()->environment('local')
            ? "'self' https: http: ws: wss:"
            : "'self' https: http:";

        // Content Security Policy
        $csp = "default-src 'self' https: http:; " .
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https: http:; " .
            "style-src 'self' 'unsafe-inline' https: http:; " .
            "font-src 'self' data: https: http:; " .
            "img-src 'self' data: https: http:; " .
            "connect-src {$connectSources}; " .
            "frame-src 'self' https: http:; " .
            "object-src 'none'; " .
            "base-uri 'self'; " .
            "form-action 'self'; " .
            "frame-ancestors 'self';";

        // Only upgrade to HTTPS if we're already on HTTPS
        if ($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https') {
            $csp .= " upgrade-insecure-requests;";
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        if (app()->environment('local')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=0');
        }

        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        // Only set CSP for HTML responses
        if ($response->headers->get('Content-Type') && str_contains($response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Content-Security-Policy', $csp);
        }

        return $response;
    }
}
