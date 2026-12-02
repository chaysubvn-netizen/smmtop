@extends('client.layouts.app')

@section('title', 'Trang thống kê')

@section('content')
    <div class="row">
        <div class="col-sm-6 col-lg-3 position-relative">
            <div class="card overflow-hidden position-relative">
                <div class="card-body position-relative">
                    <img src="https://cdn-icons-png.flaticon.com/128/2460/2460475.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                    <div class="dh-right-angle-1 bg-light-warning rounded-4"></div>
                    <h3 class="fw-bolder">{{ $displayBalance ?? '0đ' }}</h3>
                    <h5 class="text-muted fw-semibold">Số dư</h5>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3 position-relative">
            <div class="card overflow-hidden position-relative">
                <div class="card-body position-relative">
                    <svg style="right: 18px" class="position-absolute text-success" xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24"><path fill="currentColor" d="M12 22c-4.714 0-7.071 0-8.536-1.465C2 19.072 2 16.714 2 12s0-7.071 1.464-8.536C4.93 2 7.286 2 12 2s7.071 0 8.535 1.464C22 4.93 22 7.286 22 12s0 7.071-1.465 8.535C19.072 22 16.714 22 12 22" opacity="0.5"/><path fill="currentColor" d="M12 5.25a.75.75 0 0 1 .75.75v12a.75.75 0 0 1-1.5 0V6a.75.75 0 0 1 .75-.75m-5 3a.75.75 0 0 1 .75.75v9a.75.75 0 0 1-1.5 0V9A.75.75 0 0 1 7 8.25m10 4a.75.75 0 0 1 .75.75v5a.75.75 0 0 1-1.5 0v-5a.75.75 0 0 1 .75-.75"/></svg>
                    <div class="dh-right-angle-1 bg-light-success rounded-4"></div>
                    <h3 class="fw-bolder">{{ $displayDeposit ?? '0đ' }}</h3>
                    <h5 class="text-muted fw-semibold">Tiền nạp tháng này</h5>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3 position-relative">
            <div class="card overflow-hidden position-relative">
                <div class="card-body position-relative">
                    <svg style="right: 18px" class="position-absolute text-danger" xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24"><path fill="currentColor" d="M4.892 9.614c0-.402.323-.728.722-.728H9.47c.4 0 .723.326.723.728a.726.726 0 0 1-.723.729"/><path fill="currentColor" fill-rule="evenodd" d="M21.188 10.004q-.094-.005-.2-.004h-2.773C15.944 10 14 11.736 14 14s1.944 4 4.215 4h2.773q.106.001.2-.004c.923-.056 1.739-.757 1.808-1.737c.004-.064.004-.133.004-.197v-4.124c0-.064 0-.133-.004-.197c-.069-.98-.885-1.68-1.808-1.737m-3.217 5.063c.584 0 1.058-.478 1.058-1.067c0-.59-.474-1.067-1.058-1.067s-1.06.478-1.06 1.067c0 .59.475 1.067 1.06 1.067" clip-rule="evenodd"/><path fill="currentColor" d="M21.14 10.002c0-1.181-.044-2.448-.798-3.355a4 4 0 0 0-.233-.256c-.749-.748-1.698-1.08-2.87-1.238C16.099 5 14.644 5 12.806 5h-2.112C8.856 5 7.4 5 6.26 5.153c-1.172.158-2.121.49-2.87 1.238c-.748.749-1.08 1.698-1.238 2.87C2 10.401 2 11.856 2 13.694v.112c0 1.838 0 3.294.153 4.433c.158 1.172.49 2.121 1.238 2.87c.749.748 1.698 1.08 2.87 1.238c1.14.153 2.595.153 4.433.153h2.112c1.838 0 3.294 0 4.433-.153c1.172-.158 2.121-.49 2.87-1.238q.305-.308.526-.66c.45-.72.504-1.602.504-2.45l-.15.001h-2.774C15.944 18 14 16.264 14 14s1.944-4 4.215-4h2.773q.079 0 .151.002" opacity="0.5"/><path fill="currentColor" d="M10.101 2.572L8 3.992l-1.733 1.16C7.405 5 8.859 5 10.694 5h2.112c1.838 0 3.294 0 4.433.153q.344.045.662.114L16 4l-2.113-1.428a3.42 3.42 0 0 0-3.786 0"/></svg>
                    <div class="dh-right-angle-1 bg-light-danger rounded-4"></div>
                    <h3 class="fw-bolder">{{ number_format($totalOrders ?? 0, 0, ',', '.') }}</h3>
                    <h5 class="text-muted fw-semibold">Tổng đơn hàng</h5>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-3 position-relative">
            <div class="card overflow-hidden position-relative">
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
                    <h3 class="fw-bolder">{{ number_format($totalProductsPurchased ?? 0, 0, ',', '.') }}</h3>
                    <h5 class="text-muted fw-semibold">Sản phẩm đã mua</h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Chart + Sidebar --}}
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">Biểu đồ thống kê</h5>
                        <span class="badge bg-light-primary text-primary">6 tháng gần nhất</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="stat-chart-container">
                        <canvas id="statisticsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            {{-- Promo Card --}}
            <div class="card stat-promo-card text-white mb-3">
                <div class="card-body px-4 py-4">
                    <p class="text-white mb-1"
                        style="opacity:.7; font-size:.75rem; font-weight:600; letter-spacing:.5px; text-transform:uppercase;">
                        Dịch vụ</p>
                    <h5 class="text-white fw-bold mb-2">Tạo đơn hàng ngay</h5>
                    <p class="mb-3" style="color:rgba(255,255,255,.75); font-size:.875rem; line-height:1.5;">
                        Chọn dịch vụ phù hợp và theo dõi tiến độ thực hiện ngay trên trang này.
                    </p>
                    <a href="{{ route('client.order') }}" class="btn btn-sm btn-light fw-semibold px-3">
                        Đặt dịch vụ <i class="ti ti-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>

            {{-- Recent Orders --}}
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">Đơn gần đây</h5>
                        <a href="{{ route('client.orders') }}" class="text-primary small fw-semibold text-decoration-none">
                            Xem tất cả <i class="ti ti-arrow-right fs-13"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body p-0">
                    @forelse($recentOrders as $order)
                        <div class="stat-recent-order-item px-3 py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <div class="flex-grow-1 min-width-0">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge bg-light-primary text-primary"
                                            style="font-size:.7rem;">#{{ $order->display_id }}</span>
                                        <span class="text-muted" style="font-size:.7rem;">{{ $order->display_time }}</span>
                                    </div>
                                    <p class="mb-1 fw-semibold text-truncate small" title="{{ $order->service_name_display }}">
                                        {{ $order->service_name_display }}
                                    </p>
                                    <span class="fw-bold text-success small">{{ $order->display_charge }}</span>
                                </div>
                                <div class="flex-shrink-0">
                                    <span class="badge {{ $order->status_class }}" style="font-size:.7rem; white-space:nowrap;">
                                        {{ $order->status_label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5">
                            <div class="avtar avtar-l btn-light-secondary mx-auto mb-3">
                                <i class="ti ti-inbox f-24"></i>
                            </div>
                            <p class="text-muted small mb-0">Chưa có đơn hàng nào</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div id="clientStatisticsConfig" class="d-none" data-chart='@json($chartData)'></div>
@endsection