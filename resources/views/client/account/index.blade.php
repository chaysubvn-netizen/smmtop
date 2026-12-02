@extends('client.layouts.app')

@section('title', 'Thông tin tài khoản')

@section('content')
{{-- Meta for client-account.js --}}
<div id="account-page-meta" class="d-none"
     data-site-name="{{ $site ? e($site->site_name) : config('app.name') }}"
     data-user-email="{{ $user->email }}"
     data-gen2fa-url="{{ route('client.account.generate-2fa') }}"
     data-dis2fa-url="{{ route('client.account.disable-2fa') }}"
     data-resend-email-url="{{ route('verification.send') }}"></div>
     
            <div class="row">
                <div class="col-lg-5 col-xxl-3 mb-4">
                    <div class="card account-summary-card mb-4 border-0 shadow-sm p-4 rounded-4">
                        <!-- Top Header Section: Profile Details -->
                        <div class="d-flex align-items-center gap-3 pb-4 border-bottom border-light-subtle">
                            <div class="position-relative cursor-pointer" onclick="document.getElementById('user-avatar-file').click()" style="width: 64px; height: 64px;">
                                <img id="user-avatar-preview" class="account-summary-avatar" 
                                    src="{{ $user->avatar ? asset($user->avatar) : 'https://ui-avatars.com/api/?background=1e293b&color=ffffff&name=' . urlencode($user->name) }}" 
                                    alt="{{ $user->name }}" />
                                
                                <!-- Camera Upload Overlay Badge -->
                                <span class="position-absolute bottom-0 end-0 bg-primary rounded-circle d-flex align-items-center justify-content-center border border-white" 
                                    style="width: 22px; height: 22px; transform: translate(15%, 15%); box-shadow: 0 2px 6px rgba(70,128,255,0.35);">
                                    <iconify-icon icon="solar:camera-bold" class="text-white" style="font-size: 11px;"></iconify-icon>
                                </span>
                                
                                <input type="file" id="user-avatar-file" accept="image/*" onchange="uploadAvatar(this)" style="display:none;">
                            </div>
                            <div class="d-flex flex-column justify-content-center overflow-hidden">
                                <div class="fw-bold text-dark text-truncate mb-1" style="font-size: 16px; letter-spacing: -0.2px;">
                                    {{ $user->name }}
                                </div>
                                <div class="text-muted text-truncate d-flex align-items-center gap-1" style="font-size: 13px;">
                                    <iconify-icon icon="solar:letter-linear" class="text-secondary"></iconify-icon>
                                    {{ $user->email }}
                                </div>
                            </div>
                        </div>

                        <!-- Sidebar Vertical Tab Controls -->
                        <div class="nav flex-column nav-pills gap-3 mt-4" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                            
                            <!-- Tab Item 1: Account Info -->
                            <button class="nav-link active w-100 text-start border-0 p-3 rounded-4 d-flex align-items-center gap-3 transition-all account-nav-item" 
                                    id="profile-tab-1" data-bs-toggle="pill" data-bs-target="#profile-1" type="button" role="tab" aria-controls="profile-1" aria-selected="true">
                                <div class="account-nav-icon-wrapper rounded-3 d-flex align-items-center justify-content-center bg-primary-light" 
                                     style="width: 44px; height: 44px; flex-shrink: 0; border-radius: 12px !important;">
                                    <iconify-icon icon="solar:user-circle-bold-duotone" class="fs-3"></iconify-icon>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="account-nav-title fw-bold text-dark" style="font-size: 15px;">Tài khoản</span>
                                    <span class="account-nav-subtitle text-muted" style="font-size: 12px; font-weight: 500;">Thông tin cá nhân</span>
                                </div>
                            </button>

                            <!-- Tab Item 2: Security (Password, 2FA, PIN) -->
                            <button class="nav-link w-100 text-start border-0 p-3 rounded-4 d-flex align-items-center gap-3 transition-all account-nav-item" 
                                    id="profile-tab-2" data-bs-toggle="pill" data-bs-target="#profile-2" type="button" role="tab" aria-controls="profile-2" aria-selected="false">
                                <div class="account-nav-icon-wrapper rounded-3 d-flex align-items-center justify-content-center bg-danger-light" 
                                     style="width: 44px; height: 44px; flex-shrink: 0; border-radius: 12px !important;">
                                    <iconify-icon icon="solar:shield-keyhole-bold-duotone" class="fs-3"></iconify-icon>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="account-nav-title fw-bold text-dark" style="font-size: 15px;">Bảo mật</span>
                                    <span class="account-nav-subtitle text-muted" style="font-size: 12px; font-weight: 500;">Mã PIN & 2FA</span>
                                </div>
                            </button>

                            <!-- Tab Item 3: Activities -->
                            <button class="nav-link w-100 text-start border-0 p-3 rounded-4 d-flex align-items-center gap-3 transition-all account-nav-item" 
                                    id="profile-tab-3" data-bs-toggle="pill" data-bs-target="#profile-3" type="button" role="tab" aria-controls="profile-3" aria-selected="false">
                                <div class="account-nav-icon-wrapper rounded-3 d-flex align-items-center justify-content-center bg-success-light" 
                                     style="width: 44px; height: 44px; flex-shrink: 0; border-radius: 12px !important;">
                                    <iconify-icon icon="solar:history-bold-duotone" class="fs-3"></iconify-icon>
                                </div>
                                <div class="d-flex flex-column">
                                    <span class="account-nav-title fw-bold text-dark" style="font-size: 15px;">Hoạt động</span>
                                    <span class="account-nav-subtitle text-muted" style="font-size: 12px; font-weight: 500;">Lịch sử thao tác</span>
                                </div>
                            </button>

                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 mb-3">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary-light text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: rgba(var(--bs-primary-rgb), 0.1);">
                                    <iconify-icon icon="solar:wallet-linear" class="fs-3"></iconify-icon>
                                </div>
                                <div>
                                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500;">Số dư ví khả dụng</small>
                                    <h4 class="mb-0 dhAmount" data-amount="{{ $user->balance }}" style="color: var(--bs-primary); font-weight: 700;">
                                        {{ number_format($user->balance, 0, ',', '.') }} VNĐ
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7 col-xxl-9">
                    <div class="tab-content" id="myTabContent">
                <div class="tab-pane show active" id="profile-1" role="tabpanel" aria-labelledby="profile-tab-1">
                    
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-transparent border-bottom border-light-subtle py-3">
                                <h5 class="card-title fw-bold mb-0 d-flex align-items-center gap-2" style="font-size: 16px;">
                                    <iconify-icon icon="solar:document-text-linear" class="fs-5 text-primary"></iconify-icon>
                                    Cập nhật thông tin tài khoản
                                </h5>
                            </div>
                            <div class="card-body">
                                <form class="action-form" action="{{ route('client.account.update-info') }}"
                                        method="POST" data-confirm="false">
                                        @csrf
                                        <div class="row">
                                            <div class="col-sm-6">
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold">Họ và tên</label>
                                                    <div class="col-sm-9">
                                                        <input type="text" class="form-control" name="name"
                                                            placeholder="Họ và tên" value="{{ $user->name }}" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold">Tên người
                                                        dùng</label>
                                                    <div class="col-sm-9">
                                                        <input type="text" class="form-control"
                                                            value="{{ $user->username }}" disabled>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold" required>Số điện
                                                        thoại</label>
                                                    <div class="col-sm-9">
                                                        <input type="tel" class="form-control" name="phone"
                                                            placeholder="Nhập số điện thoại" value="{{ $user->phone }}"
                                                            required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold"
                                                        required>Email</label>
                                                    <div class="col-sm-9">
                                                        <div class="input-group" style="height: 44px !important; border: 1px solid #e2e8f0 !important; border-radius: 10px !important; overflow: hidden; background: #ffffff;">
                                                            <input type="email" class="form-control" name="email"
                                                                placeholder="Nhập Email của bạn" value="{{ $user->email }}"
                                                                required style="height: 100% !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; padding: 10px 14px !important; font-size: 14px;">
                                                            <span class="d-flex align-items-center px-3" style="background: #ffffff; border-left: 1px solid #e2e8f0 !important; height: 100% !important;">
                                                                @if($user->hasVerifiedEmail())
                                                                    <span class="badge bg-success" style="padding: 6px 12px; font-size: 11px; border-radius: 6px;">
                                                                        <iconify-icon icon="solar:check-circle-linear" class="me-1"></iconify-icon>Đã xác thực
                                                                    </span>
                                                                @else
                                                                    <span class="badge bg-warning" style="padding: 6px 12px; font-size: 11px; border-radius: 6px;">
                                                                        <iconify-icon icon="solar:danger-circle-linear" class="me-1"></iconify-icon>Chưa xác thực
                                                                    </span>
                                                                @endif
                                                            </span>
                                                        </div>
                                                        @if(!$user->hasVerifiedEmail())
                                                            <div class="alert alert-warning mt-2 mb-0 py-2 px-3">
                                                                <div class="d-flex align-items-center justify-content-between">
                                                                    <div class="d-flex align-items-center">
                                                                        <iconify-icon icon="solar:danger-circle-linear" class="me-2"></iconify-icon>
                                                                        <small class="mb-0">Email chưa được xác thực</small>
                                                                    </div>
                                                                    <button type="button" class="btn btn-sm btn-primary" id="resendVerificationEmailBtn">
                                                                        <iconify-icon icon="solar:letter-linear" class="me-1"></iconify-icon>Gửi email xác thực
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold">Ngày sinh nhật</label>
                                                    <div class="col-sm-9">
                                                        <input type="date" class="form-control" name="birthday"
                                                            placeholder="Chọn ngày sinh nhật" 
                                                            value="{{ $user->birthday ? \Carbon\Carbon::parse($user->birthday)->format('Y-m-d') : '' }}"
                                                            max="{{ \Carbon\Carbon::today()->format('Y-m-d') }}"
                                                            min="1900-01-01">
                                                        <small class="text-muted">Chọn ngày sinh nhật của bạn để nhận quà đặc biệt</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <button type="submit" class="btn btn-default"><i
                                                    class="ti ti-device-floppy me-2 fs-6"></i>Cập nhật</button>
                                        </div>
                                    </form>
                            </div>
                        </div>
                    </div>
