@extends('admin.layouts.app')

@section('title', 'Sửa Bộ Phận Hỗ Trợ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Sửa Bộ Phận Hỗ Trợ</h4>
                    <p class="text-muted mb-0">Chỉnh sửa thông tin bộ phận hỗ trợ</p>
                </div>
                <div>
                    <a href="{{ route('admin.support-departments.index') }}" class="btn btn-secondary">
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
                    <form id="departmentForm" method="POST" action="{{ route('admin.support-departments.update', $supportDepartment) }}">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên bộ phận <span class="text-danger">*</span></label>
                                <input type="text" class="form-control fw-semibold" name="name" value="{{ old('name', $supportDepartment->name) }}" placeholder="Ví dụ: Hỗ trợ kỹ thuật" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Thứ tự hiển thị</label>
                                <input type="number" class="form-control fw-semibold" name="order" value="{{ old('order', $supportDepartment->order) }}" placeholder="0" min="0">
                                @error('order')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Thứ tự hiển thị (số nhỏ hơn sẽ hiển thị trước)</small>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-semibold">Mô tả</label>
                                <textarea class="form-control fw-semibold" name="description" rows="3" placeholder="Mô tả về bộ phận hỗ trợ">{{ old('description', $supportDepartment->description) }}</textarea>
                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $supportDepartment->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Kích hoạt bộ phận</label>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.support-departments.index') }}" class="btn btn-secondary">
                                        <i class="ti ti-x me-2"></i>Hủy
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="ti ti-device-floppy me-2"></i>Cập nhật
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

