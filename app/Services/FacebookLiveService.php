<?php

namespace App\Services;

use App\Models\ProductItem;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookLiveService
{
    /**
     * Extract UID from a line string or username.
     * Examples:
     * - "100012345678|password|2fa" -> "100012345678"
     * - "100012345678" -> "100012345678"
     */
    public static function extractUid(?string $raw): ?string
    {
        if (empty($raw)) {
            return null;
        }

        $raw = trim($raw);
        $firstPart = explode('|', $raw)[0] ?? '';
        $firstPart = trim($firstPart);

        // Check if there is a numeric UID with at least 5 digits
        if (preg_match('/(\d{5,})/', $firstPart, $matches)) {
            return $matches[1];
        }

        return !empty($firstPart) ? $firstPart : null;
    }

    /**
     * Check if a Facebook UID is LIVE or DIE.
     * 
     * Logic:
     * GET https://graph.facebook.com/{uid}/picture?type=normal
     * Follow redirects:
     * - If redirected to URL containing "100x100" and HTTP status 200 => LIVE
     * - Otherwise => DIE
     */
    public static function checkUid(?string $uid): array
    {
        $cleanUid = self::extractUid($uid);
        if (!$cleanUid) {
            return [
                'uid' => $uid,
                'is_live' => false,
                'status' => 'die',
                'reason' => 'Không tìm thấy UID hợp lệ',
            ];
        }

        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
                ])
                ->withOptions([
                    'allow_redirects' => true,
                    'verify' => false,
                ])
                ->get("https://graph.facebook.com/{$cleanUid}/picture?type=normal");

            $effectiveUrl = (string) $response->effectiveUri();
            $isLive = $response->successful() && str_contains($effectiveUrl, '100x100');

            return [
                'uid' => $cleanUid,
                'is_live' => $isLive,
                'status' => $isLive ? 'live' : 'die',
                'url' => $effectiveUrl,
                'code' => $response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'uid' => $cleanUid,
                'is_live' => false,
                'status' => 'die',
                'reason' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check a specific ProductItem and update its status in DB.
     */
    public static function checkItem(ProductItem $item): array
    {
        $result = self::checkUid($item->username);
        $newStatus = $result['is_live'] ? 'live' : 'die';

        $item->update([
            'live_status' => $newStatus,
            'last_checked_at' => now(),
        ]);

        return [
            'item_id' => $item->id,
            'username' => $item->username,
            'status' => $newStatus,
        ];
    }
}