<div class="tab-pane" id="profile-2" role="tabpanel" aria-labelledby="profile-tab-2">
                    <div class="row">
                        <div class="col-md-6">
                            <form class="action-form" action="{{ route('client.account.change-password') }}"
                                method="POST" data-reload="true" data-title="Xác nhận thay đổi mật khẩu?"
                                data-message="Bạn có thật sự muốn thay đổi mật khẩu không? Hãy chắc chắn rằng bạn đã lưu lại mật khẩu mới trước khi xác nhận.">
                                @csrf
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title text-uppercase">Đổi mật khẩu</h5>
                                    </div>
                                    <div class="card-body">
                                        <div
                                            class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3">
                                            <ul class="list-unstyled f-13 fw-semibold mb-0">
                                                <li class="mb-1"><iconify-icon icon="solar:check-circle-linear" class="text-success f-16 me-2"></iconify-icon> Mật khẩu
                                                    phải có ít nhất 8 ký tự</li>
                                                <li class="mb-1"><iconify-icon icon="solar:check-circle-linear" class="text-success f-16 me-2"></iconify-icon> Ít nhất 1
                                                    chữ cái thường (a-z)</li>
                                                <li class="mb-1"><iconify-icon icon="solar:check-circle-linear" class="text-success f-16 me-2"></iconify-icon> Ít nhất 1
                                                    chữ cái viết hoa (A-Z)</li>
                                                <li class="mb-1"><iconify-icon icon="solar:check-circle-linear" class="text-success f-16 me-2"></iconify-icon> Ít nhất 1 số
                                                    (0-9)</li>
                                                <li><iconify-icon icon="solar:check-circle-linear" class="text-success f-16 me-2"></iconify-icon> Ít nhất 1 ký
                                                    tự đặc biệt</li>
                                            </ul>
                                        </div>
                                        <div class="row mb-3">
                                            <label class="col-sm-3 col-form-label fw-semibold" required>Mật khẩu hiện
                                                tại</label>
                                            <div class="col-sm-9">
                                                <input type="password" class="form-control" name="current_password"
                                                    placeholder="Nhập mật khẩu hiện tại" required>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <label class="col-sm-3 col-form-label fw-semibold" required>Mật khẩu
                                                mới</label>
                                            <div class="col-sm-9">
                                                <input type="password" class="form-control" name="new_password"
                                                    placeholder="Nhập mật khẩu mới" required>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <label class="col-sm-3 col-form-label fw-semibold" required>Xác nhận mật khẩu
                                                mới</label>
                                            <div class="col-sm-9">
                                                <input type="password" class="form-control" name="confirm_password"
                                                    placeholder="Nhập lại mật khẩu mới để xác nhận" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer text-end px-0 py-0">
                                        <div class="text-end p-3">
                                            <button type="submit" class="btn btn-default"><iconify-icon icon="solar:lock-password-linear" class="me-2 fs-6"></iconify-icon>Đổi mật khẩu</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <form class="action-form" action="{{ route('client.account.enable-2fa') }}" method="POST"
                                data-confirm="false" data-reload="true">
                                @csrf
                                <input type="hidden" name="twofactor_method" value="googleAuthenticator"
                                    id="twofactor_method_input">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title text-uppercase">Xác thực 2 yếu tố</h5>
                                    </div>
                                    <div class="card-body">
                                        @if ($user->two_factor_enabled)
                                            <div
                                                class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3 mb-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0 me-3">
                                                        <iconify-icon icon="solar:shield-check-linear" class="f-24 text-success"></iconify-icon>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 fw-semibold text-success">Xác thực 2 yếu tố đã được
                                                            kích hoạt</h6>
                                                        <p class="mb-0 f-13">Tài khoản của bạn đang được bảo vệ bởi Google
                                                            Authenticator</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end p-3">
                                                <button type="button" class="btn btn-danger" onclick="disable2FA()"><iconify-icon icon="solar:shield-warning-linear" class="me-2 fs-6"></iconify-icon>Tắt xác thực</button>
                                            </div>
                                        @else
                                            <h5 class="text-center">Chọn các phương thức xác minh dưới đây</h5>
                                            <div class="row d-flex justify-content-center align-items-center">
                                                <div class="col-6 col-md-4 mb-2">
                                                    <div class="offer-check w-100 select-item">
                                                        <div class="form-check">
                                                            <input type="radio" name="twofactor_method_radio"
                                                                id="googleAuthenticator" value="googleAuthenticator"
                                                                class="form-check-input input-primary d-none" checked />
                                                            <label class="form-check-label p-2 w-100"
                                                                for="googleAuthenticator"
                                                                onclick="select2FAMethod('googleAuthenticator')">
                                                                <div class="d-flex flex-column align-items-center">
                                                                    <img class="wid-40 rounded-3 mb-2"
                                                                        src="https://upload.wikimedia.org/wikipedia/commons/thumb/8/84/Google_Authenticator_%28April_2023%29.svg/2048px-Google_Authenticator_%28April_2023%29.svg.png">
                                                                    <div class="f-14 fw-semibold text-center">
                                                                        Google Authenticator
                                                                    </div>
                                                                </div>
                                                            </label>

                                                            <img src="https://cdn-icons-png.flaticon.com/128/10629/10629607.png"
                                                                class="select-checkmark-img" />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Google Authenticator Setup -->
                                            <div id="menuFormGoogleAuthenticator" style="display: none">
                                                <div class="info-orc-qr bg-primary text-center mb-3 p-3">
                                                    <h5 class="info-qr-title text-uppercase text-white mb-3">Quét mã QR để
                                                        nhận mã xác thực</h5>
                                                    <div class="qrcode_scan_container">
                                                        <div class="qrcode_scan">
                                                            <div class="qrcode_image">
                                                                <img class="image-qr-code" id="qrCodeImage"
                                                                    src="" alt="QR Code">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold">Two-Factor
                                                        Secret</label>
                                                    <div class="col-sm-9">
                                                        <div class="input-group">
                                                            <input type="text" class="form-control"
                                                                id="twoFactorSecret" value="" readonly>
                                                            <button type="button" class="btn btn-default"
                                                                onclick="copySecret(this)" data-bs-toggle="tooltip"
                                                                title="Sao chép">
                                                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Authentication Code Input -->
                                            <div id="menuFormTwofactor" style="display: none">
                                                <div class="row mb-3">
                                                    <label class="col-sm-3 col-form-label fw-semibold" required>Mã xác
                                                        thực</label>
                                                    <div class="col-sm-9">
                                                        <div class="input-group">
                                                            <input type="text" class="form-control" autocomplete="off"
                                                                name="authentication_code"
                                                                placeholder="Nhập mã xác thực để kích hoạt"
                                                                maxlength="6">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                    @if (!$user->two_factor_enabled)
                                        <div class="card-footer px-0 py-0">
                                            <div class="text-end p-3">
                                                <button type="button" class="btn btn-default" onclick="generate2FA()"
                                                    id="generate2FABtn"><iconify-icon icon="solar:qr-code-linear" class="me-2 fs-6"></iconify-icon>Tạo mã
                                                    QR</button>
                                                <button type="submit" class="btn btn-default" id="enable2FABtn"
                                                    style="display: none;"><iconify-icon icon="solar:shield-keyhole-linear" class="me-2 fs-6"></iconify-icon>Bật xác
                                                    thực</button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </form>
                            
                            @if($paymentPinRequired ?? true)
                            <form class="action-form mt-4" action="{{ route('client.account.set-payment-pin') }}"
                                method="POST" data-reload="true" data-confirm="false">
                                @csrf
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title text-uppercase">Mã PIN thanh toán</h5>
                                    </div>
                                    <div class="card-body">
                                        @if($user->hasPaymentPin())
                                            <div
                                                class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3 mb-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0 me-3">
                                                        <iconify-icon icon="solar:shield-check-linear" class="f-24 text-success"></iconify-icon>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 fw-semibold text-success">Mã PIN đã được đặt</h6>
                                                        <p class="mb-0 f-13">Mã PIN sẽ được yêu cầu khi rút tiền hoặc thanh toán đơn hàng lớn</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mb-3">
                                                <label class="col-sm-3 col-form-label fw-semibold" required>Mã PIN hiện
                                                    tại</label>
                                                <div class="col-sm-9">
                                                    <input type="password" class="form-control" name="current_pin"
                                                        placeholder="Nhập mã PIN hiện tại (6 chữ số)" maxlength="6" pattern="[0-9]{6}" required>
                                                    <small class="text-muted">Nhập 6 chữ số</small>
                                                </div>
                                            </div>
                                        @else
                                            <div
                                                class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mb-4">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0 me-3">
                                                        <iconify-icon icon="solar:danger-triangle-linear" class="f-24 text-warning"></iconify-icon>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="mb-1 fw-semibold text-warning">Chưa đặt mã PIN</h6>
                                                        <p class="mb-0 f-13">Bạn cần đặt mã PIN để có thể đặt hàng và rút tiền</p>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                        <div class="row mb-3">
                                            <label class="col-sm-3 col-form-label fw-semibold" required>Mã PIN mới</label>
                                            <div class="col-sm-9">
                                                <input type="password" class="form-control" name="new_pin"
                                                    placeholder="Nhập mã PIN mới (6 chữ số)" maxlength="6" pattern="[0-9]{6}" required>
                                                <small class="text-muted">Mã PIN phải có đúng 6 chữ số (0-9)</small>
                                            </div>
                                        </div>
                                        <div class="row mb-3">
                                            <label class="col-sm-3 col-form-label fw-semibold" required>Xác nhận mã PIN
                                                mới</label>
                                            <div class="col-sm-9">
                                                <input type="password" class="form-control" name="confirm_pin"
                                                    placeholder="Nhập lại mã PIN mới" maxlength="6" pattern="[0-9]{6}" required>
                                                <small class="text-muted">Nhập lại mã PIN để xác nhận</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer text-end px-0 py-0">
                                        <div class="text-end p-3">
                                            <button type="submit" class="btn btn-default"><iconify-icon icon="solar:key-linear" class="me-2 fs-6"></iconify-icon>{{ $user->hasPaymentPin() ? 'Đổi mã PIN' : 'Đặt mã PIN' }}</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="tab-pane" id="profile-3" role="tabpanel" aria-labelledby="profile-tab-3">
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title text-uppercase">Lịch sử hoạt động</h5>
                                </div>
                                <div class="card-body">
                                    @if ($activities->count() > 0)
                                        <div>
                                            @foreach ($activities as $activity)
                                                <div class="card feed-card mb-3">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-start">
                                                            <div class="flex-shrink-0">
                                                                <div class="border-feed bg-{{ $activity->activity_color }} me-3"
                                                                    style="width: 4px; min-height: 60px;"></div>
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <div
                                                                    class="d-flex align-items-center justify-content-between mb-2">
                                                                    <div class="d-flex align-items-center">
                                                                        <div
                                                                            class="avtar avtar-s btn-light-{{ $activity->activity_color }} me-2">
                                                                            <i
                                                                                class="{{ $activity->activity_icon }} f-16"></i>
                                                                        </div>
                                                                        <div>
                                                                            <h6 class="mb-0 fw-semibold">
                                                                                {{ $activity->activity_type_label }}</h6>
                                                                            <small
                                                                                class="text-muted">{{ $activity->description ?? 'N/A' }}</small>
                                                                        </div>
                                                                    </div>
                                                                    <div class="text-end">
                                                                        <small class="text-muted d-block">
                                                                            <iconify-icon icon="solar:clock-circle-linear" class="me-1"></iconify-icon>{{ $activity->created_at->diffForHumans() }}
                                                                        </small>
                                                                        <small
                                                                            class="text-muted">{{ $activity->created_at->format('d/m/Y H:i:s') }}</small>
                                                                    </div>
                                                                </div>

                                                                @if ($activity->metadata && isset($activity->metadata['changes']))
                                                                    <div class="mb-2">
                                                                        @foreach ($activity->metadata['changes'] as $field => $change)
                                                                            <span
                                                                                class="badge bg-light-info text-info me-1 mb-1">
                                                                                {{ ucfirst($field) }}:
                                                                                {{ $change['old'] }} →
                                                                                {{ $change['new'] }}
                                                                            </span>
                                                                        @endforeach
                                                                    </div>
                                                                @endif

                                                                <div class="d-flex align-items-center gap-3 mt-2">
                                                                    <div class="d-flex align-items-center">
                                                                        <i class="ti ti-map-pin me-1 text-muted"></i>
                                                                        <small
                                                                            class="text-muted">{{ $activity->ip_address ?? 'N/A' }}</small>
                                                                    </div>
                                                                    <div class="d-flex align-items-center">
                                                                        <i
                                                                            class="{{ $activity->device_icon }} me-1 text-muted"></i>
                                                                        <small
                                                                            class="text-muted">{{ $activity->device_label }}</small>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center py-5">
                                            <div class="avtar avtar-xl btn-light-secondary mx-auto mb-3">
                                                <i class="ti ti-activity f-24"></i>
                                            </div>
                                            <h5 class="mb-2">Chưa có hoạt động nào</h5>
                                            <p class="text-muted">Lịch sử hoạt động của bạn sẽ hiển thị tại đây</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
function uploadAvatar(input) {
    if (input.files && input.files[0]) {
        let formData = new FormData();
        formData.append('avatar', input.files[0]);
        formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

        $.ajax({
            url: '{{ route("client.account.update-avatar") }}',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                if (response.status === 'success') {
                    $('#user-avatar-preview').attr('src', response.avatar);
                    $('.user-avtar').attr('src', response.avatar);
                    
                    if (typeof quyetcoder2k3Toast !== 'undefined') {
                        quyetcoder2k3Toast.success(response.message);
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire('Thành công', response.message, 'success');
                    }
                } else {
                    if (typeof quyetcoder2k3Toast !== 'undefined') {
                        quyetcoder2k3Toast.error(response.message);
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire('Thất bại', response.message, 'error');
                    }
                }
            },
            error: function(xhr) {
                let message = 'Có lỗi xảy ra, vui lòng thử lại.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                if (typeof quyetcoder2k3Toast !== 'undefined') {
                    quyetcoder2k3Toast.error(message);
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire('Lỗi', message, 'error');
                }
            }
        });
    }
}
</script>
@endpush

