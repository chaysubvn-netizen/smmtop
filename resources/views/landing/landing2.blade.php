<!doctype html>
<html lang="vi" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg"
    data-sidebar-image="none" data-preloader="disable">

<head>
    @include('landing.partials.structured-data')
    <meta charset="utf-8" />
    <title>{{ $seo['title'] }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <meta name="googlebot" content="notranslate">
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="keywords" content="{{ $seo['keywords'] }}">
    <meta name="author" content="{{ $seo['author'] }}">

    <meta property="og:title" content="{{ $og['title'] }}">
    <meta property="og:description" content="{{ $og['description'] }}">
    <meta property="og:image" content="{{ $og['image'] }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:url" content="{{ $og['url'] }}">
    <meta property="og:site_name" content="{{ $og['site_name'] }}">
    <meta property="og:type" content="website">

    <meta name="twitter:card" content="{{ $twitter['card'] }}">
    <meta name="twitter:title" content="{{ $twitter['title'] }}">
    <meta name="twitter:description" content="{{ $twitter['description'] }}">
    @if(!empty($twitter['image']))
        <meta name="twitter:image" content="{{ $twitter['image'] }}">
    @endif

    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ $faviconUrl }}">

    <!--Swiper slider css-->
    <link href="{{ asset('landing/libs/swiper/swiper-bundle.min.css') }}" rel="stylesheet" type="text/css" />

    <!-- Layout config Js -->
    <script src="{{ asset('landing/js/layout.js') }}"></script>
    <!-- Bootstrap Css -->
    <link href="{{ asset('landing/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <!-- Icons Css -->
    <link href="{{ asset('landing/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet" />
    <!-- App Css-->
    <link href="{{ asset('landing/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <!-- custom Css-->
    <style>
        html,
        body {
            overflow-x: hidden !important;
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        html::-webkit-scrollbar,
        body::-webkit-scrollbar {
            display: none;
        }

        .navbar-brand img {
            height: auto;
            max-height: 50px;
            transition: all 0.3s ease;
        }

        @media (max-width: 991.98px) {
            .navbar-brand img {
                max-height: 40px;
            }
        }

        .client-images img {
            filter: grayscale(100%);
            opacity: 0.6;
            transition: all 0.3s ease;
            max-width: 100px;
            height: auto;
        }

        .client-images:hover img {
            filter: grayscale(0%);
            opacity: 1;
            transform: scale(1.1);
        }

        .process-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .process-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        /* Mobile Optimization */
        @media (max-width: 767.98px) {
            .hero-section {
                padding-top: 100px !important;
                padding-bottom: 60px !important;
            }

            .hero-section h1 {
                font-size: 26px !important;
                line-height: 1.2 !important;
            }

            .section h1,
            .section h2,
            .section h3 {
                font-size: 24px !important;
            }

            .hero-section p.lead {
                font-size: 15px !important;
            }

            .hero-visual {
                margin-top: 30px !important;
                padding-top: 0 !important;
                margin-bottom: 0 !important;
            }

            .hero-visual .card {
                margin-bottom: 15px;
            }

            .section {
                padding: 60px 0 !important;
            }

            .navbar-brand img {
                height: 30px !important;
            }

            .navbar-collapse {
                background: #fff;
                padding: 20px;
                border-radius: 15px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
                margin-top: 15px;
            }

            .navbar-collapse .btn {
                width: 100%;
                margin-top: 10px;
                text-align: center;
            }

            .navbar-collapse .navbar-nav {
                margin-bottom: 15px;
            }

            .footer-list {
                margin-bottom: 30px;
            }

            .avatar-md {
                width: 60px !important;
                height: 60px !important;
            }

            .fs-48 {
                font-size: 32px !important;
            }

            .fs-36 {
                font-size: 28px !important;
            }

            .client-images img {
                width: 30px !important;
            }

            .counter-value {
                font-size: 24px !important;
            }

            .feature-detail-box {
                padding: 20px !important;
            }

            .feature-detail-box h3 {
                font-size: 22px !important;
            }
        }
    </style>
</head>

<body data-bs-spy="scroll" data-bs-target="#navbar-example">

    <!-- Begin page -->
    <div class="layout-wrapper landing">
        <nav class="navbar navbar-expand-lg navbar-landing fixed-top" id="navbar">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    <img src="{{ $logoUrl }}"
                        class="card-logo card-logo-dark" alt="logo dark">
                    <img src="{{ $logoUrl }}"
                        class="card-logo card-logo-light" alt="logo light">
                </a>
                <button class="navbar-toggler py-0 fs-24 text-body border-0 shadow-none" type="button"
                    data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent"
                    aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <i class="ri-menu-3-line"></i>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav mx-auto mt-2 mt-lg-0" id="navbar-example">
                        <li class="nav-item">
                            <a class="nav-link fs-14 active" href="#hero">Trang chủ</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fs-14" href="#HowItWorks">Quy trình</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fs-14" href="#services">Dịch vụ</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fs-14" href="#FAQ">Câu hỏi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fs-14" href="#contact">Liên hệ</a>
                        </li>
                    </ul>

                    <div class="">
                        @auth
                            <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary">Bảng điều khiển</a>
                        @else
                            <a href="{{ $routes['login'] }}"
                                class="btn btn-link fw-medium text-decoration-none text-body">Đăng nhập</a>
                            <a href="{{ $routes['register'] }}" class="btn btn-primary">Đăng ký</a>
                        @endauth
                    </div>
                </div>

            </div>
        </nav>
        <!-- end navbar -->
        <div class="vertical-overlay" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent.show"></div>

        <!-- start hero section -->
        <section class="section pb-0 hero-section" id="hero">
            <div class="bg-overlay bg-overlay-pattern"></div>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8 col-sm-10">
                        <div class="text-center mt-lg-5 pt-lg-5 pt-4">
                            <h1 class="display-6 fw-semibold mb-3 lh-base">Tăng trưởng truyền thông xã hội toàn diện với
                                <span class="text-primary">{{ $siteName }} </span>
                            </h1>
                            <p class="lead text-muted lh-base">
                                {{ $seo['description'] ?: 'Giải pháp Marketing mạng xã hội hàng đầu. Chúng tôi cung cấp dịch vụ tăng tương tác, xây dựng thương hiệu uy tín trên Facebook, TikTok, Instagram và nhiều nền tảng khác.' }}
                            </p>

                            <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center mt-4">
                                @guest
                                    <a href="{{ $routes['register'] }}" class="btn btn-primary px-4 py-2">Bắt đầu ngay <i
                                            class="ri-arrow-right-line align-middle ms-1"></i></a>
                                    <a href="{{ $routes['login'] }}" class="btn btn-outline-danger px-4 py-2">Đăng nhập <i
                                            class="ri-user-line align-middle ms-1"></i></a>
                                @else
                                    <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary px-4 py-2">Bảng điều khiển
                                        <i class="ri-arrow-right-line align-middle ms-1"></i></a>
                                @endguest
                            </div>
                        </div>

                        <div class="mt-5 pt-lg-5 mb-n5 hero-visual">
                            <div class="row g-3 justify-content-center">
                                <div class="col-lg-4 col-md-6 col-11">
                                    <div class="card shadow-lg border-0 rounded-4 overflow-hidden mb-0">
                                        <div class="card-body p-4 text-center">
                                            <div
                                                class="avatar-md bg-soft-primary text-primary rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center">
                                                <i class="ri-facebook-circle-fill fs-48"></i>
                                            </div>
                                            <h5 class="fw-bold mb-2">Facebook Marketing</h5>
                                            <p class="text-muted mb-0">Tăng Like, Follow, Share và tương tác cho
                                                Fanpage hiệu quả.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-md-6 col-11">
                                    <div class="card shadow-lg border-0 rounded-4 overflow-hidden mb-0">
                                        <div class="card-body p-4 text-center">
                                            <div
                                                class="avatar-md bg-soft-info text-info rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center">
                                                <i class="ri-tiktok-fill fs-48"></i>
                                            </div>
                                            <h5 class="fw-bold mb-2">TikTok Services</h5>
                                            <p class="text-muted mb-0">Bứt phá xu hướng với dịch vụ tăng View, Tim,
                                                Follow.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4 col-md-6 d-none d-lg-block">
                                    <div class="card shadow-lg border-0 rounded-4 overflow-hidden mb-0">
                                        <div class="card-body p-4 text-center">
                                            <div
                                                class="avatar-md bg-soft-danger text-danger rounded-circle mx-auto mb-4 d-flex align-items-center justify-content-center">
                                                <i class="ri-instagram-fill fs-48"></i>
                                            </div>
                                            <h5 class="fw-bold mb-2">Instagram Growth</h5>
                                            <p class="text-muted mb-0">Phát triển kênh Instagram với Follow người dùng
                                                thật.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- end row -->
            </div>
            <!-- end container -->
            <div class="position-absolute start-0 end-0 bottom-0 hero-shape-svg">
                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink"
                    viewBox="0 0 1440 120">
                    <g mask="url(&quot;#SvgjsMask1003&quot;)" fill="none">
                        <path d="M 0,118 C 288,98.6 1152,40.4 1440,21L1440 140L0 140z">
                        </path>
                    </g>
                </svg>
            </div>
            <!-- end shape -->
        </section>
        <!-- end hero section -->

        <!-- start client section -->
        <div class="pt-5 mt-5">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">

                        <div class="text-center mt-5">
                            <h5 class="fs-20">Hỗ trợ đa nền tảng <span
                                    class="text-primary text-decoration-underline">mạnh mẽ</span> nhất</h5>

                            <!-- Swiper -->
                            <div class="swiper trusted-client-slider mt-sm-5 mt-4 mb-sm-5 mb-4" dir="ltr">
                                <div class="swiper-wrapper">
                                    <div class="swiper-slide">
                                        <div class="client-images">
                                            <img src="https://img.icons8.com/color/48/000000/facebook-new.png"
                                                alt="Facebook" class="mx-auto img-fluid d-block" width="40">
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="client-images">
                                            <img src="https://img.icons8.com/color/48/000000/tiktok.png" alt="TikTok"
                                                class="mx-auto img-fluid d-block" width="40">
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="client-images">
                                            <img src="https://img.icons8.com/color/48/000000/instagram-new.png"
                                                alt="Instagram" class="mx-auto img-fluid d-block" width="40">
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="client-images">
                                            <img src="https://img.icons8.com/color/48/000000/youtube-play--v1.png"
                                                alt="YouTube" class="mx-auto img-fluid d-block" width="40">
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="client-images">
                                            <img src="https://img.icons8.com/color/48/000000/telegram-app.png"
                                                alt="Telegram" class="mx-auto img-fluid d-block" width="40">
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="client-images">
                                            <img src="https://img.icons8.com/color/48/000000/twitter--v1.png"
                                                alt="Twitter" class="mx-auto img-fluid d-block" width="40">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <!-- end row -->
            </div>
            <!-- end container -->
        </div>
        <!-- end client section -->

        <!-- start services -->
        <section class="section" id="services">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="text-center mb-5">
                            <h1 class="mb-3 ff-secondary fw-semibold lh-base">Dịch vụ Marketing Mạng xã hội chuyên
                                nghiệp</h1>
                            <p class="text-muted">Chúng tôi giúp thương hiệu của bạn tiếp cận hàng triệu khách hàng tiềm
                                năng thông qua các chiến dịch tương tác thực tế và hiệu quả nhất.</p>
                        </div>
                    </div>
                    <!-- end col -->
                </div>
                <!-- end row -->

                <div class="row g-3">
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex p-3 bg-white rounded-4 shadow-sm h-100">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar-sm icon-effect">
                                    <div class="avatar-title bg-transparent text-primary rounded-circle">
                                        <i class="ri-rocket-line fs-36"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fs-18 fw-bold">Tốc độ vượt trội</h5>
                                <p class="text-muted mt-2 mb-0 ff-secondary small">Đơn hàng được xử lý ngay lập tức. Kết
                                    quả bùng nổ chỉ sau vài phút.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex p-3 bg-white rounded-4 shadow-sm h-100">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar-sm icon-effect">
                                    <div class="avatar-title bg-transparent text-primary rounded-circle">
                                        <i class="ri-shield-check-line fs-36"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fs-18 fw-bold">An toàn tuyệt đối</h5>
                                <p class="text-muted mt-2 mb-0 ff-secondary small">Công nghệ bảo mật đa tầng, cam kết
                                    bảo vệ tài khoản khách hàng.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex p-3 bg-white rounded-4 shadow-sm h-100">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar-sm icon-effect">
                                    <div class="avatar-title bg-transparent text-primary rounded-circle">
                                        <i class="ri-customer-service-2-line fs-36"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fs-18 fw-bold">Hỗ trợ tận tâm</h5>
                                <p class="text-muted mt-2 mb-0 ff-secondary small">Đội ngũ kỹ thuật hỗ trợ 24/7, luôn
                                    sẵn sàng giải đáp thắc mắc.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex p-3 bg-white rounded-4 shadow-sm h-100">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar-sm icon-effect">
                                    <div class="avatar-title bg-transparent text-primary rounded-circle">
                                        <i class="ri-price-tag-3-line fs-36"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fs-18 fw-bold">Giá cả cạnh tranh</h5>
                                <p class="text-muted mt-2 mb-0 ff-secondary small">Kết nối trực tiếp API gốc, mang lại
                                    mức giá ưu đãi nhất thị trường.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex p-3 bg-white rounded-4 shadow-sm h-100">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar-sm icon-effect">
                                    <div class="avatar-title bg-transparent text-primary rounded-circle">
                                        <i class="ri-settings-3-line fs-36"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fs-18 fw-bold">Tùy biến linh hoạt</h5>
                                <p class="text-muted mt-2 mb-0 ff-secondary small">Đa dạng gói dịch vụ phù hợp cho mọi
                                    nhu cầu và ngân sách.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="d-flex p-3 bg-white rounded-4 shadow-sm h-100">
                            <div class="flex-shrink-0 me-3">
                                <div class="avatar-sm icon-effect">
                                    <div class="avatar-title bg-transparent text-primary rounded-circle">
                                        <i class="ri-global-line fs-36"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="fs-18 fw-bold">Hệ thống tự động</h5>
                                <p class="text-muted mt-2 mb-0 ff-secondary small">Quy trình vận hành 100% tự động từ
                                    nạp tiền đến chạy đơn.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- end row -->
            </div>
            <!-- end container -->
        </section>
        <!-- end services -->

        <!-- start feature detail -->
        <section class="section bg-light">
            <div class="container">
                <div class="row align-items-center gy-4">
                    <div class="col-lg-6">
                        <div class="text-muted">
                            <h4 class="mb-3 fw-bold text-dark">Tại sao bạn cần dịch vụ SMM?</h4>
                            <p class="mb-4 ff-secondary">Trong thời đại số, sự hiện diện trên mạng xã hội không chỉ là
                                một lựa chọn, mà là yếu tố sống còn cho mọi thương hiệu. Chúng tôi cung cấp giải pháp
                                giúp bạn bứt phá:</p>

                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0 me-3">
                                    <div
                                        class="avatar-xs bg-soft-success text-success rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ri-check-line fw-bold"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0 fw-semibold">Tăng độ uy tín (Social Proof) cho trang bán hàng.</h6>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0 me-3">
                                    <div
                                        class="avatar-xs bg-soft-success text-success rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ri-check-line fw-bold"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0 fw-semibold">Thu hút khách hàng tiềm năng tự nhiên thông qua tương
                                        tác.</h6>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0 me-3">
                                    <div
                                        class="avatar-xs bg-soft-success text-success rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ri-check-line fw-bold"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0 fw-semibold">Tối ưu hóa thuật toán đề xuất của Facebook, TikTok,
                                        YouTube.</h6>
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <div
                                        class="avatar-xs bg-soft-success text-success rounded-circle d-flex align-items-center justify-content-center">
                                        <i class="ri-check-line fw-bold"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0 fw-semibold">Tiết kiệm 90% chi phí so với quảng cáo truyền thống.
                                    </h6>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="p-4 bg-white border rounded shadow-sm feature-detail-box">
                                    <h3 class="fw-bold text-primary mb-2">10M+</h3>
                                    <p class="text-muted mb-0">Lượt tương tác mỗi ngày</p>
                                </div>
                                <div class="p-4 bg-white border rounded shadow-sm mt-3 feature-detail-box">
                                    <h3 class="fw-bold text-success mb-2">99%</h3>
                                    <p class="text-muted mb-0">Đơn hàng thành công</p>
                                </div>
                            </div>
                            <div class="col-6 mt-4">
                                <div class="p-4 bg-white border rounded shadow-sm feature-detail-box">
                                    <h3 class="fw-bold text-warning mb-2">05m</h3>
                                    <p class="text-muted mb-0">Thời gian xử lý TB</p>
                                </div>
                                <div class="p-4 bg-white border rounded shadow-sm mt-3 feature-detail-box">
                                    <h3 class="fw-bold text-danger mb-2">24/7</h3>
                                    <p class="text-muted mb-0">Hỗ trợ kỹ thuật</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="text-center mb-5">
                            <h3 class="mb-3 fw-semibold">Cam kết chất lượng dịch vụ</h3>
                            <p class="text-muted ff-secondary">Hệ thống của chúng tôi được xây dựng trên nền tảng uy tín
                                và sự hài lòng của khách hàng làm trọng tâm.</p>
                        </div>
                    </div>
                </div>
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-none text-center">
                            <div class="card-body">
                                <div class="avatar-sm mx-auto mb-4">
                                    <div class="avatar-title bg-primary text-white fs-24 rounded-circle">
                                        <i class="bx bx-dollar-circle"></i>
                                    </div>
                                </div>
                                <h5 class="fw-bold">Hoàn tiền 100%</h5>
                                <p class="text-muted">Chúng tôi cam kết hoàn lại tiền vào số dư tài khoản nếu đơn hàng
                                    không được thực hiện thành công do lỗi hệ thống.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-none text-center">
                            <div class="card-body">
                                <div class="avatar-sm mx-auto mb-4">
                                    <div class="avatar-title bg-primary text-white fs-24 rounded-circle">
                                        <i class="bx bx-refresh"></i>
                                    </div>
                                </div>
                                <h5 class="fw-bold">Bảo hành tụt giảm</h5>
                                <p class="text-muted">Các gói dịch vụ có gắn nhãn bảo hành sẽ được hệ thống tự động chạy
                                    bù nếu lượng tương tác bị sụt giảm.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-none text-center">
                            <div class="card-body">
                                <div class="avatar-sm mx-auto mb-4">
                                    <div class="avatar-title bg-primary text-white fs-24 rounded-circle">
                                        <i class="bx bx-shield-quarter"></i>
                                    </div>
                                </div>
                                <h5 class="fw-bold">Bảo mật tuyệt đối</h5>
                                <p class="text-muted">Chúng tôi không bao giờ yêu cầu mật khẩu của bạn. Mọi giao dịch và
                                    thông tin khách hàng đều được ẩn danh hoàn toàn.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- end feature detail -->

        <!-- start faqs -->
        <section class="section" id="FAQ">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="text-center mb-5">
                            <h3 class="mb-3 fw-semibold">Câu hỏi thường gặp</h3>
                            <p class="text-muted mb-4 ff-secondary">Giải đáp các thắc mắc phổ biến nhất khi sử dụng dịch
                                vụ của chúng tôi.</p>
                        </div>
                    </div>
                </div>

                <div class="row g-lg-5 g-4">
                    <div class="col-lg-6">
                        <div class="d-flex align-items-center mb-2">
                            <div class="flex-shrink-0 me-1">
                                <i class="ri-question-line fs-24 align-middle text-primary me-1"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="mb-0 fw-semibold">Câu hỏi chung</h5>
                            </div>
                        </div>
                        <div class="accordion custom-accordionwithicon custom-accordion-border accordion-border-box"
                            id="genques-accordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="genques-headingOne">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#genques-collapseOne" aria-expanded="true"
                                        aria-controls="genques-collapseOne">
                                        Dịch vụ có bảo hành không?
                                    </button>
                                </h2>
                                <div id="genques-collapseOne" class="accordion-collapse collapse show"
                                    aria-labelledby="genques-headingOne" data-bs-parent="#genques-accordion">
                                    <div class="accordion-body ff-secondary">
                                        Đa số các gói dịch vụ của chúng tôi đều có chính sách bảo hành (Refill) nếu xảy
                                        ra tình trạng sụt giảm trong thời gian quy định. Bạn có thể xem chi tiết ở phần
                                        mô tả của từng máy chủ.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="genques-headingTwo">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#genques-collapseTwo" aria-expanded="false"
                                        aria-controls="genques-collapseTwo">
                                        Tốc độ hoàn thành đơn hàng là bao lâu?
                                    </button>
                                </h2>
                                <div id="genques-collapseTwo" class="accordion-collapse collapse"
                                    aria-labelledby="genques-headingTwo" data-bs-parent="#genques-accordion">
                                    <div class="accordion-body ff-secondary">
                                        Tốc độ phụ thuộc vào từng loại dịch vụ và tình trạng server. Thông thường, đơn
                                        hàng sẽ bắt đầu chạy sau 5-30 phút kể từ khi đặt và hoàn thành trong vòng 24
                                        giờ.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="d-flex align-items-center mb-2">
                            <div class="flex-shrink-0 me-1">
                                <i class="ri-shield-keyhole-line fs-24 align-middle text-primary me-1"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="mb-0 fw-semibold">Thanh toán & Bảo mật</h5>
                            </div>
                        </div>

                        <div class="accordion custom-accordionwithicon custom-accordion-border accordion-border-box"
                            id="privacy-accordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="privacy-headingOne">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#privacy-collapseOne" aria-expanded="false"
                                        aria-controls="privacy-collapseOne">
                                        Thông tin của tôi có được bảo mật không?
                                    </button>
                                </h2>
                                <div id="privacy-collapseOne" class="accordion-collapse collapse"
                                    aria-labelledby="privacy-headingOne" data-bs-parent="#privacy-accordion">
                                    <div class="accordion-body ff-secondary">
                                        Chúng tôi cam kết bảo mật 100% thông tin khách hàng. Hệ thống không yêu cầu mật
                                        khẩu tài khoản mạng xã hội của bạn, chỉ cần liên kết hoặc ID công khai để thực
                                        hiện dịch vụ.
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="privacy-headingTwo">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#privacy-collapseTwo" aria-expanded="true"
                                        aria-controls="privacy-collapseTwo">
                                        Tôi có thể nạp tiền qua những hình thức nào?
                                    </button>
                                </h2>
                                <div id="privacy-collapseTwo" class="accordion-collapse collapse show"
                                    aria-labelledby="privacy-headingTwo" data-bs-parent="#privacy-accordion">
                                    <div class="accordion-body ff-secondary">
                                        Hệ thống hỗ trợ nạp tiền tự động 24/7 qua Chuyển khoản Ngân hàng (VietQR), Ví
                                        MoMo và Thẻ cào điện thoại vô cùng tiện lợi.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- end faqs -->

        <!-- start review -->
        <section class="section bg-primary" id="reviews">
            <div class="bg-overlay bg-overlay-pattern"></div>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="text-center">
                            <div>
                                <i class="ri-double-quotes-l text-success display-3"></i>
                            </div>
                            <h4 class="text-white mb-5"><span class="text-success">50k</span>+ Khách hàng tin tưởng</h4>

                            <!-- Swiper -->
                            <div class="swiper client-review-swiper rounded" dir="ltr">
                                <div class="swiper-wrapper">
                                    <div class="swiper-slide">
                                        <div class="row justify-content-center">
                                            <div class="col-10">
                                                <div class="text-white-50">
                                                    <p class="fs-20 ff-secondary mb-4">" Dịch vụ cực kỳ chất lượng, tốc
                                                        độ tăng follow rất nhanh và ổn định. Tôi đã dùng qua nhiều nơi
                                                        nhưng đây là hệ thống tốt nhất mà tôi từng trải nghiệm. "</p>
                                                    <div>
                                                        <h5 class="text-white">Nguyễn Văn Đại</h5>
                                                        <p>- Đại lý cấp 1</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="row justify-content-center">
                                            <div class="col-10">
                                                <div class="text-white-50">
                                                    <p class="fs-20 ff-secondary mb-4">" Support team rất nhiệt tình, hỗ
                                                        trợ xử lý đơn hàng lỗi chỉ trong vài phút. Giá cả cũng rất cạnh
                                                        tranh, phù hợp cho anh em chạy quảng cáo. "</p>
                                                    <div>
                                                        <h5 class="text-white">Trần Thị Mai</h5>
                                                        <p>- Khách hàng doanh nghiệp</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="row justify-content-center">
                                            <div class="col-10">
                                                <div class="text-white-50">
                                                    <p class="fs-20 ff-secondary mb-4">" Hệ thống nạp tiền tự động rất
                                                        tiện lợi, không phải chờ đợi lâu. Các gói dịch vụ đa dạng từ giá
                                                        rẻ đến cao cấp, phục vụ tốt mọi nhu cầu. "</p>
                                                    <div>
                                                        <h5 class="text-white">Lê Minh Tuấn</h5>
                                                        <p>- Content Creator</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    jQuery "</p>

                                    <div>
                                        <h5 class="text-white">sreeks456</h5>
                                        <p>- Veltrix User</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end slide -->
                </div>
                <div class="swiper-button-next bg-white rounded-circle"></div>
                <div class="swiper-button-prev bg-white rounded-circle"></div>
                <div class="swiper-pagination position-relative mt-2"></div>
            </div>
            <!-- end slider -->
    </div>
    </div>
    <!-- end col -->
    </div>
    <!-- end row -->
    </div>
    <!-- end container -->
    </section>
    <!-- end review -->

    <!-- start counter -->
    <section class="py-5 position-relative bg-dark">
        <div class="container">
            <div class="row text-center gy-4 mt-2">
                <div class="col-lg-3 col-6">
                    <div>
                        <h2 class="mb-1 text-white"><span class="counter-value fw-bold" data-target="150">0</span>M+
                        </h2>
                        <div class="text-white-50 small">Đơn hàng hoàn tất</div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div>
                        <h2 class="mb-1 text-white"><span class="counter-value fw-bold" data-target="2500">0</span>+
                        </h2>
                        <div class="text-white-50 small">Đại lý tin dùng</div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div>
                        <h2 class="mb-1 text-white"><span class="counter-value fw-bold" data-target="50">0</span>k+</h2>
                        <div class="text-white-50 small">Khách hàng active</div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div>
                        <h2 class="mb-1 text-white"><span class="counter-value fw-bold" data-target="24">0</span>/7</h2>
                        <div class="text-white-50 small">Hỗ trợ 24/7</div>
                    </div>
                </div>
            </div>
            <!-- end row -->
        </div>
        <!-- end container -->
    </section>
    <!-- end counter -->

    <!-- start Work Process -->
    <section class="section" id="HowItWorks">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="text-center mb-5">
                        <h3 class="mb-3 fw-semibold">Quy trình sử dụng</h3>
                        <p class="text-muted mb-4 ff-secondary">Chỉ với 3 bước đơn giản để bắt đầu hành trình bùng
                            nổ tương tác của bạn.</p>
                    </div>
                </div>
            </div>

            <div class="row text-center">
                <div class="col-lg-4">
                    <div class="process-card mt-4">
                        <div class="process-arrow-img d-none d-lg-block">
                            <img src="{{ asset('landing/images/landing/process-arrow-img.png') }}" alt=""
                                class="img-fluid">
                        </div>
                        <div class="avatar-sm icon-effect mx-auto mb-4">
                            <div class="avatar-title bg-transparent text-primary rounded-circle h1">
                                <i class="ri-user-add-line"></i>
                            </div>
                        </div>

                        <h5>1. Đăng ký tài khoản</h5>
                        <p class="text-muted ff-secondary">Tạo tài khoản nhanh chóng chỉ trong 30 giây với Email.
                        </p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="process-card mt-4">
                        <div class="process-arrow-img d-none d-lg-block">
                            <img src="{{ asset('landing/images/landing/process-arrow-img.png') }}" alt=""
                                class="img-fluid">
                        </div>
                        <div class="avatar-sm icon-effect mx-auto mb-4">
                            <div class="avatar-title bg-transparent text-primary rounded-circle h1">
                                <i class="ri-wallet-2-line"></i>
                            </div>
                        </div>

                        <h5>2. Nạp tiền hệ thống</h5>
                        <p class="text-muted ff-secondary">Nạp tiền tự động qua ngân hàng hoặc ví điện tử bất cứ lúc
                            nào.</p>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="process-card mt-4">
                        <div class="avatar-sm icon-effect mx-auto mb-4">
                            <div class="avatar-title bg-transparent text-primary rounded-circle h1">
                                <i class="ri-shopping-cart-line"></i>
                            </div>
                        </div>

                        <h5>3. Đặt hàng dịch vụ</h5>
                        <p class="text-muted ff-secondary">Chọn dịch vụ, nhập link và bấm đặt hàng. Xong!</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- end Work Process -->

    <!-- start contact -->
    <section class="section" id="contact">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="text-center mb-5">
                        <h3 class="mb-3 fw-semibold">Liên hệ với chúng tôi</h3>
                        <p class="text-muted mb-4 ff-secondary">Chúng tôi luôn sẵn sàng lắng nghe và hỗ trợ bạn mọi
                            lúc.</p>
                    </div>
                </div>
            </div>

            <div class="row gy-4">
                <div class="col-lg-4">
                    <div>
                        <div class="mt-4">
                            <h5 class="fs-13 text-muted text-uppercase">Email hỗ trợ:</h5>
                            <div class="ff-secondary fw-semibold">{{ $contact['email'] ?? 'Đang cập nhật' }}</div>
                        </div>
                        <div class="mt-4">
                            <h5 class="fs-13 text-muted text-uppercase">Hotline:</h5>
                            <div class="ff-secondary fw-semibold">{{ $contact['phone'] ?? 'Đang cập nhật' }}</div>
                        </div>
                        <div class="mt-4">
                            <h5 class="fs-13 text-muted text-uppercase">Giờ làm việc:</h5>
                            <div class="ff-secondary fw-semibold">Hỗ trợ tự động 24/7</div>
                        </div>
                        <div class="mt-4">
                            <div class="d-flex gap-2">
                                @if(!empty($social['facebook']))
                                    <a href="{{ $social['facebook'] }}" target="_blank" class="btn btn-primary btn-sm"><i
                                            class="ri-facebook-fill"></i></a>
                                @endif
                                @if(!empty($social['telegram']))
                                    <a href="{{ $social['telegram'] }}" target="_blank"
                                        class="btn btn-info btn-sm text-white"><i class="ri-telegram-fill"></i></a>
                                @endif
                                @if(!empty($social['zalo']))
                                    <a href="{{ $social['zalo'] }}" target="_blank" class="btn btn-primary btn-sm"><i
                                            class="ri-message-2-fill"></i> Zalo</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="card p-4 shadow-sm border-0">
                        <p class="text-muted">Bạn có thể liên hệ trực tiếp qua Email hoặc Hotline để được xử lý sự
                            cố nhanh nhất. Hệ thống nạp tiền và chạy đơn hoàn toàn tự động.</p>
                        <div class="mt-3">
                            <a href="{{ $auth['isAuthenticated'] ? $routes['clientOrder'] : $routes['login'] }}"
                                class="btn btn-primary">Khám phá dịch vụ ngay</a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- end row -->
        </div>
        <!-- end container -->
    </section>
    <!-- end contact -->

    <section class="py-5 bg-primary position-relative overflow-hidden">
        <div class="bg-overlay bg-overlay-pattern opacity-50"></div>
        <div class="container overflow-hidden">
            <div class="row align-items-center gy-4 text-center text-sm-start">
                <div class="col-sm">
                    <div>
                        <h4 class="text-white mb-0 fw-semibold">Bắt đầu phát triển thương hiệu của bạn ngay hôm nay</h4>
                    </div>
                </div>
                <div class="col-sm-auto">
                    <div class="d-grid d-sm-block">
                        <a href="{{ $routes['register'] }}" class="btn bg-gradient btn-danger btn-lg px-4"><i
                                class="ri-user-add-line align-middle me-1"></i> Đăng ký ngay</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- end cta -->

    <!-- Start footer -->
    <footer class="custom-footer bg-dark py-5 position-relative">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mt-4">
                    <div>
                        <div>
                            <img src="{{ $logoUrl }}"
                                alt="logo light" height="40">
                        </div>
                        <div class="mt-4 fs-13">
                            <p>{{ $siteName }} - Giải pháp tăng trưởng mạng xã hội hàng đầu.</p>
                            <p class="ff-secondary opacity-75">
                                Chúng tôi cung cấp các công cụ và dịch vụ chuyên nghiệp giúp bạn xây dựng và phát triển
                                thương hiệu trên không gian số một cách bền vững và hiệu quả nhất.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7 ms-lg-auto">
                    <div class="row">
                        <div class="col-sm-4 mt-4">
                            <h5 class="text-white mb-0 fw-semibold">Dịch vụ chính</h5>
                            <div class="text-muted mt-3">
                                <ul class="list-unstyled ff-secondary footer-list">
                                    <li><a href="#services">Facebook Marketing</a></li>
                                    <li><a href="#services">TikTok Services</a></li>
                                    <li><a href="#services">Instagram Growth</a></li>
                                    <li><a href="#services">YouTube Promotion</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-sm-4 mt-4">
                            <h5 class="text-white mb-0 fw-semibold">Liên kết nhanh</h5>
                            <div class="text-muted mt-3">
                                <ul class="list-unstyled ff-secondary footer-list">
                                    <li><a href="#hero">Trang chủ</a></li>
                                    <li><a href="#HowItWorks">Quy trình</a></li>
                                    <li><a href="#FAQ">Câu hỏi thường gặp</a></li>
                                    <li><a href="#contact">Liên hệ hỗ trợ</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-sm-4 mt-4">
                            <h5 class="text-white mb-0 fw-semibold">Thông tin hỗ trợ</h5>
                            <div class="text-muted mt-3">
                                <ul class="list-unstyled ff-secondary footer-list">
                                    <li>Email: <span
                                            class="text-white opacity-75">{{ $contact['email'] ?? 'Support' }}</span>
                                    </li>
                                    <li>Hotline: <span
                                            class="text-white opacity-75">{{ $contact['phone'] ?? 'N/A' }}</span></li>
                                    <li>Thời gian: <span class="text-white opacity-75">Hệ thống 24/7</span></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row text-center text-sm-start align-items-center mt-5 gy-4">
                <div class="col-sm-6">
                    <div>
                        <p class="copy-rights mb-0">
                            {{ date('Y') }} © {{ $siteName }} - Bảo lưu mọi quyền.
                        </p>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="text-sm-end mt-sm-0">
                        <ul class="list-inline mb-0 footer-social-link">
                            @if(!empty($social['facebook']))
                                <li class="list-inline-item">
                                    <a href="{{ $social['facebook'] }}" target="_blank" class="avatar-xs d-block">
                                        <div class="avatar-title rounded-circle">
                                            <i class="ri-facebook-fill"></i>
                                        </div>
                                    </a>
                                </li>
                            @endif
                            @if(!empty($social['telegram']))
                                <li class="list-inline-item">
                                    <a href="{{ $social['telegram'] }}" target="_blank" class="avatar-xs d-block">
                                        <div class="avatar-title rounded-circle">
                                            <i class="ri-telegram-fill"></i>
                                        </div>
                                    </a>
                                </li>
                            @endif
                            @if(!empty($social['zalo']))
                                <li class="list-inline-item">
                                    <a href="{{ $social['zalo'] }}" target="_blank" class="avatar-xs d-block">
                                        <div class="avatar-title rounded-circle bg-primary">
                                            <i class="ri-message-2-fill"></i>
                                        </div>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- end footer -->

    <!--start back-to-top-->
    <button onclick="topFunction()" class="btn btn-danger btn-icon landing-back-top" id="back-to-top">
        <i class="ri-arrow-up-line"></i>
    </button>
    <!--end back-to-top-->

    </div>
    <!-- end layout wrapper -->


    <!-- JAVASCRIPT -->
    <script src="{{ asset('landing/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('landing/libs/simplebar/simplebar.min.js') }}"></script>
    <script src="{{ asset('landing/libs/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('landing/libs/feather-icons/feather.min.js') }}"></script>
    <script src="{{ asset('landing/js/pages/plugins/lord-icon-2.1.0.js') }}"></script>
    <script src="{{ asset('landing/js/plugins.js') }}"></script>

    <!--Swiper slider js-->
    <script src="{{ asset('landing/libs/swiper/swiper-bundle.min.js') }}"></script>

    <!-- landing init -->
    <script src="{{ asset('landing/js/pages/landing.init.js') }}"></script>
    @include('landing.partials.i18n')
</body>

</html>