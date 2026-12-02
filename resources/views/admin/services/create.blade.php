@extends('admin.layouts.app')

@section('title', 'Tạo dịch vụ mới - Admin')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Tạo dịch vụ mới</h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.services.index') }}">QL Dịch vụ</a></li>
                            <li class="breadcrumb-item active">Thêm mới</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-12">
                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.services.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="is_manual" id="is_manual" value="0">

                            <div class="row g-4">
                                <!-- Cột trái: CẤU HÌNH & TRẠNG THÁI -->
                                <div class="col-lg-5">
                                    <!-- Card 1: Cấu hình API -->
                                    <div class="card shadow-sm border-0 mb-4"
                                        style="border-radius: 12px; border: 1px solid #eef2f6!important;">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-4 d-flex align-items-center">
                                                <i class="ti ti-server me-2 text-warning" style="font-size: 18px;"></i> CẤU
                                                HÌNH NHÀ CUNG CẤP
                                            </h6>
                                            <div class="mb-3" id="provider_group">
                                                <label class="form-label fw-semibold">Nhà cung cấp (Bỏ trống = Đơn tay)</label>
                                                <select class="form-control fw-semibold" name="provider_id" id="provider_id" @if($isChildSite) disabled @endif>
                                                    <option value="">-- Dịch vụ Thủ công (Đơn tay) --</option>
                                                    @foreach ($providers as $provider)
                                                        <option value="{{ $provider->id }}"
                                                            data-is-manual="{{ $provider->domain === 'manual' || $provider->name === 'Đơn tay' ? '1' : '0' }}"
                                                            data-currency="{{ $provider->currency }}"
                                                            {{ old('provider_id') == $provider->id ? 'selected' : '' }}>
                                                            {{ $provider->name }} ({{ $provider->currency }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="d-none">
                                                <select id="platform_select"></select>
                                            </div>
                                            <div class="mb-3" id="service_id_group">
                                                <label class="form-label fw-semibold">Service ID <span
                                                        class="text-danger">*</span></label>
                                                <div id="service_id_select_wrap" class="d-none">
                                                    <select class="form-control fw-semibold" id="service_id_select"
                                                        style="width: 100%;"></select>
                                                </div>
                                                <div id="service_id_input_wrap">
                                                    <input type="number" class="form-control" name="service_id"
                                                        id="service_id_input" value="{{ old('service_id') }}"
                                                        placeholder="Ví dụ: 12345" min="1">
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card 2: Tùy chọn nâng cao -->
                                    <div class="card shadow-sm border-0 mb-4"
                                        style="border-radius: 12px; border: 1px solid #eef2f6!important;">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-4 d-flex align-items-center">
                                                <i class="ti ti-adjustments me-2 text-info" style="font-size: 18px;"></i>
                                                TÙY CHỌN NÂNG CAO
                                            </h6>
                                            <div class="form-check form-switch mb-3">
                                                <input class="form-check-input" type="checkbox" name="dripfeed"
                                                    id="dripfeed" {{ old('dripfeed') ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="dripfeed">Hỗ trợ
                                                    Dripfeed</label>
                                            </div>
                                            <div class="form-check form-switch mb-3">
                                                <input class="form-check-input" type="checkbox" name="refill"
                                                    id="refill" {{ old('refill') ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="refill">Hỗ trợ Bảo hành
                                                    (Refill)</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="cancel"
                                                    id="cancel" {{ old('cancel') ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="cancel">Cho phép Hủy
                                                    đơn</label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card 3: Trạng thái (Đã chuyển xuống) -->
                                    <div class="card shadow-sm border-0"
                                        style="border-radius: 12px; border: 1px solid #eef2f6!important;">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-4 d-flex align-items-center">
                                                <span
                                                    style="width: 4px; height: 18px; background: #5d87ff; border-radius: 2px; margin-right: 8px; display: inline-block;"></span>
                                                <i class="ti ti-toggle-right me-2 text-success"
                                                    style="font-size: 20px;"></i> TRẠNG THÁI
                                            </h6>
                                            <div class="mb-0">
                                                <label class="form-label fw-semibold"><i class="ti ti-eye me-1"></i> Hiển
                                                    Thị <span class="text-danger">*</span></label>
                                                <select class="form-control mb-1" name="is_active" id="is_active">
                                                    <option value="1" {{ old('is_active', 1) == 1 ? 'selected' : '' }}>Hiển
                                                        Thị</option>
                                                    <option value="0" {{ old('is_active', 1) == 0 ? 'selected' : '' }}>Ẩn
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Cột phải: Thông tin chính -->
                                <div class="col-lg-7">
                                    <div class="card shadow-sm border-0 mb-4"
                                        style="border-radius: 12px; border: 1px solid #eef2f6!important;">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-4 d-flex align-items-center">
                                                <i class="ti ti-info-circle me-2 text-primary" style="font-size: 18px;"></i>
                                                THÔNG TIN CHÍNH
                                            </h6>

                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Danh mục dịch vụ <span
                                                        class="text-danger">*</span></label>
                                                <select class="form-control fw-semibold" name="category_id" id="category_id"
                                                    required>
                                                    <option value="">-- Chọn danh mục --</option>
                                                    @php
                                                        $groupedCategories = collect($categories)->groupBy(function ($cat) {
                                                            return $cat->platform ? $cat->platform->name : 'Khác';
                                                        });
                                                    @endphp
                                                    @foreach ($groupedCategories as $platformName => $cats)
                                                        <optgroup label="{{ $platformName }}">
                                                            @foreach ($cats as $category)
                                                                <option value="{{ $category->id }}"
                                                                    {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                                                    ↳ {{ $category->name }}
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Tên dịch vụ <span
                                                                class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="name"
                                                            value="{{ old('name') }}"
                                                            placeholder="Ví dụ: Like bài viết Facebook - Lên nhanh"
                                                            required>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Nhập Service Web</label>
                                                        <input type="number" class="form-control" name="custom_id"
                                                            value="{{ old('custom_id') }}"
                                                            placeholder="Bỏ trống hệ thống tự tạo ID ngẫu nhiên" min="1">
                                                        <small class="text-muted d-block mt-1">Sẽ hiển thị ra trang mua cho khách thay vì Service ID của nguồn.</small>
                                                    </div>
                                                </div>

                                                <div class="col-md-12">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Logo Dịch Vụ</label>
                                                        <select class="form-control fw-semibold" name="icon_type" id="icon_type" onchange="toggleIconGroups()">
                                                            <option value="default" {{ old('icon_type') === 'default' ? 'selected' : '' }}>Mặc định (Từ danh mục)</option>
                                                            <option value="upload" {{ old('icon_type') === 'upload' ? 'selected' : '' }}>Upload ảnh</option>
                                                            <option value="link" {{ old('icon_type') === 'link' ? 'selected' : '' }}>Nhập link ảnh</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="col-md-12 d-none" id="icon_upload_group">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Upload Icon mới</label>
                                                        <input type="file" class="form-control" name="icon_file" accept="image/*">
                                                        @error('icon_file')
                                                            <small class="text-danger mt-1 d-block">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-12 d-none" id="icon_link_group">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Link Icon</label>
                                                        <input type="text" class="form-control" name="icon_link" value="{{ old('icon_link') }}" placeholder="https://example.com/icon.png">
                                                        @error('icon_link')
                                                            <small class="text-danger mt-1 d-block">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>

                                                <div class="col-md-12">
                                                    <label class="form-label fw-semibold">Loại dịch vụ <span
                                                            class="text-danger">*</span></label>
                                                    <select class="form-control fw-semibold" name="type" id="type"
                                                        required>
                                                        <option value="Default">Default</option>
                                                        <option value="Package">Package</option>
                                                        <option value="Custom Comments">Custom Comments</option>
                                                        <option value="Custom Comments Package">Custom Comments Package
                                                        </option>
                                                        <option value="Mentions Hashtag">Mentions Hashtag</option>
                                                        <option value="Mentions with Hashtags">Mentions with Hashtags
                                                        </option>
                                                        <option value="Mentions Custom List">Mentions Custom List</option>
                                                        <option value="Mentions User Followers">Mentions User Followers
                                                        </option>
                                                        <option value="Mentions Media Likers">Mentions Media Likers
                                                        </option>
                                                        <option value="Comment Likes">Comment Likes</option>
                                                        <option value="Poll">Poll</option>
                                                        <option value="Comment Replies">Comment Replies</option>
                                                        <option value="Invites from Groups">Invites from Groups</option>
                                                        <option value="Subscriptions">Subscriptions</option>
                                                        <option value="Web Traffic">Web Traffic</option>
                                                        <option value="SEO">SEO</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Mô tả chi tiết</label>
                                                <textarea class="form-control" name="desc" id="desc-editor" rows="6">{{ old('desc') }}</textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card shadow-sm border-0 mb-4"
                                        style="border-radius: 12px; border: 1px solid #eef2f6!important;">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-4 d-flex align-items-center">
                                                <i class="ti ti-coin me-2 text-success" style="font-size: 18px;"></i> CẤU
                                                HÌNH GIÁ & SỐ LƯỢNG
                                            </h6>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Giá gốc (API / 1000)</label>
                                                <div class="input-group">
                                                    <input type="text" class="form-control text-end bg-light fw-bold"
                                                        id="original_rate" name="original_rate"
                                                        value="{{ old('original_rate') }}" readonly placeholder="0">
                                                    <span class="input-group-text">/ 1000</span>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold text-danger">Giá bán (Web / 1000)
                                                    <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="text" inputmode="decimal"
                                                        class="form-control text-end border-danger fw-bold" name="rate"
                                                        id="rate" value="{{ old('rate') }}" required
                                                        placeholder="0.00" pattern="[0-9.,]+">
                                                    <span class="input-group-text bg-danger text-white border-danger">/
                                                        1000</span>
                                                </div>
                                                <small class="text-muted" id="rateHelp">Giá dịch vụ (theo currency của nhà
                                                    cung
                                                    cấp)</small>
                                            </div>

                                            <div class="row">
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold">Tối thiểu <span
                                                            class="text-danger">*</span></label>
                                                    <input type="number" class="form-control" name="min"
                                                        value="{{ old('min', 1) }}" min="1" required>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold">Tối đa <span
                                                            class="text-danger">*</span></label>
                                                    <input type="number" class="form-control" name="max"
                                                        value="{{ old('max', 1000) }}" min="1" required>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card shadow-sm border-0 mb-4"
                                        style="border-radius: 12px; border: 1px solid #eef2f6!important;">
                                        <div class="card-body p-4">
                                            <h6 class="fw-bold mb-3 d-flex align-items-center">
                                                <i class="ti ti-list me-2 text-primary" style="font-size: 18px;"></i> GIÁ
                                                THEO CẤP BẬC
                                            </h6>
                                            <p class="text-muted small mb-3">Thiết lập % tăng giá cho từng cấp bậc. Để trống
                                                hoặc 0 sẽ sử dụng giá mặc định.</p>
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 30%;">CẤP BẬC</th>
                                                            <th style="width: 100%;">% TĂNG GIÁ</th>
                                                            <th style="width: 20%;">GIÁ SAU KHI TĂNG</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($levels ?? [] as $index => $level)
                                                            @continue (!is_object($level) || !isset($level->name))
                                                            <tr>
                                                                <td>
                                                                    <span
                                                                        class="fw-semibold">{{ $level->display_name ?? ($level->name ?? 'N/A') }}</span>
                                                                    <input type="hidden"
                                                                        name="level_prices[{{ $index }}][level]"
                                                                        value="{{ $level->name }}">
                                                                </td>
                                                                <td>
                                                                    <div class="input-group">
                                                                        <input type="text" inputmode="decimal"
                                                                            class="form-control level-price-input"
                                                                            name="level_prices[{{ $index }}][price_increase_percent]"
                                                                            value="{{ old("level_prices.{$index}.price_increase_percent", data_get(isset($defaultPrices) && $defaultPrices && method_exists($defaultPrices, 'get') ? $defaultPrices->get($level->name) : null, 'price_increase_percent', 0)) }}"
                                                                            placeholder="0" pattern="[0-9.,]+"
                                                                            data-level="{{ $level->name }}"
                                                                            data-base-rate-id="rate">
                                                                        <span class="input-group-text">%</span>
                                                                    </div>
                                                                </td>
                                                                <td>
                                                                    <span class="text-muted fw-semibold level-final-price"
                                                                        data-level="{{ $level->name }}">
                                                                        -
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 mt-4">
                                        <a href="{{ route('admin.services.index') }}"
                                            class="btn btn-light border fw-semibold px-4 py-2" style="border-radius: 8px;">
                                            Quay Lại
                                        </a>
                                        <button type="submit" class="btn btn-primary fw-semibold px-4 py-2 shadow-sm"
                                            style="border-radius: 8px;">
                                            Thêm Mới
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.ckeditor.com/4.22.1/full-all/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const providerGroup = document.getElementById('provider_group');
            const serviceIdGroup = document.getElementById('service_id_group');
            const isManualInput = document.getElementById('is_manual');

            const providerSelect = document.getElementById('provider_id');
            const serviceIdInput = document.getElementById('service_id_input');
            const categorySelect = document.getElementById('category_id');

            let providerCategoriesData = [];

            const serviceIdSelectWrap = document.getElementById('service_id_select_wrap');
            const serviceIdInputWrap = document.getElementById('service_id_input_wrap');
            const platformSelect = document.getElementById('platform_select');

            function refreshSelect2(element) {
                if (typeof $ !== 'undefined' && $.fn.select2 && element) {
                    const $el = $(element);
                    if ($el.hasClass("select2-hidden-accessible")) {
                        $el.select2('destroy');
                    }
                    $el.select2({
                        theme: 'bootstrap-5',
                        dropdownParent: $(element).parent()
                    });
                }
            }

            refreshSelect2(providerSelect);
            refreshSelect2(categorySelect);

            function updateFormState(isManual) {
                if (isManual) {
                    serviceIdSelectWrap.classList.add('d-none');
                    serviceIdInputWrap.classList.add('d-none');
                    serviceIdGroup.classList.add('d-none');
                    serviceIdInput.removeAttribute('name');
                    serviceIdInput.removeAttribute('required');
                    isManualInput.value = '1';
                } else {
                    serviceIdGroup.classList.remove('d-none');
                    serviceIdInputWrap.classList.add('d-none');
                    serviceIdSelectWrap.classList.remove('d-none');
                    serviceIdInput.removeAttribute('name');
                    isManualInput.value = '0';
                    if (providerSelect.value) fetchProviderData(providerSelect.value);
                }
            }

            $(providerSelect).on('change', function () {
                const providerId = this.value;
                const isManual = $(this).find(':selected').data('is-manual') == 1;

                if (!providerId || isManual) {
                    updateFormState(true);
                    return;
                }
                updateFormState(false);
            });

            // Initialize
            if (providerSelect.value) {
                $(providerSelect).trigger('change');
            } else {
                updateFormState(true);
            }

            function fillServiceInputs(serviceId) {
                if (!serviceId) return;
                let foundService = null;
                let foundCategoryName = null;
                for (const cat of providerCategoriesData) {
                    const s = cat.services.find(serv => serv.service == serviceId);
                    if (s) { foundService = s; foundCategoryName = cat.name; break; }
                }
                if (!foundService) return;

                try {
                    const nameInput = document.querySelector('input[name="name"]');
                    const rateInput = document.getElementById('original_rate');
                    const rateWeb = document.querySelector('input[name="rate"]');
                    const minInput = document.querySelector('input[name="min"]');
                    const maxInput = document.querySelector('input[name="max"]');
                    const typeSelect = document.getElementById('type');
                    const refillCheck = document.getElementById('refill');
                    const cancelCheck = document.getElementById('cancel');
                    const dripfeedCheck = document.getElementById('dripfeed');

                    if (nameInput) nameInput.value = foundService.name || '';
                    if (rateInput) rateInput.value = foundService.rate || '';
                    if (rateWeb) rateWeb.value = foundService.rate || '';
                    if (minInput) minInput.value = foundService.min || 1;
                    if (maxInput) maxInput.value = foundService.max || 1000;
                    if (refillCheck) refillCheck.checked = !!foundService.refill;
                    if (cancelCheck) cancelCheck.checked = !!foundService.cancel;
                    if (dripfeedCheck) dripfeedCheck.checked = !!foundService.dripfeed;

                    // if (foundCategoryName) {
                    //     let exists = false;
                    //     for (let i = 0; i < categorySelect.options.length; i++) {
                    //         if (categorySelect.options[i].value == foundCategoryName || categorySelect.options[i].textContent.includes(foundCategoryName)) {
                    //             categorySelect.selectedIndex = i; exists = true; break;
                    //         }
                    //     }
                    //     if (!exists) {
                    //         const newOpt = new Option(foundCategoryName, foundCategoryName, true, true);
                    //         $(categorySelect).append(newOpt).trigger('change');
                    //     } else {
                    //         $(categorySelect).trigger('change.select2');
                    //     }
                    // }

                    if (typeSelect) {
                        const typeInApi = foundService.type || 'Default';
                        let foundType = false;
                        for (let i = 0; i < typeSelect.options.length; i++) {
                            if (typeSelect.options[i].value.toLowerCase() === typeInApi.toLowerCase()) {
                                typeSelect.selectedIndex = i; foundType = true; break;
                            }
                        }
                        if (!foundType) typeSelect.value = 'Default';
                    }

                    if (foundService.desc || foundService.description) {
                        const desc = foundService.desc || foundService.description;
                        if (typeof CKEDITOR !== 'undefined' && CKEDITOR.instances['desc-editor']) {
                            CKEDITOR.instances['desc-editor'].setData(desc);
                        } else if (window.tinymce && tinymce.get('desc-editor')) {
                            tinymce.get('desc-editor').setContent(desc);
                        } else {
                            document.getElementById('desc-editor').value = desc;
                        }
                    }

                    if (typeof calculateLevelPrices === 'function') {
                        calculateLevelPrices();
                    }
                } catch (e) { console.error('Error filling service:', e); }
            }

            function fetchProviderData(providerId) {
                serviceIdSelectWrap.classList.remove('d-none');
                serviceIdInputWrap.classList.add('d-none');
                serviceIdSelectWrap.innerHTML = '<select class="form-control" id="service_id_select" style="width:100%"><option>Đang tải...</option></select>';
                refreshSelect2(document.getElementById('service_id_select'));

                fetch('{{ route("admin.services.fetch-provider-categories") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ provider_id: providerId })
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            providerCategoriesData = data.data.categories;
                            serviceIdSelectWrap.innerHTML = '<select class="form-control" id="service_id_select" style="width:100%" name="service_id"><option value="">-- Chọn dịch vụ --</option></select>';
                            const select = document.getElementById('service_id_select');
                            let html = '<option value="">-- Chọn dịch vụ --</option>';
                            providerCategoriesData.forEach(cat => {
                                html += `<optgroup label="${cat.name}">`;
                                cat.services.forEach(s => {
                                    html += `<option value="${s.service}">#${s.service} - ${s.name} (${s.rate})</option>`;
                                });
                                html += `</optgroup>`;
                            });
                            select.innerHTML = html;
                            $(select).select2({ theme: 'bootstrap-5', dropdownParent: $(serviceIdSelectWrap) })
                                .on('change', function () { fillServiceInputs(this.value); });
                        } else {
                            serviceIdSelectWrap.classList.add('d-none');
                            serviceIdInputWrap.classList.remove('d-none');
                        }
                    })
                    .catch(e => { console.error(e); serviceIdSelectWrap.classList.add('d-none'); serviceIdInputWrap.classList.remove('d-none'); });
            }

            function calculateLevelPrices() {
                const rateInput = document.querySelector('input[name="rate"]');
                if (!rateInput) return;
                
                let bs = rateInput.value.replace(/,/g, '.');
                const baseRate = parseFloat(bs) || 0;

                document.querySelectorAll('.level-price-input').forEach(function (input) {
                    let p = input.value.replace(/,/g, '.');
                    const percent = parseFloat(p) || 0;
                    const level = input.getAttribute('data-level');

                    let finalPrice = baseRate;
                    if (percent > 0 && baseRate > 0) {
                        finalPrice = baseRate * (1 + (percent / 100));
                    }

                    const finalPriceSpan = document.querySelector(`.level-final-price[data-level="${level}"]`);
                    if (finalPriceSpan) {
                        if (baseRate > 0) {
                            finalPriceSpan.textContent = finalPrice.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                        } else {
                            finalPriceSpan.textContent = '-';
                        }
                    }
                });
            }

            const rateInputWeb = document.querySelector('input[name="rate"]');
            if (rateInputWeb) {
                rateInputWeb.addEventListener('input', calculateLevelPrices);
                rateInputWeb.addEventListener('change', calculateLevelPrices);
                rateInputWeb.addEventListener('keyup', calculateLevelPrices);
            }

            document.querySelectorAll('.level-price-input').forEach(function (input) {
                input.addEventListener('input', calculateLevelPrices);
                input.addEventListener('change', calculateLevelPrices);
                input.addEventListener('keyup', calculateLevelPrices);
            });
            
            calculateLevelPrices();
        });

        // Icon Toggle Logic
        function toggleIconGroups() {
            var iconType = document.getElementById('icon_type').value;
            var groupUpload = document.getElementById('icon_upload_group');
            var groupLink = document.getElementById('icon_link_group');

            if(groupUpload) groupUpload.classList.add('d-none');
            if(groupLink) groupLink.classList.add('d-none');

            if (iconType === 'upload') {
                if(groupUpload) groupUpload.classList.remove('d-none');
            } else if (iconType === 'link') {
                if(groupLink) groupLink.classList.remove('d-none');
            }
        }
        
        // Trigger on load
        document.addEventListener('DOMContentLoaded', function() {
            toggleIconGroups();
        });
    </script>
@endsection