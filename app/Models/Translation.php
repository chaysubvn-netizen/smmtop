<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'locale',
        'value',
        'group',
    ];

    /**
     * Get translation by key and locale
     */
    public static function getTranslation($key, $locale = null, $default = null)
    {
        $locale = $locale ?? app()->getLocale();
        
        $translation = static::where('key', $key)
            ->where('locale', $locale)
            ->first();

        if ($translation) {
            return $translation->value;
        }

        // Try to get from default locale if not found
        $defaultLocale = config('app.fallback_locale', 'vi');
        if ($locale !== $defaultLocale) {
            $translation = static::where('key', $key)
                ->where('locale', $defaultLocale)
                ->first();
            
            if ($translation) {
                return $translation->value;
            }
        }

        return $default ?? $key;
    }

    /**
     * Get all translations for a locale
     */
    public static function getTranslationsByLocale($locale)
    {
        return static::where('locale', $locale)
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * Get all translations by group
     */
    public static function getTranslationsByGroup($group, $locale = null)
    {
        $locale = $locale ?? app()->getLocale();
        
        return static::where('group', $group)
            ->where('locale', $locale)
            ->pluck('value', 'key')
            ->toArray();
    }
}
