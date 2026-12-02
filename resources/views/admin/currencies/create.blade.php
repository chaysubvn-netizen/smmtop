@extends('admin.layouts.app')

@section('title', 'Thêm tiền tệ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Thêm tiền tệ</h4>
                    <p class="text-muted mb-0">Thêm loại tiền tệ mới vào hệ thống</p>
                </div>
                <div>
                    <a href="{{ route('admin.currencies.index') }}" class="btn btn-secondary">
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

                    <form method="POST" action="{{ route('admin.currencies.store') }}" id="currencyForm"
                        data-redirect-url="{{ route('admin.currencies.index') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" name="name" id="name"
                                    value="{{ old('name') }}" placeholder="Ví dụ: Đồng, Dollar" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Code <span class="text-danger">*</span></label>
                                <select class="form-control fw-semibold" name="code" id="code" required>
                                    <option value="">-- Chọn mã tiền tệ --</option>
                                    @foreach ($currencyCodes as $code => $name)
                                        <option value="{{ $code }}" data-name="{{ $name }}"
                                            {{ old('code') === $code ? 'selected' : '' }}>
                                            {{ $code }} - {{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('code')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Symbol Left</label>
                                <input type="text" class="form-control fw-semibold" name="symbol_left" id="symbol_left"
                                    value="{{ old('symbol_left') }}" placeholder="Enter Symbol Left" maxlength="10">
                                <small class="text-muted">Ký hiệu bên trái (ví dụ: $, €, £)</small>
                                @error('symbol_left')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Symbol Right</label>
                                <input type="text" class="form-control fw-semibold" name="symbol_right" id="symbol_right"
                                    value="{{ old('symbol_right') }}" placeholder="Enter Symbol Right" maxlength="10">
                                <small class="text-muted">Ký hiệu bên phải (ví dụ: ₫, ¥)</small>
                                @error('symbol_right')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Rate <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control fw-semibold" name="rate_to_vnd"
                                        id="rate_to_vnd" value="{{ old('rate_to_vnd', 1) }}" placeholder="1" step="0.0001"
                                        min="0.0001" required>
                                    <span class="input-group-text">VND</span>
                                </div>
                                <small class="text-muted">Bao nhiêu VND cho 1 đơn vị tiền tệ này</small>
                                @error('rate_to_vnd')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Decimal <span class="text-danger">*</span></label>
                                <input type="number" class="form-control fw-semibold" name="decimal_places"
                                    id="decimal_places" value="{{ old('decimal_places', 0) }}" placeholder="0"
                                    min="0" max="4" required>
                                <small class="text-muted">Số chữ số thập phân (0-4)</small>
                                @error('decimal_places')
                                    <small class="text-danger d-block">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Separator <span class="text-danger">*</span></label>
                                <select class="form-control fw-semibold" name="thousand_separator" id="thousand_separator"
                                    required>
                                    <option value="COMMA"
                                        {{ old('thousand_separator', 'COMMA') === 'COMMA' ? 'selected' : '' }}>Comma (,)
                                    </option>
                                    <option value="DOT" {{ old('thousand_separator') === 'DOT' ? 'selected' : '' }}>Dot
                                        (.)</option>
                                </select>
                                @error('thousand_separator')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Trạng thái</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                                        {{ old('is_active', true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Hiển Thị</label>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tiền tệ mặc định</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_default" id="is_default"
                                        {{ old('is_default') ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_default">Đặt làm mặc định</label>
                                </div>
                                <small class="text-muted">Nếu chọn, tiền tệ này sẽ là mặc định cho người dùng mới</small>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.currencies.index') }}"
                                        class="btn btn-secondary fw-semibold">
                                        <i class="ti ti-x me-2"></i>Hủy
                                    </a>
                                    <button type="submit" class="btn btn-primary fw-semibold">
                                        <i class="ti ti-device-floppy me-2"></i>Lưu
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
