@extends('admin.layouts.app')

@section('title', 'Quản lý danh mục - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý danh mục</h4>
                    <p class="text-muted mb-0">
                        @if ($isChildSite)
                            Danh mục được đồng bộ tự động để đảm bảo tính nhất quán
                        @else
                            Quản lý các danh mục dịch vụ trên hệ thống
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if (!$isChildSite)
                        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
                            <iconify-icon icon="solar:add-circle-bold" class="me-2"></iconify-icon>Thêm danh mục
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
                <iconify-icon icon="solar:widget-4-bold" class="fs-2"></iconify-icon>
            </div>
            <div class="alert-text">
                <h5 class="mb-1 text-primary">Đồng bộ Phân loại</h5>
                <p class="mb-0 text-dark opacity-75">
                    Các <strong>Phân loại (Categories)</strong> được liên kết chặt chẽ với Nền tảng và Dịch vụ từ Panel mẹ. Để
                    đảm bảo hệ thống đặt hàng không bị lỗi, tính năng chỉnh sửa cấu trúc danh mục đã được khóa.
                </p>
                <div class="mt-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary border-opacity-10">
                        <iconify-icon icon="solar:lock-bold" class="me-1"></iconify-icon> Khóa cấu trúc danh mục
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
                        <iconify-icon icon="solar:folder-bold" class="me-2 text-primary fs-3"></iconify-icon>
                        <span>Danh sách danh mục</span>
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-muted small ps-4">Nền tảng</th>
                                    <th class="text-muted small">Tên danh mục</th>
                                    <th class="text-muted small">Thông tin</th>
                                    <th class="text-muted small text-center">Thứ tự</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end pe-4">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $category)
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                @if ($category->platform->icon)
                                                    <img src="{{ asset($category->platform->icon) }}"
                                                        alt="{{ $category->platform->name }}" class="rounded me-2"
                                                        style="width: 24px; height: 24px; object-fit: contain;">
                                                @else
                                                    <div class="avtar avtar-xs btn-light-primary me-2">
                                                        <i class="ti ti-devices fs-6"></i>
                                                    </div>
                                                @endif
                                                <span class="fw-bold text-gray-700 small">{{ $category->platform->name }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-bold fs-6">{{ $category->name }}</span>
                                            <span class="text-muted fs-7 d-block">ID: #{{ $category->id }}</span>
                                        </td>
                                        <td>
                                            @if ($isChildSite)
                                                <span class="badge bg-light-info text-info border border-info border-opacity-10">
                                                    <iconify-icon icon="solar:refresh-bold" class="me-1"></iconify-icon> Tự động
                                                </span>
                                            @else
                                                <span class="text-muted fs-7">Quản lý Admin</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-light-secondary text-dark">#{{ $category->order }}</span>
                                        </td>
                                        <td>
                                            @if ($category->is_active)
                                                <span class="badge bg-light-success text-success px-2 py-1">Hoạt động</span>
                                            @else
                                                <span class="badge bg-light-danger text-danger px-2 py-1">Tạm dừng</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="d-flex gap-2 justify-content-end">
                                                @if (!$isChildSite)
                                                    <a href="{{ route('admin.categories.edit', $category) }}"
                                                        class="btn btn-icon btn-light-info btn-sm" title="Sửa">
                                                        <iconify-icon icon="solar:pen-2-bold" class="fs-5"></iconify-icon>
                                                    </a>
                                                @endif
                                                @if (!$isChildSite)
                                                    <button type="button" class="btn btn-icon btn-light-danger btn-sm"
                                                        onclick="deleteCategory({{ $category->id }})" title="Xóa">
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
                                                <p class="mb-0 fw-semibold text-gray-600">Chưa có danh mục nào</p>
                                                @if (!$isChildSite)
                                                    <a href="{{ route('admin.categories.create') }}"
                                                        class="btn btn-primary btn-sm mt-3">
                                                        <iconify-icon icon="solar:add-circle-bold" class="me-1"></iconify-icon>Thêm danh mục đầu tiên
                                                    </a>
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