@extends('admin.layouts.app')

@section('title', 'Sửa Ngôn Ngữ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Sửa Ngôn Ngữ</h4>
                    <p class="text-muted mb-0">Chỉnh sửa thông tin ngôn ngữ</p>
                </div>
                <div>
                    <a href="{{ route('admin.languages.index') }}" class="btn btn-secondary">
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
                    <form id="editLanguageForm" method="POST" action="{{ route('admin.languages.update', $language) }}" data-redirect-url="{{ route('admin.languages.index') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nhập tên ngôn ngữ <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="{{ old('name', $language->name) }}" placeholder="VD: Tiếng Việt, English, 中文, 日本語" required>
                            <small class="text-muted">Tên ngôn ngữ nên sử dụng ngôn ngữ gốc để người dùng dễ nhận biết</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mã ISO <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="iso_code" value="{{ old('iso_code', $language->iso_code) }}" placeholder="VD: vi, en, zh, ja" maxlength="10" required>
                            <small class="text-muted">
                                Mã ISO 639-1: VD vi, en, zh, ja
                                <a href="https://en.wikipedia.org/wiki/List_of_ISO_639-1_codes" target="_blank">Xem danh sách ISO</a>
                            </small>
                        </div>

                        <hr class="my-4">

                        <h6 class="fw-semibold mb-3">Cấu hình hiển thị</h6>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $language->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="is_active">Hiển thị công khai</label>
                            </div>
                            <small class="text-muted d-block mt-1">Bạn có thể ẩn ngôn ngữ để hoàn thiện bản dịch trước khi công khai</small>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" id="is_default" {{ old('is_default', $language->is_default) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="is_default">Đặt làm ngôn ngữ mặc định</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('admin.languages.index') }}" class="btn btn-secondary">
                                <i class="ti ti-x me-2"></i>Hủy
                            </a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="ti ti-device-floppy me-1"></i><span class="btn-text">Cập nhật</span>
                                <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
