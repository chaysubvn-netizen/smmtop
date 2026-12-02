<!DOCTYPE html>
<html lang="vi" translate="no">

<head>
    <title>@yield('title', $seoTitle)</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="logo" content="">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <meta name="googlebot" content="notranslate">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <meta name="description" content="@yield('description', '')">
    <meta name="keywords" content="@yield('keywords', '')">
    <meta name="author" content="@yield('author', '')">
    <meta property="og:title" content="@yield('og_title', '')">
    <meta property="og:description" content="@yield('og_description', '')">
    <meta property="og:image" content="@yield('og_image', '')">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $siteName }}">

    <!-- CSS Files -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <!-- Bootstrap Datepicker CSS -->
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/css/bootstrap-datepicker.min.css" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/inter/inter.css') }}" id="main-font-link" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/phosphor/duotone/style.css') }}" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/tabler-icons.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/feather.css') }}" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/fontawesome.css') }}" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/material.css') }}" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style.css') }}" id="main-style-link" />
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style-preset.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/quyetcoder2k3-toast.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-app.css?t=' . time()) }}">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>

    {{-- CSS theo từng route (controller truyền $adminPageAssets['css']) --}}
    @foreach(($adminPageAssets ?? [])['css'] ?? [] as $css)
        <link rel="stylesheet" href="{{ asset('css/' . $css . '.css?t=' . time()) }}">
    @endforeach

    @if(request()->routeIs('admin.services.create') || request()->routeIs('admin.services.edit') || request()->routeIs('admin.services.import-from-api'))
        <link rel="stylesheet" href="{{ asset('css/admin-tinymce-zindex.css') }}">
    @endif

    @if(request()->routeIs('admin.menus.index'))
        <link rel="stylesheet" href="{{ asset('css/admin-menus-index-page.css') }}">
    @endif

    @stack('styles')

    @if($site && $site->custom_script_header)
        {!! $site->custom_script_header !!}
    @endif
    <style>
        /* Khôi phục hoàn toàn hiển thị chuẩn cho SweetAlert2 tránh đè và vỡ dấu tích */
        html body div.swal2-container .swal2-popup {
            display: grid !important;
            justify-items: center !important;
            font-size: 16px !important;
            /* <--- Cần để em-sizing vẽ tích không bị méo cho Popup */
            row-gap: 20px !important;
        }

        html body div.swal2-container .swal2-popup .swal2-icon {
            margin: 1.5em auto 0.5em !important;
            justify-self: center !important;
            grid-column: 1 !important;
            font-size: 16px !important;
            /* <--- Cần để em-sizing vẽ tích không bị méo cho Icon */
        }
    </style>

    <style>
        .cke_notification_warning {
            display: none !important;
        }

        .form-control:focus {
            border-color: #5d87ff;
            box-shadow: 0 0 0 0.25rem rgba(93, 135, 255, 0.1);
        }

        .card {
            border-radius: 5px !important;
        }

        .card-title-underlined {
            border-bottom: 2px solid #5d87ff;
            display: inline-block;
            padding-bottom: 5px;
        }

        .form-control {
            height: 40px !important;
            border-radius: 3px !important;
        }

        .input-group>.form-control {
            border-top-right-radius: 0px !important;
            border-bottom-right-radius: 0px !important;
        }

        .input-group-text {
            height: 40px !important;
            border-top-right-radius: 3px !important;
            border-bottom-right-radius: 3px !important;
        }

        .btn {
            border-radius: 5px !important;
        }
    </style>

    <style>
        /* Force narrower sidebar directly in head to prevent JS/SimpleBar from overriding */
        .pc-sidebar,
        .pc-sidebar .navbar-wrapper {
            width: 285px !important;
            max-width: 285px !important;
            min-width: 285px !important;
        }

        @media (min-width: 1025px) {
            .navbar-overlay .pc-sidebar:not(.pc-over-menu-active) {
                left: -285px !important;
            }

            .pc-sidebar~.pc-header {
                left: 285px !important;
            }

            .pc-sidebar~.pc-footer,
            .pc-sidebar~.pc-container {
                margin-left: 285px !important;
            }
        }

        @media (max-width: 1024px) {
            .pc-sidebar {
                left: -285px !important;
            }

            .pc-sidebar.mob-sidebar-active {
                left: 0 !important;
            }
        }

        /* YNEX Dark Sidebar Theme Override */
        .pc-header {
            border-bottom: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.02) !important;
        }

        .pc-sidebar,
        .pc-sidebar .navbar-wrapper,
        .pc-sidebar .m-header {
            background: #111c43 !important;
        }

        .pc-sidebar .navbar-wrapper .m-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important;
            padding-top: 10px !important;
            padding-bottom: 8px !important;
            height: auto !important;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pc-sidebar .pc-navbar>.pc-item>.pc-link {
            color: #a3aed1 !important;
        }

        .pc-sidebar .pc-navbar>.pc-item>.pc-link .pc-micon {
            color: #8f9bc2 !important;
        }

        .pc-sidebar .pc-navbar>.pc-item>.pc-link .pc-micon iconify-icon,
        .pc-sidebar .pc-navbar>.pc-item>.pc-link .pc-micon i {
            color: inherit !important;
        }

        .pc-sidebar .pc-navbar>.pc-item>.pc-link:hover {
            color: #fff !important;
            background: rgba(255, 255, 255, 0.05) !important;
        }

        .pc-sidebar .pc-navbar>.pc-item.active>.pc-link {
            color: #fff !important;
            background: rgba(255, 255, 255, 0.12) !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15) !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
        }

        .pc-sidebar .pc-navbar>.pc-item.active>.pc-link .pc-micon {
            color: #fff !important;
        }

        .pc-sidebar .pc-navbar>.pc-item.pc-caption label {
            color: rgba(255, 255, 255, 0.4) !important;
        }

        .pc-sidebar .pc-navbar .pc-submenu,
        .pc-sidebar .pc-navbar>.pc-item.pc-hasmenu>.pc-submenu {
            background: transparent !important;
        }

        .pc-sidebar .pc-navbar .pc-submenu .pc-item .pc-link,
        .pc-sidebar .pc-navbar>.pc-item.pc-hasmenu>.pc-submenu .pc-item>.pc-link {
            color: #a3aed1 !important;
        }

        .pc-sidebar .pc-navbar .pc-submenu .pc-item>.pc-link:hover,
        .pc-sidebar .pc-navbar>.pc-item.pc-hasmenu>.pc-submenu .pc-item.active>.pc-link {
            color: #fff !important;
            background: transparent !important;
        }

        .pc-sidebar .pc-navbar>.pc-item.pc-hasmenu.pc-trigger>.pc-link {
            background: rgba(255, 255, 255, 0.05) !important;
            border: none !important;
            box-shadow: none !important;
            color: #fff !important;
        }

        .pc-sidebar .pc-navbar>.pc-item.pc-hasmenu.pc-trigger>.pc-link .pc-micon {
            background: transparent !important;
            color: #fff !important;
            box-shadow: none !important;
        }

        .alert {
            border-radius: 5px !important;
        }
    </style>
