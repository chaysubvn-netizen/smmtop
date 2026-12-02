<div class="tab-pane fade" id="custom-theme" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-palette me-2"></i>Cấu hình Landing Page
            </h5>
        </div>
        <div class="card-body">
            <!-- Trạng thái hoạt động -->
            <div class="settings-section">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Trạng thái Landing Page</h6>
                        <p class="text-muted small mb-0">Bật hoặc tắt trang giới thiệu khi truy cập vào tên miền chính.</p>
                    </div>
                    <div class="form-check form-switch px-0">
                        <input class="form-check-input ms-0" type="checkbox" role="switch" 
                               id="enable_landing_page" name="enable_landing_page" value="1"
                               {{ ($site->enable_landing_page ?? true) ? 'checked' : '' }}
                               style="width: 45px; height: 22px;">
                    </div>
                </div>
            </div>

            <!-- Lựa chọn giao diện -->
            <div class="settings-section">
                <h6 class="mb-4">Chọn mẫu giao diện</h6>
                <div class="row g-4">
                    <!-- Theme 1 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card landing-preview-card border-2 {{ ($site->landing_page_theme ?? 'landing1') == 'landing1' ? 'border-primary shadow-sm' : 'border-light' }} h-100 mb-0 shadow-none" 
                             style="cursor: pointer; transition: all 0.3s;" onclick="selectTheme('landing1')">
                            <div class="card-body text-center p-3">
                                <div class="avtar avtar-md btn-light-primary mx-auto mb-3">
                                    <i class="ti ti-layout-2 f-28"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Thiết kế Agency</h6>
                                <p class="text-muted small mb-4">Giao diện Landing Page 1 - Hiện đại & Chuyên nghiệp</p>
                                <div class="theme-status-icon">
                                    @if(($site->landing_page_theme ?? 'landing1') == 'landing1')
                                        <span class="badge bg-primary rounded-pill px-4 py-2">
                                            <i class="ti ti-check me-1"></i>Đang sử dụng
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted rounded-pill px-4 py-2">Nhấn để chọn</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme 2 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card landing-preview-card border-2 {{ ($site->landing_page_theme ?? '') == 'landing2' ? 'border-primary shadow-sm' : 'border-light' }} h-100 mb-0 shadow-none" 
                             style="cursor: pointer; transition: all 0.3s;" onclick="selectTheme('landing2')">
                            <div class="card-body text-center p-3">
                                <div class="avtar avtar-md btn-light-success mx-auto mb-3">
                                    <i class="ti ti-smart-home f-28"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Thiết kế Modern</h6>
                                <p class="text-muted small mb-4">Giao diện Landing Page 2 - Tinh gọn & Trực quan</p>
                                <div class="theme-status-icon">
                                    @if(($site->landing_page_theme ?? '') == 'landing2')
                                        <span class="badge bg-success rounded-pill px-4 py-2">
                                            <i class="ti ti-check me-1"></i>Đang sử dụng
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted rounded-pill px-4 py-2">Nhấn để chọn</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme 3 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card landing-preview-card border-2 {{ ($site->landing_page_theme ?? '') == 'landing3' ? 'border-primary shadow-sm' : 'border-light' }} h-100 mb-0 shadow-none"
                             style="cursor: pointer; transition: all 0.3s;" onclick="selectTheme('landing3')">
                            <div class="card-body text-center p-3">
                                <div class="avtar avtar-md btn-light-warning mx-auto mb-3">
                                    <i class="ti ti-brand-tiktok f-28"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Thiết kế Landing 3</h6>
                                <p class="text-muted small mb-4">Giao diện Landing Page 3 - Nội dung dài & Nhiều section</p>
                                <div class="theme-status-icon">
                                    @if(($site->landing_page_theme ?? '') == 'landing3')
                                        <span class="badge bg-warning text-dark rounded-pill px-4 py-2">
                                            <i class="ti ti-check me-1"></i>Đang sử dụng
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted rounded-pill px-4 py-2">Nhấn để chọn</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Theme 4 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card landing-preview-card border-2 {{ ($site->landing_page_theme ?? '') == 'landing4' ? 'border-primary shadow-sm' : 'border-light' }} h-100 mb-0 shadow-none"
                             style="cursor: pointer; transition: all 0.3s;" onclick="selectTheme('landing4')">
                            <div class="card-body text-center p-3">
                                <div class="avtar avtar-md btn-light-info mx-auto mb-3" style="background: rgba(147, 51, 234, 0.1); color: #9333ea;">
                                    <i class="ti ti-diamond f-28"></i>
                                </div>
                                <h6 class="fw-bold mb-1">Thiết kế Luxury</h6>
                                <p class="text-muted small mb-4">Giao diện Landing Page 4 - Cao cấp & Hiệu ứng đỉnh cao</p>
                                <div class="theme-status-icon">
                                    @if(($site->landing_page_theme ?? '') == 'landing4')
                                        <span class="badge rounded-pill px-4 py-2" style="background: #9333ea; color: white;">
                                            <i class="ti ti-check me-1"></i>Đang sử dụng
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted rounded-pill px-4 py-2">Nhấn để chọn</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="landing_page_theme" id="landing_page_theme_input" value="{{ $site->landing_page_theme ?? 'landing1' }}">
            </div>

            <!-- Nút điều hướng -->
            <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded-3 mb-4">
                <div class="d-flex align-items-center">
                    <div class="avtar avtar-xs btn-light-secondary me-3">
                        <i class="ti ti-world f-18"></i>
                    </div>
                    <span class="small fw-semibold text-muted">Truy cập trang chủ để kiểm tra các thay đổi của bạn.</span>
                </div>
                <a href="/" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="ti ti-external-link me-1"></i>Mở trang chủ
                </a>
            </div>

            <hr class="my-4 border-dashed">

            <!-- Cấu hình Mobile Footer -->
            <div class="settings-section">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Menu Footer Mobile</h6>
                        <p class="text-muted small mb-0">Bật hoặc tắt thanh menu điều hướng nhanh ở dưới cùng màn hình trên điện thoại.</p>
                    </div>
                    <div class="form-check form-switch px-0">
                        <input class="form-check-input ms-0" type="checkbox" role="switch" 
                               id="mobile_footer_enabled" name="mobile_footer_enabled" value="1"
                               {{ ($site->mobile_footer_enabled ?? true) ? 'checked' : '' }}
                               style="width: 45px; height: 22px;">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function selectTheme(theme) {
        $('#landing_page_theme_input').val(theme);
        $('.landing-preview-card').removeClass('border-primary shadow-sm').addClass('border-light');
        $(`.landing-preview-card[onclick*="'${theme}'"]`).removeClass('border-light').addClass('border-primary shadow-sm');
        
        $('.theme-status-icon').html('<span class="badge bg-light text-muted rounded-pill px-4 py-2">Nhấn để chọn</span>');
        
        let badgeClass = '';
        let badgeStyle = '';
        
        if (theme === 'landing1') badgeClass = 'bg-primary';
        else if (theme === 'landing2') badgeClass = 'bg-success';
        else if (theme === 'landing3') badgeClass = 'bg-warning text-dark';
        else if (theme === 'landing4') badgeStyle = 'background: #9333ea; color: white;';
        
        const badgeContent = `<span class="badge ${badgeClass} rounded-pill px-4 py-2" style="${badgeStyle}">
                <i class="ti ti-check me-1"></i>Đang sử dụng
            </span>`;
            
        $(`.landing-preview-card[onclick*="'${theme}'"] .theme-status-icon`).html(badgeContent);
    }
</script>

@endpush