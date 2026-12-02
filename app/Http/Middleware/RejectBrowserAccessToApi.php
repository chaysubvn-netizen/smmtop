<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đã tắt tính năng chặn trình duyệt truy cập API theo yêu cầu.
 */
class RejectBrowserAccessToApi
{
    public function handle(Request $request, Closure $next): Response
    {
        // $accept = $request->header('Accept', '');
        // if (str_contains(strtolower($accept), 'text/html')) {
        //     return response('', 404);
        // }

        return $next($request);
    }
}
