@extends('admin.layouts.app')

@section('title', 'Sửa nhà cung cấp - Admin')

@section('content')
    <script type="application/json" id="admin-providers-form-config">@json($adminProvidersFormConfig ?? [])</script>
    <script type="application/json" id="provider-currency-config">@json($currencyConfig)</script>
    <script type="application/json" id="provider-pricing-type-config">@json($pricingTypeConfig)</script>
    <div class="ao-page">
    <div class="ao-header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h1 class="ao-title">Sửa nhà cung cấp</h1>
                <p class="ao-desc">Chỉnh sửa thông tin nhà cung cấp</p>
            </div>
            <a href="{{ route('admin.providers.index') }}" class="ao-btn ao-btn--secondary">
                <iconify-icon icon="solar:arrow-left-bold"></iconify-icon> Quay lại
            </a>
        </div>
    </div>

    <div class="ao-list-card">
        <div class="ao-list-card__body">
            <form id="providerForm" method="POST" action="{{ route('admin.providers.update', $provider) }}" class="ao-provider-form">
                @csrf
                @method('PUT')
                <div class="ao-provider-form__grid">
                    <div class="ao-provider-form__group">
                        <label class="ao-provider-form__label">Tên nhà cung cấp <span class="text-danger">*</span></label>
                        <input type="text" class="ao-provider-form__input" name="name" value="{{ old('name', $provider->name) }}" placeholder="Ví dụ: TuongTacSale" required>
                        @error('name')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                    </div>
                    <div class="ao-provider-form__group">
                        <label class="ao-provider-form__label">Domain API <span class="text-danger">*</span></label>
                        <input type="text" class="ao-provider-form__input" name="domain" value="{{ old('domain', $provider->domain) }}" placeholder="https://tuongtacsale.com/api/v2" required>
                        @error('domain')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        <small class="ao-provider-form__hint">Domain API của nhà cung cấp (ví dụ: https://tuongtacsale.com/api/v2)</small>
                    </div>
                    <div class="ao-provider-form__group">
                        <label class="ao-provider-form__label">API Key <span class="text-danger">*</span></label>
                        <input type="text" class="ao-provider-form__input" name="api_key" value="{{ old('api_key', $provider->api_key) }}" placeholder="dedab********" required>
                        @error('api_key')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        <small class="ao-provider-form__hint">API Key từ nhà cung cấp</small>
                    </div>
                    <div class="ao-provider-form__group" x-data="adminSimpleSelect(null, 'provider-currency-config')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                        <label class="ao-provider-form__label">Loại tiền tệ <span class="text-danger">*</span></label>
                        <input type="hidden" name="currency" :value="selected">
                        <div class="alpine-select ao-provider-form__select">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <iconify-icon icon="solar:dollar-bold" class="alpine-select-icon-svg"></iconify-icon>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                        @error('currency')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                    </div>
                    <div class="ao-provider-form__group" id="exchange_rate_field">
                        <label class="ao-provider-form__label">Tỷ giá quy đổi (1 USD = ? VND) <span class="text-danger" id="exchange_rate_required">*</span></label>
                        <input type="number" class="ao-provider-form__input" name="exchange_rate" id="exchange_rate" value="{{ $exchangeRateValue }}" placeholder="25000" step="0.01" min="0">
                        @error('exchange_rate')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        <small class="ao-provider-form__hint">Tỷ giá quy đổi từ USD sang VND (ví dụ: 25000)</small>
                    </div>
                    <div class="ao-provider-form__group" x-data="adminSimpleSelect(null, 'provider-pricing-type-config')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                        <label class="ao-provider-form__label">Loại tính giá <span class="text-danger">*</span></label>
                        <input type="hidden" name="pricing_type" :value="selected">
                        <div class="alpine-select ao-provider-form__select">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <iconify-icon icon="solar:list-down-bold" class="alpine-select-icon-svg"></iconify-icon>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                        @error('pricing_type')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        <small class="ao-provider-form__hint">Cách nhà cung cấp tính giá: trên 1000 đơn vị hoặc trên 1 đơn vị</small>
                    </div>
                </div>
                <div class="ao-provider-form__group ao-provider-form__group--full">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $provider->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="is_active">Kích hoạt nhà cung cấp</label>
                    </div>
                </div>
                <div class="ao-provider-form__actions">
                    <a href="{{ route('admin.providers.index') }}" class="ao-btn ao-btn--secondary"><iconify-icon icon="solar:close-circle-bold"></iconify-icon> Hủy</a>
                    <button type="submit" class="ao-btn ao-btn--primary btn-loading"><iconify-icon icon="solar:diskette-bold"></iconify-icon> Cập nhật</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

