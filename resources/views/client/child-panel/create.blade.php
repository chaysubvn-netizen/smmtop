@extends('client.layouts.app')

@section('title', 'Tạo Website Riêng' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    {{-- Meta data for JS --}}
    <div id="child-panel-create-meta" class="d-none" data-check-domain-url="{{ route('client.child-panel.check-domain') }}">
    </div>

    <div class="row">
        <div class="col-12">
            @if(!$site || !$site->child_panel_enabled)
                <div class="alert bg-light-warning text-warning rounded-1 mb-2 fw-semibold" role="alert">
                    <iconify-icon icon="solar:danger-circle-linear" class="me-2"></iconify-icon>Tính năng tạo Website chưa được
                    kích hoạt.
                </div>
            @else
                {{-- Header --}}
                <div class="card border border-dashed mb-4">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5 class="mb-2">Tạo Website SMM của riêng bạn</h5>
                                <p class="text-muted mb-0">Sở hữu website SMM Panel riêng với tên miền và giao diện tùy chỉnh
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="mt-3 mt-md-0">
                                    <p class="mb-1 text-muted small">Phí tạo</p>
                                    <h4 class="text-primary mb-0">
                                        {{ number_format($mainSite->child_panel_monthly_price ?? 100000, 0, ',', '.') }}₫/1
                                        Tháng
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Steps progress --}}
                <div class="card border border-dashed mb-4">
                    <div class="card-body p-4">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="step-item">
                                    <div class="step-circle active" data-step="1">1</div>
                                    <p class="mt-2 mb-0 small fw-medium">Chuẩn bị Domain</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="step-item">
                                    <div class="step-circle" data-step="2">2</div>
                                    <p class="mt-2 mb-0 small fw-medium">Nhập thông tin</p>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="step-item">
                                    <div class="step-circle" data-step="3">3</div>
                                    <p class="mt-2 mb-0 small fw-medium">Hoàn thành</p>
                                </div>
                            </div>
                        </div>
                        <div class="progress mt-3" style="height:4px;">
                            <div class="progress-bar bg-primary" id="progress-bar" style="width:33.33%;"></div>
                        </div>
                    </div>
                </div>

                {{-- Wizard --}}
                <div class="wizard-container">

                    {{-- Step 1: Domain --}}
                    <div class="wizard-step active" data-step="1">
                        <div class="card border border-dashed">
                            <div class="card-header border-bottom">
                                <h6 class="mb-0"><iconify-icon icon="solar:globus-linear" class="me-2"></iconify-icon>Bước 1:
                                    Chuẩn bị Domain</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="mb-3">Domain hợp lệ cần có:</h6>
                                        <ul class="list-unstyled">
                                            <li class="mb-2"><iconify-icon icon="solar:check-circle-linear"
                                                    class="text-success me-2"></iconify-icon>Đã được đăng ký và kích hoạt</li>
                                            <li class="mb-2"><iconify-icon icon="solar:check-circle-linear"
                                                    class="text-success me-2"></iconify-icon>Có thể trỏ Nameserver</li>
                                            <li class="mb-2"><iconify-icon icon="solar:check-circle-linear"
                                                    class="text-success me-2"></iconify-icon>Không phải domain miễn phí</li>
                                            <li class="mb-2"><iconify-icon icon="solar:check-circle-linear"
                                                    class="text-success me-2"></iconify-icon>Không vi phạm bản quyền thương hiệu
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="mb-3">Gợi ý nhà cung cấp:</h6>
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            <span class="badge bg-light text-dark border">Tenten</span>
                                            <span class="badge bg-light text-dark border">Mat Bao</span>
                                            <span class="badge bg-light text-dark border">GoDaddy</span>
                                            <span class="badge bg-light text-dark border">Namecheap</span>
                                        </div>
                                        <div class="alert bg-light-warning text-warning rounded-1 mb-2 fw-semibold"
                                            role="alert">
                                            <small><iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>Nếu
                                                chưa có domain, hãy đăng ký trước khi tiếp tục</small>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">
                                <h6 class="mb-3">Kiểm tra domain của bạn:</h6>
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="input-group">
                                            <input type="text" class="form-control fw-semibold" id="domain-input"
                                                placeholder="yoursite.com">
                                            <button class="btn btn-primary fw-semibold" type="button" id="checkDomainBtn">
                                                <iconify-icon icon="solar:magnifier-linear" class="me-1"></iconify-icon>Kiểm tra
                                            </button>
                                        </div>
                                        <div id="domain-result" class="mt-2"></div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-end mt-4">
                                    <button type="button" class="btn btn-primary fw-semibold" id="step1-next" disabled>
                                        Tiếp theo <iconify-icon icon="solar:arrow-right-linear" class="ms-1"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Create form --}}
                    <div class="wizard-step" data-step="2">
                        <div class="card border border-dashed">
                            <div class="card-header border-bottom">
                                <h6 class="mb-0"><iconify-icon icon="solar:settings-linear" class="me-2"></iconify-icon>Bước 2:
                                    Xác nhận tạo Website</h6>
                            </div>
                            <div class="card-body">
                                <form id="childPanelForm" method="POST" action="{{ route('client.child-panel.store') }}">
                                    @csrf
                                    <div class="mb-4">
                                        <h6 class="mb-3">Tên miền đã kiểm tra</h6>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Tên miền <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control fw-semibold" name="domain" id="final-domain"
                                                required readonly>
                                            <div class="form-text">Domain đã kiểm tra từ bước 1</div>
                                        </div>
                                    </div>

                                    <div class="alert bg-light-info text-info border border-dashed border-info rounded-1 mb-4">
                                        <h6 class="fw-bold mb-2"><iconify-icon icon="solar:info-circle-linear"
                                                class="me-1"></iconify-icon>Quy trình cài đặt</h6>
                                        <ol class="mb-0 ps-3">
                                            <li class="mb-1">Hệ thống tạo hosting + Cloudflare cho domain của bạn</li>
                                            <li class="mb-1">Trỏ Nameserver domain về Cloudflare (theo hướng dẫn bước sau)</li>
                                            <li class="mb-1">Sau khi DNS trỏ xong, vào
                                                <code>https://your-domain.com/install</code>
                                            </li>
                                            <li>Nhập <strong>API Key</strong> của bạn làm <strong>Mã kích hoạt</strong> để hoàn
                                                tất cài đặt</li>
                                        </ol>
                                    </div>

                                    <div class="mb-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="agree" required>
                                            <label class="form-check-label" for="agree">
                                                Tôi đồng ý với điều khoản sử dụng và xác nhận domain đã trỏ nameserver đúng
                                            </label>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-outline-secondary fw-semibold" id="step2-prev">
                                            <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon>Quay lại
                                        </button>
                                        <button type="button" class="btn btn-success btn-lg fw-semibold" id="submitPanelBtn">
                                            <iconify-icon icon="solar:rocket-linear" class="me-2"></iconify-icon>Tạo Website
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    {{-- Step 3: Success --}}
                    <div class="wizard-step" data-step="3">
                        <div class="card border border-dashed">
                            <div class="card-header border-bottom">
                                <h6 class="mb-0 fw-bold">
                                    <iconify-icon icon="solar:check-circle-linear"
                                        class="me-2 text-success fs-4"></iconify-icon>Bước 3: Hoàn thành
                                </h6>
                            </div>
                            <div class="card-body py-5">
                                <div class="text-center mb-4">
                                    <div class="success-animation">
                                        <div class="success-checkmark">
                                            <iconify-icon icon="solar:check-circle-linear" class=""></iconify-icon>
                                        </div>
                                    </div>
                                    <h5 class="mb-2">Website đã được tạo thành công!</h5>
                                    <p class="text-muted mb-0">Hệ thống đã thêm domain vào Cloudflare và Hosting. Hãy làm theo
                                        các bước dưới để hoàn tất.</p>
                                </div>

                                {{-- Nameservers --}}
                                <div class="row justify-content-center mb-4">
                                    <div class="col-md-5 mb-3 mb-md-0">
                                        <div class="ns-box">
                                            <div>
                                                <p class="small text-muted mb-1">Nameserver 1</p>
                                                <span class="ns-value" id="success-ns1">Đang cập nhật...</span>
                                            </div>
                                            <button class="ns-copy-btn" data-copy-ns="" data-copy-target="success-ns1"
                                                title="Sao chép">
                                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="ns-box">
                                            <div>
                                                <p class="small text-muted mb-1">Nameserver 2</p>
                                                <span class="ns-value" id="success-ns2">Đang cập nhật...</span>
                                            </div>
                                            <button class="ns-copy-btn" data-copy-ns="" data-copy-target="success-ns2"
                                                title="Sao chép">
                                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Install guide --}}
                                <div class="mb-4">
                                    <div
                                        class="d-flex align-items-start mb-3 p-3 border border-dashed rounded-3 bg-light-primary">
                                        <div class="flex-shrink-0 me-3">
                                            <span
                                                class="badge bg-primary rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                                style="width:32px;height:32px;">1</span>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-1 text-dark">Trỏ Nameserver về Cloudflare</h6>
                                            <p class="mb-0 small text-muted">Đăng nhập vào nhà đăng ký tên miền, tìm phần quản
                                                lý Nameserver và thay đổi về <strong class="text-primary">2 NS ở trên</strong>.
                                                Thao tác thường mất vài phút.</p>
                                        </div>
                                    </div>

                                    <div
                                        class="d-flex align-items-start mb-3 p-3 border border-dashed rounded-3 bg-light-warning">
                                        <div class="flex-shrink-0 me-3">
                                            <span
                                                class="badge bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                                style="width:32px;height:32px;">2</span>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-1 text-dark">Chờ DNS cập nhật</h6>
                                            <p class="mb-0 small text-muted">Thời gian DNS lan truyền thường <strong>5–30
                                                    phút</strong>, tối đa 24h. Vào <strong>Quản lý Website</strong> và bấm
                                                <strong>"Tải lại CF"</strong> để xem trạng thái Cloudflare.
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        class="d-flex align-items-start mb-3 p-3 border border-dashed rounded-3 bg-light-success">
                                        <div class="flex-shrink-0 me-3">
                                            <span
                                                class="badge bg-success rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                                style="width:32px;height:32px;">3</span>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-1 text-dark">Cài đặt Website</h6>
                                            <p class="mb-1 small text-muted">Sau khi Cloudflare <strong class="text-success">Đã
                                                    kích hoạt</strong>, truy cập đường link cài đặt:</p>
                                            <code class="text-success fw-bold" id="success-install-url"
                                                style="font-size:.9rem;">-</code>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-start p-3 border border-dashed rounded-3 bg-light-info">
                                        <div class="flex-shrink-0 me-3">
                                            <span
                                                class="badge bg-info rounded-circle d-flex align-items-center justify-content-center fw-bold"
                                                style="width:32px;height:32px;">4</span>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-1 text-dark">Nhập Mã kích hoạt</h6>
                                            <p class="mb-0 small text-muted">Tại trang cài đặt, dùng <strong
                                                    class="text-info">API Key</strong> của tài khoản làm <strong>Mã kích
                                                    hoạt</strong>. API Key tìm ở <strong>Cài đặt tài khoản → API</strong>.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-center gap-2">
                                    <a href="{{ route('client.child-panel.index') }}" class="btn btn-primary fw-semibold">
                                        <iconify-icon icon="solar:list-linear" class="me-1"></iconify-icon>Xem danh sách
                                    </a>
                                    <a href="{{ route('client.order') }}" class="btn btn-outline-secondary fw-semibold">
                                        <iconify-icon icon="solar:home-2-linear" class="me-1"></iconify-icon>Về trang chủ
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>{{-- /.wizard-container --}}
            @endif
        </div>
    </div>
@endsection