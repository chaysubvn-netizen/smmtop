@extends('admin.layouts.app')

@section('title', 'Cấu hình ngôn ngữ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Cấu hình ngôn ngữ</h4>
                    <p class="text-muted mb-0">Quản lý các ngôn ngữ trong hệ thống</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addLanguageModal">
                        <i class="ti ti-plus me-2"></i>Thêm ngôn ngữ mới
                    </button>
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

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-world f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng ngôn ngữ</p>
                            <h5 class="mb-0">{{ $stats['total'] }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-check" style="font-size: 24px;"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đang hoạt động</p>
                            <h5 class="mb-0">{{ $stats['active'] }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Languages List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-world me-2"></i>Danh sách ngôn ngữ
                    </h5>
                    <p class="text-muted small mb-0 mt-2">Bạn có thể kéo thả các ngôn ngữ để sắp xếp thứ tự ưu tiên. Nhấp vào biểu tượng <i class="ti ti-grip-vertical"></i> và kéo thả để thay đổi vị trí.</p>
                </div>
                <div class="card-body">
                    <div id="languagesList" class="list-group">
                        @forelse($languages as $language)
                            <div class="list-group-item language-item" data-id="{{ $language->id }}">
                                <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
                                    <div class="d-flex align-items-center gap-2 flex-grow-1 w-100 w-md-auto">
                                        <div class="drag-handle" style="cursor: move;">
                                            <i class="ti ti-grip-vertical fs-4 text-muted"></i>
                                        </div>
                                        <div class="bg-light d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 30px; border-radius: 4px;">
                                            <i class="ti ti-world"></i>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <h6 class="mb-0 fw-semibold">{{ $language->name }}</h6>
                                                @if($language->is_default)
                                                    <span class="badge bg-success">
                                                        <i class="ti ti-star me-1"></i>Mặc định
                                                    </span>
                                                @endif
                                                @if($language->is_active)
                                                    <span class="badge bg-info">Đang hoạt động</span>
                                                @else
                                                    <span class="badge bg-secondary">Ẩn</span>
                                                @endif
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3 text-muted small">
                                                <span>Mã ISO: <strong>{{ $language->iso_code }}</strong></span>
                                                <span class="d-none d-md-inline">URL: <code class="text-break">{{ url('/') }}/{{ $language->iso_code }}</code></span>
                                                <span class="d-md-none">URL: <code class="text-break" style="font-size: 0.75rem;">{{ url('/') }}/{{ $language->iso_code }}</code></span>
                                                <span>Thứ tự: <strong>{{ $language->order }}</strong></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2 flex-wrap flex-shrink-0 w-100 w-md-auto">
                                        <button type="button" class="btn btn-outline-primary btn-sm fw-semibold toggle-status" data-id="{{ $language->id }}" data-active="{{ $language->is_active ? 1 : 0 }}" title="{{ $language->is_active ? 'Ẩn' : 'Hiện' }}">
                                            <i class="ti ti-{{ $language->is_active ? 'eye-off' : 'eye' }} me-1"></i><span class="d-none d-sm-inline">{{ $language->is_active ? 'Ẩn' : 'Hiện' }}</span>
                                        </button>
                                        <a href="{{ route('admin.languages.edit', $language) }}" class="btn btn-outline-info btn-sm fw-semibold" title="Sửa">
                                            <i class="ti ti-edit me-1"></i><span class="d-none d-sm-inline">Sửa</span>
                                        </a>
                                        @if(!$language->is_default)
                                            <button type="button" class="btn btn-outline-danger btn-sm fw-semibold delete-language" data-id="{{ $language->id }}" data-name="{{ $language->name }}" title="Xóa">
                                                <i class="ti ti-trash me-1"></i><span class="d-none d-sm-inline">Xóa</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <div class="text-muted">
                                    <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                    Chưa có ngôn ngữ nào
                                </div>
                                <button type="button" class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addLanguageModal">
                                    <i class="ti ti-plus me-1"></i>Thêm ngôn ngữ mới
                                </button>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="languages-config" class="d-none"
        data-base-url="{{ url('/admin/languages') }}"
        data-update-order-url="{{ route('admin.languages.update-order') }}"></div>

    <!-- Add Language Modal -->
    <div class="modal fade" id="addLanguageModal" tabindex="-1" aria-labelledby="addLanguageModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="avtar avtar-s btn-light-primary me-3">
                            <i class="ti ti-world f-20"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-semibold" id="addLanguageModalLabel">
                                <i class="ti ti-plus me-2"></i>Thêm ngôn ngữ mới
                            </h5>
                            <small class="text-muted">Mở rộng hỗ trợ đa ngôn ngữ cho hệ thống</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addLanguageForm" method="POST" action="{{ route('admin.languages.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Loại</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="translation_type" id="manual" value="manual" checked>
                                <label class="form-check-label fw-semibold" for="manual">
                                    Dịch thủ công
                                </label>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Hướng dẫn sử dụng tính năng đa ngôn ngữ:
                                <a href="https://help.cmsnt.co/danh-muc/huong-dan-su-dung-tinh-nang-da-ngon-ngu-trong-smmpanel2/" target="_blank" class="text-primary">
                                    https://help.cmsnt.co/...
                                </a>
                            </small>
                        </div>

                        <hr class="my-4">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nhập tên ngôn ngữ <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" placeholder="VD: Tiếng Việt, English, 中文, 日本語" required>
                            <small class="text-muted">Tên ngôn ngữ nên sử dụng ngôn ngữ gốc để người dùng dễ nhận biết</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mã ISO <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="iso_code" placeholder="VD: vi, en, zh, ja" maxlength="10" required>
                            <small class="text-muted">
                                Mã ISO 639-1: VD vi, en, zh, ja
                                <a href="https://en.wikipedia.org/wiki/List_of_ISO_639-1_codes" target="_blank">Xem danh sách ISO</a>
                            </small>
                        </div>

                        <hr class="my-4">

                        <h6 class="fw-semibold mb-3">Cấu hình hiển thị</h6>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                                <label class="form-check-label fw-semibold" for="is_active">Hiển thị công khai</label>
                            </div>
                            <small class="text-muted d-block mt-1">Trạng thái: Bạn có thể ẩn ngôn ngữ để hoàn thiện bản dịch trước khi công khai</small>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_default" id="is_default">
                                <label class="form-check-label fw-semibold" for="is_default">Đặt làm ngôn ngữ mặc định</label>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <h6 class="fw-semibold mb-2">Hướng dẫn nhanh</h6>
                            <ul class="mb-0 small">
                                <li>Tên ngôn ngữ nên sử dụng ngôn ngữ gốc để người dùng dễ nhận biết</li>
                                <li>Mã ISO cần chính xác để hỗ trợ tính năng dịch tự động</li>
                                <li>Sau khi thêm, bạn có thể kéo thả để sắp xếp thứ tự ưu tiên</li>
                                <li>Dữ liệu sẽ được lưu trữ an toàn</li>
                            </ul>
                        </div>
                    </div>
                </form>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" form="addLanguageForm" class="btn btn-primary fw-semibold" id="submitBtn">
                        <i class="ti ti-device-floppy me-1"></i><span class="btn-text">Lưu</span>
                        <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
