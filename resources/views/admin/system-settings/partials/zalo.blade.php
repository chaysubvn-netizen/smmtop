<!-- Zalo Login Tab -->
<div class="tab-pane fade" id="zalo" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-brand-zalo me-2"></i>Cấu hình Zalo Login
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3"
                        role="alert">
                        <h6 class="alert-heading mb-2">
                            <i class="ti ti-info-circle me-2"></i>Hướng dẫn cấu hình Zalo OAuth V4:
                        </h6>
                        <ol class="mb-0 ps-3">
                            <li>Truy cập <a href="https://developers.zalo.me/" target="_blank"
                                    class="alert-link">Zalo Developers</a></li>
                            <li>Tạo ứng dụng mới hoặc chọn ứng dụng hiện có</li>
                            <li>Cấu hình <strong>Callback URL</strong> tại trang Quản lý ứng dụng -> mục Đăng nhập:</li>
                            <ul class="mb-2">
                                <li><code class="text-primary">{{ route('zalo.callback') }}</code></li>
                            </ul>
                            <li>Copy <strong>App ID</strong> và <strong>Secret Key</strong> vào form bên dưới</li>
                            <li class="mt-2"><strong>Lưu ý:</strong> Zalo OAuth V4 sử dụng PKCE (Code Challenge/Code Verifier) để bảo mật</li>
                        </ol>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="zalo_login_enabled"
                            id="zalo_login_enabled"
                            {{ old('zalo_login_enabled', $site->zalo_login_enabled) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="zalo_login_enabled">Bật đăng nhập
                            bằng Zalo</label>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="ti ti-link me-1"></i>Callback URL (Redirect URI)
                    </label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="zalo_callback_url"
                            value="{{ route('zalo.callback') }}" readonly>
                        <button class="btn btn-outline-secondary" type="button"
                            onclick="copyUrl('zalo_callback_url')">
                            <i class="ti ti-copy me-1"></i>Sao chép
                        </button>
                    </div>
                    <small class="text-muted">Copy URL này và thêm vào <strong>Callback URL</strong> trong Zalo Developers (mục Đăng nhập)</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Zalo App ID</label>
                    <input type="text" class="form-control" name="zalo_app_id"
                        value="{{ old('zalo_app_id', $site->zalo_app_id) }}"
                        placeholder="Nhập App ID từ Zalo Developers">
                    <small class="text-muted">Lấy từ Zalo Developers (ID của ứng dụng)</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Zalo Secret Key</label>
                    <input type="text" class="form-control" name="zalo_secret_key"
                        value="{{ old('zalo_secret_key', $site->zalo_secret_key) }}"
                        placeholder="Nhập Secret Key từ Zalo Developers">
                    <small class="text-muted">Lấy từ Zalo Developers (Secret Key của ứng dụng)</small>
                </div>
                <div class="col-12 mt-4">
                    <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3"
                        role="alert">
                        <h6 class="alert-heading mb-2">
                            <i class="ti ti-alert-triangle me-2"></i>Lưu ý quan trọng về OAuth V4:
                        </h6>
                        <ul class="mb-0 ps-3">
                            <li>OAuth Code có hiệu lực <strong>10 phút</strong> và chỉ được sử dụng <strong>1 lần</strong></li>
                            <li>Access Token có hiệu lực <strong>1 giờ</strong></li>
                            <li>Khi Access Token hết hạn, hệ thống sẽ tự động dùng Refresh Token để lấy token mới</li>
                            <li>Refresh Token có hiệu lực tối đa <strong>30 ngày</strong></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

