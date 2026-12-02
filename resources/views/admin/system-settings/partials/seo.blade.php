<!-- SEO & Thông tin Tab -->
<div class="tab-pane fade show active" id="seo" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-search me-2"></i>Cấu hình SEO & Thông tin cơ bản
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tên website</label>
                    <input type="text" class="form-control" name="site_name"
                        value="{{ old('site_name', $site->site_name) }}" placeholder="Tên website">
                </div>
                <div class="col-md-6 mb-3">
                    <div class="mb-2">
                        <label class="form-label fw-semibold mb-0">Tiêu đề SEO</label>
                    </div>
                    <input type="text" class="form-control" name="seo_title" id="seo_title"
                        value="{{ old('seo_title', $site->seo_title ?? '') }}" placeholder="Tiêu đề SEO">
                    <small class="text-muted">Tiêu đề hiển thị trên tab trình duyệt và kết quả tìm kiếm</small>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tác giả</label>
                    <input type="text" class="form-control" name="site_author"
                        value="{{ old('site_author', $site->site_author) }}" placeholder="Tác giả">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Bật Tắt Giao Diện Đặt Đơn V1</label>
                    <select class="form-control" name="custom_auth_template" id="custom_auth_template">
                        <option value="default" {{ ($site->custom_auth_template ?? 'custom1') == 'default' ? 'selected' : '' }}>Bật giao diện đặt đơn V1</option>
                        <option value="custom1" {{ ($site->custom_auth_template ?? 'custom1') == 'custom1' ? 'selected' : '' }}>Tắt V1 (Dùng giao diện đặt đơn mới)</option>
                    </select>
                </div>
                <div class="col-12 mb-3">
                    <div class="mb-2">
                        <label class="form-label fw-semibold mb-0">Mô tả website</label>
                    </div>
                    <textarea class="form-control" name="site_description" id="site_description" rows="3"
                        placeholder="Mô tả website">{{ old('site_description', $site->site_description) }}</textarea>
                </div>
                <div class="col-12 mb-3">
                    <div class="mb-2">
                        <label class="form-label fw-semibold mb-0">Từ khóa (phân cách bằng dấu phẩy)</label>
                    </div>
                    <input type="text" class="form-control" name="site_keywords" id="site_keywords"
                        value="{{ old('site_keywords', $site->site_keywords) }}"
                        placeholder="keyword1, keyword2, keyword3">
                    <small class="text-muted">Ví dụ: smm panel , tăng like facebook, tăng follow instagram, tăng view
                        youtube, tăng subscribers, smm panel giá rẻ, smm panel tự động, dịch vụ smm</small>
                </div>
            </div>

            <hr class="my-4">

            <div class="mb-4">
                <h6 class="mb-3 fw-semibold">
                    <i class="ti ti-code me-2"></i>Custom Scripts
                </h6>
                <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-3"
                    role="alert">
                    <i class="ti ti-info-circle me-2"></i>
                    <strong>Lưu ý:</strong> Các script sẽ được thêm vào các vị trí tương ứng trong HTML. Chỉ
                    thêm code hợp lệ và an toàn.
                </div>
                <div class="row">
                    <div class="col-12 mb-3">
                        <div class="mb-2">
                            <label class="form-label fw-semibold mb-0">
                                <i class="ti ti-code me-1"></i>Custom Script Header
                            </label>
                        </div>
                        <textarea class="form-control font-monospace" name="custom_script_header"
                            id="custom_script_header" rows="5"
                            placeholder="Script sẽ được thêm vào thẻ &lt;head&gt;...">{{ old('custom_script_header', $site->custom_script_header ?? '') }}</textarea>
                        <small class="text-muted">Ví dụ: Google Analytics, Facebook Pixel, Meta Tags...</small>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="mb-2">
                            <label class="form-label fw-semibold mb-0">
                                <i class="ti ti-code me-1"></i>Custom Script Body
                            </label>
                        </div>
                        <textarea class="form-control font-monospace" name="custom_script_body" id="custom_script_body"
                            rows="5"
                            placeholder="Script sẽ được thêm ngay sau thẻ &lt;body&gt;...">{{ old('custom_script_body', $site->custom_script_body ?? '') }}</textarea>
                        <small class="text-muted">Ví dụ: Chat widgets, tracking scripts...</small>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="mb-2">
                            <label class="form-label fw-semibold mb-0">
                                <i class="ti ti-code me-1"></i>Custom Script Footer
                            </label>
                        </div>
                        <textarea class="form-control font-monospace" name="custom_script_footer"
                            id="custom_script_footer" rows="5"
                            placeholder="Script sẽ được thêm trước thẻ &lt;/body&gt;...">{{ old('custom_script_footer', $site->custom_script_footer ?? '') }}</textarea>
                        <small class="text-muted">Ví dụ: Analytics scripts, external libraries...</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>