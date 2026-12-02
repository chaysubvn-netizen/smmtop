@extends('client.layouts.app')

@section('title', $pageTitle ?? 'Lịch sử đơn hàng')

@section('content')
    <div class="ao-page">

        <div class="ao-header">
            <h1 class="ao-title">Lịch sử đơn hàng</h1>
            <p class="ao-desc">Xem và quản lý đơn hàng của bạn</p>
        </div>

        @if (session('success'))
            <div class="ao-alert ao-alert--success">
                <iconify-icon icon="solar:check-circle-linear" class=""></iconify-icon>
                <span>{{ session('success') }}</span>
                <button type="button" class="ao-alert__close" data-bs-dismiss="alert" aria-label="Đóng">&times;</button>
            </div>
        @endif
        @if (session('error'))
            <div class="ao-alert ao-alert--danger">
                <iconify-icon icon="solar:danger-circle-linear" class=""></iconify-icon>
                <span>{{ session('error') }}</span>
                <button type="button" class="ao-alert__close" data-bs-dismiss="alert" aria-label="Đóng">&times;</button>
            </div>
        @endif

        {{-- Thống kê --}}
        <div class="ao-stats">
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:checklist-linear"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Tổng đơn</span>
                    <span class="ao-stat__value">{{ number_format($stats['all'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:check-circle-linear" class=""></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Hoàn thành</span>
                    <span class="ao-stat__value">{{ number_format($stats['completed'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--warning"><iconify-icon icon="solar:clock-circle-linear" class=""></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Đang chờ</span>
                    <span class="ao-stat__value">{{ number_format($stats['pending'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--info"><iconify-icon icon="solar:restart-linear" class=""></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Đang xử lý</span>
                    <span class="ao-stat__value">{{ number_format($stats['processing'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:play-linear" class=""></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Đang chạy</span>
                    <span class="ao-stat__value">{{ number_format($stats['in_progress'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--danger"><iconify-icon icon="solar:close-circle-linear" class=""></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Đã hủy</span>
                    <span class="ao-stat__value">{{ number_format($stats['canceled'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:wallet-money-linear"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Tổng đã thanh toán</span>
                    <span class="ao-stat__value ao-stat__value--money">{{ $totalPaidLabel }}</span>
                </div>
            </div>
        </div>

        {{-- Bộ lọc --}}
        <div class="ao-filter-card">
            <form method="GET" action="{{ $ordersIndexUrl }}" id="orderFilterForm" class="ao-filter">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                <input type="hidden" name="sort_order" value="{{ $sortOrder }}">
                <input type="hidden" name="platform_id" id="filter-platform-id" value="{{ $platformId ?? '' }}">
                <input type="hidden" name="service_id" id="filter-service-id" value="{{ $serviceId ?? '' }}">
                <div class="ao-filter__row ao-filter__row--1">
                    {{-- Tìm kiếm ID --}}
                    <div class="ao-filter__group">
                        <label class="ao-filter__label">Mã đơn hàng</label>
                        <div class="ao-filter__select-wrap" style="position: relative;">
                            <div class="alpine-select alpine-select--sm w-100">
                                <input type="text" name="id" value="{{ request('id') }}" class="alpine-select-toggle w-100" placeholder="Tìm mã đơn hàng..." style="padding-left: 36px !important; text-align: left !important; background: #fff !important; cursor: text; font-size: 13px;">
                                <iconify-icon icon="solar:magnifer-linear" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 16px; pointer-events: none;"></iconify-icon>
                            </div>
                        </div>
                    </div>

                    {{-- Trạng thái - Alpine select --}}
                    <div class="ao-filter__group" x-data="ordersSimpleSelect('filterStatusSelect', '{{ $currentStatusLabel ?? 'Tất cả' }}', [
                        { value: '', label: 'Tất cả' },
                        { value: 'Processing', label: 'Đang xử lý' },
                        { value: 'Pending', label: 'Đang chờ' },
                        { value: 'In progress', label: 'Đang chạy' },
                        { value: 'Completed', label: 'Hoàn thành' },
                        { value: 'Partial', label: 'Hoàn 1 phần' },
                        { value: 'Canceled', label: 'Đã hủy' },
                        { value: 'Scheduled', label: 'Đặt lịch' }
                    ])" @click.outside="close"
                        :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Trạng thái</label>
                        <select name="status" id="filterStatusSelect" class="d-none" aria-hidden="true">
                            <option value="" {{ $status === 'all' || $status === '' ? 'selected' : '' }}>Tất cả
                            </option>
                            <option value="Processing" {{ $status === 'Processing' ? 'selected' : '' }}>Đang xử lý</option>
                            <option value="Pending" {{ $status === 'Pending' ? 'selected' : '' }}>Đang chờ</option>
                            <option value="In progress" {{ $status === 'In progress' ? 'selected' : '' }}>Đang chạy
                            </option>
                            <option value="Completed" {{ $status === 'Completed' ? 'selected' : '' }}>Hoàn thành</option>
                            <option value="Partial" {{ $status === 'Partial' ? 'selected' : '' }}>Hoàn 1 phần</option>
                            <option value="Canceled" {{ $status === 'Canceled' ? 'selected' : '' }}>Đã hủy</option>
                            <option value="Scheduled" {{ $status === 'Scheduled' ? 'selected' : '' }}>Đặt lịch</option>
                        </select>
                        <div class="ao-filter__select-wrap">
                            <div class="alpine-select alpine-select--sm">
                                <button type="button" class="alpine-select-toggle" @click="toggle()">
                                    <span class="alpine-select-text" x-text="selectedLabel"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-linear" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-options">
                                        <template x-for="opt in options" :key="opt.value">
                                            <div class="alpine-select-item" @click="selectOption(opt)">
                                                <span class="alpine-select-text" x-text="opt.label"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Hiển thị - Alpine select (link per_page) --}}
                    <div class="ao-filter__group" x-data="ordersLinkSelect('filterPerPage', '{{ $currentPerPageLabel ?? '' }}')" @click.outside="close"
                        :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Hiển thị</label>
                        <select id="filterPerPage" class="d-none" aria-hidden="true">
                            @foreach ($perPageOptions as $option)
                                <option value="{{ $option['url'] }}" {{ $option['is_active'] ? 'selected' : '' }}>
                                    {{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <div class="ao-filter__select-wrap">
                            <div class="alpine-select alpine-select--sm">
                                <button type="button" class="alpine-select-toggle" @click="toggle()">
                                    <span class="alpine-select-text" x-text="selectedLabel"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-linear" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-options">
                                        <template x-for="opt in options" :key="opt.url">
                                            <div class="alpine-select-item" @click="selectOption(opt)">
                                                <span class="alpine-select-text" x-text="opt.label"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Sắp xếp theo - Alpine select --}}
                    <div class="ao-filter__group" x-data="ordersLinkSelect('filterSortBy', '{{ $currentSortByLabel ?? '' }}')" @click.outside="close"
                        :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Sắp xếp theo</label>
                        <select id="filterSortBy" class="d-none" aria-hidden="true">
                            @foreach ($sortByLabels as $option)
                                <option value="{{ $option['url'] }}" {{ $option['is_active'] ? 'selected' : '' }}>
                                    {{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <div class="ao-filter__select-wrap">
                            <div class="alpine-select alpine-select--sm">
                                <button type="button" class="alpine-select-toggle" @click="toggle()">
                                    <span class="alpine-select-text" x-text="selectedLabel"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-linear" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-options">
                                        <template x-for="opt in options" :key="opt.url">
                                            <div class="alpine-select-item" @click="selectOption(opt)">
                                                <span class="alpine-select-text" x-text="opt.label"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Thứ tự - Alpine select --}}
                    <div class="ao-filter__group" x-data="ordersLinkSelect('filterSortOrder', '{{ $currentSortOrderLabel ?? '' }}')" @click.outside="close"
                        :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Thứ tự</label>
                        <select id="filterSortOrder" class="d-none" aria-hidden="true">
                            @foreach ($sortOrderLabels as $option)
                                <option value="{{ $option['url'] }}" {{ $option['is_active'] ? 'selected' : '' }}>
                                    {{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <div class="ao-filter__select-wrap">
                            <div class="alpine-select alpine-select--sm">
                                <button type="button" class="alpine-select-toggle" @click="toggle()">
                                    <span class="alpine-select-text" x-text="selectedLabel"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-linear" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-options">
                                        <template x-for="opt in options" :key="opt.url">
                                            <div class="alpine-select-item" @click="selectOption(opt)">
                                                <span class="alpine-select-text" x-text="opt.label"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ao-filter__row ao-filter__row--2">
                    <div class="ao-filter__group">
                        <label class="ao-filter__label">Nền tảng / Dịch vụ</label>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <button type="button"
                                class="ao-btn ao-btn--secondary platform-filter-btn {{ !isset($platformId) && !isset($serviceId) ? 'active' : '' }}"
                                data-platform-id="" data-service-id="">Tất cả</button>
                            @foreach ($platformFilters as $platform)
                                <button type="button"
                                    class="ao-btn ao-btn--outline platform-filter-btn {{ $platform['is_active'] ? 'active' : '' }} {{ $platform['has_services'] ?? false ? 'has-services' : '' }}"
                                    data-platform-id="{{ $platform['id'] }}" data-service-id=""
                                    data-platform-name="{{ $platform['name'] }}"
                                    data-platform-icon="{{ $platform['icon'] ?? '' }}"
                                    data-has-services="{{ $platform['has_services'] ?? false ? '1' : '0' }}">
                                    @if (!empty($platform['icon']))
                                        <img src="{{ $platform['icon'] }}" alt=""
                                            style="width:18px;height:18px;object-fit:contain;border-radius:4px;">
                                    @endif
                                    <span>{{ $platform['name'] }}</span>
                                    @if ($platform['has_services'] ?? false)
                                        <iconify-icon icon="solar:alt-arrow-down-linear" class="ms-1"></iconify-icon>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="ao-filter__actions">
                        <button type="submit" class="ao-btn ao-btn--primary"><iconify-icon icon="solar:magnifer-linear"></iconify-icon> Tìm
                            kiếm</button>
                        <a href="{{ $ordersIndexUrl }}" class="ao-btn ao-btn--secondary"><iconify-icon icon="solar:restart-linear"></iconify-icon>
                            Làm mới</a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Danh sách đơn hàng --}}
        <div class="ao-list-card">
            <div class="ao-list-card__head">
                <h2 class="ao-list-card__title"><iconify-icon icon="solar:cart-large-linear" class=""></iconify-icon> Danh sách đơn hàng <span
                        class="ao-list-card__count">{{ $orders->total() }}</span></h2>
                <div class="ao-list-card__sort">
                    <span class="ao-list-card__sort-label">Sắp xếp:</span>
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_order' => 'desc', 'page' => 1]) }}"
                        class="ao-list-card__sort-link {{ ($sortOrder ?? 'desc') === 'desc' ? 'is-active' : '' }}">Mới
                        nhất</a>
                    <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_order' => 'asc', 'page' => 1]) }}"
                        class="ao-list-card__sort-link {{ ($sortOrder ?? '') === 'asc' ? 'is-active' : '' }}">Cũ nhất</a>
                </div>
            </div>
            <div class="ao-list-card__body">
                @if ($orders->count() > 0)
                    <table class="ao-table">
                        <thead>
                            <tr>
                                <th>Đơn hàng / Dịch vụ</th>
                                <th class="ao-table__center">Số lượng</th>
                                <th class="ao-table__right">Thanh toán</th>
                                <th class="ao-table__center">Trạng thái</th>
                                <th class="ao-table__right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>
                                        <div class="ao-order-cell">
                                            @if (!empty($order->platform_icon_url))
                                                <img src="{{ $order->platform_icon_url }}" alt=""
                                                    class="ao-order-cell__img">
                                            @else
                                                <span class="ao-order-cell__placeholder"><iconify-icon icon="solar:box-minimalistic-linear"></iconify-icon></span>
                                            @endif
                                            <div class="ao-order-cell__info">
                                                <span class="ao-order-cell__name"
                                                    title="{{ $order->service_name_display ?? ($order->service_name ?? '-') }}">{{ $order->service_name_short ?? ($order->service_name_display ?? ($order->service_name ?? '-')) }}</span>
                                                <span class="ao-order-cell__id">#{{ $order->order_id }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="ao-table__center">
                                        {{ $order->quantity_label ?? number_format($order->quantity, 0, ',', '.') }}</td>
                                    <td class="ao-table__right ao-order-charge">{{ $order->charge_label }}</td>
                                    <td class="ao-table__center">
                                        <span
                                            class="ao-badge ao-badge--{{ $order->status_badge }}">{{ $order->status_label }}</span>
                                    </td>
                                    <td class="ao-table__right">
                                        <div class="ao-actions">
                                            <button type="button"
                                                class="ao-actions__btn ao-actions__btn--ghost show-order-details-btn"
                                                data-order-id="{{ $order->order_id }}"
                                                title="Xem chi tiết">
                                                <iconify-icon icon="solar:eye-linear"></iconify-icon>
                                            </button>
                                            <button type="button"
                                                class="ao-actions__btn ao-actions__btn--primary copy-order-code-btn"
                                                data-order-code="{{ $order->order_id }}" title="Copy mã"><iconify-icon icon="solar:copy-linear" class=""></iconify-icon></button>
                                            @if ($order->comments)
                                                <button type="button"
                                                    class="ao-actions__btn ao-actions__btn--ghost show-comments-btn"
                                                    data-order-id="{{ $order->order_id }}"
                                                    data-comments="{{ $order->comments_encoded ?? '' }}"
                                                    title="Bình luận"><iconify-icon icon="solar:message-circle-linear" class="ti-message-circle"></iconify-icon></button>
                                            @endif
                                            @if ($order->status === 'Canceled' && $order->cancel_note)
                                                <button type="button"
                                                    class="ao-actions__btn ao-actions__btn--ghost show-cancel-reason-btn"
                                                    data-order-id="{{ $order->id }}"
                                                    data-cancel-note="{{ $order->cancel_note_encoded ?? '' }}"
                                                    title="Lý do hủy"><iconify-icon icon="solar:info-circle-linear"></iconify-icon></button>
                                            @endif
                                            @if ($order->is_scheduled && $order->status === 'Pending')
                                                <button type="button"
                                                    class="ao-actions__btn ao-actions__btn--ghost cancel-order-btn text-warning"
                                                    data-order-id="{{ $order->order_id }}" title="Hủy đặt lịch">
                                                    <iconify-icon icon="solar:calendar-minimalistic-linear"></iconify-icon>
                                                </button>
                                            @elseif (
                                                $order->service &&
                                                    ($order->status_lower === 'pending' || $order->service->cancel) &&
                                                    $order->status_lower !== 'canceled' &&
                                                    $order->status_lower !== 'completed'
                                            )
                                                <button type="button"
                                                    class="ao-actions__btn ao-actions__btn--ghost cancel-order-btn text-danger"
                                                    data-order-id="{{ $order->order_id }}" title="Hủy đơn">
                                                    <iconify-icon icon="solar:close-circle-linear"></iconify-icon>
                                                </button>
                                            @endif
                                            @if ($order->service && $order->service->refill && $order->status_lower === 'completed')
                                                <button type="button"
                                                    class="ao-actions__btn ao-actions__btn--ghost refill-order-btn text-success"
                                                    data-order-id="{{ $order->order_id }}" title="Bảo hành"><iconify-icon icon="solar:restart-linear" class=""></iconify-icon></button>
                                            @endif
                                            @if ($order->can_cancel_repeat)
                                                <button type="button"
                                                    class="ao-actions__btn ao-actions__btn--ghost cancel-repeat-btn text-warning"
                                                    data-order-id="{{ $order->order_id }}" title="Hủy lặp lại">
                                                    <iconify-icon icon="solar:stop-circle-linear"></iconify-icon>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="ao-empty">
                        <iconify-icon icon="solar:archive-linear" class="ao-empty__icon"></iconify-icon>
                        <p class="ao-empty__title">Chưa có đơn hàng nào</p>
                        <p class="ao-empty__desc">Thử thay đổi bộ lọc hoặc đặt đơn mới</p>
                    </div>
                @endif
            </div>
        </div>

        @if ($orders->hasPages())
            <div class="ao-pagination-wrap">
                @include('components.pagination', ['paginator' => $orders])
            </div>
        @endif
    </div>

    {{-- Modals --}}
    <div class="modal fade orders-modal" id="platformServicesModal" tabindex="-1"
        aria-labelledby="platformServicesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom bg-white">
                    <h5 class="modal-title d-flex align-items-center gap-2 text-dark mb-0 fw-bold"
                        id="platformServicesModalLabel">
                        <img id="modal-platform-icon" src="" alt="" class="rounded"
                            style="width: 32px; height: 32px; object-fit: contain; display: none;">
                        <span id="modal-platform-name">Chọn dịch vụ</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="services-scroll-container" id="modal-services-list"></div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal"><iconify-icon icon="solar:close-circle-linear" class="ti-x me-1"></iconify-icon>Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade orders-modal" id="commentsModal" tabindex="-1" aria-labelledby="commentsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header">
                    <h5 class="modal-title" id="commentsModalLabel"><iconify-icon icon="solar:message-circle-linear" class="ti-message-circle me-2"></iconify-icon>Bình luận
                        đơn hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Mã đơn hàng:</label>
                        <p class="mb-0" id="modalOrderId">-</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Bình luận:</label>
                        <div class="border rounded p-3 bg-light" style="max-height: 400px; overflow-y: auto;">
                            <pre id="modalComments" class="mb-0"
                                style="white-space: pre-wrap; word-wrap: break-word; font-family: inherit; font-size: 0.875rem;"></pre>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade orders-modal" id="customConfirmModal" tabindex="-1" aria-hidden="true"
        data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-semibold" id="customConfirmModalLabel">
                        <span id="confirmModalIcon" class="me-2"></span>
                        <span id="confirmModalTitle">Xác nhận</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <p class="mb-0" id="confirmModalMessage">Bạn có chắc chắn muốn thực hiện hành động này?</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary fw-semibold" id="confirmModalCancelBtn"
                        data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn fw-semibold" id="confirmModalConfirmBtn">Xác nhận</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade orders-modal" id="cancelReasonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-semibold" id="cancelReasonModalLabel">
                        <iconify-icon icon="solar:danger-circle-linear" class="text-danger me-2"></iconify-icon><span>Lý do hủy đơn hàng</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-2">
                    <div class="alert bg-light-danger border border-danger text-danger rounded-3 mb-0">
                        <p class="mb-0" id="cancelReasonText" style="white-space: pre-wrap; word-wrap: break-word;">
                        </p>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade orders-modal" id="orderDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-semibold d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:card-2-linear" class="text-primary"></iconify-icon>
                        <span>Chi tiết đơn hàng</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" id="orderDetailsContent">
                    {{-- AJAX Rendered HTML ở view client.orders.details --}}
                    <div class="text-center py-5">
                        <span class="spinner-border text-primary" style="width: 2.5rem; height: 2.5rem;"></span>
                        <p class="mt-3 text-muted">Đang tải chi tiết đơn hàng...</p>
                    </div>
                </div>
                <div class="modal-footer border-top-0">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <div id="clientOrdersConfig" class="d-none" data-cancel-url="{{ $ordersPageUrls['cancel'] }}"
        data-refill-url="{{ $ordersPageUrls['refill'] }}" data-refills-url="{{ $ordersPageUrls['refills'] }}"
        data-cancel-repeat-url="{{ $ordersPageUrls['cancel_repeat'] }}"
        data-platform-services="{{ $platformServicesJson }}"></div>
@endsection

@push('styles')
@endpush
