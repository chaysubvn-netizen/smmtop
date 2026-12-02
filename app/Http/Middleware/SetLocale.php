<?php

namespace App\Http\Middleware;

use App\Models\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $fallback = Language::where('is_default', true)->where('is_active', true)->value('iso_code')
                ?? Language::where('is_active', true)->orderBy('order')->value('iso_code')
                ?? 'vi';
            $requested = (string) $request->session()->get('locale', $fallback);
            $locale = Language::where('iso_code', $requested)->where('is_active', true)->value('iso_code') ?? $fallback;
        } catch (\Throwable $e) {
            $locale = 'vi';
        }
        app()->setLocale($locale);
        session(['locale' => $locale]);

        return $next($request);
    }
}
