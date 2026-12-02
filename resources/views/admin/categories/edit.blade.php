@extends('admin.layouts.app')

@section('title', 'Sửa danh mục - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Sửa danh mục</h4>
                    <p class="text-muted mb-0">Chỉnh sửa thông tin danh mục</p>
                </div>
                <div>
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">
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
                    <form id="categoryForm" method="POST" action="{{ route('admin.categories.update', $category) }}" data-redirect="{{ route('admin.categories.index') }}">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Nền tảng <span class="text-danger">*</span></label>
                                <select class="form-control fw-semibold" name="platform_id" id="platform_id" required>
                                    <option value="">-- Chọn nền tảng --</option>
                                    @foreach($platforms as $platform)
                                        <option value="{{ $platform->id }}" {{ old('platform_id', $category->platform_id) == $platform->id ? 'selected' : '' }}>
                                            {{ $platform->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('platform_id')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" value="{{ old('name', $category->name) }}" placeholder="Ví dụ: Tăng like bài viết" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Thứ tự hiển thị</label>
                                <input type="number" class="form-control" name="order" value="{{ old('order', $category->order) }}" placeholder="0" min="0">
                                @error('order')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Thứ tự hiển thị (số nhỏ hơn sẽ hiển thị trước)</small>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $category->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Kích hoạt danh mục</label>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">
                                        <iconify-icon icon="solar:close-circle-bold" class="me-2"></iconify-icon>Hủy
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