</head>

<body data-pc-theme="light" data-bs-theme="light">
    @if($site && $site->custom_script_body)
        {!! $site->custom_script_body !!}
    @endif
    <!-- [ Pre-loader ] start -->
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>
    <!-- [ Pre-loader ] end -->

    <!-- [ Sidebar Menu ] start -->
    @include('admin.layouts.menu')
    <!-- [ Sidebar Menu ] end -->

    <!-- [ Header Topbar ] start -->
    <header class="pc-header">
        <div class="header-wrapper">
            <!-- [Mobile Media Block] start -->
            <div class="me-auto pc-mob-drp">
                <ul class="list-unstyled">
                    <!-- ======= Menu collapse Icon ===== -->
                    <li class="pc-h-item pc-sidebar-collapse d-none">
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
                        <a href="#" class="pc-head-link ms-0" id="mobile-collapse"
                            style="border: 1px solid rgba(0,0,0,0.1); border-radius: 8px; background: #f8f9fa; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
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
                    <li class="pc-h-item d-flex ms-3 gap-3 align-items-center">
                        <a href="{{ url('/client/statistics') }}" target="_blank"
                            class="text-decoration-none d-none d-md-flex align-items-center fw-medium pb-1 text-dark"
                            style="font-size: 14.5px;">
                            TRANG KHÁCH
                        </a>
                    
                    </li>
                </ul>
            </div>
            <!-- [Mobile Media Block end] -->
            <div class="ms-auto">
                <ul class="list-unstyled">

                    @auth
                        @if (auth()->user()->role === 'admin')
                            <li class="dropdown pc-h-item">
                                <a class="pc-head-link" href="#" data-bs-toggle="modal" data-bs-target="#cronLinksModal"
                                    title="Link Cron Job">
                                    <iconify-icon icon="solar:link-bold" class="f-20"></iconify-icon>
                                </a>
                            </li>
                        @endif
                    @endauth
                    <li class="dropdown pc-h-item header-user-profile">
                        <a class="pc-head-link dropdown-toggle arrow-none me-0" data-bs-toggle="dropdown" href="#"
                            role="button" aria-haspopup="false" data-bs-auto-close="outside" aria-expanded="false">
                            <img src="{{ asset('frontend/template/frontend/images/user/avatar-2.jpg') }}"
                                alt="user-image" class="user-avtar" />
                        </a>
                        <div class="dropdown-menu dropdown-user-profile dropdown-menu-end pc-h-dropdown">
                            <div class="dropdown-header d-flex align-items-center justify-content-between">
                                <h5 class="m-0">Profile</h5>
                            </div>
                            <div class="dropdown-body">
                                <div class="profile-notification-scroll position-relative"
                                    style="max-height: calc(100vh - 225px);">
                                    <div class="d-flex mb-1">
                                        <div class="flex-shrink-0"><img
                                                src="{{ asset('frontend/template/frontend/images/user/avatar-2.jpg') }}"
                                                alt="user-image" class="user-avtar wid-35" /></div>
                                        <div class="flex-grow-1 ms-3">
                                            <h6 class="mb-1">
                                                {{ auth()->check() ? auth()->user()->name : 'Khách vãng lai' }}
                                            </h6>
                                        </div>
                                    </div>
                                    <hr class="border-secondary border-opacity-50" />
                                    @auth
                                        <div class="d-grid mb-2">
                                            <a href="{{ route('client.account') }}" class="btn btn-primary w-100">
                                                <i class="fas fa-user-circle fs-6 me-2"></i>Thông tin tài khoản
                                            </a>
                                        </div>
                                        @if (auth()->user()->role === 'admin')
                                            <div class="d-grid mb-2">
                                                <a href="{{ route('admin.dashboard') }}" class="btn btn-warning w-100">
                                                    <i class="fas fa-shield-alt fs-6 me-2"></i>Trang quản trị
                                                </a>
                                            </div>
                                        @endif
                                    @endauth
                                    <div class="d-grid mb-3">
                                        @auth
                                            <button type="button" class="btn btn-danger w-100" onclick="handleLogout()">
                                                <i class="fas fa-sign-out-alt fs-6 me-2"></i>Đăng xuất
                                            </button>
                                            <form id="logout-form" action="{{ route('logout') }}" method="POST"
                                                style="display: none;">
                                                @csrf
                                            </form>
                                        @else
                                            <a href="{{ route('login') }}" class="btn btn-primary">
                                                <i class="fas fa-sign-in-alt fs-6 me-2"></i>Đăng nhập
                                            </a>
                                        @endauth
                                    </div>
                                </div>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </header>
    <!-- [ Header Topbar ] end -->

    <!-- [ Main Content ] start -->
    <div class="pc-container">
        <div class="pc-content">
            @yield('content')
        </div>
    </div>
    <!-- [ Main Content ] end -->


    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Bootstrap Datepicker JS -->
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
    <script src="{{ asset('frontend/modules/js/bootstrap-datepicker.vi.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/simplebar.min.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/bootstrap.min.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/icon/custom-font.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/script.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/theme.js') }}"></script>
    <script src="{{ asset('js/admin-app.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/feather.min.js') }}"></script>
    <script src="{{ asset('js/quyetcoder2k3-toast.js') }}"></script>
    <script>
        $(document).ajaxError(function (event, jqxhr, settings, thrownError) {
            if (jqxhr.status === 419) {
                if (window.quyetcoder2k3Toast) {
                    quyetcoder2k3Toast.show('warning', 'Phiên làm việc hết hạn', 'Đang tự động tải lại trang để làm mới...');
                }
                setTimeout(function () {
                    window.location.reload();
                }, 1500);
            }
        });
    </script>

    <!-- Cron Links Modal -->
    @auth
        @if (auth()->user()->role === 'admin')
            <div class="modal fade" id="cronLinksModal" tabindex="-1" aria-labelledby="cronLinksModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                        <div class="modal-header border-0 pb-0 pt-4 px-4"
                            style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avtar avtar-s btn-light-primary">
                                    <i class="ti ti-link" style="font-size:20px;"></i>
                                </div>
                                <div>
                                    <h5 class="modal-title fw-bold mb-0" id="cronLinksModalLabel">Cấu hình Cron Job</h5>
                                    <p class="text-muted small mb-0 mt-1">Copy link và cài vào hệ thống cronjob bên ngoài để tự
                                        động hóa</p>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-0">
                            <div class="row g-0" style="min-height: 420px;">
                                {{-- ── LEFT SIDEBAR ── --}}
                                <div class="col-md-3 border-end" style="background:#f8f9fa;">
                                    <div class="p-3">
                                        <p class="text-muted small fw-semibold text-uppercase mb-2 px-2"
                                            style="letter-spacing:.05em;">Danh mục</p>
                                        <div class="nav flex-column nav-pills gap-1" id="cronTabs" role="tablist">
                                            <button class="nav-link text-start d-flex align-items-center gap-2 active"
                                                id="run-all-tab" data-bs-toggle="pill" data-bs-target="#run-all-pane"
                                                type="button" role="tab">
                                                <i class="ti ti-player-play flex-shrink-0" style="font-size:18px;"></i>
                                                <span>
                                                    <span class="d-block fw-semibold" style="font-size:.82rem;">Cron tổng
                                                        hợp</span>
                                                    <span class="d-block text-muted" style="font-size:.72rem;">1 link chạy tất
                                                        cả</span>
                                                </span>
                                            </button>
                                            @if($isMainSite)
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="provider-tab" data-bs-toggle="pill" data-bs-target="#provider-pane"
                                                    type="button" role="tab">
                                                    <i class="ti ti-building-community flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Nhà cung
                                                            cấp</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Status đơn
                                                            hàng</span>
                                                    </span>
                                                </button>
                                            @endif
                                            <button class="nav-link text-start d-flex align-items-center gap-2" id="bank-tab"
                                                data-bs-toggle="pill" data-bs-target="#bank-pane" type="button" role="tab">
                                                <i class="ti ti-building-bank flex-shrink-0" style="font-size:18px;"></i>
                                                <span>
                                                    <span class="d-block fw-semibold" style="font-size:.82rem;">Nạp tiền</span>
                                                    <span class="d-block text-muted" style="font-size:.72rem;">Kiểm tra bank tự
                                                        động</span>
                                                </span>
                                            </button>
                                            <button class="nav-link text-start d-flex align-items-center gap-2"
                                                id="login-notify-tab" data-bs-toggle="pill" data-bs-target="#login-notify-pane"
                                                type="button" role="tab">
                                                <i class="ti ti-login flex-shrink-0" style="font-size:18px;"></i>
                                                <span>
                                                    <span class="d-block fw-semibold" style="font-size:.82rem;">Thông báo đăng
                                                        nhập</span>
                                                    <span class="d-block text-muted" style="font-size:.72rem;">Queue
                                                        Email/Tele/Zalo</span>
                                                </span>
                                            </button>
                                            @if($isMainSite)
                                                <button class="nav-link text-start d-flex align-items-center gap-2" id="time-tab"
                                                    data-bs-toggle="pill" data-bs-target="#time-pane" type="button" role="tab">
                                                    <i class="ti ti-clock flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Thời gian hoàn
                                                            thành</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Tính ETA dịch
                                                            vụ</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="scheduled-tab" data-bs-toggle="pill" data-bs-target="#scheduled-pane"
                                                    type="button" role="tab">
                                                    <i class="ti ti-calendar flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Đặt lịch
                                                            chạy</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Scheduled
                                                            orders</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="dripfeed-tab" data-bs-toggle="pill" data-bs-target="#dripfeed-pane"
                                                    type="button" role="tab">
                                                    <i class="ti ti-git-branch flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Dripfeed</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Chia nhỏ đơn
                                                            hàng</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="service-update-tab" data-bs-toggle="pill"
                                                    data-bs-target="#service-update-pane" type="button" role="tab">
                                                    <i class="ti ti-refresh flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Cập nhật dịch
                                                            vụ</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Sync API nhà cung
                                                            cấp</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="refill-status-tab" data-bs-toggle="pill"
                                                    data-bs-target="#refill-status-pane" type="button" role="tab">
                                                    <i class="ti ti-shield-check flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Bảo hành dịch
                                                            vụ</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Refill status
                                                            check</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="repeat-order-tab" data-bs-toggle="pill" data-bs-target="#repeat-order-pane"
                                                    type="button" role="tab">
                                                    <i class="ti ti-repeat flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Đặt hàng lặp
                                                            lại</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Repeat
                                                            orders</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="sync-child-tab" data-bs-toggle="pill" data-bs-target="#sync-child-pane"
                                                    type="button" role="tab">
                                                    <i class="ti ti-switch-horizontal flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Đồng bộ Child
                                                            Panel</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Sync dịch vụ
                                                            xuống con</span>
                                                    </span>
                                                </button>
                                                <button class="nav-link text-start d-flex align-items-center gap-2"
                                                    id="pulse-child-tab" data-bs-toggle="pill" data-bs-target="#pulse-child-pane"
                                                    type="button" role="tab">
                                                    <i class="ti ti-activity flex-shrink-0" style="font-size:18px;"></i>
                                                    <span>
                                                        <span class="d-block fw-semibold" style="font-size:.82rem;">Duy trì Child
                                                            Panel</span>
                                                        <span class="d-block text-muted" style="font-size:.72rem;">Ping chống ngủ
                                                            đông</span>
                                                    </span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                {{-- ── RIGHT CONTENT ── --}}
                                <div class="col-md-9 overflow-auto" style="max-height:520px;">
                                    <div class="tab-content p-4" id="cronTabsContent">

                                        <div class="tab-pane fade show active" id="run-all-pane" role="tabpanel">
                                            <div
                                                class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-primary-subtle bg-primary-subtle bg-opacity-10">
                                                <i class="ti ti-player-play"
                                                    style="font-size:26px;color:#0d6efd;flex-shrink:0;margin-top:2px;"></i>
                                                <div>
                                                    <h6 class="fw-bold mb-1">Cron tổng hợp (1 link duy nhất)</h6>
                                                    <p class="mb-2 small text-muted">Chỉ cần cấu hình 1 cron URL này. Mỗi lần
                                                        chạy sẽ tự động xử lý toàn bộ chức năng cron: trạng thái đơn,
                                                        scheduled/repeat/dripfeed, service update, refill, nạp bank, ETA, queue
                                                        login notifications và đồng bộ child panel (nếu là site mẹ).</p>
                                                    <span
                                                        class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle"><i
                                                            class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1
                                                            phút</strong></span>
                                                </div>
                                            </div>
                                            <div class="input-group input-group-sm">
                                                <input type="text" class="form-control font-monospace" id="cron-link-run-all"
                                                    value="{{ $cronBaseUrl }}/CronJobs/RunAll?secret={{ urlencode($cronSecret) }}"
                                                    readonly>
                                                <button class="btn btn-primary btn-sm" type="button"
                                                    onclick="copyCronLink('run-all')"><i class="ti ti-copy me-1"></i> Copy
                                                    link</button>
                                            </div>
                                        </div>

                                        @if($isMainSite)
                                            {{-- 1. Nhà cung cấp --}}
                                            <div class="tab-pane fade" id="provider-pane" role="tabpanel">
                                                <div
                                                    class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-primary-subtle bg-primary-subtle bg-opacity-10">
                                                    <i class="ti ti-building-community"
                                                        style="font-size:26px;color:#4e73df;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Cập nhật trạng thái đơn hàng (Order Status)</h6>
                                                        <p class="mb-2 small text-muted">Gọi API của từng nhà cung cấp để đồng bộ
                                                            trạng thái các đơn đang xử lý:
                                                            <code>Processing → Completed / Partial / Cancelled</code>. Nếu không
                                                            chạy cron này, trạng thái đơn sẽ không bao giờ được cập nhật tự động.
                                                        </p>
                                                        <span
                                                            class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>2–5
                                                                phút</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-primary"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>
                                        @endif

                                        {{-- 2. Nạp tiền --}}
                                        <div class="tab-pane fade" id="bank-pane" role="tabpanel">
                                            <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-success-subtle"
                                                style="background:rgba(25,135,84,.07);">
                                                <i class="ti ti-building-bank"
                                                    style="font-size:26px;color:#198754;flex-shrink:0;margin-top:2px;"></i>
                                                <div>
                                                    <h6 class="fw-bold mb-1">Kiểm tra nạp tiền qua ngân hàng</h6>
                                                    <p class="mb-2 small text-muted">Đọc lịch sử giao dịch từng ngân hàng (qua
                                                        Coderent hoặc ACB Direct API), đối chiếu với nội dung chuyển khoản, và
                                                        tự động nạp tiền vào tài khoản người dùng tương ứng. Mỗi ngân hàng có
                                                        một link riêng biệt.</p>
                                                    <span
                                                        class="badge bg-success bg-opacity-10 text-success border border-success-subtle"><i
                                                            class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>2–5
                                                            phút</strong></span>
                                                </div>
                                            </div>
                                            <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                <i class="ti ti-info-circle text-success"></i>
                                                Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                            </div>
                                        </div>

                                        {{-- 3. Xử lý queue thông báo đăng nhập --}}
                                        <div class="tab-pane fade" id="login-notify-pane" role="tabpanel">
                                            <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-primary-subtle"
                                                style="background:rgba(13,110,253,.06);">
                                                <i class="ti ti-login"
                                                    style="font-size:26px;color:#0d6efd;flex-shrink:0;margin-top:2px;"></i>
                                                <div>
                                                    <h6 class="fw-bold mb-1">Xử lý queue thông báo đăng nhập</h6>
                                                    <p class="mb-2 small text-muted">Cron này xử lý hàng đợi thông báo đăng nhập
                                                        (Email/Telegram/Zalo) để người dùng đăng nhập nhanh hơn, không bị chờ
                                                        gửi thông báo ngay lúc login.</p>
                                                    <span
                                                        class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle"><i
                                                            class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1
                                                            phút</strong></span>
                                                </div>
                                            </div>
                                            <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                <i class="ti ti-info-circle text-primary"></i>
                                                Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                            </div>
                                        </div>

                                        @if($isMainSite)

                                            {{-- 3. Thời gian hoàn thành --}}
                                            <div class="tab-pane fade" id="time-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-warning-subtle"
                                                    style="background:rgba(255,193,7,.08);">
                                                    <i class="ti ti-clock"
                                                        style="font-size:26px;color:#ffc107;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Tính thời gian hoàn thành trung bình (ETA)</h6>
                                                        <p class="mb-2 small text-muted">Phân tích lịch sử đơn hàng đã hoàn thành để
                                                            tính ra thời gian xử lý trung bình của từng dịch vụ. Kết quả được hiển
                                                            thị cho khách hàng dưới dạng "Thời gian ước tính" khi đặt hàng. Không
                                                            ảnh hưởng đến đơn hàng — chỉ cập nhật số liệu thống kê.</p>
                                                        <span
                                                            class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1–6
                                                                giờ</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-warning"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 4. Đặt lịch chạy --}}
                                            <div class="tab-pane fade" id="scheduled-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-info-subtle"
                                                    style="background:rgba(13,202,240,.07);">
                                                    <i class="ti ti-calendar"
                                                        style="font-size:26px;color:#0dcaf0;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Xử lý đơn hàng đặt lịch chạy (Scheduled Orders)
                                                        </h6>
                                                        <p class="mb-2 small text-muted">Kiểm tra và gửi các đơn hàng có trạng thái
                                                            <code>Scheduled</code> đã đến đúng thời điểm đặt lịch đến nhà cung cấp.
                                                            Không chạy cron này → đơn lịch không bao giờ được xử lý, khách hàng chờ
                                                            mãi.
                                                        </p>
                                                        <span
                                                            class="badge bg-info bg-opacity-10 text-info border border-info-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1
                                                                phút</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-info"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 5. Dripfeed --}}
                                            <div class="tab-pane fade" id="dripfeed-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-primary-subtle"
                                                    style="background:rgba(13,110,253,.06);">
                                                    <i class="ti ti-git-branch"
                                                        style="font-size:26px;color:#0d6efd;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Chia nhỏ & phân phối dần đơn hàng (Dripfeed)</h6>
                                                        <p class="mb-2 small text-muted">Dripfeed cho phép khách hàng đặt một đơn
                                                            lớn nhưng hệ thống sẽ tự chia nhỏ và gửi đến nhà cung cấp theo từng đợt
                                                            với số lượng và khoảng cách thời gian đã cấu hình. Giúp tăng tính tự
                                                            nhiên, tránh bị detect khi boost số liệu. Cron này xử lý từng đợt đến
                                                            giờ chạy tiếp theo.</p>
                                                        <span
                                                            class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1
                                                                phút</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-primary"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 6. Cập nhật dịch vụ --}}
                                            <div class="tab-pane fade" id="service-update-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-secondary-subtle"
                                                    style="background:rgba(108,117,125,.06);">
                                                    <i class="ti ti-refresh"
                                                        style="font-size:26px;color:#6c757d;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Đồng bộ danh sách dịch vụ từ nhà cung cấp (Service
                                                            Sync)</h6>
                                                        <p class="mb-2 small text-muted">Gọi API nhà cung cấp để lấy danh sách dịch
                                                            vụ mới nhất, rồi tự động: <strong>thêm</strong> dịch vụ chưa có,
                                                            <strong>cập nhật</strong> giá/min/max/tên nếu thay đổi,
                                                            <strong>xóa</strong> hoặc ẩn dịch vụ không còn tồn tại trên API. Giúp
                                                            giá bán luôn phản ánh đúng chi phí từ nhà cung cấp.
                                                        </p>
                                                        <span
                                                            class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>30 phút – 1
                                                                giờ</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-secondary"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 7. Bảo hành dịch vụ --}}
                                            <div class="tab-pane fade" id="refill-status-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-success-subtle"
                                                    style="background:rgba(25,135,84,.06);">
                                                    <i class="ti ti-shield-check"
                                                        style="font-size:26px;color:#198754;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Kiểm tra trạng thái đơn bảo hành (Refill Status)
                                                        </h6>
                                                        <p class="mb-2 small text-muted">Sau khi đơn bảo hành (Refill) được gửi đến
                                                            nhà cung cấp, cần cron này để kiểm tra định kỳ xem đơn bảo hành đã được
                                                            xử lý chưa (<code>Pending → Completed</code>). Nếu không chạy, đơn bảo
                                                            hành sẽ mãi ở trạng thái chờ duyệt.</p>
                                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                                            <span
                                                                class="badge bg-success bg-opacity-10 text-success border border-success-subtle"><i
                                                                    class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>5–15
                                                                    phút</strong></span>
                                                            <span class="badge bg-light text-muted border">Link chung: <code
                                                                    class="ms-1">...RefillStatus?secret=...</code></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-success"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 8. Đặt hàng lặp lại --}}
                                            <div class="tab-pane fade" id="repeat-order-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-warning-subtle"
                                                    style="background:rgba(255,193,7,.07);">
                                                    <i class="ti ti-repeat"
                                                        style="font-size:26px;color:#fd7e14;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Tự động tái tạo đơn hàng lặp lại (Repeat Orders)
                                                        </h6>
                                                        <p class="mb-2 small text-muted">Cho phép khách hàng cài đặt đơn hàng tự
                                                            động tái tạo sau mỗi chu kỳ (ngày/tuần/tháng). Cron này kiểm tra các đơn
                                                            lặp đã đến hạn, xác minh số dư người dùng đủ không, và tự động tạo đơn
                                                            mới. Phù hợp với các dịch vụ duy trì số lượng như followers, views định
                                                            kỳ.</p>
                                                        <span
                                                            class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1
                                                                phút</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-warning"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 9. Đồng bộ Child Panel --}}
                                            <div class="tab-pane fade" id="sync-child-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-primary-subtle"
                                                    style="background:rgba(13,110,253,.06);">
                                                    <i class="ti ti-switch-horizontal"
                                                        style="font-size:26px;color:#0d6efd;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Đồng bộ dịch vụ từ Site Mẹ xuống Child Panels</h6>
                                                        <p class="mb-2 small text-muted">Tự động nhân bản toàn bộ Platforms,
                                                            Categories và Services từ <strong>site mẹ</strong> xuống tất cả Child
                                                            Sites đang hoạt động. Khi admin site mẹ thêm/sửa/xóa dịch vụ, cron này
                                                            sẽ lan truyền thay đổi đến tất cả site con đồng thời. Không chạy → các
                                                            web con có danh sách dịch vụ lỗi thời.</p>
                                                        <span
                                                            class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>5–10
                                                                phút</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-primary"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                            {{-- 10. Duy trì Child Panel --}}
                                            <div class="tab-pane fade" id="pulse-child-pane" role="tabpanel">
                                                <div class="d-flex align-items-start gap-3 p-3 rounded-3 mb-4 border border-danger-subtle"
                                                    style="background:rgba(220,53,69,.06);">
                                                    <i class="ti ti-activity"
                                                        style="font-size:26px;color:#dc3545;flex-shrink:0;margin-top:2px;"></i>
                                                    <div>
                                                        <h6 class="fw-bold mb-1">Đánh thức / Duy trì hoạt động Child Panels
                                                            (Keep-Alive Pulse)</h6>
                                                        <p class="mb-2 small text-muted">Nhiều hosting giá rẻ (shared hosting, free
                                                            tier) tự động <strong>ngủ đông</strong> website sau vài phút không có
                                                            request. Cron này định kỳ gửi một HTTP ping đến từng Child Panel đang
                                                            hoạt động để đảm bảo chúng luôn trong trạng thái <code>running</code> —
                                                            tránh tình trạng khách hàng truy cập thấy trang trắng hoặc phải chờ
                                                            20–30 giây khởi động lại.</p>
                                                        <span
                                                            class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle"><i
                                                                class="ti ti-clock me-1"></i>Khuyến nghị: mỗi <strong>1–5
                                                                phút</strong></span>
                                                    </div>
                                                </div>
                                                <div class="alert alert-light border d-flex align-items-center gap-2 mb-0">
                                                    <i class="ti ti-info-circle text-danger"></i>
                                                    Link chạy tab này đã được gom vào <strong class="ms-1">Cron tổng hợp</strong>.
                                                </div>
                                            </div>

                                        @endif {{-- end @if($isMainSite) --}}

                                    </div>
                                </div>
                            </div>{{-- end row g-0 --}}
                        </div>{{-- end modal-body --}}
                        <div class="modal-footer border-top py-2">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endauth
    <script>
        (function () {
            var cronModal = document.getElementById('cronLinksModal');
            if (!cronModal) return;
            cronModal.addEventListener('shown.bs.modal', function () {
                if (typeof Iconify !== 'undefined') { Iconify.scan(cronModal); }
            });
        })();
    </script>

    {{-- JS theo từng route (controller truyền $adminPageAssets['js']) --}}
    @foreach(($adminPageAssets ?? [])['js'] ?? [] as $js)
        @if($js === 'admin-alpine-select')
            <script src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js" defer></script>
        @endif
        @if($js === 'admin-services-index' || $js === 'admin-products-form')
            <script src="{{ asset('tinymce_8.3.0/tinymce/js/tinymce/tinymce.min.js') }}"></script>
        @endif
        @if($js === 'admin-languages-index')
            <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
        @endif
        @if($js === 'admin-blog-posts-form')
            <script src="{{ asset('tinymce_8.3.0/tinymce/js/tinymce/tinymce.min.js') }}"></script>
        @endif
        <script
            src="{{ (str_contains($js, '/') ? asset($js . '.js') : asset('js/' . $js . '.js')) . '?t=' . time() }}"></script>
    @endforeach

    <script>
        (function () {
            const originalSwal = Swal.fire;
            Swal.fire = function (...args) {
                const opts = args[0];

                if (typeof opts === 'object' && !opts.showCancelButton && !opts.input && typeof window.Toast !== 'undefined') {
                    window.Toast.fire(opts);
                    return Promise.resolve({ isConfirmed: true, isDenied: false, isDismissed: false });
                }

                return originalSwal.apply(this, args);
            };
        })();
    </script>

    @stack('scripts')

    @if(request()->routeIs('admin.affiliate.index'))
        <script src="{{ asset('js/admin-affiliate-config.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.affiliate.withdrawals'))
        <script src="{{ asset('js/admin-affiliate-withdrawals.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.dashboard'))
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script src="{{ asset('js/admin-dashboard.js') }}?v={{ time() }}"></script>
    @endif

    @if(request()->routeIs('admin.telegram-logs.*') || request()->routeIs('admin.telegram-logs'))
        <script src="{{ asset('js/admin-telegram-logs.js') }}?v={{ time() }}"></script>
    @endif

    @if(request()->routeIs('admin.support-departments.index'))
        <script src="{{ asset('js/admin-support-departments-index.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.support-departments.create') || request()->routeIs('admin.support-departments.edit'))
        <script src="{{ asset('js/admin-support-departments-form.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.support-issues.index'))
        <script src="{{ asset('js/admin-support-issues-index.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.support-issues.create') || request()->routeIs('admin.support-issues.edit'))
        <script src="{{ asset('js/admin-support-issues-form.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.product-orders.index'))
        <script src="{{ asset('js/admin-product-orders-index-page.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.product-orders.show'))
        <script src="{{ asset('js/admin-product-orders-show-page.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.product-categories.index'))
        <script src="{{ asset('js/admin-product-categories-index-page.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.product-categories.create') || request()->routeIs('admin.product-categories.edit'))
        <script src="{{ asset('js/admin-product-categories-form.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.tickets.index'))
        <script src="{{ asset('js/admin-tickets-index-page.js') }}"></script>
    @endif

    @if(request()->routeIs('admin.services.create') || request()->routeIs('admin.services.edit') || request()->routeIs('admin.services.import-from-api'))
        <script src="{{ asset('tinymce_8.3.0/tinymce/js/tinymce/tinymce.min.js') }}"></script>
        @if(request()->routeIs('admin.services.create') || request()->routeIs('admin.services.edit'))
            <script src="{{ asset('js/admin-services-form-page.js') }}"></script>
        @endif
    @endif

    @if(request()->routeIs('admin.menus.index'))
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
        <script src="{{ asset('js/admin-menus-index-page.js') }}"></script>
    @endif

    {{-- quyetcoder2k3Toast: session success/error/warning --}}
    <script>
        @if(Session::has('success'))
            if (typeof quyetcoder2k3Toast !== 'undefined') {
                quyetcoder2k3Toast.show('success', 'Thành công!', {!! json_encode(Session::get('success')) !!});
            }
        @endif
        @if(Session::has('error'))
            if (typeof quyetcoder2k3Toast !== 'undefined') {
                quyetcoder2k3Toast.show('error', 'Lỗi', {!! json_encode(Session::get('error')) !!});
            }
        @endif
        @if($errors->any())
            if (typeof quyetcoder2k3Toast !== 'undefined') {
                @foreach($errors->all() as $error)
                    quyetcoder2k3Toast.show('error', 'Lỗi nhập liệu', {!! json_encode($error) !!});
                @endforeach
                                                                        }
        @endif
        @if(Session::has('warning'))
            if (typeof quyetcoder2k3Toast !== 'undefined') {
                quyetcoder2k3Toast.show('warning', 'Cảnh báo', {!! json_encode(Session::get('warning')) !!});
            }
        @endif
    </script>

    @if($site && $site->custom_script_footer)
        {!! $site->custom_script_footer !!}
    @endif
</body>

</html>