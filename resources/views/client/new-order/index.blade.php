@extends('client.layouts.app')

@section('title', 'Đặt hàng' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    @if ($alertEnabled)
        <div class="row">
            <div class="col-12 mb-4">
                <div class="new-order-alert">
                    <div class="new-order-alert-header">
                        <span class="new-order-alert-icon">
                            <img src="{{ asset('frontend/package/Notification.gif') }}" alt="" class="new-order-alert-icon-img">
                        </span>
                        <span class="new-order-alert-title">Thông báo</span>
                    </div>
                    <div class="new-order-alert-body">
                        <div class="new-order-alert-prose">
                            {!! $alertContent !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif


    <div class="row">
        <!-- Left Column: Order Form -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <iconify-icon icon="solar:cart-large-linear" class="me-2"></iconify-icon>Đặt Hàng
                    </h5>
                    <button type="button" class="btn btn-light border border-warning btn-sm d-flex align-items-center gap-1 order-notice-btn"
                        data-bs-toggle="modal" data-bs-target="#orderNoticeModal">
                        <iconify-icon icon="solar:info-circle-linear" class="text-warning"></iconify-icon>
                        <span class="text-dark fw-medium">Lưu ý khi đặt đơn</span>
                    </button>
                </div>
                <div class="card-body">
                    <form id="order-form" method="POST" action="{{ route('api.v2.orders.store') }}" novalidate>
                        @csrf
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="service_id" id="selected_service_id">

                        <div class="mb-3"
                            x-data="orderSearchableSelect('quick', '-- Tìm và chọn dịch vụ nhanh --', 'Gõ tên/ID dịch vụ để tìm kiếm...')"
                            @click.outside="close" :class="{ 'alpine-select-open': open }">
                            <label class="form-label fw-medium">Tìm nhanh dịch vụ</label>
                            <select id="quick-service-search" name="quick_service_search" class="d-none" aria-hidden="true">
                                <option value="">--</option>
                            </select>
                            <div class="alpine-select">
                                <button type="button" class="alpine-select-toggle"
                                    @click="open = !open; if(open) $nextTick(() => $refs.quickSearchInput && $refs.quickSearchInput.focus())">
                                    <div class="alpine-select-trigger-content">
                                        <div class="alpine-select-trigger-row">
                                            <template x-if="selected && selected.icon"><img
                                                    :src="selected ? selected.icon : ''" class="alpine-select-icon"
                                                    alt="" /></template>
                                            <span x-show="selected && selected.id"
                                                class="alpine-select-badge alpine-select-badge-id alpine-select-trigger-badge"><iconify-icon
                                                    icon="solar:tag-linear" class=""></iconify-icon><span
                                                    x-text="selected ? selected.id : ''"></span></span>
                                            <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                            <span x-show="selected && selected.cancel"
                                                class="alpine-select-badge alpine-select-badge-cancel"><iconify-icon
                                                    icon="solar:close-circle-linear" class=""></iconify-icon>Hủy</span>
                                            <span x-show="selected && selected.refill"
                                                class="alpine-select-badge alpine-select-badge-warranty"><iconify-icon
                                                    icon="solar:shield-check-linear" class=""></iconify-icon>BH</span>
                                            <span x-show="selected && selected.priceText"
                                                class="alpine-select-badge alpine-select-badge-price alpine-select-trigger-badge"><iconify-icon
                                                    icon="solar:dollar-minimalistic-linear" class=""></iconify-icon><span
                                                    x-text="selected ? selected.priceText : ''"></span></span>
                                        </div>
                                    </div>
                                    <iconify-icon icon="solar:alt-arrow-down-linear"
                                        class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-search">
                                        <input type="text" x-ref="quickSearchInput" :placeholder="searchPlaceholder"
                                            :value="searchQuery" @input="onQuickSearchInput($event)" @click.stop />
                                    </div>
                                    <div class="alpine-select-options">
                                        <template x-if="isLoading">
                                            <div class="text-center py-3 text-muted"><span
                                                    class="spinner-border spinner-border-sm"></span> Đang tìm...</div>
                                        </template>
                                        <template x-if="!isLoading && (!options || options.length === 0)">
                                            <div class="text-center py-3 text-muted"><small
                                                    x-text="searchQuery.length >= 2 ? 'Không tìm thấy dịch vụ' : 'Gõ ít nhất 2 ký tự để tìm kiếm'"></small>
                                            </div>
                                        </template>
                                        <template x-for="opt in options" :key="opt.id">
                                            <div class="alpine-select-item" @click="selectOption(opt)">
                                                <div class="alpine-select-item-row">
                                                    <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon"
                                                        alt="" />
                                                    <span x-show="opt.id"
                                                        class="alpine-select-badge alpine-select-badge-id"><iconify-icon
                                                            icon="solar:tag-linear" class=""></iconify-icon><span
                                                            x-text="opt.id"></span></span>
                                                    <span x-show="(opt.name || opt.label || '').indexOf('VN') === 0"
                                                        class="alpine-select-badge alpine-select-badge-vn">VN</span>
                                                    <span class="alpine-select-item-label"
                                                        x-text="(opt.name || opt.label || '').indexOf('VN') === 0 ? (opt.name || opt.label || '').replace(/^VN\s+/, '') : (opt.name || opt.label)"></span>
                                                    <span x-show="opt.priceText"
                                                        class="alpine-select-badge alpine-select-badge-price"><iconify-icon
                                                            icon="solar:dollar-minimalistic-linear"
                                                            class=""></iconify-icon><span
                                                            x-text="opt.priceText"></span></span>
                                                </div>
                                                <div class="alpine-select-item-meta" x-show="opt.cancel || opt.refill">
                                                    <span x-show="opt.cancel"
                                                        class="alpine-select-badge alpine-select-badge-cancel"><iconify-icon
                                                            icon="solar:close-circle-linear"
                                                            class=""></iconify-icon>Hủy</span>
                                                    <span x-show="opt.refill"
                                                        class="alpine-select-badge alpine-select-badge-warranty"><iconify-icon
                                                            icon="solar:shield-check-linear" class=""></iconify-icon>Bảo
                                                        hành</span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row" @if(request()->routeIs('client.category_order') || request()->routeIs('client.category_order_slug') || request('category_id'))
                        style="display: none !important;" @endif>
                            <div class="col-md-6 mb-3"
                                x-data="orderSearchableSelect('platform', '-- Chọn nền tảng --', 'Tìm kiếm nền tảng...')"
                                @click.outside="close" :class="{ 'alpine-select-open': open }">
                                <label class="form-label fw-medium">Nền Tảng <span class="text-danger">*</span></label>
                                <select id="platform" name="platform" required disabled class="d-none" aria-hidden="true">
                                    <option value="">-- Chọn nền tảng --</option>
                                </select>
                                <div class="alpine-select" :class="{ 'alpine-select--loading': isLoading }">
                                    <template x-if="isLoading">
                                        <div class="alpine-select-loading"><span
                                                class="alpine-select-spinner"></span><span>Đang tải dữ liệu...</span></div>
                                    </template>
                                    <button type="button" class="alpine-select-toggle" @click="toggle()"
                                        :disabled="isLoading" x-show="!isLoading">
                                        <img x-show="selected && selected.icon"
                                            :src="(selected && selected.icon) ? selected.icon : ''"
                                            class="alpine-select-icon" alt="" />
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-linear"
                                            class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text"
                                                :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop /></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.id">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon"
                                                        alt="" />
                                                    <span class="alpine-select-text" x-text="opt.name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 mb-3"
                                x-data="orderSearchableSelect('category', '-- Chọn phân loại --', 'Tìm kiếm phân loại...')"
                                @click.outside="close" :class="{ 'alpine-select-open': open }">
                                <label class="form-label fw-medium">Phân Loại <span class="text-danger">*</span></label>
                                <select id="category" name="category" required disabled class="d-none" aria-hidden="true">
                                    <option value="">-- Chọn phân loại --</option>
                                </select>
                                <div class="alpine-select" :class="{ 'alpine-select--loading': isLoading }">
                                    <template x-if="isLoading">
                                        <div class="alpine-select-loading"><span
                                                class="alpine-select-spinner"></span><span>Đang tải...</span></div>
                                    </template>
                                    <button type="button" class="alpine-select-toggle" @click="toggle()"
                                        :disabled="isLoading" x-show="!isLoading">
                                        <img x-show="selected && selected.icon"
                                            :src="(selected && selected.icon) ? selected.icon : ''"
                                            class="alpine-select-icon" alt="" />
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-linear"
                                            class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text"
                                                :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop /></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.id">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon"
                                                        alt="" />
                                                    <span class="alpine-select-text" x-text="opt.name"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @php
                            $isV1Layout = request()->routeIs('client.category_order') || request()->routeIs('client.category_order_slug') || request('category_id');
                        @endphp

                        <div class="mb-3"
                            x-data="orderSearchableSelect('service', '-- Chọn dịch vụ --', 'Tìm kiếm dịch vụ...')"
                            @click.outside="close" :class="{ 'alpine-select-open': open }">
                            <label class="form-label fw-medium">Dịch Vụ <span class="text-danger">*</span></label>
                            <select id="service" name="service_id" required disabled class="d-none" aria-hidden="true">
                                <option value="">-- Chọn dịch vụ --</option>
                            </select>

                            @if($isV1Layout)
                                <div class="service-v2-container" :class="{ 'is-loading': isLoading }">
                                    <template x-if="isLoading">
                                        <div class="service-v2-loading">
                                            <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                                            <div class="text-muted small">Đang tải danh sách dịch vụ...</div>
                                        </div>
                                    </template>

                                    <div class="service-v2-list" x-show="!isLoading && filteredOptions.length > 0">
                                        <template x-for="(opt, index) in filteredOptions" :key="opt.id">
                                            <div class="service-v2-item" @click="selectOption(opt)"
                                                :class="{'service-v2-item--active': selected && selected.id === opt.id}">
                                                <div class="service-v2-radio">
                                                    <div class="service-v2-radio-inner"></div>
                                                </div>
                                                <div class="service-v2-content">
                                                    <div class="service-v2-header d-flex align-items-center">
                                                        <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon me-2" alt="" style="width:20px;height:20px;object-fit:cover;border-radius:4px;" />
                                                        <span class="service-v2-id" x-text="`[${opt.id}]` + ' '"></span>
                                                        <span class="service-v2-name" x-text="opt.name"></span>
                                                    </div>
                                                    <div class="service-v2-pills">
                                                        <div class="service-v2-pill service-v2-pill--price">
                                                            <iconify-icon icon="solar:tag-bold"></iconify-icon>
                                                            <span x-text="opt.badge"></span>
                                                        </div>
                                                        <div class="service-v2-pill service-v2-pill--status">
                                                            <div class="service-v2-status-dot"></div>
                                                            <span>Hoạt động</span>
                                                        </div>
                                                        <template x-if="opt.cancel">
                                                            <div class="service-v2-pill service-v2-pill--cancel">
                                                                <iconify-icon icon="solar:close-circle-bold"></iconify-icon>
                                                                <span>Hỗ trợ hủy</span>
                                                            </div>
                                                        </template>
                                                        <template x-if="opt.refill">
                                                            <div class="service-v2-pill service-v2-pill--warranty">
                                                                <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                                                                <span>Bảo hành</span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                    <div x-show="opt.tagsHtml" x-html="opt.tagsHtml"></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <template x-if="!isLoading && filteredOptions.length === 0">
                                        <div class="service-v2-empty">
                                            <iconify-icon icon="solar:box-minimalistic-linear"
                                                class="fs-2 mb-2 text-muted"></iconify-icon>
                                            <div class="text-muted small">Không tìm thấy dịch vụ nào cho phân loại này</div>
                                        </div>
                                    </template>
                                </div>
                            @else
                                <div class="alpine-select" :class="{ 'alpine-select--loading': isLoading }">
                                    <template x-if="isLoading">
                                        <div class="alpine-select-loading"><span class="alpine-select-spinner"></span><span>Đang
                                                tải dịch vụ...</span></div>
                                    </template>
                                    <button type="button" class="alpine-select-toggle" @click="toggle()" :disabled="isLoading"
                                        x-show="!isLoading">
                                        <div class="alpine-select-trigger-content">
                                            <div class="alpine-select-trigger-row">
                                                <template x-if="selected && selected.icon">
                                                    <img :src="selected ? selected.icon : ''" class="alpine-select-icon"
                                                        alt="" />
                                                </template>
                                                <span x-show="selected && selected.id"
                                                    class="alpine-select-badge alpine-select-badge-id">
                                                    <span x-text="'Sv ' + (selected ? selected.id : '')"></span>
                                                </span>
                                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                                <span x-show="selected && selected.badge"
                                                    class="alpine-select-badge alpine-select-badge-price">
                                                    <span x-text="selected ? selected.badge : ''"></span>
                                                </span>
                                            </div>
                                        </div>
                                        <iconify-icon icon="solar:alt-arrow-down-linear"
                                            class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search">
                                            <input type="text" :placeholder="searchPlaceholder" x-model="searchQuery"
                                                @click.stop />
                                        </div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.id">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <div class="alpine-select-item-row">
                                                        <img x-show="opt.icon" :src="opt.icon" class="alpine-select-icon"
                                                            alt="" />
                                                        <span x-show="opt.id"
                                                            class="alpine-select-badge alpine-select-badge-id">
                                                            <span x-text="'[' + opt.id + ']'"></span>
                                                        </span>
                                                        <span class="alpine-select-item-label" x-text="opt.name"></span>
                                                        <span x-show="opt.badge"
                                                            class="alpine-select-badge alpine-select-badge-price">
                                                            <span x-text="opt.badge"></span>
                                                        </span>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <style>
                            .service-v2-container {
                                position: relative;
                                min-height: 100px;
                            }

                            .service-v2-loading,
                            .service-v2-empty {
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                justify-content: center;
                                padding: 3rem 1rem;
                                text-align: center;
                            }

                            .service-v2-list {
                                display: flex;
                                flex-direction: column;
                                max-height: 500px;
                                overflow-y: auto;
                            }

                            .service-v2-list::-webkit-scrollbar {
                                width: 4px;
                            }

                            .service-v2-list::-webkit-scrollbar-track {
                                background: transparent;
                            }

                            .service-v2-list::-webkit-scrollbar-thumb {
                                background: #e2e8f0;
                                border-radius: 10px;
                            }

                            .service-v2-item {
                                display: flex;
                                align-items: flex-start;
                                gap: 12px;
                                padding: 14px 0;
                                background: transparent;
                                border-bottom: 1px solid #f1f5f9;
                                cursor: pointer;
                                transition: all 0.2s ease;
                            }

                            .service-v2-item:last-child {
                                border-bottom: none;
                            }

                            .service-v2-item:hover .service-v2-name {
                                color: #4680ff;
                            }

                            .service-v2-item--active .service-v2-name {
                                color: #0f172a;
                                font-weight: 700;
                            }

                            .service-v2-radio {
                                width: 18px;
                                height: 18px;
                                border: 2px solid #cbd5e1;
                                border-radius: 50%;
                                margin-top: 3px;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                                transition: all 0.2s ease;
                            }

                            .service-v2-item--active .service-v2-radio {
                                border-color: #4680ff;
                                background: #fff;
                            }

                            .service-v2-radio-inner {
                                width: 0;
                                height: 0;
                                background: #4680ff;
                                border-radius: 50%;
                                transition: all 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
                            }

                            .service-v2-item--active .service-v2-radio-inner {
                                width: 10px;
                                height: 10px;
                            }

                            .service-v2-content {
                                flex: 1;
                                min-width: 0;
                            }

                            .service-v2-header {
                                display: block;
                                margin-bottom: 8px;
                            }

                            .service-v2-id {
                                display: inline-block;
                                font-weight: 700;
                                color: #64748b;
                                font-size: 13px;
                                letter-spacing: 0.5px;
                                margin-right: 4px;
                            }

                            .service-v2-name {
                                display: inline;
                                font-size: 14.5px;
                                font-weight: 600;
                                color: #334155;
                                line-height: 1.5;
                                transition: color 0.2s ease;
                            }

                            .service-v2-pills {
                                display: flex;
                                flex-wrap: wrap;
                                gap: 8px;
                            }

                            .service-v2-pill {
                                display: flex;
                                align-items: center;
                                gap: 5px;
                                font-size: 11px;
                                font-weight: 700;
                                padding: 3px 10px;
                                border-radius: 6px;
                                border: 1px solid transparent;
                            }

                            .service-v2-pill--price {
                                background: #f0f7ff;
                                color: #2563eb;
                                border-color: #dbeafe;
                            }

                            .service-v2-pill--status {
                                background: #f0fdf4;
                                color: #16a34a;
                                border-color: #dcfce7;
                            }

                            .service-v2-status-dot {
                                width: 6px;
                                height: 6px;
                                background: #16a34a;
                                border-radius: 50%;
                            }

                            .service-v2-pill--warranty {
                                background: #fffbeb;
                                color: #d97706;
                                border-color: #fef3c7;
                            }

                            .service-v2-pill--cancel {
                                background: #fff1f2;
                                color: #e11d48;
                                border-color: #ffe4e6;
                            }

                            .service-tags-wrap--inline {
                                display: flex;
                                flex-wrap: wrap;
                                gap: 4px;
                                margin-top: 6px;
                            }

                            .service-tag.cselect-tag {
                                font-size: 10px;
                                padding: 2px 8px;
                                border-radius: 4px;
                                display: inline-flex;
                                align-items: center;
                                gap: 3px;
                            }

                            .service-tag.cselect-tag iconify-icon,
                            .service-tag.cselect-tag .service-tag-icon {
                                font-size: 12px;
                            }
                        </style>


                        <div id="service-status-info" style="display: none;" class="mb-3 mt-3">
                            <div id="service-status-loading" class="text-center py-3" style="display: none;">
                                <div class="spinner-border spinner-border-sm text-primary" role="status">
                                    <span class="visually-hidden">Đang tải...</span>
                                </div>
                            </div>

                            <div id="service-status-content" style="display: none;">
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <div id="service-status-status-box"
                                        class="d-inline-flex align-items-center gap-1 py-1 px-2 rounded-2 border shadow-none"
                                        style="background: #f8fafc; border-color: #e2e8f0 !important; font-size: 11px;">
                                        <iconify-icon icon="solar:check-circle-linear" style="color: #16a34a;"
                                            class="fs-6"></iconify-icon>
                                        <span class="text-muted" style="font-size: 10px;">Trạng thái:</span>
                                        <strong style="color: #16a34a;" id="service-status-active">Hoạt động</strong>
                                    </div>

                                    <div id="service-status-average-time-box"
                                        class="d-inline-flex align-items-center gap-1 py-1 px-2 rounded-2 border shadow-none"
                                        style="background: #f8fafc; border-color: #e2e8f0 !important; font-size: 11px;">
                                        <iconify-icon icon="solar:clock-circle-linear" style="color: #2563eb;"
                                            class="fs-6"></iconify-icon>
                                        <span class="text-muted" style="font-size: 10px;">Ước tính:</span>
                                        <strong style="color: #2563eb;" id="service-status-average-time">00:00:00</strong>
                                    </div>

                                    <div id="service-status-refund-box"
                                        class="d-inline-flex align-items-center gap-1 py-1 px-2 rounded-2 border shadow-none"
                                        style="background: #f8fafc; border-color: #e2e8f0 !important; font-size: 11px;">
                                        <span style="color: #10b981;" id="service-status-refund-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" style="width: 14px; height: 14px;"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path
                                                    d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" />
                                                <rect x="3" y="8" width="18" height="8" rx="2" />
                                                <path d="M7 12h.01M17 12h.01" />
                                            </svg>
                                        </span>
                                        <span class="text-muted" style="font-size: 10px;">Hoàn tiền:</span>
                                        <strong style="color: #10b981;" id="service-status-refund">-</strong>
                                    </div>

                                    <div id="service-status-warranty-box"
                                        class="d-inline-flex align-items-center gap-1 py-1 px-2 rounded-2 border shadow-none"
                                        style="background: #f8fafc; border-color: #e2e8f0 !important; font-size: 11px;">
                                        <iconify-icon icon="solar:shield-check-linear" style="color: #ef4444;" class="fs-6"
                                            id="service-status-warranty-icon"></iconify-icon>
                                        <span class="text-muted" style="font-size: 10px;">Bảo hành:</span>
                                        <strong style="color: #ef4444;" id="service-status-warranty">-</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="service-info-display" style="display: none;" class="mt-3 mb-3">
                            <div class="service-server-info-box rounded-3 p-3">
                                <div id="service-info-description" class="service-server-info-body"></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">
                                <iconify-icon icon="solar:link-linear" class="me-1 text-primary"></iconify-icon>Liên Kết /
                                UID Cần Tăng <span class="text-danger">*</span>
                            </label>
                            <div id="single-link-container">
                                <div class="input-group">
                                    <span class="input-group-text bg-white">
                                        <iconify-icon icon="solar:link-linear" class="text-primary"></iconify-icon>
                                    </span>
                                    <input type="text" class="form-control fw-semibold" id="link" name="link" value=""
                                        required placeholder="Nhập liên kết hoặc UID cần tăng tương tác...">
                                    <button type="button" class="btn btn-primary fw-semibold" id="pasteFromClipboard"
                                        title="Dán liên kết từ clipboard">
                                        <iconify-icon icon="solar:clipboard-linear" class="me-1"></iconify-icon>Dán
                                    </button>
                                </div>
                            </div>

                            <!-- Multiple links textarea -->
                            <div id="multiple-links-container" style="display: none;">
                                <textarea class="form-control fw-semibold" id="links" name="links" rows="5"
                                    placeholder="Nhập mỗi liên kết trên một dòng&#10;https://example.com/post1&#10;https://example.com/post2&#10;https://example.com/post3"></textarea>
                                <div class="form-text mt-1">
                                    <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>Nhập mỗi liên
                                    kết trên một dòng. Tổng cộng: <span id="links-count">0</span> liên kết
                                </div>
                            </div>

                            <div class="d-flex gap-4 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="order_type" id="order_type_one"
                                        value="one" checked>
                                    <label class="form-check-label fw-medium" for="order_type_one">
                                        Một
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="order_type" id="order_type_many"
                                        value="many">
                                    <label class="form-check-label fw-medium" for="order_type_many">
                                        Nhiều
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- SEO Keywords -->
                        <div class="mb-3" id="keywords-container" style="display: none;">
                            <label class="form-label fw-medium">Keywords (phân cách bằng dấu phẩy) <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="keywords" name="keywords" value=""
                                placeholder="test, testing, keyword">
                        </div>

                        <!-- Custom Comments -->
                        <div class="mb-3" id="comment-container" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-medium mb-0">Nhập mỗi dòng là một bình luận <span
                                        class="text-danger">*</span></label>
                            </div>
                            <textarea class="form-control" id="comments" name="comments" rows="6"
                                placeholder="Nhập mỗi comment trên một dòng&#10;Mỗi dòng = 1 comment"></textarea>
                            <div class="form-text">
                                Số lượng comment (tự động): <strong class="text-primary"><span
                                        id="comment-count">0</span></strong> - Mỗi dòng = 1 comment
                            </div>
                        </div>

                        <!-- Mentions Usernames -->
                        <div class="mb-3" id="usernames-container" style="display: none;">
                            <label class="form-label fw-medium">Usernames (mỗi dòng là một username) <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" id="usernames" name="usernames" rows="4"
                                placeholder="test&#10;example&#10;fb"></textarea>
                        </div>

                        <!-- Mentions Hashtags -->
                        <div class="mb-3" id="hashtags-container" style="display: none;">
                            <label class="form-label fw-medium">Hashtags (phân cách bằng dấu phẩy) <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="hashtags" name="hashtags" value=""
                                placeholder="#goodphoto, #photo">
                        </div>

                        <!-- Mentions Hashtag (single) -->
                        <div class="mb-3" id="hashtag-container" style="display: none;">
                            <label class="form-label fw-medium">Hashtag <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="hashtag" name="hashtag" value="" placeholder="test">
                        </div>

                        <!-- Mentions Username (single) -->
                        <div class="mb-3" id="username-container" style="display: none;">
                            <label class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" value=""
                                placeholder="test">
                        </div>

                        <!-- Mentions Media URL -->
                        <div class="mb-3" id="media-container" style="display: none;">
                            <label class="form-label fw-medium">Media URL <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="media" name="media" value=""
                                placeholder="http://example.com/p/Ds2kfEr24Dr">
                        </div>

                        <!-- Comment Likes -->
                        <div class="mb-3" id="comment-likes-container" style="display: none;">
                            <label class="form-label fw-medium">Username của comment owner <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="comment_likes_username"
                                name="comment_likes_username" value="" placeholder="username">
                            <div class="form-text">Nhập username của người sở hữu comment cần tăng like</div>
                        </div>

                        <!-- Comment Replies -->
                        <div id="comment-replies-container" style="display: none;">
                            <div class="mb-3">
                                <label class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="comment_replies_username"
                                    name="comment_replies_username" value="" placeholder="username">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-medium">Comments (mỗi dòng là một comment) <span
                                        class="text-danger">*</span></label>
                                <textarea class="form-control" id="comment_replies_comments" name="comment_replies_comments"
                                    rows="6" placeholder="good pic&#10;great photo&#10;:)&#10;;)"></textarea>
                                <div class="form-text">Nhập mỗi comment trên một dòng</div>
                            </div>
                        </div>

                        <!-- Web Traffic -->
                        <div id="webtraffic-container" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Country <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="country" name="country" value="US"
                                        placeholder="US or United States">
                                    <div class="form-text">Nhập mã quốc gia (2 chữ cái) hoặc tên đầy đủ</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Device <span class="text-danger">*</span></label>
                                    <select class="form-control fw-semibold" id="device" name="device">
                                        <option value="1">Desktop</option>
                                        <option value="2">Mobile (Android)</option>
                                        <option value="3">Mobile (IOS)</option>
                                        <option value="4">Mixed (Mobile)</option>
                                        <option value="5">Mixed (Mobile & Desktop)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Type of Traffic <span
                                            class="text-danger">*</span></label>
                                    <select class="form-control fw-semibold" id="type_of_traffic" name="type_of_traffic">
                                        <option value="1">Google Keyword</option>
                                        <option value="2">Custom Referrer</option>
                                        <option value="3">Blank Referrer</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3" id="google-keyword-container">
                                    <label class="form-label fw-medium">Google Keyword <span class="text-danger"
                                            id="google-keyword-required">*</span></label>
                                    <input type="text" class="form-control" id="google_keyword" name="google_keyword"
                                        value="" placeholder="test">
                                </div>
                                <div class="col-md-6 mb-3" id="referring-url-container" style="display: none;">
                                    <label class="form-label fw-medium">Referring URL <span class="text-danger"
                                            id="referring-url-required">*</span></label>
                                    <input type="url" class="form-control" id="referring_url" name="referring_url" value=""
                                        placeholder="http://example.com">
                                </div>
                            </div>
                        </div>

                        <!-- Subscriptions -->
                        <div id="subscriptions-container" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="subscription_username"
                                        name="subscription_username" value="" placeholder="username">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Min Posts</label>
                                    <input type="number" class="form-control" id="min_posts" name="min_posts" value="100"
                                        min="0">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Max Posts</label>
                                    <input type="number" class="form-control" id="max_posts" name="max_posts" value="110"
                                        min="0">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Posts (0 = unlimited new posts)</label>
                                    <input type="number" class="form-control" id="posts" name="posts" value="0" min="0">
                                    <div class="form-text">Số lượng bài viết mới sẽ được parse (0 = unlimited)</div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Old Posts</label>
                                    <input type="number" class="form-control" id="old_posts" name="old_posts" value="0"
                                        min="0">
                                    <div class="form-text">Số lượng bài viết cũ sẽ được parse (0 = chỉ bài viết mới)</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Delay (minutes) <span
                                            class="text-danger">*</span></label>
                                    <select class="form-control fw-semibold" id="delay" name="delay">
                                        <option value="0">0</option>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                        <option value="20">20</option>
                                        <option value="30" selected>30</option>
                                        <option value="40">40</option>
                                        <option value="50">50</option>
                                        <option value="60">60</option>
                                        <option value="90">90</option>
                                        <option value="120">120</option>
                                        <option value="150">150</option>
                                        <option value="180">180</option>
                                        <option value="210">210</option>
                                        <option value="240">240</option>
                                        <option value="270">270</option>
                                        <option value="300">300</option>
                                        <option value="360">360</option>
                                        <option value="420">420</option>
                                        <option value="480">480</option>
                                        <option value="540">540</option>
                                        <option value="600">600</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-medium">Expiry (DD/MM/YYYY)</label>
                                    <input type="text" class="form-control" id="expiry" name="expiry" value=""
                                        placeholder="11/11/2022">
                                    <div class="form-text">Định dạng: DD/MM/YYYY (ví dụ: 11/11/2022)</div>
                                </div>
                            </div>
                        </div>

                        <!-- Poll -->
                        <div class="mb-3" id="poll-container" style="display: none;">
                            <label class="form-label fw-medium">Answer Number <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="answer_number" name="answer_number" value=""
                                placeholder="7" min="1">
                        </div>

                        <!-- Invites Groups -->
                        <div class="mb-3" id="groups-container" style="display: none;">
                            <label class="form-label fw-medium">Groups (mỗi dòng là một group) <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" id="groups" name="groups" rows="4"
                                placeholder="group1&#10;group2"></textarea>
                        </div>

                        <!-- Feeling Reaction -->
                        <div class="mb-3" id="reaction-container" style="display: none;">
                            <label class="form-label fw-medium">Chọn Cảm Xúc <span class="text-danger">*</span></label>
                            <select class="form-control fw-semibold" id="reaction" name="reaction" required>
                                <option value="">-- Chọn cảm xúc --</option>
                                <option value="like">Like</option>
                                <option value="care">Thương Thương</option>
                                <option value="love">Love</option>
                                <option value="haha">Haha</option>
                                <option value="wow">Wow</option>
                                <option value="sad">Buồn</option>
                                <option value="angry">Phẫn Nộ</option>
                            </select>
                            <small class="text-muted">Chọn cảm xúc mà bạn muốn tăng cho bài viết</small>
                        </div>

                        <!-- View Livetream Minute -->
                        <div class="mb-3" id="minutelive-container" style="display: none;">
                            <label class="form-label fw-medium">Thời Gian Livestream (phút) <span
                                    class="text-danger">*</span></label>
                            <select class="form-control fw-semibold" id="minutelive" name="minutelive" required>
                                <option value="">-- Chọn thời gian --</option>
                                <option value="15">15 phút</option>
                                <option value="30">30 phút</option>
                                <option value="60">60 phút</option>
                                <option value="90">90 phút</option>
                                <option value="120">120 phút</option>
                                <option value="150">150 phút</option>
                                <option value="180">180 phút</option>
                                <option value="210">210 phút</option>
                                <option value="240">240 phút</option>
                                <option value="270">270 phút</option>
                                <option value="300">300 phút</option>
                            </select>
                            <small class="text-muted">Chọn thời gian livestream mà bạn muốn tăng view</small>
                        </div>

                        <!-- Quantity -->
                        <div class="mb-3" id="quantity-container">
                            <label class="form-label fw-medium">Số Lượng <span class="text-danger"
                                    id="quantity-required">*</span></label>
                            <input type="number" class="form-control" id="quantity" name="quantity" value="1000" min="1"
                                max="10000000" required>
                            <div class="form-text">
                                <span id="quantity-help-text">Tối thiểu: <span id="min-quantity">-</span> - Tối đa: <span
                                        id="max-quantity">-</span></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="order-summary-box p-3">
                                <div class="d-flex align-items-center justify-content-between mb-2" id="price-detail-row"
                                    style="display: none;">
                                    <span class="text-muted fs-6">Giá trị đơn hàng:</span>
                                    <span class="text-muted fs-6"><span id="price">0₫</span></span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="fw-bold fs-5">Tổng tiền cần thanh toán:</span>
                                    <span class="fw-bold fs-4 text-primary"><span id="total-price">0₫</span></span>
                                </div>
                                <div class="mt-2">
                                    <small class="text-muted">Số dư hiện tại: <strong class="text-success"
                                            id="current-balance"
                                            data-original-balance-vnd="{{ $user->balance ?? 0 }}">{{ $displayBalance }}</strong></small>
                                </div>
                            </div>
                        </div>

                        <div class="form-check form-switch form-switch-success mb-2">
                            <input class="form-check-input" type="checkbox" id="schedule" name="schedule">
                            <label class="form-check-label" for="schedule">
                                Đặt lịch chạy. Múi giờ: Asia/Ho_Chi_Minh
                            </label>
                        </div>

                        <div id="schedule-time-container" class="mb-3" style="display: none;">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0 fw-semibold">
                                        <iconify-icon icon="solar:calendar-linear"
                                            class="me-2 text-primary"></iconify-icon>Thời gian đặt lịch chạy
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <!-- Hidden input để submit -->
                                        <input type="hidden" id="schedule-time" name="schedule_time">

                                        <!-- Input để trigger calendar -->
                                        <div class="col-12">
                                            <label class="form-label fw-semibold mb-2">
                                                <iconify-icon icon="solar:clock-circle-linear"
                                                    class="me-1"></iconify-icon>Chọn ngày và giờ
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text">
                                                    <iconify-icon icon="solar:calendar-linear"
                                                        class="text-primary"></iconify-icon>
                                                </span>
                                                <input type="text" class="form-control fw-semibold"
                                                    id="schedule-time-display" placeholder="dd/mm/yyyy HH:mm" readonly
                                                    style="cursor: pointer;">
                                                <button type="button" class="btn btn-outline-primary fw-semibold"
                                                    id="schedule-open-calendar-btn">
                                                    <iconify-icon icon="solar:calendar-linear"
                                                        class="me-1"></iconify-icon>Chọn
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Calendar và Time Picker Popup -->
                                        <div class="col-12" id="calendar-time-picker-popup" style="display: none;">
                                            <div class="card border-primary">
                                                <div class="card-body p-3">
                                                    <div class="custom-datetime-picker">
                                                        <div class="row g-3">
                                                            <!-- Calendar Section -->
                                                            <div class="col-md-7">
                                                                <div class="calendar-picker">
                                                                    <div class="calendar-header">
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-outline-secondary calendar-nav-btn"
                                                                            id="calendar-prev">
                                                                            <iconify-icon icon="solar:alt-arrow-left-linear"
                                                                                class=""></iconify-icon>
                                                                        </button>
                                                                        <div class="calendar-month-year">
                                                                            <select
                                                                                class="form-control form-control-sm fw-semibold"
                                                                                id="calendar-month">
                                                                                <option value="0">Tháng Một</option>
                                                                                <option value="1">Tháng Hai</option>
                                                                                <option value="2">Tháng Ba</option>
                                                                                <option value="3">Tháng Tư</option>
                                                                                <option value="4">Tháng Năm</option>
                                                                                <option value="5">Tháng Sáu</option>
                                                                                <option value="6">Tháng Bảy</option>
                                                                                <option value="7">Tháng Tám</option>
                                                                                <option value="8">Tháng Chín</option>
                                                                                <option value="9">Tháng Mười</option>
                                                                                <option value="10">Tháng Mười Một
                                                                                </option>
                                                                                <option value="11">Tháng Mười Hai
                                                                                </option>
                                                                            </select>
                                                                            <select
                                                                                class="form-control form-control-sm fw-semibold"
                                                                                id="calendar-year"></select>
                                                                        </div>
                                                                        <button type="button"
                                                                            class="btn btn-sm btn-outline-secondary calendar-nav-btn"
                                                                            id="calendar-next">
                                                                            <iconify-icon
                                                                                icon="solar:alt-arrow-right-linear"
                                                                                class=""></iconify-icon>
                                                                        </button>
                                                                    </div>
                                                                    <div class="calendar-weekdays">
                                                                        <div class="calendar-weekday">H</div>
                                                                        <div class="calendar-weekday">B</div>
                                                                        <div class="calendar-weekday">T</div>
                                                                        <div class="calendar-weekday">N</div>
                                                                        <div class="calendar-weekday">S</div>
                                                                        <div class="calendar-weekday">B</div>
                                                                        <div class="calendar-weekday">C</div>
                                                                    </div>
                                                                    <div class="calendar-days" id="calendar-days"></div>
                                                                    <div class="calendar-actions mt-2">
                                                                        <button type="button"
                                                                            class="btn btn-link btn-sm text-danger p-0"
                                                                            id="schedule-clear-btn">
                                                                            <iconify-icon icon="solar:close-circle-linear"
                                                                                class="me-1"></iconify-icon>Xóa
                                                                        </button>
                                                                        <button type="button"
                                                                            class="btn btn-link btn-sm text-primary p-0 ms-auto"
                                                                            id="schedule-today-btn">
                                                                            <iconify-icon icon="solar:calendar-linear"
                                                                                class="me-1"></iconify-icon>Hôm
                                                                            nay
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <div class="col-md-5">
                                                                <div class="time-picker">
                                                                    <label class="form-label fw-semibold mb-2">
                                                                        <iconify-icon icon="solar:clock-circle-linear"
                                                                            class="me-1"></iconify-icon>Chọn giờ
                                                                    </label>
                                                                    <div class="row g-2 mb-3">
                                                                        <div class="col-6">
                                                                            <label
                                                                                class="form-label small text-muted mb-1">Giờ
                                                                                (0-23)</label>
                                                                            <input type="number"
                                                                                class="form-control form-control-sm"
                                                                                id="time-hour-input" min="0" max="23"
                                                                                placeholder="HH" value="">
                                                                        </div>
                                                                        <div class="col-6">
                                                                            <label
                                                                                class="form-label small text-muted mb-1">Phút
                                                                                (0-59)</label>
                                                                            <input type="number"
                                                                                class="form-control form-control-sm"
                                                                                id="time-minute-input" min="0" max="59"
                                                                                placeholder="MM" value="">
                                                                        </div>
                                                                    </div>
                                                                    <div class="time-picker-hours mb-3">
                                                                        <div class="time-picker-label mb-2">Hoặc chọn từ
                                                                            danh sách - Giờ</div>
                                                                        <div class="time-picker-grid" id="time-hours">
                                                                            <!-- Hours will be generated by JS -->
                                                                        </div>
                                                                    </div>
                                                                    <div class="time-picker-minutes mb-3">
                                                                        <div class="time-picker-label mb-2">Hoặc chọn từ
                                                                            danh sách - Phút</div>
                                                                        <div class="time-picker-grid" id="time-minutes">
                                                                            <!-- Minutes will be generated by JS -->
                                                                        </div>
                                                                    </div>
                                                                    <div class="d-flex gap-2">
                                                                        <button type="button"
                                                                            class="btn btn-primary btn-sm fw-semibold flex-fill"
                                                                            id="schedule-confirm-btn">
                                                                            <iconify-icon icon="solar:check-linear"
                                                                                class="me-1"></iconify-icon>Xác nhận
                                                                        </button>
                                                                        <button type="button"
                                                                            class="btn btn-outline-secondary btn-sm fw-semibold"
                                                                            id="schedule-close-calendar-btn">
                                                                            <iconify-icon icon="solar:close-circle-linear"
                                                                                class="me-1"></iconify-icon>Đóng
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="alert alert-info mb-0 py-2">
                                                <div class="d-flex align-items-center">
                                                    <iconify-icon icon="solar:info-circle-linear"
                                                        class="me-2"></iconify-icon>
                                                    <small class="mb-0">Múi giờ: <strong>Asia/Ho_Chi_Minh</strong>
                                                        (GMT+7)</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="dripfeed-container" class="mb-3" style="display: none;">
                            <div class="form-check form-switch form-switch-success">
                                <input class="form-check-input" type="checkbox" id="dripfeed" name="is_dripfeed">
                                <label class="form-check-label fw-medium" for="dripfeed">
                                    Chia nhỏ đơn hàng (Dripfeed)
                                </label>
                            </div>
                            <div id="dripfeed-options" style="display: none;">
                                <fieldset class="mt-2 rounded-3 p-3 bg-light bg-opacity-50">
                                    <div class="mb-3">
                                        <label class="form-label fw-medium">Runs (số lần chạy) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="runs" name="runs" value="1" min="1"
                                            max="100000">
                                        <div class="form-text">Số lần chia nhỏ đơn hàng thành các đơn hàng nhỏ hơn.</div>
                                    </div>
                                    <div>
                                        <label class="form-label fw-medium">Interval (phút) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="interval" name="interval" value="1"
                                            min="1">
                                        <div class="form-text">Thời gian chờ giữa các đơn hàng (tính bằng phút).</div>
                                    </div>
                                </fieldset>
                            </div>
                        </div>

                        <div id="repeat-container" class="mb-3">
                            <div class="form-check form-switch form-switch-success">
                                <input class="form-check-input" type="checkbox" id="repeat" name="is_repeat">
                                <label class="form-check-label fw-medium" for="repeat">
                                    Đặt hàng lặp lại
                                </label>
                            </div>
                            <div id="repeat-options" style="display: none;">
                                <fieldset class="mt-2 rounded-3 p-3 bg-light bg-opacity-50">
                                    <div class="alert alert-warning mb-3 py-2">
                                        <iconify-icon icon="solar:danger-triangle-linear" class="me-2"></iconify-icon>
                                        <small class="mb-0">Tự động đặt lại đơn hàng sau khi đơn hàng này HOÀN THÀNH. Đảm
                                            bảo số dư của bạn đủ cho các đơn hàng sau.</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-medium">Số lượng lặp <span
                                                class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="repeat_count" name="repeat_count"
                                            value="1" min="1" max="1000">
                                        <div class="form-text">Số lần đặt lại đơn hàng sau khi hoàn thành.</div>
                                    </div>
                                    <div>
                                        <label class="form-label fw-medium">Giãn cách (phút) <span
                                                class="text-danger">*</span></label>
                                        <input type="number" class="form-control" id="repeat_interval"
                                            name="repeat_interval" value="0" min="0">
                                        <div class="form-text">Thời gian chờ giữa các lần đặt lại (tính bằng phút).</div>
                                    </div>
                                </fieldset>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg" id="submit-order-btn">
                                <iconify-icon icon="solar:cart-large-linear" class="me-2"></iconify-icon>Đặt Hàng
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

         <div class="col-lg-4">
            <div class="user-info-card-custom user-info-card-simple mb-3">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <iconify-icon icon="solar:user-linear" class="me-2"></iconify-icon>Thông Tin Tài Khoản
                    </h5>
                </div>
                <div class="user-info-body">
                    <!-- User Profile Section -->
                    <div class="user-profile-section">
                        <div class="user-avatar-wrapper">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name ?? ($user->username ?? 'User')) }}"
                                alt="{{ $user->name ?? ($user->username ?? 'User') }}" class="user-avatar">
                            <span class="user-status-indicator"></span>
                        </div>
                        <div class="user-info-content">
                            <h6 class="user-name">
                                {{ $user->name ?? 'Chưa cập nhật' }}
                            </h6>
                            <p class="user-username">
                                <iconify-icon icon="solar:at-linear" class=""></iconify-icon>{{ $user->username ?? 'N/A' }}
                            </p>
                        </div>
                    </div>

                    <!-- Account Stats -->
                    <div class="row g-2 mt-3">
                        <div class="col-6">
                            <div class="d-flex align-items-center p-2 rounded-2 border shadow-none"
                                style="background: #f8fafc; border-color: #e2e8f0 !important;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2 bg-white shadow-sm"
                                    style="width:34px; height:34px; min-width: 34px;">
                                    <iconify-icon icon="solar:wallet-linear" class="fs-5 text-primary"></iconify-icon>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <span class="text-muted d-block text-truncate" style="font-size: 10px;">Số dư</span>
                                    <strong class="text-dark d-block text-truncate" style="font-size: 12px;"
                                        id="user-balance"
                                        data-original-balance-vnd="{{ $user->balance ?? 0 }}">{{ $displayBalance }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="d-flex align-items-center p-2 rounded-2 border shadow-none"
                                style="background: #f8fafc; border-color: #e2e8f0 !important;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2 bg-white shadow-sm"
                                    style="width:34px; height:34px; min-width: 34px;">
                                    <iconify-icon icon="solar:card-transfer-linear"
                                        class="fs-5 text-success"></iconify-icon>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <span class="text-muted d-block text-truncate" style="font-size: 10px;">Tổng nạp</span>
                                    <strong class="text-dark d-block text-truncate" style="font-size: 12px;"
                                        id="total-deposit">{{ $displayTotalDeposit }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="d-flex align-items-center p-2 rounded-2 border shadow-none"
                                style="background: #f8fafc; border-color: #e2e8f0 !important;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2 bg-white shadow-sm"
                                    style="width:34px; height:34px; min-width: 34px;">
                                    <iconify-icon icon="solar:shield-star-linear" class="fs-5 text-warning"></iconify-icon>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <span class="text-muted d-block text-truncate" style="font-size: 10px;">Cấp bậc</span>
                                    <strong class="text-warning d-block text-truncate fw-bold"
                                        style="font-size: 12px;">{{ $displayLevelName }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="d-flex align-items-center p-2 rounded-2 border shadow-none"
                                style="background: #f8fafc; border-color: #e2e8f0 !important;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center me-2 bg-white shadow-sm"
                                    style="width:34px; height:34px; min-width: 34px;">
                                    <iconify-icon icon="solar:calendar-linear" class="fs-5 text-info"></iconify-icon>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <span class="text-muted d-block text-truncate" style="font-size: 10px;">Tháng này</span>
                                    <strong class="text-dark d-block text-truncate"
                                        style="font-size: 12px;">{{ $totalDepositThisMonthDisplay }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="user-action-buttons">
                        <a href="{{ route('client.deposit.index') }}" class="user-action-btn user-action-btn-primary">
                            <iconify-icon icon="solar:card-linear" class=""></iconify-icon>Nạp tiền
                        </a>
                        <a href="{{ route('client.account') }}" class="user-action-btn user-action-btn-secondary">
                            <iconify-icon icon="solar:user-linear" class=""></iconify-icon>Tài khoản
                        </a>
                    </div>

                    <!-- Level Up Progress (if applicable) -->
                    @if ($nextLevel)
                        <div class="user-level-progress">
                            <div class="user-level-progress-header">
                                <span class="user-level-progress-label">
                                    <iconify-icon icon="solar:graph-up-linear" class=""></iconify-icon>Tiến độ lên hạng
                                </span>
                                <span class="user-level-progress-percent">{{ $progressPercent }}%</span>
                            </div>
                            <div class="user-level-progress-bar">
                                <div class="user-level-progress-fill" style="width: {{ $progressPercent }}%"></div>
                            </div>
                            <small class="user-level-progress-text">Cần nạp thêm
                                {{ $displayRemainingAmount }}
                                để lên {{ $nextLevel->display_name }}</small>
                        </div>
                    @endif
                </div>
            </div>

          <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
         
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-light-danger text-danger me-3" style="width:42px;height:42px;">
                        <i class="ti ti-alert-triangle f-22"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-1 text-danger"> Lưu ý quan trọng</h5>
                        <p class="text-muted mb-0 small">Các trường hợp dễ làm đơn hỏng hoặc mất quyền khiếu nại.</p>
                    </div>
                </div>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Sai định dạng link / ID, đặt nhầm máy chủ.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Đè đơn với máy chủ không cho phép trùng đơn.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Đổi cấu trúc link / đổi tên / private khi đơn đang chạy.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-circle-x text-danger mt-1"></i>
                        <span>Tài khoản bị khoá, ẩn công khai hoặc xoá nội dung trong lúc xử lý.</span>
                    </li>
                </ul>
            </div>
        </div>
  <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-light-primary text-primary me-3" style="width:42px;height:42px;">
                        <i class="ti ti-info-circle f-22"></i>
                    </span>
                    <div>
                        <h5 class="card-title mb-1 text-primary">Hướng dẫn sử dụng</h5>
                        <p class="text-muted mb-0 small">Quy tắc an toàn trước khi đặt đơn.</p>
                    </div>
                </div>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Cấm tuyệt đối nội dung vi phạm pháp luật, chính trị, đồi trụy. Vi phạm bị khoá tài khoản và trừ toàn bộ số dư.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Đọc kỹ mô tả máy chủ (giá, min/max, tốc độ, bảo hành) trước khi đặt.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Không mua cùng 1 link ở nhiều hệ thống cùng lúc — chênh số lượng sẽ không được xử lý.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="ti ti-shield-check text-success mt-1"></i>
                        <span>Đơn lỗi → dùng nút "Hỗ trợ" trong lịch sử đơn để tạo ticket nhanh nhất.</span>
                    </li>
                </ul>
            </div>
        </div>

    <!-- Modal: Xác nhận đặt hàng -->
    <div class="order-confirm-modal" id="orderConfirmModal" style="display: none;">
        <div class="order-confirm-overlay"></div>
        <div class="order-confirm-wrapper">
            <div class="order-confirm-container">
                <div class="order-confirm-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="order-confirm-header-icon d-inline-flex align-items-center justify-content-center">
                            <iconify-icon icon="solar:cart-check-linear" class=""></iconify-icon>
                        </span>
                        <div class="d-flex flex-column">
                            <h4 class="order-confirm-title mb-0">Xác nhận đặt hàng</h4>
                            <small class="text-muted">Kiểm tra lại thông tin trước khi xác nhận thanh toán</small>
                        </div>
                    </div>
                    <button type="button" class="order-confirm-close" onclick="closeOrderConfirmModal(); return false;">
                        <iconify-icon icon="solar:close-circle-linear" class=""></iconify-icon>
                    </button>
                </div>

                <div class="order-confirm-body">
                    <div class="order-confirm-layout">
                        <div class="order-confirm-main">
                            <h6 class="order-confirm-section-title">
                                <iconify-icon icon="solar:clipboard-list-linear" class="me-1"></iconify-icon>Thông tin đơn
                                hàng
                            </h6>
                            <div class="order-info-list">
                                <div class="order-info-row">
                                    <div class="order-info-label">
                                        <span class="order-info-icon"><iconify-icon icon="solar:cart-large-linear"
                                                class=""></iconify-icon></span>
                                        <span>Dịch vụ</span>
                                    </div>
                                    <div class="order-info-value" id="confirm-service-name">-</div>
                                </div>
                                <div class="order-info-row">
                                    <div class="order-info-label">
                                        <span class="order-info-icon"><iconify-icon icon="solar:link-linear"
                                                class=""></iconify-icon></span>
                                        <span>Liên kết / UID</span>
                                    </div>
                                    <div class="order-info-value order-info-value-link" id="confirm-link">-</div>
                                </div>
                                <div class="order-info-row">
                                    <div class="order-info-label">
                                        <span class="order-info-icon"><iconify-icon icon="solar:hashtag-linear"
                                                class=""></iconify-icon></span>
                                        <span>Số lượng</span>
                                    </div>
                                    <div class="order-info-value" id="confirm-quantity">-</div>
                                </div>
                                <div class="order-info-row">
                                    <div class="order-info-label">
                                        <span class="order-info-icon"><iconify-icon icon="solar:calendar-linear"
                                                class=""></iconify-icon></span>
                                        <span>Đặt lịch</span>
                                    </div>
                                    <div class="order-info-value" id="confirm-schedule">-</div>
                                </div>
                            </div>
                        </div>

                        <div class="order-confirm-side">
                            <h6 class="order-confirm-section-title mb-2">
                                <iconify-icon icon="solar:card-linear" class="me-1"></iconify-icon>Thông tin thanh toán
                            </h6>
                            <div class="order-price-box">
                                <div class="order-price-item">
                                    <span>Giá trị đơn hàng</span>
                                    <span id="confirm-order-value">0₫</span>
                                </div>
                                <div class="order-price-item order-price-total">
                                    <span>Tổng tiền thanh toán</span>
                                    <span id="confirm-total-price">0₫</span>
                                </div>
                            </div>
                            <p class="order-confirm-hint mb-0">
                                <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>
                                Số tiền sẽ được trừ trực tiếp vào số dư tài khoản sau khi bạn xác nhận đặt hàng.
                            </p>
                        </div>
                    </div>

                    @if ($paymentPinRequired)
                        <div class="order-pin-box">
                            <label for="payment-pin-input" class="order-pin-label mb-1">
                                Mã PIN thanh toán <span class="text-danger">*</span>
                            </label>
                            <div class="input-group order-pin-input-group">
                                <span class="input-group-text">
                                    <iconify-icon icon="solar:lock-linear" class=""></iconify-icon>
                                </span>
                                <input type="password" class="form-control order-pin-input" id="payment-pin-input"
                                    name="payment_pin" placeholder="Nhập mã PIN 6 chữ số" maxlength="6" pattern="[0-9]{6}"
                                    inputmode="numeric" required>
                            </div>
                            <small class="order-pin-hint">
                                <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>
                                Nhập mã PIN 6 chữ số bạn đã thiết lập trong tài khoản để xác nhận thanh toán.
                            </small>
                        </div>
                    @endif
                </div>

                <div class="order-confirm-footer">
                    <button type="button" class="order-confirm-btn order-confirm-btn-cancel"
                        onclick="closeOrderConfirmModal(); return false;">
                        Hủy
                    </button>
                    <button type="button" class="order-confirm-btn order-confirm-btn-submit" id="confirm-order-btn">
                        Xác nhận đặt hàng
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Đang xử lý đơn -->
    <div class="modal fade" id="orderProcessingModal" tabindex="-1" aria-labelledby="orderProcessingModalLabel"
        aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" style="display: none; z-index: 1060;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-body text-center py-5 px-4">
                    <div class="mb-4">
                        <div class="order-processing-spinner">
                            <div class="spinner-ring"></div>
                            <div class="spinner-ring"></div>
                            <div class="spinner-ring"></div>
                            <div class="spinner-ring"></div>
                        </div>
                    </div>
                    <h5 class="modal-title mb-4 fw-bold" id="orderProcessingModalLabel">Đang xử lý đơn</h5>
                    <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mb-0 mx-auto"
                        style="max-width: 500px;">
                        <div class="d-flex align-items-start">
                            <div class="flex-shrink-0 me-3">
                                <iconify-icon icon="solar:danger-triangle-linear" class="f-24 text-warning"></iconify-icon>
                            </div>
                            <div class="flex-grow-1 text-start">
                                <h6 class="mb-2 fw-semibold text-warning">Lưu ý quan trọng</h6>
                                <p class="mb-0 f-13">
                                    Đơn đang xử lý, vui lòng quý khách <strong>không F5 lại trang</strong> hoặc <strong>đóng
                                        tab</strong>, <strong>thoát trình duyệt</strong> tránh mất tiền mà đơn thì không lên
                                    được.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="clientNewOrderConfig" class="d-none" data-currencies='@json($currencies ?? [])'
        data-default-currency='@json($defaultCurrency ?? null)' data-user-balance="{{ $user->balance ?? 0 }}"
        data-selected-currency='@json($selectedCurrency ?? null)' data-route-order="{{ route('client.order') }}"
        data-route-order-data="{{ route('client.order.data') }}"
        data-route-submit="{{ route('api.v2.orders.store') }}" data-verified="{{ session('verified') ? 'true' : 'false' }}"
        data-script-order="{{ asset('frontend/modules/js/order.js') }}?v=2&t={{ time() }}"
        data-script-currency="{{ asset('frontend/modules/js/currency.js') }}?t={{ time() }}"></div>
    <script type="application/json" id="clientOrderPreloadedData">@json($preloadedData)</script>
@endsection

@push('modals')
    <!-- Modal: Lưu ý khi đặt đơn -->
    <div class="modal fade" id="orderNoticeModal" tabindex="-1" aria-labelledby="orderNoticeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-semibold d-flex align-items-center gap-2" id="orderNoticeModalLabel">
                        <span
                            class="order-notice-icon-wrap d-inline-flex align-items-center justify-content-center rounded-circle">
                            <iconify-icon icon="solar:danger-triangle-linear" class=""></iconify-icon>
                        </span>
                        <span>Lưu ý mua hàng</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body order-notice-body">
                    <div class="order-notice-section mb-3">
                        <h6 class="order-notice-title">
                            <iconify-icon icon="solar:shield-keyhole-linear" class="me-2 text-danger"></iconify-icon>
                            Quy định quan trọng — Vui lòng đọc kỹ trước khi sử dụng dịch vụ
                        </h6>
                        <p class="mb-2">
                            Nghiêm cấm tuyệt đối mọi hành vi buff hoặc tạo đơn hàng có nội dung vi phạm pháp luật, liên
                            quan đến chính trị nhạy cảm, đồi trụy, bạo lực, kích động, phân biệt đối xử hoặc bất kỳ
                            nội dung nào bị cấm theo quy định của pháp luật Việt Nam và chính sách hệ thống.
                        </p>
                        <p class="mb-1">Việc cố ý sử dụng hệ thống cho các nội dung trên có thể dẫn đến:</p>
                        <ul class="order-notice-list-two-col">
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-danger">
                                    <iconify-icon icon="solar:danger-triangle-linear" class=""></iconify-icon>
                                </span>
                                <span>Trừ toàn bộ số dư tài khoản mà không cần báo trước.</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-danger">
                                    <iconify-icon icon="solar:danger-triangle-linear" class=""></iconify-icon>
                                </span>
                                <span>Khóa tài khoản vĩnh viễn và cấm mọi hành vi tạo tài khoản mới.</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-danger">
                                    <iconify-icon icon="solar:danger-triangle-linear" class=""></iconify-icon>
                                </span>
                                <span>Chịu trách nhiệm trước pháp luật nếu nội dung mang tính chất nghiêm trọng hoặc
                                    gây hậu quả.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="order-notice-section mb-3">
                        <h6 class="order-notice-title">
                            <iconify-icon icon="solar:danger-linear" class="me-2 text-warning"></iconify-icon>
                            Về việc đặt đơn ở nhiều nơi cùng lúc
                        </h6>
                        <p class="mb-2">
                            Nếu đơn hàng đang được hệ thống xử lý mà bạn vẫn tiếp tục đặt cùng một link ở các hệ thống
                            khác, hoặc đặt nhiều đơn chồng lên nhau cho cùng một nội dung, rất dễ xảy ra tình trạng:
                        </p>
                        <ul class="order-notice-list-two-col">
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-warning">
                                    <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>
                                </span>
                                <span>Số lượng tăng không đều giữa các bên.</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-warning">
                                    <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>
                                </span>
                                <span>Bị hụt, thiếu số lượng so với dự tính.</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-warning">
                                    <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>
                                </span>
                                <span>Khó đối soát vì dữ liệu bị thay đổi liên tục.</span>
                            </li>
                        </ul>
                        <p class="mb-0">
                            Trong những trường hợp này, hệ thống <strong>không chịu trách nhiệm</strong> giải quyết,
                            hoàn tiền hoặc bù số lượng. Vui lòng tránh đặt đơn trùng lặp để đảm bảo hiệu quả tốt nhất.
                        </p>
                    </div>

                    <div class="order-notice-section mb-3">
                        <h6 class="order-notice-title">
                            <iconify-icon icon="solar:info-circle-linear" class="me-2 text-primary"></iconify-icon>
                            Đơn đặt sai thông tin
                        </h6>
                        <p class="mb-0">
                            Đơn đặt sai link, sai ID, sai thông số cấu hình hoặc tự ý chỉnh sửa trong khi hệ thống đang
                            chạy sẽ <strong>không được hoàn tiền</strong> vì lỗi xuất phát từ phía người dùng. Vui lòng
                            kiểm tra kỹ trước khi xác nhận đặt đơn.
                        </p>
                    </div>

                    <div class="order-notice-section mb-0">
                        <h6 class="order-notice-title">
                            <iconify-icon icon="solar:headphones-round-linear" class="me-2 text-success"></iconify-icon>
                            Hỗ trợ khi có lỗi phát sinh
                        </h6>
                        <p class="mb-2">
                            Nếu có lỗi phát sinh từ hệ thống, chúng tôi sẽ kiểm tra và hỗ trợ xử lý. Vui lòng cung cấp
                            đầy đủ:
                        </p>
                        <ul class="order-notice-list-two-col">
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-info">
                                    <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>
                                </span>
                                <span>Link đơn hàng.</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-info">
                                    <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>
                                </span>
                                <span>Bằng chứng lỗi (ảnh chụp màn hình, video nếu có).</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-info">
                                    <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>
                                </span>
                                <span>Thời gian bắt đầu chạy.</span>
                            </li>
                        </ul>
                        <p class="mb-1 fw-semibold">Kênh hỗ trợ chính thức:</p>
                        <ul class="mb-0">
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-success">
                                    <iconify-icon icon="solar:chat-round-linear" class=""></iconify-icon>
                                </span>
                                <span>Nhấn nút <strong>Hỗ trợ</strong> ở góc phải màn hình để gửi yêu cầu nhanh.</span>
                            </li>
                            <li>
                                <span class="order-notice-bullet-icon order-notice-bullet-icon-success">
                                    <iconify-icon icon="solar:phone-calling-linear" class=""></iconify-icon>
                                </span>
                                <span>Truy cập mục <strong>Liên hệ hỗ trợ</strong> để nhận sự trợ giúp từ đội ngũ
                                    admin.</span>
                            </li>
                        </ul>
                        <p class="mt-2 mb-0 text-muted small">
                            Việc tuân thủ đúng quy định sẽ giúp hệ thống hoạt động ổn định, an toàn và hiệu quả cho tất
                            cả người dùng.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <iconify-icon icon="solar:close-circle-linear" class="me-1"></iconify-icon>Đóng
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                        <iconify-icon icon="solar:check-linear" class="me-1"></iconify-icon>Đã hiểu, tiếp tục đặt đơn
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal hiển thị tiến trình đặt nhiều đơn -->
    <div class="modal fade" id="multipleOrdersProgressModal" tabindex="-1"
        aria-labelledby="multipleOrdersProgressModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-semibold" id="multipleOrdersProgressModalLabel">
                        <iconify-icon icon="solar:wheel-linear" class="me-2"></iconify-icon>Tiến trình đặt hàng
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        id="close-progress-modal-btn" style="display: none;"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <span class="text-muted">Tổng số đơn: </span>
                            <strong id="progress-total">0</strong>
                        </div>
                        <div>
                            <span class="text-muted">Đã xử lý: </span>
                            <strong id="progress-completed">0</strong>
                        </div>
                        <div>
                            <span class="text-success">Thành công: </span>
                            <strong id="progress-success" class="text-success">0</strong>
                        </div>
                        <div>
                            <span class="text-danger">Thất bại: </span>
                            <strong id="progress-failed" class="text-danger">0</strong>
                        </div>
                    </div>
                    <div class="progress mb-3" style="height: 25px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                            id="progress-bar" style="width: 0%"></div>
                    </div>
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-sm table-hover">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Liên kết</th>
                                    <th style="width: 120px;" class="text-end">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody id="progress-orders-list">
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                        id="close-progress-modal-footer-btn" style="display: none;">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endpush