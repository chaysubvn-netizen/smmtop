@extends('client.layouts.app')

@section('title', $pageTitle ?? 'Cập nhật dịch vụ')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                <div>
                    <h4 class="mb-1">Cập nhật dịch vụ</h4>
                    <p class="text-muted mb-0">Theo dõi các thay đổi về dịch vụ</p>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-lg">
                    <div class="card service-update-stat-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-primary bg-opacity-10 p-2">
                                <iconify-icon icon="solar:restart-linear" class="text-primary fs-4"></iconify-icon>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Tổng cập nhật</p>
                                <h5 class="mb-0 fw-bold">{{ number_format($stats['total'] ?? 0) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg">
                    <div class="card service-update-stat-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-success bg-opacity-10 p-2">
                                <iconify-icon icon="solar:add-circle-linear" class="text-success fs-4"></iconify-icon>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Dịch vụ mới</p>
                                <h5 class="mb-0 fw-bold">{{ number_format($stats['added'] ?? 0) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg">
                    <div class="card service-update-stat-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-info bg-opacity-10 p-2">
                                <iconify-icon icon="solar:pen-2-linear" class="text-info fs-4"></iconify-icon>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Đã cập nhật</p>
                                <h5 class="mb-0 fw-bold">{{ number_format($stats['updated'] ?? 0) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg">
                    <div class="card service-update-stat-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-danger bg-opacity-10 p-2">
                                <iconify-icon icon="solar:trash-bin-trash-linear" class="text-danger fs-4"></iconify-icon>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Đã xóa</p>
                                <h5 class="mb-0 fw-bold">{{ number_format($stats['deleted'] ?? 0) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg">
                    <div class="card service-update-stat-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="rounded-3 bg-warning bg-opacity-10 p-2">
                                <iconify-icon icon="solar:calendar-minimalistic-linear" class="text-warning fs-4"></iconify-icon>
                            </div>
                            <div>
                                <p class="text-muted small mb-0">Hôm nay</p>
                                <h5 class="mb-0 fw-bold">{{ number_format($stats['today'] ?? 0) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card service-update-history-card">
                <div class="card-header py-3">
                    <h5 class="card-title mb-0 d-flex align-items-center">
                        <iconify-icon icon="solar:list-linear" class="text-primary me-2"></iconify-icon>
                        Lịch sử cập nhật
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                        <span class="text-muted small me-1">Lọc:</span>
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <iconify-icon icon="solar:tuning-square-2-linear" class="me-1"></iconify-icon>
                                Loại: <strong>{{ $filterActionLabel }}</strong>
                                </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li>
                                    <a class="dropdown-item {{ $filterAction === '' ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['action' => '', 'per_page' => $filterPerPage])) }}">
                                        <iconify-icon icon="solar:list-linear" class="me-2 text-muted"></iconify-icon>Tất cả
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ $filterAction === 'added' ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['action' => 'added', 'per_page' => $filterPerPage])) }}">
                                        <iconify-icon icon="solar:add-circle-linear" class="me-2 text-success"></iconify-icon>Dịch vụ mới
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ $filterAction === 'updated' ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['action' => 'updated', 'per_page' => $filterPerPage])) }}">
                                        <iconify-icon icon="solar:pen-2-linear" class="me-2 text-info"></iconify-icon>Cập nhật
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ $filterAction === 'deleted' ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['action' => 'deleted', 'per_page' => $filterPerPage])) }}">
                                        <iconify-icon icon="solar:trash-bin-trash-linear" class="me-2 text-danger"></iconify-icon>Xóa dịch vụ
                                    </a>
                                </li>
                            </ul>
                            </div>
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <iconify-icon icon="solar:list-linear" class="me-1"></iconify-icon>
                                Hiển thị: <strong>{{ $filterPerPage }}</strong>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li>
                                    <a class="dropdown-item {{ $filterPerPage === 10 ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['per_page' => 10, 'action' => $filterAction])) }}">10 bản ghi</a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ $filterPerPage === 20 ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['per_page' => 20, 'action' => $filterAction])) }}">20 bản ghi</a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ $filterPerPage === 50 ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['per_page' => 50, 'action' => $filterAction])) }}">50 bản ghi</a>
                                </li>
                                <li>
                                    <a class="dropdown-item {{ $filterPerPage === 100 ? 'active' : '' }}" href="{{ route('client.service-update', array_merge(request()->except('page'), ['per_page' => 100, 'action' => $filterAction])) }}">100 bản ghi</a>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('client.service-update') }}" class="btn btn-outline-secondary">
                            <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Reset
                        </a>
                    </div>

                    <p class="text-muted small mb-3">
                        Hiển thị <strong>{{ $logs->firstItem() ?? 0 }}</strong> – <strong>{{ $logs->lastItem() ?? 0 }}</strong> / <strong>{{ $logs->total() }}</strong> bản ghi
                    </p>

                    <div class="table-responsive rounded overflow-hidden service-update-table-wrap">
                        <table class="table table-hover align-middle mb-0 service-update-table">
                            <thead>
                                <tr>
                                    <th class="py-3">Thời gian</th>
                                    <th class="py-3">Loại</th>
                                    <th class="py-3">Danh mục</th>
                                    <th class="py-3">Dịch vụ</th>
                                    <th class="py-3">Chi tiết thay đổi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    @include('client.service-update.partials.log-row', ['log' => $log])
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5">
                                            <div class="text-muted">
                                                <iconify-icon icon="solar:inbox-linear" class="ti-inbox"></iconify-icon>
                                                <p class="mt-3 mb-0">Chưa có cập nhật nào</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($logs->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $logs])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
