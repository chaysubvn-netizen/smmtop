<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\BlockedIp;
use Symfony\Component\HttpFoundation\Response;

class CheckBlockedIp
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    /**
     * Routes that should be excluded from IP blocking check
     */
    protected $except = [
        'install*',
        'webhook/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Skip IP check for excluded routes
        foreach ($this->except as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);

        if ($blocked) {
            $reason = $blocked->reason ?? 'Đăng nhập thất bại quá nhiều lần';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'IP bị chặn',
                    'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: {$reason}",
                ], 403);
            }

            // Return 403 view with IP blocked message
            return response()->view('errors.403', [
                'errorMessage' => "Địa chỉ IP của bạn đã bị chặn. Lý do: {$reason}",
                'errorTitle' => 'IP bị chặn',
                'isIpBlocked' => true,
            ], 403);
        }

        return $next($request);
    }
}
