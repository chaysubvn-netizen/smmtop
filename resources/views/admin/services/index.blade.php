@extends('admin.layouts.app')

@section('title', 'Quản lý dịch vụ - Admin')

@section('content')
    <script type="application/json" id="admin-services-index-config">@json($adminServicesIndexConfig)</script>
    <script type="application/json" id="services-category-config">@json($servicesCategoryConfig)</script>
    <script type="application/json" id="services-per-page-config">@json($servicesPerPageConfig)</script>
    <script type="application/json" id="services-desc-data">@json($servicesDescMap)</script>

    <div class="ao-page">
        <div class="ao-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h1 class="ao-title">{{ (isset($status) && $status === 'trash') ? 'Thùng rác dịch vụ' : 'Quản lý dịch vụ' }}</h1>
                    <p class="ao-desc">
                        @if ($isChildSite)
                            Dịch vụ và giá gốc được đồng bộ từ hệ thống mẹ
                        @else
                            Quản lý các dịch vụ SMM trên hệ thống
                        @endif
                    </p>
                </div>
                <div class="ao-list-card__actions flex-wrap mt-3 mt-md-0" style="margin-left: 0; display: flex; gap: 8px;">
                    @if (!$isChildSite)
                        <span id="bulk-selected-count" class="ao-bulk-selected" style="display: none;"><iconify-icon
                                icon="solar:checkbox-bold" class="me-1"></iconify-icon>Đã chọn: <strong
                                id="bulk-selected-num">0</strong> dịch vụ</span>
                        <button type="button" class="ao-btn ao-btn--secondary" id="bulk-attributes-btn"
                            style="display: none;" onclick="showBulkAttributesModal()">
                            <iconify-icon icon="solar:tag-bold"></iconify-icon> Thuộc tính dịch vụ
                        </button>
                        <button type="button" class="ao-btn ao-btn--outline" id="bulk-edit-desc-btn" style="display: none;"
                            onclick="showBulkEditDescModal()">
                            <iconify-icon icon="solar:pen-2-bold"></iconify-icon> Sửa mô tả hàng loạt
                        </button>
                        <button type="button" class="ao-btn ao-btn--outline" id="bulk-delete-btn" style="display: none;"
                            onclick="bulkDeleteServices()">
                            <iconify-icon icon="solar:trash-bin-2-bold"></iconify-icon> Xóa đã chọn
                        </button>
                    @endif
                    @if (isset($status) && $status === 'trash')
                        <a href="{{ route('admin.services.index') }}" class="ao-btn ao-btn--secondary">
                            <iconify-icon icon="solar:list-bold"></iconify-icon> Danh sách dịch vụ
                        </a>
                    @else
                        <button type="button" class="ao-btn ao-btn--secondary" onclick="showDefaultLevelPricesModal()">
                            <iconify-icon icon="solar:dollar-bold"></iconify-icon> Cấu hình giá cấp bậc
                        </button>
                        @if (!$isChildSite)
                            <a href="{{ route('admin.services.index', ['status' => 'trash']) }}" class="ao-btn ao-btn--danger" style="background-color: #fef2f2; border-color: #fca5a5; color: #ef4444;">
                                <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon> Thùng rác
                            </a>
                            <a href="{{ route('admin.services.import-from-api') }}" class="ao-btn ao-btn--secondary">
                                <iconify-icon icon="solar:download-bold"></iconify-icon> Nhập từ API
                            </a>
                            <a href="{{ route('admin.services.create') }}" class="ao-btn ao-btn--primary">
                                <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Thêm dịch vụ
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        @if ($isChildSite)
            <div class="mb-4">
                @if ($levelConfigWarning)
                    <div class="ao-alert ao-alert--danger mb-3">
                        <iconify-icon icon="solar:danger-triangle-bold"></iconify-icon>
                        <div class="flex-grow-1">
                            <strong>Cảnh báo: Chưa cấu hình giá bán!</strong>
                            <p class="mb-0 mt-1 small">Bạn chưa thiết lập % lợi nhuận cho các cấp bậc. Giá bán đang bằng giá
                                gốc Panel mẹ.</p>
                            <button type="button" class="ao-btn ao-btn--primary btn-sm mt-2"
                                onclick="showDefaultLevelPricesModal()">
                                <iconify-icon icon="solar:settings-bold"></iconify-icon> Cấu hình ngay
                            </button>
                        </div>
                    </div>
                @endif
                <div class="ao-alert ao-alert--success" style="background: #e0f2fe; border-color: #bae6fd; color: #0369a1;">
                    <iconify-icon icon="solar:refresh-bold"></iconify-icon>
                    <div>
                        <strong>Đồng bộ Dịch vụ</strong>
                        <p class="mb-0 mt-1 small">Dịch vụ, giá gốc và mô tả cập nhật từ Panel mẹ. Cấu hình % tăng giá theo
                            cấp bậc để tính giá bán.</p>
                        <button type="button" class="ao-btn ao-btn--primary btn-sm mt-2"
                            onclick="syncFromMotherSite(this)"><iconify-icon icon="solar:refresh-bold"></iconify-icon> Cập
                            nhật từ Site Mẹ</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Thống kê --}}
        <div class="ao-stats ao-stats--4">
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:box-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Tổng dịch vụ</span>
                    <span class="ao-stat__value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon
                        icon="solar:check-circle-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Hoạt động</span>
                    <span class="ao-stat__value">{{ number_format($stats['active'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--danger"><iconify-icon
                        icon="solar:pause-circle-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Tạm dừng</span>
                    <span class="ao-stat__value">{{ number_format($stats['inactive'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--info"><iconify-icon icon="solar:list-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Đang xem</span>
                    <span class="ao-stat__value">{{ $services->firstItem() ?? 0 }} -
                        {{ $services->lastItem() ?? 0 }}/{{ $services->total() }}</span>
                </div>
            </div>
        </div>

        {{-- Bộ lọc --}}
        <div class="ao-filter-card">
            <form method="GET" action="{{ route('admin.services.index') }}" class="ao-filter ao-filter--services">
                @if(isset($status) && $status === 'trash')
                    <input type="hidden" name="status" value="trash">
                @endif
                <div class="ao-filter__row ao-filter__row--1">
                    <div class="ao-filter__group">
                        <label class="ao-filter__label">Tìm kiếm</label>
                        <input type="text" name="search" id="search" class="ao-filter__input"
                            placeholder="Tên, ID, Service ID..." value="{{ $search ?? '' }}">
                    </div>
                    <div class="ao-filter__group" x-data="adminSimpleSelect(null, 'services-category-config')" @click.outside="close()"
                        :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Danh mục</label>
                        <input type="hidden" name="category_id" :value="selected">
                        <div class="alpine-select ao-filter__select-wrap">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <template x-if="selectedOption && selectedOption.icon">
                                    <img :src="selectedOption.icon" alt="" class="alpine-select-icon">
                                </template>
                                <template x-if="!selectedOption || !selectedOption.icon">
                                    <iconify-icon icon="solar:folder-bold" class="alpine-select-icon-svg"></iconify-icon>
                                </template>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder"
                                        x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <img x-show="opt.icon" :src="opt.icon" alt="" class="alpine-select-icon">
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ao-filter__group" x-data="adminSimpleSelect(null, 'services-per-page-config')" @click.outside="close()"
                        :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Hiển thị</label>
                        <input type="hidden" name="per_page" :value="selected">
                        <div class="alpine-select ao-filter__select-wrap">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <iconify-icon icon="solar:list-down-bold" class="alpine-select-icon-svg"></iconify-icon>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder"
                                        x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ao-filter__row ao-filter__row--2">
                    <div class="ao-filter__actions">
                        <button type="submit" class="ao-btn ao-btn--primary"><iconify-icon
                                icon="solar:magnifer-bold"></iconify-icon> Lọc</button>
                        <a href="{{ route('admin.services.index', isset($status) && $status === 'trash' ? ['status' => 'trash'] : []) }}" class="ao-btn ao-btn--secondary"><iconify-icon
                                icon="solar:refresh-bold"></iconify-icon> Làm mới</a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Danh sách --}}
        <div class="ao-list-card">
            <div class="ao-list-card__head">
                <h2 class="ao-list-card__title"><iconify-icon icon="solar:cart-large-2-bold"></iconify-icon> Danh sách
                    dịch vụ <span class="ao-list-card__count">{{ $services->total() }}</span></h2>
            </div>
            <div class="ao-list-card__body" style="padding: 1rem 1.25rem;">
                <!-- Desktop Card Layout -->
                <div class="d-none d-lg-block">
                    <div class="mb-3">
                        <div class="select-all-wrapper">
                            <input type="checkbox" id="select-all-services" class="select-all-checkbox"
                                onchange="toggleSelectAll(this)">
                            <label class="select-all-label" for="select-all-services">
                                <iconify-icon icon="solar:check-square-bold" class="select-all-icon me-2"></iconify-icon>
                                <span>Chọn tất cả</span>
                            </label>
                        </div>
                    </div>
                    <div class="row g-3">
                        @forelse($services as $service)
                            <div class="col-12">
                                <div class="service-card">
                                    <div class="service-card__inner">
                                        <!-- Left: Main Info -->
                                        <div class="service-card__main">
                                            <div class="service-card__check">
                                                <input type="checkbox" class="service-checkbox" value="{{ $service->id }}" onchange="updateBulkActionButtons()">
                                            </div>
                                            <div class="service-card__body">
                                                <div class="service-card__meta">
                                                    <span class="service-card__id">#{{ $service->id }}</span>
                                                    <code class="service-card__sid text-primary">Web: #{{ $service->custom_id ?? $service->service_id }}</code>
                                                    <code class="service-card__sid text-muted">API: #{{ $service->service_id }}</code>
                                                    <span class="service-card__type">{{ $service->type }}</span>
                                                    <span class="service-card__provider">
                                                        @if ($site && $site->isChildSite() && $service->provider->domain === env('MAIN_SITE'))
                                                            {{ $service->provider->domain }}
                                                        @else
                                                            {{ $service->provider->name }}
                                                        @endif
                                                    </span>
                                                    @if ($service->is_active)
                                                        <span class="service-card__badge service-card__badge--active">
                                                            <iconify-icon icon="solar:record-circle-bold" class="sc-icon"></iconify-icon>Hoạt động
                                                        </span>
                                                    @else
                                                        <span class="service-card__badge service-card__badge--inactive">
                                                            <iconify-icon icon="solar:record-circle-bold" class="sc-icon"></iconify-icon>Tạm dừng
                                                        </span>
                                                    @endif
                                                    @if ($service->cancel)
                                                        <span class="service-card__badge service-card__badge--cancel" title="Hỗ trợ hủy đơn">
                                                            <iconify-icon icon="solar:close-circle-bold" class="sc-icon"></iconify-icon>Hủy
                                                        </span>
                                                    @endif
                                                    @if ($service->refill)
                                                        <span class="service-card__badge service-card__badge--refill" title="Hỗ trợ bảo hành">
                                                            <iconify-icon icon="solar:refresh-bold" class="sc-icon"></iconify-icon>Bảo hành
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="service-card__platform">
                                                    @if ($service->icon)
                                                        <img src="{{ (str_starts_with($service->icon, 'http') || str_starts_with($service->icon, '//')) ? $service->icon : asset($service->icon) }}" alt="" class="service-card__platform-icon" style="width: 16px; height: 16px; object-fit: cover; border-radius: 4px;">
                                                    @elseif ($service->category->platform && $service->category->platform->icon)
                                                        <img src="{{ asset($service->category->platform->icon) }}" alt="" class="service-card__platform-icon">
                                                    @endif
                                                    <span class="service-card__platform-name">{{ $service->category->platform->name ?? '' }}</span>
                                                    <span class="service-card__dot">•</span>
                                                    <span class="service-card__category">{{ $service->category->name }}</span>
                                                </div>
                                                <h3 class="service-card__title">{{ $service->name }}</h3>
                                                @if ($service->desc)
                                                    <div class="service-card__desc">{!! $service->desc !!}</div>
                                                @endif
                                                <div class="service-card__range">
                                                    <iconify-icon icon="solar:sort-by-time-bold" class="sc-icon"></iconify-icon>
                                                    <span>Min-Max: {{ number_format($service->min, 0, ',', '.') }} - {{ number_format($service->max, 0, ',', '.') }}</span>
                                                </div>
                                                @if(count($service->attributes_array ?? []) > 0)
                                                <div class="service-card__tags-wrap" data-service-id="{{ $service->id }}" data-attributes-json="{{ e($service->attributes) }}">
                                                    <span class="service-card__tags-label"><iconify-icon icon="solar:tag-bold" class="sc-icon"></iconify-icon>Thẻ:</span>
                                                    <div class="service-card__tags">
                                                        @foreach($service->attributes_array as $tag)
                                                            <span class="service-card__tag {{ $tag['style_class'] }}" data-index="{{ $tag['index'] }}" @if($tag['inline_style']) style="{{ $tag['inline_style'] }}" @endif>
                                                                @if($tag['icon'])
                                                                    @if($tag['icon_type'] === 'image')
                                                                        <img src="{{ $tag['icon'] }}" alt="" class="service-card__tag-icon-img">
                                                                    @else
                                                                        <iconify-icon icon="{{ $tag['icon'] }}" class="service-card__tag-icon"></iconify-icon>
                                                                    @endif
                                                                @endif
                                                                <span class="service-card__tag-name">{{ $tag['name'] }}</span>
                                                                <button type="button" class="service-card__tag-remove" title="Xóa thẻ" data-service-id="{{ $service->id }}" data-index="{{ $tag['index'] }}">&times;</button>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                                @endif
                                            </div>
                                        </div>
                                        <!-- Right: Prices & Actions -->
                                        <div class="service-card__aside">
                                            <div class="service-card__price-block">
                                                <div class="service-card__price-label">
                                                    <iconify-icon icon="solar:dollar-bold" class="sc-icon"></iconify-icon>Giá gốc
                                                </div>
                                                <div class="service-card__price-value">{{ number_format($service->base_rate_vnd ?? $service->rate, 0, ',', '.') }}₫</div>
                                                @if ($service->provider->currency !== 'VND')
                                                    <div class="service-card__price-foreign">{{ number_format($service->provider_original_rate ?? 0, 2, '.', ',') }} {{ $service->provider->currency }}</div>
                                                @endif
                                            </div>
                                            <div class="service-card__actions">
                                                @if (!$isChildSite)
                                                    @if (isset($status) && $status === 'trash')
                                                        <button type="button" class="service-card__btn" style="color: #10b981; background: #f0fdf4; border-color: #bbf7d0;" onclick="restoreService({{ $service->id }})" title="Khôi phục">
                                                            <iconify-icon icon="solar:restart-circle-bold" class="sc-icon"></iconify-icon>Khôi phục
                                                        </button>
                                                    @else
                                                     @if (!$isChildSite)
                                                    <a href="{{ route('admin.services.edit', $service) }}" class="service-card__btn service-card__btn--edit" title="Sửa">
                                                        <iconify-icon icon="solar:pen-2-bold" class="sc-icon"></iconify-icon>Sửa
                                                    </a>
                                                @endif
                                                        <button type="button" class="service-card__btn service-card__btn--delete" onclick="deleteService({{ $service->id }})" title="Xóa">
                                                            <iconify-icon icon="solar:trash-bin-2-bold" class="sc-icon"></iconify-icon>Xóa
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="service-card__tiers-row">
                                        <div class="service-card__tiers">
                                            <div class="service-card__tiers-label">
                                                <iconify-icon icon="solar:list-bold" class="sc-icon"></iconify-icon>Giá theo cấp bậc
                                            </div>
                                            <div class="service-card__tiers-list">
                                                @if (isset($service->level_prices_data) && !empty($service->level_prices_data))
                                                    @foreach ($service->level_prices_data as $levelPriceData)
                                                        <div class="service-card__tier service-card__tier--{{ $levelPriceData['slug'] }}">
                                                            <span class="service-card__tier-name">
                                                                <iconify-icon icon="solar:cup-star-bold" class="service-card__tier-icon"></iconify-icon>
                                                                {{ $levelPriceData['display_name'] }}
                                                            </span>
                                                            <span class="service-card__tier-price">{{ number_format($levelPriceData['final_rate'], 0, ',', '.') }}₫</span>
                                                            @if ($levelPriceData['price_increase_percent'] > 0)
                                                                <span class="service-card__tier-pct">+{{ $levelPriceData['price_increase_formatted'] }}%</span>
                                                            @else
                                                                <span class="service-card__tier-pct service-card__tier-pct--muted">Gốc</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <span class="service-card__tiers-empty">Chưa cấu hình</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="text-center py-5">
                                    <div class="text-muted">
                                        <iconify-icon icon="solar:inbox-bold" class="f-48 mb-3 d-block"></iconify-icon>
                                        <p class="mb-0 fw-semibold">Chưa có dịch vụ nào</p>
                                        <a href="{{ route('admin.services.create') }}" class="btn btn-primary mt-3">
                                            <iconify-icon icon="solar:add-circle-bold" class="me-2"></iconify-icon>Thêm
                                            dịch vụ đầu tiên
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Mobile Table Layout -->
                <div class="d-lg-none">
                    <div class="mb-3">
                        <div class="select-all-wrapper">
                            <input type="checkbox" id="select-all-services-mobile" class="select-all-checkbox"
                                onchange="toggleSelectAll(this)">
                            <label class="select-all-label" for="select-all-services-mobile">
                                <iconify-icon icon="solar:check-square-bold" class="select-all-icon me-2"></iconify-icon>
                                <span>Chọn tất cả</span>
                            </label>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small" style="width: 50px;"></th>
                                    <th class="text-muted small">Dịch vụ</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($services as $service)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input service-checkbox"
                                                value="{{ $service->id }}" onchange="updateBulkActionButtons()">
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <div class="d-flex align-items-center gap-1 mb-1 flex-wrap">
                                                    <span class="badge bg-light-primary">#{{ $service->id }}</span>
                                                    <span class="badge bg-light-info text-dark" title="Web ID">W: #{{ $service->custom_id ?? $service->service_id }}</span>
                                                    <span class="badge bg-light-secondary text-muted" title="API ID">A: #{{ $service->service_id }}</span>
                                                    @if ($service->cancel)
                                                        <span class="badge bg-light-warning text-warning"
                                                            title="Hỗ trợ hủy đơn">
                                                            <iconify-icon icon="solar:close-circle-bold"></iconify-icon>
                                                        </span>
                                                    @endif
                                                    @if ($service->refill)
                                                        <span class="badge bg-light-success text-success"
                                                            title="Hỗ trợ bảo hành">
                                                            <iconify-icon icon="solar:refresh-bold"></iconify-icon>
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="d-flex align-items-center mt-1">
                                                    @if ($service->icon)
                                                        <img src="{{ (str_starts_with($service->icon, 'http') || str_starts_with($service->icon, '//')) ? $service->icon : asset($service->icon) }}" alt="" style="width: 14px; height: 14px; object-fit: cover; border-radius: 3px; margin-right: 5px;">
                                                    @elseif ($service->category->platform && $service->category->platform->icon)
                                                        <img src="{{ asset($service->category->platform->icon) }}" alt="" style="width: 14px; height: 14px; object-fit: cover; border-radius: 3px; margin-right: 5px;">
                                                    @endif
                                                    <span class="fw-semibold small">{{ Str::limit($service->name, 40) }}</span>
                                                </div>
                                                <span class="text-muted small mt-1">{{ $service->category->name }}</span>
                                                <span
                                                    class="fw-semibold text-primary small mt-1">{{ number_format($service->base_rate_vnd ?? $service->rate, 0, ',', '.') }}₫</span>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($service->is_active)
                                                <span class="badge bg-light-success text-success">
                                                    <iconify-icon icon="solar:record-circle-bold" class="me-1"
                                                        style="font-size: 11px;"></iconify-icon>Hoạt
                                                    động
                                                </span>
                                            @else
                                                <span class="badge bg-light-danger text-danger">
                                                    <iconify-icon icon="solar:record-circle-bold" class="me-1"
                                                        style="font-size: 11px;"></iconify-icon>Tạm
                                                    dừng
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 flex-column">
                                                @if (!$isChildSite)
                                                    @if (isset($status) && $status === 'trash')
                                                        <button type="button"
                                                            class="btn btn-outline-success btn-sm fw-semibold"
                                                            onclick="restoreService({{ $service->id }})" title="Khôi phục">
                                                            <iconify-icon icon="solar:restart-circle-bold"></iconify-icon>
                                                        </button>
                                                    @else
                                                        <a href="{{ route('admin.services.edit', $service) }}"
                                                            class="btn btn-outline-info btn-sm fw-semibold" title="Sửa">
                                                            <iconify-icon icon="solar:pen-2-bold"></iconify-icon>
                                                        </a>
                                                        <button type="button"
                                                            class="btn btn-outline-danger btn-sm fw-semibold"
                                                            onclick="deleteService({{ $service->id }})" title="Xóa">
                                                            <iconify-icon icon="solar:trash-bin-2-bold"></iconify-icon>
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5">
                                            <div class="text-muted">
                                                <iconify-icon icon="solar:inbox-bold"
                                                    class="f-48 mb-3 d-block"></iconify-icon>
                                                <p class="mb-0 fw-semibold">Chưa có dịch vụ nào</p>
                                                <a href="{{ route('admin.services.create') }}"
                                                    class="btn btn-primary mt-3">
                                                    <iconify-icon icon="solar:add-circle-bold"
                                                        class="me-2"></iconify-icon>Thêm dịch vụ đầu tiên
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination -->
                @if ($services->hasPages())
                    <div class="ao-pagination-wrap">
                        @include('components.pagination', ['paginator' => $services])
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
