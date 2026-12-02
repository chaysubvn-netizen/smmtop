<!-- SMTP Mail Tab -->
<div class="tab-pane fade" id="smtp" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-mail me-2"></i>Cấu hình SMTP Mail
            </h5>
        </div>
        <div class="card-body">
            <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-4"
                role="alert">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Lưu ý:</strong> Khi bật SMTP, hệ thống sẽ gửi email thông báo khi có thành viên đăng
                nhập.
            </div>
            <div class="mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="smtp_enabled" id="smtp_enabled"
                        {{ old('smtp_enabled', $site->smtp_enabled) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="smtp_enabled">Bật SMTP</label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">SMTP Host</label>
                    <input type="text" class="form-control" name="smtp_host"
                        value="{{ old('smtp_host', $site->smtp_host) }}" placeholder="smtp.gmail.com">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">SMTP Port</label>
                    <input type="number" class="form-control" name="smtp_port"
                        value="{{ old('smtp_port', $site->smtp_port) }}" placeholder="587">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">SMTP Username</label>
                    <input type="text" class="form-control" name="smtp_username"
                        value="{{ old('smtp_username', $site->smtp_username) }}"
                        placeholder="your-email@gmail.com">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">SMTP Password</label>
                    <input type="password" class="form-control" name="smtp_password"
                        value="{{ old('smtp_password', $site->smtp_password) }}" placeholder="••••••••">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Encryption</label>
                    <select class="form-control fw-semibold" name="smtp_encryption">
                        <option value="tls"
                            {{ old('smtp_encryption', $site->smtp_encryption) == 'tls' ? 'selected' : '' }}>TLS
                        </option>
                        <option value="ssl"
                            {{ old('smtp_encryption', $site->smtp_encryption) == 'ssl' ? 'selected' : '' }}>SSL
                        </option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">From Address</label>
                    <input type="email" class="form-control" name="smtp_from_address"
                        value="{{ old('smtp_from_address', $site->smtp_from_address) }}"
                        placeholder="noreply@example.com">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">From Name</label>
                    <input type="text" class="form-control" name="smtp_from_name"
                        value="{{ old('smtp_from_name', $site->smtp_from_name) }}"
                        placeholder="Website Name">
                </div>
            </div>

            <hr class="my-4">

            <h6 class="mb-3">
                <i class="ti ti-mail me-2"></i>Cấu hình Resend (Dự phòng khi Gmail vượt giới hạn)
            </h6>
            <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mb-4"
                role="alert">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Lưu ý:</strong> Resend sẽ tự động được sử dụng khi Gmail vượt quá giới hạn gửi email hàng ngày. 
                Vui lòng đăng ký tài khoản tại <a href="https://resend.com" target="_blank">resend.com</a> để lấy API key.
            </div>
            <div class="mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="resend_enabled" id="resend_enabled"
                        {{ old('resend_enabled', $site->resend_enabled) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="resend_enabled">Bật Resend (Dự phòng)</label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label fw-semibold">Resend API Key</label>
                    <input type="text" class="form-control" name="resend_api_key"
                        value="{{ old('resend_api_key', $site->resend_api_key) }}" 
                        placeholder="re_xxxxxxxxx">
                    <small class="form-text text-muted">Lấy API key từ <a href="https://resend.com/api-keys" target="_blank">Resend Dashboard</a></small>
                </div>
                <div class="col-md-12 mb-3">
                    <label class="form-label fw-semibold">Resend Webhook Secret <span class="text-muted">(Tùy chọn)</span></label>
                    <input type="text" class="form-control" name="resend_webhook_secret"
                        value="{{ old('resend_webhook_secret', $site->resend_webhook_secret) }}" 
                        placeholder="whsec_xxxxxxxxx">
                    <small class="form-text text-muted">Lấy webhook secret từ <a href="https://resend.com/webhooks" target="_blank">Resend Webhooks</a>. Để xác thực webhook requests.</small>
                </div>
            </div>
            <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-0"
                role="alert">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Webhook Endpoint:</strong> Package sẽ tự động tạo endpoint tại <code>/resend/webhook</code>. 
                Đăng ký URL này trong <a href="https://resend.com/webhooks" target="_blank">Resend Dashboard</a>.
                <br><small class="text-muted">Ví dụ: https://yourdomain.com/resend/webhook</small>
            </div>
        </div>
    </div>
</div>

