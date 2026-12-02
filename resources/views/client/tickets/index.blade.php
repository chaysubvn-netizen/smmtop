@extends('client.layouts.app')

@section('title', 'Hỗ Trợ' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <div class="col-12">
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-primary">
                                        <iconify-icon icon="solar:ticket-linear" class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted mb-1">Tổng tickets</p>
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
                                        <iconify-icon icon="solar:clock-circle-linear" class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted mb-1">Đang mở</p>
                                    <h5 class="mb-0">{{ $stats['open'] ?? 0 }}</h5>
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
                                        <iconify-icon icon="solar:refresh-linear" class="f-24"></iconify-icon>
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
                                        <iconify-icon icon="solar:check-circle-linear" class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted mb-1">Đã giải quyết</p>
                                    <h5 class="mb-0">{{ $stats['resolved'] ?? 0 }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters and Tickets Table -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <iconify-icon icon="solar:ticket-linear" class="me-2"></iconify-icon>Lịch sử tickets
                        </h5>
                        <a href="{{ route('client.tickets.create') }}" class="btn btn-primary fw-semibold">
                            <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo ticket mới
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('client.tickets.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">Trạng thái</label>
                                <select name="status" class="form-control fw-semibold">
                                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tất cả</option>
                                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Mở</option>
                                    <option value="in_progress" {{ $status === 'in_progress' ? 'selected' : '' }}>Đang xử lý</option>
                                    <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Đã giải quyết</option>
                                    <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Đã đóng</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">Hiển thị</label>
                                <select name="per_page" class="form-control fw-semibold">
                                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                    <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold w-100">
                                    <iconify-icon icon="solar:filter-linear" class="me-1"></iconify-icon>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Desktop Table -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Mã ticket</th>
                                    <th class="text-muted small">Tiêu đề</th>
                                    <th class="text-muted small">Bộ phận</th>
                                    <th class="text-muted small">Mức độ</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small">Thời gian</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($tickets as $ticket)
                                    <tr>
                                        <td><span class="badge bg-light-primary">{{ $ticket->ticket_number }}</span></td>
                                        <td>
                                            <span class="fw-semibold">{{ Str::limit($ticket->title, 50) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-secondary">{{ $ticket->department->name }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-{{ $ticket->priority_badge_color }} text-{{ $ticket->priority_badge_color }}">
                                                {{ $ticket->priority_display_name }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-{{ $ticket->status_badge_color }} text-{{ $ticket->status_badge_color }}">
                                                {{ $ticket->status_display_name }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small">{{ $ticket->created_at->format('d/m/Y H:i') }}</div>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('client.tickets.show', $ticket) }}" class="btn btn-sm btn-primary fw-semibold">
                                                <iconify-icon icon="solar:eye-linear" class="me-1"></iconify-icon>Xem
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <iconify-icon icon="solar:box-linear" class="fs-1 mb-2"></iconify-icon>
                                                Chưa có ticket nào
                                            </div>
                                            <a href="{{ route('client.tickets.create') }}" class="btn btn-primary mt-3">
                                                <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo ticket mới
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Cards -->
                    <div class="d-md-none">
                        @forelse($tickets as $ticket)
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge bg-light-primary">{{ $ticket->ticket_number }}</span>
                                        <span class="badge bg-light-{{ $ticket->status_badge_color }} text-{{ $ticket->status_badge_color }}">
                                            {{ $ticket->status_display_name }}
                                        </span>
                                    </div>
                                    <h6 class="fw-semibold mb-2">{{ $ticket->title }}</h6>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <span class="badge bg-light-secondary">{{ $ticket->department->name }}</span>
                                        <span class="badge bg-light-{{ $ticket->priority_badge_color }} text-{{ $ticket->priority_badge_color }}">
                                            {{ $ticket->priority_display_name }}
                                        </span>
                                    </div>
                                    <div class="text-muted small mb-2">{{ $ticket->created_at->format('d/m/Y H:i') }}</div>
                                    <a href="{{ route('client.tickets.show', $ticket) }}" class="btn btn-sm btn-primary w-100 fw-semibold">
                                        <iconify-icon icon="solar:eye-linear" class="me-1"></iconify-icon>Xem chi tiết
                                    </a>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4">
                                <div class="text-muted">
                                    <iconify-icon icon="solar:box-linear" class="fs-1 mb-2"></iconify-icon>
                                    Chưa có ticket nào
                                </div>
                                <a href="{{ route('client.tickets.create') }}" class="btn btn-primary mt-3">
                                    <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo ticket mới
                                </a>
                            </div>
                        @endforelse
                    </div>

                    @if($tickets->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $tickets])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

