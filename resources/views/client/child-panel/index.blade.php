@extends('client.layouts.app')

@section('title', 'Tạo Website Riêng' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <div class="col-sm-6 col-lg-3 position-relative mb-3">
            <div class="card overflow-hidden position-relative h-100 shadow-sm border-0">
                <div class="card-body position-relative">
                    <img src="https://cdn-icons-png.flaticon.com/128/2460/2460475.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                    <div class="dh-right-angle-1 bg-light-warning rounded-4"></div>
                    <h3 class="fw-bolder">{{ $balance ?? '0đ' }}</h3>
                    <h5 class="text-muted fw-semibold">Số dư</h5>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3 position-relative mb-3">
            <div class="card overflow-hidden position-relative h-100 shadow-sm border-0">
                <div class="card-body position-relative">
                    <svg style="right: 18px" class="position-absolute text-success" xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24"><path fill="currentColor" d="M12 22c-4.714 0-7.071 0-8.536-1.465C2 19.072 2 16.714 2 12s0-7.071 1.464-8.536C4.93 2 7.286 2 12 2s7.071 0 8.535 1.464C22 4.93 22 7.286 22 12s0 7.071-1.465 8.535C19.072 22 16.714 22 12 22" opacity="0.5"/><path fill="currentColor" d="M12 5.25a.75.75 0 0 1 .75.75v12a.75.75 0 0 1-1.5 0V6a.75.75 0 0 1 .75-.75m-5 3a.75.75 0 0 1 .75.75v9a.75.75 0 0 1-1.5 0V9A.75.75 0 0 1 7 8.25m10 4a.75.75 0 0 1 .75.75v5a.75.75 0 0 1-1.5 0v-5a.75.75 0 0 1 .75-.75"/></svg>
                    <div class="dh-right-angle-1 bg-light-success rounded-4"></div>
                    <h3 class="fw-bolder">{{ $monthDeposit ?? '0đ' }}</h3>
                    <h5 class="text-muted fw-semibold">Tiền nạp tháng này</h5>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3 position-relative mb-3">
            <div class="card overflow-hidden position-relative h-100 shadow-sm border-0">
                <div class="card-body position-relative">
                    <svg style="right: 18px" class="position-absolute text-danger" xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24"><path fill="currentColor" d="M4.892 9.614c0-.402.323-.728.722-.728H9.47c.4 0 .723.326.723.728a.726.726 0 0 1-.723.729H5.614a.726.726 0 0 1-.722-.729"/><path fill="currentColor" fill-rule="evenodd" d="M21.188 10.004q-.094-.005-.2-.004h-2.773C15.944 10 14 11.736 14 14s1.944 4 4.215 4h2.773q.106.001.2-.004c.923-.056 1.739-.757 1.808-1.737c.004-.064.004-.133.004-.197v-4.124c0-.064 0-.133-.004-.197c-.069-.98-.885-1.68-1.808-1.737m-3.217 5.063c.584 0 1.058-.478 1.058-1.067c0-.59-.474-1.067-1.058-1.067s-1.06.478-1.06 1.067c0 .59.475 1.067 1.06 1.067" clip-rule="evenodd"/><path fill="currentColor" d="M21.14 10.002c0-1.181-.044-2.448-.798-3.355a4 4 0 0 0-.233-.256c-.749-.748-1.698-1.08-2.87-1.238C16.099 5 14.644 5 12.806 5h-2.112C8.856 5 7.4 5 6.26 5.153c-1.172.158-2.121.49-2.87 1.238c-.748.749-1.08 1.698-1.238 2.87C2 10.401 2 11.856 2 13.694v.112c0 1.838 0 3.294.153 4.433c.158 1.172.49 2.121 1.238 2.87c.749.748 1.698 1.08 2.87 1.238c1.14.153 2.595.153 4.433.153h2.112c1.838 0 3.294 0 4.433-.153c1.172-.158 2.121-.49 2.87-1.238q.305-.308.526-.66c.45-.72.504-1.602.504-2.45l-.15.001h-2.774C15.944 18 14 16.264 14 14s1.944-4 4.215-4h2.773q.079 0 .151.002" opacity="0.5"/><path fill="currentColor" d="M10.101 2.572L8 3.992l-1.733 1.16C7.405 5 8.859 5 10.694 5h2.112c1.838 0 3.294 0 4.433.153q.344.045.662.114L16 4l-2.113-1.428a3.42 3.42 0 0 0-3.786 0"/></svg>
                    <div class="dh-right-angle-1 bg-light-danger rounded-4"></div>
                    <h3 class="fw-bolder">{{ $totalDeposit ?? '0đ' }}</h3>
                    <h5 class="text-muted fw-semibold">Tổng nạp</h5>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3 position-relative mb-3">
            <div class="card overflow-hidden position-relative h-100 shadow-sm border-0">
                <div class="card-body position-relative">
                    <span class="position-absolute"
                    style="
                        right: 18px;
                        width: 36px !important;
                        height: 36px !important;
                        flex-shrink: 0;
                        display: inline-flex;
                        background: linear-gradient(135deg, #8E33FF 0%, #5119B7 100%);
                        mask: url(https://pub-c5e31b5cdafb419fb247a8ac2e78df7a.r2.dev/public/assets/icons/courses/ic-courses-certificates.svg) center center / contain no-repeat;">
                    </span>
                    <div class="dh-right-angle-1 bg-light-purple rounded-4"></div>
                    <h3 class="fw-bolder">{{ $memberName ?? 'Thành viên' }}</h3>
                    <h5 class="text-muted fw-semibold">{{ $memberRank ?? 'Cấp bậc' }}</h5>
                </div>
            </div>
        </div>

        <div class="col-12">
            @if($site && $site->child_panel_enabled)
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-0 py-4 px-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h4 class="mb-1 text-dark fw-bold">Quản lý Child Panel</h4>
                                <p class="text-muted small mb-0">Theo dõi và gia hạn các dịch vụ của bạn</p>
                            </div>
                            <a href="{{ route('client.child-panel.create') }}"
                                class="btn btn-primary d-flex align-items-center px-4 py-2 fw-bold shadow-sm rounded-pill">
                                <iconify-icon icon="solar:add-circle-linear" class="me-2 fs-5"></iconify-icon>Tạo ngay
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-modern align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4 py-3">DOMAIN / TRẠNG THÁI</th>
                                        <th class="py-3 text-center">CLOUD FLARE</th>
                                        <th class="py-3 text-center">NGÀY HẾT HẠN</th>
                                        <th class="py-3">MÃ KÍCH HOẠT</th>
                                        <th class="pe-4 py-3 text-end">HÀNH ĐỘNG</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($panels as $panel)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center">
                                                    <div
                                                        class="avtar avtar-s bg-light-primary text-primary me-3 flex-shrink-0 rounded-3">
                                                        <iconify-icon icon="solar:globus-linear" class=""></iconify-icon>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-1 text-dark fw-bold">{{ $panel->domain }}</h6>
                                                        <span
                                                            class="badge bg-light-{{ $panel->status_badge_color }} text-{{ $panel->status_badge_color }} border-0 rounded-pill px-3 py-1"
                                                            style="font-size: 0.6rem; font-weight: 700;">
                                                            {{ strtoupper($panel->status_display_name) }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if($panel->cloudflare_status)
                                                    <span
                                                        class="badge-soft badge bg-light-{{ $panel->cloudflare_status == 'active' ? 'success' : 'warning' }} text-{{ $panel->cloudflare_status == 'active' ? 'success' : 'warning' }} rounded-pill px-3 py-2"
                                                        style="font-size: 0.7rem;">
                                                        <iconify-icon
                                                            icon="solar:{{ $panel->cloudflare_status == 'active' ? 'check-circle' : 'clock-circle' }}-linear"
                                                            class="me-1"></iconify-icon>
                                                        {{ $panel->cloudflare_status == 'active' ? 'Đã kích hoạt' : 'Chờ trỏ NS' }}
                                                    </span>
                                                    @if($panel->cloudflare_status != 'active')
                                                        <br>
                                                        <button type="button" class="btn btn-link btn-sm p-0 mt-1 text-primary sync-cf-btn"
                                                            data-id="{{ $panel->id }}" data-domain="{{ $panel->domain }}"
                                                            title="Tải lại trạng thái Cloudflare" style="font-size: 0.7rem;">
                                                            <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Tải lại CF
                                                        </button>
                                                    @endif
                                                @else
                                                    <span class="text-muted small"><em>Đang cập nhật...</em></span>
                                                    <br>
                                                    <button type="button" class="btn btn-link btn-sm p-0 mt-1 text-primary sync-cf-btn"
                                                        data-id="{{ $panel->id }}" data-domain="{{ $panel->domain }}"
                                                        title="Tải lại trạng thái Cloudflare" style="font-size: 0.7rem;">
                                                        <iconify-icon icon="solar:restart-linear" class="me-1"></iconify-icon>Tải lại CF
                                                    </button>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <div
                                                    class="fw-bold {{ $panel->expires_at && $panel->expires_at->isPast() ? 'text-danger' : 'text-dark' }}">
                                                    {{ $panel->expires_at ? $panel->expires_at->format('d/m/Y') : 'N/A' }}
                                                </div>
                                                <small class="text-muted"
                                                    style="font-size: 0.65rem;">{{ $panel->expires_at ? $panel->expires_at->diffForHumans() : '' }}</small>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center bg-light rounded-pill px-3 py-2 border border-dashed"
                                                    style="width: fit-content; min-width: 140px;">
                                                    <span
                                                        class="text-truncate small font-monospace me-2 text-dark opacity-75 fw-bold">{{ substr(auth()->user()->api_key, 0, 8) }}...</span>
                                                    <a href="javascript:void(0)" class="text-primary copy-key-btn ms-auto"
                                                        data-key="{{ auth()->user()->api_key }}" title="Sao chép">
                                                        <iconify-icon icon="solar:copy-linear" class="fs-5"></iconify-icon>
                                                    </a>
                                                </div>
                                            </td>
                                            <td class="pe-4 text-end">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button type="button"
                                                        class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 fw-bold get-ns-btn"
                                                        data-id="{{ $panel->id }}" data-domain="{{ $panel->domain }}">
                                                        <iconify-icon icon="solar:shield-keyhole-linear"
                                                            class="me-2"></iconify-icon>Xem NS
                                                    </button>
                                                    <button type="button"
                                                        class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-bold renew-panel shadow-sm"
                                                        data-panel-id="{{ $panel->id }}" data-panel-domain="{{ $panel->domain }}">
                                                        <iconify-icon icon="solar:restart-linear" class="me-2"></iconify-icon>Gia
                                                        hạn
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5">
                                                <div class="py-4">
                                                    <div
                                                        class="avtar avtar-xl bg-light-primary text-primary mx-auto mb-4 rounded-circle">
                                                        <iconify-icon icon="solar:box-linear" class="fs-1"></iconify-icon>
                                                    </div>
                                                    <h5 class="text-dark fw-bold mb-2">Chưa có Child Panel nào</h5>
                                                    <p class="text-muted mb-4">Hệ thống của bạn sẽ xuất hiện tại đây sau khi bạn
                                                        đăng ký dịch vụ.</p>
                                                    <a href="{{ route('client.child-panel.create') }}"
                                                        class="btn btn-primary px-5 py-3 rounded-pill fw-bold shadow">
                                                        <iconify-icon icon="solar:add-circle-linear" class="me-2"></iconify-icon>Bắt
                                                        đầu ngay
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-warning border-0 rounded-4 shadow-sm py-4 px-4 d-flex align-items-center">
                    <div class="avtar avtar-m bg-warning text-white me-4 rounded-circle">
                        <iconify-icon icon="solar:danger-triangle-linear" class="fs-3"></iconify-icon>
                    </div>
                    <div>
                        <h5 class="mb-1 text-dark fw-bold">Dịch vụ đang bảo trì</h5>
                        <p class="mb-0 text-dark opacity-75">Tính năng tạo website hiện chưa khả dụng trên tài khoản của bạn.
                            Vui lòng quay lại sau.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection