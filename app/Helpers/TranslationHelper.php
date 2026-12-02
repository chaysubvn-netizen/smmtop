<?php

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;

if (!function_exists('trans_db')) {
    /**
     * Get translation from database (with fallback to Laravel's trans)
     * 
     * @param string $key
     * @param array $replace
     * @param string|null $locale
     * @return string
     */
    function trans_db($key, $replace = [], $locale = null)
    {
        $locale = $locale ?? app()->getLocale();
        
        // Try to get from database first
        try {
            if (\Schema::hasTable('translations')) {
                $cacheKey = "translation_{$locale}_{$key}";
                $translation = Cache::remember($cacheKey, 3600, function () use ($key, $locale) {
                    $trans = Translation::where('key', $key)
                        ->where('locale', $locale)
                        ->value('value');
                    
                    // If not found, try to get from Vietnamese and auto-translate
                    if (!$trans && $locale !== 'vi') {
                        $viTrans = Translation::where('key', $key)
                            ->where('locale', 'vi')
                            ->value('value');
                        
                        if ($viTrans) {
                            // Auto translate using service
                            try {
                                $translationService = app(\App\Services\TranslationService::class);
                                $trans = $translationService->translateText($viTrans, $locale, 'vi');
                                
                                // Save the translation for future use
                                if ($trans && $trans !== $viTrans) {
                                    Translation::updateOrCreate(
                                        ['key' => $key, 'locale' => $locale],
                                        ['value' => $trans, 'group' => Translation::where('key', $key)->where('locale', 'vi')->value('group')]
                                    );
                                }
                            } catch (\Exception $e) {
                                // If auto-translate fails, return Vietnamese text
                                $trans = $viTrans;
                            }
                        }
                    }
                    
                    return $trans;
                });

                if ($translation) {
                    // Replace placeholders if any
                    foreach ($replace as $search => $value) {
                        $translation = str_replace(':' . $search, $value, $translation);
                    }
                    return $translation;
                }
            }
        } catch (\Exception $e) {
            // Fallback to Laravel's translation
        }

        // Fallback: return key if no translation found
        return $key;
    }
}

// Override Laravel's __() helper to check database first
if (!function_exists('__')) {
    function __($key = null, $replace = [], $locale = null)
    {
        if (is_null($key)) {
            return $key;
        }

        return trans_db($key, $replace, $locale);
    }
}

