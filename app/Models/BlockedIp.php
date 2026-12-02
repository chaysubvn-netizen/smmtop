<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\HasSiteScope;

class BlockedIp extends Model
{
    use HasFactory, HasSiteScope;

    protected $fillable = [
        'site_id',
        'ip_address',
        'attempts',
        'is_banned',
        'reason',
        'location',
        'device_info',
        'banned_at',
        'expires_at',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'is_banned' => 'boolean',
        'banned_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Check if IP is currently blocked
     */
    public static function isBlocked($ipAddress)
    {
        $cacheKey = "ip_blocked_status_{$ipAddress}";
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addMinutes(10), function() use ($ipAddress) {
            return self::where('ip_address', $ipAddress)
                ->where('is_banned', true)
                ->where(function ($query) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                })
                ->first();
        });
    }

    /**
     * Get client IP address
     */
    public static function getClientIp($request)
    {
        $ipAddresses = $request->server->all();

        // Check for various headers that might contain the real IP
        if (isset($ipAddresses['HTTP_CF_CONNECTING_IP'])) {
            // Cloudflare
            return $ipAddresses['HTTP_CF_CONNECTING_IP'];
        } elseif (isset($ipAddresses['HTTP_X_REAL_IP'])) {
            // Nginx proxy
            return $ipAddresses['HTTP_X_REAL_IP'];
        } elseif (isset($ipAddresses['HTTP_X_FORWARDED_FOR'])) {
            // Proxy
            $ips = explode(',', $ipAddresses['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }

        return $request->ip();
    }

    /**
     * Block an IP address or update if exists
     */
    public static function blockIp($ipAddress, $reason = null, $attempts = null, $expiresAt = null, $location = null, $deviceInfo = null)
    {
        $blocked = self::firstOrNew(['ip_address' => $ipAddress]);
        $blocked->is_banned = true;
        $blocked->banned_at = now();

        if ($reason !== null) {
            $blocked->reason = $reason;
        }

        if ($location !== null) {
            $blocked->location = $location;
        }

        if ($deviceInfo !== null) {
            $blocked->device_info = $deviceInfo;
        }

        if ($attempts !== null) {
            $blocked->attempts = $attempts;
        } else {
            $blocked->attempts = ($blocked->attempts ?? 0) + 1;
        }

        if ($expiresAt !== null) {
            $blocked->expires_at = $expiresAt;
        }

        $blocked->save();

        // Clear cache
        \Illuminate\Support\Facades\Cache::forget("ip_blocked_status_{$ipAddress}");

        return $blocked;
    }

    /**
     * Unblock an IP address
     */
    public static function unblockIp($ipAddress)
    {
        $result = self::where('ip_address', $ipAddress)->update([
            'is_banned' => false,
            'expires_at' => now(),
        ]);

        // Clear cache
        \Illuminate\Support\Facades\Cache::forget("ip_blocked_status_{$ipAddress}");

        return $result;
    }
}
