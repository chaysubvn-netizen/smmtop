@extends('admin.layouts.app')

@section('title', 'Đơn rút tiền hoa hồng - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Đơn rút tiền hoa hồng</h4>
                    <p class="text-muted mb-0">Quản lý các đơn rút tiền hoa hồng từ thành viên</p>
                </div>
                <div>
                    <a href="{{ route('admin.affiliate.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-1"></i>Quay lại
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

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.affiliate.withdrawals') }}">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">ID User</label>
                        <input type="number" name="user_id" class="form-control fw-semibold"
                               value="{{ $userId }}" placeholder="ID User">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Username</label>
                        <input type="text" name="username" class="form-control fw-semibold"
                               value="{{ $username }}" placeholder="Username">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Mã giao dịch</label>
                        <input type="text" name="transaction_id" class="form-control fw-semibold"
                               value="{{ $transactionId }}" placeholder="Mã giao dịch">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Số tài khoản</label>
                        <input type="text" name="account_number" class="form-control fw-semibold"
                               value="{{ $accountNumber }}" placeholder="Số tài khoản">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Lý do</label>
                        <input type="text" name="reason" class="form-control fw-semibold"
                               value="{{ $reason }}" placeholder="Lý do">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Trạng thái</label>
                        <select name="status" class="form-control fw-semibold">
                            <option value="">Tất cả</option>
                            <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Chờ xử lý</option>
                            <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Đã duyệt</option>
                            <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Từ chối</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Từ ngày</label>
                        <input type="date" name="date_from" class="form-control fw-semibold" value="{{ $dateFrom }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-medium">Đến ngày</label>
                        <input type="date" name="date_to" class="form-control fw-semibold" value="{{ $dateTo }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-medium">Hiển thị</label>
                        <select name="per_page" class="form-control fw-semibold" onchange="this.form.submit()">
                            <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                            <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20</option>
                            <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary fw-semibold me-2 w-100">
                            <i class="ti ti-filter me-1"></i>Lọc
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="{{ route('admin.affiliate.withdrawals') }}" class="btn btn-secondary fw-semibold w-100">
                            <i class="ti ti-refresh me-1"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Withdrawals Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-list me-2"></i>Danh sách đơn rút tiền
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="withdrawalsTable" class="table table-hover table-borderless"
                       data-update-url="{{ route('admin.affiliate.withdrawals.update-status', ':id') }}">
                    <thead>
                        <tr>
                            <th class="text-muted small">Mã giao dịch</th>
                            <th class="text-muted small">Thành viên</th>
                            <th class="text-muted small">Số tiền rút</th>
                            <th class="text-muted small">Tài khoản nhận tiền</th>
                            <th class="text-muted small">Trạng thái</th>
                            <th class="text-muted small">Thời gian</th>
                            <th class="text-muted small">Lý do</th>
                            <th class="text-muted small text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($withdrawals as $withdrawal)
                            <tr>
                                <td>
                                    <span class="badge bg-light-primary">{{ $withdrawal->transaction_id }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold small">{{ $withdrawal->user->username ?? '-' }}</span>
                                        <span class="text-muted fs-xs">{{ $withdrawal->user->name ?? '-' }}</span>
                                        <span class="text-muted fs-xs">ID: #{{ $withdrawal->user_id }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-semibold text-success">{{ number_format($withdrawal->amount, 0, ',', '.') }}₫</span>
                                </td>
                                <td>
                                    @if($withdrawal->type === 'bank')
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold small">{{ $withdrawal->bank_name ?? '-' }}</span>
                                            <span class="text-muted fs-xs">{{ $withdrawal->account_number ?? '-' }}</span>
                                            <span class="text-muted fs-xs">{{ $withdrawal->account_name ?? '-' }}</span>
                                        </div>
                                    @else
                                        <span class="badge bg-light-info">Cộng vào số dư</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $withdrawal->status_badge_class }}">{{ $withdrawal->status_text }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column">
                                        <span class="small">{{ $withdrawal->created_at->format('d/m/Y') }}</span>
                                        <span class="text-muted fs-xs">{{ $withdrawal->created_at->format('H:i:s') }}</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-muted small">{{ $withdrawal->reason ?? '-' }}</span>
                                </td>
                                <td class="text-end">
                                    @if($withdrawal->status === 'pending')
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-success"
                                                    data-id="{{ $withdrawal->id }}" data-action="completed">
                                                <i class="ti ti-check"></i> Duyệt
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger"
                                                    data-id="{{ $withdrawal->id }}" data-action="rejected">
                                                <i class="ti ti-x"></i> Từ chối
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="ti ti-inbox f-48"></i>
                                        <p class="mt-2 mb-0">Không có đơn rút tiền nào</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-3">
                @include('components.pagination', ['paginator' => $withdrawals])
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Từ chối đơn rút tiền</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="rejectForm">
                    <div class="modal-body">
                        <input type="hidden" id="reject_withdrawal_id" name="withdrawal_id">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lý do từ chối <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="reason" rows="3" required placeholder="Nhập lý do từ chối..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-danger">Từ chối</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
