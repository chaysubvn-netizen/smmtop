<?php

namespace App\Http\Middleware;

use App\Helpers\SecurityHelper;
use App\Models\ActivityLog;
use App\Models\BlockedIp;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if IP is blocked FIRST (before tracking new attempts)
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            abort(404);
        }

        // Track attempt ngay từ đầu - mọi request đến /admin đều được track
        // Đây là logic mới: bắt đầu tính số lần ngay khi có ai đó truy cập /admin
        $result = SecurityHelper::checkAndRecordAttempt($request, 'admin_panel');
        if ($result['blocked']) {
            abort(404);
        }

        // Kiểm tra user đã đăng nhập chưa
        if (!Auth::check()) {
            // Đã track attempt ở trên, chỉ redirect
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để truy cập trang quản trị.');
        }

        $user = Auth::user();
        $site = \App\Models\Site::getCurrentSite();

        // Kiểm tra site và user tồn tại, có role hợp lệ và thuộc đúng site hiện tại (chống leo thang từ Child Panel sang Main Site)
        if (!$site || !$user || !isset($user->role)) {
            abort(404);
        }

        if ((int) $user->site_id !== (int) $site->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            Log::warning('Cross-site admin access attempt blocked', [
                'user_id' => $user->id,
                'user_site_id' => $user->site_id,
                'target_site_id' => $site->id,
                'ip' => $ipAddress,
                'url' => $request->fullUrl(),
            ]);

            abort(404);
        }

        // Kiểm tra role admin
        if ($user->role !== 'admin') {
            abort(404);
        }

        // Check if admin account is banned
        if ($user->is_banned) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(404);
        }

        // Enhanced session security for admin
        $this->enforceAdminSessionSecurity($request, $user);

        // Log admin access
        $this->logAdminAccess($request, $user);

        // Reset attempts on successful admin access (chỉ khi admin hợp lệ truy cập thành công)
        SecurityHelper::resetAttempts($request, 'admin_panel');

        return $next($request);
    }

    /**
     * Enforce enhanced session security for admin
     */
    private function enforceAdminSessionSecurity(Request $request, $user): void
    {
        $currentIp = BlockedIp::getClientIp($request);
        $storedIp = $request->session()->get('admin_ip_address');
        $storedSiteId = $request->session()->get('admin_site_id');
        $site = \App\Models\Site::getCurrentSite();
        $adminSingleIp = $site ? $site->admin_single_ip : true;

        if ($site && $storedSiteId && (int) $storedSiteId !== (int) $site->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(404);
        }

        // IP binding: if IP changed, require re-authentication (only if setting enabled)
        if ($adminSingleIp && $storedIp && $storedIp !== $currentIp) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            \Log::warning('Admin IP changed', [
                'user_id' => $user->id,
                'old_ip' => $storedIp,
                'new_ip' => $currentIp,
                'url' => $request->fullUrl()
            ]);

            abort(404);
        }

        // Store current IP & Site ID
        if (!$storedIp) {
            $request->session()->put('admin_ip_address', $currentIp);
        }
        if ($site && !$storedSiteId) {
            $request->session()->put('admin_site_id', $site->id);
        }

        $adminSessionTimeout = 525600;
        $lastActivity = $request->session()->get('admin_last_activity');
        $now = time();

        if ($lastActivity && ($now - $lastActivity) > ($adminSessionTimeout * 60)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(404);
        }

        $request->session()->put('admin_last_activity', $now);

        $lastRegeneration = $request->session()->get('admin_last_regeneration', 0);
        if (($now - $lastRegeneration) > (5 * 60)) {
            $request->session()->regenerate();
            $request->session()->put('admin_last_regeneration', $now);
            $request->session()->put('admin_ip_address', $currentIp);
        }
    }

    /**
     * Log admin access for audit trail
     */
    private function logAdminAccess(Request $request, $user): void
    {
        try {
            \App\Helpers\ActivityLogger::log(
                'admin_access',
                'Truy cập Admin Panel: ' . $request->path(),
                [],
                $user->id,
                $request
            );
        } catch (\Exception $e) {
            \Log::error('Failed to log admin access', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Detect device type from user agent
     */
    private function detectDevice(?string $userAgent): string
    {
        if (!$userAgent) {
            return 'Unknown';
        }

        $userAgent = strtolower($userAgent);

        // Mobile devices
        if (preg_match('/(android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini|mobile|windows phone)/i', $userAgent)) {
            if (preg_match('/(ipad|tablet|playbook|silk)|(android(?!.*mobile))/i', $userAgent)) {
                return 'Tablet';
            }
            return 'Mobile';
        }

        // Desktop
        if (preg_match('/(windows|macintosh|linux|ubuntu|fedora|debian)/i', $userAgent)) {
            return 'Desktop';
        }

        return 'Unknown';
    }
}
