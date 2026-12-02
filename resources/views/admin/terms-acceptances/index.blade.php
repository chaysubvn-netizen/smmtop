@extends('admin.layouts.app')

@section('title', 'Thành viên đồng ý điều khoản - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Thành viên đồng ý điều khoản</h4>
                    <p class="text-muted mb-0">Danh sách thành viên đã đồng ý với điều khoản sử dụng</p>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-users f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng thành viên</p>
                            <h5 class="mb-0">{{ $users->total() ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-shield-check f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đã đồng ý</p>
                            <h5 class="mb-0">{{ $users->total() ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-device-desktop f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Trang hiện tại</p>
                            <h5 class="mb-0">{{ $users->currentPage() ?? 1 }}/{{ $users->lastPage() ?? 1 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-list f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Hiển thị</p>
                            <h5 class="mb-0">{{ $users->count() ?? 0 }} / {{ $users->total() ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Users Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list me-2"></i>Danh sách thành viên đã đồng ý
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.terms-acceptances.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-10">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control fw-semibold"
                                    placeholder="Tên, email, username, số điện thoại..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ti ti-search me-1"></i>Tìm kiếm
                                </button>
                            </div>
                        </div>
                        @if(request('search'))
                            <div class="row mt-2">
                                <div class="col-md-12">
                                    <a href="{{ route('admin.terms-acceptances.index') }}" class="btn btn-outline-secondary">
                                        <i class="ti ti-refresh me-2"></i>Reset
                                    </a>
                                </div>
                            </div>
                        @endif
                    </form>

                    <!-- Statistics -->
                    <div class="mb-3">
                        <small class="text-muted">
                            Hiển thị <strong>{{ $users->firstItem() ?? 0 }}</strong> - <strong>{{ $users->lastItem() ?? 0 }}</strong> 
                            trong tổng số <strong>{{ $users->total() }}</strong> thành viên
                        </small>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Họ và tên</th>
                                    <th>Email</th>
                                    <th>Tên đăng nhập</th>
                                    <th>Số điện thoại</th>
                                    <th>IP khi đồng ý</th>
                                    <th>Thiết bị</th>
                                    <th>Lần cuối hoạt động</th>
                                    <th>Thời gian đồng ý</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $user)
                                    <tr>
                                        <td><strong>{{ $user->id }}</strong></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-s bg-light-primary me-2">
                                                    <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                                </div>
                                                <div>
                                                    <strong>{{ $user->name }}</strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="mailto:{{ $user->email }}" class="text-primary">{{ $user->email }}</a>
                                        </td>
                                        <td>
                                            <code class="bg-light px-2 py-1 rounded">{{ $user->username }}</code>
                                        </td>
                                        <td>
                                            @if($user->phone)
                                                {{ $user->phone }}
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($user->termsAcceptances->first())
                                                <span class="badge bg-info">{{ $user->termsAcceptances->first()->ip_address }}</span>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($user->termsAcceptances->first())
                                                <div class="small">
                                                    <div class="mb-1">
                                                        <i class="ti ti-world me-1"></i>
                                                        <strong>Browser:</strong> {{ $user->termsAcceptances->first()->browser ?? 'N/A' }}
                                                    </div>
                                                    <div class="mb-1">
                                                        <i class="ti ti-device-desktop me-1"></i>
                                                        <strong>OS:</strong> {{ $user->termsAcceptances->first()->os ?? 'N/A' }}
                                                    </div>
                                                    <div>
                                                        <i class="ti ti-device-mobile me-1"></i>
                                                        <strong>Device:</strong>
                                                        <span class="badge bg-secondary">
                                                            {{ ucfirst($user->termsAcceptances->first()->device_type ?? 'desktop') }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(isset($lastActivities[$user->id]) && $lastActivities[$user->id]->last_activity_at)
                                                <div class="small">
                                                    <div class="fw-semibold">{{ \Carbon\Carbon::parse($lastActivities[$user->id]->last_activity_at)->format('d/m/Y H:i:s') }}</div>
                                                    <div class="text-muted">{{ \Carbon\Carbon::parse($lastActivities[$user->id]->last_activity_at)->diffForHumans() }}</div>
                                                </div>
                                            @else
                                                <span class="text-muted">Chưa có</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small">
                                                <div class="fw-semibold">{{ $user->terms_accepted_at->format('d/m/Y H:i:s') }}</div>
                                                <div class="text-muted">{{ $user->terms_accepted_at->diffForHumans() }}</div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="ti ti-file-off f-48 mb-3 d-block" style="opacity: 0.3;"></i>
                                                <h5 class="mb-2">Chưa có dữ liệu</h5>
                                                <p class="mb-0">Chưa có thành viên nào đồng ý với điều khoản.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($users->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $users])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

