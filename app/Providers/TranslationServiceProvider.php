<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\TranslationServiceProvider as BaseTranslationServiceProvider;
use Illuminate\Support\Facades\Cache;
use App\Models\Translation;

class TranslationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Override Laravel's translation loader to include database translations
        $this->app['translator']->getLoader()->addNamespace('db', __DIR__ . '/../../resources/lang');

        // Add database translations to translator
        $this->loadTranslationsFromDatabase();
    }

    /**
     * Load translations from database
     */
    protected function loadTranslationsFromDatabase()
    {
        $locale = app()->getLocale();
        
        // Cache translations for 1 hour
        $translations = Cache::remember("translations_{$locale}", 3600, function () use ($locale) {
            return Translation::where('locale', $locale)
                ->pluck('value', 'key')
                ->toArray();
        });

        // Add translations to Laravel's translator
        foreach ($translations as $key => $value) {
            $this->app['translator']->addLines([
                $key => $value
            ], $locale, 'db');
        }
    }
}

