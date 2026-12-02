<?php

namespace App\Helpers;

use App\Models\BlockedIp;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SecurityHelper
{
    /**
     * Check and record failed attempt, block IP if exceeds limit
     * 
     * @param Request $request
     * @param string $type Type of attempt: login, api_key, 2fa, otp, deposit, password_reset, api_whitelist, admin_panel, maintenance_login
     * @param int|null $userId User ID if applicable
     * @return array ['blocked' => bool, 'message' => string, 'attempts' => int, 'max_attempts' => int]
     */
    public static function checkAndRecordAttempt(Request $request, string $type, ?int $userId = null): array
    {
        $site = Site::getCurrentSite();
        if (!$site) {
            return ['blocked' => false, 'message' => '', 'attempts' => 0, 'max_attempts' => 0];
        }

        $ipAddress = BlockedIp::getClientIp($request);
        $userAgent = $request->userAgent() ?? 'Unknown';
        
        // Check if IP is already blocked
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            return [
                'blocked' => true,
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật'),
                'attempts' => $blocked->attempts ?? 0,
                'max_attempts' => 0
            ];
        }

        // Get max attempts from site settings
        $maxAttempts = self::getMaxAttempts($site, $type);
        if ($maxAttempts <= 0) {
            return ['blocked' => false, 'message' => '', 'attempts' => 0, 'max_attempts' => $maxAttempts];
        }

        // Get cache key
        $cacheKey = "security_attempts_{$type}_{$ipAddress}";
        if ($userId) {
            $cacheKey .= "_{$userId}";
        }

        // Get current attempts from cache
        $attempts = Cache::get($cacheKey, 0);
        $attempts++;

        // Store in cache for 15 minutes
        Cache::put($cacheKey, $attempts, now()->addMinutes(15));

        // Check if exceeds limit
        if ($attempts >= $maxAttempts) {
            // Get location and device info ONLY when blocking
            $location = self::getIpLocation($ipAddress);
            $deviceInfo = self::getDeviceInfo($request);

            // Block IP
            $reason = self::getReasonMessage($type);
            $expiresAt = now()->addMinutes(15); // Block for 15 minutes
            
            BlockedIp::blockIp($ipAddress, $reason, $attempts, $expiresAt, $location, $deviceInfo);

            // Clear cache
            Cache::forget($cacheKey);

            return [
                'blocked' => true,
                'message' => "Địa chỉ IP của bạn đã bị chặn do {$reason}. IP sẽ được mở khóa sau 15 phút.",
                'attempts' => $attempts,
                'max_attempts' => $maxAttempts
            ];
        }

        return [
            'blocked' => false,
            'message' => '',
            'attempts' => $attempts,
            'max_attempts' => $maxAttempts,
            'remaining' => $maxAttempts - $attempts
        ];
    }

    /**
     * Reset attempts for IP
     */
    public static function resetAttempts(Request $request, string $type, ?int $userId = null): void
    {
        $ipAddress = BlockedIp::getClientIp($request);
        $cacheKey = "security_attempts_{$type}_{$ipAddress}";
        if ($userId) {
            $cacheKey .= "_{$userId}";
        }
        Cache::forget($cacheKey);
    }

    /**
     * Get max attempts for type
     */
    private static function getMaxAttempts(Site $site, string $type): int
    {
        return match($type) {
            'login' => $site->max_login_attempts_ip ?? 20,
            'api_key' => $site->max_api_key_attempts_ip ?? 20,
            '2fa' => $site->max_2fa_attempts_ip ?? 10,
            'otp' => $site->max_otp_attempts_ip ?? 10,
            'deposit' => $site->max_deposit_attempts_ip ?? 10,
            'password_reset' => $site->max_password_reset_attempts_ip ?? 10,
            'api_whitelist' => $site->max_api_whitelist_attempts_ip ?? 10,
            'admin_panel' => $site->max_admin_panel_attempts_ip ?? 5,
            'maintenance_login' => $site->max_maintenance_login_attempts_ip ?? 10,
            default => 10
        };
    }

    /**
     * Get reason message for type
     */
    private static function getReasonMessage(string $type): string
    {
        return match($type) {
            'login' => 'Đăng nhập sai mật khẩu quá nhiều lần',
            'api_key' => 'API KEY sai quá nhiều lần',
            '2fa' => 'Nhập sai 2FA quá nhiều lần',
            'otp' => 'Nhập sai OTP quá nhiều lần',
            'deposit' => 'Tạo hóa đơn nạp tiền quá nhiều lần',
            'password_reset' => 'Yêu cầu khôi phục mật khẩu quá nhiều lần',
            'api_whitelist' => 'Yêu cầu API không nằm trong Whitelist quá nhiều lần',
            'admin_panel' => 'Truy cập trái phép Admin Panel quá nhiều lần',
            'maintenance_login' => 'Đăng nhập bảo trì sai quá nhiều lần',
            default => 'Vi phạm bảo mật'
        };
    }

    /**
     * Get IP location using free API
     */
    private static function getIpLocation(string $ipAddress): ?string
    {
        // Skip local IPs
        if (in_array($ipAddress, ['127.0.0.1', '::1', 'localhost'])) {
            return 'Local';
        }

        try {
            // Try ip-api.com (free, no key required)
            $response = @file_get_contents("http://ip-api.com/json/{$ipAddress}?fields=status,country,regionName,city,isp");
            if ($response) {
                $data = json_decode($response, true);
                if (isset($data['status']) && $data['status'] === 'success') {
                    $parts = [];
                    if (!empty($data['city'])) $parts[] = $data['city'];
                    if (!empty($data['regionName'])) $parts[] = $data['regionName'];
                    if (!empty($data['country'])) $parts[] = $data['country'];
                    if (!empty($data['isp'])) $parts[] = '(' . $data['isp'] . ')';
                    
                    return !empty($parts) ? implode(', ', $parts) : 'Unknown';
                }
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        return 'Unknown';
    }

    /**
     * Get device info from request
     */
    private static function getDeviceInfo(Request $request): ?string
    {
        $userAgent = $request->userAgent() ?? 'Unknown';
        
        // Parse user agent to get device info
        $deviceInfo = [];
        
        // Browser
        if (preg_match('/(Chrome|Firefox|Safari|Edge|Opera|MSIE|Trident)\/([0-9.]+)/i', $userAgent, $matches)) {
            $deviceInfo[] = $matches[1] . ' ' . $matches[2];
        }
        
        // OS
        if (preg_match('/(Windows|Mac|Linux|Android|iOS|iPhone|iPad)/i', $userAgent, $matches)) {
            $deviceInfo[] = $matches[1];
        }
        
        // Mobile
        if (preg_match('/(Mobile|Tablet)/i', $userAgent)) {
            $deviceInfo[] = 'Mobile';
        }
        
        return !empty($deviceInfo) ? implode(' | ', $deviceInfo) : $userAgent;
    }

    /**
     * Check account login attempts (for account blocking, not IP)
     */
    public static function checkAccountAttempts(int $userId, Site $site): array
    {
        $maxAttempts = $site->max_login_attempts_account ?? 100000000;
        if ($maxAttempts <= 0) {
            return ['blocked' => false, 'attempts' => 0];
        }

        $cacheKey = "security_account_attempts_{$userId}";
        $attempts = Cache::get($cacheKey, 0);
        $attempts++;

        Cache::put($cacheKey, $attempts, now()->addMinutes(15));

        if ($attempts >= $maxAttempts) {
            // Ban the account permanently by setting is_banned = true
            try {
                $user = User::find($userId);
                if ($user && !$user->is_banned) {
                    $user->is_banned = true;
                    $user->save();
                }
            } catch (\Exception $e) {
                // Silent fail - log error if needed
            }

            // Clear cache
            Cache::forget($cacheKey);

            return [
                'blocked' => true,
                'attempts' => $attempts,
                'message' => 'Tài khoản của bạn đã bị khóa do đăng nhập sai quá nhiều lần. Vui lòng liên hệ admin để được hỗ trợ.'
            ];
        }

        return [
            'blocked' => false,
            'attempts' => $attempts,
            'remaining' => $maxAttempts - $attempts
        ];
    }

    /**
     * Reset account attempts
     */
    public static function resetAccountAttempts(int $userId): void
    {
        $cacheKey = "security_account_attempts_{$userId}";
        Cache::forget($cacheKey);
    }
}

