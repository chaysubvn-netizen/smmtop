<!-- Tỉ giá USD API Tab -->
<div class="tab-pane fade" id="usd-rate" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-currency-dollar me-2"></i>Cấu hình Tỉ giá USD cho API
            </h5>
        </div>
        <div class="card-body">
            <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-4"
                role="alert">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Lưu ý:</strong> Tỉ giá USD này được sử dụng để chuyển đổi giá dịch vụ và số dư trong API
                response. Ví dụ: Nếu tỉ giá là 25000, thì 1 USD = 25000 VND.
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tỉ giá USD (VND/USD) <span
                            class="text-danger">*</span></label>
                    <input type="number" class="form-control" name="usd_exchange_rate"
                        id="usd_exchange_rate"
                        value="{{ old('usd_exchange_rate', $site->usd_exchange_rate ? number_format((float) $site->usd_exchange_rate, 0, '.', '') : 25000) }}"
                        step="1" min="1" placeholder="25000" required>
                    <div class="form-text">
                        <i class="ti ti-info-circle me-1"></i>
                        Nhập tỉ giá chuyển đổi từ VND sang USD. Ví dụ: 25000 nghĩa là 1 USD = 25000 VND
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Ví dụ chuyển đổi</label>
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="small">
                                <div class="mb-2">
                                    <strong>100,000 VND</strong> =
                                    <span id="usd-example-1">0.00</span> USD
                                </div>
                                <div>
                                    <strong>1,000,000 VND</strong> =
                                    <span id="usd-example-2">0.00</span> USD
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="alert alert-warning mb-0">
                <i class="ti ti-alert-triangle me-2"></i>
                <strong>Cảnh báo:</strong> Thay đổi tỉ giá này sẽ ảnh hưởng đến tất cả các API response liên
                quan đến giá và số dư. Hãy đảm bảo tỉ giá chính xác trước khi lưu.
            </div>
        </div>
    </div>
</div>

