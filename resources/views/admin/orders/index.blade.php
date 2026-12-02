@extends('admin.layouts.app')

@section('title', 'Quản lý đơn hàng - Admin')

@section('content')
    <script type="application/json" id="orders-filter-config">@json($ordersFilterConfig ?? [])</script>
    <script type="application/json" id="admin-orders-config">@json($adminOrdersConfig ?? [])</script>
    <div class="ao-page">

    <div class="ao-header">
        <h1 class="ao-title">Quản lý đơn hàng</h1>
        <p class="ao-desc">Theo dõi và xử lý đơn hàng trên toàn hệ thống</p>
    </div>

    @if (session('success'))
        <div class="ao-alert ao-alert--success">
            <iconify-icon icon="solar:check-circle-bold"></iconify-icon>
            <span>{{ session('success') }}</span>
            <button type="button" class="ao-alert__close" data-bs-dismiss="alert" aria-label="Đóng">&times;</button>
        </div>
    @endif
    @if (session('error'))
        <div class="ao-alert ao-alert--danger">
            <iconify-icon icon="solar:danger-circle-bold"></iconify-icon>
            <span>{{ session('error') }}</span>
            <button type="button" class="ao-alert__close" data-bs-dismiss="alert" aria-label="Đóng">&times;</button>
        </div>
    @endif

    {{-- Thống kê --}}
    <div class="ao-stats">
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:list-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Tổng đơn</span>
                <span class="ao-stat__value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:check-circle-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Hoàn thành</span>
                <span class="ao-stat__value">{{ number_format($stats['completed'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--warning"><iconify-icon icon="solar:clock-circle-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Đang chờ</span>
                <span class="ao-stat__value">{{ number_format($stats['pending'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--info"><iconify-icon icon="solar:refresh-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Đang xử lý</span>
                <span class="ao-stat__value">{{ number_format($stats['processing'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:play-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Đang chạy</span>
                <span class="ao-stat__value">{{ number_format($stats['in_progress'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--danger"><iconify-icon icon="solar:close-circle-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Đã hủy</span>
                <span class="ao-stat__value">{{ number_format($stats['canceled'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:graph-up-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Lợi nhuận hôm nay</span>
                <span class="ao-stat__value ao-stat__value--money" title="Tổng: {{ number_format($totalProfit ?? 0, 0, ',', '.') }}₫">{{ number_format($todayProfit ?? 0, 0, ',', '.') }}₫</span>
            </div>
        </div>
    </div>

    {{-- Bộ lọc: 2 hàng, thoáng --}}
    <div class="ao-filter-card">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="ao-filter">
            <input type="hidden" name="sort_by" value="{{ $sortBy ?? 'created_at' }}">
            <input type="hidden" name="sort_order" value="{{ $sortOrder ?? 'desc' }}">
            <div class="ao-filter__row ao-filter__row--1">
                <div class="ao-filter__group">
                    <label class="ao-filter__label">Mã đơn</label>
                    <input type="text" name="order_code" class="ao-filter__input" value="{{ $orderCode ?? '' }}" placeholder="VD: 1234567">
                </div>
                <div class="ao-filter__group" x-data="adminSimpleSelect('status')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                    <label class="ao-filter__label">Trạng thái</label>
                    <input type="hidden" name="status" :value="selected">
                    <div class="alpine-select ao-filter__select-wrap">
                        <button type="button" class="alpine-select-toggle" @click="toggle()">
                            <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-list') + ' alpine-select-icon-svg'"></i>
                            <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                            <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                        </button>
                        <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                            <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                            <div class="alpine-select-options">
                                <template x-for="opt in filteredOptions" :key="opt.value">
                                    <div class="alpine-select-item" @click="selectOption(opt)">
                                        <i :class="(opt.iconSvg || 'ti ti-list') + ' alpine-select-icon-svg'"></i>
                                        <span class="alpine-select-text" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ao-filter__group" x-data="adminSimpleSelect('user')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                    <label class="ao-filter__label">Người đặt</label>
                    <input type="hidden" name="user_id" :value="selected">
                    <div class="alpine-select ao-filter__select-wrap">
                        <button type="button" class="alpine-select-toggle" @click="toggle()">
                            <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-user') + ' alpine-select-icon-svg'"></i>
                            <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                            <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                        </button>
                        <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                            <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                            <div class="alpine-select-options">
                                <template x-for="opt in filteredOptions" :key="opt.value">
                                    <div class="alpine-select-item" @click="selectOption(opt)">
                                        <i :class="(opt.iconSvg || 'ti ti-user') + ' alpine-select-icon-svg'"></i>
                                        <span class="alpine-select-text" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ao-filter__group ao-filter__group--service" x-data="adminSimpleSelect('service')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                    <label class="ao-filter__label">Dịch vụ</label>
                    <input type="hidden" name="service_id" :value="selected">
                    <div class="alpine-select ao-filter__select-wrap">
                        <button type="button" class="alpine-select-toggle" @click="toggle()">
                            <template x-if="selectedOption && selectedOption.icon"><img :src="selectedOption.icon" class="alpine-select-icon" alt=""></template>
                            <iconify-icon x-show="!selectedOption || !selectedOption.icon" icon="solar:box-bold" class="alpine-select-icon-svg"></iconify-icon>
                            <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                            <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                        </button>
                        <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                            <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                            <div class="alpine-select-options">
                                <template x-for="opt in filteredOptions" :key="opt.value">
                                    <div class="alpine-select-item" @click="selectOption(opt)">
                                        <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon" alt="">
                                        <iconify-icon x-show="!opt.icon" icon="solar:box-bold" class="alpine-select-icon-svg"></iconify-icon>
                                        <span class="alpine-select-text" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="ao-filter__group" x-data="adminSimpleSelect('perPage')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                    <label class="ao-filter__label">Hiển thị</label>
                    <input type="hidden" name="per_page" :value="selected">
                    <div class="alpine-select ao-filter__select-wrap">
                        <button type="button" class="alpine-select-toggle" @click="toggle()">
                            <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-list-numbers') + ' alpine-select-icon-svg'"></i>
                            <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                            <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                        </button>
                        <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                            <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                            <div class="alpine-select-options">
                                <template x-for="opt in filteredOptions" :key="opt.value">
                                    <div class="alpine-select-item" @click="selectOption(opt)">
                                        <i :class="(opt.iconSvg || 'ti ti-list-numbers') + ' alpine-select-icon-svg'"></i>
                                        <span class="alpine-select-text" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="ao-filter__row ao-filter__row--2">
                <div class="ao-filter__group">
                    <label class="ao-filter__label">Từ ngày</label>
                    <input type="text" name="start_date" id="filter_start_date" class="ao-filter__input datepicker" value="{{ $startDateFormatted }}" placeholder="dd/mm/yyyy" autocomplete="off">
                </div>
                <div class="ao-filter__group">
                    <label class="ao-filter__label">Đến ngày</label>
                    <input type="text" name="end_date" id="filter_end_date" class="ao-filter__input datepicker" value="{{ $endDateFormatted }}" placeholder="dd/mm/yyyy" autocomplete="off">
                </div>
                <div class="ao-filter__actions">
                    <button type="submit" class="ao-btn ao-btn--primary"><iconify-icon icon="solar:magnifer-bold"></iconify-icon> Tìm kiếm</button>
                    <a href="{{ route('admin.orders.index') }}" class="ao-btn ao-btn--secondary"><iconify-icon icon="solar:refresh-bold"></iconify-icon> Làm mới</a>
                    <button type="button" class="ao-btn ao-btn--outline" id="aoOpenFilterApiBtn"><iconify-icon icon="solar:code-bold"></iconify-icon> Lọc API</button>
                </div>
            </div>
        </form>
    </div>

    {{-- Danh sách đơn hàng --}}
    <div class="ao-list-card">
        <div class="ao-list-card__head">
            <h2 class="ao-list-card__title"><iconify-icon icon="solar:cart-large-2-bold"></iconify-icon> Danh sách đơn hàng <span class="ao-list-card__count">{{ $orders->total() }}</span></h2>
            <div class="ao-list-card__sort">
                <span class="ao-list-card__sort-label">Sắp xếp:</span>
                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_order' => 'desc']) }}" class="ao-list-card__sort-link {{ ($sortOrder ?? 'desc') === 'desc' ? 'is-active' : '' }}">Mới nhất</a>
                <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_order' => 'asc']) }}" class="ao-list-card__sort-link {{ ($sortOrder ?? '') === 'asc' ? 'is-active' : '' }}">Cũ nhất</a>
            </div>
        </div>
        <div class="ao-list-card__body">
            @if($orders->count() > 0)
                <table class="ao-table">
                    <thead>
                        <tr>
                            <th>Đơn hàng / Dịch vụ</th>
                            <th>Người đặt</th>
                            <th class="ao-table__center">Số lượng</th>
                            <th class="ao-table__right">Thanh toán</th>
                            <th class="ao-table__right">Lợi nhuận</th>
                            <th class="ao-table__center">Trạng thái</th>
                            <th class="ao-table__right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td>
                                    <div class="ao-order-cell">
                                        @if($order->view_platform_icon_url)
                                            <img src="{{ $order->view_platform_icon_url }}" alt="" class="ao-order-cell__img">
                                        @else
                                            <span class="ao-order-cell__placeholder"><iconify-icon icon="solar:box-bold"></iconify-icon></span>
                                        @endif
                                        <div class="ao-order-cell__info">
                                            <span class="ao-order-cell__name" title="{{ $order->service_name_display }}">{{ $order->service_name_display }}</span>
                                            <span class="ao-order-cell__id">#{{ $order->order_id }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="ao-order-user">{{ $order->user->username ?? '-' }}</span></td>
                                <td class="ao-table__center">{{ number_format($order->quantity, 0, ',', '.') }}</td>
                                <td class="ao-table__right ao-order-charge">{{ number_format($order->charge, 0, ',', '.') }}₫</td>
                                <td class="ao-table__right ao-order-profit {{ ($order->profit ?? 0) >= 0 ? 'is-positive' : 'is-negative' }}">{{ number_format($order->profit ?? 0, 0, ',', '.') }}₫</td>
                                <td class="ao-table__center">
                                    @php
                                        $isManual = ($order->provider && $order->provider->domain === 'manual');
                                    @endphp

                                    @if($isManual)
                                        <div class="ao-status-row">
                                            <div class="ao-status-inline" x-data="adminSimpleSelect({
                                                options: {{ json_encode($filterStatusOptions) }},
                                                selected: '{{ $order->status }}',
                                                name: 'status_{{ $order->id }}'
                                            })" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                                <input type="hidden" class="inline-status-input" name="status_{{ $order->id }}" data-order-id="{{ $order->id }}" :value="selected">
                                                <div class="alpine-select ao-status-inline__select">
                                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                                        <span class="alpine-select-text" x-text="selectedLabel" id="status-badge-{{ $order->id }}"></span>
                                                        <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                                    </button>
                                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                                        <div class="alpine-select-search"><input type="text" placeholder="Tìm..." x-model="searchQuery" @click.stop></div>
                                                        <div class="alpine-select-options">
                                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                                <div class="alpine-select-item" x-show="opt.value !== 'all' && opt.value !== 'Scheduled'" @click="selectOption(opt)">
                                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="button" class="ao-btn-save-inline save-inline-status-btn" data-order-id="{{ $order->id }}" title="Lưu trạng thái">
                                                <iconify-icon icon="solar:check-read-bold"></iconify-icon>
                                            </button>
                                        </div>
                                    @else
                                        <span class="ao-badge ao-badge--{{ $order->status_badge_color }}" id="status-badge-{{ $order->id }}">{{ $order->status_display_name }}</span>
                                    @endif
                                </td>
                                <td class="ao-table__right">
                                    <div class="ao-actions">
                                        <button type="button" class="ao-actions__btn ao-actions__btn--primary open-order-modal-btn" data-order-id="{{ $order->id }}" title="Chi tiết"><iconify-icon icon="solar:eye-bold"></iconify-icon></button>
                                        <div class="ao-dropdown">
                                            <button type="button" class="ao-actions__btn ao-actions__btn--ghost" data-bs-toggle="dropdown" aria-expanded="false"><iconify-icon icon="solar:menu-dots-bold"></iconify-icon></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><a class="dropdown-item open-order-modal-btn" href="javascript:void(0)" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:eye-bold" class="me-2"></iconify-icon>Chi tiết</a></li>
                                                @if($order->view_can_process_scheduled)
                                                    <li><a class="dropdown-item text-success process-scheduled-btn" href="javascript:void(0)" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:play-circle-bold" class="me-2"></iconify-icon>Xử lý ngay</a></li>
                                                @endif
                                                @if($order->view_can_cancel)
                                                    <li>
                                                        <a class="dropdown-item {{ $order->is_scheduled && $order->status === 'Pending' ? 'text-warning' : 'text-danger' }} cancel-order-btn" 
                                                           href="javascript:void(0)" data-order-id="{{ $order->id }}">
                                                            @if($order->is_scheduled && $order->status === 'Pending')
                                                                <iconify-icon icon="solar:calendar-minimalistic-bold" class="me-2"></iconify-icon>Hủy đặt lịch
                                                            @else
                                                                <iconify-icon icon="solar:close-circle-bold" class="me-2"></iconify-icon>Hủy đơn
                                                            @endif
                                                        </a>
                                                    </li>
                                                @endif
                                                @if($order->view_can_cancel_repeat)
                                                    <li><a class="dropdown-item text-warning cancel-repeat-btn" href="javascript:void(0)" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:stop-circle-bold" class="me-2"></iconify-icon>Hủy lặp lại</a></li>
                                                @endif
                                                @if($order->view_can_refill)
                                                    <li><a class="dropdown-item text-info refill-order-btn" href="javascript:void(0)" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:refresh-bold" class="me-2"></iconify-icon>Bảo hành</a></li>
                                                @endif
                                                @if($isMainSite)
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger delete-order-btn" href="javascript:void(0)" data-order-id="{{ $order->id }}" data-order-code="{{ $order->order_id }}"><iconify-icon icon="solar:trash-bin-2-bold" class="me-2"></iconify-icon>Xóa</a></li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="ao-empty">
                    <iconify-icon icon="solar:clipboard-remove-bold" class="ao-empty__icon"></iconify-icon>
                    <p class="ao-empty__title">Không tìm thấy đơn hàng nào</p>
                    <p class="ao-empty__desc">Thử thay đổi bộ lọc để xem kết quả</p>
                </div>
            @endif
        </div>
    </div>

    @if($orders->hasPages())
        <div class="ao-pagination-wrap">
            @include('components.pagination', ['paginator' => $orders])
        </div>
    @endif
</div>

{{-- Modal chi tiết đơn hàng (Bootstrap, nằm ngang) --}}
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-xl ao-modal-detail">
        <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-4 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:cart-large-2-bold" class="text-muted"></iconify-icon>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="orderDetailsModalLabel">Chi tiết đơn hàng</h5>
                        <p class="text-muted small mb-0 mt-1">Xem thông tin chi tiết đơn</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-4" id="orderDetailsContent">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <p class="mb-0">Đang tải...</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal lọc mã đơn API --}}
<div class="modal fade" id="filterApiOrderModal" tabindex="-1" aria-labelledby="filterApiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg ao-modal-api">
        <div class="modal-content border-0 shadow rounded-3 overflow-hidden">
            <div class="modal-header border-0 pb-0 pt-3 px-4 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:code-bold" class="text-muted"></iconify-icon>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="filterApiModalLabel">Lọc mã đơn API</h5>
                        <p class="text-muted small mb-0 mt-1">Chuyển mã đơn website sang mã đơn API</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-4">
                <div class="ao-api-tabs mb-3">
                    <button type="button" class="ao-api-tabs__tab is-active" data-tab="ids"><iconify-icon icon="solar:hash-bold"></iconify-icon> Mã đơn website</button>
                    <button type="button" class="ao-api-tabs__tab" data-tab="links"><iconify-icon icon="solar:link-bold"></iconify-icon> Link đã buff</button>
                </div>
                <div class="ao-api-panel is-active" data-panel="ids">
                    <label class="ao-api-label">Nhập mã đơn website (mỗi dòng một mã)</label>
                    <textarea id="website_order_ids" class="ao-api-textarea form-control" rows="4" placeholder="1234567&#10;7654321"></textarea>
                </div>
                <div class="ao-api-panel" data-panel="links" hidden>
                    <label class="ao-api-label">Nhập link đã buff (mỗi dòng một link)</label>
                    <textarea id="buff_links" class="ao-api-textarea form-control" rows="4" placeholder="https://..."></textarea>
                </div>
                <div class="ao-api-result mt-3" id="apiOrderResult" hidden>
                    <div class="ao-api-result__head">
                        <span class="ao-api-result__label"><iconify-icon icon="solar:check-circle-bold"></iconify-icon> Kết quả</span>
                        <span class="ao-api-result__count" id="apiOrderCount"></span>
                        <button type="button" class="btn btn-sm btn-primary" id="copyApiOrderIdsBtn"><iconify-icon icon="solar:copy-bold" class="me-1"></iconify-icon>Copy</button>
                    </div>
                    <pre class="ao-api-result__text mb-0" id="apiOrderResultText"></pre>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light px-4 py-3 gap-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" id="filterApiOrderSubmitBtn"><iconify-icon icon="solar:filter-bold" class="me-1"></iconify-icon>Lọc mã API</button>
            </div>
        </div>
    </div>
    </div>
@endsection
