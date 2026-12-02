@extends('admin.layouts.app')

@section('title', 'Quản lý danh mục sản phẩm - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý danh mục sản phẩm</h4>
                    <p class="text-muted mb-0">Quản lý các danh mục sản phẩm</p>
                </div>
                @if(!\App\Models\Site::getCurrentSite()?->isChildSite())
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.product-categories.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>Thêm danh mục
                    </a>
                </div>
                @endif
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

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-folder me-2"></i>Danh sách danh mục sản phẩm
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">ID</th>
                                    <th class="text-muted small">Icon</th>
                                    <th class="text-muted small">Tên danh mục</th>
                                    <th class="text-muted small">Slug</th>
                                    <th class="text-muted small">Số sản phẩm</th>
                                    <th class="text-muted small">Thứ tự</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $category)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $category->id }}</span></td>
                                        <td>
                                            @if($category->icon)
                                                <img src="{{ asset($category->icon) }}" alt="{{ $category->name }}" class="rounded" style="width: 32px; height: 32px; object-fit: cover;">
                                            @else
                                                <div class="avtar avtar-xs btn-light-primary">
                                                    <i class="ti ti-folder f-10"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-semibold">{{ $category->name }}</span>
                                        </td>
                                        <td>
                                            <code class="text-muted small">{{ $category->slug }}</code>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-info">{{ $category->products_count ?? 0 }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-secondary">{{ $category->order }}</span>
                                        </td>
                                        <td>
                                            @if($category->is_active)
                                                <span class="badge bg-light-success text-success">
                                                    <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Hoạt động
                                                </span>
                                            @else
                                                <span class="badge bg-light-danger text-danger">
                                                    <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Tạm dừng
                                                </span>
                                            @endif
                                        </td>
                                         <td class="text-end">
                                             <div class="d-flex gap-2 justify-content-end flex-wrap">
                                                 @if(!\App\Models\Site::getCurrentSite()?->isChildSite())
                                                 <a href="{{ route('admin.product-categories.edit', $category) }}" class="btn btn-outline-info fw-semibold" title="Sửa">
                                                     <i class="ti ti-edit me-1"></i>Sửa
                                                 </a>
                                                 <button type="button" class="btn btn-outline-danger fw-semibold" onclick="deleteCategory({{ $category->id }})" title="Xóa">
                                                     <i class="ti ti-trash me-1"></i>Xóa
                                                 </button>
                                                 @else
                                                 <span class="text-muted small">Chỉ xem</span>
                                                 @endif
                                             </div>
                                         </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox f-48 mb-3 d-block"></i>
                                                 <p class="mb-0 fw-semibold">Chưa có danh mục nào</p>
                                                 @if(!\App\Models\Site::getCurrentSite()?->isChildSite())
                                                 <a href="{{ route('admin.product-categories.create') }}" class="btn btn-primary mt-3">
                                                     <i class="ti ti-plus me-2"></i>Thêm danh mục đầu tiên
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

