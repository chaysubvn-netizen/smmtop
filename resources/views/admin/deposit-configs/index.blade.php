@extends('admin.layouts.app')

@section('title', 'Cấu hình nạp tiền - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Cấu hình nạp tiền</h4>
                    <p class="text-muted mb-0">Cấu hình hệ thống nạp tiền tự động</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-settings me-2"></i>Cấu hình nạp tiền
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.deposit-configs.update') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold">Template nội dung hóa đơn <span class="text-danger">*</span></label>
                                <textarea class="form-control fw-semibold" name="invoice_content_template" rows="3" 
                                          placeholder="Ví dụ: NAP{random} {date} {time}" required>{{ old('invoice_content_template', $config->invoice_content_template) }}</textarea>
                                <small class="text-muted">
                                    Các placeholder: {random} - số ngẫu nhiên, {date} - ngày tháng, {time} - giờ phút giây
                                </small>
                                @error('invoice_content_template')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Thời gian hết hạn (phút) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control fw-semibold" name="invoice_expire_minutes" 
                                       value="{{ old('invoice_expire_minutes', $config->invoice_expire_minutes) }}" 
                                       min="1" max="1440" required>
                                <small class="text-muted">Thời gian hóa đơn tồn tại (1-1440 phút)</small>
                                @error('invoice_expire_minutes')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Số tiền tối thiểu (₫) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control fw-semibold" name="min_amount" 
                                       value="{{ old('min_amount', $config->min_amount) }}" 
                                       min="1000" required>
                                <small class="text-muted">Số tiền tối thiểu để tạo hóa đơn</small>
                                @error('min_amount')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-semibold">Số tiền tối đa (₫) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control fw-semibold" name="max_amount" 
                                       value="{{ old('max_amount', $config->max_amount) }}" 
                                       min="1000" required>
                                <small class="text-muted">Số tiền tối đa để tạo hóa đơn</small>
                                @error('max_amount')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                           value="1" {{ old('is_active', $config->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">
                                        Kích hoạt cấu hình này
                                    </label>
                                </div>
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
