<!DOCTYPE html>
<html lang="vi" translate="no">

<head>
    <title>{{ $seoTitle }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">
    <meta name="googlebot" content="notranslate">
    <meta name="title" content="{{ $seoTitle }}">
    <meta name="description" content="{{ $siteDescription }}">
    <meta name="keywords" content="{{ $siteKeywords }}">
    <meta name="author" content="{{ $siteAuthor }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="language" content="Vietnamese">
    <link rel="canonical" href="{{ $currentUrl }}">
    <link rel="icon" type="image/x-icon" href="{{ $favicon }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ $favicon }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $currentUrl }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:type" content="{{ $ogImageType }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="vi_VN">
    <meta name="twitter:card" content="{{ $twitterCard }}">
    <meta name="twitter:url" content="{{ $currentUrl }}">
    <meta name="twitter:title" content="{{ $twitterTitle }}">
    <meta name="twitter:description" content="{{ $twitterDescription }}">
    <meta name="twitter:image" content="{{ $twitterImage }}">

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/quyetcoder2k3-toast.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/inter/inter.css') }}" id="main-font-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/phosphor/duotone/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/fontawesome.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/material.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style.css') }}" id="main-style-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style-preset.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-login.css') }}">

    @if($showGoogleLogin)
        <script src="https://accounts.google.com/gsi/client" async defer></script>
    @endif
    @if($recaptchaEnabled)
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Space Grotesk', sans-serif !important;
        }

        :root {
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --text-muted: #64748b;
            --text-dark: #0f172a;
        }

        body {
            margin: 0;
            padding: 0;
            background: #ffffff !important; 
        }

        .auth-wrapper {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* Visual Banner on Left */
        .auth-visual {
            background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%);
            flex: 1.2;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding: 40px;
            color: #ffffff;
        }

        /* Abstract Circle graphics */
        .auth-visual::before, .auth-visual::after {
            content: '';
            position: absolute;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.1);
            backdrop-filter: blur(80px);
        }

        .auth-visual::before {
            top: -100px;
            left: -100px;
            background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(99, 102, 241, 0.2));
        }

        .auth-visual::after {
            bottom: -150px;
            right: -100px;
            width: 550px;
            height: 550px;
            background: linear-gradient(135deg, rgba(236, 72, 153, 0.15), rgba(79, 70, 229, 0.15));
        }

        .visual-content {
            z-index: 10;
            max-width: 540px;
            text-align: left;
        }

        .visual-content h2 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            background: linear-gradient(to right, #ffffff, #c7d2fe);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.1;
        }

        .visual-content p {
            font-size: 1.15rem;
            line-height: 1.6;
            color: #c7d2fe;
            margin-bottom: 44px;
        }

        .stat-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .stat-card:hover {
            transform: translateY(-6px);
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #818cf8;
        }

        .stat-label {
            font-size: 0.85rem;
            color: #94a3b8;
            margin-bottom: 2px;
        }

        .stat-value {
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
        }

        /* Form Container on Right */
        .auth-form-side {
            flex: 1;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            position: relative;
            z-index: 10;
        }

        .auth-form-card {
            width: 100%;
            max-width: 400px;
        }

        .auth-card-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .auth-card-subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 32px;
        }

        /* Form Improvements */
        .form-label {
            font-weight: 600;
            font-size: 0.875rem;
            color: #475569;
            margin-bottom: 8px;
        }

        .input-group {
            border-radius: 12px !important;
            border: 1.5px solid #e2e8f0 !important;
            transition: all 0.3s ease;
            box-shadow: none !important;
            height: 50px !important;
            overflow: hidden;
            align-items: center !important;
        }

        .input-group:focus-within {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.08) !important;
        }

        .input-group-text {
            border: none !important;
            background: transparent !important;
            padding-left: 16px !important;
            padding-right: 4px !important;
            color: #94a3b8;
            display: flex !important;
            align-items: center;
        }

        .form-control {
            border: none !important;
            height: 100% !important;
            font-size: 0.95rem !important;
            color: var(--text-dark) !important;
            padding: 0 12px !important;
        }

        .form-control:focus {
            box-shadow: none !important;
        }

        /* Social Buttons */
        .btn-social {
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            gap: 12px;
            transition: all 0.2s ease;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: var(--text-dark);
            width: 100%;
            margin-bottom: 12px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-social:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        .btn-zalo {
            background: #0068ff !important;
            color: white !important;
            border: none !important;
        }

        .btn-zalo:hover {
            background: #0056d6 !important;
            opacity: 0.95;
        }


        /* Auth social buttons: keep icon and label aligned independently */
        .auth-form-card .btn-social {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-height: 50px;
            height: 50px;
            padding: 0 52px !important;
            margin-bottom: 0 !important;
            border: 1px solid #dbe3ee !important;
            border-radius: 11px !important;
            background: #fff !important;
            box-shadow: 0 2px 7px rgba(15, 23, 42, 0.05);
            color: #24324a !important;
            line-height: 1 !important;
        }
        .auth-form-card .btn-social svg,
        .auth-form-card .btn-social img {
            position: absolute !important;
            left: 17px;
            top: 50%;
            width: 22px !important;
            height: 22px !important;
            flex: 0 0 22px;
            transform: translateY(-50%);
            object-fit: contain;
        }
        .auth-form-card .btn-social span {
            display: block;
            width: 100%;
            overflow: hidden;
            text-align: center;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .auth-form-card .btn-social:hover {
            border-color: #9ebbe8 !important;
            background: #f8fbff !important;
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.10);
        }
        .auth-form-card .btn-zalo {
            border-color: #b8d7ff !important;
            background: #f1f7ff !important;
            color: #075dcc !important;
        }
        .auth-form-card .btn-zalo:hover {
            border-color: #0068ff !important;
            background: #e7f1ff !important;
            color: #0055d4 !important;
        }
        .auth-switch-link {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 5px;
        }
        .auth-switch-link span,
        .auth-switch-link a {
            line-height: 1.5;
        }
        @media (max-width: 420px) {
            .auth-form-card .btn-social { padding: 0 42px !important; font-size: .9rem; }
            .auth-form-card .btn-social svg,
            .auth-form-card .btn-social img { left: 14px; width: 20px !important; height: 20px !important; }
        }
        .auth-divider {
            position: relative;
            text-align: center;
            margin: 28px 0;
        }

        .auth-divider::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 100%;
            height: 1px;
            background: #e2e8f0;
        }

        .auth-divider span {
            background: #ffffff;
            padding: 0 16px;
            font-size: 0.85rem;
            color: var(--text-muted);
            position: relative;
            z-index: 1;
            font-weight: 600;
        }

        /* Submit Button */
        #submit-register-btn {
            height: 50px;
            border-radius: 12px !important;
            font-weight: 700 !important;
            font-size: 1rem !important;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%) !important;
            border: none !important;
            color: white !important;
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.25) !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
            width: 100% !important;
        }

        #submit-register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(79, 70, 229, 0.35) !important;
            filter: brightness(1.05);
        }

        /* Checkbox & Links */
        .form-check-input {
            cursor: pointer;
            border-color: #cbd5e1;
        }

        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .form-check-label {
            font-size: 0.9rem;
            color: #64748b;
            cursor: pointer;
        }

        .link-primary {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .link-primary:hover {
            color: var(--primary-hover);
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .auth-visual {
                display: none !important;
            }
            .auth-form-side {
                background: #f1f5f9;
                padding: 20px;
            }
            .auth-form-card {
                background: #ffffff;
                padding: 36px 28px;
                border-radius: 24px;
                box-shadow: 0 20px 50px rgba(0, 0, 0, 0.05);
            }
        }
    </style>
</head>

<body data-pc-theme="light" data-bs-theme="light" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-layout="vertical" data-pc-direction="ltr"
    data-pc-theme_contrast="">
    <div class="auth-main">
        <div class="auth-wrapper">
            <!-- Visual Panel -->
            <div class="auth-visual">
                <div class="visual-content">
                    <h2>Join Our Community.</h2>
                    <p>Bắt đầu hành trình tăng trưởng mạng xã hội của bạn hôm nay. Đăng ký tài khoản hoàn toàn miễn phí.</p>
                    <div class="stat-cards">
                        <div class="stat-card">
                            <div class="stat-icon"><iconify-icon icon="solar:users-group-two-rounded-bold-duotone"></iconify-icon></div>
                            <div>
                                <div class="stat-label">Thành viên</div>
                                <div class="stat-value">10,000+</div>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><iconify-icon icon="solar:bolt-circle-bold-duotone" style="color: #fbbf24;"></iconify-icon></div>
                            <div>
                                <div class="stat-label">Hoàn thành</div>
                                <div class="stat-value">1M+ Đơn</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Panel -->
            <div class="auth-form-side">
                <div class="auth-form-card">
                    <div class="text-center mb-4">
                        <h3 class="auth-card-title">Đăng Ký</h3>
                        <p class="auth-card-subtitle">Vui lòng điền thông tin để tạo tài khoản</p>
                    </div>

                    @if($showGoogleLogin || $showZaloLogin)
                        <div class="d-flex flex-column gap-2">
                            @if($showGoogleLogin)
                                <button type="button" id="custom-google-login-btn" class="btn-social">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                                        <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                                        <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05" />
                                        <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335" />
                                    </svg>
                                    <span>Đăng ký với Google</span>
                                </button>
                                <div id="hidden-google-button" style="display: none;"></div>
                            @endif
                            @if($showZaloLogin)
                                <a href="{{ route('zalo.redirect') }}" class="btn-social btn-zalo">
                                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/9/91/Icon_of_Zalo.svg/2048px-Icon_of_Zalo.svg.png" alt="Zalo" style="width: 20px; height: 20px;">
                                    <span>Đăng ký với Zalo</span>
                                </a>
                            @endif
                        </div>
                        <div class="auth-divider"><span>HOẶC</span></div>
                    @endif

                    <form class="authForm" method="POST" action="{{ route('register.post') }}">
                        @csrf
                        @if($referralCode)
                            <input type="hidden" name="referral_code" value="{{ $referralCode }}">
                        @endif

                        <div class="mb-3">
                            <label class="form-label">Họ và tên</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <iconify-icon icon="solar:user-id-linear" class="fs-5"></iconify-icon>
                                </span>
                                <input type="text" name="name" class="form-control" placeholder="Họ và tên..." value="{{ old('name') }}" required>
                            </div>
                            @error('name')
                                <small class="text-danger mt-1 d-block">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tên đăng nhập</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <iconify-icon icon="solar:user-circle-linear" class="fs-5"></iconify-icon>
                                </span>
                                <input type="text" name="username" class="form-control" placeholder="Tên đăng nhập" value="{{ old('username') }}" required>
                            </div>
                            @error('username')
                                <small class="text-danger mt-1 d-block">{{ $message }}</small>
                            @enderror
                            <small class="text-muted" style="font-size: 0.8rem; margin-top: 4px; display: block;">Chỉ chứa chữ cái, số và dấu gạch dưới (_)</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <iconify-icon icon="solar:letter-linear" class="fs-5"></iconify-icon>
                                </span>
                                <input type="email" name="email" class="form-control" placeholder="example@gmail.com" value="{{ old('email') }}" required>
                            </div>
                            @error('email')
                                <small class="text-danger mt-1 d-block">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Số điện thoại</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <iconify-icon icon="solar:phone-linear" class="fs-5"></iconify-icon>
                                </span>
                                <input type="text" name="phone" class="form-control" placeholder="0123456789" value="{{ old('phone') }}" required>
                            </div>
                            @error('phone')
                                <small class="text-danger mt-1 d-block">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mật khẩu</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <iconify-icon icon="solar:key-linear" class="fs-5"></iconify-icon>
                                </span>
                                <input type="password" name="password" class="form-control" placeholder="Nhập mật khẩu" required>
                            </div>
                            @error('password')
                                <small class="text-danger mt-1 d-block">{{ $message }}</small>
                            @enderror
                            <small class="text-muted" style="font-size: 0.8rem; margin-top: 4px; display: block;">Phải bao gồm chữ in hoa, chữ thường, số và ký tự đặc biệt</small>
                        </div>

                        @if($recaptchaEnabled)
                            <div class="mb-4">
                                <div class="g-recaptcha" data-sitekey="{{ $recaptchaSiteKey }}"></div>
                                @error('g-recaptcha-response')
                                    <small class="text-danger mt-1 d-block">{{ $message }}</small>
                                @enderror
                            </div>
                        @endif

                        <div class="d-grid mb-3">
                            <button class="btn" id="submit-register-btn" type="submit">
                                Đăng ký <iconify-icon icon="solar:user-plus-linear" class="fs-5 ms-1"></iconify-icon>
                            </button>
                        </div>

                        <div class="text-center mt-4 auth-switch-link">
                            <span class="text-muted" style="font-size: 0.95rem;">Đã có tài khoản? </span>
                            <a href="{{ route('login') }}" class="link-primary">Đăng nhập ngay</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
        <script src="{{ asset('frontend/template/frontend/js/plugins/popper.min.js') }}"></script>
        <script src="{{ asset('frontend/template/frontend/js/plugins/simplebar.min.js') }}"></script>
        <script src="{{ asset('frontend/template/frontend/js/plugins/bootstrap.min.js') }}"></script>
        <script src="{{ asset('frontend/template/frontend/js/icon/custom-font.js') }}"></script>
        <script src="{{ asset('frontend/template/frontend/js/script.js') }}"></script>
        <script src="{{ asset('frontend/template/frontend/js/theme.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.3/dist/sweetalert2.min.js"></script>
        <script src="{{ asset('js/quyetcoder2k3-toast.js') }}?v={{ time() }}"></script>
        <script>window.__REGISTER_CONFIG__ = @json($registerConfig);</script>
        <script src="{{ asset('js/auth-register.js') }}?v={{ time() }}"></script>
    </div>
</body>

</html>