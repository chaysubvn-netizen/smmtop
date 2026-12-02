<?php

namespace App\View\Errors;

use App\Models\Site;
use Illuminate\Http\Request;

class MaintenanceViewDataBuilder
{
    public function build(?Site $site, Request $request): array
    {
        $siteName = $site?->site_name ?? config('app.name', 'Laravel');
        $seoTitle = 'Bảo trì hệ thống' . ($site ? ' - ' . $siteName : '');
        $siteDescription = $site?->site_description ?? ($siteName . ' - Website đang bảo trì');
        $favicon = $site?->favicon ? asset($site->favicon) : asset('favicon.ico');
        $logoUrl = $site?->logo ? asset($site->logo) : asset('frontend/template/frontend/images/logo.png');

        $adminEmail = $site?->admin_email ?: null;
        $adminPhone = $site?->admin_phone ?: null;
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
            'logoUrl' => $logoUrl,
            'adminEmail' => $adminEmail,
            'adminPhone' => $adminPhone,
            'zaloUrl' => $zaloUrl,
            'telegramUrl' => $telegramUrl,
            'maintenanceConfig' => [
                'loginUrl' => route('maintenance.login'),
                'verify2faUrl' => route('maintenance.verify-2fa'),
                'dashboardUrl' => route('admin.dashboard'),
                'csrfToken' => csrf_token(),
            ],
        ];
    }
}
