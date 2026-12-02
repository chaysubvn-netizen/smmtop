<div class="card mb-3 mobile-order-card">
    <div class="card-body p-3">
        <!-- Header: Order ID, Status, Price -->
        <div class="mb-3 pb-3 border-bottom">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-1 flex-wrap mb-2">
                        <div class="form-check order-checkbox-wrapper mb-0 d-flex align-items-center">
                            <input class="form-check-input order-checkbox"
                                   type="checkbox"
                                   value="{{ $order->order_id }}"
                                   id="order-checkbox-mobile-{{ $order->id }}"
                                   data-order-code="{{ $order->order_id }}">
                            <label class="form-check-label" for="order-checkbox-mobile-{{ $order->id }}"></label>
                        </div>
                        <span class="badge bg-light-primary">#{{ $order->order_id }}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary copy-order-code-btn"
                                data-order-code="{{ $order->order_id }}"
                                title="Copy mã đơn hàng">
                            <iconify-icon icon="solar:copy-linear" class=""></iconify-icon>
                        </button>
                        <span class="badge bg-light-{{ $order->status_badge }} text-{{ $order->status_badge }}">{{ $order->status_label }}</span>
                        @if ($order->status === 'Canceled' && $order->cancel_note)
                            <button type="button" class="cancel-reason-btn show-cancel-reason-btn"
                                    data-order-id="{{ $order->id }}"
                                    data-cancel-note="{{ $order->cancel_note_encoded }}"
                                    title="Xem lý do hủy">
                                <iconify-icon icon="solar:info-circle-linear" class="ti-info-circle me-1"></iconify-icon><span class="cancel-reason-text">Lý do hủy</span>
                            </button>
                        @endif
                    </div>
                    @if ($order->status === 'Canceled' && $order->cancel_note)
                        <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3 p-2 mb-0 d-inline-block" style="font-size: 0.7rem;">
                            <iconify-icon icon="solar:info-circle-linear" class="ti-info-circle me-1"></iconify-icon>{{ $order->cancel_note_short }}
                        </div>
                    @endif
                </div>
                <div class="text-end ms-2">
                    <div class="fw-bold text-success">{{ $order->charge_label }}</div>
                </div>
            </div>
        </div>

        <!-- Service Info -->
        <div class="mb-3">
            <div class="d-flex align-items-center mb-2">
                @if ($order->platform_icon_url)
                    <img src="{{ $order->platform_icon_url }}" alt="{{ $order->platform_name }}"
                        class="rounded me-2"
                        style="width: 24px; height: 24px; object-fit: cover;">
                @else
                    <div class="avtar avtar-xs btn-light-primary me-2">
                        <iconify-icon icon="solar:devices-linear" class="ti-devices f-10"></iconify-icon>
                    </div>
                @endif
                <div class="flex-grow-1">
                    <div class="fw-semibold small">ID: {{ $order->service_id_display }}</div>
                    <div class="text-muted small">{{ $order->service_name_short_mobile }}</div>
                </div>
            </div>
        </div>

        <!-- Link -->
        <div class="mb-3">
            <small class="text-muted d-block mb-1">Liên kết:</small>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ $order->link }}" target="_blank" class="text-primary small text-decoration-none d-inline-flex align-items-center flex-grow-1">
                    <iconify-icon icon="solar:square-share-line-linear" class="me-1"></iconify-icon>
                    <span class="text-break">{{ $order->link_short_mobile }}</span>
                </a>
                <button type="button" class="btn btn-sm btn-outline-primary copy-order-link-btn"
                        data-order-link="{{ $order->link }}"
                        title="Copy link đơn hàng">
                    <iconify-icon icon="solar:copy-linear" class=""></iconify-icon>
                </button>
            </div>
        </div>

        <!-- Comments Button -->
        @if ($order->comments)
            <div class="mb-3">
                <button type="button" class="btn btn-outline-info btn-sm fw-semibold show-comments-btn"
                    data-order-id="{{ $order->order_id }}"
                    data-comments="{{ $order->comments_encoded }}">
                    <iconify-icon icon="solar:message-circle-linear" class="ti-message-circle me-1"></iconify-icon>Xem bình luận
                </button>
            </div>
        @endif

        <!-- Stats: Quantity, Start, Remains -->
        <div class="row g-2 mb-3">
            <div class="col-4">
                <div class="text-center p-2 bg-light rounded">
                    <small class="text-muted d-block mb-1">Số lượng</small>
                    <span class="fw-semibold d-block">{{ $order->quantity_label }}</span>
                </div>
            </div>
            <div class="col-4">
                <div class="text-center p-2 bg-light rounded">
                    <small class="text-muted d-block mb-1">Ban đầu</small>
                    <span class="fw-semibold d-block">{{ $order->start_count_label }}</span>
                </div>
            </div>
            <div class="col-4">
                <div class="text-center p-2 bg-light rounded">
                    <small class="text-muted d-block mb-1">Còn lại</small>
                    <span class="fw-semibold d-block">{{ $order->remains_label }}</span>
                </div>
            </div>
        </div>

        <!-- Time Info -->
        <div class="mb-3">
            <div class="row g-2">
                <div class="col-6">
                    <small class="text-muted d-block mb-1">Đặt hàng:</small>
                    <span class="small">{{ $order->created_at_label }}</span>
                </div>
                <div class="col-6">
                    <small class="text-muted d-block mb-1">Cập nhật:</small>
                    <span class="small">{{ $order->updated_at_label }}</span>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="d-flex gap-2 mt-3 pt-3 border-top">
            @if ($order->service && $order->service->cancel && $order->status_lower !== 'canceled' && $order->status_lower !== 'completed')
                <button type="button" class="btn btn-danger btn-sm flex-fill cancel-order-btn"
                    data-order-id="{{ $order->order_id }}">
                    <iconify-icon icon="solar:close-circle-linear" class="ti-x me-1"></iconify-icon>Hủy
                </button>
            @endif
            @if ($order->service && $order->service->refill && $order->status_lower === 'completed')
                <button type="button" class="btn btn-success btn-sm flex-fill refill-order-btn"
                    data-order-id="{{ $order->order_id }}">
                    <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Bảo hành
                </button>
            @endif
        </div>
    </div>
</div>
