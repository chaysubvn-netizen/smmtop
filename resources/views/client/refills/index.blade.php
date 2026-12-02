@extends('client.layouts.app')

@section('title', 'Bảo hành dịch vụ' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <div class="col-12">
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card refills-stat-card border-warning border-opacity-50">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-warning">
                                        <iconify-icon icon="solar:clock-circle-linear" class="f-24"></iconify-icon>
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
                <div class="col-lg-3 col-md-6">
                    <div class="card refills-stat-card border-primary border-opacity-50">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-info">
                                        <iconify-icon icon="solar:restart-linear" class="f-24 spinning-icon"></iconify-icon>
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
                <div class="col-lg-3 col-md-6">
                    <div class="card refills-stat-card border-success border-opacity-50">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-success">
                                        <iconify-icon icon="solar:check-circle-linear" class="f-24"></iconify-icon>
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
                <div class="col-lg-3 col-md-6">
                    <div class="card refills-stat-card border-danger border-opacity-50">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-danger">
                                        <iconify-icon icon="solar:close-circle-linear" class="f-24"></iconify-icon>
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
                        <iconify-icon icon="solar:restart-linear" class="me-2"></iconify-icon>Bảo hành dịch vụ
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('client.refills') }}" id="refillFilterForm" class="mb-4">
                        <input type="hidden" name="status" id="filterStatus" value="{{ $status }}">
                        <input type="hidden" name="per_page" value="{{ $perPage }}">
                        
                        <!-- Status Filter Buttons -->
                        <div class="mb-4">
                            <label class="form-label small fw-medium mb-2">Lọc theo trạng thái</label>
                            <div class="row g-2">
                                @php
                                    $refillIconMap = [
                                        'Tất cả' => 'solar:checklist-linear',
                                        'Đang chờ' => 'solar:clock-circle-linear',
                                        'Đang xử lý' => 'solar:restart-linear',
                                        'Hoàn thành' => 'solar:check-circle-linear',
                                        'Từ chối' => 'solar:close-circle-linear'
                                    ];
                                @endphp
                                @foreach($refillStatusButtons as $btn)
                                    <div class="col-md-3 col-6 mb-2">
                                        <button type="button"
                                                class="btn btn-sm btn-{{ $btn['btn'] }} w-100 px-2 py-1 btnRefillStatus {{ ((string)$status === (string)$btn['key']) || (($btn['key'] === 'all') && ($status === 'all' || $status === '')) ? 'active' : '' }}"
                                                data-status="{{ $btn['value'] }}">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="status-label d-inline-flex align-items-center gap-2">
                                                    <span class="status-icon-wrap">
                                                        <iconify-icon icon="{{ $refillIconMap[$btn['label']] ?? 'solar:list-linear' }}" class="f-18"></iconify-icon>
                                                    </span>
                                                    <span>{{ $btn['label'] }}</span>
                                                </div>
                                                <div>{{ $btn['count'] }}</div>
                                            </div>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        
                        <!-- Other Filters -->
                        <div class="d-flex flex-wrap align-items-end gap-3">
                            <div class="refills-filter-item refills-filter-item--perpage">
                                <label class="form-label small fw-medium">Hiển thị</label>
                                <div class="dropdown refills-dropdown">
                                    <button type="button" class="btn btn-sm btn-light border dropdown-toggle w-100 fw-semibold text-start py-1" data-bs-toggle="dropdown" aria-expanded="false">
                                        {{ $perPageLabel }}
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm py-1">
                                        @foreach($perPageOptions as $val => $label)
                                            <li>
                                                <a class="dropdown-item py-1 small {{ (int)$perPage === (int)$val ? 'active' : '' }}" href="{{ route('client.refills', array_merge($filterBase, ['per_page' => $val])) }}">{{ $label }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                            <div class="refills-filter-item refills-filter-item--reset">
                                <a href="{{ route('client.refills') }}" class="btn btn-sm btn-secondary fw-semibold w-100 py-1">
                                    <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <!-- Statistics -->
                    <div class="mb-3">
                        <small class="text-muted">
                            Hiển thị <strong>{{ $refills->firstItem() ?? 0 }}</strong> - <strong>{{ $refills->lastItem() ?? 0 }}</strong> 
                            trong tổng số <strong>{{ $refills->total() }}</strong> đơn bảo hành
                        </small>
                    </div>

                    <!-- Desktop Card Layout -->
                    <div class="d-none d-lg-block">
                        <div class="row g-3">
                            @forelse($refills as $refill)
                                <div class="col-12">
                                    <div class="card border border-1 hover-shadow-sm transition-all">
                                        <div class="card-body p-3">
                                            <div class="row align-items-center">
                                                <!-- Left: Main Info -->
                                                <div class="col-lg-7">
                                                    <div class="d-flex align-items-start gap-3">
                                                        <div class="flex-shrink-0">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="badge bg-light-primary">#{{ $refill->refill_id }}</span>
                                                            </div>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                                                <span class="badge bg-light-{{ $refill->status_badge }} text-{{ $refill->status_badge }}">
                                                                    {{ $refill->status_label }}
                                                                </span>
                                                                <span class="badge bg-light-secondary">Đơn: #{{ $refill->order->order_id }}</span>
                                                            </div>
                                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                                @if ($refill->platform && $refill->platform->icon)
                                                                    <img src="{{ asset($refill->platform->icon) }}" alt="{{ $refill->platform->name }}"
                                                                        class="rounded refill-platform-icon">
                                                                @endif
                                                                <span class="fw-semibold small">ID: {{ $refill->order->service->service_id ?? '-' }}</span>
                                                                <span class="text-muted small">•</span>
                                                                <span class="text-muted small">{{ Str::limit($refill->order->service->name ?? '-', 40) }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Right: Stats & Actions -->
                                                <div class="col-lg-5">
                                                    <div class="row g-2">
                                                        <div class="col-6">
                                                            <div class="text-muted small mb-1">Tạo lúc</div>
                                                            <div class="fw-semibold small">{{ $refill->created_at->format('d/m/Y H:i') }}</div>
                                                        </div>
                                                        <div class="col-6">
                                                            <div class="text-muted small mb-1">Cập nhật</div>
                                                            <div class="fw-semibold small">{{ $refill->updated_at->format('d/m/Y H:i') }}</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <div class="text-center py-5">
                                        <div class="text-muted">
                                            <iconify-icon icon="solar:archive-linear" class="f-48 mb-3"></iconify-icon>
                                            <p class="mb-0 fw-semibold">Chưa có đơn bảo hành nào</p>
                                        </div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Mobile Card Layout -->
                    <div class="d-lg-none">
                        @forelse($refills as $refill)
                            <div class="card mb-3 border border-1">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <span class="badge bg-light-primary mb-1">#{{ $refill->refill_id }}</span>
                                            <br>
                                            <span class="badge bg-light-secondary">Đơn: #{{ $refill->order->order_id }}</span>
                                        </div>
                                        <span class="badge bg-light-{{ $refill->status_badge }} text-{{ $refill->status_badge }}">
                                            {{ $refill->status_label }}
                                        </span>
                                    </div>
                                    <div class="mb-2">
                                        <div class="d-flex align-items-center">
                                            @if ($refill->platform && $refill->platform->icon)
                                                <img src="{{ asset($refill->platform->icon) }}" alt="{{ $refill->platform->name }}"
                                                    class="rounded me-2"
                                                    style="width: 20px; height: 20px; object-fit: cover;">
                                            @else
                                                <div class="avtar avtar-xs btn-light-primary me-2">
                                                    <iconify-icon icon="solar:devices-linear" class="ti-devices f-10"></iconify-icon>
                                                </div>
                                            @endif
                                            <div class="d-flex flex-column">
                                                <span class="fw-semibold small">ID: {{ $refill->order->service->service_id ?? '-' }}</span>
                                                <span class="text-muted refill-service-name">{{ Str::limit($refill->order->service->name ?? '-', 40) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-muted small">
                                        <div>Tạo: {{ $refill->created_at->format('d/m/Y H:i') }}</div>
                                        <div>Cập nhật: {{ $refill->updated_at->format('d/m/Y H:i') }}</div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5">
                                <div class="text-muted">
                                    <iconify-icon icon="solar:archive-linear" class="f-48 mb-3"></iconify-icon>
                                    <p class="mb-0 fw-semibold">Chưa có đơn bảo hành nào</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Pagination -->
                    @if($refills->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $refills])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

