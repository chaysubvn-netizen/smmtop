@extends('client.layouts.app')

@section('title', 'Tiếp thị liên kết' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
<div class="card">
    <div class="card-body py-0">
        <ul class="nav nav-tabs profile-tabs justify-content-center" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link active" id="affiliate-tab-1" data-bs-toggle="tab" href="#affiliate-1" role="tab" aria-selected="true">
                    <i class="ti ti-chart-bar me-2"></i>
                    <span class="d-none d-sm-inline">Tổng quan</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="affiliate-tab-2" data-bs-toggle="tab" href="#affiliate-2" role="tab" aria-selected="false" tabindex="-1">
                    <i class="ti ti-users me-2"></i>
                    <span class="d-none d-sm-inline">Người dùng đã giới thiệu</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" id="affiliate-tab-3" data-bs-toggle="tab" href="#affiliate-3" role="tab" aria-selected="false" tabindex="-1">
                    <i class="ti ti-coin me-2"></i>
                    <span class="d-none d-sm-inline">Lịch sử hoa hồng</span>
                </a>
            </li>
             <li class="nav-item" role="presentation">
                <a class="nav-link" id="affiliate-tab-4" data-bs-toggle="tab" href="#affiliate-4" role="tab" aria-selected="false" tabindex="-1">
                    <i class="ti ti-wallet me-2"></i>
                    <span class="d-none d-sm-inline">Rút tiền</span>
                </a>
            </li>
        </ul>
    </div>
</div>
<div class="tab-content">
    <div class="tab-pane show active" id="affiliate-1" role="tabpanel" aria-labelledby="affiliate-tab-1">
        <div class="row">
            <div class="col-md-6">
                <div class="row">
                    <div class="col-md-4">
                        <div class="card overflow-hidden position-relative">
                            <div class="card-body position-relative">
                                <img src="https://cdn-icons-png.flaticon.com/128/748/748301.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                                <div class="dh-right-angle-1 bg-light-info rounded-4"></div>
                                <h3 class="fw-bolder">{{ $percentDisplay }}</h3>
                                <h5 class="text-muted fw-semibold">% thưởng</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card overflow-hidden position-relative">
                            <div class="card-body position-relative">
                                <img src="https://cdn-icons-png.flaticon.com/128/1481/1481125.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                                <div class="dh-right-angle-1 bg-light-primary rounded-4"></div>
                                <h3 class="fw-bolder">{{ number_format($clicks, 0, ',', '.') }}</h3>
                                <h5 class="text-muted fw-semibold">Lượt Click</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card overflow-hidden position-relative">
                            <div class="card-body position-relative">
                                <img src="https://cdn-icons-png.flaticon.com/128/681/681392.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                                <div class="dh-right-angle-1 bg-light-purple rounded-4"></div>
                                <h3 class="fw-bolder">{{ $referralsCount }}</h3>
                                <h5 class="text-muted fw-semibold">Đã giới thiệu</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card overflow-hidden position-relative">
                            <div class="card-body position-relative">
                                <img src="https://cdn-icons-png.flaticon.com/128/2460/2460475.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                                <div class="dh-right-angle-1 bg-light-warning rounded-4"></div>
                                <h3 class="fw-bolder dhAmount" data-amount="{{ $affiliateBalance }}">
                                    @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                                        {{ $selectedCurrency->format($affiliateBalanceDisplay, max(2, $selectedCurrency->decimal_places ?? 2)) }}
                                    @else
                                        {{ number_format($affiliateBalance, 0, ',', '.') }}
                                    @endif
                                </h3>
                                <h5 class="text-muted fw-semibold">Số dư hoa hồng</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card overflow-hidden position-relative">
                            <div class="card-body position-relative">
                                <img src="https://cdn-icons-png.flaticon.com/128/14558/14558441.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                                <div class="dh-right-angle-1 bg-light-success rounded-4"></div>
                                <h3 class="fw-bolder dhAmount" data-amount="{{ $totalWithdrawn }}">
                                    @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                                        {{ $selectedCurrency->format($totalWithdrawnDisplay, max(2, $selectedCurrency->decimal_places ?? 2)) }}
                                    @else
                                        {{ number_format($totalWithdrawn, 0, ',', '.') }}
                                    @endif
                                </h3>
                                <h5 class="text-muted fw-semibold">Đã rút</h5>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card overflow-hidden position-relative">
                            <div class="card-body position-relative">
                                <img src="https://cdn-icons-png.flaticon.com/128/3146/3146420.png" class="img-fluid hei-40 position-absolute" style="right: 18px;">
                                <div class="dh-right-angle-1 bg-light-danger rounded-4"></div>
                                <h3 class="fw-bolder dhAmount" data-amount="{{ $totalEarned }}">
                                    @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                                        {{ $selectedCurrency->format($totalEarnedDisplay, max(2, $selectedCurrency->decimal_places ?? 2)) }}
                                    @else
                                        {{ number_format($totalEarned, 0, ',', '.') }}
                                    @endif
                                </h3>
                                <h5 class="text-muted fw-semibold">Tổng tiền thưởng</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card custom-card">
                    <div class="card-body">
                        <div class="row">
                            <div class="fw-semibold mb-2">Mời người dùng khác qua link mời dưới đây, bạn sẽ nhận được 
                            <span class="text-danger fw-bold">{{ $firstPercentDisplay }}%</span> 
                            khi người được mời nạp tiền lần đầu (tối đa <span class="text-danger fw-bold dhAmount" data-amount="{{ $config->first_deposit_max_bonus }}">{{ $firstDepositMaxFormatted }}</span>) và {{ $regularPercentDisplay }}% mãi mãi cho các lần nạp tiếp theo!</div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label fw-bold"><i class="ti ti-code me-1"></i>Mã liên kết</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti ti-link"></i></span>
                                    <input type="text" class="form-control" value="{{ $user->referral_code }}" readonly="">
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label fw-bold"><i class="ti ti-world me-1"></i>Liên kết giới thiệu của bạn</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="link_ref"  value="{{ url('/ref?code=' . $user->referral_code) }}" readonly>
                                    <button class="btn btn-primary" type="button" style="border-top-left-radius: 0; border-bottom-left-radius: 0; margin-left: -1px; z-index: 10;" onclick="copy('{{ url('/ref?code=' . $user->referral_code) }}')">
                                        <i class="ti ti-copy"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header card-no-border">
                        <h5 class="card-title text-uppercase">
                            Thống kê Người dùng giới thiệu
                        </h5>
                    </div>
                    <div class="card-body px-0 py-0">
                        <div id="chart_customers"></div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header card-no-border">
                        <h5 class="card-title text-uppercase">
                            Thống kê hoa hồng
                        </h5>
                    </div>
                    <div class="card-body px-0 py-0">
                        <div id="chart_commission"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane" id="affiliate-2" role="tabpanel" aria-labelledby="affiliate-tab-2">
        <div class="card overflow-hidden">
            <div class="card-header border-b-none">
                <h5 class="card-title">LỊCH SỬ GIỚI THIỆU</h5>
            </div>
            <div class="card-body px-0 py-0">
                <div class="statistic-table-wrap">
                    <div class="table-responsive">
                        <table class="table table--default text-nowrap table-borderless table-hover table-mb w-100">
                            <thead class="text-uppercase">
                                <tr>
                                    <th class="text-center" style="width:60px;">#</th>
                                    <th>Người dùng</th>
                                    <th class="text-end">Hoa hồng nhận</th>
                                    <th class="text-center">Số lần</th>
                                    <th class="text-end">Tham gia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($referrals as $referral)
                                <tr>
                                    <td class="text-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary">#{{ $referral->id }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $referral->username }}</div>
                                        <div class="text-muted small">{{ $referral->email }}</div>
                                    </td>
                                    <td class="text-end fw-semibold text-success">
                                        @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                                            {{ $selectedCurrency->format(($referral->total_commission ?? 0) / ($selectedCurrency->rate_to_vnd ?? 1), max(2, $selectedCurrency->decimal_places ?? 2)) }}
                                        @else
                                            {{ number_format($referral->total_commission ?? 0, 0, ',', '.') }}₫
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info bg-opacity-10 text-info">{{ $referral->commission_count ?? 0 }}</span>
                                    </td>
                                    <td class="text-end text-muted small">{{ $referral->created_at->format('d/m/Y') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="12">
                                        <div class="text-center mb-3">
                                            <svg class="mx-auto d-block" style="width: 184px; height: 152px;" viewBox="0 0 184 152" xmlns="http://www.w3.org/2000/svg">
                                                <g fill="none" fill-rule="evenodd">
                                                    <g transform="translate(24 31.67)">
                                                        <ellipse fill-opacity=".8" fill="#F5F5F7" cx="67.797" cy="106.89" rx="67.797" ry="12.668"></ellipse>
                                                        <path d="M122.034 69.674L98.109 40.229c-1.148-1.386-2.826-2.225-4.593-2.225h-51.44c-1.766 0-3.444.839-4.592 2.225L13.56 69.674v15.383h108.475V69.674z" fill="#AEB8C2"></path>
                                                        <path d="M101.537 86.214L80.63 61.102c-1.001-1.207-2.507-1.867-4.048-1.867H31.724c-1.54 0-3.047.66-4.048 1.867L6.769 86.214v13.792h94.768V86.214z" fill="url(#linearGradient-1)" transform="translate(13.56)"></path>
                                                        <path d="M33.83 0h67.933a4 4 0 0 1 4 4v93.344a4 4 0 0 1-4 4H33.83a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4z" fill="#F5F5F7"></path>
                                                        <path d="M42.678 9.953h50.237a2 2 0 0 1 2 2V36.91a2 2 0 0 1-2 2H42.678a2 2 0 0 1-2-2V11.953a2 2 0 0 1 2-2zM42.94 49.767h49.713a2.262 2.262 0 1 1 0 4.524H42.94a2.262 2.262 0 0 1 0-4.524zM42.94 61.53h49.713a2.262 2.262 0 1 1 0 4.525H42.94a2.262 2.262 0 0 1 0-4.525zM121.813 105.032c-.775 3.071-3.497 5.36-6.735 5.36H20.515c-3.238 0-5.96-2.29-6.734-5.36a7.309 7.309 0 0 1-.222-1.79V69.675h26.318c2.907 0 5.25 2.448 5.25 5.42v.04c0 2.971 2.37 5.37 5.277 5.37h34.785c2.907 0 5.277-2.421 5.277-5.393V75.1c0-2.972 2.343-5.426 5.25-5.426h26.318v33.569c0 .617-.077 1.216-.221 1.789z" fill="#DCE0E6"></path>
                                                    </g>
                                                    <path d="M149.121 33.292l-6.83 2.65a1 1 0 0 1-1.317-1.23l1.937-6.207c-2.589-2.944-4.109-6.534-4.109-10.408C138.802 8.102 148.92 0 161.402 0 173.881 0 184 8.102 184 18.097c0 9.995-10.118 18.097-22.599 18.097-4.528 0-8.744-1.066-12.28-2.902z" fill="#DCE0E6"></path>
                                                    <g transform="translate(149.65 15.383)" fill="#FFF">
                                                        <ellipse cx="20.654" cy="3.167" rx="2.849" ry="2.815"></ellipse>
                                                        <path d="M5.698 5.63H0L2.898.704zM9.259.704h4.985V5.63H9.259z"></path>
                                                    </g>
                                                </g>
                                            </svg>
                                        </div>
                                    </td>
                                </tr> 
                                @endforelse
                            </tbody>
                        </table>
                        <div class="d-flex justify-content-end align-items-end p-3">
                            @if(method_exists($referrals, 'links') && $referrals->hasPages())
                                {{ $referrals->links() }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="tab-pane" id="affiliate-3" role="tabpanel" aria-labelledby="affiliate-tab-3">
        <div class="card overflow-hidden">
            <div class="card-header border-b-none">
                <h5 class="card-title">LỊCH SỬ HOA HỒNG</h5>
            </div>
            <div class="card-body px-0 py-0">
                <form class="p-3" action="" method="GET">
                    <div class="row justify-content-center align-items-center">
                        <div class="col-md-2 mb-2">
                            <select name="per_page" id="per_page" class="form-control" onchange="this.form.submit()">
                                @foreach([10,25,50,100,1000,5000,10000] as $n)
                                    <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>- {{ $n }} -</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <input type="text" name="member" value="{{ request('member') }}" class="form-control" placeholder="Người dùng">
                        </div>
                        <div class="col-md-2 mb-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="ti ti-search me-1"></i> Tìm kiếm
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="{{ route('client.affiliate') }}" class="btn btn-danger w-100">
                                <i class="ti ti-trash me-1"></i> Bỏ lọc
                            </a>
                        </div>
                    </div>
                </form>
                <div class="statistic-table-wrap">
                    <div class="table-responsive">
                        <table class="table table--default text-nowrap table-borderless table-hover table-mb w-100">
                            <thead class="text-uppercase">
                                <tr>
                                    <th class="text-center" style="width:60px;">#</th>
                                    <th>Người dùng</th>
                                    <th class="text-end">Hoa hồng</th>
                                    <th>Ghi chú</th>
                                    <th class="text-end">Thời gian</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($commissions as $commission)
                                <tr>
                                    <td class="text-center">
                                        <span class="badge bg-primary bg-opacity-10 text-primary">#{{ $commission->id }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $commission->referredUser->username ?? '-' }}</div>
                                        <div class="text-muted small">{{ $commission->referredUser->name ?? '' }}</div>
                                    </td>
                                    <td class="text-end fw-semibold text-success">
                                        @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                                            {{ $selectedCurrency->format($commission->amount / ($selectedCurrency->rate_to_vnd ?? 1), max(2, $selectedCurrency->decimal_places ?? 2)) }}
                                        @else
                                            {{ number_format($commission->amount, 0, ',', '.') }}₫
                                        @endif
                                    </td>
                                    <td class="text-muted small">{{ $commission->note ?? '-' }}</td>
                                    <td class="text-end text-muted small">{{ $commission->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="12">
                                        <div class="text-center mb-3">
                                            <svg class="mx-auto d-block" style="width: 184px; height: 152px;" viewBox="0 0 184 152" xmlns="http://www.w3.org/2000/svg">
                                                <g fill="none" fill-rule="evenodd">
                                                    <g transform="translate(24 31.67)">
                                                        <ellipse fill-opacity=".8" fill="#F5F5F7" cx="67.797" cy="106.89" rx="67.797" ry="12.668"></ellipse>
                                                        <path d="M122.034 69.674L98.109 40.229c-1.148-1.386-2.826-2.225-4.593-2.225h-51.44c-1.766 0-3.444.839-4.592 2.225L13.56 69.674v15.383h108.475V69.674z" fill="#AEB8C2"></path>
                                                        <path d="M101.537 86.214L80.63 61.102c-1.001-1.207-2.507-1.867-4.048-1.867H31.724c-1.54 0-3.047.66-4.048 1.867L6.769 86.214v13.792h94.768V86.214z" fill="url(#linearGradient-1)" transform="translate(13.56)"></path>
                                                        <path d="M33.83 0h67.933a4 4 0 0 1 4 4v93.344a4 4 0 0 1-4 4H33.83a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4z" fill="#F5F5F7"></path>
                                                        <path d="M42.678 9.953h50.237a2 2 0 0 1 2 2V36.91a2 2 0 0 1-2 2H42.678a2 2 0 0 1-2-2V11.953a2 2 0 0 1 2-2zM42.94 49.767h49.713a2.262 2.262 0 1 1 0 4.524H42.94a2.262 2.262 0 0 1 0-4.524zM42.94 61.53h49.713a2.262 2.262 0 1 1 0 4.525H42.94a2.262 2.262 0 0 1 0-4.525zM121.813 105.032c-.775 3.071-3.497 5.36-6.735 5.36H20.515c-3.238 0-5.96-2.29-6.734-5.36a7.309 7.309 0 0 1-.222-1.79V69.675h26.318c2.907 0 5.25 2.448 5.25 5.42v.04c0 2.971 2.37 5.37 5.277 5.37h34.785c2.907 0 5.277-2.421 5.277-5.393V75.1c0-2.972 2.343-5.426 5.25-5.426h26.318v33.569c0 .617-.077 1.216-.221 1.789z" fill="#DCE0E6"></path>
                                                    </g>
                                                    <path d="M149.121 33.292l-6.83 2.65a1 1 0 0 1-1.317-1.23l1.937-6.207c-2.589-2.944-4.109-6.534-4.109-10.408C138.802 8.102 148.92 0 161.402 0 173.881 0 184 8.102 184 18.097c0 9.995-10.118 18.097-22.599 18.097-4.528 0-8.744-1.066-12.28-2.902z" fill="#DCE0E6"></path>
                                                    <g transform="translate(149.65 15.383)" fill="#FFF">
                                                        <ellipse cx="20.654" cy="3.167" rx="2.849" ry="2.815"></ellipse>
                                                        <path d="M5.698 5.63H0L2.898.704zM9.259.704h4.985V5.63H9.259z"></path>
                                                    </g>
                                                </g>
                                            </svg>
                                        </div>
                                    </td>
                                </tr> 
                                @endforelse
                            </tbody>
                        </table>
                        <div class="d-flex justify-content-end align-items-end p-3">
                            @if(method_exists($commissions, 'links') && $commissions->hasPages())
                                {{ $commissions->links() }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
   <div class="tab-pane" id="affiliate-4" role="tabpanel" aria-labelledby="affiliate-tab-4">
       <div class="row">
           <div class="col-md-4">
               <div class="card">
                   <div class="card-body">
                       <form class="action-form" id="withdrawForm" action="{{ route('client.affiliate.withdraw') }}" data-reload="true" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label">Loại rút</label>
                                <select class="form-control" name="type" id="withdrawType" required>
                                    <option value="1">Cộng vào số dư tài khoản</option>
                                    <option value="2">Rút về ngân hàng</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="amount" class="form-label">Số tiền muốn rút</label>
                                <input type="number" class="form-control" name="amount" id="amount" min="{{ $config->min_withdraw_amount }}">
                                <small class="form-text text-muted">Tối thiểu: {{ number_format($config->min_withdraw_amount, 0, ',', '.') }} VNĐ</small>
                            </div>
    
                            <div id="bankFields" style="display: none;">
                                
                                <div class="mb-3">
                                    <label for="method" class="form-label">Ngân hàng</label>
                                    <select class="form-control" name="bank_name" id="method">
                                        @if(!empty($config->withdraw_methods) && count($config->withdraw_methods) > 0)
                                            @foreach($config->withdraw_methods as $method)
                                                <option value="{{ $method }}">{{ $method }}</option>
                                            @endforeach
                                        @else
                                            <option value="MBBANK">MBBANK</option>
                                            <option value="VIETCOMBANK">VIETCOMBANK</option>
                                            <option value="ACB">ACB</option>
                                            <option value="TECHCOMBANK">TECHCOMBANK</option>
                                            <option value="TPBANK">TPBANK</option>
                                            <option value="SACOMBANK">SACOMBANK</option>
                                            <option value="AGRIBANK">AGRIBANK</option>
                                            <option value="BIDV">BIDV</option>
                                            <option value="VPBANK">VPBANK</option>
                                            <option value="MB BANK">MB BANK</option>
                                            <option value="OCB">OCB</option>
                                            <option value="SCB">SCB</option>
                                            <option value="VIB">VIB</option>
                                            <option value="HDBANK">HDBANK</option>
                                            <option value="EXIMBANK">EXIMBANK</option>
                                            <option value="NAM A BANK">NAM A BANK</option>
                                            <option value="SHB">SHB</option>
                                            <option value="LIENVIETPOSTBANK">LIENVIETPOSTBANK</option>
                                            <option value="SEAABANK">SEAABANK</option>
                                            <option value="PVCOMBANK">PVCOMBANK</option>
                                            <option value="BAC A BANK">BAC A BANK</option>
                                            <option value="KienLong Bank">KienLong Bank</option>
                                            <option value="MSB">MSB</option>
                                            <option value="NCB">NCB</option>
                                            <option value="PGBANK">PGBANK</option>
                                            <option value="ABBANK">ABBANK</option>
                                            <option value="OCEANBANK">OCEANBANK</option>
                                            <option value="VRB">VRB</option>
                                        @endif
                                    </select>
                                </div>
                        
                                <div class="mb-3">
                                    <label for="account_number" class="form-label">Số tài khoản</label>
                                    <input type="text" class="form-control" name="account_number" id="account_number">
                                </div>
                        
                                <div class="mb-3">
                                    <label for="account_name" class="form-label">Chủ tài khoản</label>
                                    <input type="text" class="form-control" name="account_name" id="account_name">
                                </div>
                        
                                <div class="mb-3">
                                    <label for="note" class="form-label">Ghi chú (tuỳ chọn)</label>
                                    <textarea class="form-control" name="note" id="note" rows="2"></textarea>
                                </div>
                            </div>
                        
                            <button type="submit" class="btn btn-default w-100"><i class="ti ti-download fs-6 me-2"></i>Rút tiền ngay</button>
                        </form>
                   </div>
               </div>
           </div>
           <div class="col-md-8">
               <div class="card overflow-hidden">
                    <div class="card-header border-b-none">
                        <h5 class="card-title">LỊCH SỬ RÚT TIỀN</h5>
                    </div>
                    <div class="card-body px-0 py-0">
                        <div class="statistic-table-wrap">
                            <div class="table-responsive">
                                <table class="table table--default text-nowrap table-borderless table-hover table-mb w-100">
                                    <thead class="text-uppercase">
                                        <tr>
                                            <th class="text-center" style="width:50px;">#</th>
                                            <th>Mã GD</th>
                                            <th class="text-center">Loại</th>
                                            <th class="text-end">Số tiền</th>
                                            <th>Chi tiết NH</th>
                                            <th class="text-center">Trạng thái</th>
                                            <th class="text-end">Thời gian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($withdrawals as $w)
                                        <tr>
                                            <td class="text-center">
                                                <span class="badge bg-primary bg-opacity-10 text-primary">#{{ $w->id }}</span>
                                            </td>
                                            <td>
                                                <span class="font-monospace small fw-semibold">{{ $w->transaction_id }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ $w->type === 'balance' ? 'bg-info bg-opacity-10 text-info' : 'bg-warning bg-opacity-10 text-warning' }}">
                                                    {{ $w->type === 'balance' ? 'Số dư' : 'Ngân hàng' }}
                                                </span>
                                            </td>
                                            <td class="text-end fw-semibold text-success">
                                                @if($selectedCurrency && $selectedCurrency->code !== 'VND')
                                                    {{ $selectedCurrency->format($w->amount / ($selectedCurrency->rate_to_vnd ?? 1), max(2, $selectedCurrency->decimal_places ?? 2)) }}
                                                @else
                                                    {{ number_format($w->amount, 0, ',', '.') }}₫
                                                @endif
                                            </td>
                                            <td class="small">
                                                @if($w->type === 'bank')
                                                    <div class="fw-semibold">{{ $w->bank_name }}</div>
                                                    <div class="text-muted">{{ $w->account_number }} · {{ $w->account_name }}</div>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <span class="badge {{ $w->status_badge_class }}">{{ $w->status_text }}</span>
                                            </td>
                                            <td class="text-end text-muted small">{{ $w->created_at->format('d/m/Y H:i') }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="12">
                                                <div class="text-center mb-3">
                                                    <svg class="mx-auto d-block" style="width: 184px; height: 152px;" viewBox="0 0 184 152" xmlns="http://www.w3.org/2000/svg">
                                                        <g fill="none" fill-rule="evenodd">
                                                            <g transform="translate(24 31.67)">
                                                                <ellipse fill-opacity=".8" fill="#F5F5F7" cx="67.797" cy="106.89" rx="67.797" ry="12.668"></ellipse>
                                                                <path d="M122.034 69.674L98.109 40.229c-1.148-1.386-2.826-2.225-4.593-2.225h-51.44c-1.766 0-3.444.839-4.592 2.225L13.56 69.674v15.383h108.475V69.674z" fill="#AEB8C2"></path>
                                                                <path d="M101.537 86.214L80.63 61.102c-1.001-1.207-2.507-1.867-4.048-1.867H31.724c-1.54 0-3.047.66-4.048 1.867L6.769 86.214v13.792h94.768V86.214z" fill="url(#linearGradient-1)" transform="translate(13.56)"></path>
                                                                <path d="M33.83 0h67.933a4 4 0 0 1 4 4v93.344a4 4 0 0 1-4 4H33.83a4 4 0 0 1-4-4V4a4 4 0 0 1 4-4z" fill="#F5F5F7"></path>
                                                                <path d="M42.678 9.953h50.237a2 2 0 0 1 2 2V36.91a2 2 0 0 1-2 2H42.678a2 2 0 0 1-2-2V11.953a2 2 0 0 1 2-2zM42.94 49.767h49.713a2.262 2.262 0 1 1 0 4.524H42.94a2.262 2.262 0 0 1 0-4.524zM42.94 61.53h49.713a2.262 2.262 0 1 1 0 4.525H42.94a2.262 2.262 0 0 1 0-4.525zM121.813 105.032c-.775 3.071-3.497 5.36-6.735 5.36H20.515c-3.238 0-5.96-2.29-6.734-5.36a7.309 7.309 0 0 1-.222-1.79V69.675h26.318c2.907 0 5.25 2.448 5.25 5.42v.04c0 2.971 2.37 5.37 5.277 5.37h34.785c2.907 0 5.277-2.421 5.277-5.393V75.1c0-2.972 2.343-5.426 5.25-5.426h26.318v33.569c0 .617-.077 1.216-.221 1.789z" fill="#DCE0E6"></path>
                                                            </g>
                                                            <path d="M149.121 33.292l-6.83 2.65a1 1 0 0 1-1.317-1.23l1.937-6.207c-2.589-2.944-4.109-6.534-4.109-10.408C138.802 8.102 148.92 0 161.402 0 173.881 0 184 8.102 184 18.097c0 9.995-10.118 18.097-22.599 18.097-4.528 0-8.744-1.066-12.28-2.902z" fill="#DCE0E6"></path>
                                                            <g transform="translate(149.65 15.383)" fill="#FFF">
                                                                <ellipse cx="20.654" cy="3.167" rx="2.849" ry="2.815"></ellipse>
                                                                <path d="M5.698 5.63H0L2.898.704zM9.259.704h4.985V5.63H9.259z"></path>
                                                            </g>
                                                        </g>
                                                    </svg>
                                                </div>
                                            </td>
                                        </tr> 
                                        @endforelse
                                    </tbody>
                                </table>
                                <div class="d-flex justify-content-end align-items-end p-3">
                                    @if(method_exists($withdrawals, 'links') && $withdrawals->hasPages())
                                        {{ $withdrawals->links() }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
           </div>
       </div>
    </div>
</div>

{{-- Chart data for JS --}}
<script id="aff-chart-data" type="application/json">{!! json_encode([
    'referralsLabels'    => array_column($referralsChartData ?? [],  'month'),
    'referralsCounts'    => array_column($referralsChartData ?? [],  'count'),
    'commissionsLabels'  => array_column($commissionsChartData ?? [],'month'),
    'commissionsAmounts' => array_column($commissionsChartData ?? [],'amount'),
]) !!}</script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('withdrawType');
        const bankFields = document.getElementById('bankFields');
        
        if(typeSelect && bankFields) {
            typeSelect.addEventListener('change', function() {
                if(this.value == '2') {
                    bankFields.style.display = 'block';
                } else {
                    bankFields.style.display = 'none';
                }
            });
        }
    });
    
    function copy(text) {
        var temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        
        if(typeof quyetcoder2k3Toast !== 'undefined') {
            quyetcoder2k3Toast.fire({
                icon: 'success',
                title: 'Đã copy thành công!'
            });
        } else {
            alert('Đã copy thành công!');
        }
    }
</script>

@endsection
