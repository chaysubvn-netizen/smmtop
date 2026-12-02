<!-- reCAPTCHA Tab -->
<div class="tab-pane fade" id="recaptcha" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-shield-check me-2"></i>Cấu hình reCAPTCHA
            </h5>
        </div>
        <div class="card-body">
            <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-4"
                role="alert">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Lưu ý:</strong> Bạn cần đăng ký tài khoản tại <a
                    href="https://www.google.com/recaptcha/admin" target="_blank" class="alert-link">Google
                    reCAPTCHA</a> để lấy Site Key và Secret Key.
            </div>
            <div class="mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="recaptcha_enabled"
                        id="recaptcha_enabled"
                        {{ old('recaptcha_enabled', $site->recaptcha_enabled) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="recaptcha_enabled">Bật reCAPTCHA cho
                        Login/Register</label>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Site Key</label>
                    <input type="text" class="form-control" name="recaptcha_site_key"
                        value="{{ old('recaptcha_site_key', $site->recaptcha_site_key) }}"
                        placeholder="6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Secret Key</label>
                    <input type="text" class="form-control" name="recaptcha_secret_key"
                        value="{{ old('recaptcha_secret_key', $site->recaptcha_secret_key) }}"
                        placeholder="6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe">
                </div>
            </div>
        </div>
    </div>
</div>

