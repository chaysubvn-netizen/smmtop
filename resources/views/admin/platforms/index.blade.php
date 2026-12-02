@extends('admin.layouts.app')

@section('title', 'Quản lý nền tảng - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý nền tảng</h4>
                    <p class="text-muted mb-0">
                        @if ($isChildSite)
                            Dữ liệu nền tảng được đồng bộ tự động từ hệ thống mẹ
                        @else
                            Quản lý các nền tảng mạng xã hội trên hệ thống
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if (!$isChildSite)
                        <a href="{{ route('admin.platforms.create') }}" class="btn btn-primary">
                            <iconify-icon icon="solar:add-circle-bold" class="me-2"></iconify-icon>Thêm nền tảng
                        </a>
                    @else
                        <div class="badge bg-light-info text-info p-2 px-3 border border-info border-opacity-25">
                            <iconify-icon icon="solar:refresh-bold" class="me-1"></iconify-icon> Chế độ Đồng bộ hóa
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($isChildSite)
        <div class="alert alert-custom alert-light-primary fade show mb-4 border-0 shadow-sm" role="alert">
            <div class="alert-icon">
                <iconify-icon icon="solar:info-circle-bold" class="fs-2"></iconify-icon>
            </div>
            <div class="alert-text">
                <h5 class="mb-1 text-primary">Thông báo</h5>
                <p class="mb-0 text-dark opacity-75">
                    Hệ thống này đang hoạt động dưới dạng <strong>Child Panel</strong>. Toàn bộ danh mục <strong>Nền tảng</strong>, <strong>Phân loại</strong> và <strong>Dịch vụ</strong> sẽ được <strong>tự động đồng bộ</strong> từ Panel mẹ thông qua hệ thống định kỳ (Cronjob).
                </p>
                <div class="mt-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-10 me-2">
                        <i class="ti ti-lock me-1"></i> Khóa thêm/xóa thủ công
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success border-opacity-10">
                        <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon> Tự động cập nhật giá & mô tả
                    </span>
                </div>
            </div>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <iconify-icon icon="solar:check-circle-bold" class="me-2"></iconify-icon>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-bottom-0 pt-4">
                    <h5 class="card-title mb-0 d-flex align-items-center">
                        <iconify-icon icon="solar:monitor-bold" class="me-2 text-primary fs-3"></iconify-icon>
                        <span>Danh sách nền tảng</span>
                        @if ($isChildSite)
                            <span class="ms-2 badge bg-light-secondary text-muted fw-normal">Đang đồng bộ</span>
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    @if (!$isChildSite)
                        <div class="alert alert-info py-2 mb-4 border-dashed border-info bg-transparent">
                            <iconify-icon icon="solar:info-circle-bold" class="me-2"></iconify-icon>
                            <strong>Mẹo:</strong> Kéo thả các nền tảng để sắp xếp lại thứ tự hiển thị
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover align-middle" data-update-order-url="{{ route('admin.platforms.update-order') }}">
                            <thead class="bg-light">
                                <tr>
                                    @if (!$isChildSite)
                                        <th class="text-muted small" style="width: 40px;"></th>
                                    @endif
                                    <th class="text-muted small ps-4">Nền tảng</th>
                                    <th class="text-muted small">Thông tin</th>
                                    <th class="text-muted small">Thứ tự</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end pe-4">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="platforms-list" class="{{ $isChildSite ? '' : 'sortable' }}">
                                @forelse($platforms as $platform)
                                    <tr data-platform-id="{{ $platform->id }}"
                                        class="platform-row {{ $isChildSite ? '' : 'draggable' }}"
                                        @if(!$isChildSite) draggable="true" @endif>
                                        @if (!$isChildSite)
                                            <td class="drag-handle text-muted text-center">
                                                <iconify-icon icon="solar:reorder-bold" class="drag-handle-icon"></iconify-icon>
                                            </td>
                                        @endif
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="symbol symbol-40px me-3">
                                                    @if ($platform->icon)
                                                        <img src="{{ asset($platform->icon) }}"
                                                            alt="{{ $platform->name }}" class="rounded p-1 bg-light"
                                                            style="width: 36px; height: 36px; object-fit: contain;">
                                                    @else
                                                        <div
                                                            class="avtar avtar-s btn-light-primary rounded d-flex align-items-center justify-content-center">
                                                            <iconify-icon icon="solar:monitor-bold" class="fs-4"></iconify-icon>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div>
                                                    <span class="text-gray-800 fw-bold d-block fs-6">{{ $platform->name }}</span>
                                                    <span class="text-muted fs-7">ID: #{{ $platform->id }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($isChildSite)
                                                <span class="badge bg-light-info text-info border border-info border-opacity-10 px-2">
                                                    <iconify-icon icon="solar:link-bold" class="me-1"></iconify-icon>Từ Panel Mẹ
                                                </span>
                                            @else
                                                <span class="text-muted fs-7">Quản lý thủ công</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-bold text-gray-700">#{{ $platform->order }}</span>
                                        </td>
                                        <td>
                                            @if ($platform->is_active)
                                                <div class="d-flex align-items-center text-success">
                                                    <div class="bg-success rounded-circle me-2" style="width: 6px; height: 6px;"></div>
                                                    <span class="fw-bold">Hoạt động</span>
                                                </div>
                                            @else
                                                <div class="d-flex align-items-center text-danger">
                                                    <div class="bg-danger rounded-circle me-2" style="width: 6px; height: 6px;"></div>
                                                    <span class="fw-bold">Tạm dừng</span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="d-flex gap-2 justify-content-end">
                                                @if (!$isChildSite)
                                                    <a href="{{ route('admin.platforms.edit', $platform) }}"
                                                        class="btn btn-icon btn-light-info btn-sm" title="Chỉnh sửa">
                                                        <i class="ti ti-edit fs-5"></i>
                                                    </a>
                                                @endif
                                                @if (!$isChildSite)
                                                    <button type="button" class="btn btn-icon btn-light-danger btn-sm"
                                                        onclick="deletePlatform({{ $platform->id }})" title="Xóa">
                                                        <iconify-icon icon="solar:trash-bin-2-bold" class="fs-5"></iconify-icon>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-5">
                                            <div class="py-4">
                                                <iconify-icon icon="solar:inbox-bold" class="fs-1 text-muted mb-3 d-block"></iconify-icon>
                                                <p class="mb-0 fw-semibold text-gray-600">Chưa có nền tảng nào</p>
                                                @if (!$isChildSite)
                                                    <a href="{{ route('admin.platforms.create') }}" class="btn btn-primary btn-sm mt-3">
                                                        <iconify-icon icon="solar:add-circle-bold" class="me-1"></iconify-icon>Thêm nền tảng đầu tiên
                                                    </a>
                                                @else
                                                    <span class="text-muted fs-7 mt-2 d-block">Vui lòng chờ tiến trình đồng bộ từ site mẹ.</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

