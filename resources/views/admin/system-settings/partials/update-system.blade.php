<div class="tab-pane fade" id="update-system" role="tabpanel">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-transparent border-bottom py-3">
            <h5 class="card-title mb-0">
                <i class="ti ti-refresh text-primary me-2"></i>Cập nhật hệ thống auto
            </h5>
        </div>
        <div class="card-body">
            <!-- Current Version -->
            <div class="row align-items-center mb-4">
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-light-primary text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="ti ti-versions fs-4"></i>
                        </div>
                        <div>
                            <p class="text-muted mb-0">Phiên bản hiện tại</p>
                            <h4 class="mb-0 fw-bold" id="current-version-text">{{ config('updater.version', '1.0') }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <button type="button" class="btn btn-outline-primary" id="check-update-btn">
                        <i class="ti ti-search me-1"></i>Kiểm tra cập nhật
                    </button>
                </div>
            </div>

            <hr class="my-4">

            <!-- Initial Check Status -->
            <div id="init-check-section" class="text-center py-4">
                <div class="mb-3">
                    <i class="ti ti-help-circle text-muted" style="font-size: 4rem;"></i>
                </div>
                <h5>Chưa kiểm tra cập nhật</h5>
                <p class="text-muted">Nhấp vào nút <strong>Kiểm tra cập nhật</strong> để kiểm tra phiên bản mới nhất từ máy chủ.</p>
            </div>

            <!-- Result Statuses -->
            <div id="no-update-section" class="text-center py-4 d-none">
                <div class="mb-3">
                    <i class="ti ti-circle-check text-success" style="font-size: 4rem;"></i>
                </div>
                <h5>Hệ thống của bạn đang ở phiên bản mới nhất!</h5>
                <p class="text-muted">Không có bản cập nhật nào có sẵn tại thời điểm này.</p>
            </div>

            <!-- Update Available Section -->
            <div id="update-available-section" class="d-none">
                <div class="alert bg-light-warning border border-dashed border-warning text-warning rounded-3 p-4 mb-4" role="alert">
                    <div class="d-flex">
                        <div class="me-3">
                            <i class="ti ti-alert-triangle fs-1"></i>
                        </div>
                        <div>
                            <h5 class="alert-heading text-warning fw-bold mb-1">Cập nhật mới đã sẵn sàng!</h5>
                            <p class="mb-2">Một phiên bản cập nhật mới đã được phát hành. Vui lòng xem thông tin bên dưới:</p>
                            <ul class="mb-0 ps-3">
                                <li>Phiên bản phát hành: <strong class="text-dark" id="new-version-text">-</strong></li>
                                <li>Nội dung cập nhật: <span class="text-dark" id="update-message-text">-</span></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="alert bg-light-danger border border-dashed border-danger text-danger rounded-3 p-3 mb-4" role="alert">
                    <i class="ti ti-circle-x me-2"></i>
                    <strong>Lưu ý quan trọng:</strong> Quá trình cập nhật sẽ ghi đè các file hệ thống và chạy migration/seeder. Bạn nên sao lưu dữ liệu trước khi thực hiện.
                </div>

                <div class="text-center">
                    <button type="button" class="btn btn-warning btn-lg px-4" id="run-update-btn" data-url="" data-version="">
                        <i class="ti ti-download me-2"></i>Cập nhật ngay bây giờ
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>
