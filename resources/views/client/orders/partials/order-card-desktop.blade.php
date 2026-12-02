<div class="col-12">
    <div class="card border border-1 hover-shadow-sm transition-all">
        <div class="card-body p-3">
            <div class="row align-items-center">
                <!-- Left: Main Info -->
                <div class="col-lg-7">
                    <div class="d-flex align-items-start gap-3">
                        <div class="flex-shrink-0 d-flex align-items-center" style="padding-top: 2px;">
                            <div class="form-check order-checkbox-wrapper mb-0">
                                <input class="form-check-input order-checkbox"
                                       type="checkbox"
                                       value="{{ $order->order_id }}"
                                       id="order-checkbox-{{ $order->id }}"
                                       data-order-code="{{ $order->order_id }}">
                                <label class="form-check-label" for="order-checkbox-{{ $order->id }}"></label>
                            </div>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-light-primary">#{{ $order->order_id }}</span>
                                <button type="button" class="btn btn-sm btn-outline-primary copy-order-code-btn"
                                        data-order-code="{{ $order->order_id }}"
                                        title="Copy mã đơn hàng">
                                    <iconify-icon icon="solar:copy-linear" class=""></iconify-icon>
                                </button>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="badge bg-light-{{ $order->status_badge }} text-{{ $order->status_badge }}">
                                    {{ $order->status_label }}
                                </span>
                                @if ($order->status === 'Canceled' && $order->cancel_note)
                                    <button type="button" class="cancel-reason-btn show-cancel-reason-btn"
                                            data-order-id="{{ $order->id }}"
                                            data-cancel-note="{{ htmlspecialchars($order->cancel_note, ENT_QUOTES, 'UTF-8') }}"
                                            title="Xem lý do hủy">
                                        <iconify-icon icon="solar:info-circle-linear" class="ti-info-circle"></iconify-icon>
                                    </button>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                @if ($order->platform_icon_url)
                                    <img src="{{ $order->platform_icon_url }}" alt="{{ $order->platform_name }}"
                                        class="rounded" style="width: 20px; height: 20px; object-fit: cover;">
                                @endif
                                <span class="fw-semibold small">ID: {{ $order->service_id_display }}</span>
                                <span class="text-muted small">•</span>
                                <span class="text-muted small">{{ $order->service_name_short }}</span>
                            </div>
                            <div class="mb-2 d-flex align-items-center gap-2">
                                <a href="{{ $order->link }}" target="_blank" class="text-primary text-decoration-none small flex-grow-1" title="{{ $order->link }}">
                                    <iconify-icon icon="solar:square-share-line-linear" class="me-1"></iconify-icon>{{ $order->link_short }}
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-primary copy-order-link-btn"
                                        data-order-link="{{ $order->link }}"
                                        title="Copy link đơn hàng">
                                    <iconify-icon icon="solar:copy-linear" class=""></iconify-icon>
                                </button>
                            </div>
                            @if ($order->comments)
                                <div class="mb-2">
                            <button type="button" class="btn btn-outline-info btn-sm fw-semibold show-comments-btn"
                                    data-order-id="{{ $order->order_id }}"
                                    data-comments="{{ $order->comments_encoded }}"
                                    title="Xem bình luận">
                                        <iconify-icon icon="solar:message-circle-linear" class="ti-message-circle me-1"></iconify-icon>Xem bình luận
                                    </button>
                                </div>
                            @endif
                            @if ($order->status === 'Canceled' && $order->cancel_note)
                                <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3 p-2 mt-2 mb-0 d-inline-block" style="font-size: 0.75rem;">
                                    <iconify-icon icon="solar:info-circle-linear" class="ti-info-circle me-1"></iconify-icon>{{ $order->cancel_note_short }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <!-- Right: Stats & Actions -->
                <div class="col-lg-5">
                    <div class="row g-2">
                        <div class="col-6 col-xl-3">
                            <div class="text-muted small mb-1">Thanh toán</div>
                            <div class="fw-semibold text-success">{{ $order->charge_label }}</div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="text-muted small mb-1">Số lượng</div>
                            <div class="fw-semibold">{{ $order->quantity_label }}</div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="text-muted small mb-1">Ban đầu</div>
                            <div class="fw-semibold">{{ $order->start_count_label }}</div>
                        </div>
                        <div class="col-6 col-xl-3">
                            <div class="text-muted small mb-1">Còn lại</div>
                            <div class="fw-semibold">{{ $order->remains_label }}</div>
                        </div>
                    </div>
                    <div class="row g-2 mt-2">
                        <div class="col-6">
                            <div class="text-muted small mb-1">Đặt hàng</div>
                            <div class="fw-semibold small">{{ $order->created_at_label }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small mb-1">Cập nhật</div>
                            <div class="fw-semibold small">{{ $order->updated_at_label }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-3 flex-wrap">
                        @if ($order->service && $order->service->cancel && $order->status_lower !== 'canceled' && $order->status_lower !== 'completed')
                            <button type="button" class="btn btn-danger btn-sm fw-semibold cancel-order-btn"
                                data-order-id="{{ $order->order_id }}" title="Hủy đơn hàng">
                                <iconify-icon icon="solar:close-circle-linear" class="ti-x me-1"></iconify-icon>Hủy
                            </button>
                        @endif
                        @if ($order->service && $order->service->refill && $order->status_lower === 'completed')
                            <button type="button" class="btn btn-success btn-sm fw-semibold refill-order-btn"
                                data-order-id="{{ $order->order_id }}" title="Bảo hành đơn hàng">
                                <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Bảo hành
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
