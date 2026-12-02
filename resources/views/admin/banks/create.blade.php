@extends('admin.layouts.app')

@section('title', 'Thêm ngân hàng - Admin')

@section('content')
    <script type="application/json" id="bank-code-config">@json($bankCodeConfig ?? [])</script>
    <script type="application/json" id="admin-banks-form-config">@json($adminBanksFormConfig ?? [])</script>
    <script type="application/json" id="bank-icon-urls">@json($bankIconUrls ?? [])</script>
    <div class="ao-page">
        <div class="ao-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h1 class="ao-title">Thêm ngân hàng</h1>
                    <p class="ao-desc">Thêm ngân hàng mới vào hệ thống (Coderent API)</p>
                </div>
                <a href="{{ route('admin.banks.index') }}" class="ao-btn ao-btn--secondary">
                    <iconify-icon icon="solar:arrow-left-bold"></iconify-icon> Quay lại
                </a>
            </div>
        </div>

        <div class="ao-list-card">
            <div class="ao-list-card__body">
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <iconify-icon icon="solar:danger-circle-bold" class="me-2"></iconify-icon>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.banks.store') }}" enctype="multipart/form-data" id="bankForm" class="ao-provider-form">
                    @csrf
                    <div class="ao-provider-form__grid">
                        <div class="ao-provider-form__group">
                            <label class="ao-provider-form__label">Tên ngân hàng <span class="text-danger">*</span></label>
                            <input type="text" class="ao-provider-form__input" name="name" value="{{ old('name') }}" placeholder="Ví dụ: TP Bank" required>
                            @error('name')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        </div>
                        <div class="ao-provider-form__group" x-data="adminSimpleSelect(null, 'bank-code-config')" @@click.outside="close()" :class="{ 'alpine-select-open': open }">
                            <label class="ao-provider-form__label">Ngân hàng (API) <span class="text-danger">*</span></label>
                            <input type="hidden" name="bank_option" :value="selected">
                            <div class="alpine-select ao-provider-form__select">
                                <button type="button" class="alpine-select-toggle" @@click="toggle()">
                                    <span class="alpine-select-icon-wrap" :class="{ 'has-icon': selectedOption && selectedOption.code && (window.BANK_ICON_URLS || {})[selectedOption.code] }">
                                        <img class="alpine-select-icon" alt="" :src="selectedOption && selectedOption.code ? (window.BANK_ICON_URLS || {})[selectedOption.code] || '' : ''" @@error="$el.style.display='none'; $el.parentElement.classList.add('bank-icon-failed')">
                                        <iconify-icon icon="solar:bank-bold" class="alpine-select-icon-svg bank-select-fallback-icon"></iconify-icon>
                                    </span>
                                    <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @@click.stop></div>
                                    <div class="alpine-select-options">
                                        <template x-for="opt in filteredOptions" :key="opt.value">
                                            <div class="alpine-select-item" @@click="selectOption(opt)">
                                                <span class="alpine-select-icon-wrap" :class="{ 'has-icon': opt.code && (window.BANK_ICON_URLS || {})[opt.code] }">
                                                    <img class="alpine-select-icon" alt="" :src="opt.code ? (window.BANK_ICON_URLS || {})[opt.code] || '' : ''" @@error="$el.style.display='none'; $el.parentElement.classList.add('bank-icon-failed')">
                                                    <iconify-icon icon="solar:bank-bold" class="alpine-select-icon-svg bank-select-fallback-icon"></iconify-icon>
                                                </span>
                                                <span class="alpine-select-text" x-text="opt.label"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                            @error('bank_option')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        </div>
                        <div class="ao-provider-form__group">
                            <label class="ao-provider-form__label">Số tài khoản <span class="text-danger">*</span></label>
                            <input type="text" class="ao-provider-form__input" name="account_number" value="{{ old('account_number') }}" placeholder="Nhập số tài khoản" required>
                            @error('account_number')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        </div>
                        <div class="ao-provider-form__group">
                            <label class="ao-provider-form__label">Tên chủ tài khoản <span class="text-danger">*</span></label>
                            <input type="text" class="ao-provider-form__input" name="account_name" value="{{ old('account_name') }}" placeholder="Nhập tên chủ tài khoản" required>
                            @error('account_name')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        </div>
                        <div class="ao-provider-form__group">
                            <label class="ao-provider-form__label">Token API <span class="text-danger">*</span></label>
                            <input type="text" class="ao-provider-form__input" name="api_token" value="{{ old('api_token') }}" placeholder="Nhập token API" required>
                            @error('api_token')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                            <small class="ao-provider-form__hint">Token từ Coderent hoặc API Bank</small>
                        </div>
                        <div class="ao-provider-form__group">
                            <label class="ao-provider-form__label">Icon ngân hàng</label>
                            <div class="ao-bank-file-wrap">
                                <input type="file" class="ao-bank-file-input" name="icon" id="bank_icon" accept="image/jpeg,image/png,image/jpg,image/gif,image/svg+xml">
                                <label for="bank_icon" class="ao-bank-file-label">
                                    <iconify-icon icon="solar:gallery-upload-bold" class="ao-bank-file-icon"></iconify-icon>
                                    <span class="ao-bank-file-text" id="bank_icon_name">Chọn ảnh icon (tối đa 2MB)</span>
                                </label>
                            </div>
                            <small class="ao-provider-form__hint">Để trống nếu không cần. PNG, JPG, SVG.</small>
                            @error('icon')<small class="ao-provider-form__error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <div class="ao-provider-form__group ao-provider-form__group--full">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="is_active">Kích hoạt ngân hàng này</label>
                        </div>
                    </div>
                    <div class="ao-provider-form__actions">
                        <a href="{{ route('admin.banks.index') }}" class="ao-btn ao-btn--secondary"><iconify-icon icon="solar:close-circle-bold"></iconify-icon> Hủy</a>
                        <button type="submit" id="submitBtn" class="ao-btn ao-btn--primary btn-loading"><iconify-icon icon="solar:diskette-bold"></iconify-icon> Thêm ngân hàng</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
