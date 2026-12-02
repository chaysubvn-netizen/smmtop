<div class="order-detail-modal">
    <div class="od-top">
        <div>
            <span class="od-id">#{{ $order->order_id }}</span>
            <span class="badge bg-light-{{ $order->status_badge_color }} text-{{ $order->status_badge_color }} ms-2" id="modal-status-badge-{{ $order->id }}">{{ $order->status_display_name }}</span>
            <code class="ms-2 small text-muted">API: {{ $apiOrderIdDisplay }}</code>
        </div>
        @if($isMainSite)
            <script type="application/json" id="order-status-config-{{ $order->id }}">@json($statusSelectConfig)</script>
            <div class="d-flex align-items-center gap-2">
                <div class="od-status-select-wrap" x-data="adminSimpleSelect(null, 'order-status-config-{{ $order->id }}')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                    <input type="hidden" class="inline-status-input" name="modal_status" data-order-id="{{ $order->id }}" :value="selected">
                    <div class="alpine-select alpine-select--modal">
                        <button type="button" class="alpine-select-toggle" @click="toggle()">
                            <iconify-icon icon="solar:list-bold" class="alpine-select-icon-svg"></iconify-icon>
                            <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                            <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                        </button>
                        <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                            <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                            <div class="alpine-select-options">
                                <template x-for="opt in filteredOptions" :key="opt.value">
                                    <div class="alpine-select-item" @click="selectOption(opt)">
                                        <span class="alpine-select-text" x-text="opt.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="ao-btn-save-inline save-inline-status-btn" data-order-id="{{ $order->id }}" title="Lưu trạng thái">
                    <iconify-icon icon="solar:check-read-bold"></iconify-icon>
                </button>
            </div>
        @else
            <span class="small text-muted"><iconify-icon icon="solar:info-circle-bold" class="me-1"></iconify-icon>Đồng bộ từ website mẹ</span>
        @endif
    </div>

    @if($order->status === 'Canceled' && $order->cancel_note)
        <div class="alert alert-danger py-2 px-3 mb-3 small" role="alert">
            <iconify-icon icon="solar:danger-circle-bold" class="me-2"></iconify-icon><strong>Lý do hủy:</strong> {{ $order->cancel_note }}
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-lg-4">
            <div class="od-block h-100">
                <div class="od-block__t">
                    <iconify-icon icon="solar:user-bold" class="od-ico"></iconify-icon> Người đặt
                </div>
                <div class="od-block__b">
                    <div class="fw-semibold">{{ $userName }}</div>
                    <a href="mailto:{{ $userEmailHref }}" class="small text-break">{{ $userEmail }}</a>
                    <div class="mt-1 small text-muted">
                        <span class="badge bg-primary me-1">{{ $userLevel }}</span>
                        {{ $userDisplayName }} · {{ $userPhone }}
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="od-block h-100">
                <div class="od-block__t">
                    <iconify-icon icon="solar:wallet-money-bold" class="od-ico"></iconify-icon> Tài chính
                </div>
                <div class="od-block__b">
                    <div class="od-row">
                        <span class="text-muted">Giá bán</span>
                        <span class="text-success">{{ $chargeFormatted }}</span>
                    </div>
                    <div class="od-row">
                        <span class="text-muted">Giá gốc</span>
                        <span>{{ $baseCostFormatted }}</span>
                    </div>
                    <div class="od-row od-row--sum">
                        <span>Lợi nhuận</span>
                        <span class="fw-semibold text-{{ $profitClass }}">{{ $profitFormatted }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="od-block h-100">
                <div class="od-block__t">
                    <iconify-icon icon="solar:box-bold" class="od-ico"></iconify-icon> Dịch vụ & đơn hàng
                </div>
                <div class="od-block__b">
                    <div class="d-flex gap-2 mb-2">
                        @if($platformIconUrl)
                            <img src="{{ $platformIconUrl }}" alt="" class="od-svc-img rounded" style="width:24px;height:24px;object-fit:contain;">
                        @else
                            <span class="od-svc-img od-svc-img--ph rounded d-flex align-items-center justify-content-center text-muted" style="width:24px;height:24px;"><iconify-icon icon="solar:box-bold"></iconify-icon></span>
                        @endif
                        <div class="min-w-0 flex-grow-1">
                            <p class="mb-0 small fw-semibold text-break">{{ $order->service_name_display }}</p>
                            <span class="badge bg-secondary me-1">#{{ $order->service_id_display }}</span>
                            @if($categoryName)<span class="badge bg-light text-dark">{{ $categoryName }}</span>@endif
                            @if($providerName)<span class="badge bg-info">{{ $providerName }}</span>@endif
                        </div>
                    </div>
                    <div class="mb-2">
                        <span class="small text-muted">Link</span>
                        <div class="input-group input-group-sm mt-1">
                            <input type="text" class="form-control form-control-sm bg-light" value="{{ $order->link }}" readonly>
                            <button type="button" class="btn btn-outline-secondary btn-copy-link" data-copy="{{ e($order->link) }}"><iconify-icon icon="solar:copy-bold"></iconify-icon></button>
                            <a href="{{ $order->link }}" target="_blank" rel="noopener" class="btn btn-primary"><iconify-icon icon="solar:link-square-bold"></iconify-icon></a>
                        </div>
                    </div>
                    <div class="d-flex gap-2 small">
                        <span class="text-muted">SL: <b class="text-dark">{{ $quantityFormatted }}</b></span>
                        <span class="text-muted">Ban đầu: <b class="text-dark">{{ $startCountFormatted }}</b></span>
                        <span class="text-muted">Còn: <b class="text-dark">{{ $remainsFormatted }}</b></span>
                    </div>
                    @if($order->comments)
                        <div class="mt-2">
                            <span class="small text-muted">Ghi chú (Comments)</span>
                            <pre class="od-pre small mb-0 mt-1" style="max-height: 80px; overflow-y: auto; background: #f8f9fa; padding: 5px; border-radius: 4px;">{{ $order->comments }}</pre>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($isManualProvider)
    <div class="od-block mb-3 border border-warning-subtle" style="background: #fffcf0;">
        <div class="od-block__t d-flex align-items-center justify-content-between text-warning-emphasis">
            <span><iconify-icon icon="solar:pen-new-square-bold" class="od-ico"></iconify-icon> Điều khiển đơn tay</span>
            <span class="badge bg-warning text-dark">Manual Only</span>
        </div>
        <div class="od-block__b">
            <form id="manual-order-form-{{ $order->id }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="small text-muted mb-1">Trạng thái mới</label>
                    <select name="status" class="form-select form-select-sm">
                        @foreach($statusSelectConfig['options'] as $opt)
                            <option value="{{ $opt['value'] }}" {{ $order->status === $opt['value'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="small text-muted mb-1">Số bắt đầu</label>
                    <input type="number" name="start_count" class="form-control form-control-sm" value="{{ $order->start_count }}" min="0">
                </div>
                <div class="col-md-3">
                    <label class="small text-muted mb-1">Số còn lại</label>
                    <input type="number" name="remains" class="form-control form-control-sm" value="{{ $order->remains }}" min="0">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-primary btn-sm w-100 update-manual-order-btn" data-order-id="{{ $order->id }}">Cập nhật</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if($order->is_scheduled || $order->is_dripfeed)
        <div class="od-block mb-3">
            <div class="od-block__t"><iconify-icon icon="solar:settings-bold" class="od-ico"></iconify-icon> Cấu hình</div>
            <div class="od-block__b">
                <div class="row g-2 small">
                    @if($order->is_scheduled)
                        <div class="col-auto"><span class="text-muted">Đặt lịch:</span> {{ $scheduledTimeFormatted }}</div>
                    @endif
                    @if($order->is_dripfeed)
                        <div class="col-auto"><span class="text-muted">Drip:</span> {{ $dripfeedLabel }}</div>
                        @if($dripfeedCurrentRun > 0)
                            <div class="col-12">
                                <div class="progress" style="height:4px"><div class="progress-bar bg-warning" style="width:{{ $dripfeedProgressPct }}%"></div></div>
                                <span class="small text-muted">{{ $dripfeedCurrentRun }}/{{ $dripfeedRuns }}</span>
                                @if($dripfeedNextRunFormatted)<span class="small text-warning fw-bold ms-2">Tiếp: {{ $dripfeedNextRunFormatted }}</span>@endif
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="od-block mb-3">
        <div class="od-block__t d-flex align-items-center justify-content-between">
            <span><iconify-icon icon="solar:code-bold" class="od-ico"></iconify-icon> API</span>
            <span class="badge bg-secondary">Gỡ lỗi</span>
        </div>
        <div class="od-block__b pt-0">
            <div class="row g-2">
                <div class="col-md-6">
                    <div class="od-code">
                        <div class="od-code-h">
                            Request
                            @if($order->api_data)
                                <button type="button" class="btn btn-sm btn-link p-0 text-muted copy-json-btn" data-json='@json($order->api_data)'><iconify-icon icon="solar:copy-bold"></iconify-icon></button>
                            @endif
                        </div>
                        <div class="od-code-b">
                            @if($order->api_data)
                                <div class="json-viewer small" data-json='@json($order->api_data)'></div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="od-code">
                        <div class="od-code-h">
                            Response
                            @php
                                $finalApiResponse = $order->api_response;
                                if (!$isMainSite && is_array($finalApiResponse)) {
                                    unset($finalApiResponse['provider_response']);
                                }
                            @endphp
                            @if($finalApiResponse)
                                <button type="button" class="btn btn-sm btn-link p-0 text-muted copy-json-btn" data-json='@json($finalApiResponse)'><iconify-icon icon="solar:copy-bold"></iconify-icon></button>
                            @endif
                        </div>
                        <div class="od-code-b">
                            @if($finalApiResponse)
                                <div class="json-viewer small" data-json='@json($finalApiResponse)'></div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted pt-2 border-top">
        <span>Tạo {{ $createdFormatted }}</span>
        <span>Cập nhật {{ $updatedFormatted }}</span>
    </div>

    @if($showCancelButton || $showCancelRepeatButton || $showRefillButton)
        <div class="d-flex flex-wrap gap-2 justify-content-center pt-3 mt-2 border-top">
            @if($showCancelButton)
                <button type="button" class="btn btn-danger btn-sm cancel-order-btn" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:close-circle-bold" class="me-1"></iconify-icon>Hủy đơn</button>
            @endif
            @if($showCancelRepeatButton)
                <button type="button" class="btn btn-warning btn-sm cancel-repeat-btn" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:stop-circle-bold" class="me-1"></iconify-icon>Hủy lặp lại</button>
            @endif
            @if($showRefillButton)
                <button type="button" class="btn btn-success btn-sm refill-order-btn" data-order-id="{{ $order->id }}"><iconify-icon icon="solar:refresh-bold" class="me-1"></iconify-icon>Bảo hành</button>
            @endif
        </div>
    @endif
</div>
