<?php

namespace App\View\Landing;

use App\Models\LevelPriceDefault;
use App\Models\Site;
use Illuminate\Http\Request;

class LandingViewDataBuilder
{
    public function build(Site $site, Request $request, bool $includePlatforms = true): array
    {
        // Fetch default level prices once for all services (for performance)
        $defaultLevelPrices = LevelPriceDefault::getActiveDefaults();

        $siteName = $site->site_name ?: config('app.name', 'SMM Panel');

        $seoTitle = $site->seo_title ?: $siteName;
        $siteDescription = $site->site_description ?: '';
        $siteKeywords = $site->site_keywords ?: '';
        $siteAuthor = $site->site_author ?: '';

        $ogTitle = $site->og_title ?: $siteName;
        $ogDescription = $site->og_description ?: $siteDescription;
        $ogImageUrl = $site->og_image ? asset($site->og_image) : ($site->logo ? asset($site->logo) : asset('favicon.ico'));
        $ogUrl = $request->url();

        $twitterCard = $site->twitter_card ?: 'summary_large_image';
        $twitterTitle = $site->twitter_title ?: $siteName;
        $twitterDescription = $site->twitter_description ?: $siteDescription;
        $twitterImageUrl = $site->twitter_image ? asset($site->twitter_image) : $ogImageUrl;

        $logoUrl = $site->logo ? asset($site->logo) : asset('landing1/assets/img/logo.svg');
        $faviconUrl = $site->favicon ? asset($site->favicon) : ($site->logo ? asset($site->logo) : asset('favicon.ico'));

        $isAuthenticated = auth()->check();
        $user = $isAuthenticated ? auth()->user() : null;
        $userDisplayName = $user ? ($user->name ?: $user->username) : null;

        $currentLocale = 'en';

        return [
            // Core
            'site' => $site,
            'siteName' => $siteName,
            'i18n' => [
                'currentLocale' => $currentLocale,
                'defaultLocale' => 'en',
                'hasLanguage' => false,
                'translations' => [],
            ],

            // Assets
            'logoUrl' => $logoUrl,
            'faviconUrl' => $faviconUrl,

            // SEO / Social meta
            'seo' => [
                'title' => $seoTitle,
                'description' => $siteDescription,
                'keywords' => $siteKeywords,
                'author' => $siteAuthor,
                'canonical' => $ogUrl,
            ],
            'og' => [
                'type' => 'website',
                'url' => $ogUrl,
                'title' => $ogTitle,
                'description' => $ogDescription,
                'image' => $ogImageUrl,
                'site_name' => $siteName,
            ],
            'twitter' => [
                'card' => $twitterCard,
                'url' => $ogUrl,
                'title' => $twitterTitle,
                'description' => $twitterDescription,
                'image' => $twitterImageUrl,
            ],

            // Contact/social (site-fields-only)
            'contact' => [
                'email' => $site->admin_email ?: null,
                'phone' => $site->admin_phone ?: null,
            ],
            'social' => [
                'facebook' => $site->admin_facebook ?: null,
                'zalo' => $site->admin_zalo ?: null,
                'telegram' => $site->admin_telegram ?: null,
            ],

            // Auth state
            'auth' => [
                'isAuthenticated' => $isAuthenticated,
                'userDisplayName' => $userDisplayName,
            ],

            // Platforms & Services
            'platforms' => $includePlatforms ? \App\Models\Platform::where('is_active', true)
                ->orderedByDisplayOrder()
                ->with(['activeCategories' => function($query) {
                    $query->with(['activeServices' => function($q) {
                        $q->with('levelPrices')->limit(6); // Lấy tối đa 6 dịch vụ tiêu biểu để hiển thị trong grid
                    }]);
                }])
                ->get()
                ->map(function($platform) use ($defaultLevelPrices) {
                    return [
                        'id' => $platform->id,
                        'name' => $platform->name,
                        'icon' => $platform->icon,
                        'categories' => $platform->activeCategories->map(function($cat) use ($defaultLevelPrices) {
                            return [
                                'id' => $cat->id,
                                'name' => $cat->name,
                                'services' => $cat->activeServices->map(function($svc) use ($defaultLevelPrices) {
                                    return [
                                        'id' => $svc->id,
                                        'name' => $svc->name,
                                        'price' => $svc->getPriceByLevel('dong', $defaultLevelPrices),
                                    ];
                                })->toArray()
                            ];
                        })->toArray()
                    ];
                })->toArray() : [],

            // Routes (strings; blade only renders)
            'routes' => [
                'home' => url('/'),
                'login' => route('login'),
                'terms' => route('terms'),
                'register' => route('register'),
                'loginPost' => route('login.post'),
                'passwordForgot' => route('password.forgot'),
                'clientOrder' => route('client.statistics'),
                'clientAccount' => route('client.account'),
                'logout' => route('logout'),
                'loginVerify2fa' => route('login.verify-2fa'),
            ],
        ];
    }
}

