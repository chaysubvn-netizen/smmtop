<?php

namespace App\Helpers;

class DeviceHelper
{
    /**
     * Get device information from request
     */
    public static function getDeviceInfo($request)
    {
        $userAgent = $request->userAgent();
        
        // Parse user agent to get device info
        $deviceInfo = [
            'browser' => 'Unknown',
            'os' => 'Unknown',
            'device_type' => 'desktop',
        ];

        if (preg_match('/MSIE|Trident/i', $userAgent)) {
            $deviceInfo['browser'] = 'Internet Explorer';
        } elseif (preg_match('/Edge/i', $userAgent)) {
            $deviceInfo['browser'] = 'Microsoft Edge';
        } elseif (preg_match('/Chrome/i', $userAgent)) {
            $deviceInfo['browser'] = 'Google Chrome';
        } elseif (preg_match('/Firefox/i', $userAgent)) {
            $deviceInfo['browser'] = 'Mozilla Firefox';
        } elseif (preg_match('/Safari/i', $userAgent)) {
            $deviceInfo['browser'] = 'Safari';
        } elseif (preg_match('/Opera/i', $userAgent)) {
            $deviceInfo['browser'] = 'Opera';
        }

        if (preg_match('/Windows/i', $userAgent)) {
            $deviceInfo['os'] = 'Windows';
        } elseif (preg_match('/Mac/i', $userAgent)) {
            $deviceInfo['os'] = 'macOS';
        } elseif (preg_match('/Linux/i', $userAgent)) {
            $deviceInfo['os'] = 'Linux';
        } elseif (preg_match('/Android/i', $userAgent)) {
            $deviceInfo['os'] = 'Android';
            $deviceInfo['device_type'] = 'mobile';
        } elseif (preg_match('/iPhone|iPad|iPod/i', $userAgent)) {
            $deviceInfo['os'] = 'iOS';
            $deviceInfo['device_type'] = preg_match('/iPad/i', $userAgent) ? 'tablet' : 'mobile';
        }

        return $deviceInfo;
    }
}

