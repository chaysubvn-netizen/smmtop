@extends('admin.layouts.app')

@section('title', 'Sửa ngân hàng - Admin')

@section('content')
    <script type="application/json" id="bank-code-config">@json($bankCodeConfig ?? [])</script>
    <script type="application/json" id="admin-banks-form-config">@json($adminBanksFormConfig ?? [])</script>
    <script type="application/json" id="bank-icon-urls">@json($bankIconUrls ?? [])</script>
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Sửa ngân hàng</h4>
                    <p class="text-muted mb-0">Cập nhật thông tin ngân hàng</p>
                </div>
                <div>
                    <a href="{{ route('admin.banks.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-2"></i>Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="ti ti-alert-circle me-2"></i>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.banks.update', $bank->id) }}" enctype="multipart/form-data" id="bankForm">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên ngân hàng <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" name="name" 
                                       value="{{ old('name', $bank->name) }}" placeholder="Ví dụ: TP Bank" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            @if (($bank->api_provider ?? '') !== 'acb_direct')
                            <div class="col-md-6 mb-3" x-data="adminSimpleSelect(null, 'bank-code-config')" @@click.outside="close()" :class="{ 'alpine-select-open': open }">
                                <label class="form-label fw-semibold">Ngân hàng (API) <span class="text-danger">*</span></label>
                                <input type="hidden" name="bank_option" :value="selected">
                                <div class="alpine-select">
                                    <button type="button" class="alpine-select-toggle form-control form-select" @@click="toggle()">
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
                                @error('bank_option')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            @else
                                <input type="hidden" name="bank_option" value="acb_direct|ACB">
                            @endif
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Số tài khoản <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" name="account_number" 
                                       value="{{ old('account_number', $bank->account_number) }}" placeholder="Nhập số tài khoản" required>
                                @error('account_number')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên chủ tài khoản <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" name="account_name" 
                                       value="{{ old('account_name', $bank->account_name) }}" placeholder="Nhập tên chủ tài khoản" required>
                                @error('account_name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            @if (($bank->api_provider ?? '') !== 'acb_direct')
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Token API <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" name="api_token" 
                                       value="{{ old('api_token', $bank->api_token) }}" placeholder="Nhập token API" required>
                                @error('api_token')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            @endif
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Icon ngân hàng</label>
                                @if($bank->icon)
                                    <div class="mb-2">
                                        <img src="{{ asset($bank->icon) }}" alt="{{ $bank->name }}" 
                                             class="rounded" style="width: 60px; height: 60px; object-fit: cover;">
                                    </div>
                                @endif
                                <div class="ao-bank-file-wrap">
                                    <input type="file" class="ao-bank-file-input" name="icon" id="bank_icon" accept="image/jpeg,image/png,image/jpg,image/gif,image/svg+xml,image/webp">
                                    <label for="bank_icon" class="ao-bank-file-label">
                                        <iconify-icon icon="solar:gallery-upload-bold" class="ao-bank-file-icon"></iconify-icon>
                                        <span class="ao-bank-file-text" id="bank_icon_name">Đổi ảnh icon mới (tối đa 2MB)</span>
                                    </label>
                                </div>
                                <small class="text-muted">Để trống nếu không muốn thay đổi. PNG, JPG, SVG, WEBP.</small>
                                @error('icon')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                           value="1" {{ old('is_active', $bank->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">
                                        Kích hoạt ngân hàng này
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.banks.index') }}" class="btn btn-secondary fw-semibold">
                                <i class="ti ti-x me-1"></i>Hủy
                            </a>
                            <button type="submit" id="submitBtn" class="btn btn-primary fw-semibold">
                                <i class="ti ti-check me-1"></i>Cập nhật
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection


