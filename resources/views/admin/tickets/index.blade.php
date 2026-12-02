@extends('admin.layouts.app')

@section('title', 'Quản Lý Tickets - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản Lý Tickets</h4>
                    <p class="text-muted mb-0">Quản lý và xử lý các ticket hỗ trợ</p>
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-ticket f-24"></i>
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
                                <i class="ti ti-clock f-24"></i>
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
                            <p class="text-muted mb-1">Đã giải quyết</p>
                            <h5 class="mb-0">{{ $stats['resolved'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Tickets Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list me-2"></i>Danh sách tickets
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.tickets.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Trạng thái</label>
                                <select name="status" class="form-control fw-semibold">
                                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Tất cả</option>
                                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Mở</option>
                                    <option value="in_progress" {{ $status === 'in_progress' ? 'selected' : '' }}>Đang xử lý</option>
                                    <option value="resolved" {{ $status === 'resolved' ? 'selected' : '' }}>Đã giải quyết</option>
                                    <option value="closed" {{ $status === 'closed' ? 'selected' : '' }}>Đã đóng</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Mức độ</label>
                                <select name="priority" class="form-control fw-semibold">
                                    <option value="all" {{ $priority === 'all' ? 'selected' : '' }}>Tất cả</option>
                                    <option value="low" {{ $priority === 'low' ? 'selected' : '' }}>Thấp</option>
                                    <option value="normal" {{ $priority === 'normal' ? 'selected' : '' }}>Bình thường</option>
                                    <option value="high" {{ $priority === 'high' ? 'selected' : '' }}>Cao</option>
                                    <option value="urgent" {{ $priority === 'urgent' ? 'selected' : '' }}>Khẩn cấp</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Bộ phận</label>
                                <select name="department_id" class="form-control fw-semibold">
                                    <option value="">Tất cả</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" {{ $departmentId == $dept->id ? 'selected' : '' }}>
                                            {{ $dept->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control fw-semibold" 
                                       placeholder="Mã ticket, tiêu đề, email..." value="{{ $search }}">
                            </div>
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary fw-semibold">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                                <a href="{{ route('admin.tickets.index') }}" class="btn btn-secondary fw-semibold">
                                    <i class="ti ti-refresh me-1"></i>Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Mã ticket</th>
                                    <th class="text-muted small">Người tạo</th>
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
                                            <div class="d-flex flex-column">
                                                <span class="fw-semibold small">{{ $ticket->name }}</span>
                                                <span class="text-muted" style="font-size: 0.75rem;">{{ $ticket->email }}</span>
                                                @if($ticket->user)
                                                    <span class="text-muted" style="font-size: 0.75rem;">User: {{ $ticket->user->username }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-semibold small">{{ Str::limit($ticket->title, 50) }}</span>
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
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-sm btn-primary fw-semibold">
                                                    <i class="ti ti-eye me-1"></i>Xem
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger fw-semibold delete-ticket-btn" 
                                                        data-ticket-id="{{ $ticket->id }}" 
                                                        data-ticket-number="{{ $ticket->ticket_number }}">
                                                    <i class="ti ti-trash me-1"></i>Xóa
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                                Chưa có ticket nào
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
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

