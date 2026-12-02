@extends('admin.layouts.app')

@section('title', 'Quản lý tiền tệ - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý tiền tệ</h4>
                    <p class="text-muted mb-0">Quản lý các loại tiền tệ và tỷ giá quy đổi</p>
                </div>
                <div>
                    <a href="{{ route('admin.currencies.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>Thêm tiền tệ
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
                        <i class="ti ti-currency-dollar me-2"></i>Danh sách tiền tệ
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.currencies.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control fw-semibold"
                                       placeholder="Tên, mã tiền tệ..." value="{{ $search }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Hiển thị</label>
                                <select name="per_page" class="form-control fw-semibold">
                                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                    <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20</option>
                                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold me-2">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                                <a href="{{ route('admin.currencies.index') }}" class="btn btn-secondary fw-semibold">
                                    <i class="ti ti-refresh me-1"></i>Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">#</th>
                                    <th class="text-muted small">Name</th>
                                    <th class="text-muted small">Code</th>
                                    <th class="text-muted small">Giá so với VND</th>
                                    <th class="text-muted small">Default</th>
                                    <th class="text-muted small">Status</th>
                                    <th class="text-muted small text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($currencies as $currency)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $currency->id }}</span></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-xs btn-light-info me-2">
                                                    <i class="ti ti-currency-dollar f-12"></i>
                                                </div>
                                                <span class="fw-semibold">{{ $currency->name }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-primary">{{ $currency->code }}</span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold">1 {{ $currency->code }} = {{ number_format($currency->rate_to_vnd, 0, ',', '.') }} VND</span>
                                        </td>
                                        <td>
                                            @if($currency->is_default)
                                                <span class="badge bg-light-success text-success">Có</span>
                                            @else
                                                <span class="badge bg-light-secondary text-secondary">Không</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($currency->is_active)
                                                <span class="badge bg-light-success text-success">
                                                    <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Hiển thị
                                                </span>
                                            @else
                                                <span class="badge bg-light-danger text-danger">
                                                    <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Ẩn
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-2 justify-content-end flex-wrap">
                                                <a href="{{ route('admin.currencies.edit', $currency) }}" class="btn btn-outline-info fw-semibold" title="Sửa">
                                                    <i class="ti ti-edit me-1"></i>Sửa
                                                </a>
                                                <button type="button" class="btn btn-outline-danger fw-semibold"
                                                    data-action="delete-currency" data-id="{{ $currency->id }}" title="Xóa">
                                                    <i class="ti ti-trash me-1"></i>Xóa
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox f-48 mb-3 d-block"></i>
                                                <p class="mb-0 fw-semibold">Chưa có tiền tệ nào</p>
                                                <a href="{{ route('admin.currencies.create') }}" class="btn btn-primary mt-3">
                                                    <i class="ti ti-plus me-2"></i>Thêm tiền tệ đầu tiên
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($currencies->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $currencies])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
