<!-- Widget Tab -->
<div class="tab-pane fade" id="widget" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-layout me-2"></i>Cấu hình Widget
            </h5>
        </div>
        <div class="card-body">
            <div class="mb-4">
                <h6 class="mb-3 fw-semibold">
                    <i class="ti ti-headset me-2"></i>Popup Hỗ trợ
                </h6>
                <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-3"
                    role="alert">
                    <i class="ti ti-info-circle me-2"></i>
                    <strong>Lưu ý:</strong> Popup hỗ trợ sẽ hiển thị thông tin liên hệ Facebook, Zalo, Telegram
                    đã cấu hình ở tab "Thông tin liên hệ". Popup sẽ tự động hiển thị sau 1 giây khi người dùng
                    truy cập trang (chỉ hiển thị 1 lần mỗi 24 giờ).
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="support_popup_enabled"
                        id="support_popup_enabled"
                        {{ old('support_popup_enabled', $site->support_popup_enabled ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label fw-semibold" for="support_popup_enabled">
                        Bật popup hỗ trợ
                    </label>
                </div>
                <div class="mt-2">
                    <small class="text-muted">
                        <i class="ti ti-info-circle me-1"></i>
                        Popup sẽ lấy thông tin từ: Facebook, Zalo, Telegram đã cấu hình ở tab "Thông tin liên
                        hệ"
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

