@extends('client.layouts.app')

@section('title', 'Chi tiết hoá đơn #' . $deposit->invoice_code . ($site ? ' - ' . $site->site_name : ''))

@section('content')

{{-- Hidden meta for JS --}}
<div id="deposit-show-meta"
     data-status="{{ $deposit->status }}"
     data-is-expired="{{ $deposit->isExpired() ? '1' : '0' }}"
     data-expires-at="{{ optional($deposit->expires_at)->toIso8601String() }}"
     data-check-url="{{ route('client.deposit.check-status', $deposit->id) }}"
     data-cancel-url="{{ route('client.deposit.cancel', $deposit->id) }}"
     hidden></div>

<div class="row g-3">

    {{-- ══════════════════ LEFT COLUMN ══════════════════ --}}
    <div class="col-lg-7">

        {{-- Header --}}
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <div>
                <h5 class="fw-bold mb-1">
                    <iconify-icon icon="solar:bill-list-linear" class="me-2 text-primary"></iconify-icon>Hoá đơn #{{ $deposit->invoice_code }}
                </h5>
                <div>
                    @if($deposit->status == 0)
                        @if($deposit->isExpired())
                            <span class="badge bg-danger px-3 py-2 fs-6"><iconify-icon icon="solar:clock-circle-linear" class="me-1"></iconify-icon>Đã hết hạn</span>
                        @else
                            <span class="badge bg-warning px-3 py-2 fs-6"><iconify-icon icon="solar:clock-circle-linear" class="me-1"></iconify-icon>Đang chờ thanh toán</span>
                        @endif
                    @elseif($deposit->status == 1)
                        <span class="badge bg-success px-3 py-2 fs-6"><iconify-icon icon="solar:check-circle-linear" class="me-1"></iconify-icon>Đã thanh toán</span>
                    @else
                        <span class="badge bg-secondary px-3 py-2 fs-6"><iconify-icon icon="solar:close-circle-linear" class="me-1"></iconify-icon>Đã huỷ</span>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('client.deposit.index') }}" class="btn btn-sm btn-outline-secondary">
                    <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon>Quay lại
                </a>
                @if($deposit->status == 0 && !$deposit->isExpired())
                    <button type="button" class="btn btn-sm btn-danger" id="cancelInvoiceBtn">
                        <iconify-icon icon="solar:prohibited-linear" class="me-1"></iconify-icon>Huỷ hoá đơn
                    </button>
                @endif
            </div>
        </div>

        {{-- Bank info or Card Info --}}
        @if($deposit->bank_id)
        <div class="card mb-3">
            <div class="card-header py-2 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:bank-linear" class="text-primary"></iconify-icon>
                <span class="fw-semibold">Thông tin ngân hàng</span>
            </div>
            <div class="card-body pb-1">
                <div class="info-row">
                    <span class="info-label">Cổng nạp</span>
                    <span class="info-value d-flex align-items-center gap-2">
                        @if($deposit->bank && $deposit->bank->icon)
                            <img src="{{ asset($deposit->bank->icon) }}" class="rounded" style="width:28px;height:28px;object-fit:cover;">
                        @endif
                        {{ optional($deposit->bank)->name }}
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Chủ tài khoản</span>
                    <span class="info-value">
                        {{ optional($deposit->bank)->account_name }}
                        <span class="copy-btn cursor-pointer ms-2"
                              data-copy-text="{{ optional($deposit->bank)->account_name }}"
                              data-copy-label="Tên chủ tài khoản"
                              title="Copy">
                            <iconify-icon icon="solar:copy-linear" class="text-primary"></iconify-icon>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Số tài khoản</span>
                    <span class="info-value font-monospace">
                        {{ optional($deposit->bank)->account_number }}
                        <span class="copy-btn cursor-pointer ms-2"
                              data-copy-text="{{ optional($deposit->bank)->account_number }}"
                              data-copy-label="Số tài khoản"
                              title="Copy">
                            <iconify-icon icon="solar:copy-linear" class="text-primary"></iconify-icon>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Nội dung chuyển khoản</span>
                    <span class="info-value font-monospace">
                        {{ $deposit->invoice_content }}
                        <span class="copy-btn cursor-pointer ms-2"
                              data-copy-text="{{ $deposit->invoice_content }}"
                              data-copy-label="Nội dung chuyển khoản"
                              title="Copy">
                            <iconify-icon icon="solar:copy-linear" class="text-primary"></iconify-icon>
                        </span>
                    </span>
                </div>
            </div>
        </div>
        @elseif($deposit->card_source_id)
        <div class="card mb-3">
            <div class="card-header py-2 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:star-fall-bold" class="text-warning"></iconify-icon>
                <span class="fw-semibold">Thông tin Binance Pay</span>
            </div>
            <div class="card-body pb-1">
                <div class="info-row">
                    <span class="info-label">Cổng nạp</span>
                    <span class="info-value d-flex align-items-center justify-content-end gap-2 text-warning fw-bold">
                        Binance Pay (C2C)
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">ID Binance nhận</span>
                    <span class="info-value">
                        {{ optional($deposit->cardSource)->binance_id ?? optional($deposit->cardSource)->name }}
                        <span class="copy-btn cursor-pointer ms-2"
                              data-copy-text="{{ optional($deposit->cardSource)->binance_id ?? optional($deposit->cardSource)->name }}"
                              data-copy-label="Binance ID"
                              title="Copy">
                            <iconify-icon icon="solar:copy-linear" class="text-primary"></iconify-icon>
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tên tài khoản</span>
                    <span class="info-value font-monospace">
                        {{ optional($deposit->cardSource)->account_name ?? 'C2C Account' }}
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Nội dung (Memo)</span>
                    <span class="info-value font-monospace text-danger fw-bold">
                        {{ $deposit->invoice_content }}
                        <span class="copy-btn cursor-pointer ms-2 text-dark"
                              data-copy-text="{{ $deposit->invoice_content }}"
                              data-copy-label="Nội dung chuyển khoản"
                              title="Copy">
                            <iconify-icon icon="solar:copy-linear" class="text-primary"></iconify-icon>
                        </span>
                    </span>
                </div>
            </div>
        </div>
         @else
         <div class="card mb-3">
             <div class="card-header py-2 d-flex align-items-center gap-2">
                     <iconify-icon icon="solar:card-search-linear" class="text-primary"></iconify-icon>
                     <span class="fw-semibold">Thông tin thẻ cào</span>

             </div>
             <div class="card-body pb-1">
                     <div class="info-row">
                         <span class="info-label">Loại thẻ</span>
                         <span class="info-value fw-bold text-uppercase">{{ $deposit->telco }}</span>
                     </div>
                     <div class="info-row">
                         <span class="info-label">Mệnh giá</span>
                         <span class="info-value">{{ number_format($deposit->amount) }}₫</span>
                     </div>
                     <div class="info-row">
                         <span class="info-label">Số seri</span>
                         <span class="info-value font-monospace">{{ $deposit->serial }}</span>
                     </div>
                     <div class="info-row">
                         <span class="info-label">Mã thẻ (Pin)</span>
                         <span class="info-value font-monospace">{{ $deposit->pin }}</span>
                     </div>
                     <div class="info-row">
                         <span class="info-label">Chiết khấu phí</span>
                         <span class="info-value text-danger">-{{ $deposit->fee_percent }}%</span>
                     </div>
             </div>
         </div>
         @endif

        {{-- Payment amounts --}}
        <div class="card mb-3" style="border-color:#c3f0d8;background:linear-gradient(135deg,#fff 0%,#f0fdf9 100%);">
            <div class="card-header py-2 d-flex align-items-center gap-2" style="background:transparent;border-color:#c3f0d8;">
                <iconify-icon icon="solar:wad-of-money-linear" class="text-success"></iconify-icon>
                <span class="fw-semibold">Thông tin thanh toán</span>
            </div>
            <div class="card-body pb-1">
                <div class="info-row">
                    <span class="info-label">Số tiền cần thanh toán</span>
                    <span class="info-value text-primary fs-5">
                        @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                            {{ $selectedCurrency->format($amountDisplay, $decimals) }}
                        @else
                            {{ number_format($deposit->amount, 0, ',', '.') }}₫
                        @endif
                    </span>
                </div>
                @if($deposit->bonus_amount > 0)
                <div class="info-row">
                    <span class="info-label">Khuyến mãi</span>
                    <span class="info-value text-success">
                        +@if($selectedCurrency && $selectedCurrency->code !== 'VND')
                            {{ $selectedCurrency->format($bonusAmountDisplay, $decimals) }}
                        @else
                            {{ number_format($deposit->bonus_amount, 0, ',', '.') }}₫
                        @endif
                        @if($deposit->bonus_percent > 0)
                            <small class="text-muted ms-1">({{ $deposit->display_bonus_percent }})</small>
                        @endif
                    </span>
                </div>
                @endif
                <div class="info-row">
                    <span class="info-label fw-bold">Thực nhận</span>
                    <span class="info-value text-success fw-bold fs-4">
                        @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                            {{ $selectedCurrency->format($receivedAmountDisplay, $decimals) }}
                        @else
                            {{ number_format($receivedAmountDisplay, 0, ',', '.') }}₫
                        @endif
                        @if($deposit->status == 0)
                            <small class="text-muted fw-normal fs-6 d-block">(sau khi xác nhận)</small>
                        @endif
                    </span>
                </div>
                <div class="info-row" style="border-bottom:none;">
                    <span class="info-label text-muted small"></span>
                    <small class="text-muted">
                        <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>Tổng tiền dự kiến cộng: 
                        <strong>{{ number_format($receivedAmountDisplay, 0, ',', '.') }} VNĐ</strong>
                    </small>
                </div>
            </div>
        </div>

        {{-- Status message --}}
        @if($deposit->status == 0 && !$deposit->isExpired())
            <div class="alert alert-warning d-flex align-items-center gap-2 mb-0">
                <iconify-icon icon="solar:clock-circle-linear" class="fs-5"></iconify-icon>
                @if($deposit->bank_id)
                    <span>Vui lòng chuyển khoản <strong>đúng nội dung</strong> và <strong>đúng số tiền</strong> để hệ thống tự xác nhận.</span>
                @else
                    <span>Hệ thống đang sử lý. Vui lòng đợi kết quả.</span>
                @endif
            </div>
        @elseif($deposit->status == 1)
            <div class="alert alert-success d-flex align-items-center gap-2">
                <iconify-icon icon="solar:check-circle-linear" class="fs-5"></iconify-icon>
                <strong>Hoá đơn đã được thanh toán thành công!</strong>
            </div>
        @elseif($deposit->isExpired())
            <div class="alert alert-danger d-flex align-items-center gap-2">
                <iconify-icon icon="solar:danger-circle-linear" class="fs-5"></iconify-icon>
                <strong>Hoá đơn đã hết hạn!</strong>
            </div>
        @else
            <div class="alert alert-secondary d-flex align-items-center gap-2">
                <iconify-icon icon="solar:close-circle-linear" class="fs-5"></iconify-icon>
                <strong>Hoá đơn đã bị huỷ!</strong>
            </div>
        @endif
    </div>

    {{-- ══════════════════ RIGHT COLUMN ══════════════════ --}}
    <div class="col-lg-5">
        @if($deposit->status == 0 && !$deposit->isExpired())
            @if($deposit->bank_id)
                <div class="qr-card">
                    <div class="qr-card-header">
                        <h6><iconify-icon icon="solar:qr-code-linear" class="me-2"></iconify-icon>Quét QR để thanh toán</h6>
                        <p class="small mb-0">Mở App ngân hàng / ví điện tử → Quét mã</p>
                    </div>
                    <div class="qr-card-body text-center">
                        @if($qrUrl)
                            <div class="qrcode_scan">
                                <div class="qrcode_image">
                                    <img class="image-qr-code" src="{{ $qrUrl }}" alt="QR Code thanh toán">
                                </div>
                                <div class="scan-line"></div>
                                <div class="scan-corners">
                                    <div class="corner corner-tl"></div>
                                    <div class="corner corner-tr"></div>
                                    <div class="corner corner-bl"></div>
                                    <div class="corner corner-br"></div>
                                </div>
                            </div>
                            {{-- Countdown inside QR card --}}
                            <div class="d-flex gap-3 justify-content-center mt-3">
                                <div class="countdown-box">
                                    <div id="countdown-minutes" class="countdown-value">00</div>
                                    <div class="countdown-label">Phút</div>
                                </div>
                                <div class="countdown-box">
                                    <div id="countdown-seconds" class="countdown-value">00</div>
                                    <div class="countdown-label">Giây</div>
                                </div>
                            </div>
                            <p class="mt-3 mb-0 small" style="color:rgba(255,255,255,.85);">
                                <iconify-icon icon="solar:smartphone-linear" class="me-1"></iconify-icon>Hỗ trợ hầu hết app ngân hàng và ví điện tử
                            </p>
                        @else
                            <div class="alert alert-warning text-dark">
                                <iconify-icon icon="solar:danger-circle-linear" class="me-2"></iconify-icon>Ngân hàng này không hỗ trợ QR Code
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Copy shortcuts --}}
                <div class="card mt-3">
                    <div class="card-header py-2 fw-semibold small">
                        <iconify-icon icon="solar:copy-linear" class="me-1 text-primary"></iconify-icon>Sao chép nhanh
                    </div>
                    <div class="card-body py-2 px-3">
                        <div class="copy-row">
                            <span class="info-label text-muted" style="min-width:120px;">STK</span>
                            <span class="copy-value font-monospace">{{ optional($deposit->bank)->account_number }}</span>
                            <button class="copy-btn" data-copy-text="{{ optional($deposit->bank)->account_number }}" data-copy-label="Số tài khoản">
                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                            </button>
                        </div>
                        <div class="copy-row">
                            <span class="info-label text-muted" style="min-width:120px;">Nội dung</span>
                            <span class="copy-value font-monospace">{{ $deposit->invoice_content }}</span>
                            <button class="copy-btn" data-copy-text="{{ $deposit->invoice_content }}" data-copy-label="Nội dung chuyển khoản">
                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                            </button>
                        </div>
                        <div class="copy-row" style="border-bottom:none;">
                            <span class="info-label text-muted" style="min-width:120px;">Số tiền</span>
                            <span class="copy-value font-monospace">{{ number_format($deposit->amount, 0, ',', '.') }} VNĐ</span>
                            <button class="copy-btn" data-copy-text="{{ $deposit->amount }}" data-copy-label="Số tiền">
                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                            </button>
                        </div>
                    </div>
                </div>
            @elseif($deposit->card_source_id)
                <div class="qr-card border-warning" style="background: linear-gradient(135deg, #2d2a23 0%, #1a1814 100%);">
                    <div class="qr-card-header border-warning border-opacity-25">
                        <h6 class="text-warning mb-1"><iconify-icon icon="solar:qr-code-linear" class="me-2"></iconify-icon>Mã QR Binance Pay</h6>
                        <p class="small mb-0 text-white-50">Mở App Binance → Quét mã để chuyển tiền</p>
                    </div>
                    <div class="qr-card-body text-center">
                        @if(optional($deposit->cardSource)->qr_code_url)
                            <div class="qrcode_scan bg-white p-2 rounded d-inline-block">
                                <div class="qrcode_image">
                                    <img class="image-qr-code" src="{{ asset($deposit->cardSource->qr_code_url) }}" alt="QR Code Binance Pay" style="max-width:250px;">
                                </div>
                            </div>
                        @else
                            <div class="alert bg-warning text-dark border-0">
                                <iconify-icon icon="solar:danger-circle-linear" class="me-2"></iconify-icon>Chưa có mã QR. Vui lòng chuyển tiền theo ID Binance.
                            </div>
                        @endif

                        <div class="mt-4">
                            <button type="button" id="binanceSyncBtn" class="btn btn-warning w-100 fw-bold d-flex align-items-center justify-content-center py-2">
                                <iconify-icon icon="solar:refresh-circle-linear" class="me-2 fs-5"></iconify-icon>Đồng bộ nạp tiền Binance
                            </button>
                            <div id="binance-sync-result" class="mt-2 text-start" style="display:none;"></div>
                        </div>
                        <p class="mt-3 mb-0 small text-white-50 text-start">
                            <iconify-icon icon="solar:info-circle-linear" class="me-1"></iconify-icon>Sau khi chuyển thành công trên Binance, hãy ấn nút Đồng bộ để hệ thống tự động quét và cộng tiền cho bạn!
                        </p>
                    </div>
                </div>

                {{-- Copy shortcuts for Binance --}}
                <div class="card mt-3">
                    <div class="card-header py-2 fw-semibold small bg-warning bg-opacity-10 text-warning">
                        <iconify-icon icon="solar:copy-linear" class="me-1"></iconify-icon>Sao chép nhanh
                    </div>
                    <div class="card-body py-2 px-3">
                        <div class="copy-row">
                            <span class="info-label text-muted" style="min-width:120px;">Binance ID</span>
                            <span class="copy-value font-monospace">{{ optional($deposit->cardSource)->binance_id ?? optional($deposit->cardSource)->name }}</span>
                            <button class="copy-btn" data-copy-text="{{ optional($deposit->cardSource)->binance_id ?? optional($deposit->cardSource)->name }}" data-copy-label="Binance ID">
                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                            </button>
                        </div>
                        <div class="copy-row">
                            <span class="info-label text-muted" style="min-width:120px;">Nội dung</span>
                            <span class="copy-value font-monospace text-danger fw-bold">{{ $deposit->invoice_content }}</span>
                            <button class="copy-btn" data-copy-text="{{ $deposit->invoice_content }}" data-copy-label="Nội dung">
                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                            </button>
                        </div>
                        <div class="copy-row" style="border-bottom:none;">
                            <span class="info-label text-muted" style="min-width:120px;">Số tiền</span>
                            <span class="copy-value font-monospace">{{ number_format($deposit->amount, 0, ',', '.') }} VNĐ</span>
                            <button class="copy-btn" data-copy-text="{{ $deposit->amount }}" data-copy-label="Số tiền">
                                <iconify-icon icon="solar:copy-linear" class=""></iconify-icon> Copy
                            </button>
                        </div>
                    </div>
                </div>
            @else
                {{-- Card Processing status --}}
                <div class="card text-center py-5 shadow-sm border-0" style="background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);">
                    <div class="mb-4">
                        <div class="avtar avtar-xl btn-light-warning mx-auto">
                            <iconify-icon icon="solar:refresh-circle-bold-duotone" class="f-40"></iconify-icon>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-2">Đang xử lý nạp...</h5>
                    <p class="text-muted px-4">Hệ thống đang gửi yêu cầu . Quá trình này thường mất từ 1-5 phút. Vui lòng không gửi lại nhiều lần.</p>
                    <div class="d-flex justify-content-center gap-2 mt-2">
                        <div class="spinner-grow spinner-grow-sm text-primary" role="status"></div>
                        <div class="spinner-grow spinner-grow-sm text-primary" role="status" style="animation-delay: 0.2s"></div>
                        <div class="spinner-grow spinner-grow-sm text-primary" role="status" style="animation-delay: 0.4s"></div>
                    </div>
                    <div class="mt-4 px-3">
                        <a href="{{ route('client.deposit.index') }}" class="btn btn-outline-primary w-100">
                            <iconify-icon icon="solar:history-linear" class="me-1"></iconify-icon>Xem lịch sử nạp thẻ
                        </a>
                    </div>
                </div>
            @endif
        @else
            <div class="card text-center py-5">
                @if($deposit->status == 1)
                    <iconify-icon icon="solar:check-circle-linear" style="font-size:64px;" class="text-success mb-3"></iconify-icon>
                    <h5 class="text-success fw-bold mb-2">Thanh toán thành công!</h5>
                    <p class="text-muted mb-0">Số tiền đã được cộng vào tài khoản của bạn.</p>
                @elseif($deposit->isExpired())
                    <iconify-icon icon="solar:danger-circle-linear" style="font-size:64px;" class="text-danger mb-3"></iconify-icon>
                    <h5 class="text-danger fw-bold mb-2">Hoá đơn đã hết hạn!</h5>
                    <p class="text-muted mb-4">Vui lòng tạo hoá đơn mới để tiếp tục nạp tiền.</p>
                    <a href="{{ route('client.deposit.index') }}" class="btn btn-primary mx-auto" style="width:fit-content;">
                        <iconify-icon icon="solar:add-circle-linear" class="me-1"></iconify-icon>Tạo hoá đơn mới
                    </a>
                @else
                    <iconify-icon icon="solar:close-circle-linear" style="font-size:64px;" class="text-secondary mb-3"></iconify-icon>
                    <h5 class="text-secondary fw-bold mb-2">Hoá đơn đã bị huỷ!</h5>
                    <p class="text-muted mb-0">Hoá đơn này đã bị huỷ và không thể thanh toán.</p>
                @endif
            </div>
        @endif
    </div>

