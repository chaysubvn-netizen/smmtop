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
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/quyetcoder2k3-toast.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/inter/inter.css') }}" id="main-font-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/phosphor/duotone/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/fontawesome.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/material.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style.css') }}" id="main-style-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style-preset.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-common.css') }}">
</head>

<body data-pc-theme="light" data-bs-theme="light" data-pc-preset="preset-1" data-pc-sidebar-caption="true" data-pc-layout="vertical" data-pc-direction="ltr"
    data-pc-theme_contrast="">
    <div class="auth-main">
        <div class="auth-wrapper v1">
            <div class="auth-form">
                <div class="card my-5">
                    <div class="card-body">
                        <form class="authForm" method="POST" action="{{ route('password.forgot.post') }}">
                            @csrf
                            <div class="text-center">
                                <a href="{{ route('client.order') }}"><img class="hei-75" src="{{ $logoUrl }}"
                                        alt="img" /></a>
                            </div>
                            <h5 class="text-center fw-semibold mb-3 text-uppercase">Quên mật khẩu</h5>
                            <p class="text-center text-muted mb-4">Nhập email của bạn để nhận link đặt lại mật khẩu</p>
                            <div class="mb-2">
                                <label class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope fs-6"></i></span>
                                    <input type="email" name="email" class="form-control"
                                        placeholder="example@gmail.com" value="{{ old('email') }}" required>
                                </div>
                                @error('email')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="d-grid mt-4">
                                <button class="btn btn-default fw-semibold" type="submit">
                                    <i class="fas fa-paper-plane fs-6 me-1"></i> Gửi link đặt lại mật khẩu
                                </button>
                            </div>
                            <div class="d-flex justify-content-center align-items-center mt-4">
                                <h6 class="fw-medium mb-0">Nhớ mật khẩu? <a href="{{ route('login') }}"
                                        class="link-primary fw-semibold">Đăng nhập</a></h6>
                            </div>
                        </form>
                    </div>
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
        <script src="{{ asset('js/quyetcoder2k3-toast.js') }}?v={{ time() }}"></script>
        <script>window.__FORGOT_CONFIG__ = @json($forgotConfig);</script>
        <script src="{{ asset('js/auth-forgot.js') }}?v={{ time() }}"></script>
    </div>
</body>

</html>