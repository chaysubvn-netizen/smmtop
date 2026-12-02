@extends('admin.layouts.app')

@section('title', 'Nhập dịch vụ từ API - Admin')

@section('content')
    <script type="application/json" id="import-provider-config">@json($providerConfig)</script>
    <script type="application/json" id="import-platform-config">@json($platformConfig)</script>

    <style>
        @media (max-width: 767px) {
            #importFromApiPage .ao-filter__row--1 {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 12px !important;
                display: flex !important;
            }

            #importFromApiPage .ao-filter__group {
                width: 100% !important;
                max-width: 100% !important;
                flex: none !important;
                display: block !important;
            }

            #importFromApiPage .ao-filter__actions--inline {
                width: 100% !important;
                align-self: flex-start !important;
                margin-top: 5px !important;
                display: block !important;
            }

            #importFromApiPage .ao-filter__actions--inline .ao-btn {
                width: 100% !important;
                justify-content: center !important;
                display: flex !important;
            }

            #importFromApiPage .ao-list-card {
                width: 100% !important;
                max-width: 100% !important;
            }

            /* Phá hàng ngang dồn dọc cho Thanh công cụ dịch vụ trên mobile */
            .ao-list-card__head {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 15px !important;
            }

            .ao-list-card__head .ao-list-card__actions {
                flex-direction: column !important;
                width: 100% !important;
                align-items: stretch !important;
                gap: 8px !important;
            }

            .ao-list-card__head .ao-list-card__actions .input-group {
                max-width: 100% !important;
                width: 100% !important;
            }

            .ao-list-card__head .ao-list-card__actions .ao-btn {
                width: 100% !important;
                justify-content: center !important;
            }
        }
    </style>

    <div id="importFromApiPage" class="ao-page" data-fetch-url="{{ route('admin.services.import-from-api.fetch') }}"
        data-process-url="{{ route('admin.services.import-from-api.process') }}"
        data-index-url="{{ route('admin.services.index') }}">
        <div class="ao-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h1 class="ao-title">Nhập dịch vụ từ API</h1>
                    <p class="ao-desc">Import danh mục và dịch vụ từ nhà cung cấp API</p>
                </div>
                <a href="{{ route('admin.services.index') }}" class="ao-btn ao-btn--secondary">
                    <iconify-icon icon="solar:arrow-left-bold"></iconify-icon> Quay lại
                </a>
            </div>
        </div>

        <div class="ao-list-card">
            <div class="ao-list-card__head">
                <h2 class="ao-list-card__title"><iconify-icon icon="solar:download-bold"></iconify-icon> Chọn nhà cung cấp
                    và nền tảng</h2>
            </div>
            <div class="ao-list-card__body">
                <form id="fetchForm">
                    @csrf
                    <div class="ao-filter ao-filter--services">
                        <div class="ao-filter__row ao-filter__row--1">
                            <div class="ao-filter__group" x-data="adminSimpleSelect(null, 'import-provider-config')"
                                @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="ao-filter__label">Nhà cung cấp <span class="text-danger">*</span></label>
                                <input type="hidden" name="provider_id" :value="selected">
                                <div class="alpine-select ao-filter__select-wrap">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <iconify-icon icon="solar:server-2-bold"
                                            class="alpine-select-icon-svg"></iconify-icon>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold"
                                            class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text"
                                                :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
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
                            <div class="ao-filter__group" x-data="adminSimpleSelect(null, 'import-platform-config')"
                                @click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="ao-filter__label">Nền tảng <span class="text-danger">*</span></label>
                                <input type="hidden" name="platform_id" :value="selected">
                                <div class="alpine-select ao-filter__select-wrap">
                                    <button type="button" class="alpine-select-toggle" @click="toggle()">
                                        <template x-if="selectedOption && selectedOption.icon">
                                            <img :src="selectedOption.icon" alt="" class="alpine-select-icon">
                                        </template>
                                        <template x-if="!selectedOption || !selectedOption.icon">
                                            <iconify-icon icon="solar:monitor-bold"
                                                class="alpine-select-icon-svg"></iconify-icon>
                                        </template>
                                        <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-bold"
                                            class="alpine-select-arrow"></iconify-icon>
                                    </button>
                                    <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                        <div class="alpine-select-search"><input type="text"
                                                :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                        <div class="alpine-select-options">
                                            <template x-for="opt in filteredOptions" :key="opt.value">
                                                <div class="alpine-select-item" @click="selectOption(opt)">
                                                    <img x-show="opt.icon" :src="opt.icon" alt=""
                                                        class="alpine-select-icon">
                                                    <span class="alpine-select-text" x-text="opt.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                                <small class="ao-filter__hint text-muted">Dịch vụ sẽ được lọc theo tên nền tảng</small>
                            </div>
                            <div class="ao-filter__actions ao-filter__actions--inline">
                                <button type="submit" class="ao-btn ao-btn--primary btn-loading">
                                    <iconify-icon icon="solar:magnifer-bold"></iconify-icon> Lấy danh sách dịch vụ
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div id="loadingState" class="ao-list-card mt-4" style="display: none;">
            <div class="ao-list-card__body text-center py-5">
                <div class="spinner-border text-primary mb-3" role="status"><span class="visually-hidden">Loading...</span>
                </div>
                <p class="mb-0 text-muted">Đang tải danh sách dịch vụ...</p>
            </div>
        </div>

        <div id="servicesList" class="ao-list-card mt-4" style="display: none;">
            <div class="ao-list-card__head">
                <h2 class="ao-list-card__title"><iconify-icon icon="solar:list-bold"></iconify-icon> Danh sách dịch vụ</h2>
                <div class="ao-list-card__actions d-flex align-items-center gap-2">
                    <div class="input-group" style="max-width: 260px;">
                        <span class="input-group-text bg-white border border-end-0"
                            style="border-color: #dee2e6 !important;">
                            <iconify-icon icon="solar:magnifer-linear"
                                style="font-size: 16px; color: #64748b;"></iconify-icon>
                        </span>
                        <input type="text" id="serviceSearchInput" class="form-control border border-start-0"
                            placeholder="Tìm tên dịch vụ, ID..."
                            style="border-radius: 0 50px 50px 0; height: 36px !important; border-color: #dee2e6 !important; font-size: 13px; padding-left: 2px;">
                    </div>
                    <button type="button" class="ao-btn ao-btn--primary" id="topImportBtn"
                        onclick="if (document.getElementById('importForm')) document.getElementById('importForm').requestSubmit();"
                        style="height: 36px;">
                        <iconify-icon icon="solar:download-bold"></iconify-icon> Import dịch vụ
                    </button>
                    <button type="button" class="ao-btn ao-btn--outline" onclick="selectAllCategories()">
                        <iconify-icon icon="solar:check-square-bold"></iconify-icon> Chọn tất cả
                    </button>
                    <button type="button" class="ao-btn ao-btn--secondary"
                        onclick="deselectAllCategories(); updateMobileCount();">
                        <iconify-icon icon="solar:close-circle-bold"></iconify-icon> Bỏ chọn tất cả
                    </button>
                </div>
            </div>
            <div class="ao-list-card__body">
                <form id="importForm">
                    @csrf
                    <input type="hidden" name="provider_id" id="import_provider_id">
                    <input type="hidden" name="platform_id" id="import_platform_id">
                    <div id="categoriesContainer"></div>
                    <div class="mt-4 d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.services.index') }}" class="ao-btn ao-btn--secondary"><iconify-icon
                                icon="solar:close-circle-bold"></iconify-icon> Hủy</a>
                        <button type="submit" class="ao-btn ao-btn--primary btn-loading"><iconify-icon
                                icon="solar:download-bold"></iconify-icon> Import dịch vụ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal sửa mô tả dịch vụ (kiểu new-order: overlay + wrapper + container) -->
    <div class="import-desc-modal" id="importDescModal" aria-hidden="true">
        <div class="import-desc-overlay" onclick="closeImportDescModal()"></div>
        <div class="import-desc-wrapper">
            <div class="import-desc-container">
                <div class="import-desc-header">
                    <div class="import-desc-header-inner">
                        <span class="import-desc-header-icon">
                            <iconify-icon icon="solar:document-text-bold"></iconify-icon>
                        </span>
                        <div>
                            <h4 class="import-desc-title mb-0">Sửa mô tả dịch vụ</h4>
                            <small class="text-muted">Chỉnh sửa nội dung mô tả, hỗ trợ HTML</small>
                        </div>
                    </div>
                    <button type="button" class="import-desc-close" onclick="closeImportDescModal()" aria-label="Đóng">
                        <iconify-icon icon="solar:close-circle-bold"></iconify-icon>
                    </button>
                </div>
                <div class="import-desc-body" id="importDescModalBody">
                    <textarea id="importDescEditor" class="form-control" rows="8" placeholder="Nhập mô tả..."></textarea>
                </div>
                <div class="import-desc-footer">
                    <button type="button" class="import-desc-btn import-desc-btn-cancel"
                        onclick="closeImportDescModal()">Đóng</button>
                    <button type="button" class="import-desc-btn import-desc-btn-save" onclick="saveImportDescModal()">
                        <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Lưu
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection