<!-- Thông tin liên hệ Tab -->
<div class="tab-pane fade" id="contact" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-user me-2"></i>Thông tin liên hệ Admin
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tên Admin</label>
                    <input type="text" class="form-control" name="admin_name"
                        value="{{ old('admin_name', $site->admin_name) }}" placeholder="Tên Admin">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Email Admin</label>
                    <input type="email" class="form-control" name="admin_email"
                        value="{{ old('admin_email', $site->admin_email) }}" placeholder="admin@example.com">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Số điện thoại</label>
                    <input type="text" class="form-control" name="admin_phone"
                        value="{{ old('admin_phone', $site->admin_phone ?? '') }}" placeholder="0123456789">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="ti ti-brand-facebook me-1"></i>Facebook
                    </label>
                    <input type="text" class="form-control" name="admin_facebook"
                        value="{{ old('admin_facebook', $site->admin_facebook ?? '') }}"
                        placeholder="https://facebook.com/username hoặc username">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="ti ti-brand-zalo me-1"></i>Zalo
                    </label>
                    <input type="text" class="form-control" name="admin_zalo"
                        value="{{ old('admin_zalo', $site->admin_zalo ?? '') }}" placeholder="0123456789">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">
                        <i class="ti ti-brand-telegram me-1"></i>Telegram
                    </label>
                    <input type="text" class="form-control" name="admin_telegram"
                        value="{{ old('admin_telegram', $site->admin_telegram ?? '') }}"
                        placeholder="username hoặc @username">
                </div>
            </div>
        </div>
    </div>
</div>

