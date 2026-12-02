<!-- Điều khoản website Tab -->
<div class="tab-pane fade" id="terms" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-file-text me-2"></i>Điều khoản sử dụng website
            </h5>
        </div>
        <div class="card-body">
            <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3">
                <i class="ti ti-info-circle me-2"></i>
                <strong>Lưu ý:</strong> Nội dung điều khoản sẽ được hiển thị công khai trên trang điều khoản. Hỗ
                trợ HTML để định dạng văn bản.
            </div>
            <div class="mb-3">
                <div class="mb-2">
                    <label class="form-label fw-semibold mb-0">Nội dung điều khoản sử dụng</label>
                </div>
                <textarea class="form-control" name="terms_of_service" id="terms_of_service" rows="20"
                    placeholder="Nhập nội dung điều khoản sử dụng website...">{{ old('terms_of_service', $site->terms_of_service ?? '') }}</textarea>
                <small class="text-muted d-block mt-2">Sử dụng trình soạn thảo để định dạng văn bản. Hỗ trợ
                    HTML đầy đủ.</small>
            </div>
            <div class="alert alert-light border">
                <strong>Xem trước:</strong>
                <div class="mt-2">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="card-title mb-0">Điều khoản sử dụng</h6>
                        </div>
                        <div class="card-body">
                            <div id="terms-preview">
                                {!! old('terms_of_service', $site->terms_of_service ?? '') ?: 'Nhập nội dung để xem trước...' !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>