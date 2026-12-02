@extends('admin.layouts.app')

@section('title', 'Lịch sử nạp tiền - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Lịch sử nạp tiền</h4>
                    <p class="text-muted mb-0">Quản lý lịch sử nạp tiền của thành viên</p>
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

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-history me-2"></i>Danh sách nạp tiền
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.deposits.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control fw-semibold" 
                                       placeholder="Mã hóa đơn, nội dung, tên/email..." value="{{ $search }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Trạng thái</label>
                                <select name="status" class="form-control fw-semibold">
                                    <option value="">Tất cả</option>
                                    <option value="0" {{ $status === '0' ? 'selected' : '' }}>Chờ xử lý</option>
                                    <option value="1" {{ $status === '1' ? 'selected' : '' }}>Đã nạp</option>
                                    <option value="2" {{ $status === '2' ? 'selected' : '' }}>Hủy</option>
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
                                <a href="{{ route('admin.deposits.index') }}" class="btn btn-secondary fw-semibold">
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
                                    <th class="text-muted small">Mã hóa đơn</th>
                                    <th class="text-muted small">Thành viên</th>
                                    <th class="text-muted small">Ngân hàng</th>
                                    <th class="text-muted small">Số tiền</th>
                                    <th class="text-muted small">Khuyến mãi</th>
                                    <th class="text-muted small">Thực nhận</th>
                                    <th class="text-muted small">Nội dung</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small">Thời gian</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($deposits as $deposit)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $deposit->id }}</span></td>
                                        <td>
                                            <span class="fw-semibold">{{ $deposit->invoice_code }}</span>
                                        </td>
                                        <td>
                                            <div>
                                                <div class="fw-semibold">{{ $deposit->user?->name ?? 'Thành viên không tồn tại' }}</div>
                                                <small class="text-muted">{{ $deposit->user?->email ?? '#' }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            @if($deposit->bank?->api_provider === 'trc20')
                                                <span class="badge bg-light-success text-success fw-bold">
                                                    <i class="ti ti-brand-tether me-1"></i>USDT TRC20 Auto
                                                </span>
                                            @elseif($deposit->cardSource)
                                                <span class="badge bg-light-warning text-warning fw-bold">
                                                    <i class="ti ti-wallet me-1"></i>Binance Pay ({{ $deposit->cardSource->name }})
                                                </span>
                                            @elseif($deposit->bank)
                                                <span class="badge bg-light-info">{{ $deposit->bank->name }}</span>
                                            @else
                                                <span class="badge bg-light-secondary">Thẻ cào / Khác</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-success">{{ number_format($deposit->amount, 0, ',', '.') }}₫</span>
                                        </td>
                                        <td>
                                            @if($deposit->bonus_amount > 0)
                                                <span class="fw-semibold text-success">+{{ number_format($deposit->bonus_amount, 0, ',', '.') }}₫</span>
                                                @if($deposit->bonus_percent > 0)
                                                    <br><small class="text-muted">({{ $deposit->display_bonus_percent }})</small>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-primary">{{ number_format($deposit->effective_received_amount, 0, ',', '.') }}₫</span>
                                        </td>
                                        <td>
                                            <span class="text-muted small">{{ Str::limit($deposit->invoice_content, 30) }}</span>
                                        </td>
                                        <td>
                                            @if($deposit->status == 0)
                                                <span class="badge bg-light-warning">Chờ xử lý</span>
                                            @elseif($deposit->status == 1)
                                                <span class="badge bg-light-success">Đã nạp</span>
                                            @else
                                                <span class="badge bg-light-danger">Hủy</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div>
                                                <div class="small">{{ $deposit->created_at->format('d/m/Y H:i') }}</div>
                                                @if($deposit->expires_at && $deposit->isExpired() && $deposit->isPending())
                                                    <small class="text-danger">Đã hết hạn</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.deposits.show', $deposit->id) }}" 
                                               class="btn btn-sm btn-outline-primary fw-semibold">
                                                <i class="ti ti-eye me-1"></i>Chi tiết
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                                Chưa có giao dịch nạp tiền nào
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($deposits->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $deposits])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

