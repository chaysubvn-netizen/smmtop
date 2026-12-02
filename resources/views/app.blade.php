@php
    $seoSite = \App\Models\Site::getCurrentSite();
    $siteName = $seoSite?->site_name ?: config('app.name', 'Laravel');
    $seoTitle = $seoSite?->seo_title ?: $siteName;
    $description = $seoSite?->site_description ?: '';
    $keywords = $seoSite?->site_keywords ?: '';
    $author = $seoSite?->site_author ?: $siteName;
    $favicon = $seoSite?->favicon ? asset($seoSite->favicon) : asset('favicon.ico');
    $ogTitle = $seoSite?->og_title ?: $seoTitle;
    $ogDescription = $seoSite?->og_description ?: $description;
    $ogImage = $seoSite?->og_image ? asset($seoSite->og_image) : '';
    $twitterTitle = $seoSite?->twitter_title ?: $ogTitle;
    $twitterDescription = $seoSite?->twitter_description ?: $ogDescription;
    $twitterImage = $seoSite?->twitter_image ? asset($seoSite->twitter_image) : $ogImage;
    // Google Translate is the only translation layer; keep a stable source language.
    $currentLocale = 'vi';
    $siteUrl = url('/');
    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'Organization',
                '@id' => $siteUrl . '#organization',
                'name' => $siteName,
                'url' => $siteUrl,
                'logo' => $ogImage ?: $favicon,
            ]),
            array_filter([
                '@type' => 'WebSite',
                '@id' => $siteUrl . '#website',
                'url' => $siteUrl,
                'name' => $siteName,
                'description' => $description,
                'publisher' => ['@id' => $siteUrl . '#organization'],
                'inLanguage' => $currentLocale,
            ]),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        html, body { top: 0 !important; }
        .goog-te-banner-frame,
        .goog-te-banner-frame.skiptranslate,
        iframe.goog-te-banner-frame,
        .VIpgJd-ZVi9od-ORHb-OEVmcd,
        .VIpgJd-ZVi9od-aZ2wEe-wOHMyf,
        .VIpgJd-ZVi9od-aZ2wEe-OiiCO,
        .goog-te-gadget,
        .goog-te-gadget-icon,
        .goog-te-balloon-frame,
        #goog-gt-tt {
            display: none !important;
            visibility: hidden !important;
            width: 0 !important;
            height: 0 !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        font.goog-text-highlight {
            background: transparent !important;
            box-shadow: none !important;
        }
    </style>
    <title inertia>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="keywords" content="{{ $keywords }}">
    <meta name="author" content="{{ $author }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ request()->url() }}">
    <link rel="icon" href="{{ $favicon }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ request()->url() }}">
    @if($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="{{ $seoSite?->twitter_card ?: 'summary_large_image' }}">
    <meta name="twitter:title" content="{{ $twitterTitle }}">
    <meta name="twitter:description" content="{{ $twitterDescription }}">
    @if($twitterImage)<meta name="twitter:image" content="{{ $twitterImage }}">@endif
    <script type="application/ld+json">
        {!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
    <script>window.__SITE_NAME__ = @json($siteName); window.__SEO_TITLE__ = @json($seoTitle); window.__INERTIA_VERSION__ = @json(\Inertia\Inertia::getVersion());</script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
    
    @php
        $isLandingOrPreview = request()->is('/') || request()->is('admin/system-settings/preview-auth*');
        $isServiceV1 = request()->is('service*') || request()->is('client/service*');
    @endphp
    @if($isLandingOrPreview || $isServiceV1)
        <!-- Bootstrap, Icons & Velzon Custom CSS for Landing, Preview & V1 Service Order Page -->
        <link href="/velzon/assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
        <link href="/velzon/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
        <link href="/velzon/assets/css/custom.min.css" rel="stylesheet" type="text/css" />
    @endif

    @vite('resources/js/app.js')
    @inertiaHead
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    
</head>
<body>
    @inertia

</body>
</html>