</div>
@endsection

@push('styles')
<style>
    .info-row {
        display: flex;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px dashed #eee;
    }
    .info-label {
        min-width: 160px;
        color: #666;
    }
    .info-value {
        flex-grow: 1;
        font-weight: 500;
        text-align: right;
    }
    .qr-card {
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 12px;
        color: white;
        overflow: hidden;
    }
    .qr-card-header {
        padding: 15px;
        background: rgba(255,255,255,.05);
        border-bottom: 1px solid rgba(255,255,255,.1);
    }
    .qr-card-body {
        padding: 25px;
    }
    .qrcode_scan {
        background: white;
        padding: 15px;
        border-radius: 10px;
        position: relative;
        display: inline-block;
    }
    .image-qr-code {
        width: 100%;
        max-width: 250px;
    }
    .scan-line {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 2px;
        background: #5d87ff;
        box-shadow: 0 0 8px #5d87ff;
        animation: scan 2s linear infinite;
    }
    @keyframes scan {
        0% { top: 0; }
        50% { top: 100%; }
        100% { top: 0; }
    }
    .scan-corners .corner {
        position: absolute;
        width: 20px;
        height: 20px;
        border: 4px solid #5d87ff;
    }
    .corner-tl { top: -5px; left: -5px; border-right: none; border-bottom: none; }
    .corner-tr { top: -5px; right: -5px; border-left: none; border-bottom: none; }
    .corner-bl { bottom: -5px; left: -5px; border-right: none; border-top: none; }
    .corner-br { bottom: -5px; right: -5px; border-left: none; border-top: none; }
    
    .countdown-box {
        background: rgba(255,255,255,.1);
        padding: 10px;
        border-radius: 8px;
        min-width: 70px;
    }
    .countdown-value {
        font-size: 24px;
        font-weight: bold;
    }
    .countdown-label {
        font-size: 11px;
        text-transform: uppercase;
        opacity: .7;
    }
    .copy-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid #f1f1f1;
    }
    .copy-value {
        flex-grow: 1;
        font-size: 13px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .copy-btn {
        background: #f1f5f9;
        border: none;
        padding: 5px 12px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        transition: all .2s;
    }
    .copy-btn:hover {
        background: #e2e8f0;
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const meta = document.getElementById('deposit-show-meta');
        const expiresAt = meta.dataset.expiresAt;
        const checkUrl = meta.dataset.checkUrl;
        
        // Countdown
        if (expiresAt) {
            const targetDate = new Date(expiresAt).getTime();
            const minEl = document.getElementById('countdown-minutes');
            const secEl = document.getElementById('countdown-seconds');
            
            if (minEl && secEl) {
                const timer = setInterval(() => {
                    const now = new Date().getTime();
                    const diff = targetDate - now;
                    
                    if (diff <= 0) {
                        clearInterval(timer);
                        window.location.reload();
                        return;
                    }
                    
                    const minutes = Math.floor(diff / (1000 * 60));
                    const seconds = Math.floor((diff % (1000 * 60)) / 1000);
                    
                    minEl.textContent = minutes.toString().padStart(2, '0');
                    secEl.textContent = seconds.toString().padStart(2, '0');
                }, 1000);
            }
        }
        
        // Polling status
        setInterval(() => {
            $.get(checkUrl, function(res) {
                if (res.status != meta.dataset.status) {
                    window.location.reload();
                }
            });
        }, 5000);
        
        // Cancel invoice
        const cancelBtn = document.getElementById('cancelInvoiceBtn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function() {
                if (confirm('Bạn có chắc chắn muốn huỷ hoá đơn này?')) {
                    $.post(meta.dataset.cancelUrl, { _token: '{{ csrf_token() }}' }, function(res) {
                        if (res.status === 'success') {
                            quyetcoder2k3Toast.show('success', 'Thành công', res.message);
                            setTimeout(() => window.location.reload(), 1000);
                        } else {
                            quyetcoder2k3Toast.show('error', 'Lỗi', res.message);
                        }
                    });
                }
            });
        }
        
        // Copy functionality
        $('.copy-btn').on('click', function() {
            const text = $(this).data('copy-text');
            const label = $(this).data('copy-label');
            
            const tempInput = document.createElement('input');
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy');
            document.body.removeChild(tempInput);
            
            if (window.quyetcoder2k3Toast) {
                quyetcoder2k3Toast.show('success', 'Đã sao chép', 'Đã copy ' + label);
            }
        });
        
        // Binance Sync handler
        const syncBtn = document.getElementById('binanceSyncBtn');
        if (syncBtn) {
            syncBtn.addEventListener('click', function() {
                const originalHtml = syncBtn.innerHTML;
                syncBtn.disabled = true;
                syncBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Đang đồng bộ...';
                
                const resultDiv = document.getElementById('binance-sync-result');
                resultDiv.style.display = 'none';

                $.ajax({
                    url: '{{ route("client.deposit.card") }}',
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function(res) {
                        syncBtn.disabled = false;
                        syncBtn.innerHTML = originalHtml;
                        if (res.status === 'success') {
                            resultDiv.innerHTML = '<div class="alert alert-success py-2 px-3 small mb-0"><iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon>' + res.message + '</div>';
                            resultDiv.style.display = 'block';
                            if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('success', 'Thành công', res.message);
                            if (res.created > 0) {
                                setTimeout(() => window.location.reload(), 1500);
                            }
                        } else {
                            resultDiv.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0">' + res.message + '</div>';
                            resultDiv.style.display = 'block';
                        }
                    },
                    error: function(xhr) {
                        syncBtn.disabled = false;
                        syncBtn.innerHTML = originalHtml;
                        const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Có lỗi xảy ra khi đồng bộ.';
                        resultDiv.innerHTML = '<div class="alert alert-danger py-2 px-3 small mb-0">' + msg + '</div>';
                        resultDiv.style.display = 'block';
                        if (window.quyetcoder2k3Toast) quyetcoder2k3Toast.show('error', 'Lỗi', msg);
                    }
                });
            });
        }
    });
</script>
@endpush
