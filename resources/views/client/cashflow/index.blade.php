@extends('client.layouts.app')

@section('title', 'Biến Động Số Dư' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <div class="col-12">
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-4 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-success">
                                        <iconify-icon icon="solar:arrow-down-linear" class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted mb-1">Tổng nạp tiền</p>
                                    <h5 class="mb-0 text-success">
                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                            {{ $selectedCurrency->format($summary['total_deposit_display'], $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                        @else
                                            {{ number_format($summary['total_deposit'], 0, ',', '.') }}₫
                                        @endif
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-warning">
                                        <iconify-icon icon="solar:restart-linear" class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted mb-1">Tổng hoàn tiền</p>
                                    <h5 class="mb-0 text-warning">
                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                            {{ $selectedCurrency->format($summary['total_refund_display'], $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                        @else
                                            {{ number_format($summary['total_refund'], 0, ',', '.') }}₫
                                        @endif
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <div class="avtar avtar-s btn-light-danger">
                                        <iconify-icon icon="solar:cart-large-minimalistic-linear"
                                            class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted mb-1">Tổng chi tiêu</p>
                                    <h5 class="mb-0 text-danger">
                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                            {{ $selectedCurrency->format($summary['total_order_display'], $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                        @else
                                            {{ number_format($summary['total_order'], 0, ',', '.') }}₫
                                        @endif
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cashflow Table -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <iconify-icon icon="solar:wallet-linear" class="me-2"></iconify-icon>Biến Động Số Dư
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('client.cashflow') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Loại giao dịch</label>
                                <select name="type" class="form-control fw-semibold">
                                    <option value="">Tất cả</option>
                                    <option value="initial" {{ request('type') == 'initial' ? 'selected' : '' }}>Tạo tài khoản
                                    </option>
                                    <option value="deposit" {{ request('type') == 'deposit' ? 'selected' : '' }}>Nạp tiền
                                    </option>
                                    <option value="refund" {{ request('type') == 'refund' ? 'selected' : '' }}>Hoàn tiền đơn
                                        hàng</option>
                                    <option value="order" {{ request('type') == 'order' ? 'selected' : '' }}>Đặt hàng</option>
                                    <option value="product_order" {{ request('type') == 'product_order' ? 'selected' : '' }}>
                                        Mua sản phẩm</option>
                                    <option value="product_refund" {{ request('type') == 'product_refund' ? 'selected' : '' }}>Hoàn tiền sản phẩm</option>
                                    <option value="birthday_gift" {{ request('type') == 'birthday_gift' ? 'selected' : '' }}>
                                        Quà sinh nhật</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Từ ngày</label>
                                <input type="date" name="date_from" class="form-control fw-semibold"
                                    value="{{ request('date_from') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Đến ngày</label>
                                <input type="date" name="date_to" class="form-control fw-semibold"
                                    value="{{ request('date_to') }}">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Hiển thị</label>
                                <select name="per_page" class="form-control fw-semibold">
                                    @php
                                        $perPage = request('per_page', 20);
                                    @endphp
                                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                    <option value="20" {{ $perPage == 20 ? 'selected' : '' }}>20</option>
                                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold me-2">
                                    <iconify-icon icon="solar:filter-linear" class="me-1"></iconify-icon>Lọc
                                </button>
                                <a href="{{ route('client.cashflow') }}" class="btn btn-outline-secondary fw-semibold">
                                    <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Reset
                                </a>
                            </div>
                        </div>
                    </form>

                    <!-- Cashflow Table - Desktop -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover table-borderless cashflow-table">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Thời gian</th>
                                    <th class="text-muted small">Loại giao dịch</th>
                                    <th class="text-muted small text-end">Số tiền</th>
                                    <th class="text-muted small text-end">Số dư trước</th>
                                    <th class="text-muted small text-end">Số dư sau</th>
                                    <th class="text-muted small">Mô tả</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cashflows as $cashflow)
                                    <tr>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="fw-semibold">{{ $cashflow->created_at->format('d/m/Y') }}</span>
                                                <span
                                                    class="text-muted small">{{ $cashflow->created_at->format('H:i:s') }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge {{ $cashflow->type_badge }} fw-semibold">
                                                {{ $cashflow->type_text }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-bold {{ $cashflow->amount >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $cashflow->formatted_amount_display ?? $cashflow->formatted_amount }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <span class="text-muted">
                                                @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                    {{ $selectedCurrency->format($cashflow->balance_before_display ?? $cashflow->balance_before, $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                @else
                                                    {{ number_format($cashflow->balance_before, 0, ',', '.') }}₫
                                                @endif
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-semibold">
                                                @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                    {{ $selectedCurrency->format($cashflow->balance_after_display ?? $cashflow->balance_after, $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                @else
                                                    {{ number_format($cashflow->balance_after, 0, ',', '.') }}₫
                                                @endif
                                            </span>
                                        </td>
                                        <td>
                                            <span
                                                class="text-muted small">{{ Str::limit($cashflow->description ?? '-', 50) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="text-muted">
                                                <iconify-icon icon="solar:archive-linear" class="fs-1 mb-2"></iconify-icon>
                                                <p class="mb-0">Chưa có giao dịch nào</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Cashflow Cards - Mobile -->
                    <div class="d-md-none">
                        @forelse($cashflows as $cashflow)
                            <div class="card mb-3 cashflow-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <span class="badge {{ $cashflow->type_badge }} fw-semibold mb-2">
                                                {{ $cashflow->type_text }}
                                            </span>
                                            <div class="small text-muted">
                                                {{ $cashflow->created_at->format('d/m/Y H:i:s') }}
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <span class="fw-bold {{ $cashflow->amount >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ $cashflow->formatted_amount_display ?? $cashflow->formatted_amount }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <small class="text-muted d-block">Số dư trước</small>
                                            <span class="small">
                                                @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                    {{ $selectedCurrency->format($cashflow->balance_before_display ?? $cashflow->balance_before, $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                @else
                                                    {{ number_format($cashflow->balance_before, 0, ',', '.') }}₫
                                                @endif
                                            </span>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted d-block">Số dư sau</small>
                                            <span class="small fw-semibold">
                                                @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                    {{ $selectedCurrency->format($cashflow->balance_after_display ?? $cashflow->balance_after, $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                @else
                                                    {{ number_format($cashflow->balance_after, 0, ',', '.') }}₫
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    @if($cashflow->description)
                                        <div class="mt-2">
                                            <small class="text-muted">{{ Str::limit($cashflow->description, 100) }}</small>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="card">
                                <div class="card-body text-center py-5">
                                    <div class="text-muted">
                                        <iconify-icon icon="solar:archive-linear" class="fs-1 mb-2"></iconify-icon>
                                        <p class="mb-0">Chưa có giao dịch nào</p>
                                    </div>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Pagination -->
                    <div class="mt-4">
                        @include('components.pagination', ['paginator' => $cashflows])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .cashflow-table {
            font-size: 14px;
        }

        .cashflow-table thead th {
            border-top: none;
            border-bottom: 2px solid #e9ecef;
            padding: 14px 16px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            background-color: #f8f9fa;
        }

        .cashflow-table tbody td {
            padding: 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .cashflow-table tbody tr:last-child td {
            border-bottom: none;
        }

        .cashflow-table tbody tr {
            transition: all 0.2s ease;
        }

        .cashflow-table tbody tr:hover {
            background-color: rgba(70, 128, 255, 0.05);
            transform: translateX(2px);
        }

        .cashflow-table .badge {
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        /* Amount styling */
        .amount-positive {
            font-size: 15px;
            font-weight: 700;
        }

        .amount-negative {
            font-size: 15px;
            font-weight: 700;
        }

        /* Mobile cards */
        @media (max-width: 767.98px) {
            .cashflow-card {
                border-left: 3px solid transparent;
                transition: all 0.2s ease;
                border-radius: 8px;
            }

            .cashflow-card:hover {
                border-left-color: #4680ff;
                box-shadow: 0 4px 12px rgba(70, 128, 255, 0.15);
                transform: translateX(4px);
            }

            .cashflow-card .badge {
                font-size: 10px;
                padding: 4px 10px;
            }
        }

        /* Filter form styling */
        .form-control.fw-semibold {
            border: 1px solid #dee2e6;
            transition: all 0.2s ease;
        }

        .form-control.fw-semibold:focus {
            border-color: #4680ff;
            box-shadow: 0 0 0 0.2rem rgba(70, 128, 255, 0.15);
        }

        /* Dark mode support */
        [data-bs-theme="dark"] .cashflow-table thead th {
            background-color: #1e293b;
            border-bottom-color: #334155;
        }

        [data-bs-theme="dark"] .cashflow-table tbody td {
            border-bottom-color: #334155;
        }

        [data-bs-theme="dark"] .cashflow-table tbody tr:hover {
            background-color: rgba(70, 128, 255, 0.1);
        }

        [data-bs-theme="dark"] .form-control.fw-semibold {
            border-color: #475569;
            background-color: #1e293b;
            color: #f1f5f9;
        }

        [data-bs-theme="dark"] .form-control.fw-semibold:focus {
            border-color: #4680ff;
            background-color: #1e293b;
            color: #f1f5f9;
        }
    </style>
@endpush