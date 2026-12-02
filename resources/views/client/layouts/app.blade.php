<!DOCTYPE html>
<html lang="vi" translate="no">

<head>
    <title>@yield('title', $seo['title'] ?? $siteName)</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <meta name="googlebot" content="notranslate">
    <link rel="icon" href="{{ $faviconUrl ?? asset('favicon.ico') }}" type="image/png" sizes="16x16">
    <meta name="description" content="@yield('description', $seo['description'] ?? '')">
    <meta name="keywords" content="@yield('keywords', $seo['keywords'] ?? '')">
    <meta name="author" content="@yield('author', $seo['author'] ?? '')">
    <meta property="og:title" content="@yield('og_title', $og['title'] ?? $siteName)">
    <meta property="og:description" content="@yield('og_description', $og['description'] ?? '')">
    <meta property="og:image" content="@yield('og_image', $og['image'] ?? '')">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ $og['url'] ?? url()->current() }}">
    <meta property="og:site_name" content="{{ $og['site_name'] ?? $siteName }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="{{ $twitter['card'] ?? 'summary' }}">
    <meta name="twitter:title" content="{{ $twitter['title'] ?? $siteName }}">
    <meta name="twitter:description" content="{{ $twitter['description'] ?? '' }}">
    @if(!empty($twitter['image']))
        <meta name="twitter:image" content="{{ $twitter['image'] }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">

    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style.css') }}" id="main-style-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style-preset.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/custom.css') }}?t={{ time() }}">

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    <script>
        window.jQuery || document.write('<script src="https://code.jquery.com/jquery-3.6.0.min.js"><\/script>');
        window.$ = window.jQuery;
    </script>
    <link
        href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@300..700&amp;family=Fredoka:wght@300..700&amp;family=Space+Grotesk:wght@300..700&amp;display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/inter/inter.css') }}" id="main-font-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/tabler-icons.min.css') }}">

    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/phosphor/duotone/style.css') }}"
        media="print" onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/feather.css') }}" media="print"
        onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/fontawesome.css') }}" media="print"
        onload="this.media='all'">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/material.css') }}" media="print"
        onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css"
        media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css"
        media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simple-notify@1.0.4/dist/simple-notify.css" media="print"
        onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" media="print"
        onload="this.media='all'">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" media="print"
        onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/phosphor/duotone/style.css') }}">
        <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/feather.css') }}">
        <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/fontawesome.css') }}">
        <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/material.css') }}">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
          <link rel="stylesheet" href="https://cdn.hassbase.com/plugins/font-awesome/5.15.4/css/all.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/11.7.12/sweetalert2.min.css">

        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>    
    </noscript>

    <link rel="stylesheet" href="{{ asset('css/client-layout.css') }}?v={{ time() }}">

    @vite('resources/css/app.css')

    <link rel="stylesheet" href="{{ asset('css/quyetcoder2k3-toast.css') }}?v={{ time() }}">

    @if(request()->routeIs('client.order'))
        <link rel="stylesheet" href="{{ asset('css/client-new-order.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.orders'))
        <link rel="stylesheet" href="{{ asset('css/admin-orders.css') }}?v={{ time() }}">
        <link rel="stylesheet" href="{{ asset('css/client-orders.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.affiliate'))
        <link rel="stylesheet" href="{{ asset('css/client-affiliate.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.deposit.index') || request()->routeIs('client.deposit.show'))
        <link rel="stylesheet" href="{{ asset('css/client-deposit.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.child-panel.create'))
        <link rel="stylesheet" href="{{ asset('css/client-child-panel-create.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.child-panel.index'))
        <link rel="stylesheet" href="{{ asset('css/client-child-panel.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.api.index') || request()->routeIs('api.documentation'))
        <link rel="stylesheet" href="{{ asset('css/client-api.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.account'))
        <link rel="stylesheet" href="{{ asset('css/client-account.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.refills'))
        <link rel="stylesheet" href="{{ asset('css/client-refills.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.products.index'))
        <link rel="stylesheet" href="{{ asset('css/client-products.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.statistics'))
        <link rel="stylesheet" href="{{ asset('css/client-statistics.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.levels'))
        <link rel="stylesheet" href="{{ asset('css/client-levels.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('terms'))
        <link rel="stylesheet" href="{{ asset('css/client-terms.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('blog.*'))
        <link rel="stylesheet" href="{{ asset('css/client-blog.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.tickets.create'))
        <link rel="stylesheet" href="{{ asset('css/client-tickets.css') }}?v={{ time() }}">
    @endif
    @if(request()->routeIs('client.tickets.show'))
        <link rel="stylesheet" href="{{ asset('css/client-tickets.css') }}?v={{ time() }}">
        <link rel="stylesheet" href="{{ asset('css/client-tickets-show.css') }}?v={{ time() }}">
    @endif
    @if($modalNotification['enabled'])
        <link rel="stylesheet" href="{{ asset('css/client-layout/notification-modal.css') }}?v={{ time() }}">
    @endif

    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/custom-quyetcoder2k3.css?t=' . time()) }}">

    @stack('styles')


  
    @if($customScriptHeader)
        {!! $customScriptHeader !!}
    @endif
