<!-- Bảo mật Tab -->
<div class="tab-pane fade" id="security" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-shield-lock me-2"></i>Cài đặt bảo mật hệ thống
            </h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-4">Cấu hình các tính năng bảo mật để bảo vệ hệ thống khỏi các cuộc tấn công
            </p>

            <!-- Bảo trì nâng cấp -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.05) 0%, rgba(251, 191, 36, 0.05) 100%); border: 2px solid rgba(245, 158, 11, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-warning me-2">
                        <i class="ti ti-tools f-16 text-warning"></i>
                    </div>
                    <span style="color: #f59e0b; font-weight: 600;">Bảo trì nâng cấp website</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #92400e !important;">Kích hoạt chế độ bảo trì để chặn truy cập website (chỉ admin có thể đăng nhập)</p>

                <div class="row g-3">
                    <!-- Bật chế độ bảo trì -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #f59e0b;">
                            Bật chế độ bảo trì nâng cấp
                        </label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="maintenance_enabled"
                                id="maintenance_enabled" value="1"
                                {{ old('maintenance_enabled', $site->maintenance_enabled ?? false) ? 'checked' : '' }}
                                onchange="updateSwitchLabel(this, 'maintenance_enabled_label')">
                            <label class="form-check-label" for="maintenance_enabled"
                                id="maintenance_enabled_label">
                                <span
                                    class="switch-status">{{ old('maintenance_enabled', $site->maintenance_enabled ?? false) ? 'Bật' : 'Tắt' }}</span>
                                <span class="text-muted">(<span
                                        class="switch-desc">{{ old('maintenance_enabled', $site->maintenance_enabled ?? false) ? 'Website đang bảo trì' : 'Website hoạt động bình thường' }}</span>)</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Khi bật, chỉ có quản trị viên mới có thể đăng nhập. Người dùng thường sẽ thấy trang bảo trì.
                        </small>
                    </div>

                    <!-- Khóa IP nếu đăng nhập sai quá nhiều lần (bảo trì) -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #f59e0b;">
                            Khóa IP nếu đăng nhập bảo trì sai quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_maintenance_login_attempts_ip"
                            value="{{ old('max_maintenance_login_attempts_ip', $site->max_maintenance_login_attempts_ip ?? 10) }}"
                            min="1" required
                            style="border-color: rgba(245, 158, 11, 0.3);"
                            onfocus="this.style.borderColor='#f59e0b'; this.style.boxShadow='0 0 0 0.2rem rgba(245, 158, 11, 0.25)';"
                            onblur="this.style.borderColor='rgba(245, 158, 11, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần để bảo mật tốt nhất</small>
                    </div>
                </div>
            </div>

            <!-- Bảo vệ chống Brute Force -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(220, 38, 38, 0.05) 0%, rgba(239, 68, 68, 0.05) 100%); border: 2px solid rgba(220, 38, 38, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-danger me-2">
                        <i class="ti ti-shield-check f-16 text-danger"></i>
                    </div>
                    <span style="color: #dc2626; font-weight: 600;">Bảo vệ chống Brute Force</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #991b1b !important;">Ngăn chặn tấn công scan tài khoản</p>

                <div class="row g-3">
                    <!-- Khóa IP nếu đăng nhập sai quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu đăng nhập sai mật khẩu quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_login_attempts_ip"
                            value="{{ old('max_login_attempts_ip', $site->max_login_attempts_ip ?? 20) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 5 lần để bảo mật tốt nhất</small>
                    </div>

                    <!-- Khóa tài khoản nếu đăng nhập sai quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa tài khoản nếu đăng nhập sai mật khẩu quá nhiều lần
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_login_attempts_account"
                            value="{{ old('max_login_attempts_account', $site->max_login_attempts_account ?? 100000000) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần để cân bằng bảo mật và trải
                            nghiệm</small>
                    </div>

                    <!-- Khóa IP nếu API KEY sai quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu API KEY sai quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_api_key_attempts_ip"
                            value="{{ old('max_api_key_attempts_ip', $site->max_api_key_attempts_ip ?? 20) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 20 lần để bảo vệ API</small>
                    </div>

                    <!-- Khóa IP nếu nhập sai 2FA quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu nhập sai 2FA quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_2fa_attempts_ip"
                            value="{{ old('max_2fa_attempts_ip', $site->max_2fa_attempts_ip ?? 10) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần</small>
                    </div>

                    <!-- Khóa IP nếu nhập sai OTP quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu nhập sai OTP quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_otp_attempts_ip"
                            value="{{ old('max_otp_attempts_ip', $site->max_otp_attempts_ip ?? 10) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần</small>
                    </div>

                    <!-- Khóa IP nếu tạo hóa đơn nạp tiền quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu tạo hóa đơn nạp tiền quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_deposit_attempts_ip"
                            value="{{ old('max_deposit_attempts_ip', $site->max_deposit_attempts_ip ?? 10) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần</small>
                    </div>

                    <!-- Khóa IP nếu yêu cầu khôi phục mật khẩu quá nhiều lần -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu yêu cầu khôi phục mật khẩu quá nhiều lần trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_password_reset_attempts_ip"
                            value="{{ old('max_password_reset_attempts_ip', $site->max_password_reset_attempts_ip ?? 10) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần</small>
                    </div>

                    <!-- Khóa IP nếu yêu cầu API không nằm trong Whitelist -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Khóa IP nếu yêu cầu API không nằm trong Whitelist API của User quá nhiều lần trong
                            15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_api_whitelist_attempts_ip"
                            value="{{ old('max_api_whitelist_attempts_ip', $site->max_api_whitelist_attempts_ip ?? 10) }}"
                            min="1" required
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Khuyến nghị: ≤ 10 lần</small>
                    </div>

                    <!-- Số lượng tài khoản có thể đăng ký tối đa của 1 IP -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #dc2626;">
                            Số lượng tài khoản có thể đăng ký tối đa của 1 IP
                        </label>
                        <input type="number" class="form-control" name="max_register_accounts_per_ip"
                            value="{{ old('max_register_accounts_per_ip', $site->max_register_accounts_per_ip ?? '') }}"
                            min="1" placeholder="Để trống = không giới hạn"
                            style="border-color: rgba(220, 38, 38, 0.3);"
                            onfocus="this.style.borderColor='#dc2626'; this.style.boxShadow='0 0 0 0.2rem rgba(220, 38, 38, 0.25)';"
                            onblur="this.style.borderColor='rgba(220, 38, 38, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Giới hạn số lượng tài khoản có thể đăng ký từ cùng một địa chỉ IP. Để trống nếu không muốn giới hạn.</small>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Cron Job Security -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(96, 165, 250, 0.05) 100%); border: 2px solid rgba(59, 130, 246, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-info me-2">
                        <i class="ti ti-clock f-16 text-info"></i>
                    </div>
                    <span style="color: #3b82f6; font-weight: 600;">Bảo mật Cron Job</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #1e40af !important;">Cấu hình mã bí mật để xác thực yêu cầu từ Cron Job</p>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold" style="color: #3b82f6;">
                            Mã bí mật Cron Job
                        </label>
                        <div class="input-group">
                            <input type="text" class="form-control font-monospace" name="cron_job_secret"
                                id="cron_job_secret"
                                value="{{ old('cron_job_secret', $site->cron_job_secret ?? 'mlXQYO3b9r6j2fjY') }}"
                                placeholder="Nhập mã bí mật Cron Job"
                                style="border-color: rgba(59, 130, 246, 0.3);"
                                onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 0.2rem rgba(59, 130, 246, 0.25)';"
                                onblur="this.style.borderColor='rgba(59, 130, 246, 0.3)'; this.style.boxShadow='none';">
                            <button type="button" class="btn btn-outline-info" onclick="generateCronSecret()">
                                <i class="ti ti-refresh me-1"></i>Tạo mới
                            </button>
                            <button type="button" class="btn btn-info" onclick="copyCronSecret()">
                                <i class="ti ti-copy me-1"></i>Sao chép
                            </button>
                        </div>
                        <small class="text-muted d-block mt-2">
                            Mã bí mật Cron Job sẽ được sử dụng để xác thực yêu cầu từ Cron Job, tránh spam cron job từ bên ngoài.
                            <br>
                            <strong>Ví dụ URL Cron Job:</strong> <code>{{ url('/CronJobs/Status') }}?secret=<span id="cron_secret_example">{{ old('cron_job_secret', $site->cron_job_secret ?? 'mlXQYO3b9r6j2fjY') }}</span></code>
                        </small>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Kiểm soát truy cập -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.05) 0%, rgba(167, 139, 250, 0.05) 100%); border: 2px solid rgba(139, 92, 246, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-primary me-2">
                        <i class="ti ti-lock-access f-16" style="color: #8b5cf6;"></i>
                    </div>
                    <span style="color: #8b5cf6; font-weight: 600;">Kiểm soát truy cập</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #6b21a8 !important;">Giới hạn số thiết bị và IP đăng nhập</p>

                <div class="row g-3">
                    <!-- Khóa IP truy cập trái phép Admin Panel -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" style="color: #8b5cf6;">
                            Khóa IP truy cập trái phép Admin Panel trong 15 phút
                            <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" name="max_admin_panel_attempts_ip"
                            value="{{ old('max_admin_panel_attempts_ip', $site->max_admin_panel_attempts_ip ?? 5) }}"
                            min="1" required
                            style="border-color: rgba(139, 92, 246, 0.3);"
                            onfocus="this.style.borderColor='#8b5cf6'; this.style.boxShadow='0 0 0 0.2rem rgba(139, 92, 246, 0.25)';"
                            onblur="this.style.borderColor='rgba(139, 92, 246, 0.3)'; this.style.boxShadow='none';">
                        <small class="text-muted">Số lần truy cập sai URL admin trước khi block IP</small>
                    </div>

                    <!-- Chỉ cho phép Admin đăng nhập từ 1 IP -->
                    <div class="col-md-6">
                        <label class="form-label">Chỉ cho phép Admin đăng nhập từ 1 IP</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="admin_single_ip"
                                id="admin_single_ip" value="1"
                                {{ old('admin_single_ip', $site->admin_single_ip ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="admin_single_ip">
                                {{ old('admin_single_ip', $site->admin_single_ip ?? false) ? 'Bật' : 'Tắt' }}
                                <span
                                    class="text-muted">({{ old('admin_single_ip', $site->admin_single_ip ?? false) ? 'Chỉ cho phép 1 IP' : 'Cho phép nhiều IP' }})</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Nếu Admin đăng nhập từ một địa chỉ IP mới, hệ thống sẽ tự động đăng xuất phiên đăng
                            nhập cũ trên IP trước đó.
                        </small>
                    </div>

                    <!-- Chỉ cho phép Admin đăng nhập từ 1 thiết bị -->
                    <div class="col-md-6">
                        <label class="form-label">Chỉ cho phép Admin đăng nhập từ 1 thiết bị</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="admin_single_device"
                                id="admin_single_device" value="1"
                                {{ old('admin_single_device', $site->admin_single_device ?? false) ? 'checked' : '' }}
                                onchange="updateSwitchLabel(this, 'admin_single_device_label')">
                            <label class="form-check-label" for="admin_single_device"
                                id="admin_single_device_label">
                                <span
                                    class="switch-status">{{ old('admin_single_device', $site->admin_single_device ?? false) ? 'Bật' : 'Tắt' }}</span>
                                <span class="text-muted">(<span
                                        class="switch-desc">{{ old('admin_single_device', $site->admin_single_device ?? false) ? 'Chỉ cho phép 1 thiết bị' : 'Cho phép nhiều thiết bị' }}</span>)</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Nếu Admin đăng nhập từ một thiết bị mới, hệ thống sẽ tự động đăng xuất phiên đăng
                            nhập cũ trên thiết bị trước đó.
                        </small>
                    </div>

                    <!-- Chỉ cho phép Client đăng nhập từ 1 thiết bị -->
                    <div class="col-md-6">
                        <label class="form-label">Chỉ cho phép Client đăng nhập từ 1 thiết bị</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="client_single_device"
                                id="client_single_device" value="1"
                                {{ old('client_single_device', $site->client_single_device ?? false) ? 'checked' : '' }}
                                onchange="updateSwitchLabel(this, 'client_single_device_label')">
                            <label class="form-check-label" for="client_single_device"
                                id="client_single_device_label">
                                <span
                                    class="switch-status">{{ old('client_single_device', $site->client_single_device ?? false) ? 'Bật' : 'Tắt' }}</span>
                                <span class="text-muted">(<span
                                        class="switch-desc">{{ old('client_single_device', $site->client_single_device ?? false) ? 'Chỉ cho phép 1 thiết bị' : 'Cho phép nhiều thiết bị' }}</span>)</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Nếu Client đăng nhập từ một thiết bị mới, hệ thống sẽ tự động đăng xuất phiên đăng
                            nhập cũ trên thiết bị trước đó.
                        </small>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Xác minh Email -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(96, 165, 250, 0.05) 100%); border: 2px solid rgba(59, 130, 246, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-info me-2">
                        <i class="ti ti-mail-check f-16 text-info"></i>
                    </div>
                    <span style="color: #3b82f6; font-weight: 600;">Xác minh Email</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #1e40af !important;">Yêu cầu người dùng xác minh email sau khi đăng ký</p>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold" style="color: #3b82f6;">
                            Yêu cầu xác minh email khi đăng ký
                        </label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="email_verification_required"
                                id="email_verification_required" value="1"
                                {{ old('email_verification_required', $site->email_verification_required ?? true) ? 'checked' : '' }}
                                onchange="updateSwitchLabel(this, 'email_verification_required_label')">
                            <label class="form-check-label" for="email_verification_required"
                                id="email_verification_required_label">
                                <span
                                    class="switch-status">{{ old('email_verification_required', $site->email_verification_required ?? true) ? 'Bật' : 'Tắt' }}</span>
                                <span class="text-muted">(<span
                                        class="switch-desc">{{ old('email_verification_required', $site->email_verification_required ?? true) ? 'Yêu cầu xác minh email' : 'Không yêu cầu xác minh email' }}</span>)</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Khi bật, người dùng phải xác minh email sau khi đăng ký. Khi tắt, tài khoản sẽ được tự động xác minh email ngay sau khi đăng ký.
                        </small>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Chấp nhận Điều khoản -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(8, 145, 178, 0.05) 0%, rgba(6, 182, 212, 0.05) 100%); border: 2px solid rgba(8, 145, 178, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-info me-2" style="background: rgba(8, 145, 178, 0.1); color: #0891b2;">
                        <i class="ti ti-file-certificate f-16" style="color: #0891b2;"></i>
                    </div>
                    <span style="color: #0891b2; font-weight: 600;">Chấp nhận Điều khoản</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #164e63 !important;">Bắt buộc người dùng chấp nhận các quy định/điều khoản để tiếp tục sử dụng</p>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold" style="color: #0891b2;">
                            Bắt buộc chấp nhận điều khoản khi tham gia đăng nhập lần đầu
                        </label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="terms_acceptance_required"
                                id="terms_acceptance_required" value="1"
                                {{ old('terms_acceptance_required', $site->terms_acceptance_required ?? true) ? 'checked' : '' }}
                                onchange="updateSwitchLabel(this, 'terms_acceptance_required_label')">
                            <label class="form-check-label" for="terms_acceptance_required"
                                id="terms_acceptance_required_label">
                                <span
                                    class="switch-status">{{ old('terms_acceptance_required', $site->terms_acceptance_required ?? true) ? 'Bật' : 'Tắt' }}</span>
                                <span class="text-muted">(<span
                                        class="switch-desc">{{ old('terms_acceptance_required', $site->terms_acceptance_required ?? true) ? 'Yêu cầu chấp nhận' : 'Không bắt buộc' }}</span>)</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Nếu bật, các tài khoản thành viên sau khi đăng nhập thành công phải tích "Tôi đồng ý với các điều khoản" mới được phép vào bên trong website mua dịch vụ.<br>Nếu tắt, đăng nhập/đăng ký xong sẽ tự động vào thẳng bảng điều khiển bên trong mà bỏ qua giao diện hiển thị quy định điều khoản.
                        </small>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <!-- Mã PIN thanh toán -->
            <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(135deg, rgba(34, 197, 94, 0.05) 0%, rgba(74, 222, 128, 0.05) 100%); border: 2px solid rgba(34, 197, 94, 0.2);">
                <h6 class="mb-3 d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-success me-2">
                        <i class="ti ti-key f-16 text-success"></i>
                    </div>
                    <span style="color: #22c55e; font-weight: 600;">Mã PIN thanh toán</span>
                </h6>
                <p class="text-muted small mb-3" style="color: #15803d !important;">Yêu cầu mã PIN khi đặt hàng và rút tiền</p>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold" style="color: #22c55e;">
                            Yêu cầu mã PIN khi đặt hàng
                        </label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="payment_pin_required"
                                id="payment_pin_required" value="1"
                                {{ old('payment_pin_required', $site->payment_pin_required ?? true) ? 'checked' : '' }}
                                onchange="updateSwitchLabel(this, 'payment_pin_required_label')">
                            <label class="form-check-label" for="payment_pin_required"
                                id="payment_pin_required_label">
                                <span
                                    class="switch-status">{{ old('payment_pin_required', $site->payment_pin_required ?? true) ? 'Bật' : 'Tắt' }}</span>
                                <span class="text-muted">(<span
                                        class="switch-desc">{{ old('payment_pin_required', $site->payment_pin_required ?? true) ? 'Yêu cầu mã PIN khi đặt hàng' : 'Không yêu cầu mã PIN' }}</span>)</span>
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Khi bật, người dùng phải đặt mã PIN và nhập mã PIN khi đặt hàng hoặc rút tiền. Khi tắt, form đặt mã PIN sẽ bị ẩn và không yêu cầu mã PIN khi đặt hàng.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

