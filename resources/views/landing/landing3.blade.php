<!DOCTYPE html>
<html lang="vi">
<head>
    @include('landing.partials.structured-data')
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="keywords" content="{{ $seo['keywords'] }}">
    <meta name="description" content="{{ $seo['description'] }}">
    <meta name="author" content="{{ $seo['author'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}" />
    <link rel="shortcut icon" type="image/x-icon" href="{{ $faviconUrl }}" />

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="{{ $og['type'] }}" />
    <meta property="og:url" content="{{ $og['url'] }}" />
    <meta property="og:title" content="{{ $og['title'] }}" />
    <meta property="og:description" content="{{ $og['description'] }}" />
    <meta property="og:image" content="{{ $og['image'] }}" />
    <meta property="og:site_name" content="{{ $og['site_name'] }}" />

    <!-- Twitter -->
    <meta property="twitter:card" content="{{ $twitter['card'] }}" />
    <meta property="twitter:url" content="{{ $twitter['url'] }}" />
    <meta property="twitter:title" content="{{ $twitter['title'] }}" />
    <meta property="twitter:description" content="{{ $twitter['description'] }}" />
    <meta property="twitter:image" content="{{ $twitter['image'] }}" />

    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->
    <style>
        .integration-fixed {
            position: fixed;
            z-index: 10000000;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 24px;
            row-gap: 12px;
        }

        .integration-fixed__top-left {
            top: 0;
            left: 0;
        }

        .integration-fixed__top-right {
            top: 0;
            right: 0;
        }

        .integration-fixed__bottom-left {
            bottom: 0;
            left: 0;
        }

        .integration-fixed__bottom-right {
            bottom: 0;
            right: 0;
        }
        /* Login form - sửa icon và layout */
        .landing3-login .input-icon-wrap {
            display: flex;
            align-items: center;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #fff;
            overflow: hidden;
        }
        .landing3-login .input-icon-wrap:focus-within {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
        }
        .landing3-login .input-icon-left {
            padding: 12px 14px;
            color: #6c757d;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .landing3-login .input-icon-wrap input {
            flex: 1;
            border: none !important;
            padding: 12px 14px;
            outline: none;
        }
        .landing3-login .input-icon-wrap.has-pwd-toggle input {
            padding-right: 45px;
        }
        .landing3-login .pwd-toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 4px;
        }
        .landing3-login .pwd-toggle-btn:hover {
            color: #0d6efd;
        }
        .landing3-login .input-icon-wrap {
            position: relative;
        }
        .landing3-login .form-label {
            display: block;
            margin-bottom: 4px;
            font-weight: 500;
        }
        .landing3-login .mb-3 { margin-bottom: 1rem !important; }
        /* Font tiếng Việt - override cho hero và toàn trang */
        body, .hero_content, .hero_content h1, .hero_content h4, .hero_content p,
        #hero, #counter, #ourServices, .def__title__wrap, footer, .navbar {
            font-family: 'Chakra Petch', sans-serif !important;
        }
        /* Ẩn scrollbar nhưng vẫn scroll được */
        html, body {
            -ms-overflow-style: none; /* IE/Edge legacy */
            scrollbar-width: none; /* Firefox */
        }
        html::-webkit-scrollbar, body::-webkit-scrollbar {
            width: 0;
            height: 0;
            display: none; /* Chrome/Safari/Opera */
        }
        /* Buttons trong hero (tránh xuống dòng) */
        .landing3-login .btn,
        .landing3-login .btn-signin {
            width: 100%;
            max-width: 340px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }
        .landing3-login .bottom__login__group .d-flex {
            align-items: center;
        }
    </style>


    <meta name="robots" content="follow, index, max-snippet:-1, max-video-preview:-1, max-image-preview:large" />
    <!-- Font tiếng Việt -->
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Swiper JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.0/css/all.min.css"
        integrity="sha512-10/jx2EXwxxWqCLX/hHth/vu2KY3jCF70dCQB8TSgNjbCVAC/8vai53GfMDrO2Emgwccf2pJqxct9ehpzG+MTw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.0/js/all.min.js"
        integrity="sha512-Cvxz1E4gCrYKQfz6Ne+VoDiiLrbFBvc6BPh4iyKo2/ICdIodfgc5Q9cBjRivfQNUXBCEnQWcEInSXsvlNHY/ZQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <link rel="stylesheet" type="text/css" href="https://cdnfiles.perfectpanel.com/kf2yrn/xxts6jj9jyyjimp0.css">
    <link rel="stylesheet" type="text/css" href="https://cdnfiles.perfectpanel.com/kf2yrn/tfr3j25ki0trffig.css">
    <link rel="stylesheet" type="text/css"
        href="https://cdnfiles.perfectpanel.com/libs/bootstrap-datetimepicker/4.17.47/bootstrap-datetimepicker.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdnfiles.perfectpanel.com/css/font-awesome/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdnfiles.perfectpanel.com/global/3abe8is0a3x2k6n2.css">
    <link rel="stylesheet" type="text/css" href="https://cdnfiles.perfectpanel.com/global/j5c99jgra3ynlrnx.css">
    <!-- Force font after vendor CSS -->
    <style>
        html, body, button, input, select, textarea, a, p, span, div, h1, h2, h3, h4, h5, h6, li {
            font-family: 'Chakra Petch', sans-serif !important;
        }
    </style>
    <script>
        window.modules = {};
    </script>

</head>

