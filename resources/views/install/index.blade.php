<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cài đặt hệ thống</title>
    <link rel="stylesheet" href="{{ asset('css/install.css') }}?v={{ filemtime(public_path('css/install.css')) }}">
</head>
<body>
<div class="auth-shell">
    <section class="auth-showcase">
        <a href="/" class="home-link">← Về trang chủ</a>
        <div class="welcome-badge">✣ CÀI ĐẶT HỆ THỐNG</div>
        <div class="showcase-main">
            <h1>Khởi tạo website<br>của riêng bạn.</h1>
            <p>Thiết lập tài khoản quản trị và dữ liệu hệ thống chỉ trong một bước đơn giản.</p>
            <ul>
                <li><span>⚡</span> Cấu hình tự động, nhanh chóng</li>
                <li><span>✓</span> Tạo tài khoản quản trị an toàn</li>
                <li><span>↻</span> Khởi tạo dữ liệu hệ thống mặc định</li>
            </ul>
            <div class="testimonial">
                <div>★★★★★</div>
                <i>“Mọi thứ đã sẵn sàng. Hãy bắt đầu xây dựng hệ thống của bạn.”</i>
                <small>SMM Panel Website Installer</small>
            </div>
        </div>
        <div class="numbers">
            <div><b>01</b><span>XÁC NHẬN DOMAIN</span></div>
            <div><b>02</b><span>TẠO QUẢN TRỊ</span></div>
            <div><b>03</b><span>HOÀN TẤT</span></div>
        </div>
    </section>

    <main class="auth-main">
        <div class="auth-box">
            <a href="/" class="mobile-brand"><b>SMM Panel</b></a>
            <div class="auth-badge">CÀI ĐẶT AN TOÀN</div>
            <h2>Cấu Hình Website</h2>
            <p class="auth-subtitle">Tạo tài khoản quản trị để bắt đầu sử dụng.</p>

            @if(isset($error))
                <div class="notice danger"><b>Chưa thể cài đặt</b><span>{{ $error }}</span></div>
            @elseif(isset($is_child) && $is_child)
                <div class="notice info"><b>Website Con</b><span>Nhập mã kích hoạt được cấp từ website mẹ.</span></div>
            @else
                <div class="notice success"><b>Website Chính</b><span>Hệ thống đã nhận diện đúng tên miền chính.</span></div>
            @endif
            @if(session('error'))<div class="notice danger"><b>Có lỗi xảy ra</b><span>{{ session('error') }}</span></div>@endif

            <form class="authForm" method="POST" action="{{ route('install.store') }}" novalidate>
                @csrf
                <div class="form-grid">
                    <label class="field full">
                        <span>TÊN MIỀN HIỆN TẠI</span>
                        <div class="control"><i>◎</i><input value="{{ $currentDomain ?? request()->getHost() }}" readonly></div>
                    </label>

                    @if(isset($is_child) && $is_child)
                    <label class="field full">
                        <span>MÃ KÍCH HOẠT <em>*</em></span>
                        <div class="control"><i>◇</i><input name="activation_key" value="{{ old('activation_key') }}" placeholder="Nhập API Key từ website mẹ" required></div>
                        @error('activation_key')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    @endif

                    <label class="field">
                        <span>HỌ VÀ TÊN <em>*</em></span>
                        <div class="control"><i>♙</i><input name="name" value="{{ old('name', 'Quản Trị Viên') }}" placeholder="Nguyễn Văn A" required></div>
                        @error('name')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field">
                        <span>TÊN ĐĂNG NHẬP <em>*</em></span>
                        <div class="control"><i>＠</i><input name="username" value="{{ old('username', 'admin') }}" placeholder="admin" pattern="[a-zA-Z0-9_]+" required></div>
                        @error('username')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field">
                        <span>EMAIL QUẢN TRỊ <em>*</em></span>
                        <div class="control"><i>✉</i><input type="email" name="email" value="{{ old('email', 'admin@gmail.com') }}" placeholder="admin@example.com" required></div>
                        @error('email')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field">
                        <span>SỐ ĐIỆN THOẠI <em>*</em></span>
                        <div class="control"><i>◫</i><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="0123456789" required></div>
                        @error('phone')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field">
                        <span>MẬT KHẨU <em>*</em></span>
                        <div class="control"><i>▣</i><input id="install-password" type="password" name="password" placeholder="••••••••" autocomplete="new-password" required><button class="password-toggle" type="button">Hiện</button></div>
                        <div class="strength"><i></i><i></i><i></i><i></i><small>Chưa nhập mật khẩu</small></div>
                        @error('password')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label class="field">
                        <span>XÁC NHẬN MẬT KHẨU <em>*</em></span>
                        <div class="control"><i>▣</i><input id="install-password-confirm" type="password" name="password_confirmation" placeholder="••••••••" autocomplete="new-password" required></div>
                        <small class="field-error confirm-error" hidden>Mật khẩu xác nhận không khớp.</small>
                    </label>
                </div>
                <button class="install-button" type="submit" @disabled(isset($error))><span>Bắt đầu cài đặt</span><b>→</b></button>
                <p class="install-note">Quá trình cài đặt có thể mất vài giây.</p>
            </form>
        </div>
    </main>
</div>
<div class="install-modal" hidden><div class="modal-card"><div class="modal-icon"></div><h3></h3><p></p><button type="button">Đóng</button></div></div>
<script src="{{ asset('js/install.js') }}?v={{ filemtime(public_path('js/install.js')) }}"></script>
</body>
</html>