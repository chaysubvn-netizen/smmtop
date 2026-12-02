@extends('admin.layouts.app')

@section('title', 'Sửa dịch vụ - Admin')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">Sửa dịch vụ @if ($isChildSite)
                            <span
                                class="badge bg-light-info text-info fs-xs border border-info border-opacity-25 ms-2 uppercase">Sync
                                Mode</span>
                        @endif
                    </h4>
                    <div class="page-title-right">
                        <ol class="breadcrumb m-0">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.services.index') }}">QL Dịch vụ</a></li>
                            <li class="breadcrumb-item active">Sửa dịch vụ</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-12">
                <div class="card shadow-sm border-0" style="border-radius: 15px;">
                    <div class="card-body p-4">
                        <form id="serviceForm" method="POST" action="{{ route('admin.services.update', $service) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <style>
                                .cke_notification_warning {
                                    display: none !important;
                                }

                                .form-control:focus {
                                    border-color: #5d87ff;
                                    box-shadow: 0 0 0 0.25rem rgba(93, 135, 255, 0.1);
                                }

                                .card-title-underlined {
                                    border-bottom: 2px solid #5d87ff;
                                    display: inline-block;
                                    padding-bottom: 5px;
                                }

                                .form-control {
                                    height: 40px !important;
                                    border-radius: 3px !important;
                                }

                                .input-group>.form-control {
                                    border-top-right-radius: 0px !important;
                                    border-bottom-right-radius: 0px !important;
                                }

                                .input-group-text {
                                    height: 40px !important;
                                    border-top-right-radius: 3px !important;
                                    border-bottom-right-radius: 3px !important;
                                }
                            </style>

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
                                                <label class="form-label fw-semibold">Nhà cung cấp (Bỏ trống = Đơn
                                                    tay)</label>
                                                <select class="form-control fw-semibold" name="provider_id" id="provider_id"
                                                    @if ($isChildSite) disabled @endif>
                                                    <option value="">-- Dịch vụ Thủ công (Đơn tay) --</option>
                                                    @foreach ($providers as $provider)
                                                        <option value="{{ $provider->id }}"
                                                            data-is-manual="{{ $provider->domain === 'manual' || $provider->name === 'Đơn tay' ? '1' : '0' }}"
                                                            data-currency="{{ $provider->currency }}"
                                                            {{ old('provider_id', $service->provider_id) == $provider->id ? 'selected' : '' }}>
                                                            {{ $provider->name }} ({{ $provider->currency }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @if ($isChildSite)
                                                    <input type="hidden" name="provider_id"
                                                        value="{{ $service->provider_id }}">
                                                @endif
                                                @error('provider_id')
                                                    <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                            </div>

                                            <div class="mb-3" id="service_id_group">
                                                <label class="form-label fw-semibold">Service ID <span
                                                        class="text-danger">*</span></label>
                                                <input type="number" class="form-control" name="service_id"
                                                    id="service_id_input"
                                                    value="{{ old('service_id', $service->service_id) }}"
                                                    placeholder="Ví dụ: 12345" min="1" required
                                                    @if ($isChildSite) readonly @endif>
                                                @error('service_id')
                                                    <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                                <small class="text-muted">Service ID từ API của nhà cung cấp</small>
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
                                                    id="dripfeed" {{ old('dripfeed', $service->dripfeed) ? 'checked' : '' }}
                                                    @if ($isChildSite) onclick="return false;" @endif>
                                                <label class="form-check-label fw-semibold" for="dripfeed">Hỗ trợ
                                                    Dripfeed</label>
                                            </div>
                                            <div class="form-check form-switch mb-3">
                                                <input class="form-check-input" type="checkbox" name="refill"
                                                    id="refill" {{ old('refill', $service->refill) ? 'checked' : '' }}
                                                    @if ($isChildSite) onclick="return false;" @endif>
                                                <label class="form-check-label fw-semibold" for="refill">Hỗ trợ Bảo hành
                                                    (Refill)</label>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="cancel"
                                                    id="cancel" {{ old('cancel', $service->cancel) ? 'checked' : '' }}
                                                    @if ($isChildSite) onclick="return false;" @endif>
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
                                                    <option value="1"
                                                        {{ old('is_active', $service->is_active) == 1 ? 'selected' : '' }}>
                                                        Hiển Thị</option>
                                                    <option value="0"
                                                        {{ old('is_active', $service->is_active) == 0 ? 'selected' : '' }}>
                                                        Ẩn</option>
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
                                                    required @if ($isChildSite) disabled @endif>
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
                                                                    {{ old('category_id', $service->category_id) == $category->id ? 'selected' : '' }}>
                                                                    ↳ {{ $category->name }}
                                                                </option>
                                                            @endforeach
                                                        </optgroup>
                                                    @endforeach
                                                </select>
                                                @if ($isChildSite)
                                                    <input type="hidden" name="category_id"
                                                        value="{{ $service->category_id }}">
                                                @endif
                                                @error('category_id')
                                                    <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                            </div>

                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Tên dịch vụ <span
                                                                class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" name="name"
                                                            value="{{ old('name', $service->name) }}"
                                                            placeholder="Ví dụ: Like bài viết Facebook - Lên nhanh" required
                                                            @if ($isChildSite) readonly @endif>
                                                        @error('name')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-semibold">Nhập Service Web</label>
                                                        <input type="number" class="form-control" name="custom_id"
                                                            value="{{ old('custom_id', $service->custom_id) }}"
                                                            placeholder="Bỏ trống hệ thống tự tạo ID ngẫu nhiên" min="1"
                                                            @if ($isChildSite) readonly @endif>
                                                        <small class="text-muted d-block mt-1">Sẽ hiển thị ra trang mua cho
                                                            khách thay vì Service ID của nguồn.</small>
                                                        @error('custom_id')
                                                            <small class="text-danger">{{ $message }}</small>
                                                        @enderror
                                                    </div>
                                                </div>
                                                 @php
                                                     $currentIconType = 'default';
                                                     if ($service->icon) {
                                                         $currentIconType = (str_starts_with($service->icon, 'http') || str_starts_with($service->icon, '//')) ? 'link' : 'upload';
                                                     }
                                                 @endphp
                                                 <div class="col-md-12">
                                                     <div class="mb-3">
                                                         <label class="form-label fw-semibold">Logo Dịch Vụ</label>
                                                         <select class="form-control fw-semibold" name="icon_type" id="icon_type" onchange="toggleIconGroups()" @if($isChildSite) disabled @endif>
                                                             <option value="default" {{ old('icon_type', $currentIconType) === 'default' ? 'selected' : '' }}>Mặc định (Từ danh mục)</option>
                                                             <option value="upload" {{ old('icon_type', $currentIconType) === 'upload' ? 'selected' : '' }}>Upload ảnh</option>
                                                             <option value="link" {{ old('icon_type', $currentIconType) === 'link' ? 'selected' : '' }}>Nhập link ảnh</option>
                                                         </select>
                                                         @if($service->icon)
                                                             <div class="mt-2 text-center p-2 bg-light border rounded" style="width: fit-content;">
                                                                 <small class="text-muted d-block mb-1">Của hiện tại:</small>
                                                                 <img src="{{ (str_starts_with($service->icon, 'http') || str_starts_with($service->icon, '//')) ? $service->icon : asset($service->icon) }}" 
                                                                      style="max-width: 40px; border-radius: 5px;">
                                                             </div>
                                                         @endif
                                                     </div>
                                                 </div>

                                                 <div class="col-md-12 d-none" id="icon_upload_group">
                                                     <div class="mb-3">
                                                         <label class="form-label fw-semibold">Upload Icon mới</label>
                                                         <input type="file" class="form-control" name="icon_file" accept="image/*" @if($isChildSite) disabled @endif>
                                                         @error('icon_file')
                                                             <small class="text-danger mt-1 d-block">{{ $message }}</small>
                                                         @enderror
                                                     </div>
                                                 </div>

                                                 <div class="col-md-12 d-none" id="icon_link_group">
                                                     <div class="mb-3">
                                                         <label class="form-label fw-semibold">Link Icon</label>
                                                         <input type="text" class="form-control" name="icon_link" value="{{ $currentIconType === 'link' ? $service->icon : old('icon_link') }}" 
                                                                placeholder="https://example.com/icon.png" @if($isChildSite) readonly @endif>
                                                         @error('icon_link')
                                                             <small class="text-danger mt-1 d-block">{{ $message }}</small>
                                                         @enderror
                                                     </div>
                                                 </div>

                                                 <div class="col-md-12">
                                                    <label class="form-label fw-semibold">Loại dịch vụ <span
                                                            class="text-danger">*</span></label>
                                                    <select class="form-control fw-semibold" name="type" id="type"
                                                        required @if ($isChildSite) disabled @endif>
                                                        <option value="Default"
                                                            {{ old('type', $service->type) === 'Default' ? 'selected' : '' }}>
                                                            Default</option>
                                                        <option value="Package"
                                                            {{ old('type', $service->type) === 'Package' ? 'selected' : '' }}>
                                                            Package</option>
                                                        <option value="Custom Comments"
                                                            {{ old('type', $service->type) === 'Custom Comments' ? 'selected' : '' }}>
                                                            Custom
                                                            Comments</option>
                                                        <option value="Custom Comments Package"
                                                            {{ old('type', $service->type) === 'Custom Comments Package' ? 'selected' : '' }}>
                                                            Custom Comments Package</option>
                                                        <option value="Mentions Hashtag"
                                                            {{ old('type', $service->type) === 'Mentions Hashtag' ? 'selected' : '' }}>
                                                            Mentions Hashtag</option>
                                                        <option value="Mentions with Hashtags"
                                                            {{ old('type', $service->type) === 'Mentions with Hashtags' ? 'selected' : '' }}>
                                                            Mentions with Hashtags</option>
                                                        <option value="Mentions Custom List"
                                                            {{ old('type', $service->type) === 'Mentions Custom List' ? 'selected' : '' }}>
                                                            Mentions Custom List</option>
                                                        <option value="Mentions User Followers"
                                                            {{ old('type', $service->type) === 'Mentions User Followers' ? 'selected' : '' }}>
                                                            Mentions User Followers</option>
                                                        <option value="Mentions Media Likers"
                                                            {{ old('type', $service->type) === 'Mentions Media Likers' ? 'selected' : '' }}>
                                                            Mentions Media Likers</option>
                                                        <option value="Poll"
                                                            {{ old('type', $service->type) === 'Poll' ? 'selected' : '' }}>
                                                            Poll</option>
                                                        <option value="Comment Replies"
                                                            {{ old('type', $service->type) === 'Comment Replies' ? 'selected' : '' }}>
                                                            Comment
                                                            Replies</option>
                                                        <option value="Invites from Groups"
                                                            {{ old('type', $service->type) === 'Invites from Groups' ? 'selected' : '' }}>
                                                            Invites from Groups</option>
                                                        <option value="Subscriptions"
                                                            {{ old('type', $service->type) === 'Subscriptions' ? 'selected' : '' }}>
                                                            Subscriptions</option>
                                                        <option value="Web Traffic"
                                                            {{ old('type', $service->type) === 'Web Traffic' ? 'selected' : '' }}>
                                                            Web Traffic</option>
                                                        <option value="SEO"
                                                            {{ old('type', $service->type) === 'SEO' ? 'selected' : '' }}>
                                                            SEO</option>
                                                    </select>
                                                    @error('type')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                            </div>

                                            <div class="mb-0">
                                                <label class="form-label fw-semibold">Mô tả chi tiết</label>
                                                <textarea class="form-control" name="desc" id="desc-editor" rows="6">{{ old('desc', $service->desc ?? '') }}</textarea>
                                                @error('desc')
                                                    <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                                <small class="text-muted">Hỗ trợ định dạng HTML - Nhấn nút "Code View" để
                                                    chỉnh sửa HTML trực tiếp</small>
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
                                                        value="{{ old('original_rate', $service->original_rate) }}"
                                                        readonly placeholder="0">
                                                    <span class="input-group-text">/ 1000</span>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold text-danger">Giá bán (Web / 1000)
                                                    <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <input type="text" inputmode="decimal"
                                                        class="form-control text-end border-danger fw-bold" name="rate"
                                                        id="rate"
                                                        value="{{ old('rate', $service->rate_display ?? $service->rate) }}"
                                                        required placeholder="0.00" pattern="[0-9.,]+"
                                                        @if ($isChildSite) readonly @endif>
                                                    <span class="input-group-text bg-danger text-white border-danger">/
                                                        1000</span>
                                                </div>
                                                @error('rate')
                                                    <small class="text-danger">{{ $message }}</small>
                                                @enderror
                                            </div>

                                            <small class="text-muted" id="rateHelp">Giá dịch vụ (theo currency của nhà
                                                cung
                                                cấp)</small>
                                            <div class="row mt-3">
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold">Tối thiểu <span
                                                            class="text-danger">*</span></label>
                                                    <input type="number" class="form-control" name="min"
                                                        value="{{ old('min', $service->min) }}" min="1" required
                                                        @if ($isChildSite) readonly @endif>
                                                    @error('min')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label fw-semibold">Tối đa <span
                                                            class="text-danger">*</span></label>
                                                    <input type="number" class="form-control" name="max"
                                                        value="{{ old('max', $service->max) }}" min="1" required
                                                        @if ($isChildSite) readonly @endif>
                                                    @error('max')
                                                        <small class="text-danger">{{ $message }}</small>
                                                    @enderror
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
                                                                            value="{{ old("level_prices.{$index}.price_increase_percent", data_get(isset($levelPrices) && $levelPrices && method_exists($levelPrices, 'get') && $levelPrices->get($level->name) ? $levelPrices->get($level->name) : (isset($defaultPrices) && $defaultPrices && method_exists($defaultPrices, 'get') ? $defaultPrices->get($level->name) : null), 'price_increase_percent', 0)) }}"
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
                                            class="btn btn-light border fw-semibold px-4 py-2"
                                            style="border-radius: 8px;">
                                            Quay Lại
                                        </a>
                                        <button type="submit"
                                            class="btn btn-primary fw-semibold px-4 py-2 shadow-sm btn-loading"
                                            style="border-radius: 8px;">
                                            Cập Nhật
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
        document.addEventListener('DOMContentLoaded', function() {
            const providerSelect = document.getElementById('provider_id');
            const serviceIdGroup = document.getElementById('service_id_group');
            const serviceIdInput = document.getElementById('service_id_input');

            function toggleServiceId() {
                if (!providerSelect || !serviceIdGroup) return;
                const isManual = providerSelect.options[providerSelect.selectedIndex]?.getAttribute(
                    'data-is-manual') === '1';

                if (isManual) {
                    serviceIdGroup.classList.add('d-none');
                    if (serviceIdInput) {
                        serviceIdInput.removeAttribute('required');
                    }
                } else {
                    serviceIdGroup.classList.remove('d-none');
                    if (serviceIdInput && !serviceIdInput.hasAttribute('readonly')) {
                        serviceIdInput.setAttribute('required', 'required');
                    }
                }
            }

            if (providerSelect) {
                providerSelect.addEventListener('change', toggleServiceId);
                if (typeof $ !== 'undefined') {
                    $(providerSelect).on('change', toggleServiceId);
                }
                toggleServiceId();
            }

            function calculateLevelPrices() {
                const rateInput = document.querySelector('input[name="rate"]');
                if (!rateInput) return;

                let bs = rateInput.value.replace(/,/g, '.');
                const baseRate = parseFloat(bs) || 0;

                document.querySelectorAll('.level-price-input').forEach(function(input) {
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
                            finalPriceSpan.textContent = finalPrice.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g,
                                ',');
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

            document.querySelectorAll('.level-price-input').forEach(function(input) {
                input.addEventListener('input', calculateLevelPrices);
                input.addEventListener('change', calculateLevelPrices);
                input.addEventListener('keyup', calculateLevelPrices);
            });

            setTimeout(calculateLevelPrices, 500);

            if (typeof CKEDITOR !== 'undefined') {
                CKEDITOR.replace('desc-editor', {
                    height: 250,
                    removeButtons: 'PasteFromWord',
                    language: 'en'
                });
            }
        });

        // Icon Toggle Logic
        function toggleIconGroups() {
            var iconTypeEl = document.getElementById('icon_type');
            if(!iconTypeEl) return;
            
            var iconType = iconTypeEl.value;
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