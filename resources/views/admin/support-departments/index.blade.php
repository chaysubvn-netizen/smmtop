@extends('admin.layouts.app')

@section('title', 'Quản lý Bộ Phận Hỗ Trợ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý Bộ Phận Hỗ Trợ</h4>
                    <p class="text-muted mb-0">Quản lý các bộ phận hỗ trợ</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.support-departments.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>Thêm bộ phận
                    </a>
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

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-building me-2"></i>Danh sách bộ phận hỗ trợ
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">ID</th>
                                    <th class="text-muted small">Tên bộ phận</th>
                                    <th class="text-muted small">Mô tả</th>
                                    <th class="text-muted small">Thứ tự</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($departments as $department)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $department->id }}</span></td>
                                        <td>
                                            <span class="fw-semibold">{{ $department->name }}</span>
                                        </td>
                                        <td>
                                            <span class="text-muted small">{{ Str::limit($department->description, 50) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-secondary">{{ $department->order }}</span>
                                        </td>
                                        <td>
                                            @if($department->is_active)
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
                                                <a href="{{ route('admin.support-departments.edit', $department) }}" class="btn btn-outline-info fw-semibold" title="Sửa">
                                                    <i class="ti ti-edit me-1"></i>Sửa
                                                </a>
                                                <button type="button" class="btn btn-outline-danger fw-semibold" onclick="deleteDepartment({{ $department->id }})" title="Xóa">
                                                    <i class="ti ti-trash me-1"></i>Xóa
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                                Chưa có bộ phận hỗ trợ nào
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

