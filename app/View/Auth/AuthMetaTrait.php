<?php

namespace App\View\Auth;

trait AuthMetaTrait
{
    private function absoluteUrl(?string $path): string
    {
        if (empty($path)) {
            return app()->environment('local') ? asset('favicon.ico') : secure_asset('favicon.ico');
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $url = $path;
        } else {
            $url = app()->environment('local') ? asset($path) : secure_asset($path);
        }
        if (!app()->environment('local') && !str_starts_with($url, 'https://')) {
            $url = str_replace('http://', 'https://', $url);
        }
        return $url;
    }

    private function imageMimeType(?string $path): string
    {
        if (!$path) {
            return 'image/jpeg';
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return match ($ext) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };
    }
}