<body class="notAuth">
    <!-- header Part -->
    <header class="sticky-top">
    @include('landing.partials.structured-data')
        <nav class="navbar navbar-expand-lg bg-white">
            <div class="container">
                <a class="navbar-brand" href="{{ $routes['home'] }}">
                    <img src="{{ $logoUrl }}" class="img-fluid nav-logo"
                        alt="{{ $siteName }} Logo">
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                    aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a href="{{ $routes['home'] }}" class="nav-link active">
                                Trang chủ
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ $routes['clientOrder'] }}" class="nav-link ">
                                Dịch vụ
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ $routes['terms'] }}" class="nav-link ">
                                Điều khoản
                            </a>
                        </li>
                    </ul>
                    <ul class="navbar-nav ms-auto">
                        @guest
                            <li class="nav-item">
                                <a href="{{ $routes['register'] }}" class="nav-button btn btn-nav">Đăng ký</a>
                            </li>
                        @endguest
                        @auth
                            <li class="nav-item me-2">
                                <a href="{{ $routes['clientOrder'] }}" class="nav-button btn btn-nav">Vào đặt dịch vụ</a>
                            </li>
                            <li class="nav-item">
                                <form method="POST" action="{{ $routes['logout'] }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Đăng xuất</button>
                                </form>
                            </li>
                        @endauth
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <!-- Main variables *content* -->
    <main>
        <section id="hero">
            <div class="container">
                <div class="row d-flex align-items-center">
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="hero_content">
                            <h4 class="text-black">{{ $siteName }} - SMM Panel chất lượng cao</h4>
                            <h1 class="text-black">
                                <span class="text-black">#1 SMM Panel giá tốt nhất</span> <br>
                            </h1>
                            <p>
                                Tăng tương tác, tăng đơn hàng, phát triển thương hiệu nhanh hơn với hệ thống SMM đa nền tảng.
                                Đặt dịch vụ dễ dàng, theo dõi tiến độ rõ ràng và hỗ trợ nhanh khi cần.
                            </p>
                        </div>
                        @auth
                            <div class="login-hero landing3-login">
                                <div class="top__login__group">
                                    <div class="mb-2">
                                        <h5 class="mb-1">Xin chào, {{ $auth['userDisplayName'] ?? 'bạn' }}</h5>
                                        <p class="text-muted mb-0">Bạn đã đăng nhập. Hãy vào trang đặt dịch vụ để sử dụng hệ thống.</p>
                                    </div>
                                </div>
                                <div class="bottom__login__group align-items-center">
                                    <div class="d-flex flex-column gap-2 w-100">
                                        <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-signin">Vào trang đặt dịch vụ</a>
                                        <form id="landing3LogoutForm" method="POST" action="{{ $routes['logout'] }}">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-secondary w-100">Đăng xuất</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endauth

                        @guest
                            <form id="landing3LoginForm" method="POST" action="{{ $routes['loginPost'] }}" class="landing3-login">
                                @csrf
                                <div class="login-hero">
                                    <div class="top__login__group">
                                        <div class="mb-3">
                                            <label class="form-label small text-muted mb-1">Tên đăng nhập</label>
                                            <div class="input-icon-wrap">
                                                <span class="input-icon-left"><i class="fas fa-user"></i></span>
                                                <input type="text" placeholder="Nhập tên đăng nhập" id="username"
                                                    name="username" required>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small text-muted mb-1">Mật khẩu</label>
                                            <div class="input-icon-wrap has-pwd-toggle">
                                                <span class="input-icon-left"><i class="fas fa-lock"></i></span>
                                                <input type="password" placeholder="Nhập mật khẩu" id="password"
                                                    name="password" required>
                                                <button class="pwd-toggle-btn" type="button" id="pwdBtn"
                                                    onclick="passwordShowHide('pwdBtn','password')" title="Ẩn/Hiện mật khẩu">
                                                    <span class="hide-eye"><i class="far fa-eye-slash"></i></span>
                                                    <span class="show-eye" style="display:none;"><i class="far fa-eye"></i></span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="middle__login__group">
                                        <div class="form-check ms-1">
                                            <input class="form-check-input" type="checkbox" value="1"
                                                id="flexCheckDefault" name="remember">
                                            <label class="form-check-label text-black" for="flexCheckDefault">
                                                Ghi nhớ đăng nhập
                                            </label>
                                        </div>
                                    <a href="{{ $routes['passwordForgot'] }}" class="link forgotpassword text-primary">Quên mật khẩu?</a>
                                    </div>
                                    <div class="bottom__login__group align-items-center">
                                        <div class="d-flex flex-column gap-1 w-100">
                                            <button type="submit" class="btn btn-primary btn-signin" id="btnLoginSubmit">
                                                <span class="btn-text">Đăng nhập</span>
                                                <span class="btn-loading" style="display:none;"><i class="fas fa-spinner fa-spin me-1"></i>Đang xử lý...</span>
                                            </button>
                                        </div>
                                    </div>
                                    <p class="mt-3 mb-0">
                                    Chưa có tài khoản? <a href="{{ $routes['register'] }}" class="link">Đăng ký</a>
                                    </p>
                                </div>
                            </form>
                        @endguest
                    </div>
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="hero_image text-end">
                            <img src="https://cdn.smmsun.com/images/best-smm-panel-service-in-bangladesh.webp"
                                class="img-fluid" alt="best-smm-panel-service-in-bangladesh">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Counter Section -->
        <section id="counter">
            <div class="container">
                <div class="row">
                    <div class="col-lg-3 col-md-6 col-6">
                        <div class="counter__item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/order-completed-of-smm-panel.png"
                                    class="img-fluid" alt="order-completed-of-smm-panel">
                            </div>
                            <h4>3374475</h4>
                            <p>Đơn hàng hoàn thành</p>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6">
                        <div class="counter__item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/active-services-of-smm-panel.png"
                                    class="img-fluid" alt="active-services-of-smm-panel">
                            </div>
                            <h4>3983</h4>
                            <p>Dịch vụ đang hoạt động</p>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6">
                        <div class="counter__item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/active-user-of-smm-panel.png"
                                    class="img-fluid" alt="active-user-of-smm-panel">
                            </div>
                            <h4>68861</h4>
                            <p>Thành viên đang hoạt động</p>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-6">
                        <div class="counter__item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/world-wide-rank-smm-panel.png"
                                    class="img-fluid" alt="world-wide-rank-smm-panel">
                            </div>
                            <h4>#1</h4>
                            <p>Xếp hạng toàn cầu</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Our Services -->
        <section id="ourServices">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="def__title__wrap text-center">
                            <h4>Dịch vụ của chúng tôi</h4>
                            <h2>
                                Đa dạng <span class="text-primary line-below">SMM Panel</span> cho mọi nhu cầu
                            </h2>
                            <p>
                                Khám phá bộ sưu tập dịch vụ SMM toàn diện, được thiết kế đáp ứng mọi nhu cầu mạng xã hội của bạn.
                                Từ tăng lượt theo dõi Instagram đến mở rộng mạng lưới LinkedIn, các <a href="{{ $routes['clientOrder'] }}" class="link">dịch vụ</a> chuyên biệt
                                của chúng tôi được tối ưu để mang lại hiệu quả tối đa cho sự phát triển trực tuyến của bạn.
                            </p>
                        </div>
                    </div>
                    <div class="col-lg-12 col-12">
                        <div class="card home-service-card">
                            <div class="card-header">
                                <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="pills-facebook-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-facebook" type="button" role="tab"
                                            aria-controls="pills-facebook" aria-selected="true">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/facebook-smm-panel-icon.png"
                                                    class="img-fluid" alt="facebook-smm-panel-icon">
                                            </span>
                                            <span class="text">Facebook</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-instagram-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-instagram" type="button" role="tab"
                                            aria-controls="pills-instagram" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/instagram-smm-panel-icon.png"
                                                    class="img-fluid" alt="instagram-smm-panel-icon">
                                            </span>
                                            <span class="text">Instagram</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-youtube-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-youtube" type="button" role="tab"
                                            aria-controls="pills-youtube" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/youtube-smm-panel-icon.png"
                                                    class="img-fluid" alt="youtube-smm-panel-icon">
                                            </span>
                                            <span class="text">Youtube</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-tiktok-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-tiktok" type="button" role="tab"
                                            aria-controls="pills-tiktok" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/tiktok-smm-panel-icon.png"
                                                    class="img-fluid" alt="tiktok-smm-panel-icon">
                                            </span>
                                            <span class="text">TikTok</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-linkedin-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-linkedin" type="button" role="tab"
                                            aria-controls="pills-linkedin" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/linkedin-smm-panel-icon.png"
                                                    class="img-fluid" alt="linkedin-smm-panel-icon">
                                            </span>
                                            <span class="text">Linkedin</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-telegram-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-telegram" type="button" role="tab"
                                            aria-controls="pills-telegram" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/telegram-smmpanel-icon.png"
                                                    class="img-fluid" alt="telegram-smmpanel-icon">
                                            </span>
                                            <span class="text">Telegram</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-discord-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-discord" type="button" role="tab"
                                            aria-controls="pills-discord" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/smm-panel-discord-icon.png"
                                                    class="img-fluid" alt="smm-panel-discord-icon">
                                            </span>
                                            <span class="text">Discord</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-x-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-x" type="button" role="tab"
                                            aria-controls="pills-x" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/twitter-smm-panel-icon.png"
                                                    class="img-fluid" alt="twitter-smm-panel-icon">
                                            </span>
                                            <span class="text">X-Twitter</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-pinterest-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-pinterest" type="button" role="tab"
                                            aria-controls="pills-pinterest" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/pinterest-icon.png"
                                                    class="img-fluid" alt="">
                                            </span>
                                            <span class="text">Pinterest</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-twich-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-twich" type="button" role="tab"
                                            aria-controls="pills-twich" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/twich-smm-panel.png"
                                                    class="img-fluid" alt="twich-smm-panel">
                                            </span>
                                            <span class="text">Twitch</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-soundcloud-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-soundcloud" type="button" role="tab"
                                            aria-controls="pills-soundcloud" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/sound-cloud-icon.png"
                                                    class="img-fluid" alt="sound-cloud-icon">
                                            </span>
                                            <span class="text">Sound Cloud</span>
                                        </button>
                                    </li>

                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="pills-web-tab" data-bs-toggle="pill"
                                            data-bs-target="#pills-web" type="button" role="tab"
                                            aria-controls="pills-web" aria-selected="false">
                                            <span class="icon">
                                                <img src="https://cdn.smmsun.com/images/website-traffic-of-smm-panel-icon.png"
                                                    class="img-fluid" alt="website-traffic-of-smm-panel-icon">
                                            </span>
                                            <span class="text">Lưu lượng web</span>
                                        </button>
                                    </li>

                                </ul>
                            </div>
                            <div class="card-body">
                                <div class="tab-content" id="pills-tabContent">
                                    <div class="tab-pane fade show active" id="pills-facebook" role="tabpanel"
                                        aria-labelledby="pills-facebook-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">SMM Panel Facebook</h2>
                                                <p>
                                                    Khám phá SMM panel Facebook tốt nhất để tăng vọt tương tác và phạm vi tiếp cận trang của bạn. Trải nghiệm tăng trưởng hiệu quả, giá phải chăng với chiến lược marketing Facebook chuyên nghiệp.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/facebook-smm-panel.webp"
                                                    class="img-fluid" alt="facebook-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-instagram" role="tabpanel"
                                        aria-labelledby="pills-instagram-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">SMM Panel Instagram</h2>
                                                <p>
                                                    Nâng tầm tài khoản Instagram với SMM panel chuyên biệt. Tăng lượt theo dõi và thích thật với giá cạnh tranh, gia tăng độ nhận diện và ảnh hưởng của bạn.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/instagram-smm-panel.webp"
                                                    class="img-fluid" alt="instagram-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-youtube" role="tabpanel"
                                        aria-labelledby="pills-youtube-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">SMM Panel YouTube</h2>
                                                <p>
                                                    Thúc đẩy kênh YouTube với SMM panel chuyên dụng. Tăng lượt xem, đăng ký và tương tác với giải pháp hiệu quả, tiết kiệm chi phí.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/youtube-smm-panel.png"
                                                    class="img-fluid" alt="youtube-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-tiktok" role="tabpanel"
                                        aria-labelledby="pills-tiktok-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">SMM Panel TikTok</h2>
                                                <p>
                                                    Khai thác sức mạnh lan truyền của TikTok với SMM panel chuyên biệt. Mở rộng phạm vi tiếp cận nội dung và thu hút người theo dõi thật, năng động một cách dễ dàng và tiết kiệm.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/tiktok-smm-panel.webp"
                                                    class="img-fluid" alt="tiktok-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-linkedin" role="tabpanel"
                                        aria-labelledby="pills-linkedin-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">SMM Panel LinkedIn</h2>
                                                <p>
                                                    Mở rộng mạng lưới chuyên nghiệp với SMM panel LinkedIn hàng đầu. Xây dựng kết nối và nâng tầm hồ sơ trong thế giới doanh nghiệp với chiến lược có mục tiêu.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/linkedin-smm-panel.webp"
                                                    class="img-fluid" alt="linkedin-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-telegram" role="tabpanel"
                                        aria-labelledby="pills-telegram-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">SMM Panel Telegram</h2>
                                                <p>
                                                    Mở rộng ảnh hưởng kênh Telegram với SMM panel hiệu quả. Phát triển cơ sở người đăng ký và tương tác với dịch vụ đáng tin cậy, giá phải chăng.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/telegram-smm-panel.webp"
                                                    class="img-fluid" alt="telegram-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-discord" role="tabpanel"
                                        aria-labelledby="pills-discord-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">Discord SMM Panel</h2>
                                                <p>
                                                    Strengthen your community on Discord with our specialized Discord
                                                    SMM panel. Boost server activity and engagement with our tailored
                                                    and cost-effective solutions.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/smm-panel-discord.webp"
                                                    class="img-fluid" alt="smm-panel-discord">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-x" role="tabpanel"
                                        aria-labelledby="pills-x-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">X - Twitter SMM Panel</h2>
                                                <p>
                                                    Amplify your Twitter impact with our targeted Twitter SMM panel.
                                                    Increase followers, retweets, and engagement with our dynamic and
                                                    affordable Twitter strategies.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/twitter-smm-panel.png"
                                                    class="img-fluid" alt="twitter-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-pinterest" role="tabpanel"
                                        aria-labelledby="pills-pinterest-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">Pinterest SMM Panel</h2>
                                                <p>
                                                    Boost your brand's visual appeal with our Pinterest SMM panel. Drive
                                                    traffic and engagement through creative and strategic Pinterest
                                                    marketing solutions.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/pinterest-smm-panel.webp"
                                                    class="img-fluid" alt="pinterest-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-twich" role="tabpanel"
                                        aria-labelledby="pills-twich-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">Twitch SMM Panel</h2>
                                                <p>
                                                    Elevate your Twitch streaming success with our dedicated Twitch SMM
                                                    panel. Grow your viewer base and engagement with our specialized and
                                                    affordable Twitch services.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/Twitch-smm-panel-banner.webp"
                                                    class="img-fluid" alt="Twitch-smm-panel-banner">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-soundcloud" role="tabpanel"
                                        aria-labelledby="pills-soundcloud-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">Soundcloud SMM Panel</h2>
                                                <p>
                                                    Enhance your music and audio presence with our Soundcloud SMM panel.
                                                    Gain more plays, followers, and recognition in the Soundcloud
                                                    community efficiently.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/soundcloud-smm-panel.webp"
                                                    class="img-fluid" alt="soundcloud-smm-panel">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="pills-web" role="tabpanel"
                                        aria-labelledby="pills-web-tab" tabindex="0">
                                        <div class="services_content_wrap">
                                            <div class="services_content_left">
                                                <h2 class="text-primary">Website Traffic</h2>
                                                <p>
                                                    Drive targeted visitors to your website with our effective Website
                                                    Traffic services. Increase your site's visibility and user
                                                    engagement with our strategic traffic-boosting solutions.
                                                </p>
                                                <a href="{{ $routes['clientOrder'] }}" class="btn btn-primary btn-sm">Xem dịch vụ</a>
                                            </div>
                                            <div class="services_content_right">
                                                <img src="https://cdn.smmsun.com/images/website-traffic-of-smm-panel-banner.webp"
                                                    class="img-fluid" alt="website-traffic-of-smm-panel-banner">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Ready To Transform Your -->
        <section id="ready">
            <div class="container">
                <div class="row d-flex align-items-center">
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="def__title__wrap">
                            <h2>
                                Sẵn sàng <span class="text-primary-gradient">Chuyển đổi</span> sự hiện diện
                                mạng xã hội của bạn?
                            </h2>
                            <p>
                                Tăng ảnh hưởng trực tuyến một cách dễ dàng. Khám phá sức mạnh SMM panel chuyên biệt của chúng tôi được tối ưu cho thành công. Giá phải chăng, hiệu quả, sẵn sàng đưa thương hiệu của bạn lên tầm cao mới.
                            </p>
                            <a href="{{ $routes['register'] }}" class="btn btn-primary">Nâng tầm mạng xã hội ngay</a>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="ready-social-media">
                            <img src="https://cdn.smmsun.com/images/smm-panel-in-bangladesh-ready-social-media.webp"
                                class="img-fluid" alt="">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- How it works -->
        <section id="howItWorks">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="def__title__wrap text-center">
                            <h4>Quy trình hoạt động</h4>
                            <h2>
                                Bắt đầu <span class="text-primary-gradient">câu chuyện thành công</span> <br> của bạn
                                chỉ với bốn bước đơn giản
                            </h2>
                            <p>
                                Bắt đầu hành trình thành công trên mạng xã hội chỉ với bốn bước đơn giản. Từ đăng ký dễ dàng đến chứng kiến sự phát triển thương hiệu, quy trình của chúng tôi được thiết kế để thuận tiện và hiệu quả.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="container">
                <div class="row">
                    <div class="col-lg-3 col-md-6 col-12">
                        <div class="step-item">
                            <div class="top_step">
                                <h3>01</h3>
                                <p>Bước</p>
                            </div>
                            <div class="step_content">
                                <h3>Đăng ký dễ dàng</h3>
                                <p>
                                    Bắt đầu bằng việc tạo tài khoản với chúng tôi. Nhanh chóng, đơn giản - bước đầu tiên trên hành trình mạng xã hội thành công.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-12">
                        <div class="step-item">
                            <div class="top_step">
                                <h3>02</h3>
                                <p>Bước</p>
                            </div>
                            <div class="step_content">
                                <h3>Tùy chỉnh gói dịch vụ</h3>
                                <p>
                                    Khám phá các dịch vụ SMM và chọn gói phù hợp với nhu cầu của bạn. Tùy chỉnh hoàn hảo, phù hợp với mục tiêu thương hiệu của bạn.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-12">
                        <div class="step-item">
                            <div class="top_step">
                                <h3>03</h3>
                                <p>Bước</p>
                            </div>
                            <div class="step_content">
                                <h3>Thanh toán an toàn</h3>
                                <p>
                                    Thanh toán với sự tự tin qua cổng thanh toán bảo mật. An toàn và quyền riêng tư của bạn được đặt lên hàng đầu.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-12">
                        <div class="step-item">
                            <div class="top_step">
                                <h3>04</h3>
                                <p>Bước</p>
                            </div>
                            <div class="step_content">
                                <h3>Chứng kiến sự phát triển</h3>
                                <p>
                                    Giờ đây, thư giãn và chứng kiến sự hiện diện mạng xã hội của bạn phát triển mạnh mẽ. Tận hưởng sự tăng trưởng và tương tác.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- About US -->
        <section id="aboutus">
            <div class="container">
                <div class="row d-flex align-items-center">
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="def__title__wrap">
                            <h4>Về chúng tôi</h4>
                            <h2>
                                Đối tác SMM <br>
                                hàng đầu của bạn
                            </h2>
                            <p>
                                Chúng tôi chuyên khai phá tối đa tiềm năng nền tảng mạng xã hội của bạn. Là nhà cung cấp SMM panel uy tín với giá tốt nhất, chúng tôi mang đến bộ dịch vụ toàn diện phù hợp với nhu cầu thương hiệu của bạn. Từ Facebook, Instagram đến TikTok và LinkedIn, chúng tôi nâng tầm sự hiện diện trực tuyến với chiến lược tiết kiệm, hướng đến kết quả.
                            </p>
                            <a href="{{ $routes['home'] }}" class="btn btn-primary">Xem thêm về chúng tôi</a>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="aboutus_image">
                            <img src="https://cdn.smmsun.com/images/smm-sun-about-us.webp" class="img-fluid"
                                alt="smm-sun-about-us">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Why Choose Us -->
        <section id="whyChooseUs">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="def__title__wrap text-center">
                            <h4>Vì sao chọn chúng tôi?</h4>
                            <h2>
                                Lý do đằng sau <br>
                                <span class="text-primary-gradient">thành công</span> của chúng tôi
                            </h2>
                            <p>
                                Khi nâng tầm sự hiện diện mạng xã hội, việc chọn đúng đối tác là quan trọng. Chúng tôi nổi bật với nhiều lý do thuyết phục để bạn chọn dịch vụ. Đây là lý do chúng tôi là lựa chọn hàng đầu:
                            </p>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="why_choose_item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/proven-expertise-of-smm-panel.png"
                                    class="img-fluid" alt="proven-expertise-of-smm-panel">
                            </div>
                            <div class="text">
                                <h3>Chuyên môn được chứng minh</h3>
                                <p>
                                    Với nhiều năm kinh nghiệm, chúng tôi được đánh giá cao và liên tục mang lại kết quả xuất sắc.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="why_choose_item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/wide-range-of-smm-panel-services.png"
                                    class="img-fluid" alt="wide-range-of-smm-panel-services">
                            </div>
                            <div class="text">
                                <h3>Đa dạng dịch vụ</h3>
                                <p>
                                    Từ Facebook đến TikTok, dịch vụ đa dạng đáp ứng mọi nhu cầu mạng xã hội của bạn - giải pháp toàn diện cho tăng trưởng số.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="why_choose_item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/affordable-smm-panel-pricing-in-bangladeh.png"
                                    class="img-fluid" alt="affordable-smm-panel-pricing-in-bangladeh">
                            </div>
                            <div class="text">
                                <h3>Giá cả phải chăng</h3>
                                <p>
                                    Chúng tôi đảm bảo dịch vụ chất lượng cao có thể tiếp cận với mọi người, cân bằng giữa giá cả và chất lượng.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="why_choose_item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/customer-centric-approach-of-smm-panel.png"
                                    class="img-fluid" alt="customer-centric-approach-of-smm-panel">
                            </div>
                            <div class="text">
                                <h3>Lấy khách hàng làm trung tâm</h3>
                                <p>
                                    Chúng tôi ưu tiên nhu cầu của bạn, tùy chỉnh dịch vụ theo mục tiêu cụ thể và đảm bảo trải nghiệm cá nhân hóa.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="why_choose_item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/rapid-result-smm-panel.png" class="img-fluid"
                                    alt="rapid-result-smm-panel">
                            </div>
                            <div class="text">
                                <h3>Kết quả nhanh</h3>
                                <p>
                                    Hệ thống tối ưu quy trình để ra kết quả nhanh, rõ ràng theo từng dịch vụ. Bạn luôn theo dõi được tiến độ và trạng thái đơn hàng.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6 col-12">
                        <div class="why_choose_item">
                            <div class="icon">
                                <img src="https://cdn.smmsun.com/images/unmatced-support.png" class="img-fluid"
                                    alt="unmatced-support">
                            </div>
                            <div class="text">
                                <h3>Hỗ trợ vượt trội</h3>
                                <p>
                                    Đội ngũ hỗ trợ chuyên nghiệp, sẵn sàng đồng hành và giải đáp mọi thắc mắc của bạn 24/7.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="testimonials">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="testimonials_image">
                            <img src="https://cdn.smmsun.com/images/testimonials-image.webp" alt="testimonials-image">
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="testimonial__wraper">
                            <h2>
                                Lắng nghe <span class="text-primary-gradient">khách hàng hài lòng</span> - <br>
                                Câu chuyện thật, thành công thật
                            </h2>
                            <p>
                                Không gì nói lên chất lượng bằng tiếng nói của khách hàng hài lòng. Dưới đây là những đánh giá chân thực từ khách hàng của chúng tôi.
                            </p>
                        </div>
                        <div class="testimonials__comments">
                            <div class="swiper">

                                <!-- Additional required wrapper -->
                                <div class="swiper-wrapper">
                                    <!-- Slides -->
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Trước đây tôi rất khó để tạo dấu ấn trên mạng xã hội. Từ khi dùng dịch vụ, tương tác và đơn hàng tăng rõ rệt. Hệ thống dễ dùng và hiệu quả hơn tôi kỳ vọng.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Mahmudul Hasan</h4>
                                                <p>~ Dhaka</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Instagram của tôi tăng trưởng ổn định hơn sau khi dùng dịch vụ. Lượt theo dõi và tương tác cải thiện rõ, giúp thương hiệu được nhiều người biết đến hơn.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Ayesha Siddiqua</h4>
                                                <p>~ Chittagong</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Lúc đầu tôi khá lo lắng khi dùng SMM panel, nhưng trải nghiệm thực tế rất ổn. Kênh YouTube cải thiện đều đặn và hiệu quả rõ ràng. Rất đáng thử.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Rakibul Islam</h4>
                                                <p>~Sylhet</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Tôi cần tăng tương tác nhanh cho fanpage và đã đạt được kết quả tốt. Tiến độ rõ ràng, hỗ trợ nhanh, mọi thứ diễn ra mượt.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Mahmudul Hasan</h4>
                                                <p>CEO, Mx Tech Corp.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Dịch vụ giúp tôi tăng tương tác và độ tin cậy nhanh chóng. Hệ thống ổn định, đặt dịch vụ dễ, kết quả đúng như mô tả.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Mahmudul Hasan</h4>
                                                <p>CEO, Mx Tech Corp.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Tôi cần tăng tương tác nhanh cho fanpage và đã đạt được kết quả tốt. Tiến độ rõ ràng, hỗ trợ nhanh, mọi thứ diễn ra mượt.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Mahmudul Hasan</h4>
                                                <p>CEO, Mx Tech Corp.</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="swiper-slide">
                                        <div class="testimonials_text_wrap">
                                            <div class="testi_comments">
                                                <div class="qoute_top">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                                <p>
                                                    Dịch vụ giúp tôi tăng tương tác và độ tin cậy nhanh chóng. Hệ thống ổn định, đặt dịch vụ dễ, kết quả đúng như mô tả.
                                                </p>
                                                <div class="qoute_last">
                                                    <img src="https://cdn.smmsun.com/images/quote-Icon-1.png"
                                                        class="img-fluid" alt="qoute-icon">
                                                </div>
                                            </div>
                                            <br>
                                            <div class="user__infos">
                                                <div class="star">
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                    <i class="fa fa-star"></i>
                                                </div>
                                                <h4>Mahmudul Hasan</h4>
                                                <p>CEO, Mx Tech Corp.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="swiper_slider_button">
                                    <div class="swiper-prev">
                                        <img src="https://cdn.smmsun.com/images/arrow-left.png" class="img-fluid"
                                            alt="Arrow left">
                                    </div>
                                    <div class="swiper-next">
                                        <img src="https://cdn.smmsun.com/images/arrow-right.png" class="img-fluid"
                                            alt="Arrow Right">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Benifits -->
        <section id="benifits">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="def__title__wrap text-center">
                            <h2>
                                Ai nên sử dụng SMM <br> Panel? –
                                <span class="text-primary-gradient">
                                    Có phải bạn?
                                </span>

                            </h2>
                            <p>
                                Trong thế giới số hóa ngày nay, sức mạnh của mạng xã hội là không thể phủ nhận. Dù bạn là doanh nhân khởi nghiệp, doanh nghiệp đang phát triển hay người có ảnh hưởng muốn mở rộng phạm vi tiếp cận - SMM Panel có thể thay đổi chiến lược số của bạn.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-8 col-md-12 col-12">
                        <div class="row">
                            <div class="col-12">
                                <div class="benifits_box first_b_box">
                                    <h3>Doanh nghiệp nhỏ và Startup</h3>
                                    <p>
                                        Doanh nghiệp nhỏ cần tạo dấu ấn nhanh trên mạng xã hội. SMM Panel giúp bạn tiếp cận đúng tệp khách hàng, tăng tương tác và cải thiện tỷ lệ chuyển đổi với chi phí hợp lý.
                                    </p>
                                    <div class="first__image">
                                        <img src="https://cdn.smmsun.com/images/small-buiness-smm-panel.webp"
                                            class="img-fluid" alt="small-buiness-smm-panel">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="benifits_box second_b_box">
                                    <h3>Nền tảng thương mại điện tử</h3>
                                    <p>
                                        SMM Panel giúp kéo traffic mục tiêu về website/sàn TMĐT, tăng độ nhận diện thương hiệu và thúc đẩy doanh số.
                                    </p>
                                    <div class="two__image">
                                        <img src="https://cdn.smmsun.com/images/cart-smm-panel-in-bd.webp"
                                            class="img-fluid" alt="cart-smm-panel-in-bd">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="benifits_box third_b_box">
                                    <h3>Doanh nghiệp và tập đoàn</h3>
                                    <p>
                                        Với doanh nghiệp lớn, duy trì hình ảnh và tương tác ổn định là rất quan trọng. SMM Panel hỗ trợ triển khai chiến dịch hiệu quả và nhất quán trên nhiều kênh.
                                    </p>
                                    <div class="three__image">
                                        <img src="https://cdn.smmsun.com/images/corporate-and-larges-of-smm-panel.webp"
                                            class="img-fluid" alt="corporate-and-larges-of-smm-panel">
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="benifits_box forth_b_box">
                                    <h3>Cơ sở giáo dục và NGO’s</h3>
                                    <p>
                                        Cơ sở giáo dục và NGO có thể sử dụng SMM panel để lan tỏa nhận thức về sứ mệnh, chương trình và sáng kiến. Mạng xã hội là công cụ mạnh mẽ để phổ biến thông tin và kêu gọi ủng hộ.
                                    </p>
                                    <div class="four__image">
                                        <img src="https://cdn.smmsun.com/images/educational-institutions-of-smm-panel-in-bangladesh.webp"
                                            class="img-fluid"
                                            alt="educational-institutions-of-smm-panel-in-bangladesh">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-12 col-12">
                        <div class="row">
                            <div class="col-lg-12 col-md-6 col-12">
                                <div class="benifits_box six_b_box">
                                    <h3>Người có ảnh hưởng và sáng tạo nội dung</h3>
                                    <p>
                                        Nếu bạn là influencer/creator, SMM Panel giúp tăng tương tác, tăng độ phủ nội dung và xây dựng uy tín kênh một cách bền vững.
                                    </p>
                                    <div class="six__image">
                                        <img src="https://cdn.smmsun.com/images/clipboard-of-smm-panel-bd.webp"
                                            class="img-fluid" alt="clipboard-of-smm-panel-bd">
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-12 col-md-6 col-12">
                                <div class="benifits_box seven_b_box">
                                    <h3>Nhà tổ chức sự kiện</h3>
                                    <p>
                                        SMM Panel giúp tăng nhận diện sự kiện và thu hút người tham gia bằng các chiến dịch nhắm mục tiêu hiệu quả.
                                    </p>
                                    <div class="seven__image">
                                        <img src="https://cdn.smmsun.com/images/event-organizers-of-smm-panel.webp"
                                            class="img-fluid" alt="event-organizers-of-smm-panel">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Payment Methods we Accept -->
        <section id="ready">
            <div class="container">
                <div class="row d-flex align-items-center">
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="def__title__wrap">
                            <h2>
                                Đa dạng <span class="text-primary-gradient">phương thức thanh toán</span>
                                được chấp nhận
                            </h2>
                            <p>
                                Chúng tôi chấp nhận nhiều phương thức thanh toán: ví điện tử nội địa, thẻ quốc tế Visa/Mastercard, và các nền tảng thanh toán trực tuyến uy tín. Giao dịch an toàn, nhanh chóng.
                            </p>
                            <a href="{{ $routes['register'] }}" class="btn btn-primary">Bắt đầu ngay</a>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-12 col-12">
                        <div class="ready-social-media">
                            <img src="https://cdn.smmsun.com/images/payment-method-smmsun.webp" class="img-fluid"
                                alt="payment method smmsun">
                        </div>
                    </div>
                </div>
            </div>
        </section>


        <!-- Faq -->
        <section id="faq">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12 col-md-12 col-12">
                        <div class="def__title__wrap text-center">
                            <h2>
                                Câu hỏi thường gặp
                            </h2>
                            <p>
                                Câu trả lời nhanh cho các câu hỏi phổ biến về dịch vụ SMM của chúng tôi - từ phạm vi dịch vụ đến phương thức thanh toán.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="accordion accordion-flush home-acc-faq" id="accordionFlushExample">
                    <div class="row">
                        <div class="col-lg-6 col-md-12 col-12">
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseOne"
                                        aria-expanded="false" aria-controls="flush-collapseOne">
                                        SMM Panel là gì?
                                    </button>
                                </h3>
                                <div id="flush-collapseOne" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            SMM Panel là nền tảng dịch vụ trực tuyến cho phép cá nhân và doanh nghiệp mua các dịch vụ mạng xã hội như followers, likes, comments và views để tăng sự hiện diện và tương tác trực tuyến.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseTwo"
                                        aria-expanded="false" aria-controls="flush-collapseTwo">
                                        SMM Panel hoạt động như thế nào?
                                    </button>
                                </h3>
                                <div id="flush-collapseTwo" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            SMM Panel rất dễ sử dụng. Sau khi đăng ký và đăng nhập, bạn duyệt các dịch vụ, chọn gói phù hợp, tùy chỉnh và thanh toán an toàn. Kết quả sẽ thể hiện rõ trên tăng trưởng mạng xã hội của bạn.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseThree"
                                        aria-expanded="false" aria-controls="flush-collapseThree">
                                        Sử dụng SMM Panel có an toàn không?
                                    </button>
                                </h3>
                                <div id="flush-collapseThree" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Có. Chúng tôi ưu tiên sự an toàn và bảo mật tài khoản mạng xã hội của bạn. Dịch vụ tuân thủ điều khoản các nền tảng, đảm bảo không rủi ro cho tài khoản.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseFour"
                                        aria-expanded="false" aria-controls="flush-collapseFour">
                                        Các nền tảng nào được hỗ trợ?
                                    </button>
                                </h3>
                                <div id="flush-collapseFour" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Chúng tôi hỗ trợ đa nền tảng: Facebook, Instagram, YouTube, TikTok, LinkedIn, Twitter, Pinterest và nhiều hơn nữa.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseFive"
                                        aria-expanded="false" aria-controls="flush-collapseFive">
                                        Tôi có thể theo dõi đơn hàng không?
                                    </button>
                                </h3>
                                <div id="flush-collapseFive" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Có. Sau khi đặt hàng, bạn có thể theo dõi tiến độ qua bảng điều khiển tài khoản với cập nhật thời gian thực.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12 col-12">
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseSix"
                                        aria-expanded="false" aria-controls="flush-collapseSix">
                                        Followers và likes có phải thật không?
                                    </button>
                                </h3>
                                <div id="flush-collapseSix" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Có. Chúng tôi đảm bảo followers, likes và views đến từ tài khoản thật, hoạt động thật, tập trung vào tương tác chân thực.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseSeven"
                                        aria-expanded="false" aria-controls="flush-collapseSeven">
                                        Phương thức thanh toán nào được chấp nhận?
                                    </button>
                                </h3>
                                <div id="flush-collapseSeven" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Chúng tôi chấp nhận nhiều phương thức: thẻ tín dụng/ghi nợ, ví điện tử và các phương thức thanh toán địa phương.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseEight"
                                        aria-expanded="false" aria-controls="flush-collapseEight">
                                        Tôi phải làm gì nếu gặp vấn đề với đơn hàng?
                                    </button>
                                </h3>
                                <div id="flush-collapseEight" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Khi gặp vấn đề, đội ngũ hỗ trợ khách hàng luôn sẵn sàng giúp đỡ. Bạn có thể liên hệ qua email hoặc kênh hỗ trợ để được xử lý nhanh chóng.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseNine"
                                        aria-expanded="false" aria-controls="flush-collapseNine">
                                        Mất bao lâu để thấy kết quả sau khi đặt đơn?
                                    </button>
                                </h3>
                                <div id="flush-collapseNine" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Thời gian ra kết quả phụ thuộc vào từng dịch vụ và số lượng đặt. Chúng tôi luôn cố gắng xử lý nhanh và ổn định; nhiều đơn sẽ thấy cải thiện trong thời gian ngắn sau khi đặt.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item">
                                <h3 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#flush-collapseTen"
                                        aria-expanded="false" aria-controls="flush-collapseTen">
                                        Có gói dịch vụ tùy chỉnh không?
                                    </button>
                                </h3>
                                <div id="flush-collapseTen" class="accordion-collapse collapse"
                                    data-bs-parent="#accordionFlushExample">
                                    <div class="accordion-body">
                                        <p>
                                            Có. Mỗi khách hàng có nhu cầu khác nhau, vì vậy chúng tôi có thể tư vấn và tùy chỉnh gói phù hợp với mục tiêu và ngân sách của bạn.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>






    <!-- WhatsApp widget removed -->
    <!-- Notifications wrapper -->
    <div id="notify-wrapper" class="alert alert-success hidden" style="display: none;"></div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-5 col-md-12 col-12">
                    <div class="footer_main_info">
                        <div class="logo-white">
                            <img src="{{ $logoUrl }}" class="img-fluid" alt="{{ $siteName }} Logo">
                        </div>
                        <p>
                            Khám phá thế giới marketing mạng xã hội với {{ $siteName }} - nhà cung cấp SMM panel chất lượng cao với giá cả hợp lý. Nâng tầm sự hiện diện trực tuyến và phát triển thương hiệu của bạn với các giải pháp chuyên nghiệp, được tối ưu riêng cho bạn.
                        </p>
                        <ul class="social_media_links">
                            @if(!empty($social['facebook']))
                                <li>
                                    <a href="{{ $social['facebook'] }}" class="social_link" target="_blank" rel="noopener">
                                        <i class="fab fa-facebook-f"></i>
                                    </a>
                                </li>
                            @endif
                            @if(!empty($social['zalo']))
                                <li>
                                    <a href="{{ $social['zalo'] }}" class="social_link" target="_blank" rel="noopener">
                                        <i class="fas fa-comment-dots"></i>
                                    </a>
                                </li>
                            @endif
                            @if(!empty($social['telegram']))
                                <li>
                                    <a href="{{ $social['telegram'] }}" class="social_link" target="_blank" rel="noopener">
                                        <i class="fab fa-telegram-plane"></i>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 col-6">
                    <div class="footer_link_wrap">
                        <h4>Liên kết nhanh</h4>
                        <ul class="footer_menu">
                            <li>
                                <a href="{{ $routes['home'] }}" class="footer_menu_item">Trang chủ</a>
                            </li>
                            <li>
                                <a href="{{ $routes['home'] }}" class="footer_menu_item">Giới thiệu</a>
                            </li>
                            <li>
                                <a href="{{ $routes['home'] }}" class="footer_menu_item">Liên hệ</a>
                            </li>
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">Dịch vụ</a>
                            </li>
                            <li>
                                <a href="{{ $routes['terms'] }}" class="footer_menu_item">Điều khoản dịch vụ</a>
                            </li>
                            <li>
                                <a href="{{ $routes['terms'] }}" class="footer_menu_item">Chính sách bảo mật</a>
                            </li>
                            <li>
                                <a href="{{ $routes['terms'] }}" class="footer_menu_item">Chính sách hoàn tiền</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 col-6">
                    <div class="footer_link_wrap">
                        <h4>Dịch vụ SMM</h4>
                        <ul class="footer_menu">
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">Facebook SMM</a>
                            </li>
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">Instagram SMM</a>
                            </li>
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">YouTube SMM</a>
                            </li>
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">Twitter/X SMM</a>
                            </li>
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">Telegram SMM</a>
                            </li>
                            <li>
                                <a href="{{ $routes['clientOrder'] }}" class="footer_menu_item">TikTok SMM</a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-3 col-md-12 col-12">

                    <div class="contact_wrap">
                        <div class="contact_item">
                            <div class="contact_icon">
                                <img src="https://cdn.smmsun.com/images/sms-notification.png" class="img-fluid"
                                    alt="sms-notification">
                            </div>
                            <div class="contact_text">
                                Email: <br>
                                @if(!empty($contact['email']))
                                    <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                                @else
                                    <span class="text-muted">Chưa cấu hình</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <a href="https://www.dmca.com/Protection/Status.aspx?ID=f53b0f4d-814d-425d-bc4e-41187d263a7f"
                            title="DMCA.com Protection Status" class="dmca-badge"> <img
                                src ="https://images.dmca.com/Badges/_dmca_premi_badge_2.png?ID=f53b0f4d-814d-425d-bc4e-41187d263a7f"
                                class="img-fluid dmca_image" alt="DMCA.com Protection Status" /></a>
                        <script src="https://images.dmca.com/Badges/DMCABadgeHelper.min.js"></script>
                    </div>
                </div>
            </div>
            <br>
            <hr>
            <div class="row">
                <div class="col-12">
                    <br>
                    <p class="copyright_text">&copy; {{ date('Y') }} - Bảo lưu mọi quyền | {{ $siteName }}
                    </p>
                </div>
            </div>
        </div>
    </footer>


    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/libs/jquery/1.12.4/jquery.min.js"></script>
    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/global/2ng71guugq7c3b96.js"></script>
    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/global/9ng24srg2lbf45bq.js"></script>
    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/global/mh4ubrlorq4iwuab.js"></script>
    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/global/ueokzc34y7ofrqqg.js"></script>
    <script type="text/javascript" src="https://accounts.google.com/gsi/client"></script>
    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/kf2yrn/h8n804o3lirst7k8.js"></script>
    <script type="text/javascript" src="https://cdnfiles.perfectpanel.com/kf2yrn/fp32dq1lmlae8rh7.js"></script>
    <script type="text/javascript">
        window.modules.layouts = {
            "theme_id": 1,
            "auth": 0,
            "live": true,
            "csrftoken": "40ZMhWUPOmKugZOoaSAHRc80y5CBJIvOmt60hUS5wuvRIyjrV3YCIM3q0Zs6F18IqVGF5-tWs43-vNDwK4vysQ=="
        };
    </script>
    <script type="text/javascript">
        window.modules.signin = [];
    </script>
    <script type="text/javascript">
        window.modules.captcha_config = {
            "captcha_required": false,
            "captcha_site_key": "f1dad752-aa66-42ec-9940-206637bae70c",
            "captcha_type": "h-captcha",
            "altcha_url": "https:\/\/altcha.mypanel.link\/v1\/challenge?apiKey=key_1jhlt1fhm00b2s721es",
            "altcha_used": false,
            "is_editor": false
        };
    </script>
    <script type="text/javascript">
        window.modules.user_app_show_config = [];
    </script>
    <script type="text/javascript"></script>



    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

    <script>
        const swiper = new Swiper('.swiper', {
            // Default parameters
            slidesPerView: 1,
            spaceBetween: 1,

            // Navigation arrows
            navigation: {
                nextEl: '.swiper-next',
                prevEl: '.swiper-prev',
            },

            // Responsive breakpoints
            breakpoints: {
                // when window width is >= 320px
                320: {
                    slidesPerView: 1,
                    spaceBetween: 10
                },

                // when window width is >= 480px
                480: {
                    slidesPerView: 1,
                    spaceBetween: 10
                },

                // when window width is >= 640px
                640: {
                    slidesPerView: 1,
                    spaceBetween: 10
                }
            }
        });
    </script>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/js/bootstrap.min.js"
        integrity="sha512-iztkobsvnjKfAtTNdHkGVjAYTrrtlC7mGp/54c40wowO7LhURYl3gVzzcEqGl/qKXQltJ2HwMrdLcNUdo+N/RQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script>
    <script>
    function passwordShowHide(btnId, inputId) {
        var btn = document.getElementById(btnId);
        var input = document.getElementById(inputId);
        if (!btn || !input) return;
        var hide = btn.querySelector('.hide-eye');
        var show = btn.querySelector('.show-eye');
        if (input.type === 'password') {
            input.type = 'text';
            if (hide) hide.style.display = 'none';
            if (show) show.style.display = 'inline';
        } else {
            input.type = 'password';
            if (hide) hide.style.display = 'inline';
            if (show) show.style.display = 'none';
        }
    }
    document.addEventListener('DOMContentLoaded', function() {
        var form = document.getElementById('landing3LoginForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var btn = document.getElementById('btnLoginSubmit');
                var btnText = btn.querySelector('.btn-text');
                var btnLoading = btn.querySelector('.btn-loading');
                var formData = new FormData(form);
                var token = document.querySelector('meta[name="csrf-token"]');
                if (token) formData.append('_token', token.getAttribute('content'));

                btn.disabled = true;
                if (btnText) btnText.style.display = 'none';
                if (btnLoading) btnLoading.style.display = 'inline';

                fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(function(r) {
                    if (!r.ok && r.status !== 422) return r.text().then(function(t) { throw new Error(t || 'Network error'); });
                    return r.json().catch(function() { return { status: 'error', message: 'Phản hồi không hợp lệ' }; });
                })
                .then(function(data) {
                    btn.disabled = false;
                    if (btnText) btnText.style.display = 'inline';
                    if (btnLoading) btnLoading.style.display = 'none';

                    if (data.status === 'success') {
                        var target = data.redirect || '{{ $routes['clientOrder'] }}';
                        Swal.fire({ icon: 'success', title: data.message || 'Đăng nhập thành công!' , timer: 900, showConfirmButton: false });
                        setTimeout(function() {
                            window.location.replace(target);
                        }, 400);
                    } else if (data.status === '2fa_required') {
                        Swal.fire({
                            title: data.title || 'Xác thực 2 yếu tố',
                            html: '<p>' + (data.message || '') + '</p><input type="text" id="tfacode" class="swal2-input" placeholder="Mã 6 chữ số" maxlength="6">',
                            showCancelButton: true,
                            confirmButtonText: 'Xác nhận',
                            preConfirm: function() { return document.getElementById('tfacode').value; }
                        }).then(function(r) {
                            if (r.isConfirmed && r.value && r.value.length === 6) {
                                var csrf = token ? token.getAttribute('content') : '';
                                fetch('{{ $routes['loginVerify2fa'] }}', {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                                    body: JSON.stringify({ code: r.value, _token: csrf })
                                }).then(function(res) { return res.json(); }).then(function(d) {
                                    if (d.status === 'success') {
                                        Swal.fire({ icon: 'success', title: d.message || 'Thành công!' });
                                        setTimeout(function() { window.location.replace(d.redirect || '{{ $routes['clientOrder'] }}'); }, 400);
                                    } else Swal.fire({ icon: 'error', title: d.message || 'Mã không đúng' });
                                });
                            }
                        });
                    } else {
                        Swal.fire({ icon: 'error', title: data.title || 'Đăng nhập thất bại', text: data.message || '' });
                    }
                })
                .catch(function(err) {
                    btn.disabled = false;
                    if (btnText) btnText.style.display = 'inline';
                    if (btnLoading) btnLoading.style.display = 'none';
                    Swal.fire({ icon: 'error', title: 'Có lỗi xảy ra. Vui lòng thử lại.' });
                });
            });
        }

        var logoutForm = document.getElementById('landing3LogoutForm');
        if (logoutForm) {
            logoutForm.addEventListener('submit', function(e) {
                e.preventDefault();
                var token = document.querySelector('meta[name="csrf-token"]');
                var csrf = token ? token.getAttribute('content') : '';
                fetch(logoutForm.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    }
                })
                .then(function(r) { return r.json().catch(function(){ return { status: 'success', redirect: '{{ $routes['home'] }}' }; }); })
                .then(function(data) {
                    if (data && data.redirect) {
                        window.location.replace(data.redirect);
                        return;
                    }
                    window.location.replace('{{ $routes['home'] }}');
                })
                .catch(function() {
                    window.location.replace('{{ $routes['home'] }}');
                });
            });
        }
    });
    </script>

    @include('landing.partials.i18n')
</body>

</html>

