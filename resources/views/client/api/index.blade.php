@extends('client.layouts.app')

@section('title', 'Tài liệu API' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    {{-- Meta for client-api.js --}}
    @auth
        <div id="api-page-meta" class="d-none" data-api-key="{{ auth()->user()->api_key ?? '' }}"
            data-current-ip="{{ request()->ip() }}" data-regen-key-url="{{ route('client.account.regenerate-api-key') }}"
            data-whitelist-url="{{ route('api.documentation.save-whitelist') }}"></div>
    @endauth
    <!-- API Endpoint Overview -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card api-endpoint-card">
                <div class="card-body p-4">
                    <h5 class="mb-3 api-endpoint-title">
                        <i class="ti ti-code me-2"></i>SMM Panel API v2.0
                    </h5>
                    <p class="mb-0 api-endpoint-desc">
                        Giao diện lập trình ứng dụng mạnh mẽ để tích hợp dịch vụ SMM vào hệ thống của bạn
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- API Configuration -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card api-section-card">
                <div class="card-header py-3">
                    <h5 class="card-title mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:settings-linear" class="text-primary fs-4"></iconify-icon>Thông tin API
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive border-0">
                        <table class="table table-borderless api-config-table mb-0">
                            <tbody>
                                <tr class="align-middle">
                                    <td class="fw-semibold text-muted py-3" style="width: 150px;">API URL</td>
                                    <td class="font-monospace py-3">{{ $apiUrl }}</td>
                                </tr>
                                <tr class="align-middle">
                                    <td class="fw-semibold text-muted py-3">API Key</td>
                                    <td class="py-3">
                                        @auth
                                            @if (auth()->user()->api_key)
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="font-monospace text-danger fw-bold me-2" id="api-key-display">
                                                        {{ substr(auth()->user()->api_key, 0, 6) }}********
                                                    </span>
                                                    <button
                                                        class="btn btn-sm btn-light-primary btn-icon d-inline-flex align-items-center justify-content-center"
                                                        onclick="toggleApiKeyDisplay()" data-bs-toggle="tooltip"
                                                        data-bs-placement="top" title="Hiện/Ẩn API Key">
                                                        <iconify-icon icon="solar:eye-linear" id="toggle-icon"></iconify-icon>
                                                    </button>
                                                    <button
                                                        class="btn btn-sm btn-light-success btn-icon d-inline-flex align-items-center justify-content-center"
                                                        onclick="copyFullApiKey()" data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="Sao chép API Key">
                                                        <iconify-icon icon="solar:copy-linear"></iconify-icon>
                                                    </button>
                                                    <button
                                                        class="btn btn-sm btn-light-warning btn-icon d-inline-flex align-items-center justify-content-center"
                                                        onclick="changeApiKey()" data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="Tạo API Key mới">
                                                        <iconify-icon icon="solar:restart-linear"></iconify-icon>
                                                    </button>
                                                </div>
                                            @else
                                                <div
                                                    class="d-inline-flex align-items-center bg-light-warning px-3 py-2 rounded border border-warning border-opacity-25 gap-2">
                                                    <iconify-icon icon="solar:danger-triangle-linear"
                                                        class="text-warning fs-5"></iconify-icon>
                                                    <span class="text-warning-dark small"><strong class="me-2">Bạn chưa có API
                                                            Key.</strong></span>
                                                    <button
                                                        class="btn btn-sm btn-primary fw-semibold d-flex align-items-center gap-1 py-1"
                                                        onclick="generateApiKey()">
                                                        <iconify-icon icon="solar:key-linear" class="fs-6"></iconify-icon> Tạo ngay
                                                    </button>
                                                </div>
                                            @endif
                                        @else
                                            <div
                                                class="d-inline-flex align-items-center bg-light-warning px-3 py-2 rounded border border-warning border-opacity-25 gap-2">
                                                <iconify-icon icon="solar:danger-triangle-linear"
                                                    class="text-warning fs-5"></iconify-icon>
                                                <span class="text-warning-dark small">Bạn cần đăng nhập để xem API Key.</span>
                                                <a href="{{ route('login') }}"
                                                    class="btn btn-sm btn-primary fw-semibold py-1">Đăng nhập</a>
                                            </div>
                                        @endauth
                                    </td>
                                </tr>
                                <tr class="align-middle">
                                    <td class="fw-semibold text-muted py-3">HTTP Method</td>
                                    <td class="py-3"><span class="badge bg-light-primary text-primary px-3 py-1">POST</span>
                                    </td>
                                </tr>
                                <tr class="align-middle">
                                    <td class="fw-semibold text-muted py-3">Content-Type</td>
                                    <td class="font-monospace py-3"><code
                                            class="text-danger fw-semibold">application/x-www-form-urlencoded</code></td>
                                </tr>
                                <tr class="align-middle">
                                    <td class="fw-semibold text-muted py-3">Response</td>
                                    <td class="py-3"><span class="badge bg-light-success text-success px-3 py-1">JSON</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- IP Whitelist Security Section -->
    @auth
        <div class="row mb-4">
            <div class="col-12">
                <div class="card api-section-card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="ti ti-shield-lock me-2"></i>Bảo mật IP Whitelist
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-3"
                            role="alert">
                            <i class="ti ti-info-circle me-2"></i>
                            <strong>Hướng dẫn:</strong> Chỉ định danh sách IP được phép truy cập API. Để trống nếu muốn cho phép
                            tất cả IP. Mỗi IP một dòng.
                        </div>

                        <form id="apiWhitelistForm">
                            @csrf
                            <div class="row">
                                <div class="col-lg-8">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Danh sách IP cho phép</label>
                                        <textarea class="form-control font-monospace" name="api_whitelist" id="api_whitelist"
                                            rows="8"
                                            placeholder="Nhập danh sách IP, mỗi IP một dòng. Ví dụ:&#10;192.168.1.100&#10;10.0.0.1">{{ old('api_whitelist', auth()->user()->api_whitelist ?? '') }}</textarea>
                                        <small class="text-muted">Mỗi IP một dòng. Ví dụ: 192.168.1.100 hoặc để trống để cho
                                            phép tất cả IP.</small>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Thông tin IP hiện tại</label>
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <p class="mb-2">
                                                    <strong>IP của bạn:</strong><br>
                                                    <code class="text-primary">{{ request()->ip() }}</code>
                                                </p>
                                                <p class="mb-0">
                                                    <strong>Trạng thái:</strong><br>
                                                    @if (!empty(array_filter(array_map('trim', explode("\n", auth()->user()->api_whitelist ?? '')))))
                                                        @if (in_array(request()->ip(), array_filter(array_map('trim', explode("\n", auth()->user()->api_whitelist ?? '')))))
                                                            <span class="badge bg-success">Cho phép</span>
                                                        @else
                                                            <span class="badge bg-warning">Giới hạn IP</span>
                                                        @endif
                                                    @else
                                                        <span class="badge bg-info">Tất cả IP</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    @if (!empty(array_filter(array_map('trim', explode("\n", auth()->user()->api_whitelist ?? '')))) && !in_array(request()->ip(), array_filter(array_map('trim', explode("\n", auth()->user()->api_whitelist ?? '')))))
                                        <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mb-3"
                                            role="alert">
                                            <i class="ti ti-alert-triangle me-2"></i>
                                            <strong>Cảnh báo:</strong> Nếu bạn thêm IP Whitelist, chỉ những IP trong danh sách mới
                                            có thể sử dụng API. Hãy chắc chắn thêm IP hiện tại của bạn để tránh bị khóa!
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti ti-device-floppy me-1"></i>Lưu cài đặt IP Whitelist
                                </button>
                                <button type="button" class="btn btn-info" onclick="addCurrentIp()">
                                    <i class="ti ti-plus me-1"></i>Thêm IP hiện tại
                                </button>
                                <button type="button" class="btn btn-danger" onclick="clearAllIps()">
                                    <i class="ti ti-trash me-1"></i>Xóa tất cả
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endauth

    <!-- API Methods -->
    <!-- Tabs Navigation -->
    <div class="card mb-4 api-section-card">
        <div class="card-body p-2">
            <ul class="nav nav-tabs profile-tabs mb-0" id="api-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="services-tab" data-bs-toggle="tab" data-bs-target="#services"
                        type="button" role="tab">
                        <i class="ti ti-list-check me-2"></i>Services
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="add-order-tab" data-bs-toggle="tab" data-bs-target="#add-order"
                        type="button" role="tab">
                        <i class="ti ti-plus me-2"></i>Add Order
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="order-status-tab" data-bs-toggle="tab" data-bs-target="#order-status"
                        type="button" role="tab">
                        <i class="ti ti-search me-2"></i>Order Status
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="multiple-orders-tab" data-bs-toggle="tab" data-bs-target="#multiple-orders"
                        type="button" role="tab">
                        <i class="ti ti-file-text me-2"></i>Multiple Orders Status
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="create-cancel-tab" data-bs-toggle="tab" data-bs-target="#create-cancel"
                        type="button" role="tab">
                        <i class="ti ti-x me-2"></i>Create Cancel
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="balance-tab" data-bs-toggle="tab" data-bs-target="#balance" type="button"
                        role="tab">
                        <i class="ti ti-wallet me-2"></i>Balance
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="create-refill-tab" data-bs-toggle="tab" data-bs-target="#create-refill"
                        type="button" role="tab">
                        <i class="ti ti-refresh me-2"></i>Create Refill
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="create-multiple-refill-tab" data-bs-toggle="tab"
                        data-bs-target="#create-multiple-refill" type="button" role="tab">
                        <i class="ti ti-copy me-2"></i>Create Multiple Refill
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="refill-status-tab" data-bs-toggle="tab" data-bs-target="#refill-status"
                        type="button" role="tab">
                        <i class="ti ti-search me-2"></i>Refill Status
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="multiple-refill-status-tab" data-bs-toggle="tab"
                        data-bs-target="#multiple-refill-status" type="button" role="tab">
                        <i class="ti ti-file-search me-2"></i>Multiple Refill Status
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="service-types-guide-tab" data-bs-toggle="tab"
                        data-bs-target="#service-types-guide" type="button" role="tab">
                        <i class="ti ti-book me-2"></i>Hướng dẫn Add Order
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <!-- Tabs Content -->
    <div class="tab-content" id="api-tabsContent">
        <!-- Services Tab -->
        <div class="tab-pane fade show active" id="services" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list-check me-2"></i>Services
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"services"</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('services-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="services-response" data-raw='[
              {
                "service": 1,
                "name": "Facebook cảm xúc Like 👍 Việt 🇻🇳 | 🕓 lập tức | ⚡ 2K / giờ | ⏏️ 10K | 🛡️",
                "desc": "Like chất lượng cao: người việt, người thật - click bằng tay, tốc độ trung bình, tỉ lệ tụt thấp.",
                "type": "Default",
                "category": "⭐ FB Like + cảm xúc Việt 🇻🇳 | ổn định | S1",
                "platform": "Dịch vụ Facebook",
                "rate": "15000",
                "min": "200",
                "max": "10000",
                "refill": true,
                "cancel": false,
                "dripfeed": false
              },
              {
                "service": 2,
                "name": "Facebook Tăng Bình Luận Việt 🇻🇳 + Tây hỗn hợp | 🕓 lập tức | ⚡ 2K / giờ | ⏏️ 100K | 🛡️",
                "desc": "",
                "type": "Custom Comments",
                "category": "FB Bình luận",
                "platform": "Dịch vụ Facebook",
                "rate": "57500",
                "min": "10",
                "max": "1500",
                "refill": false,
                "cancel": true,
                "dripfeed": true
              }
            ]'>
                                        <pre>[
              {
                <span class="json-key">"service"</span><span class="json-punctuation">:</span> <span class="json-number">1</span><span class="json-punctuation">,</span>
                <span class="json-key">"name"</span><span class="json-punctuation">:</span> <span class="json-string">"Facebook cảm xúc Like 👍 Việt 🇻🇳 | 🕓 lập tức | ⚡ 2K / giờ | ⏏️ 10K | 🛡️"</span><span class="json-punctuation">,</span>
                <span class="json-key">"desc"</span><span class="json-punctuation">:</span> <span class="json-string">"Like chất lượng cao: người việt, người thật - click bằng tay, tốc độ trung bình, tỉ lệ tụt thấp."</span><span class="json-punctuation">,</span>
                <span class="json-key">"type"</span><span class="json-punctuation">:</span> <span class="json-string">"Default"</span><span class="json-punctuation">,</span>
                <span class="json-key">"category"</span><span class="json-punctuation">:</span> <span class="json-string">"⭐ FB Like + cảm xúc Việt 🇻🇳 | ổn định | S1"</span><span class="json-punctuation">,</span>
                <span class="json-key">"platform"</span><span class="json-punctuation">:</span> <span class="json-string">"Dịch vụ Facebook"</span><span class="json-punctuation">,</span>
                <span class="json-key">"rate"</span><span class="json-punctuation">:</span> <span class="json-string">"15000"</span><span class="json-punctuation">,</span>
                <span class="json-key">"min"</span><span class="json-punctuation">:</span> <span class="json-string">"200"</span><span class="json-punctuation">,</span>
                <span class="json-key">"max"</span><span class="json-punctuation">:</span> <span class="json-string">"10000"</span><span class="json-punctuation">,</span>
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-boolean">true</span><span class="json-punctuation">,</span>
                <span class="json-key">"cancel"</span><span class="json-punctuation">:</span> <span class="json-boolean">false</span><span class="json-punctuation">,</span>
                <span class="json-key">"dripfeed"</span><span class="json-punctuation">:</span> <span class="json-boolean">false</span>
              }<span class="json-punctuation">,</span>
              {
                <span class="json-key">"service"</span><span class="json-punctuation">:</span> <span class="json-number">2</span><span class="json-punctuation">,</span>
                <span class="json-key">"name"</span><span class="json-punctuation">:</span> <span class="json-string">"Facebook Tăng Bình Luận Việt 🇻🇳 + Tây hỗn hợp | 🕓 lập tức | ⚡ 2K / giờ | ⏏️ 100K | 🛡️"</span><span class="json-punctuation">,</span>
                <span class="json-key">"desc"</span><span class="json-punctuation">:</span> <span class="json-string">""</span><span class="json-punctuation">,</span>
                <span class="json-key">"type"</span><span class="json-punctuation">:</span> <span class="json-string">"Custom Comments"</span><span class="json-punctuation">,</span>
                <span class="json-key">"category"</span><span class="json-punctuation">:</span> <span class="json-string">"FB Bình luận"</span><span class="json-punctuation">,</span>
                <span class="json-key">"platform"</span><span class="json-punctuation">:</span> <span class="json-string">"Dịch vụ Facebook"</span><span class="json-punctuation">,</span>
                <span class="json-key">"rate"</span><span class="json-punctuation">:</span> <span class="json-string">"57500"</span><span class="json-punctuation">,</span>
                <span class="json-key">"min"</span><span class="json-punctuation">:</span> <span class="json-string">"10"</span><span class="json-punctuation">,</span>
                <span class="json-key">"max"</span><span class="json-punctuation">:</span> <span class="json-string">"1500"</span><span class="json-punctuation">,</span>
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-boolean">false</span><span class="json-punctuation">,</span>
                <span class="json-key">"cancel"</span><span class="json-punctuation">:</span> <span class="json-boolean">true</span><span class="json-punctuation">,</span>
                <span class="json-key">"dripfeed"</span><span class="json-punctuation">:</span> <span class="json-boolean">true</span>
              }
            ]</pre>
                                    </div>
                                </div>
                                <p class="mt-3 mb-0"><strong>Type:</strong> Default, Package, Custom Comments, Custom
                                    Comments Package, Mentions Hashtag, Subscriptions, SEO</p>
                                <p class="mb-0"><strong>Rate:</strong> Giá của số lượng 1.000 (Dịch vụ Default, Custom
                                    Comments, Mentions Hashtag, SEO)</p>
                                <p class="mb-0"><strong>Rate:</strong> Giá của số lượng 1 (Dịch vụ Package, Subscriptions,
                                    Custom Comments Package)</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Order Tab -->
        <div class="tab-pane fade" id="add-order" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-plus me-2"></i>Add Order
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"add"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">service</span></td>
                                                <td>ID Dịch vụ (ID từ website của bạn)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">link</span></td>
                                                <td>Link to page (URL đầy đủ)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">quantity</span></td>
                                                <td>Số lượng cần giao (Bắt buộc cho hầu hết dịch vụ, trừ Package, Custom
                                                    Comments Package, Subscriptions)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">comments</span></td>
                                                <td>Nội dung bình luận (Bắt buộc cho Custom Comments, Custom Comments
                                                    Package, Comment Replies)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">keywords</span></td>
                                                <td>Từ khóa SEO (Chỉ cho dịch vụ SEO)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">hashtag</span></td>
                                                <td>Hashtag (Chỉ cho Mentions Hashtag)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">usernames</span></td>
                                                <td>Danh sách username, phân cách bằng dấu phẩy (Chỉ cho Mentions with
                                                    Hashtags, Mentions Custom List)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">hashtags</span></td>
                                                <td>Danh sách hashtags, phân cách bằng dấu phẩy (Chỉ cho Mentions with
                                                    Hashtags)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">username</span></td>
                                                <td>Username (Chỉ cho Mentions User Followers, Comment Likes, Comment
                                                    Replies, Subscriptions)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">media</span></td>
                                                <td>Link media (Chỉ cho Mentions Media Likers)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">comment_likes_username</span></td>
                                                <td>Username cho Comment Likes</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">answer_number</span></td>
                                                <td>Số câu trả lời (Chỉ cho Poll)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">comment_replies_username</span></td>
                                                <td>Username cho Comment Replies</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">comment_replies_comments</span></td>
                                                <td>Nội dung bình luận cho Comment Replies</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">groups</span></td>
                                                <td>Danh sách groups, phân cách bằng dấu phẩy (Chỉ cho Invites from Groups)
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">subscription_username</span></td>
                                                <td>Username để subscribe (Chỉ cho Subscriptions)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">min_posts</span></td>
                                                <td>Số bài viết tối thiểu (Chỉ cho Subscriptions, mặc định: 100)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">max_posts</span></td>
                                                <td>Số bài viết tối đa (Chỉ cho Subscriptions, mặc định: 110)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">posts</span></td>
                                                <td>Số bài viết (Chỉ cho Subscriptions, tùy chọn)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">old_posts</span></td>
                                                <td>Số bài viết cũ (Chỉ cho Subscriptions, tùy chọn)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">delay</span></td>
                                                <td>Độ trễ (Chỉ cho Subscriptions, mặc định: 30)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">expiry</span></td>
                                                <td>Ngày hết hạn (Chỉ cho Subscriptions, tùy chọn)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">country</span></td>
                                                <td>Mã quốc gia (Chỉ cho Web Traffic, mặc định: US)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">device</span></td>
                                                <td>Thiết bị (Chỉ cho Web Traffic, mặc định: 1)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">type_of_traffic</span></td>
                                                <td>Loại traffic (Chỉ cho Web Traffic, 1=Google Keyword, 2=Referring URL,
                                                    mặc định: 1)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">google_keyword</span></td>
                                                <td>Từ khóa Google (Chỉ cho Web Traffic khi type_of_traffic=1)</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">referring_url</span></td>
                                                <td>URL giới thiệu (Chỉ cho Web Traffic khi type_of_traffic=2)</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('add-order-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="add-order-response" data-raw='{
              "order": 23501
            }'>
                                        <pre>{
              <span class="json-key">"order"</span><span class="json-punctuation">:</span> <span class="json-number">23501</span>
            }</pre>
                                    </div>
                                </div>
                                <div class="alert alert-info mt-3 mb-0">
                                    <div class="d-flex align-items-start">
                                        <i class="ti ti-info-circle me-2 f-20 mt-1"></i>
                                        <div>
                                            <strong>Lưu ý:</strong> Service ID là ID từ website của bạn (không phải ID từ
                                            provider API).
                                            Bạn có thể lấy Service ID từ API <code>action=services</code>.
                                            Order ID trả về cũng là ID từ website của bạn.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Status Tab -->
        <div class="tab-pane fade" id="order-status" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-search me-2"></i>Order Status
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"status"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">order</span></td>
                                                <td>Order ID</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('order-status-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="order-status-response" data-raw='{
              "charge": "0.27819",
              "start_count": "3572",
              "status": "Completed",
              "remains": "157"
            }'>
                                        <pre>{
              <span class="json-key">"charge"</span><span class="json-punctuation">:</span> <span class="json-string">"0.27819"</span><span class="json-punctuation">,</span>
              <span class="json-key">"start_count"</span><span class="json-punctuation">:</span> <span class="json-string">"3572"</span><span class="json-punctuation">,</span>
              <span class="json-key">"status"</span><span class="json-punctuation">:</span> <span class="json-string">"Completed"</span><span class="json-punctuation">,</span>
              <span class="json-key">"remains"</span><span class="json-punctuation">:</span> <span class="json-string">"157"</span>
            }</pre>
                                    </div>
                                </div>
                                <div class="alert alert-info mt-3 mb-0">
                                    <div class="d-flex align-items-center">
                                        <i class="ti ti-info-circle me-2 f-20"></i>
                                        <div>
                                            <strong>Status:</strong> Pending, Processing, In progress, Completed, Partial,
                                            Canceled
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Multiple Orders Tab -->
        <div class="tab-pane fade" id="multiple-orders" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-file-text me-2"></i>Multiple Orders Status
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"status"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">orders</span></td>
                                                <td>Order IDs separated by comma</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('multiple-orders-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="multiple-orders-response" data-raw='{
              "123": {
                "charge": "0.27819",
                "start_count": "3572",
                "status": "Partial",
                "remains": "157"
              },
              "456": {
                "error": "Incorrect order ID"
              },
              "789": {
                "charge": "1.44219",
                "start_count": "234",
                "status": "In progress",
                "remains": "10"
              }
            }'>
                                        <pre>{
              <span class="json-key">"123"</span><span class="json-punctuation">:</span> {
                <span class="json-key">"charge"</span><span class="json-punctuation">:</span> <span class="json-string">"0.27819"</span><span class="json-punctuation">,</span>
                <span class="json-key">"start_count"</span><span class="json-punctuation">:</span> <span class="json-string">"3572"</span><span class="json-punctuation">,</span>
                <span class="json-key">"status"</span><span class="json-punctuation">:</span> <span class="json-string">"Partial"</span><span class="json-punctuation">,</span>
                <span class="json-key">"remains"</span><span class="json-punctuation">:</span> <span class="json-string">"157"</span>
              }<span class="json-punctuation">,</span>
              <span class="json-key">"456"</span><span class="json-punctuation">:</span> {
                <span class="json-key">"error"</span><span class="json-punctuation">:</span> <span class="json-string">"Incorrect order ID"</span>
              }<span class="json-punctuation">,</span>
              <span class="json-key">"789"</span><span class="json-punctuation">:</span> {
                <span class="json-key">"charge"</span><span class="json-punctuation">:</span> <span class="json-string">"1.44219"</span><span class="json-punctuation">,</span>
                <span class="json-key">"start_count"</span><span class="json-punctuation">:</span> <span class="json-string">"234"</span><span class="json-punctuation">,</span>
                <span class="json-key">"status"</span><span class="json-punctuation">:</span> <span class="json-string">"In progress"</span><span class="json-punctuation">,</span>
                <span class="json-key">"remains"</span><span class="json-punctuation">:</span> <span class="json-string">"10"</span>
              }
            }</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Cancel Tab -->
        <div class="tab-pane fade" id="create-cancel" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-x me-2"></i>Create Cancel
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"cancel"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">orders</span></td>
                                                <td>Order IDs (separated by a comma, up to 100 IDs)</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('cancel-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="cancel-response" data-raw='[
              {
                "order": 9,
                "cancel": {
                  "error": "Incorrect order ID"
                }
              },
              {
                "order": 2,
                "cancel": 1
              }
            ]'>
                                        <pre>[
              {
                <span class="json-key">"order"</span><span class="json-punctuation">:</span> <span class="json-number">9</span><span class="json-punctuation">,</span>
                <span class="json-key">"cancel"</span><span class="json-punctuation">:</span> {
                  <span class="json-key">"error"</span><span class="json-punctuation">:</span> <span class="json-string">"Incorrect order ID"</span>
                }
              }<span class="json-punctuation">,</span>
              {
                <span class="json-key">"order"</span><span class="json-punctuation">:</span> <span class="json-number">2</span><span class="json-punctuation">,</span>
                <span class="json-key">"cancel"</span><span class="json-punctuation">:</span> <span class="json-number">1</span>
              }
            ]</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Balance Tab -->
        <div class="tab-pane fade" id="balance" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-wallet me-2"></i>Balance
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"balance"</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('balance-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="balance-response" data-raw='{
              "balance": "100.84292",
              "currency": "USD"
            }'>
                                        <pre>{
              <span class="json-key">"balance"</span><span class="json-punctuation">:</span> <span class="json-string">"100.84292"</span><span class="json-punctuation">,</span>
              <span class="json-key">"currency"</span><span class="json-punctuation">:</span> <span class="json-string">"USD"</span>
            }</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Refill Tab -->
        <div class="tab-pane fade" id="create-refill" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-refresh me-2"></i>Create Refill
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"refill"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">order</span></td>
                                                <td>Order ID</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('refill-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="refill-response" data-raw='{
              "refill": "1"
            }'>
                                        <pre>{
              <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-string">"1"</span>
            }</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Multiple Refill Tab -->
        <div class="tab-pane fade" id="create-multiple-refill" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-copy me-2"></i>Create Multiple Refill
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"refill"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">orders</span></td>
                                                <td>Order IDs separated by comma</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('multiple-refill-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="multiple-refill-response" data-raw='[
              {
                "order": 1,
                "refill": 1
              },
              {
                "order": 2,
                "refill": 2
              },
              {
                "order": 3,
                "refill": {
                  "error": "Incorrect order ID"
                }
              }
            ]'>
                                        <pre>[
              {
                <span class="json-key">"order"</span><span class="json-punctuation">:</span> <span class="json-number">1</span><span class="json-punctuation">,</span>
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-number">1</span>
              }<span class="json-punctuation">,</span>
              {
                <span class="json-key">"order"</span><span class="json-punctuation">:</span> <span class="json-number">2</span><span class="json-punctuation">,</span>
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-number">2</span>
              }<span class="json-punctuation">,</span>
              {
                <span class="json-key">"order"</span><span class="json-punctuation">:</span> <span class="json-number">3</span><span class="json-punctuation">,</span>
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> {
                  <span class="json-key">"error"</span><span class="json-punctuation">:</span> <span class="json-string">"Incorrect order ID"</span>
                }
              }
            ]</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Refill Status Tab -->
        <div class="tab-pane fade" id="refill-status" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-search me-2"></i>Refill Status
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"refill_status"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">refill</span></td>
                                                <td>Refill ID</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('refill-status-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="refill-status-response" data-raw='{
              "status": "Completed"
            }'>
                                        <pre>{
              <span class="json-key">"status"</span><span class="json-punctuation">:</span> <span class="json-string">"Completed"</span>
            }</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Multiple Refill Status Tab -->
        <div class="tab-pane fade" id="multiple-refill-status" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-file-search me-2"></i>Multiple Refill Status
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="api-param-section">
                                <h6>
                                    <i class="ti ti-settings me-2"></i>Parameters
                                </h6>
                                <div class="table-responsive">
                                    <table class="table parameter-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th>Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td><span class="param-name">key</span></td>
                                                <td>Your API key</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">action</span></td>
                                                <td>"refill_status"</td>
                                            </tr>
                                            <tr>
                                                <td><span class="param-name">refills</span></td>
                                                <td>Refill IDs (separated by a comma, up to 100 IDs)</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="api-response-section">
                                <h6>
                                    <i class="ti ti-code me-2"></i>Example Response
                                </h6>
                                <div class="code-block-wrapper">
                                    <button class="copy-btn" onclick="copyToClipboard('multiple-refill-status-response')">
                                        <i class="ti ti-copy me-1"></i>Copy
                                    </button>
                                    <div class="code-block" id="multiple-refill-status-response" data-raw='[
              {
                "refill": 1,
                "status": "Completed"
              },
              {
                "refill": 2,
                "status": "Rejected"
              },
              {
                "refill": 3,
                "status": {
                  "error": "Refill not found"
                }
              }
            ]'>
                                        <pre>[
              {
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-number">1</span><span class="json-punctuation">,</span>
                <span class="json-key">"status"</span><span class="json-punctuation">:</span> <span class="json-string">"Completed"</span>
              }<span class="json-punctuation">,</span>
              {
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-number">2</span><span class="json-punctuation">,</span>
                <span class="json-key">"status"</span><span class="json-punctuation">:</span> <span class="json-string">"Rejected"</span>
              }<span class="json-punctuation">,</span>
              {
                <span class="json-key">"refill"</span><span class="json-punctuation">:</span> <span class="json-number">3</span><span class="json-punctuation">,</span>
                <span class="json-key">"status"</span><span class="json-punctuation">:</span> {
                  <span class="json-key">"error"</span><span class="json-punctuation">:</span> <span class="json-string">"Refill not found"</span>
                }
              }
            ]</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Service Types Guide Tab -->
        <div class="tab-pane fade" id="service-types-guide" role="tabpanel">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-book me-2"></i>Hướng dẫn Add Order theo loại dịch vụ
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <!-- Default -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Default
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID (ID từ website của bạn)</li>
                                        <li><code>link</code> - Link đến trang cần tăng</li>
                                        <li><code>quantity</code> - Số lượng cần giao</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 1,
              "link": "https://example.com/post/123",
              "quantity": 1000
            }</code></pre>
                                </div>
                            </div>

                            <!-- Package -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Package
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang cần tăng</li>
                                    </ul>
                                    <p class="mb-2"><strong>Lưu ý:</strong> Package không cần <code>quantity</code></p>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 2,
              "link": "https://example.com/post/123"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Custom Comments -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Custom Comments
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang cần bình luận</li>
                                        <li><code>quantity</code> - Số lượng bình luận</li>
                                        <li><code>comments</code> - Nội dung bình luận (bắt buộc)</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 3,
              "link": "https://example.com/post/123",
              "quantity": 50,
              "comments": "Tuyệt vời! 👍"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Custom Comments Package -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Custom Comments Package
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang cần bình luận</li>
                                        <li><code>comments</code> - Nội dung bình luận (bắt buộc)</li>
                                    </ul>
                                    <p class="mb-2"><strong>Lưu ý:</strong> Package không cần <code>quantity</code></p>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 4,
              "link": "https://example.com/post/123",
              "comments": "Tuyệt vời! 👍"
            }</code></pre>
                                </div>
                            </div>

                            <!-- SEO -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>SEO
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang cần SEO</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>keywords</code> - Từ khóa SEO</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 5,
              "link": "https://example.com",
              "quantity": 1000,
              "keywords": "seo, marketing, digital"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Mentions Hashtag -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Mentions Hashtag
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>hashtag</code> - Hashtag cần mention</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 6,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "hashtag": "viral"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Mentions with Hashtags -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Mentions with Hashtags
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>usernames</code> - Danh sách username, phân cách bằng dấu phẩy</li>
                                        <li><code>hashtags</code> - Danh sách hashtags, phân cách bằng dấu phẩy</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 7,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "usernames": "user1,user2,user3",
              "hashtags": "viral,trending,hot"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Mentions Custom List -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Mentions Custom List
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>usernames</code> - Danh sách username, phân cách bằng dấu phẩy</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 8,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "usernames": "user1,user2,user3"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Mentions User Followers -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Mentions User Followers
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>username</code> - Username để lấy followers</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 9,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "username": "target_user"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Mentions Media Likers -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Mentions Media Likers
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>media</code> - Link đến media</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 10,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "media": "https://example.com/media/456"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Comment Likes -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Comment Likes
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>comment_likes_username</code> - Username của comment cần like</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 11,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "comment_likes_username": "comment_author"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Poll -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Poll
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến poll</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>answer_number</code> - Số câu trả lời (1, 2, 3, ...)</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 12,
              "link": "https://example.com/poll/123",
              "quantity": 100,
              "answer_number": 1
            }</code></pre>
                                </div>
                            </div>

                            <!-- Comment Replies -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Comment Replies
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>comment_replies_username</code> - Username của comment cần reply</li>
                                        <li><code>comment_replies_comments</code> - Nội dung reply</li>
                                    </ul>
                                    <p class="mb-2"><strong>Lưu ý:</strong> Không cần <code>quantity</code></p>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 13,
              "link": "https://example.com/post/123",
              "comment_replies_username": "comment_author",
              "comment_replies_comments": "Đồng ý với bạn!"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Invites from Groups -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Invites from Groups
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>quantity</code> - Số lượng</li>
                                        <li><code>groups</code> - Danh sách groups, phân cách bằng dấu phẩy</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 14,
              "link": "https://example.com/post/123",
              "quantity": 100,
              "groups": "group1,group2,group3"
            }</code></pre>
                                </div>
                            </div>

                            <!-- Subscriptions -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Subscriptions
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang</li>
                                        <li><code>subscription_username</code> - Username để subscribe</li>
                                    </ul>
                                    <p class="mb-2"><strong>Tham số tùy chọn:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>min_posts</code> - Số bài viết tối thiểu (mặc định: 100)</li>
                                        <li><code>max_posts</code> - Số bài viết tối đa (mặc định: 110)</li>
                                        <li><code>posts</code> - Số bài viết</li>
                                        <li><code>old_posts</code> - Số bài viết cũ</li>
                                        <li><code>delay</code> - Độ trễ (mặc định: 30)</li>
                                        <li><code>expiry</code> - Ngày hết hạn</li>
                                    </ul>
                                    <p class="mb-2"><strong>Lưu ý:</strong> Không cần <code>quantity</code></p>
                                    <p class="mb-2"><strong>Ví dụ:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 15,
              "link": "https://example.com/user/123",
              "subscription_username": "target_user",
              "min_posts": 100,
              "max_posts": 110,
              "delay": 30
            }</code></pre>
                                </div>
                            </div>

                            <!-- Web Traffic -->
                            <div class="mb-4">
                                <h6 class="fw-semibold mb-3">
                                    <i class="ti ti-circle me-2 text-primary"></i>Web Traffic
                                </h6>
                                <div class="alert alert-light border">
                                    <p class="mb-2"><strong>Tham số bắt buộc:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>service</code> - Service ID</li>
                                        <li><code>link</code> - Link đến trang web</li>
                                        <li><code>quantity</code> - Số lượng traffic</li>
                                    </ul>
                                    <p class="mb-2"><strong>Tham số tùy chọn:</strong></p>
                                    <ul class="mb-2">
                                        <li><code>country</code> - Mã quốc gia (mặc định: US)</li>
                                        <li><code>device</code> - Thiết bị (mặc định: 1)</li>
                                        <li><code>type_of_traffic</code> - Loại traffic (1=Google Keyword, 2=Referring URL,
                                            mặc định: 1)</li>
                                        <li><code>google_keyword</code> - Từ khóa Google (khi type_of_traffic=1)</li>
                                        <li><code>referring_url</code> - URL giới thiệu (khi type_of_traffic=2)</li>
                                    </ul>
                                    <p class="mb-2"><strong>Ví dụ với Google Keyword:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded mb-2"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 16,
              "link": "https://example.com",
              "quantity": 1000,
              "country": "US",
              "device": "1",
              "type_of_traffic": "1",
              "google_keyword": "seo marketing"
            }</code></pre>
                                    <p class="mb-2"><strong>Ví dụ với Referring URL:</strong></p>
                                    <pre class="bg-dark text-light p-3 rounded"><code>{
              "key": "your_api_key",
              "action": "add",
              "service": 16,
              "link": "https://example.com",
              "quantity": 1000,
              "country": "US",
              "device": "1",
              "type_of_traffic": "2",
              "referring_url": "https://google.com"
            }</code></pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let fullApiKey = '{{ auth()->check() ? (auth()->user()->api_key ?? "") : "" }}';
        let apiKeyVisible = false;

        function toggleApiKeyDisplay() {
            const displayEl = document.getElementById('api-key-display');
            const iconEl = document.getElementById('toggle-icon');

            if (!displayEl || !iconEl || !fullApiKey) return;

            apiKeyVisible = !apiKeyVisible;

            if (apiKeyVisible) {
                displayEl.textContent = fullApiKey;
                iconEl.setAttribute('icon', 'solar:eye-crossed-linear');
            } else {
                displayEl.textContent = fullApiKey.substring(0, 6) + '********';
                iconEl.setAttribute('icon', 'solar:eye-linear');
            }
        }

        function copyFullApiKey() {
            if (!fullApiKey) {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'Bạn cần đăng nhập để sử dụng tính năng này.' });
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cảnh báo',
                        text: 'Bạn cần đăng nhập để sử dụng tính năng này.'
                    });
                }
                return;
            }

            navigator.clipboard.writeText(fullApiKey).then(() => {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'success', title: 'Thành công', message: 'Đã sao chép API Key vào clipboard!' });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: 'Đã sao chép API Key vào clipboard!',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            }).catch(() => {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Không thể sao chép API Key. Vui lòng thử lại.' });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Không thể sao chép API Key. Vui lòng thử lại.'
                    });
                }
            });
        }

        function generateApiKey() {
            Swal.fire({
                title: 'Tạo API Key?',
                text: 'Bạn có chắc chắn muốn tạo API Key mới?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Tạo mới',
                cancelButtonText: 'Hủy',
                confirmButtonColor: '#4680ff'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('{{ route('client.account.regenerate-api-key') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    }).then(response => response.json()).then(data => {
                        if (data.success) {
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'success', title: 'Thành công', message: 'API Key mới đã được tạo!' });
                                setTimeout(() => {
                                    location.reload();
                                }, 1500);
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Thành công',
                                    text: 'API Key mới đã được tạo!',
                                    confirmButtonText: 'Tải lại trang'
                                }).then(() => {
                                    location.reload();
                                });
                            }
                        } else {
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'error', title: 'Lỗi', message: data.message || 'Không thể tạo API Key mới.' });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Lỗi',
                                    text: data.message || 'Không thể tạo API Key mới.'
                                });
                            }
                        }
                    }).catch(() => {
                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Đã xảy ra lỗi khi tạo API Key mới.' });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: 'Đã xảy ra lỗi khi tạo API Key mới.'
                            });
                        }
                    });
                }
            });
        }

        function changeApiKey() {
            if (!fullApiKey) {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'Bạn cần đăng nhập để sử dụng tính năng này.' });
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cảnh báo',
                        text: 'Bạn cần đăng nhập để sử dụng tính năng này.'
                    });
                }
                return;
            }

            Swal.fire({
                title: 'Tạo API Key mới?',
                text: 'API Key cũ sẽ không còn hiệu lực sau khi tạo mới. Bạn có chắc chắn?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Tạo mới',
                cancelButtonText: 'Hủy',
                confirmButtonColor: '#4680ff'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('{{ route('client.account.regenerate-api-key') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    }).then(response => response.json()).then(data => {
                        if (data.success) {
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'success', title: 'Thành công', message: 'API Key mới đã được tạo!' });
                                setTimeout(() => {
                                    location.reload();
                                }, 1500);
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Thành công',
                                    text: 'API Key mới đã được tạo!',
                                    confirmButtonText: 'Tải lại trang'
                                }).then(() => {
                                    location.reload();
                                });
                            }
                        } else {
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'error', title: 'Lỗi', message: data.message || 'Không thể tạo API Key mới.' });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Lỗi',
                                    text: data.message || 'Không thể tạo API Key mới.'
                                });
                            }
                        }
                    }).catch(() => {
                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Đã xảy ra lỗi khi tạo API Key mới.' });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: 'Đã xảy ra lỗi khi tạo API Key mới.'
                            });
                        }
                    });
                }
            });
        }

        function copyToClipboard(elementId) {
            const element = document.getElementById(elementId);
            if (!element) return;

            const rawData = element.getAttribute('data-raw');
            const textToCopy = rawData || element.textContent;

            navigator.clipboard.writeText(textToCopy).then(() => {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'success', title: 'Đã sao chép!', message: 'Đã sao chép vào clipboard' });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Đã sao chép!',
                        text: 'Đã sao chép vào clipboard',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }).catch(() => {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Không thể sao chép. Vui lòng thử lại.' });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Không thể sao chép. Vui lòng thử lại.'
                    });
                }
            });
        }

        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function () {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // API Whitelist functions
        @auth
                                const currentIp = '{{ request()->ip() }}';

            function addCurrentIp() {
                const textarea = document.getElementById('api_whitelist');
                if (!textarea) return;

                const currentValue = textarea.value.trim();
                const ips = currentValue ? currentValue.split('\n').map(ip => ip.trim()).filter(ip => ip) : [];

                if (ips.includes(currentIp)) {
                    if (typeof Toast !== 'undefined') {
                        Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'IP hiện tại đã có trong danh sách.' });
                    } else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Cảnh báo',
                            text: 'IP hiện tại đã có trong danh sách.'
                        });
                    }
                    return;
                }

                ips.push(currentIp);
                textarea.value = ips.join('\n');

                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'success', title: 'Thành công', message: 'Đã thêm IP hiện tại vào danh sách.' });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: 'Đã thêm IP hiện tại vào danh sách.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            }

            function clearAllIps() {
                Swal.fire({
                    title: 'Xóa tất cả IP?',
                    text: 'Bạn có chắc chắn muốn xóa tất cả IP trong danh sách?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Xóa tất cả',
                    cancelButtonText: 'Hủy',
                    confirmButtonColor: '#dc3545'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const textarea = document.getElementById('api_whitelist');
                        if (textarea) {
                            textarea.value = '';
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'success', title: 'Thành công', message: 'Đã xóa tất cả IP.' });
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Thành công',
                                    text: 'Đã xóa tất cả IP.',
                                    timer: 1500,
                                    showConfirmButton: false
                                });
                            }
                        }
                    }
                });
            }

            // Handle API Whitelist form submission
            document.getElementById('apiWhitelistForm')?.addEventListener('submit', function (e) {
                e.preventDefault();

                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalBtnHtml = submitBtn.innerHTML;

                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang lưu...';

                fetch('{{ route('api.documentation.save-whitelist') }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                })
                    .then(response => response.json())
                    .then(data => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;

                        if (data.status === 'success') {
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'success', title: 'Thành công', message: data.message });
                            } else {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Thành công',
                                    text: data.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            }
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            if (typeof Toast !== 'undefined') {
                                Toast.fire({ icon: 'error', title: 'Lỗi', message: data.message || 'Không thể lưu cài đặt.' });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Lỗi',
                                    text: data.message || 'Không thể lưu cài đặt.'
                                });
                            }
                        }
                    })
                    .catch(error => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;

                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Đã xảy ra lỗi khi lưu cài đặt.' });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: 'Đã xảy ra lỗi khi lưu cài đặt.'
                            });
                        }
                    });
            });
        @endauth
    </script>
@endpush