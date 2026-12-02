@extends('admin.layouts.app')

@section('title', 'Bảo hành dịch vụ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Bảo hành dịch vụ</h4>
                    <p class="text-muted mb-0">Quản lý và xem chi tiết các đơn bảo hành</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-refresh f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng đơn bảo hành</p>
                            <h5 class="mb-0">{{ $stats['total'] ?? 0 }}</h5>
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
                                <i class="ti ti-clock f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đang chờ</p>
                            <h5 class="mb-0">{{ $stats['pending'] ?? 0 }}</h5>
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
                                <i class="ti ti-loader f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đang xử lý</p>
                            <h5 class="mb-0">{{ $stats['in_progress'] ?? 0 }}</h5>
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
                                <i class="ti ti-circle-check f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Hoàn thành</p>
                            <h5 class="mb-0">{{ $stats['completed'] ?? 0 }}</h5>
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
                            <div class="avtar avtar-s btn-light-danger">
                                <i class="ti ti-x f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Từ chối</p>
                            <h5 class="mb-0">{{ $stats['rejected'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Refills Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-refresh me-2"></i>Danh sách đơn bảo hành
            </h5>
        </div>
        <div class="card-body">
            <!-- Filters -->
            <form method="GET" action="{{ route('admin.refills.index') }}" class="mb-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-medium">Tìm kiếm</label>
                        <input type="text" name="search" class="form-control fw-semibold" 
                               placeholder="Mã bảo hành, mã đơn, tên/email..." value="{{ $search }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Trạng thái</label>
                        <select name="status" class="form-control fw-semibold">
                            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tất cả</option>
                            <option value="{{ \App\Models\Refill::STATUS_PENDING }}" {{ $status === \App\Models\Refill::STATUS_PENDING ? 'selected' : '' }}>Đang chờ</option>
                            <option value="{{ \App\Models\Refill::STATUS_IN_PROGRESS }}" {{ $status === \App\Models\Refill::STATUS_IN_PROGRESS ? 'selected' : '' }}>Đang xử lý</option>
                            <option value="{{ \App\Models\Refill::STATUS_COMPLETED }}" {{ $status === \App\Models\Refill::STATUS_COMPLETED ? 'selected' : '' }}>Hoàn thành</option>
                            <option value="{{ \App\Models\Refill::STATUS_REJECTED }}" {{ $status === \App\Models\Refill::STATUS_REJECTED ? 'selected' : '' }}>Từ chối</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Hiển thị</label>
                        <select name="per_page" class="form-control fw-semibold">
                            <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20</option>
                            <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary fw-semibold me-2">
                            <i class="ti ti-filter me-1"></i>Lọc
                        </button>
                        <a href="{{ route('admin.refills.index') }}" class="btn btn-secondary fw-semibold">
                            <i class="ti ti-refresh me-1"></i>Reset
                        </a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-borderless">
                    <thead>
                        <tr>
                            <th class="text-muted small">ID</th>
                            <th class="text-muted small">Mã bảo hành</th>
                            <th class="text-muted small">Mã đơn hàng</th>
                            <th class="text-muted small">Thành viên</th>
                            <th class="text-muted small">Dịch vụ</th>
                            <th class="text-muted small">Thời gian tạo</th>
                            <th class="text-muted small">Trạng thái</th>
                            <th class="text-muted small">Cập nhật</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($refills as $refill)
                            @php
                                $badgeColor = $refill->status_badge_color;
                                $displayName = $refill->status_display_name;
                                $platform = $refill->order->service->category->platform ?? null;
                            @endphp
                            <tr>
                                <td><span class="badge bg-light-primary">#{{ $refill->id }}</span></td>
                                <td><span class="badge bg-light-info">#{{ $refill->refill_id }}</span></td>
                                <td><span class="badge bg-light-secondary">#{{ $refill->order->order_id }}</span></td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold small">{{ $refill->user->username ?? '-' }}</span>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $refill->user->name ?? '-' }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if ($platform && $platform->icon)
                                            <img src="{{ asset($platform->icon) }}" alt="{{ $platform->name }}"
                                                class="rounded me-2"
                                                style="width: 24px; height: 24px; object-fit: cover;">
                                        @else
                                            <div class="avtar avtar-xs btn-light-primary me-2">
                                                <i class="ti ti-devices f-10"></i>
                                            </div>
                                        @endif
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold small">ID:
                                                {{ $refill->order->service->service_id ?? '-' }}</span>
                                            <span class="text-muted"
                                                style="font-size: 0.75rem;">{{ $refill->order->service->name ?? '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="small">{{ $refill->created_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-light-{{ $badgeColor }} text-{{ $badgeColor }}">
                                        {{ $displayName }}
                                    </span>
                                </td>
                                <td>
                                    <span class="small text-muted">{{ $refill->updated_at->format('d/m/Y H:i') }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                        Chưa có đơn bảo hành nào
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($refills->hasPages())
                <div class="mt-4">
                    @include('components.pagination', ['paginator' => $refills])
                </div>
            @endif
        </div>
    </div>
@endsection

