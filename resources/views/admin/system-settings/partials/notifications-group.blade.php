<!-- Nhóm thông báo Tab -->
<div class="tab-pane fade" id="notifications-group" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-bell me-2"></i>Quản lý Thông báo
            </h5>
        </div>
        <div class="card-body">
            <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3"
                role="alert">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Lưu ý:</strong> Chỉ có thể có 1 thông báo alert và 1 thông báo modal. Bạn có thể sửa
                hoặc thay thế nội dung thông báo hiện có.
            </div>

            <!-- Alert Notification -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="ti ti-alert-circle me-2"></i>Thông báo Alert (Đầu trang)
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox"
                                id="alert_notification_enabled" name="alert_notification_enabled"
                                value="1"
                                {{ old('alert_notification_enabled', $site->alert_notification_enabled ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="alert_notification_enabled">
                                Bật thông báo alert
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">Thông báo sẽ hiển thị ở đầu trang đặt
                            hàng</small>
                    </div>
                    <div class="mb-3">
                        <div class="mb-2">
                            <label class="form-label fw-semibold mb-0">Nội dung thông báo alert</label>
                        </div>
                        <textarea class="form-control" name="alert_notification" id="alert_notification" rows="4"
                            placeholder="Nhập nội dung thông báo alert...">{{ old('alert_notification', $site->alert_notification ?? '') }}</textarea>
                        <small class="text-muted d-block mt-1">Hỗ trợ HTML. Ví dụ: <code>&lt;strong&gt;Thông
                                báo&lt;/strong&gt;: Khuyến mãi đặc biệt!</code></small>
                    </div>
                    <div class="alert alert-light border mb-0">
                        <strong>Xem trước:</strong>
                        <div class="mt-2">
                            <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3" role="alert">
                                <span id="alert-preview">{!! old('alert_notification', $site->alert_notification ?? '') ?: 'Nhập nội dung để xem trước...' !!}</span>                               
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Notification -->
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0">
                        <i class="ti ti-window me-2"></i>Thông báo Modal (Popup)
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox"
                                id="modal_notification_enabled" name="modal_notification_enabled"
                                value="1"
                                {{ old('modal_notification_enabled', $site->modal_notification_enabled ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="modal_notification_enabled">
                                Bật thông báo modal
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">Thông báo sẽ hiển thị dạng popup khi vào trang
                            đặt hàng</small>
                    </div>
                    <div class="mb-3">
                        <div class="mb-2">
                            <label class="form-label fw-semibold mb-0">Nội dung thông báo modal</label>
                        </div>
                        <textarea class="form-control" name="modal_notification" id="modal_notification" rows="6"
                            placeholder="Nhập nội dung thông báo modal...">{{ old('modal_notification', $site->modal_notification ?? '') }}</textarea>
                        <small class="text-muted d-block mt-1">Hỗ trợ HTML. Ví dụ: <code>&lt;p&gt;Chào mừng
                                bạn đến với website!&lt;/p&gt;</code></small>
                    </div>
                    <div class="alert alert-light border mb-0">
                        <strong>Xem trước:</strong>
                        <div class="mt-2">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">Thông báo</h6>
                                </div>
                                <div class="card-body">
                                    <div id="modal-preview">{!! old('modal_notification', $site->modal_notification ?? '') ?: 'Nhập nội dung để xem trước...' !!}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

