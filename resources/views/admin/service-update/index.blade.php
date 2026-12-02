@extends('admin.layouts.app')

@section('title', 'Cập nhật dịch vụ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Cập nhật dịch vụ</h4>
                    <p class="text-muted mb-0">Theo dõi các thay đổi về dịch vụ từ API nhà cung cấp</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <iconify-icon icon="solar:refresh-bold" class="me-2"></iconify-icon>Lịch sử cập nhật dịch vụ
                    </h5>
                </div>
                <div class="card-body">
                    <script>
                        window.serviceUpdateFilterConfig = {
                            provider: { options: @json($filterProviderOptions), name: 'provider_id', placeholder: 'Tất cả', searchPlaceholder: 'Tìm nhà cung cấp...', selected: @json(request('provider_id') ?? '') },
                            platform: { options: @json($filterPlatformOptions), name: 'platform_id', placeholder: 'Tất cả', searchPlaceholder: 'Tìm platform...', selected: @json(request('platform_id') ?? '') },
                            category: { options: @json($filterCategoryOptions), name: 'category_id', placeholder: 'Tất cả', searchPlaceholder: 'Tìm danh mục...', selected: @json(request('category_id') ?? ''), filterBy: { storeKey: 'serviceUpdateFilters', storeField: 'platformId', optionKey: 'platform_id' } },
                            action: { options: @json($filterActionOptions), name: 'action', placeholder: 'Tất cả', searchPlaceholder: 'Tìm...', selected: @json(request('action') ?? '') },
                            productCategory: { options: @json($filterProductCategoryOptions), name: 'product_category_id', placeholder: 'Tất cả DM SP', searchPlaceholder: 'Tìm danh mục SP...', selected: @json(request('product_category_id') ?? '') },
                            logType: { options: @json($filterLogTypeOptions), name: 'log_type', placeholder: 'Tất cả', searchPlaceholder: 'Tìm...', selected: @json(request('log_type') ?? '') }
                        };
                    </script>
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.service-update.index') }}" class="mb-4">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 20) }}">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-2" x-data="adminSimpleSelect('provider')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label small fw-medium">Nhà cung cấp:</label>
                                <input type="hidden" name="provider_id" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <template x-if="selectedOption && selectedOption.icon"><img :src="selectedOption.icon" class="alpine-select-icon" alt="" /></template>
                                        <template x-if="selectedOption && !selectedOption.icon && selectedOption.iconSvg"><i :class="selectedOption.iconSvg + ' alpine-select-icon-svg'"></i></template>
                                        <template x-if="!selectedOption"><iconify-icon icon="solar:buildings-2-bold" class="alpine-select-icon-svg"></iconify-icon></template>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon" alt="" />
                                                    <i x-show="!opt.icon && opt.iconSvg" :class="opt.iconSvg + ' alpine-select-icon-svg'"></i>
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2" x-data="adminSimpleSelect('platform')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label small fw-medium">Platform:</label>
                                <input type="hidden" name="platform_id" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <template x-if="selectedOption && selectedOption.icon"><img :src="selectedOption.icon" class="alpine-select-icon" alt="" /></template>
                                        <template x-if="selectedOption && !selectedOption.icon && selectedOption.iconSvg"><i :class="selectedOption.iconSvg + ' alpine-select-icon-svg'"></i></template>
                                        <template x-if="!selectedOption"><iconify-icon icon="solar:monitor-bold" class="alpine-select-icon-svg"></iconify-icon></template>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon" alt="" />
                                                    <i x-show="!opt.icon && opt.iconSvg" :class="opt.iconSvg + ' alpine-select-icon-svg'"></i>
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2" x-data="adminSimpleSelect('category')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label small fw-medium">Danh mục:</label>
                                <input type="hidden" name="category_id" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <template x-if="selectedOption && selectedOption.icon"><img :src="selectedOption.icon" class="alpine-select-icon" alt="" /></template>
                                        <template x-if="selectedOption && !selectedOption.icon && selectedOption.iconSvg"><i :class="selectedOption.iconSvg + ' alpine-select-icon-svg'"></i></template>
                                        <template x-if="!selectedOption"><iconify-icon icon="solar:folder-bold" class="alpine-select-icon-svg"></iconify-icon></template>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon" alt="" />
                                                    <i x-show="!opt.icon && opt.iconSvg" :class="opt.iconSvg + ' alpine-select-icon-svg'"></i>
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2" x-data="adminSimpleSelect('action')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label small fw-medium">Loại thay đổi:</label>
                                <input type="hidden" name="action" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <template x-if="selectedOption && selectedOption.iconSvg"><i :class="selectedOption.iconSvg + ' alpine-select-icon-svg'"></i></template>
                                        <template x-if="!selectedOption"><iconify-icon icon="solar:filter-bold" class="alpine-select-icon-svg"></iconify-icon></template>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <i x-show="opt.iconSvg" :class="opt.iconSvg + ' alpine-select-icon-svg'"></i>
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2" x-data="adminSimpleSelect('productCategory')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label small fw-medium">Danh mục SP:</label>
                                <input type="hidden" name="product_category_id" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <span class="alpine-select-icon-wrap">
                                            <img x-show="selectedOption && selectedOption.icon" :src="selectedOption && selectedOption.icon ? selectedOption.icon : ''" class="alpine-select-icon" alt="" />
                                            <iconify-icon x-show="!selectedOption || !selectedOption.icon" icon="solar:widget-4-bold" class="alpine-select-icon-svg"></iconify-icon>
                                        </span>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <span class="alpine-select-icon-wrap">
                                                        <img x-show="opt.icon" :src="opt.icon || ''" class="alpine-select-icon" alt="" />
                                                        <iconify-icon x-show="!opt.icon" icon="solar:widget-4-bold" class="alpine-select-icon-svg"></iconify-icon>
                                                    </span>
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2" x-data="adminSimpleSelect('logType')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label small fw-medium">Phân loại:</label>
                                <input type="hidden" name="log_type" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <template x-if="selectedOption && selectedOption.iconSvg"><i :class="selectedOption.iconSvg + ' alpine-select-icon-svg'"></i></template>
                                        <template x-if="!selectedOption"><iconify-icon icon="solar:list-bold" class="alpine-select-icon-svg"></iconify-icon></template>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <i x-show="opt.iconSvg" :class="opt.iconSvg + ' alpine-select-icon-svg'"></i>
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <iconify-icon icon="solar:filter-bold" class="me-2"></iconify-icon>Lọc
                                </button>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <a href="{{ route('admin.service-update.index') }}" class="btn btn-outline-secondary">
                                    <iconify-icon icon="solar:refresh-bold" class="me-2"></iconify-icon>Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <!-- Statistics -->
                    <div class="mb-3">
                        <small class="text-muted">
                            Hiển thị <strong>{{ $logs->firstItem() ?? 0 }}</strong> -
                            <strong>{{ $logs->lastItem() ?? 0 }}</strong>
                            trong tổng số <strong>{{ $logs->total() }}</strong> cập nhật
                        </small>
                    </div>

                    <!-- Logs Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Thời gian</th>
                                    <th class="text-muted small">Loại</th>
                                    <th class="text-muted small">Nhà cung cấp</th>
                                    <th class="text-muted small">Danh mục</th>
                                    <th class="text-muted small">Service ID</th>
                                    <th class="text-muted small">Tên dịch vụ</th>
                                    <th class="text-muted small">Chi tiết thay đổi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <small class="text-muted"
                                                    style="font-size: 0.75rem;">{{ $log->created_at->format('d/m/Y') }}</small>
                                                <small class="text-muted"
                                                    style="font-size: 0.75rem;">{{ $log->created_at->format('H:i:s') }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            @if($log->action === 'added')
                                                <div class="d-flex flex-column gap-1">
                                                    <span class="badge bg-light-success text-success" style="font-size: 0.7rem;">
                                                        <iconify-icon icon="solar:add-circle-bold" class="me-1"></iconify-icon>{{ $log->log_type === 'product' ? 'Sản phẩm mới' : ($log->log_type === 'product_category' ? 'Danh mục mới' : 'Dịch vụ mới') }}
                                                    </span>
                                                </div>
                                            @elseif($log->action === 'updated')
                                                @php
                                                    $changeTypes = $log->old_data['change_types'] ?? [];
                                                    $hasPriceIncrease = in_array('price_increased', $changeTypes);
                                                    $hasPriceDecrease = in_array('price_decreased', $changeTypes);
                                                    $hasMinChange = in_array('min_changed', $changeTypes);
                                                    $hasMaxChange = in_array('max_changed', $changeTypes);
                                                    $hasNameChange = in_array('name_changed', $changeTypes);
                                                    $hasDescChange = in_array('desc_changed', $changeTypes);
                                                    $hasStatusChange = in_array('status_changed', $changeTypes);
                                                    $hasImageChange = in_array('image_changed', $changeTypes) || in_array('icon_changed', $changeTypes);
                                                @endphp
                                                <div class="d-flex flex-column gap-1">
                                                    @if($log->log_type === 'product')
                                                        <span class="badge bg-light-primary text-primary" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:box-bold" class="me-1"></iconify-icon>Thay đổi SP
                                                        </span>
                                                    @elseif($log->log_type === 'product_category')
                                                        <span class="badge bg-light-info text-info" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:folder-bold" class="me-1"></iconify-icon>Thay đổi DM
                                                        </span>
                                                    @endif

                                                    @if($hasPriceIncrease)
                                                        <span class="badge bg-light-danger text-danger" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:arrow-up-bold" class="me-1"></iconify-icon>Tăng giá
                                                        </span>
                                                    @endif
                                                    @if($hasPriceDecrease)
                                                        <span class="badge bg-light-success text-success" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:arrow-down-bold" class="me-1"></iconify-icon>Giảm giá
                                                        </span>
                                                    @endif
                                                    @if($hasNameChange)
                                                        <span class="badge bg-light-info text-info" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:text-bold" class="me-1"></iconify-icon>Đổi tên
                                                        </span>
                                                    @endif
                                                    @if($hasStatusChange)
                                                        <span class="badge bg-light-warning text-warning" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:switch-minimalistic-bold" class="me-1"></iconify-icon>Trạng thái
                                                        </span>
                                                    @endif
                                                    @if($hasImageChange)
                                                        <span class="badge bg-light-secondary text-secondary"
                                                            style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:gallery-bold" class="me-1"></iconify-icon>Hình ảnh
                                                        </span>
                                                    @endif
                                                    @if($log->log_type === 'service')
                                                        {{-- Existing service-specific badges --}}
                                                        @if(in_array('refill_changed', $changeTypes)) <span
                                                            class="badge bg-light-success text-success"
                                                        style="font-size: 0.7rem;">Refill</span> @endif
                                                        @if(in_array('cancel_changed', $changeTypes)) <span
                                                            class="badge bg-light-danger text-danger"
                                                        style="font-size: 0.7rem;">Cancel</span> @endif
                                                    @endif
                                                </div>
                                            @elseif($log->action === 'deleted')
                                                <div class="d-flex flex-column gap-1">
                                                    <span class="badge bg-light-danger text-danger" style="font-size: 0.7rem;">
                                                        <iconify-icon icon="solar:trash-bin-2-bold" class="me-1"></iconify-icon>{{ $log->log_type === 'product' ? 'Xóa SP' : ($log->log_type === 'product_category' ? 'Xóa Danh mục' : 'Xóa dịch vụ') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->log_type === 'service')
                                                <span class="badge bg-light-secondary">{{ $log->provider->name ?? '-' }}</span>
                                            @else
                                                <span class="badge bg-light-info">Site Mẹ</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $catName = '-';
                                                if ($log->log_type === 'service')
                                                    $catName = $log->category->name ?? '-';
                                                elseif ($log->log_type === 'product' || $log->log_type === 'product_category') {
                                                    $catName = $log->productCategory->name ?? ($log->old_data['category_name'] ?? ($log->new_data['category_name'] ?? '-'));
                                                }
                                            @endphp
                                            <span class="fw-semibold small">{{ $catName }}</span>
                                        </td>
                                        <td>
                                            @if($log->service)
                                                <span class="badge bg-light-primary">#{{ $log->service->service_id }}</span>
                                            @elseif($log->product)
                                                <span class="badge bg-light-success">#{{ $log->product->id }}</span>
                                            @elseif($log->productCategory)
                                                <span class="badge bg-light-info">#{{ $log->productCategory->id }}</span>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $entityName = '-';
                                                if ($log->log_type === 'service')
                                                    $entityName = $log->service->name ?? ($log->old_data['name'] ?? ($log->new_data['name'] ?? '-'));
                                                elseif ($log->log_type === 'product')
                                                    $entityName = $log->product->name ?? ($log->old_data['name'] ?? ($log->new_data['name'] ?? '-'));
                                                elseif ($log->log_type === 'product_category')
                                                    $entityName = $log->productCategory->name ?? ($log->old_data['name'] ?? ($log->new_data['name'] ?? '-'));
                                            @endphp
                                            <span class="fw-semibold small">{{ Str::limit($entityName, 40) }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-2" style="min-width: 300px;">
                                                @php
                                                    $changeTypes = $log->old_data['change_types'] ?? [];
                                                    $oldData = $log->old_data ?? [];
                                                    $newData = $log->new_data ?? [];
                                                @endphp

                                                {{-- Hiển thị thay đổi giá --}}
                                                @if($log->action === 'added' && isset($newData['rate']))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Giá:</small>
                                                        <span class="fw-semibold text-success small">
                                                            {{ number_format($newData['rate'] ?? 0, 0, ',', '.') }}₫
                                                        </span>
                                                    </div>
                                                @elseif($log->action === 'updated' && (in_array('price_increased', $changeTypes) || in_array('price_decreased', $changeTypes)))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Giá:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ number_format($oldData['rate'] ?? 0, 0, ',', '.') }}₫
                                                            </span>
                                                            @if(in_array('price_increased', $changeTypes))
                                                                <span class="fw-semibold text-danger small">
                                                                    <iconify-icon icon="solar:arrow-up-bold" class="me-1"></iconify-icon>{{ number_format($newData['rate'] ?? 0, 0, ',', '.') }}₫
                                                                </span>
                                                            @elseif(in_array('price_decreased', $changeTypes))
                                                                <span class="fw-semibold text-success small">
                                                                    <iconify-icon icon="solar:arrow-down-bold" class="me-1"></iconify-icon>{{ number_format($newData['rate'] ?? 0, 0, ',', '.') }}₫
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @elseif($log->action === 'deleted' && isset($oldData['rate']))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Giá:</small>
                                                        <span class="text-muted small">
                                                            {{ number_format($oldData['rate'] ?? 0, 0, ',', '.') }}₫
                                                        </span>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi Min --}}
                                                @if($log->action === 'updated' && in_array('min_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Min:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ number_format($oldData['min'] ?? 0, 0, ',', '.') }}
                                                            </span>
                                                            <span class="fw-semibold text-warning small">
                                                                <iconify-icon icon="solar:arrow-down-bold" class="me-1"></iconify-icon>{{ number_format($newData['min'] ?? 0, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi Max --}}
                                                @if($log->action === 'updated' && in_array('max_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Max:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ number_format($oldData['max'] ?? 0, 0, ',', '.') }}
                                                            </span>
                                                            <span class="fw-semibold text-warning small">
                                                                <iconify-icon icon="solar:arrow-up-bold" class="me-1"></iconify-icon>{{ number_format($newData['max'] ?? 0, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi Min-Max (backward compatibility) --}}
                                                @if($log->action === 'added' && (isset($newData['min']) || isset($newData['max'])))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Min-Max:</small>
                                                        <span class="small">
                                                            {{ number_format($newData['min'] ?? 0, 0, ',', '.') }} -
                                                            {{ number_format($newData['max'] ?? 0, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                @elseif($log->action === 'updated' && in_array('min_max_changed', $changeTypes) && !in_array('min_changed', $changeTypes) && !in_array('max_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Min-Max:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ number_format($oldData['min'] ?? 0, 0, ',', '.') }} -
                                                                {{ number_format($oldData['max'] ?? 0, 0, ',', '.') }}
                                                            </span>
                                                            <span class="fw-semibold text-warning small">
                                                                <iconify-icon icon="solar:settings-minimalistic-bold" class="me-1"></iconify-icon>
                                                                {{ number_format($newData['min'] ?? 0, 0, ',', '.') }} -
                                                                {{ number_format($newData['max'] ?? 0, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @elseif($log->action === 'deleted' && (isset($oldData['min']) || isset($oldData['max'])))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Min-Max:</small>
                                                        <span class="text-muted small">
                                                            {{ number_format($oldData['min'] ?? 0, 0, ',', '.') }} -
                                                            {{ number_format($oldData['max'] ?? 0, 0, ',', '.') }}
                                                        </span>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi tên --}}
                                                @if($log->action === 'updated' && in_array('name_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Tên dịch vụ:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ Str::limit($oldData['name'] ?? '-', 40) }}
                                                            </span>
                                                            <span class="fw-semibold text-info small">
                                                                <iconify-icon icon="solar:text-bold" class="me-1"></iconify-icon>{{ Str::limit($newData['name'] ?? '-', 40) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi tên API --}}
                                                @if($log->action === 'updated' && in_array('api_service_name_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Tên API:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ Str::limit($oldData['api_service_name'] ?? '-', 40) }}
                                                            </span>
                                                            <span class="fw-semibold text-info small">
                                                                <iconify-icon icon="solar:code-bold" class="me-1"></iconify-icon>{{ Str::limit($newData['api_service_name'] ?? '-', 40) }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi mô tả --}}
                                                @if($log->action === 'updated' && in_array('desc_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Mô tả:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted small" style="font-size: 0.7rem;">
                                                                <iconify-icon icon="solar:document-text-bold" class="me-1"></iconify-icon>Đã thay đổi
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi type --}}
                                                @if($log->action === 'updated' && in_array('type_changed', $changeTypes))
                                                    <div>
                                                        <small class="text-muted d-block mb-1">Loại dịch vụ:</small>
                                                        <div class="d-flex flex-column">
                                                            <span class="text-muted text-decoration-line-through small">
                                                                {{ $oldData['type'] ?? '-' }}
                                                            </span>
                                                            <span class="fw-semibold text-secondary small">
                                                                <iconify-icon icon="solar:tag-bold" class="me-1"></iconify-icon>{{ $newData['type'] ?? '-' }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Hiển thị thay đổi refill/cancel/dripfeed --}}
                                                @if($log->action === 'updated')
                                                    @if(in_array('refill_changed', $changeTypes))
                                                        <div>
                                                            <small class="text-muted d-block mb-1">Refill:</small>
                                                            <span
                                                                class="badge {{ ($oldData['refill'] ?? false) ? 'bg-light-danger text-danger' : 'bg-light-success text-success' }} small me-1">
                                                                {{ ($oldData['refill'] ?? false) ? 'Có' : 'Không' }}
                                                            </span>
                                                            <iconify-icon icon="solar:arrow-right-bold" class="small text-muted"></iconify-icon>
                                                            <span
                                                                class="badge {{ ($newData['refill'] ?? false) ? 'bg-light-success text-success' : 'bg-light-danger text-danger' }} small">
                                                                {{ ($newData['refill'] ?? false) ? 'Có' : 'Không' }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                    @if(in_array('cancel_changed', $changeTypes))
                                                        <div>
                                                            <small class="text-muted d-block mb-1">Cancel:</small>
                                                            <span
                                                                class="badge {{ ($oldData['cancel'] ?? false) ? 'bg-light-danger text-danger' : 'bg-light-secondary text-secondary' }} small me-1">
                                                                {{ ($oldData['cancel'] ?? false) ? 'Có' : 'Không' }}
                                                            </span>
                                                            <iconify-icon icon="solar:arrow-right-bold" class="small text-muted"></iconify-icon>
                                                            <span
                                                                class="badge {{ ($newData['cancel'] ?? false) ? 'bg-light-danger text-danger' : 'bg-light-secondary text-secondary' }} small">
                                                                {{ ($newData['cancel'] ?? false) ? 'Có' : 'Không' }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                    @if(in_array('dripfeed_changed', $changeTypes))
                                                        <div>
                                                            <small class="text-muted d-block mb-1">Dripfeed:</small>
                                                            <span
                                                                class="badge {{ ($oldData['dripfeed'] ?? false) ? 'bg-light-primary text-primary' : 'bg-light-secondary text-secondary' }} small me-1">
                                                                {{ ($oldData['dripfeed'] ?? false) ? 'Có' : 'Không' }}
                                                            </span>
                                                            <iconify-icon icon="solar:arrow-right-bold" class="small text-muted"></iconify-icon>
                                                            <span
                                                                class="badge {{ ($newData['dripfeed'] ?? false) ? 'bg-light-primary text-primary' : 'bg-light-secondary text-secondary' }} small">
                                                                {{ ($newData['dripfeed'] ?? false) ? 'Có' : 'Không' }}
                                                            </span>
                                                        </div>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <div class="text-muted">
                                                <iconify-icon icon="solar:inbox-bold" style="font-size: 3rem; opacity: 0.3;"></iconify-icon>
                                                <p class="mt-3 mb-0">Chưa có cập nhật nào</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($logs->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $logs])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-alpine-select.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/admin-alpine-select.js') }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js" defer></script>
@endpush