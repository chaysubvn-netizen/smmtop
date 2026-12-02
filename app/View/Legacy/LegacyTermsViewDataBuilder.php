<?php

namespace App\View\Legacy;

use App\Models\Site;
use Illuminate\Http\Request;

class LegacyTermsViewDataBuilder
{
    public function build(?Site $site, Request $request): array
    {
        $siteName = $site?->site_name ?? config('app.name', 'Laravel');
        $seoTitle = 'Điều khoản sử dụng - ' . $siteName;
        $siteDescription = 'Điều khoản sử dụng website ' . $siteName;
        $favicon = $site?->favicon ? asset($site->favicon) : asset('favicon.ico');
        $currentUrl = $request->url();
        $logoUrl = $site?->logo ? asset($site->logo) : null;
        $hasLogo = $site && $site->logo;
        $termsOfService = $site?->terms_of_service ?? null;

        $adminEmail = $site?->admin_email ?: null;
        $adminPhone = $site?->admin_phone ?: null;
        $facebookUrl = null;
        if (!empty($site?->admin_facebook)) {
            $facebookUrl = str_starts_with($site->admin_facebook, 'http') ? $site->admin_facebook : 'https://facebook.com/' . $site->admin_facebook;
        }
        $zaloUrl = null;
        if (!empty($site?->admin_zalo)) {
            $zaloUrl = 'https://zalo.me/' . preg_replace('/[^0-9]/', '', $site->admin_zalo);
        }
        $telegramUrl = null;
        if (!empty($site?->admin_telegram)) {
            $telegramUrl = 'https://t.me/' . str_replace('@', '', $site->admin_telegram);
        }

        return [
            'site' => $site,
            'siteName' => $siteName,
            'seoTitle' => $seoTitle,
            'siteDescription' => $siteDescription,
            'favicon' => $favicon,
            'currentUrl' => $currentUrl,
            'logoUrl' => $logoUrl,
            'hasLogo' => $hasLogo,
            'termsOfService' => $termsOfService,
            'adminEmail' => $adminEmail,
            'adminPhone' => $adminPhone,
            'facebookUrl' => $facebookUrl,
            'zaloUrl' => $zaloUrl,
            'telegramUrl' => $telegramUrl,
            'currentYear' => date('Y'),
            'hostName' => $request->getHost(),
        ];
    }
}
