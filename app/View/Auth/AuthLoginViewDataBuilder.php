<?php

namespace App\View\Auth;

use App\Models\Site;
use Illuminate\Http\Request;

class AuthLoginViewDataBuilder
{
    use AuthMetaTrait;

    public function build(?Site $site, Request $request): array
    {
        $siteName = $site?->site_name ?? config('app.name', 'Laravel');
        $seoTitle = 'Đăng nhập Tài khoản - ' . $siteName;
        $siteDescription = $site?->site_description ?? ($siteName . ' - Đăng nhập vào hệ thống SMM Panel chất lượng cao');
        $siteKeywords = $site?->site_keywords ?? 'SMM Panel, Social Media Marketing, Facebook, Instagram, YouTube, Đăng nhập';
        $siteAuthor = $site?->site_author ?? $siteName;

        $ogTitle = 'Đăng nhập Tài khoản - ' . $siteName;
        $ogDescription = $site?->og_description ?? $siteDescription;
        $ogImage = $this->absoluteUrl($site?->og_image ?? $site?->logo ?? 'favicon.ico');
        $ogImageType = $this->imageMimeType($site?->og_image ?? $site?->logo ?? null);
        $currentUrl = $request->url();

        $twitterCard = $site?->twitter_card ?? 'summary_large_image';
        $twitterTitle = 'Đăng nhập Tài khoản - ' . $siteName;
        $twitterDescription = $site?->twitter_description ?? $siteDescription;
        $twitterImage = $site?->twitter_image
            ? $this->absoluteUrl($site->twitter_image)
            : $ogImage;

        $favicon = $this->absoluteUrl($site?->favicon ?? 'favicon.ico');
        $logoUrl = $site?->logo ? asset($site->logo) : asset('frontend/template/frontend/images/logo.png');

        $showGoogleLogin = $site
            && ($site->google_login_enabled == 1 || $site->google_login_enabled === true)
            && !empty(trim($site->google_client_id ?? ''));
        $showZaloLogin = $site
            && ($site->zalo_login_enabled == 1 || $site->zalo_login_enabled === true)
            && !empty(trim($site->zalo_app_id ?? ''));
        $recaptchaEnabled = $site && $site->recaptcha_enabled && !empty($site->recaptcha_site_key);
        $recaptchaSiteKey = $recaptchaEnabled ? $site->recaptcha_site_key : null;

        $verified = $request->session()->get('verified', false);

        return [
            'site' => $site,
            'siteName' => $siteName,
            'seoTitle' => $seoTitle,
            'siteDescription' => $siteDescription,
            'siteKeywords' => $siteKeywords,
            'siteAuthor' => $siteAuthor,
            'currentUrl' => $currentUrl,
            'ogTitle' => $ogTitle,
            'ogDescription' => $ogDescription,
            'ogImage' => $ogImage,
            'ogImageType' => $ogImageType,
            'twitterCard' => $twitterCard,
            'twitterTitle' => $twitterTitle,
            'twitterDescription' => $twitterDescription,
            'twitterImage' => $twitterImage,
            'favicon' => $favicon,
            'logoUrl' => $logoUrl,
            'showGoogleLogin' => $showGoogleLogin,
            'showZaloLogin' => $showZaloLogin,
            'recaptchaEnabled' => $recaptchaEnabled,
            'recaptchaSiteKey' => $recaptchaSiteKey,
            'googleClientId' => $showGoogleLogin ? $site->google_client_id : null,
            'verified' => $verified,
            'registerConfig' => [
                'registerUrl' => route('register.post'),
                'loginGoogleUrl' => route('login.google'),
                'csrfToken' => csrf_token(),
                'recaptchaEnabled' => $recaptchaEnabled,
                'recaptchaSiteKey' => $recaptchaSiteKey,
                'showGoogleLogin' => $showGoogleLogin,
                'googleClientId' => $showGoogleLogin ? $site->google_client_id : null,
            ],
            'loginConfig' => [
                'loginUrl' => route('login.post'),
                'verify2faUrl' => route('login.verify-2fa'),
                'loginGoogleUrl' => route('login.google'),
                'csrfToken' => csrf_token(),
                'recaptchaEnabled' => $recaptchaEnabled,
                'recaptchaSiteKey' => $recaptchaSiteKey,
                'showGoogleLogin' => $showGoogleLogin,
                'googleClientId' => $showGoogleLogin ? $site->google_client_id : null,
                'verified' => $verified,
            ],
        ];
    }

}