</head>

<body data-pc-theme="light" data-bs-theme="light" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-layout="tab" data-pc-direction="ltr"
    data-pc-theme_contrast="" @if(request()->routeIs('client.order')) class="page-client-order"
    @endif>
    @if($customScriptBody)
        {!! $customScriptBody !!}
    @endif
     <!-- Preloader -->
    <div id="pagePreloader" style="position:fixed;inset:0;z-index:99999;background:rgba(var(--bs-body-bg-rgb,255,255,255),0.7);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;transition:opacity .3s ease;">
      <span class="antd-spin"><i></i><i></i><i></i><i></i></span>
    </div>

    <style>
      .antd-spin {
        display: inline-block;
        width: 32px;
        height: 32px;
        position: relative;
        animation: antdSpinRotate 1.2s linear infinite;
      }

      .antd-spin i {
        position: absolute;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--bs-primary, #5955D1);
        opacity: .3;
        animation: antdSpinDot 1s ease-in-out infinite;
      }

      .antd-spin i:nth-child(1) {
        top: 0;
        left: 50%;
        margin-left: -5px;
        animation-delay: 0s;
      }

      .antd-spin i:nth-child(2) {
        right: 0;
        top: 50%;
        margin-top: -5px;
        animation-delay: .4s;
      }

      .antd-spin i:nth-child(3) {
        bottom: 0;
        left: 50%;
        margin-left: -5px;
        animation-delay: .8s;
      }

      .antd-spin i:nth-child(4) {
        left: 0;
        top: 50%;
        margin-top: -5px;
        animation-delay: 1.2s;
      }

      @keyframes antdSpinRotate {
        to {
          transform: rotate(360deg);
        }
      }

      @keyframes antdSpinDot {

        0%,
        100% {
          opacity: .3;
          transform: scale(.6);
        }

        50% {
          opacity: 1;
          transform: scale(1);
        }
      }
    </style>
   <div class="page-layout"></div>
    @include('client.layouts.menu')

    <header class="pc-header">
        <div class="header-wrapper">
            <div class="me-auto pc-mob-drp">
                <ul class="list-unstyled">
                    <li class="pc-h-item pc-sidebar-collapse">
                        <a href="#" class="pc-head-link ms-0" id="sidebar-hide">
                            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                                aria-hidden="true" role="img"
                                class="iconify iconify--custom minimal__iconify__root css-18oi841" width="1em"
                                height="1em" viewBox="0 0 24 24">
                                <path fill="currentColor" opacity="0.4"
                                    d="M15.7798 4.5H5.2202C4.27169 4.5 3.5 5.06057 3.5 5.75042C3.5 6.43943 4.27169 7 5.2202 7H15.7798C16.7283 7 17.5 6.43943 17.5 5.75042C17.5 5.06054 16.7283 4.5 15.7798 4.5Z">
                                </path>
                                <path fill="currentColor"
                                    d="M18.7798 10.75H8.2202C7.27169 10.75 6.5 11.3106 6.5 12.0004C6.5 12.6894 7.27169 13.25 8.2202 13.25H18.7798C19.7283 13.25 20.5 12.6894 20.5 12.0004C20.5 11.3105 19.7283 10.75 18.7798 10.75Z">
                                </path>
                                <path fill="currentColor"
                                    d="M15.7798 17H5.2202C4.27169 17 3.5 17.5606 3.5 18.2504C3.5 18.9394 4.27169 19.5 5.2202 19.5H15.7798C16.7283 19.5 17.5 18.9394 17.5 18.2504C17.5 17.5606 16.7283 17 15.7798 17Z">
                                </path>
                            </svg>
                        </a>
                    </li>
                    <li class="pc-h-item pc-sidebar-popup">
                        <a href="#" class="pc-head-link ms-0" id="mobile-collapse">
                            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                                aria-hidden="true" role="img"
                                class="iconify iconify--custom minimal__iconify__root css-18oi841" width="1em"
                                height="1em" viewBox="0 0 24 24">
                                <path fill="currentColor" opacity="0.4"
                                    d="M15.7798 4.5H5.2202C4.27169 4.5 3.5 5.06057 3.5 5.75042C3.5 6.43943 4.27169 7 5.2202 7H15.7798C16.7283 7 17.5 6.43943 17.5 5.75042C17.5 5.06054 16.7283 4.5 15.7798 4.5Z">
                                </path>
                                <path fill="currentColor"
                                    d="M18.7798 10.75H8.2202C7.27169 10.75 6.5 11.3106 6.5 12.0004C6.5 12.6894 7.27169 13.25 8.2202 13.25H18.7798C19.7283 13.25 20.5 12.6894 20.5 12.0004C20.5 11.3105 19.7283 10.75 18.7798 10.75Z">
                                </path>
                                <path fill="currentColor"
                                    d="M15.7798 17H5.2202C4.27169 17 3.5 17.5606 3.5 18.2504C3.5 18.9394 4.27169 19.5 5.2202 19.5H15.7798C16.7283 19.5 17.5 18.9394 17.5 18.2504C17.5 17.5606 16.7283 17 15.7798 17Z">
                                </path>
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="ms-auto">
                <ul class="list-unstyled">
                    @if($authState['isAuthenticated'])
                        @if($layoutLanguages->isNotEmpty())
                            <li class="dropdown pc-h-item">
                                <a class="pc-head-link dropdown-toggle" href="#" data-bs-toggle="dropdown"
                                    id="language-selector-btn">
                                    <i class="ti ti-world"></i>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end pc-h-dropdown" style="min-width: 200px;">
                                    <div class="dropdown-header">
                                        <h6 class="mb-0">Chọn ngôn ngữ</h6>
                                    </div>
                                    <div class="dropdown-body">
                                        @foreach($layoutLanguages as $language)
                                            <a href="#"
                                                class="dropdown-item language-item {{ ($layoutCurrentLanguage && $layoutCurrentLanguage->id == $language->id) ? 'active' : '' }}"
                                                data-iso="{{ $language->iso_code }}">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="ti ti-world"></i>
                                                    <span>{{ $language->name }}</span>
                                                    @if($language->is_default)
                                                        <small class="text-muted ms-auto">(Mặc định)</small>
                                                    @endif
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </li>
                        @endif
                        @if($hasCurrencies)
                            <li class="dropdown pc-h-item">
                                <a class="pc-head-link" href="#" id="currency-selector-btn">
                                    <i class="ti ti-currency-dollar"></i>
                                </a>
                            </li>
                        @endif
                    @endif
                    <li class="dropdown pc-h-item header-user-profile" style="overflow: visible !important;">
                        <a class="pc-head-link dropdown-toggle arrow-none me-0 d-flex align-items-center justify-content-center"
                            data-bs-toggle="dropdown" href="#" role="button" aria-haspopup="false"
                            data-bs-auto-close="outside" aria-expanded="false"
                            style="width: 45px; height: 45px; padding: 0; position: relative; overflow: visible !important;">
                            @if($authState['levelFrameImage'])
                                <img src="{{ $authState['levelFrameImage'] }}" alt="frame" class="user-level-frame-header"
                                    style="width: {{ ($authState['levelName'] ?? '') == 'bach_kim' ? '50px' : '62px' }}; height: {{ ($authState['levelName'] ?? '') == 'bach_kim' ? '50px' : '62px' }}; position: absolute; z-index: 2; pointer-events: none; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: none;">
                            @endif
                            <img src="{{ (auth()->user() && auth()->user()->avatar) ? asset(auth()->user()->avatar) : asset("images/avt.png") }}"
                                alt="user-image" class="user-avtar"
                                style="width: 36px; height: 36px; border-radius: 50%; position: relative; z-index: 1; box-shadow: 0 0 0 1px rgba(var(--bs-primary-rgb), 0.05); object-fit: cover;" />
                        </a>
                        <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                            <div class="dropdown-body">
                                <div class="profile-notification-scroll position-relative"
                                    style="max-height: calc(100vh - 225px);">
                                    <div class="d-flex mb-1 align-items-center">
                                        <div class="flex-shrink-0 position-relative d-flex align-items-center justify-content-center"
                                            style="width: 45px; height: 45px; overflow: visible; margin-left: 8px; margin-right: 5px;">
                                            @if($authState['levelFrameImage'])
                                                <img src="{{ $authState['levelFrameImage'] }}" alt="frame"
                                                    style="width: {{ ($authState['levelName'] ?? '') == 'bach_kim' ? '45px' : '57px' }}; height: {{ ($authState['levelName'] ?? '') == 'bach_kim' ? '45px' : '57px' }}; position: absolute; z-index: 2; pointer-events: none; top: 50%; left: 50%; transform: translate(-50%, -50%); max-width: none;">
                                            @endif
                                            <img src="{{ (auth()->user() && auth()->user()->avatar) ? asset(auth()->user()->avatar) : asset("images/avt.png") }}"
                                                alt="user-image" class="user-avtar"
                                                style="width: 32px; height: 32px; border-radius: 50%; z-index: 1; object-fit: cover;" />
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-0 fw-bold">
                                                {{ $authState['userDisplayName'] ?? 'Khách vãng lai' }}
                                            </h6>
                                            @if($authState['isAuthenticated'] && auth()->user())
                                                <small class="text-primary fw-bold"
                                                    style="font-size: 11px;">{{ number_format(auth()->user()->balance ?? 0, 0, ',', '.') }}₫</small>
                                            @endif
                                        </div>
                                    </div>
                                    <hr class="border-secondary border-opacity-50 my-2" />

                                    <div class="profile-menu-list">
                                        @if($authState['isAuthenticated'])
                                            @if($authState['isAdmin'])
                                                <a href="{{ $routes['adminDashboard'] }}"
                                                    class="dropdown-item d-flex align-items-center py-2 px-1 fw-semibold"
                                                    style="color: #ea580c !important;">
                                                    <iconify-icon icon="solar:shield-check-linear"
                                                        class="fs-5 me-2"></iconify-icon>
                                                    Trang quản trị
                                                </a>
                                            @endif

                                            <a href="{{ $routes['account'] }}"
                                                class="dropdown-item d-flex align-items-center py-2 px-1 text-dark">
                                                <iconify-icon icon="solar:user-linear"
                                                    class="fs-5 me-2 text-primary"></iconify-icon>
                                                Hồ sơ cá nhân
                                            </a>

                                            <a href="{{ route('client.deposit.index') }}"
                                                class="dropdown-item d-flex align-items-center py-2 px-1 text-dark">
                                                <iconify-icon icon="solar:card-transfer-linear"
                                                    class="fs-5 me-2 text-success"></iconify-icon>
                                                Nạp tiền
                                            </a>

                                            <a href="{{ route('client.cashflow') }}"
                                                class="dropdown-item d-flex align-items-center py-2 px-1 text-dark">
                                                <iconify-icon icon="solar:dollar-minimalistic-linear"
                                                    class="fs-5 me-2 text-info"></iconify-icon>
                                                Dòng tiền
                                            </a>

                                            <hr class="my-2 border-secondary border-opacity-30" />

                                            <a href="#"
                                                class="dropdown-item d-flex align-items-center py-2 px-1 text-danger fw-semibold"
                                                onclick="handleLogout()">
                                                <iconify-icon icon="solar:logout-linear" class="fs-5 me-2"></iconify-icon>
                                                Đăng xuất
                                            </a>
                                            <form id="logout-form" action="{{ $routes['logout'] }}" method="POST"
                                                style="display: none;">
                                                @csrf
                                            </form>
                                        @else
                                            <a href="{{ $routes['login'] }}"
                                                class="dropdown-item d-flex align-items-center py-2 px-1 text-primary fw-bold">
                                                <iconify-icon icon="solar:login-2-linear" class="fs-5 me-2"></iconify-icon>
                                                Đăng nhập
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <div class="pc-container">
        <div class="pc-content">
            @yield('content')
        </div>
    </div>


    @if($support['enabled'])
        <style>
            body .support-floating-btn#supportFloatingBtn {
                position: fixed !important; right: 22px !important; bottom: 24px !important;
                z-index: 10050 !important; display: flex !important; visibility: visible !important;
                width: 58px !important; height: 58px !important; align-items: center; justify-content: center;
                border: 0; border-radius: 50%; background: linear-gradient(135deg,#1677ff,#06b6d4);
                box-shadow: 0 12px 28px rgba(22,119,255,.38); color: #fff; font-size: 25px;
            }
            body .support-popup-overlay { z-index: 10060 !important; }
            @media (max-width:991px) {
                body .support-floating-btn#supportFloatingBtn { right:18px !important; }
                body:has(.mobile-bottom-nav) .support-floating-btn#supportFloatingBtn { bottom:110px !important; }
            }
        </style>        <button type="button" class="support-floating-btn" id="supportFloatingBtn" title="Cần hỗ trợ?">
            <i class="ti ti-headset"></i>
        </button>

        <!-- Support Popup -->
        <div class="support-popup-overlay" id="supportPopupOverlay">
            <div class="support-popup-container">
                <div class="support-popup">
                    <button type="button" class="support-popup-close" id="supportPopupClose">
                        <i class="ti ti-x"></i>
                    </button>
                    <div class="support-popup-header">
                        <div class="support-popup-icon">
                            <i class="ti ti-headset"></i>
                        </div>
                        <h4 class="support-popup-title">Cần hỗ trợ?</h4>
                        <p class="support-popup-subtitle">Liên hệ với chúng tôi qua các kênh sau</p>
                    </div>
                    <div class="support-popup-body">
                        <div class="support-popup-buttons">
                            @if($support['facebookUrl'])
                                <a href="{{ $support['facebookUrl'] }}" target="_blank"
                                    class="support-popup-btn support-popup-btn-facebook" rel="noopener noreferrer">
                                    <div class="support-popup-btn-icon">
                                        <i class="ti ti-brand-facebook"></i>
                                    </div>
                                    <div class="support-popup-btn-content">
                                        <span class="support-popup-btn-label">Facebook</span>
                                        <span class="support-popup-btn-desc">Nhắn tin ngay</span>
                                    </div>
                                </a>
                            @endif
                            @if($support['zaloUrl'])
                                <a href="{{ $support['zaloUrl'] }}" target="_blank"
                                    class="support-popup-btn support-popup-btn-zalo" rel="noopener noreferrer">
                                    <div class="support-popup-btn-icon">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path
                                                d="M12 2C6.48 2 2 5.58 2 10c0 2.5 1.26 4.74 3.25 6.25L4 22l6-1.25c.5.08 1 .12 1.5.12 5.52 0 10-3.58 10-8s-4.48-8-10-8zm0 14c-.83 0-1.64-.12-2.41-.35l-.71-.18-2.59.54.56-2.53-.18-.71C6.12 13.64 6 12.83 6 12c0-3.31 2.69-6 6-6s6 2.69 6 6-2.69 6-6 6z" />
                                        </svg>
                                    </div>
                                    <div class="support-popup-btn-content">
                                        <span class="support-popup-btn-label">Zalo</span>
                                        <span class="support-popup-btn-desc">Chat trực tiếp</span>
                                    </div>
                                </a>
                            @endif
                            @if($support['telegramUrl'])
                                <a href="{{ $support['telegramUrl'] }}" target="_blank"
                                    class="support-popup-btn support-popup-btn-telegram" rel="noopener noreferrer">
                                    <div class="support-popup-btn-icon">
                                        <i class="ti ti-brand-telegram"></i>
                                    </div>
                                    <div class="support-popup-btn-content">
                                        <span class="support-popup-btn-label">Telegram</span>
                                        <span class="support-popup-btn-desc">Gửi tin nhắn</span>
                                    </div>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($authState['isAuthenticated'] && $hasCurrencies)
        <div class="modal fade" id="currencySelectorModal" tabindex="-1" aria-labelledby="currencySelectorModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-semibold" id="currencySelectorModalLabel">
                            <i class="ti ti-currency-dollar me-2"></i>Chọn tiền tệ
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="currency-list">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script>
        window.clientLayoutConfig = {
            routes: @json($routes),
            csrfToken: '{{ csrf_token() }}',
            @if($authState['isAuthenticated'] && $hasCurrencies)
                                                                                                                                                        currencyData: @json($currencyData),
                currencyScriptUrl: '{{ asset("frontend/modules/js/currency-selector.js") }}',
            @endif
        i18n: @json($i18n),
        };
    </script>
    <script src="{{ asset('js/client-layout/loader.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/client-layout/skeleton-menus.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/client-layout/pc-preset.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/client-layout/pc-theme.js') }}?v={{ time() }}"></script>

    <script src="{{ asset('frontend/template/frontend/js/plugins/popper.min.js') }}" defer></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/bootstrap.min.js') }}" defer></script>
    <script src="{{ asset('frontend/template/frontend/js/script.js') }}" defer></script>
    <script src="{{ asset('frontend/template/frontend/js/theme.js') }}" defer></script>

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js" defer></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/simplebar.min.js') }}" defer></script>
    <script src="{{ asset('frontend/template/frontend/js/icon/custom-font.js') }}" defer></script>
    <script src="{{ asset('js/client-layout/setlayout-patch.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/feather.min.js') }}?t={{ time() }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-notify@1.0.4/dist/simple-notify.min.js" defer></script>

    <script src="{{ asset('js/client-layout/logout.js') }}?v={{ time() }}"></script>

    @if($authState['isAuthenticated'] && $hasCurrencies)
        <script src="{{ asset('js/client-layout/currency-init.js') }}?v={{ time() }}"></script>
    @endif
    @if($modalNotification['enabled'])
        <script src="{{ asset('js/client-layout/notification-modal.js') }}?v={{ time() }}"></script>
    @endif

    <!-- Apple-style Toast JS -->
    <script src="{{ asset('js/quyetcoder2k3-toast.js') }}?v={{ time() }}"></script>
    <script>
        (function () {
            if (typeof window.quyetcoder2k3Toast === 'undefined') return;
            var typeMap = { success: 'success', error: 'error', warning: 'warning', info: 'info' };
            window.Toast = {
                fire: function (opts) {
                    var o = opts && typeof opts === 'object' ? opts : {};
                    var type = typeMap[o.icon] || 'info';
                    var title = o.title || '';
                    var msg = o.message !== undefined ? o.message : (typeof o === 'string' ? o : '');
                    window.quyetcoder2k3Toast.show(type, title, msg);
                }
            };
        })();

        $(document).ajaxError(function (event, jqxhr, settings, thrownError) {
            if (jqxhr.status === 419) {
                if (window.quyetcoder2k3Toast) {
                    quyetcoder2k3Toast.show('warning', 'Phiên làm việc lỗi thời', 'Vui lòng làm mới trang bằng tay (Ctrl+F5) để kết nối lại...');
                }
                setTimeout(function () {
                    // window.location.reload(); // Temporary disable to debug infinite reload
                }, 1500);
            }
        });
    </script>

    @if($modalNotification['enabled'])
        <div class="global-notification-modal" id="notificationModal" aria-labelledby="notificationModalLabel"
            aria-hidden="true">
            <div class="global-notification-overlay" id="notificationModalOverlay" aria-hidden="true"></div>
            <div class="global-notification-wrapper">
                <div class="global-notification-container">
                    <div class="global-notification-header">
                        <div class="global-notification-header-inner">
                            <span class="global-notification-header-icon" aria-hidden="true">
                                <img src="{{ asset('frontend/package/Notification.gif') }}" alt=""
                                    class="global-notification-header-icon-img">
                            </span>
                            <h2 class="global-notification-title" id="notificationModalLabel">Thông báo</h2>
                        </div>
                        <button type="button" class="global-notification-close" id="notificationModalCloseBtn"
                            aria-label="Đóng">
                            <i class="ti ti-x"></i>
                        </button>
                    </div>
                    <div class="global-notification-body">
                        <div class="global-notification-prose">
                            {!! $modalNotification['html'] !!}
                        </div>
                    </div>
                    <div class="global-notification-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="globalCloseForOneHourBtn">
                            <i class="ti ti-clock me-1"></i>Đóng trong 1h
                        </button>
                        <button type="button" class="btn btn-primary btn-sm px-4" id="notificationModalUnderstoodBtn">
                            <i class="ti ti-check me-1"></i>Đã hiểu
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    @stack('modals')

    @if(request()->routeIs('client.order'))
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
        <script src="{{ asset('js/client-new-order-alpine-select.js') }}?v={{ time() }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
         <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/simple-notify@1.0.4/dist/simple-notify.min.js"></script>
         <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="{{ asset('js/client-new-order.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.orders'))
        {{-- Load logic trước, Alpine sau (để ordersSimpleSelect/LinkSelect có sẵn khi Alpine parse x-data) --}}
        <script src="{{ asset('js/client-orders.js') }}?v={{ time() }}" defer></script>
        <script src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js" defer></script>
    @endif
    @if(request()->routeIs('client.refills'))
        <script src="{{ asset('js/client-refills.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.products.index'))
        <script src="{{ asset('js/client-products.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.statistics'))
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script src="{{ asset('js/client-statistics.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.levels'))
        <script src="{{ asset('js/client-levels.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('terms'))
        <script src="{{ asset('js/client-terms.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.product-orders.show'))
        <script src="{{ asset('js/client-product-order-show.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('blog.show'))
        <script src="{{ asset('js/client-blog.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.tickets.create'))
        <script src="{{ asset('js/client-ticket-create.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('client.tickets.show'))
        <script src="{{ asset('js/client-ticket-show.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('client.affiliate'))
        <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.44.0/dist/apexcharts.min.js"></script>
        <script src="{{ asset('js/client-affiliate.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.deposit.index'))
        <script src="{{ asset('js/client-deposit.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('client.deposit.show'))
        <script src="{{ asset('js/client-deposit-show.js') }}?v={{ time() }}" defer></script>
    @endif
    @if(request()->routeIs('client.child-panel.create'))
        <script src="{{ asset('js/client-child-panel-create.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('client.child-panel.index'))
        <script src="{{ asset('js/client-child-panel.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('client.api.index') || request()->routeIs('api.documentation'))
        <script src="{{ asset('js/client-api.js') }}?v={{ time() }}"></script>
    @endif
    @if(request()->routeIs('client.account'))
        <script src="{{ asset('js/client-account.js') }}?v={{ time() }}"></script>
    @endif

    @stack('scripts')

    @if($support['enabled'])
        <script src="{{ asset('js/client-layout/support-popup.js') }}?v={{ time() }}"></script>
    @endif

    <script src="{{ asset('js/client-layout/language-selector.js') }}?v={{ time() }}"></script>
    <script src="{{ asset('js/client-layout/page-translator.js') }}?v={{ time() }}"></script>

    @if($customScriptFooter)
        {!! $customScriptFooter !!}
    @endif

    @if ($site->mobile_footer_enabled ?? true)
        <div class="mobile-bottom-nav d-lg-none">
            <a href="{{ route('client.deposit.index') }}"
                class="nav-item {{ request()->routeIs('client.deposit.*') ? 'active' : '' }}">
                <iconify-icon icon="solar:wallet-money-linear"></iconify-icon>
                <span>Nạp Tiền</span>
            </a>
            <a href="{{ route('client.orders') }}"
                class="nav-item {{ request()->routeIs('client.orders') ? 'active' : '' }}">
                <iconify-icon icon="solar:history-linear"></iconify-icon>
                <span>Đơn Hàng</span>
            </a>
            <div class="nav-item-center-wrapper">
                @if (($site->custom_auth_template ?? 'default') === 'custom1')
                    <a href="{{ route('client.order') }}"
                        class="nav-item nav-item-center {{ request()->routeIs('client.order') ? 'active' : '' }}">
                        <iconify-icon icon="solar:cart-large-4-bold"></iconify-icon>
                    </a>
                    <span class="nav-label-center">Đặt Hàng</span>
                @else
                    <a href="{{ route('client.statistics') }}"
                        class="nav-item nav-item-center {{ request()->routeIs('client.statistics') ? 'active' : '' }}">
                        <iconify-icon icon="solar:chart-square-bold"></iconify-icon>
                    </a>
                    <span class="nav-label-center">Thống Kê</span>
                @endif
            </div>
            <a href="{{ route('client.levels') }}"
                class="nav-item {{ request()->routeIs('client.levels') ? 'active' : '' }}">
                <iconify-icon icon="solar:medal-star-square-linear"></iconify-icon>
                <span>Bảng Giá</span>
            </a>
            <a href="{{ route('client.account') }}"
                class="nav-item {{ request()->routeIs('client.account') ? 'active' : '' }}">
                <iconify-icon icon="solar:user-circle-linear"></iconify-icon>
                <span>Của Tôi</span>
            </a>
        </div>

        <style>
            .mobile-bottom-nav {
                position: fixed;
                bottom: 20px;
                left: 20px;
                right: 20px;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(15px);
                height: 75px;
                /* Increased height */
                display: flex;
                justify-content: space-around;
                align-items: center;
                border-radius: 28px;
                box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
                z-index: 900 !important;
                padding: 0 10px;
                padding-bottom: env(safe-area-inset-bottom);
                border: 1px solid rgba(255, 255, 255, 1);
            }

            .mobile-bottom-nav .nav-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-decoration: none;
                color: #94a3b8;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                flex: 1;
                padding-top: 5px;
            }

            .mobile-bottom-nav .nav-item iconify-icon {
                font-size: 26px;
                margin-bottom: 4px;
            }

            .mobile-bottom-nav .nav-item span {
                font-size: 11px;
                font-weight: 600;
                white-space: nowrap;
                letter-spacing: -0.2px;
            }

            .mobile-bottom-nav .nav-item.active {
                color: #2563eb;
                transform: translateY(0px);
            }

            .nav-item-center-wrapper {
                position: relative;
                width: 75px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
            }

            .nav-item-center {
                position: absolute;
                top: -40px;
                width: 62px;
                height: 62px;
                background: linear-gradient(135deg, #3b82f6, #2563eb);
                border-radius: 50%;
                display: flex;
                justify-content: center;
                align-items: center;
                box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
                border: 5px solid #ffffff;
                color: #ffffff !important;
                z-index: 2;
            }

            .nav-item-center iconify-icon {
                font-size: 32px;
                margin-bottom: 0;
            }

            .nav-label-center {
                margin-top: 35px;
                font-size: 11px;
                font-weight: 700;
                color: #2563eb;
            }

            /* Active state for center button */
            .nav-item-center.active {
                transform: scale(1.05);
                box-shadow: 0 12px 30px rgba(37, 99, 235, 0.5);
            }

            /* Adjust page content padding for mobile */
            @media (max-width: 991px) {
                .pc-container {
                    padding-bottom: 110px !important;
                }

                .support-floating-btn {
                    bottom: 110px !important;
                }
            }
        </style>
    @endif

</body>

</html>