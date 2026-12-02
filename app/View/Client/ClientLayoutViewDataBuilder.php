<?php

namespace App\View\Client;

use App\Models\Currency;
use App\Models\Menu;
use App\Models\Site;
use Illuminate\Http\Request;

class ClientLayoutViewDataBuilder
{
    public function build(?Site $site, Request $request): array
    {
        $siteName = $site?->site_name ?: config('app.name', 'Laravel');

        $seoTitle = $site?->seo_title ?: $siteName;
        $siteDescription = $site?->site_description ?: '';
        $siteKeywords = $site?->site_keywords ?: '';
        $siteAuthor = $site?->site_author ?: '';

        $ogTitle = $site?->og_title ?: $siteName;
        $ogDescription = $site?->og_description ?: $siteDescription;
        $ogImageUrl = $site?->og_image ? asset($site->og_image) : '';
        $ogUrl = $request->url();

        $twitterCard = $site?->twitter_card ?: 'summary';
        $twitterTitle = $site?->twitter_title ?: $siteName;
        $twitterDescription = $site?->twitter_description ?: $siteDescription;
        $twitterImageUrl = $site?->twitter_image ? asset($site->twitter_image) : $ogImageUrl;

        $faviconUrl = $site?->favicon ? asset($site->favicon) : asset('favicon.ico');

        $customScriptHeader = $site?->custom_script_header ?: null;
        $customScriptBody = $site?->custom_script_body ?: null;
        $customScriptFooter = $site?->custom_script_footer ?: null;

        $modalNotificationEnabled = (bool)($site?->modal_notification_enabled ?? false);
        $modalNotificationHtml = $site?->modal_notification ?: null;

        $supportPopupEnabled = (bool)($site?->support_popup_enabled ?? false);
        $support = [
            'enabled' => false,
            'facebookUrl' => null,
            'zaloUrl' => null,
            'telegramUrl' => null,
        ];
        if ($supportPopupEnabled) {
            $facebook = $site?->admin_facebook ?: null;
            $zalo = $site?->admin_zalo ?: null;
            $telegram = $site?->admin_telegram ?: null;

            $support['facebookUrl'] = $facebook
                ? (str_starts_with($facebook, 'http') ? $facebook : ('https://facebook.com/' . ltrim($facebook, '/')))
                : null;
            $support['zaloUrl'] = $zalo ? ('https://zalo.me/' . preg_replace('/[^0-9]/', '', $zalo)) : null;
            $support['telegramUrl'] = $telegram ? ('https://t.me/' . ltrim($telegram, '@')) : null;
            $support['enabled'] = (bool)($support['facebookUrl'] || $support['zaloUrl'] || $support['telegramUrl']);
        }

        $auth = [
            'isAuthenticated' => auth()->check(),
            'user' => null,
            'userDisplayName' => null,
            'isAdmin' => false,
            'levelFrameImage' => null,
        ];
        if ($auth['isAuthenticated']) {
            $user = auth()->user();
            $auth['user'] = $user;
            $auth['userDisplayName'] = $user?->name ?: $user?->username;
            $auth['isAdmin'] = ($user?->role === 'admin');

            // Add level frame image
            $levelFrameMap = [
                'dong' => 'idol.webp',
                'bac' => 'sss.webp',
                'vang' => 'premium.webp',
                'bach_kim' => 'legacy.webp',
            ];
            $levelName = $user->level ?? 'dong';
            $imageName = $levelFrameMap[$levelName] ?? 'idol.webp';
            $auth['levelFrameImage'] = asset('frontend/package/' . $imageName);
            $auth['levelName'] = $levelName;
        }

        $languages = collect();
        $currentLanguage = null;
        $hasCurrencies = false;
        $currencyData = null;

        if ($auth['isAuthenticated']) {
            $hasCurrencies = Currency::getActive()->count() > 0;
            if ($hasCurrencies) {
                $currencies = Currency::getActive();
                $defaultCurrency = Currency::getDefault();
                $currencyData = [
                    'currencies' => $currencies,
                    'defaultCurrency' => $defaultCurrency,
                    'userBalance' => $auth['user']?->balance ?? 0,
                ];
            }
        }

        $currentLocale = 'en';

        return [
            'site' => $site,
            'siteName' => $siteName,
            'faviconUrl' => $faviconUrl,
            'seo' => [
                'title' => $seoTitle,
                'description' => $siteDescription,
                'keywords' => $siteKeywords,
                'author' => $siteAuthor,
            ],
            'og' => [
                'title' => $ogTitle,
                'description' => $ogDescription,
                'image' => $ogImageUrl,
                'url' => $ogUrl,
                'site_name' => $siteName,
                'type' => 'website',
            ],
            'twitter' => [
                'card' => $twitterCard,
                'title' => $twitterTitle,
                'description' => $twitterDescription,
                'image' => $twitterImageUrl,
            ],
            'customScriptHeader' => $customScriptHeader,
            'customScriptBody' => $customScriptBody,
            'customScriptFooter' => $customScriptFooter,
            'modalNotification' => [
                'enabled' => $modalNotificationEnabled && !empty($modalNotificationHtml),
                'html' => $modalNotificationHtml,
            ],
            'support' => $support,
            'authState' => $auth,
            'layoutLanguages' => $languages,
            'layoutCurrentLanguage' => $currentLanguage,
            'hasCurrencies' => $hasCurrencies,
            'currencyData' => $currencyData,
            'i18n' => [
                'currentLocale' => $currentLocale,
                'defaultLocale' => 'en',
                'hasLanguage' => false,
                'translations' => [],
            ],
            'routes' => [
                'account' => route('client.account'),
                'logout' => route('logout'),
                'login' => route('login'),
                'adminDashboard' => route('admin.dashboard'),
            ],
            'sidebarMenus' => [
                'topMain' => Menu::getByPosition(1),
                'bottomMain' => Menu::getByPosition(2),
                'topService' => Menu::getByPosition(3),
                'bottomService' => Menu::getByPosition(4),
            ],
        ];
    }
}

