@extends('admin.layouts.app')

@section('title', 'Sửa nền tảng - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Sửa nền tảng</h4>
                    <p class="text-muted mb-0">Chỉnh sửa thông tin nền tảng</p>
                </div>
                <div>
                    <a href="{{ route('admin.platforms.index') }}" class="btn btn-secondary">
                        <iconify-icon icon="solar:arrow-left-bold" class="me-2"></iconify-icon>Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form id="platformForm" method="POST" action="{{ route('admin.platforms.update', $platform) }}" enctype="multipart/form-data" data-redirect="{{ route('admin.platforms.index') }}">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên nền tảng <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" value="{{ old('name', $platform->name) }}" placeholder="Ví dụ: Facebook" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Icon</label>
                                @if($platform->icon)
                                    <div class="mb-2">
                                        <img src="{{ asset($platform->icon) }}" alt="{{ $platform->name }}" class="rounded" style="width: 64px; height: 64px; object-fit: cover;">
                                        <small class="text-muted d-block">Icon hiện tại</small>
                                    </div>
                                @endif
                                <input type="file" class="form-control" name="icon" accept="image/*" id="icon">
                                @error('icon')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Icon/logo của nền tảng (jpeg, png, jpg, gif, svg, webp, tối đa 2MB)</small>
                                <div class="mt-2 border rounded p-2" id="iconPreview" style="display: none;">
                                    <img id="iconPreviewImg" src="" alt="Preview" style="max-width: 100px; max-height: 100px;" class="img-thumbnail">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Thứ tự hiển thị</label>
                                <input type="number" class="form-control" name="order" value="{{ old('order', $platform->order) }}" placeholder="0" min="0">
                                @error('order')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Thứ tự hiển thị (số nhỏ hơn sẽ hiển thị trước)</small>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $platform->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Kích hoạt nền tảng</label>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.platforms.index') }}" class="btn btn-secondary">
                                        <i class="ti ti-x me-2"></i>Hủy
                                    </a>
                                    <button type="submit" class="btn btn-primary btn-loading">
                                        <iconify-icon icon="solar:diskette-bold" class="me-2"></iconify-icon>Cập nhật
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

