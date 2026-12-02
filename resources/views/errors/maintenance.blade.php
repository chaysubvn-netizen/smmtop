<!DOCTYPE html>
<html lang="vi" translate="no">

<head>
    <title>{{ $seoTitle }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $siteDescription }}">
    <link rel="icon" type="image/x-icon" href="{{ $favicon }}">

    <link rel="stylesheet" href="{{ asset('css/quyetcoder2k3-toast.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/inter/inter.css') }}" id="main-font-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/phosphor/duotone/style.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/tabler-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/feather.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/fonts/fontawesome.css') }}">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style.css') }}" id="main-style-link">
    <link rel="stylesheet" href="{{ asset('frontend/template/frontend/css/style-preset.css') }}">
    <link rel="stylesheet" href="{{ asset('css/maintenance.css') }}">
</head>

<body>
    <div class="maintenance-wrapper">
        <div class="maintenance-card">
            <div class="maintenance-header pb-0">
                <a href="{{ url('/') }}" class="d-inline-block mb-4">
                    <img class="maintenance-logo-img mx-auto" src="{{ $logoUrl }}" alt="{{ $siteName }}">
                </a>
                <div class="mb-4">
                    <div class="avtar avtar-xl bg-light-warning text-warning rounded-circle mx-auto animate-pulse">
                        <i class="ti ti-settings-automation display-4"></i>
                    </div>
                </div>
                <h3 class="mb-3 text-dark fw-bolder">HỆ THỐNG ĐANG BẢO TRÌ</h3>
                <p class="text-muted px-4 mb-4" style="line-height: 1.6;">
                    Chúng tôi đang tiến hành bảo trì định kỳ để tối ưu hóa hiệu suất và mang đến trải nghiệm tốt nhất
                    cho Quý khách.<br>
                    Website sẽ quay trở lại hoạt động trong thời gian sớm nhất.<br>
                    Xin chân thành cáo lỗi vì sự bất tiện này!
                </p>
            </div>

            <div class="maintenance-content pt-0">
                <div class="divider d-flex align-items-center my-4">
                    <span class="badge bg-light-secondary text-secondary rounded-pill px-3 py-2 fw-normal border">
                        <i class="ti ti-headset me-1"></i> Kênh hỗ trợ khách hàng
                    </span>
                </div>

                <div class="contact-grid">
                    @if($adminEmail)
                        <a href="mailto:{{ $adminEmail }}" class="contact-item">
                            <div class="contact-icon bg-light-danger text-danger">
                                <i class="ti ti-mail"></i>
                            </div>
                            <div class="contact-info">
                                <h6 class="text-dark">Email Support</h6>
                                <span class="text-break">{{ $adminEmail }}</span>
                            </div>
                        </a>
                    @endif
                    @if($adminPhone)
                        <a href="tel:{{ $adminPhone }}" class="contact-item">
                            <div class="contact-icon bg-light-success text-success">
                                <i class="ti ti-phone"></i>
                            </div>
                            <div class="contact-info">
                                <h6 class="text-dark">Hotline</h6>
                                <span>{{ $adminPhone }}</span>
                            </div>
                        </a>
                    @endif
                    @if($zaloUrl)
                        <a href="{{ $zaloUrl }}" target="_blank" class="contact-item">
                            <div class="contact-icon bg-light-primary text-primary">
                                <span class="fw-bold" style="font-family: Arial, sans-serif;">Z</span>
                            </div>
                            <div class="contact-info">
                                <h6 class="text-dark">Zalo Chat</h6>
                                <span>Hỗ trợ 24/7</span>
                            </div>
                        </a>
                    @endif
                    @if($telegramUrl)
                        <a href="{{ $telegramUrl }}" target="_blank" class="contact-item">
                            <div class="contact-icon bg-light-info text-info">
                                <i class="ti ti-brand-telegram"></i>
                            </div>
                            <div class="contact-info">
                                <h6 class="text-dark">Telegram</h6>
                                <span>{{ $site->admin_telegram ?? '' }}</span>
                            </div>
                        </a>
                    @endif
                </div>

                <div class="mt-5 text-center">
                    <button type="button" class="btn btn-dark rounded-pill px-4 py-2 shadow-sm" data-bs-toggle="modal"
                        data-bs-target="#adminLoginModal">
                        <i class="ti ti-lock me-2"></i> Truy cập Ace
                    </button>
                    <div class="mt-3">
                        <small class="text-muted fs-12">Copyright &copy; {{ date('Y') }} {{ $siteName }}. All rights
                            reserved.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="adminLoginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Quản trị viên</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="admin-login-form">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">TÊN ĐĂNG NHẬP</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="ti ti-user"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" id="admin_username"
                                    name="username" placeholder="Nhập username" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">MẬT KHẨU</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="ti ti-lock"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="admin_password"
                                    name="password" placeholder="Nhập password" required>
                            </div>
                        </div>
                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                            <label class="form-check-label text-sm" for="remember">Ghi nhớ đăng nhập</label>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-dark w-100 py-2 fw-bold shadow-sm">
                                <i class="ti ti-login me-2"></i> Đăng nhập
                            </button>
                        </div>
                    </form>

                    <form id="admin-2fa-form" style="display: none;">
                        <div class="text-center mb-4">
                            <div class="avtar avtar-lg bg-light-primary text-primary rounded-circle mx-auto mb-3">
                                <i class="ti ti-shield-lock fs-2"></i>
                            </div>
                            <h5>Xác thực bảo mật</h5>
                            <p class="text-muted small mb-0">Nhập mã từ Google Authenticator</p>
                        </div>
                        <div class="mb-4">
                            <input type="text" id="admin_2fa_code"
                                class="form-control form-control-lg text-center fw-bold fs-3 text-primary" maxlength="6"
                                placeholder="000000" style="letter-spacing: 5px;">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary fw-bold py-2">Xác nhận</button>
                            <button type="button" id="back-to-login-btn" class="btn btn-light py-2">Quay lại</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('frontend/template/frontend/js/plugins/bootstrap.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.js"></script>
    <script src="{{ asset('js/quyetcoder2k3-toast.js') }}?v={{ time() }}"></script>
    <script>window.__MAINTENANCE_CONFIG__ = @json($maintenanceConfig);</script>
    <script src="{{ asset('js/maintenance.js') }}?v={{ time() }}"></script>
</body>

</html>