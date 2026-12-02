<?php

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (!function_exists('auto_trans')) {
    /**
     * Auto translate Vietnamese text to current locale
     * This function will automatically translate Vietnamese text if translation exists
     * Otherwise returns original text
     * 
     * @param string $text
     * @param string|null $locale
     * @return string
     */
    function auto_trans($text, $locale = null)
    {
        // Skip if empty or already contains translation key format
        if (empty($text) || strpos($text, 'trans_db(') !== false || strpos($text, '__(') !== false) {
            return $text;
        }

        $locale = $locale ?? app()->getLocale();
        
        // If locale is Vietnamese, return original
        if ($locale === 'vi') {
            return $text;
        }

        try {
            if (!Schema::hasTable('translations')) {
                return $text;
            }

            // Check if translation exists in database
            $cacheKey = "auto_trans_{$locale}_" . md5($text);
            $translation = Cache::remember($cacheKey, 3600, function () use ($text, $locale) {
                // First try exact match
                $exactMatch = Translation::where('value', $text)
                    ->where('locale', 'vi')
                    ->first();
                
                if ($exactMatch) {
                    // Get translation for target locale
                    $targetTranslation = Translation::where('key', $exactMatch->key)
                        ->where('locale', $locale)
                        ->value('value');
                    
                    if ($targetTranslation) {
                        return $targetTranslation;
                    }
                }

                // Try to find similar Vietnamese text (fuzzy match)
                $similar = Translation::where('locale', 'vi')
                    ->where('value', 'LIKE', '%' . mb_substr($text, 0, 10) . '%')
                    ->first();

                if ($similar) {
                    $targetTranslation = Translation::where('key', $similar->key)
                        ->where('locale', $locale)
                        ->value('value');
                    
                    if ($targetTranslation && $targetTranslation !== $text) {
                        return $targetTranslation;
                    }
                }

                return null;
            });

            return $translation ?: $text;
        } catch (\Exception $e) {
            return $text;
        }
    }
}

