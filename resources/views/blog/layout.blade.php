@php
    $blogSite = \App\Models\Site::getCurrentSite();
    $blogSiteName = $blogSite?->site_name ?: config('app.name', 'SMM Panel');
    $blogLogo = $blogSite?->logo ? asset($blogSite->logo) : asset('landing1/assets/img/logo.svg');
    $blogFavicon = $blogSite?->favicon ? asset($blogSite->favicon) : asset('favicon.ico');
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Blog - '.$blogSiteName)</title>
    <meta name="description" content="@yield('description', $blogSite?->site_description ?? '')">
    <link rel="icon" href="{{ $blogFavicon }}">
    <link rel="stylesheet" href="{{ asset('css/client-blog.css') }}?v={{ filemtime(public_path('css/client-blog.css')) }}">
    @stack('head')
</head>
<body>
<header class="blog-nav">
    <div class="blog-shell nav-inner">
        <a href="{{ route('landing') }}" class="blog-brand"><img src="{{ $blogLogo }}" alt="{{ $blogSiteName }}"></a>
        <nav>
            <a href="{{ route('landing') }}">Trang chủ</a>
            <a href="{{ route('landing') }}#services">Dịch vụ</a>
            <a href="{{ route('blog.index') }}" class="active">Blog</a>
            <a href="{{ route('landing') }}#faq">FAQ</a>
        </nav>
        <div class="nav-actions">
            @auth
                <a class="nav-login" href="{{ route('client.statistics') }}">Bảng điều khiển</a>
                <a class="landing-button" href="{{ route('client.order') }}">Đặt dịch vụ <span>→</span></a>
            @else
                <a class="nav-login" href="{{ route('login') }}">Đăng nhập</a>
                <a class="landing-button" href="{{ route('register') }}">Đăng ký <span>→</span></a>
            @endauth
        </div>
    </div>
</header>
<main>@yield('content')</main>
<footer class="blog-footer">
    <div class="blog-shell footer-grid">
        <div class="footer-about"><img src="{{ $blogLogo }}" alt="{{ $blogSiteName }}"><p>Nền tảng dịch vụ SMM dành cho cá nhân, doanh nghiệp, agency và reseller.</p></div>
        <div><b>Khám phá</b><a href="{{ route('landing') }}#services">Dịch vụ</a><a href="{{ route('blog.index') }}">Blog</a></div>
        <div><b>Hỗ trợ</b><a href="{{ route('landing') }}#faq">FAQ</a><a href="{{ route('terms') }}">Điều khoản</a></div>
        <div><b>Tài khoản</b><a href="{{ route('login') }}">Đăng nhập</a><a href="{{ route('register') }}">Đăng ký</a></div>
    </div>
    <div class="blog-shell copyright">© {{ date('Y') }} {{ $blogSiteName }}. All rights reserved.</div>
</footer>
</body>
</html>