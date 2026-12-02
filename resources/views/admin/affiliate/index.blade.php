@extends('admin.layouts.app')

@section('title', 'Cấu hình Affiliate - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Cấu hình Affiliate</h4>
                    <p class="text-muted mb-0">Quản lý cấu hình hệ thống tiếp thị liên kết</p>
                </div>
                <div>
                    <a href="{{ route('admin.affiliate.withdrawals') }}" class="btn btn-primary">
                        <i class="ti ti-wallet me-1"></i>Đơn rút tiền
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-currency-dollar f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng số tiền đã rút</p>
                            <h5 class="mb-0">{{ number_format($totalWithdrawn, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-calendar f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tiền rút trong tháng {{ $currentMonth }}</p>
                            <h5 class="mb-0">{{ number_format($withdrawnThisMonth, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-calendar f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tiền rút trong tuần</p>
                            <h5 class="mb-0">{{ number_format($withdrawnThisWeek, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-calendar-event f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tiền rút hôm nay</p>
                            <h5 class="mb-0">{{ number_format($withdrawnToday, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Configuration Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-settings me-2"></i>Cấu hình Affiliate
                    </h5>
                </div>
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

                    <form id="affiliateConfigForm" method="POST" action="{{ route('admin.affiliate.config.update') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_enabled" id="is_enabled"
                                           value="1" {{ $config->is_enabled ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_enabled">
                                        Trạng thái (ON) <span class="text-danger">*</span>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">
                                    Hoa hồng nạp tiền (%) <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control fw-semibold" name="deposit_commission_percent"
                                       value="{{ $depositPercent }}"
                                       min="0" max="100" step="0.01" required>
                                <small class="text-muted">Hoa hồng cho các lần nạp tiền tiếp theo (mãi mãi)</small>
                                @error('deposit_commission_percent')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">
                                    Hoa hồng nạp tiền lần đầu (%) <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control fw-semibold" name="first_deposit_commission_percent"
                                       value="{{ $firstDepositPercent }}"
                                       min="0" max="100" step="0.01" required>
                                <small class="text-muted">Hoa hồng cho lần nạp tiền đầu tiên</small>
                                @error('first_deposit_commission_percent')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">
                                    Tối đa hoa hồng lần đầu (VNĐ) <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control fw-semibold" name="first_deposit_max"
                                       value="{{ old('first_deposit_max', $config->first_deposit_max) }}"
                                       min="0" required>
                                <small class="text-muted">Số tiền tối đa hoa hồng cho lần nạp đầu tiên (0 = không giới hạn)</small>
                                @error('first_deposit_max')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">
                                    Số tiền rút tối thiểu (VNĐ) <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control fw-semibold" name="min_withdraw_amount"
                                       value="{{ old('min_withdraw_amount', $config->min_withdraw_amount) }}"
                                       min="0" required>
                                <small class="text-muted">Số tiền tối thiểu để có thể rút</small>
                                @error('min_withdraw_amount')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold">Phương thức rút tiền</label>
                                <div class="row">
                                    @foreach($availableMethods as $index => $method)
                                        <div class="col-md-3 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="withdraw_methods[]"
                                                       id="method_{{ $index }}" value="{{ $method }}"
                                                       {{ in_array($method, $withdrawMethods) ? 'checked' : '' }}>
                                                <label class="form-check-label fw-semibold" for="method_{{ $index }}">
                                                    {{ $method }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <small class="text-muted">Chọn các phương thức rút tiền được phép</small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold">Lưu ý</label>
                                <textarea class="form-control fw-semibold" name="note" rows="3"
                                          placeholder="Lưu ý về hệ thống affiliate...">{{ old('note', $config->note) }}</textarea>
                                @error('note')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="submit" class="btn btn-primary fw-semibold">
                                <i class="ti ti-check me-1"></i>Lưu cấu hình
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
