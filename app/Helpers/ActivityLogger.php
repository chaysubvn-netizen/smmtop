<?php

namespace App\Helpers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ActivityLogger
{
    /**
     * Detect device type from user agent
     */
    private static function detectDevice(?string $userAgent): string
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

    /**
     * Log activity
     */
    public static function log(string $activityType, ?string $description = null, array $metadata = [], $userId = null, ?Request $request = null): ?ActivityLog
    {
        $userId = $userId ?? Auth::id();

        if (!$userId) {
            // Nếu không có user ID, không log (trường hợp này không nên xảy ra)
            return null;
        }

        $request = $request ?? request();
        $userAgent = $request->userAgent();
        $ipAddress = $request->ip();

        // Throttling logic: Prevent spamming the same activity type from the same IP
        // Some activities should always be logged (login, security changes, etc.)
        $alwaysLog = ['login', 'logout', 'register', 'change_password', 'enable_2fa', 'disable_2fa', 'password_reset', 'set_payment_pin'];
        
        if (!in_array($activityType, $alwaysLog)) {
            $cacheKey = "activity_log_throttle_{$userId}_{$activityType}_{$ipAddress}";
            if (Cache::has($cacheKey)) {
                return null;
            }
            // Throttle for 1 minute for general activities
            Cache::put($cacheKey, true, now()->addMinutes(1));
        }

        return ActivityLog::create([
            'user_id' => $userId,
            'activity_type' => $activityType,
            'description' => $description,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'device' => self::detectDevice($userAgent),
            'metadata' => $metadata,
        ]);
    }

    /**
     * Log login activity
     */
    public static function logLogin($userId, ?Request $request = null, bool $with2FA = false): ActivityLog
    {
        $description = $with2FA
            ? 'Đăng nhập thành công với xác thực 2 yếu tố'
            : 'Đăng nhập thành công';

        return self::log('login', $description, ['with_2fa' => $with2FA], $userId, $request);
    }

    /**
     * Log logout activity
     */
    public static function logLogout($userId, ?Request $request = null): ActivityLog
    {
        return self::log('logout', 'Đăng xuất khỏi hệ thống', [], $userId, $request);
    }

    /**
     * Log register activity
     */
    public static function logRegister($userId, ?Request $request = null): ActivityLog
    {
        return self::log('register', 'Đăng ký tài khoản mới', [], $userId, $request);
    }

    /**
     * Log update info activity
     */
    public static function logUpdateInfo($userId, array $changes = [], ?Request $request = null): ActivityLog
    {
        $description = 'Cập nhật thông tin tài khoản';
        if (!empty($changes)) {
            $description .= ': ' . implode(', ', array_keys($changes));
        }

        return self::log('update_info', $description, ['changes' => $changes], $userId, $request);
    }

    /**
     * Log change password activity
     */
    public static function logChangePassword($userId, ?Request $request = null): ActivityLog
    {
        return self::log('change_password', 'Đổi mật khẩu thành công', [], $userId, $request);
    }

    /**
     * Log enable 2FA activity
     */
    public static function logEnable2FA($userId, ?Request $request = null): ActivityLog
    {
        return self::log('enable_2fa', 'Bật xác thực 2 yếu tố (Google Authenticator)', [], $userId, $request);
    }

    /**
     * Log disable 2FA activity
     */
    public static function logDisable2FA($userId, ?Request $request = null): ActivityLog
    {
        return self::log('disable_2fa', 'Tắt xác thực 2 yếu tố', [], $userId, $request);
    }

    /**
     * Log generate 2FA activity
     */
    public static function logGenerate2FA($userId, ?Request $request = null): ActivityLog
    {
        return self::log('generate_2fa', 'Tạo mã QR cho xác thực 2 yếu tố', [], $userId, $request);
    }

    /**
     * Log password reset activity
     */
    public static function logPasswordReset($userId, ?Request $request = null): ActivityLog
    {
        return self::log('password_reset', 'Đặt lại mật khẩu thành công', [], $userId, $request);
    }
}

