<!-- Google Login Tab -->
<div class="tab-pane fade" id="google" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-brand-google me-2"></i>Cấu hình Google Login
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3"
                        role="alert">
                        <h6 class="alert-heading mb-2">
                            <i class="ti ti-info-circle me-2"></i>Hướng dẫn cấu hình Google Console:
                        </h6>
                        <ol class="mb-0 ps-3">
                            <li>Truy cập <a href="https://console.cloud.google.com/" target="_blank"
                                    class="alert-link">Google Cloud Console</a></li>
                            <li>Tạo OAuth 2.0 Client ID</li>
                            <li>Cấu hình <strong>Authorized JavaScript origins</strong>:</li>
                            <ul class="mb-2">
                                <li><code class="text-primary">{{ request()->getSchemeAndHttpHost() }}</code>
                                </li>
                            </ul>
                            <li>Cấu hình <strong>Authorized redirect URIs</strong>:</li>
                            <ul class="mb-2">
                                <li><code class="text-primary">{{ route('google.callback') }}</code></li>
                            </ul>
                            <li>Copy <strong>Client ID</strong> và <strong>Client Secret</strong> vào form bên
                                dưới</li>
                        </ol>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="google_login_enabled"
                            id="google_login_enabled"
                            {{ old('google_login_enabled', $site->google_login_enabled) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="google_login_enabled">Bật đăng nhập
                            bằng Google</label>
                    </div>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="ti ti-world me-1"></i>Authorized JavaScript origins
                    </label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="js_origin_url"
                            value="{{ request()->getSchemeAndHttpHost() }}" readonly>
                        <button class="btn btn-outline-secondary" type="button"
                            onclick="copyUrl('js_origin_url')">
                            <i class="ti ti-copy me-1"></i>Sao chép
                        </button>
                    </div>
                    <small class="text-muted">Copy URL này và thêm vào <strong>Authorized JavaScript
                            origins</strong> trong Google Cloud Console</small>
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="ti ti-link me-1"></i>Authorized redirect URIs (Callback URL)
                    </label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="callback_url"
                            value="{{ route('google.callback') }}" readonly>
                        <button class="btn btn-outline-secondary" type="button"
                            onclick="copyUrl('callback_url')">
                            <i class="ti ti-copy me-1"></i>Sao chép
                        </button>
                    </div>
                    <small class="text-muted">Copy URL này và thêm vào <strong>Authorized redirect
                            URIs</strong> trong Google Cloud Console</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Google Client ID</label>
                    <input type="text" class="form-control" name="google_client_id"
                        value="{{ old('google_client_id', $site->google_client_id) }}"
                        placeholder="xxxxx.apps.googleusercontent.com">
                    <small class="text-muted">Lấy từ Google Cloud Console</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Google Client Secret</label>
                    <input type="text" class="form-control" name="google_client_secret"
                        value="{{ old('google_client_secret', $site->google_client_secret) }}"
                        placeholder="GOCSPX-xxxxx">
                    <small class="text-muted">Lấy từ Google Cloud Console</small>
                </div>
            </div>
        </div>
    </div>
</div>

