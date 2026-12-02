@extends('client.layouts.app')

@section('title', 'Nạp tiền' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
<div class="row flex-row-reverse g-3">

    {{-- ── SIDEBAR ── --}}
    <div class="col-lg-4">

        {{-- Promo milestones --}}
        @if(isset($milestones) && $milestones && $milestones->count() > 0)
        <div class="promo-card mb-3">
            <div class="promo-header">
                <iconify-icon icon="solar:gift-linear" class=""></iconify-icon>Khuyến mãi nạp tiền
            </div>
            @foreach($milestones as $milestone)
            <div class="promo-item">
                <div>
                    <div class="promo-amount">Nạp từ {{ number_format($milestone->min_amount, 0, ',', '.') }}đ</div>
                    @if($milestone->bonus_time)
                    <div class="text-muted" style="font-size:.78rem;">+{{ $milestone->bonus_time }} ngày</div>
                    @endif
                </div>
                <span class="promo-badge">{{ $milestone->display_bonus_percent }}</span>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Guide --}}
        <div class="guide-card">
            <div class="promo-header" style="background:linear-gradient(135deg,#4680ff,#1e4db7);">
                <iconify-icon icon="solar:info-circle-linear" class=""></iconify-icon>Hướng dẫn nạp tiền
            </div>
            <div class="guide-step">
                <div class="guide-num">1</div>
                <div><strong>Chọn cổng nạp</strong></div>
            </div>
            <div class="guide-step">
                <div class="guide-num">2</div>
                <div><strong>Nhập thông tin</strong> — số tiền hoặc mã thẻ</div>
            </div>
            <div class="guide-step">
                <div class="guide-num">3</div>
                <div><strong>Gửi yêu cầu</strong> — hệ thống tự động xử lý</div>
            </div>
            <div class="guide-step">
                <div class="guide-num">4</div>
                <div><strong>Nhận tiền</strong> — tiền được cộng vào tài khoản after confirm</div>
            </div>
        </div>
    </div>

    {{-- ── MAIN CONTENT ── --}}
    <div class="col-lg-8">

        {{-- Navigation Tabs --}}
        <ul class="nav nav-tabs deposit-tabs mb-3 gap-2 border-0" id="depositTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill px-4 fw-bold" id="bank-tab" data-bs-toggle="tab" data-bs-target="#bank-pane" type="button" role="tab">
                    <iconify-icon icon="solar:bank-linear" class="me-1"></iconify-icon>Chuyển khoản
                </button>
            </li>
          
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 fw-bold" id="binance-tab" data-bs-toggle="tab" data-bs-target="#binance-pane" type="button" role="tab">
                    <iconify-icon icon="solar:wallet-linear" class="me-1"></iconify-icon>Binance Pay
                </button>
            </li>

            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 fw-bold" id="trc20-tab" data-bs-toggle="tab" data-bs-target="#trc20-pane" type="button" role="tab">
                    <iconify-icon icon="solar:dollar-minimalistic-linear" class="me-1"></iconify-icon>USDT TRC20 Auto
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 fw-bold" id="paypal-tab" data-bs-toggle="tab" data-bs-target="#paypal-pane" type="button" role="tab">
                    <span class="paypal-wordmark">PayPal</span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="depositTabContent">
            {{-- Tab 1: Chuyển khoản --}}
            <div class="tab-pane fade show active" id="bank-pane" role="tabpanel">
                <div class="deposit-form-card mb-3">
                    <div class="p-3">
                        <form id="depositForm">
                            @csrf
                            <div class="row g-2">
                                @foreach($banks as $bank)
                                <div class="col-md-4">
                                    <div class="bank-select-item">
                                        <input type="radio" name="bank_id" class="form-check-input input-primary d-none bank-radio"
                                            id="bank-{{ $bank->id }}" value="{{ $bank->id }}"
                                            data-bank-name="{{ $bank->name }}"
                                            data-bank-min="{{ $config->min_amount }}"
                                            data-bank-max="{{ $config->max_amount }}">
                                        <label class="bank-label w-100 m-0" for="bank-{{ $bank->id }}">
                                            <div class="d-flex align-items-center p-3 gap-3">
                                                <div class="flex-shrink-0">
                                                    @if($bank->icon)
                                                        <img class="bank-icon" src="{{ asset($bank->icon) }}" alt="{{ $bank->name }}" onerror="this.onerror=null; this.replaceWith(document.createRange().createContextualFragment('<div class=\'bank-icon-placeholder\'><iconify-icon icon=\'solar:wallet-linear\'></iconify-icon></div>'))">
                                                    @else
                                                        <div class="bank-icon-placeholder"><iconify-icon icon="solar:wallet-linear"></iconify-icon></div>
                                                    @endif
                                                </div>
                                                <div class="flex-grow-1 overflow-hidden">
                                                    <div class="fw-semibold" style="font-size:.9rem;">{{ $bank->name }}</div>
                                                    <div class="text-muted small">{{ $bank->account_name }}</div>
                                                    <div class="fw-bold text-primary small font-monospace">{{ $bank->account_number }}</div>
                                                </div>
                                                <div class="bank-check-icon"><iconify-icon icon="solar:check-circle-linear" class=""></iconify-icon></div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            <div id="depositMenu" style="display:none;" class="mt-3 pt-3 border-top">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold small" id="deposit_min_max">
                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                            Số tiền (Tối thiểu: {{ $selectedCurrency->format($minAmountDisplay, $selectedCurrency->decimal_places < 4 ? 4 : $selectedCurrency->decimal_places) }} - Tối đa: {{ $selectedCurrency->format($maxAmountDisplay, $selectedCurrency->decimal_places < 4 ? 4 : $selectedCurrency->decimal_places) }})
                                        @else
                                            Số tiền (Tối thiểu: {{ number_format($config->min_amount, 0, ',', '.') }}đ - Tối đa: {{ number_format($config->max_amount, 0, ',', '.') }}đ)
                                        @endif
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text fw-semibold" id="currency-label">
                                            {{ (isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND') ? $selectedCurrency->code : 'VND' }}
                                        </span>
                                        <input type="number" name="amount" id="amount" class="form-control fw-semibold"
                                            placeholder="Nhập số tiền..."
                                            data-min-vnd="{{ $config->min_amount }}"
                                            data-max-vnd="{{ $config->max_amount }}"
                                            min="{{ $config->min_amount }}" max="{{ $config->max_amount }}">
                                        <button type="submit" class="btn btn-primary fw-semibold" id="submitBtn">
                                            <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo hoá đơn
                                        </button>
                                    </div>
                                </div>

                                <div class="quick-amounts" id="quick-amounts">
                                    @foreach([10000,20000,50000,100000,300000,500000,1000000,5000000] as $amt)
                                    <button type="button" class="quick-amount-btn" data-credits-vnd="{{ $amt }}">
                                        <span class="amount-display">{{ number_format($amt, 0, ',', '.') }}đ</span>
                                    </button>
                                    @endforeach
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Tab 2: Nạp thẻ cào --}}
            <div class="tab-pane fade" id="card-pane" role="tabpanel">
                <div class="deposit-form-card mb-3">
                    <div class="p-4">
                        @if(count($activeCardFees) > 0)
                            <form id="cardDepositForm">
                                @csrf
                                <div class="mb-4">
                                    <label class="form-label fw-bold small text-uppercase text-muted">1. Chọn loại thẻ</label>
                                    <div class="row g-2">
                                        @foreach($activeCardFees as $telco => $fees)
                                            <div class="col-4 col-md-3">
                                                <div class="card-select-item">
                                                    <input type="radio" name="telco" class="form-check-input d-none telco-radio" 
                                                           id="telco-{{ $telco }}" value="{{ $telco }}" data-fees="{{ json_encode($fees) }}">
                                                    <label class="telco-label w-100 text-center p-2 rounded border" for="telco-{{ $telco }}">
                                                        <div class="fw-bold">{{ $telco }}</div>
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div id="cardDetails" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold small text-uppercase text-muted">2. Chọn mệnh giá</label>
                                        <div class="row g-2" id="denom-grid"></div>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold small">Số Seri</label>
                                            <input type="text" name="serial" class="form-control border" placeholder="Nhập số seri thẻ" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold small">Mã thẻ (Pin)</label>
                                            <input type="text" name="pin" class="form-control border" placeholder="Nhập mã thẻ" required>
                                        </div>
                                    </div>

                                    <div class="mt-4 p-3 bg-light rounded d-flex flex-column align-items-center flex-md-row justify-content-md-between gap-3 text-center text-md-start">
                                        <div class="d-flex gap-3 gap-md-4 justify-content-center justify-content-md-start w-md-auto">
                                            <div>
                                                <span class="text-muted small">Chiết khấu:</span>
                                                <span class="fw-bold text-danger ms-1" id="fee-display">0%</span>
                                            </div>
                                            <div id="actual-received-wrapper" style="display: none;">
                                                <span class="text-muted small">Thực nhận:</span>
                                                <span class="fw-bold text-success ms-1" id="actual-received-display">0₫</span>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                                            <iconify-icon icon="solar:upload-linear" class="me-1"></iconify-icon>Nạp ngay
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <div class="text-center py-4">
                                <iconify-icon icon="solar:ghost-linear" class="fs-1 text-muted d-block mb-2"></iconify-icon>
                                <p class="text-muted">Tính năng nạp thẻ đang bảo trì. Vui lòng quay lại sau!</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tab 3: Binance Pay --}}
            <div class="tab-pane fade" id="binance-pane" role="tabpanel">
                <div class="deposit-form-card mb-3">
                    <div class="p-3">
                        <form id="binanceForm">
                            <div class="row g-2">
                                @if(isset($binanceSources) && count($binanceSources) > 0)
                                    @foreach($binanceSources as $source)
                                    <div class="col-md-4">
                                        <div class="bank-select-item">
                                            <input type="radio" name="binance_id" class="form-check-input input-primary d-none binance-radio"
                                                id="binance-{{ $source->id }}" value="{{ $source->id }}"
                                                data-binance-name="{{ $source->name }}">
                                            <label class="bank-label w-100 m-0" for="binance-{{ $source->id }}">
                                                <div class="d-flex align-items-center p-3 gap-3">
                                                    <div class="flex-shrink-0">
                                                        <div class="bank-icon-placeholder text-warning border-warning"><iconify-icon icon="solar:star-fall-bold"></iconify-icon></div>
                                                    </div>
                                                    <div class="flex-grow-1 overflow-hidden">
                                                        <div class="fw-semibold" style="font-size:.9rem;">{{ $source->name }}</div>
                                                        <div class="text-muted small">Binance Pay Auto</div>
                                                        <div class="fw-bold text-warning small font-monospace">C2C / Chuyển nội bộ</div>
                                                    </div>
                                                    <div class="bank-check-icon"><iconify-icon icon="solar:check-circle-linear" class=""></iconify-icon></div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    @endforeach
                                @else
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">Chưa có tài khoản Binance Pay nào được cấu hình.</div>
                                    </div>
                                @endif
                            </div>

                            <div id="binanceDepositMenu" style="display:none;" class="mt-3 pt-3 border-top">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold small">
                                        Số tiền dự kiến nạp (USD/USDT)
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text fw-semibold">USDT ($)</span>
                                        <input type="number" step="any" id="binanceAmount" class="form-control fw-semibold"
                                            placeholder="Nhập số USD..." min="1">
                                        <button type="submit" class="btn btn-warning fw-semibold" id="binanceCreateBtn">
                                            <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo hoá đơn
                                        </button>
                                    </div>
                                    <div class="mt-2 text-muted small">
                                        <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>
                                        Tỷ giá quy đổi: <strong class="text-success">1 USDT = <span id="binanceExchangeRateText">...</span> VNĐ</strong>.
                                        Số tiền thực nhận dự tính: <strong class="text-primary"><span id="binanceVndEstimation">0</span> VNĐ</strong>.
                                    </div>
                                </div>

                                <div class="quick-amounts" id="binance-quick-amounts">
                                    @foreach([10, 20, 50, 100, 200, 500, 1000, 5000] as $amt)
                                    <button type="button" class="binance-quick-btn" data-usd-amount="{{ $amt }}">
                                        <span class="amount-display">${{ number_format($amt) }}</span>
                                    </button>
                                    @endforeach
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Tab 4: USDT TRC20 Auto --}}
            <div class="tab-pane fade" id="trc20-pane" role="tabpanel">
                <div class="deposit-form-card mb-3">
                    <div class="p-3">
                        <form id="trc20Form">
                            <div class="mb-2">
                                <label class="form-label fw-semibold small">
                                    Số USDT muốn nạp
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text fw-semibold">USDT TRC20</span>
                                    <input type="number" step="0.01" id="trc20Amount" class="form-control fw-semibold"
                                        placeholder="Nhập số USDT..." min="0.01">
                                    <button type="submit" class="btn btn-primary fw-semibold" id="trc20CreateBtn">
                                        <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo hoá đơn
                                    </button>
                                </div>
                                <div class="mt-2 text-muted small">
                                    <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>
                                    Chuyển đúng số tiền USDT hiển thị trên hóa đơn qua mạng TRC20.
                                    Tỷ giá: <strong class="text-success">1 USDT = <span id="trc20ExchangeRateText">...</span> VNĐ</strong>.
                                    Quy đổi dự kiến: <strong class="text-primary"><span id="trc20VndEstimation">0</span> VNĐ</strong>.
                                </div>
                            </div>

                            <div class="quick-amounts" id="trc20-quick-amounts">
                                @foreach([10, 20, 50, 100, 200, 500, 1000, 5000] as $amt)
                                <button type="button" class="trc20-quick-btn" data-usd-amount="{{ $amt }}">
                                    <span class="amount-display">{{ number_format($amt) }} USDT</span>
                                </button>
                                @endforeach
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Tab 5: PayPal Checkout --}}
            <div class="tab-pane fade" id="paypal-pane" role="tabpanel">
                <div class="deposit-form-card mb-3 paypal-card">
                    <div class="p-3 p-md-4">
                        <div class="paypal-minimum">Minimum amount: ${{ number_format($paypalMinUsd, 2) }}</div>
                        @unless($paypalEnabled)
                            <div class="alert alert-warning mt-3 mb-0">PayPal is not configured yet. Add PAYPAL_CLIENT_ID and PAYPAL_CLIENT_SECRET to the server environment to enable checkout.</div>
                        @endunless
                        <form id="paypalForm" class="mt-4">
                            <label for="paypalAmount" class="form-label fw-semibold">USD amount</label>
                            <div class="input-group paypal-amount-group">
                                <span class="input-group-text">$</span>
                                <input type="number" step="0.01" min="{{ $paypalMinUsd }}" id="paypalAmount" class="form-control" value="{{ $paypalMinUsd }}" required>
                                <span class="input-group-text">USD</span>
                            </div>
                            <div class="quick-amounts paypal-quick-amounts">
                                @foreach(array_values(array_unique([$paypalMinUsd, 100, 200, 500])) as $amount)
                                    <button type="button" class="paypal-quick-btn" data-usd-amount="{{ $amount }}">${{ number_format($amount, 0) }}</button>
                                @endforeach
                            </div>
                            <div class="paypal-conversion mt-3">Exchange rate: 1 USD = <b>{{ number_format($paypalUsdVndRate, 0, ',', '.') }} VND</b><br>Estimated deposit: <b><span id="paypalVndEstimate">{{ number_format($paypalMinUsd * $paypalUsdVndRate, 0, ',', '.') }}</span> VND</b></div>
                            <button type="submit" class="paypal-checkout-btn" id="paypalCreateBtn" @disabled(!$paypalEnabled)>
                                <span>Continue with</span> <span class="paypal-wordmark">PayPal</span>
                            </button>
                            <div class="paypal-card-caption"><span class="paypal-card-icon">▱</span> PayPal will show the payment methods available for your account, including cards when supported.</div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Invoice history --}}
        <div class="deposit-form-card">
            <div class="deposit-form-header">
                <iconify-icon icon="solar:bill-list-linear" class="text-muted"></iconify-icon>
                <h6 class="deposit-form-title">Lịch sử hoá đơn</h6>
            </div>
            <div class="table-responsive">
                <table class="deposit-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Cổng</th>
                            <th>Mã hoá đơn</th>
                            <th class="text-end">Số tiền</th>
                            <th class="text-end">Khuyến mãi</th>
                            <th class="text-end">Thực nhận</th>
                            <th class="text-center">Trạng thái</th>
                            <th class="text-end">Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($userDeposits as $deposit)
                        <tr>
                            <td>
                                <a href="{{ route('client.deposit.show', $deposit->id) }}"
                                   class="btn btn-sm btn-light rounded-pill" title="Xem chi tiết">
                                    <iconify-icon icon="solar:eye-linear" class=""></iconify-icon>
                                </a>
                            </td>
                            <td>
                                @if($deposit->trc20Wallet || $deposit->bank?->api_provider === 'trc20')
                                    <span class="badge bg-success-subtle text-success" title="USDT TRC20">USDT TRC20</span>
                                @elseif(data_get($deposit->transaction_data, 'paypal.order_id'))
                                    <span class="badge bg-primary-subtle text-primary" title="PayPal">PayPal</span>
                                @elseif($deposit->cardSource)
                                    <span class="badge bg-warning-subtle text-dark" title="Binance Pay">Binance Pay</span>
                                @elseif($deposit->bank && $deposit->bank->icon)
                                    <img src="{{ asset($deposit->bank->icon) }}" class="rounded"
                                         style="width:30px;height:30px;object-fit:cover;" title="{{ $deposit->bank->name }}">
                                @elseif($deposit->trc20Wallet)
                                    <div class="d-inline-flex align-items-center justify-content-center bg-light rounded text-success fw-bold"
                                         style="width:30px;height:30px;font-size:8px;" title="{{ $deposit->trc20Wallet->name }}">TRC20</div>
                                @elseif($deposit->telco)
                                    <div class="d-inline-flex align-items-center justify-content-center bg-light rounded text-uppercase fw-bold"
                                         style="width:30px;height:30px;font-size: 8px;" title="{{ $deposit->telco }}">
                                        {{ $deposit->telco }}
                                    </div>
                                @else
                                    <div class="d-inline-flex align-items-center justify-content-center bg-light rounded"
                                         style="width:30px;height:30px;">
                                        <iconify-icon icon="solar:wallet-linear" class="text-muted"></iconify-icon>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold font-monospace" role="button"
                                      data-copy="{{ $deposit->invoice_code }}" title="Click để copy">
                                    {{ $deposit->invoice_code }}
                                    <iconify-icon icon="solar:copy-linear" class="text-primary ms-1"></iconify-icon>
                                </span>
                            </td>
                            <td class="text-end">
                                <span class="fw-semibold deposit-amount" data-amount-vnd="{{ $deposit->amount }}">
                                    {{ $deposit->amount_formatted }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($deposit->bonus_amount > 0)
                                    <span class="text-success fw-semibold">{{ $deposit->bonus_amount_formatted }}</span>
                                    @if($deposit->bonus_percent > 0)
                                        <small class="text-muted d-block">{{ $deposit->display_bonus_percent }}</small>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <span class="fw-semibold text-primary deposit-received"
                                      data-amount-vnd="{{ $deposit->display_received_amount }}">
                                    {{ $deposit->display_received_amount_formatted }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($deposit->status == 0)
                                    <span class="badge bg-warning">Đang chờ</span>
                                @elseif($deposit->status == 1)
                                    <span class="badge bg-success">Đã nạp</span>
                                @else
                                    <span class="badge bg-danger">Huỷ</span>
                                @endif
                            </td>
                            <td class="text-end text-muted small">{{ $deposit->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                Chắc chắn nạp tiền đúng cú pháp để được xử lý tự động!
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<style>
    .deposit-tabs .nav-link {
        color: #64748b;
        background: #f1f5f9;
        border: none !important;
        transition: all 0.3s ease;
    }
    .deposit-tabs .nav-link.active {
        color: #fff !important;
        background: #4680ff !important;
        box-shadow: 0 4px 12px rgba(70, 128, 255, 0.3);
    }
    .telco-label {
        cursor: pointer;
        transition: all 0.2s ease;
        background-color: #fff;
    }
    .telco-radio:checked + .telco-label {
        background-color: #4680ff;
        color: #fff;
        border-color: #4680ff !important;
        box-shadow: 0 4px 10px rgba(70, 128, 255, 0.2);
    }
    .denom-radio:checked + .denom-label {
        background-color: rgba(70, 128, 255, 0.1);
        color: #4680ff;
        border-color: #4680ff !important;
    }
    .denom-label {
        cursor: pointer;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px;
        font-weight: 600;
        font-size: 13px;
    }
    .trc20-quick-btn,
    .binance-quick-btn {
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        color: #374151;
        font-size: .8rem;
        font-weight: 600;
        padding: .3rem .7rem;
        cursor: pointer;
        transition: all .2s;
    }
    .trc20-quick-btn:hover,
    .trc20-quick-btn.active,
    .binance-quick-btn:hover,
    .binance-quick-btn.active {
        border-color: #4680ff;
        background: #eff3ff;
        color: #4680ff;
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(70,128,255,.15);
    }
    .paypal-wordmark { color: #0070e0; font-weight: 800; font-style: italic; letter-spacing: -.7px; }
    .paypal-minimum { display: inline-flex; padding: 8px 13px; border-radius: 8px; background: #172b4d; color: #fff; font-weight: 700; }
    .paypal-amount-group { min-height: 50px; }
    .paypal-amount-group .form-control { font-size: 17px; }
    .paypal-quick-amounts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .paypal-quick-btn { min-width: 66px; padding: 8px 14px; border: 1px solid #d8dee8; border-radius: 22px; background: #fff; color: #263445; }
    .paypal-quick-btn:hover,.paypal-quick-btn.active { border-color: #0070e0; background: #f0f7ff; color: #005ea6; }
    .paypal-conversion { color: #677489; font-size: 13px; line-height: 1.8; }
    .paypal-conversion b { color: #1677ff; }
    .paypal-checkout-btn { display: flex; width: 100%; min-height: 54px; align-items: center; justify-content: center; gap: 6px; margin-top: 18px; border: 0; border-radius: 28px; background: #ffc439; color: #172c50; font-size: 18px; font-weight: 600; }
    .paypal-checkout-btn:hover:not(:disabled) { background: #f5b923; }
    .paypal-checkout-btn:disabled { cursor: not-allowed; opacity: .55; }
    .paypal-checkout-btn .paypal-wordmark { font-size: 22px; }
    .paypal-card-caption { margin-top: 12px; color: #7c8795; font-size: 11px; text-align: center; }
    .paypal-card-icon { margin-right: 4px; color: #344054; font-size: 20px; vertical-align: -2px; }
    @media (max-width: 575px) { .paypal-card .p-3 { padding: 14px !important; } .paypal-quick-amounts { gap: 6px; } .paypal-quick-btn { min-width: 58px; padding: 7px 10px; } }
</style>

{{-- Page data for JS --}}
<script id="deposit-page-data" type="application/json">{!! json_encode([
    'currency'        => $selectedCurrency,
    'minVnd'          => $config->min_amount,
    'maxVnd'          => $config->max_amount,
    'storeRoute'      => route('client.deposit.store'),
    'cardStoreRoute'  => route('client.deposit.card'),
    'binanceStoreRoute' => route('client.deposit.binance'),
    'binanceSyncRoute' => route('client.deposit.card'),
    'trc20StoreRoute' => route('client.deposit.trc20'),
    'paypalStoreRoute' => route('client.deposit.paypal'),
    'paypalMinUsd' => $paypalMinUsd,
    'paypalUsdVndRate' => $paypalUsdVndRate,
    'paypalEnabled' => $paypalEnabled,
    'usdExchangeRate'  => 25000,
    'csrfToken'      => csrf_token(),
]) !!}</script>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Xử lý nạp thẻ cào
        const telcoRadios = document.querySelectorAll('.telco-radio');
        const denomGrid = document.getElementById('denom-grid');
        const cardDetails = document.getElementById('cardDetails');
        const feeDisplay = document.getElementById('fee-display');
        const actualReceivedWrapper = document.getElementById('actual-received-wrapper');
        const actualReceivedDisplay = document.getElementById('actual-received-display');

        telcoRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                const fees = JSON.parse(this.dataset.fees);
                denomGrid.innerHTML = '';
                
                fees.forEach(fee => {
                    const col = document.createElement('div');
                    col.className = 'col-6 col-md-4';
                    col.innerHTML = `
                        <div class="card-select-item h-100">
                            <input type="radio" name="value" class="form-check-input d-none denom-radio" 
                                   id="denom-${fee.id}" value="${fee.value}" data-fee="${fee.fees}">
                            <label class="denom-label w-100 text-center h-100 d-flex align-items-center justify-content-center" for="denom-${fee.id}">
                                ${new Intl.NumberFormat('vi-VN').format(fee.value)}đ
                            </label>
                        </div>
                    `;
                    denomGrid.appendChild(col);
                });

                cardDetails.style.display = 'block';
                
                // Reset fee display
                feeDisplay.textContent = '0%';

                // Add event listeners to new denom radios
                const denomRadios = denomGrid.querySelectorAll('.denom-radio');
                denomRadios.forEach(dr => {
                    dr.addEventListener('change', function() {
                        const feePercent = parseFloat(this.dataset.fee);
                        const amount = parseFloat(this.value);
                        
                        feeDisplay.textContent = feePercent + '%';
                        
                        // Tính thực nhận
                        const actual = Math.floor(amount * (1 - (feePercent / 100)));
                        actualReceivedDisplay.textContent = new Intl.NumberFormat('vi-VN').format(actual) + 'đ';
                        actualReceivedWrapper.style.display = 'block';
                    });
                });
            });
        });

        // Xử lý submit form nạp thẻ cào
        const cardForm = document.getElementById('cardDepositForm');
        const pageData = JSON.parse(document.getElementById('deposit-page-data').textContent);
        const actualRate = pageData.usdExchangeRate > 1 ? pageData.usdExchangeRate : 25000;

        if (cardForm) {
            cardForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = this.querySelector('button[type="submit"]');
                const btnHtml = btn.innerHTML;
                
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang gửi...';

                const formData = new FormData(this);
                
                $.ajax({
                    url: pageData.cardStoreRoute,
                    method: 'POST',
                    data: Object.fromEntries(formData),
                    headers: { 'X-CSRF-TOKEN': pageData.csrfToken },
                    success: function(res) {
                        if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('success', 'Thành công', res.message);
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    },
                    error: function(xhr) {
                        btn.disabled = false;
                        btn.innerHTML = btnHtml;
                        const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Có lỗi xảy ra, vui lòng thử lại.';
                        if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'Lỗi', msg);
                    }
                });
            });
        }

        // Hiển thị menu Binance
        const binanceRadios = document.querySelectorAll('.binance-radio');
        const binanceMenu = document.getElementById('binanceDepositMenu');
        const binanceAmountInput = document.getElementById('binanceAmount');
        const binanceVndEst = document.getElementById('binanceVndEstimation');
        const binanceQuickBtns = document.querySelectorAll('.binance-quick-btn');
        const binanceRateText = document.getElementById('binanceExchangeRateText');
        let selectedBinanceName = '';

        if (binanceRateText) {
            binanceRateText.textContent = new Intl.NumberFormat('vi-VN').format(actualRate);
        }

        function updateBinanceVndEst(usdAmount) {
            if (!usdAmount || isNaN(usdAmount)) {
                if (binanceVndEst) binanceVndEst.textContent = '0';
                return;
            }
            const est = Math.round(parseFloat(usdAmount) * actualRate);
            if (binanceVndEst) binanceVndEst.textContent = new Intl.NumberFormat('vi-VN').format(est);
        }

        if (binanceAmountInput) {
            binanceAmountInput.addEventListener('input', function() {
                updateBinanceVndEst(this.value);
            });
        }

        binanceRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                binanceMenu.style.display = 'block';
                selectedBinanceName = this.getAttribute('data-binance-name');
            });
        });

        binanceQuickBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const amount = this.getAttribute('data-usd-amount');
                if (binanceAmountInput) {
                    binanceAmountInput.value = amount;
                    updateBinanceVndEst(amount);
                }
                binanceQuickBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Xử lý tạo hóa đơn Binance Pay
        const binanceForm = document.getElementById('binanceForm');
        if (binanceForm) {
            binanceForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const amount = binanceAmountInput.value;
                if (!amount || parseFloat(amount) <= 0) {
                    if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('warning', 'Lưu ý', 'Vui lòng nhập số tiền hợp lệ (Tối thiểu 1 USD)');
                    return;
                }

                const vndVal = parseFloat(amount) * actualRate;
                if (vndVal < pageData.minVnd || vndVal > pageData.maxVnd) {
                    if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('warning', 'Lưu ý', 'Số tiền nạp quy đổi phải từ ' + new Intl.NumberFormat('vi-VN').format(pageData.minVnd) + 'đ đến ' + new Intl.NumberFormat('vi-VN').format(pageData.maxVnd) + 'đ');
                    return;
                }
                
                const btn = document.getElementById('binanceCreateBtn');
                const btnHtml = btn.innerHTML;
                
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang xử lý...';

                const formData = new FormData(this);
                formData.append('amount', amount);
                
                $.ajax({
                    url: pageData.binanceStoreRoute,
                    method: 'POST',
                    data: Object.fromEntries(formData),
                    headers: { 'X-CSRF-TOKEN': pageData.csrfToken },
                    success: function(res) {
                        if (res.status === 'success') {
                            if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('success', 'Thành công', res.message);
                            setTimeout(() => {
                                window.location.href = res.redirect;
                            }, 1000);
                        } else {
                            btn.disabled = false;
                            btn.innerHTML = btnHtml;
                            if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'Lỗi', res.message || 'Có lỗi xảy ra');
                        }
                    },
                    error: function(xhr) {
                        btn.disabled = false;
                        btn.innerHTML = btnHtml;
                        const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Có lỗi xảy ra, vui lòng thử lại.';
                        if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'Lỗi', msg);
                    }
                });
            });
        }

        // Initialize automatic USDT TRC20 deposits.
        const trc20AmountInput = document.getElementById('trc20Amount');
        const trc20VndEstimation = document.getElementById('trc20VndEstimation');
        const trc20QuickBtns = document.querySelectorAll('.trc20-quick-btn');
        const trc20RateText = document.getElementById('trc20ExchangeRateText');

        if (trc20RateText) trc20RateText.textContent = new Intl.NumberFormat('vi-VN').format(actualRate);

        function updateTrc20Estimate(amount) {
            const estimate = trc20VndEstimation;
            if (!estimate) return;
            estimate.textContent = amount && !isNaN(amount)
                ? new Intl.NumberFormat('vi-VN').format(Math.round(parseFloat(amount) * actualRate))
                : '0';
        }

        if (trc20AmountInput) trc20AmountInput.addEventListener('input', function() {
            updateTrc20Estimate(this.value);
        });

        trc20QuickBtns.forEach(btn => btn.addEventListener('click', function() {
            const amount = this.getAttribute('data-usd-amount');
            trc20AmountInput.value = amount;
            updateTrc20Estimate(amount);
            trc20QuickBtns.forEach(item => item.classList.remove('active'));
            this.classList.add('active');
        }));

        const trc20Form = document.getElementById('trc20Form');
        if (trc20Form) trc20Form.addEventListener('submit', function(e) {
            e.preventDefault();
            const amount = trc20AmountInput.value;
            if (!amount || parseFloat(amount) <= 0) {
                if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('warning', 'Lưu ý', 'Vui lòng nhập số USDT hợp lệ.');
                return;
            }
            const vndAmount = parseFloat(amount) * actualRate;
            if (vndAmount < pageData.minVnd || vndAmount > pageData.maxVnd) {
                if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('warning', 'Lưu ý', 'Số tiền quy đổi phải từ ' + new Intl.NumberFormat('vi-VN').format(pageData.minVnd) + 'đ đến ' + new Intl.NumberFormat('vi-VN').format(pageData.maxVnd) + 'đ');
                return;
            }

            const btn = document.getElementById('trc20CreateBtn');
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang tạo hóa đơn...';

            $.ajax({
                url: pageData.trc20StoreRoute,
                method: 'POST',
                data: { amount },
                headers: { 'X-CSRF-TOKEN': pageData.csrfToken },
                success: function(res) {
                    if (res.status === 'success' && res.redirect) {
                        window.location.href = res.redirect;
                        return;
                    }
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'Lỗi', res.message || 'Không thể tạo hóa đơn.');
                },
                error: function(xhr) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                    const msg = xhr.responseJSON?.message || 'Có lỗi xảy ra, vui lòng thử lại.';
                    if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'Lỗi', msg);
                }
            });
        });

        const paypalAmountInput = document.getElementById('paypalAmount');
        const paypalEstimate = document.getElementById('paypalVndEstimate');
        const paypalQuickButtons = document.querySelectorAll('.paypal-quick-btn');
        const paypalRate = Number(pageData.paypalUsdVndRate || 25000);
        const paypalMinUsd = Number(pageData.paypalMinUsd || 50);
        const updatePayPalEstimate = () => {
            const amount = Number(paypalAmountInput?.value || 0);
            if (paypalEstimate) paypalEstimate.textContent = new Intl.NumberFormat('vi-VN').format(Math.round(amount * paypalRate));
        };
        if (paypalAmountInput) paypalAmountInput.addEventListener('input', updatePayPalEstimate);
        paypalQuickButtons.forEach(button => button.addEventListener('click', function() {
            paypalAmountInput.value = this.dataset.usdAmount;
            updatePayPalEstimate();
            paypalQuickButtons.forEach(item => item.classList.remove('active'));
            this.classList.add('active');
        }));

        const paypalForm = document.getElementById('paypalForm');
        if (paypalForm) paypalForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const amount = Number(paypalAmountInput.value || 0);
            if (!Number.isFinite(amount) || amount < paypalMinUsd) {
                if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('warning', 'Notice', `Minimum PayPal amount is $${paypalMinUsd}.`);
                return;
            }
            const vndAmount = Math.round(amount * paypalRate);
            if (vndAmount < pageData.minVnd || vndAmount > pageData.maxVnd) {
                if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('warning', 'Notice', 'The converted amount is outside the configured deposit limits.');
                return;
            }

            const button = document.getElementById('paypalCreateBtn');
            const originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Connecting to PayPal...';
            $.ajax({
                url: pageData.paypalStoreRoute,
                method: 'POST',
                data: { amount: amount.toFixed(2) },
                headers: { 'X-CSRF-TOKEN': pageData.csrfToken },
                success: response => {
                    if (response.status === 'success' && response.approval_url) {
                        window.location.assign(response.approval_url);
                        return;
                    }
                    button.disabled = !pageData.paypalEnabled;
                    button.innerHTML = originalHtml;
                    if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'PayPal', response.message || 'Unable to start PayPal checkout.');
                },
                error: xhr => {
                    button.disabled = !pageData.paypalEnabled;
                    button.innerHTML = originalHtml;
                    const error = xhr.responseJSON?.message || 'Unable to start PayPal checkout. Please retry.';
                    if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'PayPal', error);
                }
            });
        });

    });
</script>
@endpush

@endsection
