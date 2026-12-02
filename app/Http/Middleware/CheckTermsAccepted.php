<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckTermsAccepted
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            
            // Check if user has accepted terms (only if site requires it)
            $site = \App\Models\Site::getCurrentSite();
            $requiresTerms = $site ? $site->terms_acceptance_required : true;
            
            if ($requiresTerms && !$user->terms_accepted_at) {
                // Allow access to terms page and accept terms route
                if ($request->routeIs('terms') || $request->routeIs('terms.accept') || $request->routeIs('logout')) {
                    return $next($request);
                }
                
                // Redirect to terms page
                return redirect()->route('terms')->with('must_accept', true);
            }
        }

        return $next($request);
    }
}
