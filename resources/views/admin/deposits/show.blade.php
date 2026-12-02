@extends('admin.layouts.app')

@section('title', 'Chi tiết nạp tiền - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Chi tiết nạp tiền</h4>
                    <p class="text-muted mb-0">Thông tin chi tiết giao dịch nạp tiền</p>
                </div>
                <div>
                    <a href="/admin/deposits/cards" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-2"></i>Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-info-circle me-2"></i>Thông tin giao dịch
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted small" style="width: 40%;">Mã hóa đơn:</td>
                            <td class="fw-semibold">{{ $deposit->invoice_code }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Trạng thái:</td>
                            <td>
                                @if($deposit->status == 0)
                                    <span class="badge bg-light-warning">Chờ xử lý</span>
                                @elseif($deposit->status == 1)
                                    <span class="badge bg-light-success">Đã nạp</span>
                                @else
                                    <span class="badge bg-light-danger">Hủy</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Số tiền:</td>
                            <td class="fw-semibold text-success">{{ number_format($deposit->amount, 0, ',', '.') }}₫</td>
                        </tr>
                        @if($deposit->bonus_amount > 0)
                            <tr>
                                <td class="text-muted small">Khuyến mãi:</td>
                                <td>
                                    <span
                                        class="fw-semibold text-success">+{{ number_format($deposit->bonus_amount, 0, ',', '.') }}₫</span>
                                    @if($deposit->bonus_percent > 0)
                                        <small class="text-muted ms-2">({{ $deposit->display_bonus_percent }})</small>
                                    @endif
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td class="text-muted small">Thực nhận:</td>
                            <td>
                                <span
                                    class="fw-semibold text-primary">{{ number_format($deposit->effective_received_amount, 0, ',', '.') }}₫</span>
                                @if($deposit->status != 1)
                                    <small class="text-muted ms-2">(sau khi xác nhận)</small>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Nội dung:</td>
                            <td class="fw-semibold">{{ $deposit->invoice_content }}</td>
                        </tr>
                        @if($deposit->bank?->api_provider === 'trc20')
                            <tr>
                                <td class="text-muted small">Phương thức nạp:</td>
                                <td>
                                    <span class="badge bg-light-success text-success fw-bold">
                                        <i class="ti ti-brand-tether me-1"></i>USDT TRC20 Auto
                                    </span>
                                </td>
                            </tr>
                            @if(is_array($deposit->transaction_data))
                                @if(isset($deposit->transaction_data['usd_amount']))
                                    <tr>
                                        <td class="text-muted small">Số tiền USD:</td>
                                        <td class="fw-semibold text-success">${{ number_format($deposit->transaction_data['usd_amount'], 2) }} USD</td>
                                    </tr>
                                @endif
                                @if(isset($deposit->transaction_data['usd_rate']))
                                    <tr>
                                        <td class="text-muted small">Tỉ giá quy đổi:</td>
                                        <td class="text-muted">{{ number_format($deposit->transaction_data['usd_rate'], 0, ',', '.') }}₫/USD</td>
                                    </tr>
                                @endif
                            @endif
                        @elseif($deposit->cardSource)
                            <tr>
                                <td class="text-muted small">Phương thức nạp:</td>
                                <td>
                                    <span class="badge bg-light-warning text-warning fw-bold">
                                        <i class="ti ti-wallet me-1"></i>Binance Pay
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted small">Tài khoản nhận:</td>
                                <td>
                                    <span class="fw-semibold">{{ $deposit->cardSource->name }}</span>
                                    @if($deposit->cardSource->account_name)
                                        <br><small class="text-muted">({{ $deposit->cardSource->account_name }})</small>
                                    @endif
                                </td>
                            </tr>
                        @elseif($deposit->telco)
                            <tr>
                                <td class="text-muted small">Loại thẻ:</td>
                                <td><span class="badge bg-light-info text-uppercase">{{ $deposit->telco }}</span></td>
                            </tr>
                            <tr>
                                <td class="text-muted small">Số seri:</td>
                                <td class="fw-semibold text-primary">{{ $deposit->serial }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted small">Mã thẻ:</td>
                                <td class="fw-semibold text-danger">{{ $deposit->pin }}</td>
                            </tr>
                        @else
                            <tr>
                                <td class="text-muted small">Ngân hàng:</td>
                                <td>
                                    <span class="badge bg-light-info">{{ $deposit->bank?->name ?? 'N/A' }}</span>
                                    <small class="text-muted">({{ $deposit->bank?->account_number ?? 'N/A' }})</small>
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td class="text-muted small">Thời gian tạo:</td>
                            <td>{{ $deposit->created_at->format('d/m/Y H:i:s') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Hết hạn:</td>
                            <td>
                                @if($deposit->expires_at)
                                    {{ $deposit->expires_at->format('d/m/Y H:i:s') }}
                                    @if($deposit->isExpired() && $deposit->isPending())
                                        <span class="badge bg-light-danger ms-2">Đã hết hạn</span>
                                    @endif
                                @else
                                    <span class="text-muted">Không giới hạn</span>
                                @endif
                            </td>
                        </tr>
                        @if($deposit->completed_at)
                            <tr>
                                <td class="text-muted small">Hoàn thành:</td>
                                <td>{{ $deposit->completed_at->format('d/m/Y H:i:s') }}</td>
                            </tr>
                        @endif
                        @if($deposit->transaction_id)
                            <tr>
                                <td class="text-muted small">ID giao dịch:</td>
                                <td class="fw-semibold">{{ $deposit->transaction_id }}</td>
                            </tr>
                        @endif
                    </table>

                    @if($deposit->status == 0)
                        <hr>
                        <div class="mt-3">
                            <h6 class="mb-3">Thao tác duyệt tay:</h6>
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" 
                                        onclick="updateDepositStatus({{ $deposit->id }}, 1, true)">
                                    <i class="ti ti-check me-2"></i>Duyệt thẻ + Cộng tiền
                                </button>
                                <button type="button" class="btn btn-outline-success" 
                                        onclick="updateDepositStatus({{ $deposit->id }}, 1, false)">
                                    <i class="ti ti-check me-2"></i>Duyệt thẻ (Không cộng tiền)
                                </button>
                                <button type="button" class="btn btn-danger" 
                                        onclick="updateDepositStatus({{ $deposit->id }}, 2, false)">
                                    <i class="ti ti-x me-2"></i>Hủy bỏ giao dịch
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-user me-2"></i>Thông tin thành viên
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted small" style="width: 40%;">Tên:</td>
                            <td class="fw-semibold">{{ $deposit->user?->name ?? 'Thành viên không tồn tại' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Username:</td>
                            <td>{{ $deposit->user?->username ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Email:</td>
                            <td>{{ $deposit->user?->email ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Số dư hiện tại:</td>
                            <td class="fw-semibold text-success">
                                {{ number_format($deposit->user?->balance ?? 0, 0, ',', '.') }}₫
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted small">Tổng nạp:</td>
                            <td class="fw-semibold">{{ number_format($deposit->user?->total_deposit ?? 0, 0, ',', '.') }}₫
                            </td>
                        </tr>
                    </table>
                </div>
            </div>

            @if($deposit->transaction_data)
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="ti ti-code me-2"></i>Dữ liệu giao dịch
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="transaction-data-wrapper">
                            <pre class="transaction-json"
                                id="transactionData">{{ json_encode($deposit->transaction_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" data-action="copy-json">
                                <i class="ti ti-copy me-1"></i>Sao chép JSON
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function updateDepositStatus(id, status, addBalance) {
        let title = 'Xác nhận?';
        let text = '';
        let confirmButtonColor = '#3085d6';

        if (status === 1) {
            text = addBalance ? 'Duyệt thành công và CỘNG TIỀN cho khách hàng?' : 'Duyệt thành công (KHÔNG cộng tiền)?';
            confirmButtonColor = '#28a745';
        } else {
            text = 'Bạn có chắc muốn HỦY giao dịch này?';
            confirmButtonColor = '#d33';
        }

        Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: confirmButtonColor,
            cancelButtonColor: '#aaa',
            confirmButtonText: 'Xác nhận',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`{{ route('admin.deposits.update-status', ['id' => $deposit->id]) }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        status: status,
                        add_balance: addBalance
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire('Thành công!', data.message, 'success').then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire('Lỗi!', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Lỗi!', 'Có lỗi xảy ra khi xử lý yêu cầu.', 'error');
                });
            }
        });
    }

    document.querySelector('[data-action="copy-json"]')?.addEventListener('click', function() {
        const json = document.getElementById('transactionData').textContent;
        navigator.clipboard.writeText(json).then(() => {
            alert('Đã sao chép dữ liệu giao dịch');
        });
    });
</script>
@endpush