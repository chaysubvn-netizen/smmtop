<?php

namespace App\View\Auth;

use App\Models\Site;
use Illuminate\Http\Request;

class AuthForgotPasswordViewDataBuilder
{
    public function build(?Site $site, Request $request): array
    {
        $siteName = $site?->site_name ?? config('app.name', 'Laravel');
        $logoUrl = $site?->logo ? asset($site->logo) : asset('frontend/template/frontend/images/logo.png');

        return [
            'site' => $site,
            'siteName' => $siteName,
            'seoTitle' => 'Quên mật khẩu' . ($site ? ' - ' . $siteName : ''),
            'logoUrl' => $logoUrl,
            'forgotConfig' => [
                'forgotUrl' => route('password.forgot.post'),
                'loginUrl' => route('login'),
                'csrfToken' => csrf_token(),
            ],
        ];
    }
}
