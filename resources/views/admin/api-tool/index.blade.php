@extends('admin.layouts.app')

@section('title', 'API Tool - Admin')

@section('content')
<style>
    /* Override Admin Layout constraints */
    .pc-content {
        padding: 0 !important;
        max-width: none !important;
    }
    .pc-container {
        padding-top: 70px !important;
    }

    .api-container {
        display: flex;
        gap: 0;
        background: #fff;
        border-radius: 0;
        overflow: hidden;
        min-height: calc(100vh - 70px);
        width: 100%;
    }

    .api-sidebar {
        width: 280px;
        background: #f8f9fa;
        border-right: 1px solid #edf2f7;
        padding: 24px 15px;
        flex-shrink: 0;
        height: calc(100vh - 70px);
        position: sticky;
        top: 0;
        overflow-y: auto;
    }

    .api-content {
        flex-grow: 1;
        padding: 40px;
        height: calc(100vh - 70px);
        overflow-y: auto;
    }

    .api-nav-group {
        margin-bottom: 24px;
    }

    .api-nav-title {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #718096;
        font-weight: 700;
        margin-bottom: 12px;
        padding-left: 12px;
    }

    .api-nav-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 8px;
        color: #4a5568;
        font-size: 14px;
        text-decoration: none;
        transition: all 0.2s;
        margin-bottom: 4px;
    }

    .api-nav-link:hover {
        background: #edf2f7;
        color: #2b6cb0;
    }

    .api-nav-link.active {
        background: #ebf8ff;
        color: #2b6cb0;
        font-weight: 600;
    }

    .method-badge {
        font-size: 9px;
        font-weight: 800;
        padding: 2px 6px;
        border-radius: 4px;
        text-transform: uppercase;
        min-width: 40px;
        text-align: center;
    }

    .method-get { background: #c6f6d5; color: #22543d; }
    .method-post { background: #bee3f8; color: #2a4365; }

    .api-section {
        margin-bottom: 60px;
    }

    .api-title {
        font-size: 28px;
        font-weight: 800;
        color: #1a202c;
        margin-bottom: 16px;
    }

    .api-description {
        font-size: 16px;
        color: #4a5568;
        line-height: 1.6;
        margin-bottom: 24px;
    }

    .api-base-url {
        background: #1a202c;
        color: #e2e8f0;
        padding: 12px 20px;
        border-radius: 8px;
        font-family: monospace;
        font-size: 14px;
        margin-bottom: 40px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .api-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 30px;
        overflow: hidden;
    }

    .api-card-header {
        background: #f7fafc;
        padding: 16px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .api-card-title {
        font-size: 18px;
        font-weight: 700;
        color: #2d3748;
    }

    .api-card-body {
        padding: 24px;
    }

    .api-param-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 16px;
    }

    .api-param-table th {
        text-align: left;
        font-size: 12px;
        color: #718096;
        padding: 12px;
        border-bottom: 1px solid #edf2f7;
    }

    .api-param-table td {
        padding: 16px 12px;
        border-bottom: 1px solid #edf2f7;
    }

    .param-name {
        font-family: monospace;
        font-weight: 600;
        color: #c53030;
    }

    .param-type {
        font-size: 12px;
        color: #718096;
    }

    .code-block {
        background: #2d3748;
        color: #edf2f7;
        padding: 20px;
        border-radius: 8px;
        font-family: monospace;
        font-size: 13px;
        overflow-x: auto;
        position: relative;
    }

    .copy-btn {
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: #fff;
        padding: 4px 8px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 11px;
    }

    .callout {
        padding: 16px 20px;
        border-left: 4px solid #3182ce;
        background: #ebf8ff;
        border-radius: 0 8px 8px 0;
        margin-bottom: 24px;
    }

    .callout-title {
        font-weight: 700;
        color: #2c5282;
    }
</style>

<div class="api-container">
    <div class="api-sidebar">
        <div class="api-nav-group">
            <div class="api-nav-title">Tổng quan</div>
            <a href="#overview" class="api-nav-link active">Giới thiệu</a>
            <a href="#authentication" class="api-nav-link">Xác thực</a>
        </div>

        <div class="api-nav-group">
            <div class="api-nav-title">Đơn hàng (Orders)</div>
            <a href="#get-orders" class="api-nav-link">
                <span class="method-badge method-get">GET</span>
                <span>Danh sách đơn hàng</span>
            </a>
            <a href="#pull-orders" class="api-nav-link">
                <span class="method-badge method-post">POST</span>
                <span>Kéo đơn (Pull)</span>
            </a>
            <a href="#edit-link" class="api-nav-link">
                <span class="method-badge method-post">POST</span>
                <span>Sửa link đơn</span>
            </a>
            <a href="#change-status" class="api-nav-link">
                <span class="method-badge method-post">POST</span>
                <span>Đổi trạng thái</span>
            </a>
        </div>

        <div class="api-nav-group">
            <div class="api-nav-title">Thành viên (Users)</div>
            <a href="#get-user" class="api-nav-link">
                <span class="method-badge method-get">GET</span>
                <span>Thông tin thành viên</span>
            </a>
            <a href="#edit-user" class="api-nav-link">
                <span class="method-badge method-post">POST</span>
                <span>Chỉnh sửa số dư</span>
            </a>
        </div>

        <div class="api-nav-group">
            <div class="api-nav-title">Thanh toán (Payments)</div>
            <a href="#get-payments" class="api-nav-link">
                <span class="method-badge method-get">GET</span>
                <span>Lịch sử nạp</span>
            </a>
            <a href="#add-payment" class="api-nav-link">
                <span class="method-badge method-post">POST</span>
                <span>Cộng tiền thủ công</span>
            </a>
        </div>
    </div>

    <div class="api-content">
        <section id="overview" class="api-section">
            <h1 class="api-title">Admin API v2</h1>
            <p class="api-description">Chào mừng bạn đến với hệ thống Admin API v2. API này cho phép kết nối công cụ bên ngoài (Tool) để quản lý đơn hàng, người dùng và dòng tiền.</p>
            
            <div class="callout">
                <div class="callout-title">Lưu ý bảo mật</div>
                <p class="mb-0 small">API Key này có quyền quản trị toàn bộ. Tuyệt đối không chia sẻ.</p>
            </div>

            <div class="api-nav-title">Base URL</div>
            <div class="api-base-url">
                <span>{{ url('/adminapi/v2') }}</span>
            </div>
        </section>

        <section id="authentication" class="api-section">
            <h2 class="api-card-title mb-3">Xác thực (Authentication)</h2>
            <p class="api-description">Sử dụng Header <code>X-Api-Key</code> để xác thực.</p>
            
            <div class="code-block h3 mb-4 d-flex justify-content-between align-items-center">
                <span id="apiKeyDisplay">{{ $site->admin_api_key ?? 'CHƯA_CÓ_KEY' }}</span>
                <button class="copy-btn" onclick="copyApiKey()">Copy</button>
            </div>

            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Quản lý Admin API Key</div>
                </div>
                <div class="api-card-body">
                    <form action="{{ route('admin.api-tool.update-key') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">Secret Key hiện tại</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="admin_api_key" value="{{ $site->admin_api_key }}" placeholder="Nhập key mới">
                                <button type="submit" name="regenerate" value="1" class="btn btn-warning">Làm mới</button>
                                <button type="submit" class="btn btn-primary">Lưu</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <section id="get-orders" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Lấy danh sách đơn hàng</div>
                    <span class="method-badge method-get">GET /orders</span>
                </div>
                <div class="api-card-body">
                    <p class="small text-muted mb-4">Lấy danh sách đơn hàng với các bộ lọc.</p>
                    <table class="api-param-table">
                        <thead><tr><th>Tham số</th><th>Kiểu</th><th>Mô tả</th></tr></thead>
                        <tbody>
                            <tr><td><span class="param-name">external_order_ids</span></td><td>string</td><td>Mã đơn hệ thống cũ (Phân tách bằng dấu phẩy)</td></tr>
                            <tr><td><span class="param-name">created_from</span></td><td>integer</td><td>UNIX timestamp bắt đầu</td></tr>
                            <tr><td><span class="param-name">created_to</span></td><td>integer</td><td>UNIX timestamp kết thúc</td></tr>
                            <tr><td><span class="param-name">order_status</span></td><td>string</td><td>pending, processing, in_progress, completed, partial, canceled...</td></tr>
                            <tr><td><span class="param-name">mode</span></td><td>string</td><td>manual, auto</td></tr>
                            <tr><td><span class="param-name">service_ids</span></td><td>string</td><td>Mã dịch vụ (Phân tách bằng dấu phẩy)</td></tr>
                            <tr><td><span class="param-name">user</span></td><td>string</td><td>Username</td></tr>
                            <tr><td><span class="param-name">link</span></td><td>string</td><td>Link đơn hàng</td></tr>
                            <tr><td><span class="param-name">offset</span></td><td>integer</td><td>Vị trí bắt đầu (Phân trang)</td></tr>
                            <tr><td><span class="param-name">limit</span></td><td>integer</td><td>Số lượng tối đa (1-1000)</td></tr>
                            <tr><td><span class="param-name">sort</span></td><td>string</td><td>date-desc (mặc định), date-asc</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="pull-orders" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Kéo đơn hàng (Pull)</div>
                    <span class="method-badge method-post">POST /orders/pull</span>
                </div>
                <div class="api-card-body">
                    <p class="small text-muted mb-3">Lấy các đơn hàng đang chờ xử lý (status=pending).</p>
                    <table class="api-param-table">
                        <tbody><tr><td><span class="param-name">limit</span></td><td>integer</td><td>Số lượng (tối đa 50)</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="edit-link" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Sửa link đơn hàng</div>
                    <span class="method-badge method-post">POST /orders/edit-link</span>
                </div>
                <div class="api-card-body">
                    <table class="api-param-table">
                        <tbody>
                            <tr><td><span class="param-name">id</span></td><td>integer</td><td>ID đơn hàng (Bắt buộc)</td></tr>
                            <tr><td><span class="param-name">link</span></td><td>string</td><td>Link mới (Bắt buộc)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="change-status" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Đổi trạng thái đơn hàng</div>
                    <span class="method-badge method-post">POST /orders/status</span>
                </div>
                <div class="api-card-body">
                    <table class="api-param-table">
                        <tbody>
                            <tr><td><span class="param-name">order_id</span></td><td>string</td><td>Mã đơn hàng (order_id) (Bắt buộc)</td></tr>
                            <tr><td><span class="param-name">status</span></td><td>string</td><td>pending, processing, in_progress, completed, canceled, partial</td></tr>
                            <tr><td><span class="param-name">start_count</span></td><td>integer</td><td>Số lượng bắt đầu (Tùy chọn)</td></tr>
                            <tr><td><span class="param-name">remains</span></td><td>integer</td><td>Số lượng còn lại (Tùy chọn)</td></tr>
                            <tr><td><span class="param-name">cancel_reason</span></td><td>string</td><td>Lý do hủy (Tùy chọn)</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="get-user" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Thông tin thành viên</div>
                    <span class="method-badge method-get">GET /users</span>
                </div>
                <div class="api-card-body">
                    <table class="api-param-table">
                        <tbody><tr><td><span class="param-name">username</span></td><td>string</td><td>Username cần tra cứu</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="edit-user" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Chỉnh sửa số dư</div>
                    <span class="method-badge method-post">POST /users/balance</span>
                </div>
                <div class="api-card-body">
                    <table class="api-param-table">
                        <tbody>
                            <tr><td><span class="param-name">username</span></td><td>string</td><td>Username</td></tr>
                            <tr><td><span class="param-name">action</span></td><td>string</td><td>add hoặc subtract</td></tr>
                            <tr><td><span class="param-name">amount</span></td><td>numeric</td><td>Số tiền</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="get-payments" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Lịch sử nạp tiền</div>
                    <span class="method-badge method-get">GET /payments</span>
                </div>
                <div class="api-card-body">
                    <table class="api-param-table">
                        <tbody><tr><td><span class="param-name">user</span></td><td>string</td><td>Lọc theo username</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="add-payment" class="api-section">
            <div class="api-card">
                <div class="api-card-header">
                    <div class="api-card-title">Cộng tiền thủ công</div>
                    <span class="method-badge method-post">POST /payments/add</span>
                </div>
                <div class="api-card-body">
                    <table class="api-param-table">
                        <tbody>
                            <tr><td><span class="param-name">username</span></td><td>string</td><td>Username</td></tr>
                            <tr><td><span class="param-name">amount</span></td><td>numeric</td><td>Số tiền</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <div class="text-center py-4">
            <p class="text-muted small">© {{ date('Y') }} {{ $site->site_name ?? 'API Tool' }}.</p>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.api-nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            document.querySelector(targetId).scrollIntoView({ behavior: 'smooth' });
            document.querySelectorAll('.api-nav-link').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });

    function copyApiKey() {
        const key = document.getElementById('apiKeyDisplay').innerText;
        if (key === 'CHƯA_CÓ_KEY') { alert('Vui lòng tạo key!'); return; }
        navigator.clipboard.writeText(key).then(() => { alert('Đã sao chép!'); });
    }
</script>
@endsection