@extends('admin.layouts.app')

@section('title', 'Thêm danh mục sản phẩm - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Thêm danh mục sản phẩm</h4>
                    <p class="text-muted mb-0">Thêm danh mục sản phẩm mới</p>
                </div>
                <div>
                    <a href="{{ route('admin.product-categories.index') }}" class="btn btn-secondary">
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
                    <form id="categoryForm" method="POST" action="{{ route('admin.product-categories.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" value="{{ old('name') }}" placeholder="Ví dụ: Điện thoại" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Slug</label>
                                <input type="text" class="form-control" name="slug" value="{{ old('slug') }}" placeholder="Tự động tạo từ tên nếu để trống">
                                @error('slug')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Slug sẽ được tạo tự động từ tên nếu để trống</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Icon</label>
                                <input type="file" class="form-control" name="icon" accept="image/*" id="icon">
                                @error('icon')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Icon/logo của danh mục (jpeg, png, jpg, gif, svg, webp, tối đa 2MB)</small>
                                <div class="mt-2 border rounded p-2" id="iconPreview" style="display: none;">
                                    <img id="iconPreviewImg" src="" alt="Preview" style="max-width: 100px; max-height: 100px;" class="img-thumbnail">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Thứ tự hiển thị</label>
                                <input type="number" class="form-control" name="order" value="{{ old('order', 0) }}" placeholder="0" min="0">
                                @error('order')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Thứ tự hiển thị (số nhỏ hơn sẽ hiển thị trước)</small>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Mô tả</label>
                                <textarea class="form-control" name="description" rows="3" placeholder="Mô tả về danh mục này...">{{ old('description') }}</textarea>
                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Kích hoạt danh mục</label>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.product-categories.index') }}" class="btn btn-secondary">
                                        <i class="ti ti-x me-2"></i>Hủy
                                    </a>
                                    <button type="submit" class="btn btn-primary btn-loading">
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

