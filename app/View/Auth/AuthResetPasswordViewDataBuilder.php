<?php

namespace App\View\Auth;

use App\Models\Site;
use Illuminate\Http\Request;

class AuthResetPasswordViewDataBuilder
{
    public function build(?Site $site, Request $request, string $token, ?string $email): array
    {
        $siteName = $site?->site_name ?? config('app.name', 'Laravel');
        $logoUrl = $site?->logo ? asset($site->logo) : asset('frontend/template/frontend/images/logo.png');

        return [
            'site' => $site,
            'siteName' => $siteName,
            'seoTitle' => 'Đặt lại mật khẩu' . ($site ? ' - ' . $siteName : ''),
            'token' => $token,
            'email' => $email ?? '',
            'logoUrl' => $logoUrl,
            'resetConfig' => [
                'resetUrl' => route('password.reset.post'),
                'loginUrl' => route('login'),
                'csrfToken' => csrf_token(),
            ],
        ];
    }
}
