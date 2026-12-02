@extends('admin.layouts.app')

@section('title', 'Dashboard - Admin')

@section('content')
    @if(!isset($site) || (isset($site) && $site->main_site))
        <div class="row mb-4" id="system-info-card">
            <div class="col-12">
                <div class="card shadow-sm border-0 mb-0">
                    <div class="card-body p-3">
                        <div
                            class="d-flex align-items-start align-items-md-center justify-content-between flex-column flex-md-row border-bottom pb-2 mb-3">
                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                <i class="ti ti-bell-ringing text-warning fs-4 me-2"></i>
                                <h6 class="mb-0 fw-bold">SMM Panel V2 - Version {{ config('updater.version', '1.0.0') }}</h6>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button"
                                    class="btn btn-sm btn-info text-white d-flex align-items-center border-0 px-2 shadow-sm"
                                    onclick="checkSystemUpdate()" id="btn-check-update">
                                    <i class="ti ti-refresh me-1"></i> Kiểm tra
                                </button>
                                <button type="button"
                                    class="btn btn-sm text-white d-flex align-items-center border-0 px-2 shadow-sm"
                                    style="background-color: #ffb822;" onclick="hideSystemInfoCard()">
                                    <i class="ti ti-eye-off me-1"></i> Ẩn trong 24 giờ
                                </button>
                            </div>
                        </div>

                        <div id="update-content-area">
                            <div class="text-center py-4 text-muted">
                                <i class="ti ti-speakerphone fs-1 mb-2 text-light"></i>
                                <p class="mb-0 fs-14">Nhấn nút "Kiểm tra cập nhật" để xem thông báo mới nhất từ máy
                                    chủ SMM.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ========== USER STATISTICS ========== -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-users f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng thành viên</p>
                            <h5 class="mb-0">{{ number_format($totalUsers, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-user-plus f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đăng ký hôm nay</p>
                            <h5 class="mb-0">{{ number_format($usersToday, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-calendar-event f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đăng ký tuần này</p>
                            <h5 class="mb-0">{{ number_format($usersThisWeek, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-calendar-stats f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đăng ký tháng này</p>
                            <h5 class="mb-0">{{ number_format($usersThisMonth, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-12">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Tổng số dư thành viên</p>
                            <h4 class="mb-0 text-primary fw-bold">{{ number_format($totalUserBalance, 0, ',', '.') }}₫</h4>
                        </div>
                        <div class="avtar avtar-s btn-light-primary">
                            <i class="ti ti-wallet f-24"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== DEPOSIT STATISTICS ========== -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-wallet f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng nạp tiền</p>
                            <h5 class="mb-0">{{ number_format($totalDeposits, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-calendar f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Nạp hôm nay</p>
                            <h5 class="mb-0">{{ number_format($depositsToday, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-calendar-event f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Nạp tuần này</p>
                            <h5 class="mb-0">{{ number_format($depositsThisWeek, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-calendar-stats f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Nạp tháng này</p>
                            <h5 class="mb-0">{{ number_format($depositsThisMonth, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ORDER STATISTICS ========== -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border border-dashed h-100 mb-0">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-shopping-cart f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <p class="text-muted mb-0 small">Tổng đơn</p>
                            <h6 class="mb-0">{{ number_format($totalOrders, 0, ',', '.') }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border border-dashed h-100 mb-0">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-calendar f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <p class="text-muted mb-0 small">Hôm nay</p>
                            <h6 class="mb-0">{{ number_format($ordersToday, 0, ',', '.') }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border border-dashed h-100 mb-0">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-clock f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <p class="text-muted mb-0 small">Đang chờ</p>
                            <h6 class="mb-0">{{ number_format($ordersPending, 0, ',', '.') }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border border-dashed h-100 mb-0">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-refresh f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <p class="text-muted mb-0 small">Xử lý</p>
                            <h6 class="mb-0">{{ number_format($ordersProcessing, 0, ',', '.') }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border border-dashed h-100 mb-0">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-player-play f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <p class="text-muted mb-0 small">Đang chạy</p>
                            <h6 class="mb-0">{{ number_format($ordersInProgress, 0, ',', '.') }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card border border-dashed h-100 mb-0">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-circle-check f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-2">
                            <p class="text-muted mb-0 small">Hoàn thành</p>
                            <h6 class="mb-0">{{ number_format($ordersCompleted, 0, ',', '.') }}</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== FINANCIAL STATISTICS ========== -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-currency-dollar f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng doanh thu</p>
                            <h5 class="mb-0">{{ number_format($totalRevenue, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-credit-card f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng chi tiêu</p>
                            <h5 class="mb-0">{{ number_format($totalUserSpending, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-chart-line f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Lợi nhuận</p>
                            <h5 class="mb-0 {{ $totalProfit >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($totalProfit, 0, ',', '.') }}₫
                            </h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-credit-card f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng nạp (Cashflow)</p>
                            <h5 class="mb-0">{{ number_format($totalCashflowDeposit, 0, ',', '.') }}₫</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== TICKET STATISTICS ========== -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-primary">
                                <i class="ti ti-ticket f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng tickets</p>
                            <h5 class="mb-0">{{ number_format($totalTickets, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-warning">
                                <i class="ti ti-refresh f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đang mở</p>
                            <h5 class="mb-0">{{ number_format($ticketsOpen, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-refresh f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đang xử lý</p>
                            <h5 class="mb-0">{{ number_format($ticketsInProgress, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-check f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Đã giải quyết</p>
                            <h5 class="mb-0">{{ number_format($ticketsResolved, 0, ',', '.') }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ACTIVITY LOG & SERVICE UPDATE STATISTICS ========== -->
    <div class="row mb-4">
        <div class="col-xl-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-activity me-2"></i>Thống kê nhật ký hoạt động
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Tổng nhật ký</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($totalActivityLogs, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Hôm nay</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($activityLogsToday, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Tuần này</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($activityLogsThisWeek, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Tháng này</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($activityLogsThisMonth, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                    </div>
                    @if($activityByType->count() > 0)
                        <div class="mt-3 pt-3 border-top">
                            <p class="text-muted mb-2 small fw-medium">Hoạt động theo loại:</p>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($activityByType as $activity)
                                    <span class="badge bg-light-primary text-primary">
                                        {{ $activity->activity_type }}: {{ $activity->count }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-refresh me-2"></i>Thống kê cập nhật dịch vụ
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Tổng cập nhật</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($totalServiceUpdates, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Hôm nay</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($serviceUpdatesToday, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Tuần này</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($serviceUpdatesThisWeek, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1 small">Tháng này</p>
                                <h4 class="mb-0 fw-bold">{{ number_format($serviceUpdatesThisMonth, 0, ',', '.') }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== MONTHLY CHARTS ========== -->
    <div class="row mb-4">
        <!-- Deposit Chart -->
        <div class="col-xl-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-chart-line me-2"></i>Thống kê nạp tiền theo tháng
                    </h5>
                </div>
                <div class="card-body">
                    <div style="position: relative; height: 300px;">
                        <canvas id="depositChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Chart -->
        <div class="col-xl-6 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-chart-bar me-2"></i>Thống kê đơn hàng theo tháng
                    </h5>
                </div>
                <div class="card-body">
                    <div style="position: relative; height: 300px;">
                        <canvas id="orderChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== RECENT DATA ========== -->
    <div class="row">
        <!-- Recent Orders -->
        <div class="col-xl-4 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-shopping-cart me-2"></i>Đơn hàng gần đây
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">ID</th>
                                    <th class="text-muted small">Khách hàng</th>
                                    <th class="text-muted small text-end">Giá</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentOrders as $order)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $order->order_id }}</span></td>
                                        <td>
                                            @if($order->user)
                                                <a href="{{ route('admin.users.show', $order->user->id) }}" class="text-primary">
                                                    {{ $order->user->username ?? $order->user->name }}
                                                </a>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold">{{ number_format($order->charge, 0, ',', '.') }}₫</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted">Chưa có đơn hàng</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="col-xl-4 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-users me-2"></i>Thành viên mới
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Tên</th>
                                    <th class="text-muted small">Email</th>
                                    <th class="text-muted small text-end">Ngày đăng ký</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentUsers as $user)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-xs btn-light-primary me-2">
                                                    <i class="ti ti-user f-12"></i>
                                                </div>
                                                <a href="{{ route('admin.users.show', $user->id) }}" class="text-primary">
                                                    {{ $user->name ?? $user->username }}
                                                </a>
                                            </div>
                                        </td>
                                        <td><span class="text-muted small">{{ Str::limit($user->email, 20) }}</span></td>
                                        <td class="text-end"><span
                                                class="text-muted small">{{ $user->created_at->format('d/m/Y') }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted">Chưa có thành viên</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Tickets -->
        <div class="col-xl-4 mb-3">
            <div class="card border border-dashed">
                <div class="card-header border-bottom">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-ticket me-2"></i>Tickets gần đây
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Mã</th>
                                    <th class="text-muted small">Tiêu đề</th>
                                    <th class="text-muted small text-end">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentTickets as $ticket)
                                    <tr>
                                        <td><span class="badge bg-light-primary">{{ $ticket->ticket_number }}</span></td>
                                        <td>
                                            <a href="{{ route('admin.tickets.show', $ticket->id) }}" class="text-primary">
                                                {{ Str::limit($ticket->title, 20) }}
                                            </a>
                                        </td>
                                        <td class="text-end">
                                            <span
                                                class="badge bg-light-{{ $ticket->status_badge_color }} text-{{ $ticket->status_badge_color }}">
                                                {{ $ticket->status_display_name }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted">Chưa có ticket</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

{{-- Chart data for admin-dashboard.js --}}
<script type="application/json" id="dashboard-chart-data">
{!! json_encode(['labels' => $monthlyLabels, 'deposits' => $monthlyDeposits, 'orders' => $monthlyOrders]) !!}
</script>

@if(!isset($site) || (isset($site) && $site->main_site))
    @push('scripts')
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                const hiddenUntil = localStorage.getItem('hideSystemInfoUntil');
                const now = new Date().getTime();
                let isHidden = false;
                
                if (hiddenUntil && now < parseInt(hiddenUntil)) {
                    document.getElementById('system-info-card').style.display = 'none';
                    isHidden = true;
                } else {
                    // Tự động kiểm tra ngay khi load xong trang nếu không bị ẩn
                    checkSystemUpdate();
                }

                // Nếu đang bị ẩn, check ngầm xem có phiên bản mới thì gỡ ẩn
                if (isHidden) {
                    fetch('{{ route("admin.system-settings.check-update") }}')
                        .then(res => res.json())
                        .then(res => {
                            if (res.status === 'success' && res.has_update) {
                                localStorage.removeItem('hideSystemInfoUntil');
                                document.getElementById('system-info-card').style.display = '';
                                checkSystemUpdate(res);
                            }
                        })
                        .catch(e => console.log('Background check failed'));
                }
            });

            function hideSystemInfoCard() {
                const hideTime = new Date().getTime() + (24 * 60 * 60 * 1000); // 24 hours
                localStorage.setItem('hideSystemInfoUntil', hideTime);
                document.getElementById('system-info-card').style.display = 'none';
            }

            function checkSystemUpdate(prefetchedObj = null) {
                const contentArea = document.getElementById('update-content-area');
                const btnCheck = document.getElementById('btn-check-update');
                const oldHtml = contentArea.innerHTML;
                const btnOldHtml = btnCheck.innerHTML;

                if (!prefetchedObj) {
                    contentArea.innerHTML = `<div class="text-center py-4"><span class="spinner-border text-primary" role="status"></span><p class="mt-2 text-muted mb-0">Đang giao tiếp với máy chủ SMM...</p></div>`;
                    btnCheck.disabled = true;
                    btnCheck.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Đang tải...`;

                    fetch('{{ route("admin.system-settings.check-update") }}')
                        .then(res => res.json())
                        .then(res => _renderSystemUpdateView(res, contentArea, btnCheck, btnOldHtml))
                        .catch(e => {
                            btnCheck.disabled = false;
                            btnCheck.innerHTML = btnOldHtml;
                            contentArea.innerHTML = `<div class="alert alert-danger border-0"><i class="ti ti-wifi-off me-1"></i>Lỗi kết nối mạng, vui lòng thử lại sau.</div>`;
                        });
                } else {
                    _renderSystemUpdateView(prefetchedObj, contentArea, btnCheck, btnOldHtml);
                }
            }

            function _renderSystemUpdateView(res, contentArea, btnCheck, btnOldHtml) {
                btnCheck.disabled = false;
                btnCheck.innerHTML = btnOldHtml;

                if (res.status === 'success') {
                            let htmlBuilder = ``;

                            if (res.has_update) {
                                htmlBuilder += `
                                                                <div class="alert alert-warning border-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between">
                                                                    <div class="mb-3 mb-md-0">
                                                                        <h6 class="text-warning fw-bold mb-1"><i class="ti ti-rocket me-1"></i>Đã có phiên bản mới: v${res.data.version}</h6>
                                                                        <p class="mb-0 fs-13">Vui lòng cập nhật ngay để trải nghiệm các tính năng mới và bản vá lỗi tốt nhất từ SMM.</p>
                                                                    </div>
                                                                    <button type="button" class="btn btn-success text-nowrap shadow-sm border-0 d-flex align-items-center"
                                                                        data-url="${res.data.url}" 
                                                                        data-version="${res.data.version}"
                                                                        onclick="runSystemUpdate(this)">
                                                                        <i class="ti ti-download me-1"></i> Bắt đầu Cập Nhật
                                                                    </button>
                                                                </div>
                                                                `;
                            } else {
                                htmlBuilder += `
                                                                <div class="alert alert-success border-0 d-flex align-items-center">
                                                                    <i class="ti ti-shield-check fs-2 me-3"></i>
                                                                    <div>
                                                                        <h6 class="mb-0 fw-bold">Hệ thống đang ở phiên bản mới nhất (v${res.current_version})</h6>
                                                                        <p class="mb-0 fs-13">Bạn không cần phải cập nhật lúc này. Hệ thống hoạt động tốt.</p>
                                                                    </div>
                                                                </div>
                                                                `;
                            }

                            // Render any changelog or message returned by API 
                            if (res.data && res.data.message) {
                                htmlBuilder += `
                                                                    <div class="mt-3 p-3 bg-light rounded border border-light-subtle">
                                                                        <h6 class="fw-bold mb-2 text-dark"><i class="ti ti-notes me-1"></i>Nội dung từ máy chủ:</h6>
                                                                        <div class="fs-14 text-muted">${res.data.message}</div>
                                                                    </div>
                                                                `;
                            } else if (res.data && res.data.changelog) {
                                htmlBuilder += `
                                                                    <div class="mt-3 p-3 bg-light rounded border border-light-subtle">
                                                                        <h6 class="fw-bold mb-2 text-dark"><i class="ti ti-file-text me-1"></i>Nhật ký cập nhật:</h6>
                                                                        <div class="fs-14 text-muted">${res.data.changelog}</div>
                                                                    </div>
                                                                `;
                            }

                            contentArea.innerHTML = htmlBuilder;
                } else {
                        contentArea.innerHTML = `<div class="alert alert-danger border-0"><i class="ti ti-alert-circle me-1"></i>${res.message || 'Không thể kết nối đến máy chủ SMM lúc này.'}</div>`;
                }
            }

            function runSystemUpdate(btn) {
                if (!confirm('Bạn có chắc chắn muốn tiến hành cập nhật hệ thống ngay bây giờ? Quá trình này sẽ làm gián đoạn hệ thống giây lát.')) return;

                const fileUrl = btn.getAttribute('data-url');
                const version = btn.getAttribute('data-version');
                const oldHtml = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> Đang tải xuống & cấu hình...`;

                fetch('{{ route("admin.system-settings.run-update") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        url: fileUrl,
                        version: version
                    })
                })
                    .then(res => res.json())
                    .then(res => {
                        if (res.success || res.status === 'success') {
                            btn.className = "btn btn-success text-nowrap shadow-sm border-0 d-flex align-items-center";
                            btn.innerHTML = `<i class="ti ti-check me-1"></i>Cập nhật thành công! Đang tải lại...`;
                            setTimeout(() => { window.location.reload(); }, 2000);
                        } else {
                            alert('Lỗi cập nhật: ' + (res.message || 'Lỗi không xác định'));
                            btn.disabled = false;
                            btn.innerHTML = oldHtml;
                        }
                    })
                    .catch(e => {
                        alert('Có lỗi xảy ra phần cứng truy cập mạng!');
                        btn.disabled = false;
                        btn.innerHTML = oldHtml;
                    });
            }
        </script>
    @endpush
@endif