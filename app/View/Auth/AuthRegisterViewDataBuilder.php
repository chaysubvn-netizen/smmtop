<?php

namespace App\View\Auth;

use App\Models\Site;
use Illuminate\Http\Request;

class AuthRegisterViewDataBuilder
{
    use AuthMetaTrait;

    public function build(?Site $site, Request $request, ?string $referralCode = null, $referrer = null): array
    {
        $siteName = $site?->site_name ?? config('app.name', 'Laravel');
        $seoTitle = 'Đăng ký' . ($site ? ' - ' . $siteName : '');
        $siteDescription = $site?->site_description ?? ($siteName . ' - Đăng ký tài khoản SMM Panel miễn phí, tăng tương tác mạng xã hội nhanh chóng và an toàn');
        $siteKeywords = $site?->site_keywords ?? 'SMM Panel, Social Media Marketing, Facebook, Instagram, YouTube, Đăng ký';
        $siteAuthor = $site?->site_author ?? $siteName;

        $ogTitle = 'Đăng ký - ' . $siteName;
        $ogDescription = $site?->og_description ?? $siteDescription;
        $ogImage = $this->absoluteUrl($site?->og_image ?? $site?->logo ?? 'favicon.ico');
        $ogImageType = $this->imageMimeType($site?->og_image ?? $site?->logo ?? null);
        $currentUrl = $request->url();

        $twitterCard = $site?->twitter_card ?? 'summary_large_image';
        $twitterTitle = 'Đăng ký - ' . $siteName;
        $twitterDescription = $site?->twitter_description ?? $siteDescription;
        $twitterImage = $site?->twitter_image ? $this->absoluteUrl($site->twitter_image) : $ogImage;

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
            'referralCode' => $referralCode,
            'referrer' => $referrer,
            'loginConfig' => [
                'loginUrl' => route('login.post'),
                'verify2faUrl' => route('login.verify-2fa'),
                'loginGoogleUrl' => route('login.google'),
                'csrfToken' => csrf_token(),
                'recaptchaEnabled' => $recaptchaEnabled,
                'recaptchaSiteKey' => $recaptchaSiteKey,
                'showGoogleLogin' => $showGoogleLogin,
                'googleClientId' => $showGoogleLogin ? $site->google_client_id : null,
                'verified' => false,
            ],
            'registerConfig' => [
                'registerUrl' => route('register.post'),
                'loginGoogleUrl' => route('login.google'),
                'csrfToken' => csrf_token(),
                'recaptchaEnabled' => $recaptchaEnabled,
                'recaptchaSiteKey' => $recaptchaSiteKey,
                'showGoogleLogin' => $showGoogleLogin,
                'googleClientId' => $showGoogleLogin ? $site->google_client_id : null,
            ],
        ];
    }
}
