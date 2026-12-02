<div class="order-detail-modal p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <span class="fw-bold fs-5">#{{ $order->order_id }}</span>
            <span class="badge bg-{{ $badgeColor }} ms-2">{{ $displayName }}</span>
        </div>
        <span class="small text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</span>
    </div>

    @if ($order->status === 'Canceled' && $order->cancel_note)
        <div class="alert alert-danger py-2 px-3 mb-3 small" role="alert">
            <iconify-icon icon="solar:danger-circle-bold" class="me-2"></iconify-icon><strong>Lý do hủy:</strong>
            {{ $order->cancel_note }}
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12">
            <div class="p-3 bg-light rounded-3 border">
                <div class="d-flex align-items-center gap-3 mb-3">
                    @php
                        $platform = $order->service && $order->service->category && $order->service->category->platform ? $order->service->category->platform : null;
                        $platformIcon = $platform && $platform->icon ? asset($platform->icon) : null;
                    @endphp
                    @if ($platformIcon)
                        <img src="{{ $platformIcon }}" alt="" class="rounded"
                            style="width: 36px; height: 36px; object-fit: contain;">
                    @else
                        <div class="rounded bg-secondary-subtle d-flex align-items-center justify-content-center"
                            style="width: 36px; height: 36px;">
                            <iconify-icon icon="solar:box-minimalistic-linear" class="fs-5 text-muted"></iconify-icon>
                        </div>
                    @endif
                    <div>
                        <h6 class="mb-0 fw-semibold">
                            {{ $order->service_name_display ?? ($order->service ? $order->service->name : '-') }}
                        </h6>
                        <span class="small text-muted">ID Dịch vụ: #{{ $order->service_id_display }}</span>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="small text-muted mb-1">Link/Địa chỉ nhận</label>
                    <div
                        style="display: flex; align-items: stretch; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">
                        <input type="text" class="border-0 bg-transparent flex-grow-1" value="{{ $order->link }}"
                            readonly
                            style="font-size: 13.5px; height: 38px; padding: 0 12px; color: #334155; outline: none; box-shadow: none;">
                        <button type="button"
                            class="border-0 copy-link-btn d-flex align-items-center justify-content-center"
                            data-copy="{{ $order->link }}"
                            style="background: #f8fafc; border-left: 1px solid #e2e8f0; width: 42px; cursor: pointer; padding: 0;"
                            title="Copy link">
                            <iconify-icon icon="solar:copy-linear"
                                style="color: #64748b; font-size: 17px;"></iconify-icon>
                        </button>
                        <a href="{{ $order->link }}" target="_blank" rel="noopener"
                            class="d-flex align-items-center justify-content-center"
                            style="background: var(--bs-primary, #4680ff); color: #fff; width: 42px; text-decoration: none;"
                            title="Mở liên kết">
                            <iconify-icon icon="solar:link-square-linear" style="font-size: 17px;"></iconify-icon>
                        </a>
                    </div>
                </div>

                <div class="row g-2 text-center">
                    <div class="col-4">
                        <div class="p-2 bg-white rounded border">
                            <span class="small text-muted d-block" style="font-size: 11px;">Số lượng</span>
                            <span class="fw-bold text-dark">{{ number_format($order->quantity, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-white rounded border">
                            <span class="small text-muted d-block" style="font-size: 11px;">Ban đầu</span>
                            <span
                                class="fw-bold text-dark">{{ number_format($order->start_count ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 bg-white rounded border">
                            <span class="small text-muted d-block" style="font-size: 11px;">Còn lại</span>
                            <span
                                class="fw-bold text-dark">{{ number_format($order->remains ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
                @if($order->comments)
                    <div class="mt-2 text-start">
                        <span class="small text-muted d-block mb-1" style="font-size: 11px;">Ghi chú/Nội dung:</span>
                        <pre class="mb-0 p-2 bg-white rounded border small text-break"
                            style="white-space: pre-wrap; font-family: inherit; font-size: 12px; max-height: 150px; overflow-y: auto;">{{ $order->comments }}</pre>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-12">
            <div class="px-3 py-2 bg-white rounded-3 border d-flex justify-content-between align-items-center">
                <span class="text-muted small"><iconify-icon icon="solar:wallet-money-linear"
                        class="me-1 text-primary"></iconify-icon>Tổng cộng:</span>
                <span class="fw-bold text-success fs-5">{{ number_format($order->charge, 0, ',', '.') }} đ</span>
            </div>
        </div>
    </div>

    <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center opacity-75">
        <span class="small text-muted" style="font-size: 11px;">Cập nhật cuối:
            {{ $order->updated_at->format('d/m/Y H:i') }}</span>
        <code class="small text-muted" style="font-size: 11px;">ID Hệ thống: #{{ $order->id }}</code>
    </div>
</div>