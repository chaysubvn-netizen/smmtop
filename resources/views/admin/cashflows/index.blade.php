@extends('admin.layouts.app')

@section('title', 'Biến động số dư - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Biến động số dư</h4>
                    <p class="text-muted mb-0">Xem lịch sử biến động số dư của thành viên</p>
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
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-cash f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng giao dịch</p>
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
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-arrow-down f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng nạp</p>
                            <h5 class="mb-0">{{ number_format($stats['total_deposit'] ?? 0, 0, ',', '.') }}₫</h5>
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
                                <i class="ti ti-arrow-up f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng đặt hàng</p>
                            <h5 class="mb-0">{{ number_format($stats['total_order'] ?? 0, 0, ',', '.') }}₫</h5>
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
                                <i class="ti ti-refresh f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng hoàn tiền</p>
                            <h5 class="mb-0">{{ number_format($stats['total_refund'] ?? 0, 0, ',', '.') }}₫</h5>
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
                        <i class="ti ti-list me-2"></i>Danh sách biến động
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.cashflows.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Loại giao dịch</label>
                                <select name="type" class="form-control fw-semibold">
                                    <option value="all" {{ $type == 'all' ? 'selected' : '' }}>Tất cả</option>
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}" {{ $type == $key ? 'selected' : '' }}>{{ $label }}</option>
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
                                    <option value="amount" {{ $sortBy == 'amount' ? 'selected' : '' }}>Số tiền</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold w-100">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Statistics -->
                    <div class="mb-3">
                        <small class="text-muted">
                            Hiển thị <strong>{{ $cashflows->firstItem() ?? 0 }}</strong> - <strong>{{ $cashflows->lastItem() ?? 0 }}</strong> 
                            trong tổng số <strong>{{ $cashflows->total() }}</strong> kết quả
                        </small>
                    </div>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Thành viên</th>
                                    <th class="text-muted small">Loại</th>
                                    <th class="text-muted small">Số tiền</th>
                                    <th class="text-muted small">Số dư trước</th>
                                    <th class="text-muted small">Số dư sau</th>
                                    <th class="text-muted small">Mô tả</th>
                                    <th class="text-muted small">Thời gian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cashflows as $cashflow)
                                    <tr>
                                        <td>
                                            <div>
                                                <span class="fw-semibold">{{ $cashflow->user->username ?? $cashflow->user->name ?? 'N/A' }}</span>
                                                <div class="small text-muted">{{ $cashflow->user->email ?? '' }}</div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $cashflow->type_badge }}">{{ $cashflow->type_text }}</span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold {{ $cashflow->amount >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $cashflow->formatted_amount }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="small">{{ number_format($cashflow->balance_before, 0, ',', '.') }}₫</span>
                                        </td>
                                        <td>
                                            <span class="small fw-semibold">{{ number_format($cashflow->balance_after, 0, ',', '.') }}₫</span>
                                        </td>
                                        <td>
                                            <span class="small">{{ Str::limit($cashflow->description ?? '-', 50) }}</span>
                                        </td>
                                        <td>
                                            <div class="small">{{ $cashflow->created_at->format('Y-m-d H:i:s') }}</div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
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
                    @if($cashflows->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $cashflows])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection


