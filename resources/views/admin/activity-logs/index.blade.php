@extends('admin.layouts.app')

@section('title', 'Nhật ký hoạt động - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Nhật ký hoạt động</h4>
                    <p class="text-muted mb-0">Xem lịch sử hoạt động của thành viên</p>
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-activity f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng hoạt động</p>
                            <h5 class="mb-0">{{ $stats['total'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-login f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đăng nhập</p>
                            <h5 class="mb-0">{{ $stats['login'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-user-plus f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đăng ký</p>
                            <h5 class="mb-0">{{ $stats['register'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list me-2"></i>Danh sách hoạt động
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Loại hoạt động</label>
                                <select name="activity_type" class="form-control fw-semibold">
                                    <option value="all" {{ $activityType == 'all' ? 'selected' : '' }}>Tất cả</option>
                                    @foreach($activityTypes as $key => $label)
                                        <option value="{{ $key }}" {{ $activityType == $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control fw-semibold" 
                                       placeholder="Tìm kiếm..." value="{{ $search }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Show</label>
                                <select name="per_page" class="form-control fw-semibold">
                                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                    <option value="15" {{ $perPage == 15 ? 'selected' : '' }}>15</option>
                                    <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Sort by</label>
                                <select name="sort_by" class="form-control fw-semibold">
                                    <option value="created_at" {{ $sortBy == 'created_at' ? 'selected' : '' }}>Thời gian</option>
                                    <option value="activity_type" {{ $sortBy == 'activity_type' ? 'selected' : '' }}>Loại</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold w-100">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Thành viên</th>
                                    <th class="text-muted small">Loại hoạt động</th>
                                    <th class="text-muted small">Mô tả</th>
                                    <th class="text-muted small">IP</th>
                                    <th class="text-muted small">Thiết bị</th>
                                    <th class="text-muted small">Thời gian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>
                                            <div>
                                                <span class="fw-semibold">{{ $log->user->username ?? $log->user->name ?? 'N/A' }}</span>
                                                <div class="small text-muted">{{ $log->user->email ?? '' }}</div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-{{ $log->activity_color }}">
                                                <i class="{{ $log->activity_icon }} me-1"></i>{{ $log->activity_type_label }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="small">{{ $log->description ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-secondary small">{{ $log->ip_address ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-info">
                                                <i class="{{ $log->device_icon }} me-1"></i>{{ $log->device_label }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small">{{ $log->created_at->format('Y-m-d H:i:s') }}</div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                                Showing {{ $perPage }} of 0 Results
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($logs->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $logs])
                        </div>
                    @endif

                    @if($logs->count() > 0)
                        <div class="text-muted small mt-3">
                            Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} of {{ $logs->total() }} Results
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

