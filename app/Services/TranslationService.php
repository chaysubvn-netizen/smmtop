<?php

namespace App\Services;

use App\Models\Translation;
use App\Models\Language;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TranslationService
{
    /**
     * Auto translate text using Google Translate API (free version)
     * Note: This uses the unofficial Google Translate API, which may have limitations
     */
    public function translateText($text, $targetLocale, $sourceLocale = 'vi')
    {
        if (empty($text) || $targetLocale === $sourceLocale) {
            return $text;
        }

        try {
            // Use Google Translate API (free, unofficial)
            $url = 'https://translate.googleapis.com/translate_a/single';
            $response = Http::timeout(10)->get($url, [
                'client' => 'gtx',
                'sl' => $sourceLocale, // source language
                'tl' => $targetLocale, // target language
                'dt' => 't',
                'q' => $text,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data[0][0][0])) {
                    return $data[0][0][0];
                }
            }

            // Fallback: return original text if translation fails
            return $text;
        } catch (\Exception $e) {
            Log::error('Translation failed: ' . $e->getMessage());
            return $text;
        }
    }

    /**
     * Auto translate all existing translations to a new language
     */
    public function translateToNewLanguage($targetLocale, $sourceLocale = 'vi')
    {
        // Get all translations from source locale
        $sourceTranslations = Translation::where('locale', $sourceLocale)->get();

        $translated = 0;
        foreach ($sourceTranslations as $sourceTranslation) {
            // Check if translation already exists
            $exists = Translation::where('key', $sourceTranslation->key)
                ->where('locale', $targetLocale)
                ->exists();

            if (!$exists) {
                // Translate the text
                $translatedText = $this->translateText(
                    $sourceTranslation->value,
                    $targetLocale,
                    $sourceLocale
                );

                // Save translation
                Translation::create([
                    'key' => $sourceTranslation->key,
                    'locale' => $targetLocale,
                    'value' => $translatedText,
                    'group' => $sourceTranslation->group,
                ]);

                $translated++;
            }
        }

        // Clear cache
        Cache::forget("translations_{$targetLocale}");

        return $translated;
    }

    /**
     * Add or update a translation
     */
    public function setTranslation($key, $locale, $value, $group = 'common')
    {
        $translation = Translation::updateOrCreate(
            [
                'key' => $key,
                'locale' => $locale,
            ],
            [
                'value' => $value,
                'group' => $group,
            ]
        );

        // Clear cache
        Cache::forget("translations_{$locale}");

        return $translation;
    }

    /**
     * Get translation with caching
     */
    public function getTranslation($key, $locale = null, $default = null)
    {
        $locale = $locale ?? app()->getLocale();

        $cacheKey = "translation_{$locale}_{$key}";

        return Cache::remember($cacheKey, 3600, function () use ($key, $locale, $default) {
            return Translation::getTranslation($key, $locale, $default);
        });
    }

    /**
     * Initialize default translations for Vietnamese
     */
    public function initializeDefaultTranslations()
    {
        $defaultTranslations = [
            // Common
            ['key' => 'common.save', 'value' => 'Lưu', 'group' => 'common'],
            ['key' => 'common.cancel', 'value' => 'Hủy', 'group' => 'common'],
            ['key' => 'common.edit', 'value' => 'Sửa', 'group' => 'common'],
            ['key' => 'common.delete', 'value' => 'Xóa', 'group' => 'common'],
            ['key' => 'common.create', 'value' => 'Tạo', 'group' => 'common'],
            ['key' => 'common.update', 'value' => 'Cập nhật', 'group' => 'common'],
            ['key' => 'common.search', 'value' => 'Tìm kiếm', 'group' => 'common'],
            ['key' => 'common.success', 'value' => 'Thành công', 'group' => 'common'],
            ['key' => 'common.error', 'value' => 'Lỗi', 'group' => 'common'],

            // Menu
            ['key' => 'menu.dashboard', 'value' => 'Bảng điều khiển', 'group' => 'menu'],
            ['key' => 'menu.orders', 'value' => 'Đơn hàng', 'group' => 'menu'],
            ['key' => 'menu.services', 'value' => 'Dịch vụ', 'group' => 'menu'],
            ['key' => 'menu.profile', 'value' => 'Hồ sơ', 'group' => 'menu'],
            ['key' => 'menu.logout', 'value' => 'Đăng xuất', 'group' => 'menu'],
            ['key' => 'menu.group.admin', 'value' => 'Quản trị', 'group' => 'menu'],
            ['key' => 'menu.group.services', 'value' => 'Dịch vụ', 'group' => 'menu'],
            ['key' => 'menu.group.finance', 'value' => 'Tài chính', 'group' => 'menu'],
            ['key' => 'menu.group.settings', 'value' => 'Cấu hình', 'group' => 'menu'],
            ['key' => 'menu.group.support', 'value' => 'Hỗ trợ', 'group' => 'menu'],
            ['key' => 'menu.group.marketing', 'value' => 'Tiếp thị', 'group' => 'menu'],
            ['key' => 'menu.admin', 'value' => 'Quản trị viên', 'group' => 'menu'],
            ['key' => 'menu.order', 'value' => 'Đặt Hàng', 'group' => 'menu'],
            ['key' => 'menu.levels', 'value' => 'Cấp Bậc & Dịch Vụ', 'group' => 'menu'],
            ['key' => 'menu.service-update', 'value' => 'Cập Nhật Dịch Vụ', 'group' => 'menu'],
            ['key' => 'menu.order-history', 'value' => 'Lịch Sử Đơn Hàng', 'group' => 'menu'],
            ['key' => 'menu.refills', 'value' => 'Bảo Hành Dịch Vụ', 'group' => 'menu'],
            ['key' => 'menu.deposit', 'value' => 'Nạp Tiền', 'group' => 'menu'],
            ['key' => 'menu.cashflow', 'value' => 'Biến Động Số Dư', 'group' => 'menu'],
            ['key' => 'menu.account', 'value' => 'Tài Khoản', 'group' => 'menu'],
            ['key' => 'menu.support', 'value' => 'Hỗ Trợ', 'group' => 'menu'],
            ['key' => 'menu.affiliate', 'value' => 'Tiếp thị liên kết', 'group' => 'menu'],
        ];

        foreach ($defaultTranslations as $trans) {
            Translation::updateOrCreate(
                [
                    'key' => $trans['key'],
                    'locale' => 'vi',
                ],
                [
                    'value' => $trans['value'],
                    'group' => $trans['group'],
                ]
            );
        }
    }
}

