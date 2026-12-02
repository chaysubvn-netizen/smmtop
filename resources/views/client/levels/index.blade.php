@extends('client.layouts.app')

@section('title', 'Bảng giá dịch vụ' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <!-- Levels Cards -->
        <div class="row mb-4">
            @foreach($levels as $level)
                <div class="col-md-6 col-xl-3">
                    <div class="card"
                        style="{{ $level['is_current'] ? 'box-shadow: 0 8px 30px rgba(var(--bs-primary-rgb), 0.2);' : '' }}">
                        <div class="position-absolute top-0 end-0 opacity-10" style="z-index: 1;">
                            <svg width="120" height="120" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
                                <defs>
                                    <linearGradient id="gradStroke{{ $level['name'] }}" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="var(--bs-primary)" />
                                        <stop offset="100%" stop-color="#ff8c00" />
                                    </linearGradient>
                                </defs>
                                <circle cx="60" cy="60" r="40" stroke="url(#gradStroke{{ $level['name'] }})" stroke-width="2"
                                    fill="none" />
                                <circle cx="60" cy="60" r="20" stroke="url(#gradStroke{{ $level['name'] }})" stroke-width="1"
                                    fill="none" />
                            </svg>
                        </div>
                        @if($level['is_current'])
                            <div class="position-absolute top-0 end-0 m-3" style="z-index: 3;">
                                <span class="badge bg-primary rounded-pill"
                                    style="font-size: 11px; font-weight: 600; letter-spacing: 0.5px;">
                                    <iconify-icon icon="solar:check-circle-linear" class="me-1 text-white"></iconify-icon>Hiện tại
                                </span>
                            </div>
                        @elseif($level['can_upgrade'])
                            <div class="position-absolute top-0 end-0 m-3" style="z-index: 3;">
                                <span class="badge bg-warning rounded-pill"
                                    style="font-size: 11px; font-weight: 600; letter-spacing: 0.5px;">
                                    <iconify-icon icon="solar:crown-minimalistic-linear" class="me-1 text-white"></iconify-icon>Cấp
                                    kế tiếp
                                </span>
                            </div>
                        @endif
                        <div class="card-body text-center p-4">
                            <div class="chat-avtar d-inline-flex mx-auto mb-3 position-relative"
                                style="width:150px;height:150px;">
                                <img class="rounded-circle position-absolute top-50 start-50 translate-middle"
                                    style="z-index:1;width:105px;height:105px;object-fit:contain;" src="{{ asset($level['rank_image']) }}"
                                    alt="Ảnh cấp bậc {{ $level['display_name'] }}" />
                                <img class="position-absolute top-0 start-0" style="z-index:2;width:150px;height:150px;object-fit:contain;"
                                    src="{{ asset($level['frame_image']) }}" alt="khung avatar" />
                            </div>
                            <h5 class="card-title mb-2" style="font-weight: 600; font-size: 18px;">
                                <iconify-icon icon="solar:medal-star-linear"
                                    class="me-1 text-warning"></iconify-icon>{{ $level['display_name'] }}
                            </h5>
                            <p class="text-muted fw-semibold mb-4" style="font-size: 13px; letter-spacing: 0.3px;">
                                {{ $level['description'] ?? 'Cấp bậc mặc định cho tất cả khách hàng' }}
                            </p>
                            <div class="benefits-list text-start">
                                <div class="benefit-item d-flex align-items-center mb-3 p-2 rounded-3 {{ $level['is_current'] ? 'bg-light-primary' : 'bg-light' }}"
                                    style="{{ $level['is_current'] ? 'box-shadow: 0 8px 10px rgba(var(--bs-primary-rgb), 0.1);' : '' }}">
                                    <div class="benefit-icon text-white me-3"
                                        style="width: 32px; height: 32px; background: linear-gradient(135deg, var(--bs-primary) 0%, #ff8c00 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                                        <iconify-icon icon="solar:wallet-linear" class=""></iconify-icon>
                                    </div>
                                    <div>
                                        <div class="fw-medium" style="font-size: 13px;">Giá {{ $level['display_name'] }}</div>
                                        <small class="fw-semibold">{{ $level['price_note'] }}</small>
                                    </div>
                                </div>
                                <div class="benefit-item d-flex align-items-center mb-3 p-2 rounded-3 {{ $level['is_current'] ? 'bg-light-primary' : 'bg-light' }}"
                                    style="{{ $level['is_current'] ? 'box-shadow: 0 8px 10px rgba(var(--bs-primary-rgb), 0.1);' : '' }}">
                                    <div class="benefit-icon text-white me-3"
                                        style="width: 32px; height: 32px; background: linear-gradient(135deg, #fd7e14, var(--bs-primary)); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                        <iconify-icon icon="solar:dollar-minimalistic-linear" class=""></iconify-icon>
                                    </div>
                                    <div>
                                        <div class="fw-medium" style="font-size: 13px;">Nạp tối thiểu</div>
                                        <small class="fw-semibold">{{ $level['min_deposit_label'] }}</small>
                                    </div>
                                </div>
                            </div>
                            @if($level['can_upgrade'])
                                <div class="mt-3">
                                    <button type="button" class="btn btn-warning w-100 fw-semibold upgrade-level-btn"
                                        data-level="{{ $level['name'] }}" data-level-name="{{ $level['display_name'] }}">
                                        <iconify-icon icon="solar:crown-minimalistic-linear" class="me-2"></iconify-icon>Cần cấp
                                        ngay
                                    </button>
                                </div>
                            @elseif($level['is_locked'])
                                <div class="mt-3">
                                    <button type="button" class="btn btn-secondary w-100 fw-semibold" disabled>
                                        <iconify-icon icon="solar:lock-password-linear" class="me-2"></iconify-icon>
                                        Cần nạp thêm
                                        {{ $level['remaining_amount_label'] }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Services Price Table -->
        <div class="col-12">
            <div class="card">
                <div class="card-header border-b-none">
                    <h5 class="card-title">BẢNG GIÁ <iconify-icon icon="solar:medal-star-linear"
                            class="text-muted"></iconify-icon></h5>
                </div>
                <div class="card-body p-0">
                    <div class="statistic-table-wrap">
                        <div class="table-responsive">
                            <table class="table table--default text-nowrap table-borderless table-mb w-100">
                                <thead class="text-uppercase">
                                    <tr>
                                        <th>Gói dịch vụ</th>
                                        <th>Giá {{ $currentLevelDisplayName }}</th>
                                        <th class="text-center">Thời gian trung bình</th>
                                        <th class="text-center">Hủy</th>
                                        <th class="text-center">Bảo hành</th>
                                        <th class="text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($servicesByCategory as $categoryName => $categoryServices)
                                        <tr class="bg-light border-b-none">
                                            <td colspan="7">
                                                <div class="fw-semibold text-uppercase">
                                                    <iconify-icon icon="solar:layers-minimalistic-linear"
                                                        class="text-muted me-1"></iconify-icon>{{ $categoryName }}
                                                </div>
                                            </td>
                                        </tr>
                                        @foreach($categoryServices as $service)
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-3">
                                                        @if($service['icon'])
                                                            <img src="{{ $service['icon'] }}" style="width: 20px; height: 20px"
                                                                alt="{{ $service['platform_name'] }}">
                                                        @else
                                                            <div class="avtar avtar-xs btn-light-primary">
                                                                <iconify-icon icon="solar:monitor-linear" class="f-10"></iconify-icon>
                                                            </div>
                                                        @endif
                                                        <div class="fw-semibold">{{ $service['name'] }}</div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light-success text-success fw-semibold">
                                                        {{ $service['current_price_label'] }}{{ $service['pricing_suffix'] }}
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span
                                                        class="badge bg-light-secondary text-secondary">{{ $service['average_time'] }}</span>
                                                </td>
                                                <td class="text-center">
                                                    @if($service['cancel'])
                                                        <span class="badge bg-success">Có</span>
                                                    @else
                                                        <span class="badge bg-danger">Không</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($service['refill'])
                                                        <span class="badge bg-success">Có</span>
                                                    @else
                                                        <span class="badge bg-danger">Không</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm btn-default service-detail-btn"
                                                        data-service-id="{{ $service['id'] }}"
                                                        data-service-name="{{ $service['name'] }}"
                                                        data-service-icon="{{ $service['icon'] ?? '' }}"
                                                        data-service-price="{{ $service['current_price_label'] }}"
                                                        data-service-pricing-type="{{ $service['pricing_type'] }}"
                                                        data-service-average-time="{{ $service['average_time'] }}"
                                                        data-service-refill="{{ $service['refill'] ? '1' : '0' }}"
                                                        data-service-cancel="{{ $service['cancel'] ? '1' : '0' }}"
                                                        data-service-desc="{{ $service['desc_encoded'] }}">
                                                        <span>Xem ngay</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5">
                                                <div class="text-muted">
                                                    <iconify-icon icon="solar:archive-linear" class="f-48 mb-3"></iconify-icon>
                                                    <p class="mb-2">Không có dịch vụ nào</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                @if($services->hasPages())
                    <div class="card-body border-top">
                        @include('components.pagination', ['paginator' => $services])
                    </div>
                @endif
            </div>
        </div>
        <!-- Hidden config for JS -->
        <div id="clientLevelsConfig" data-order-url="{{ route('client.order') }}"
            data-upgrade-url="{{ route('client.levels.upgrade') }}">
        </div>
    </div>

    <!-- Service Detail Modal -->
    <div class="modal fade" id="serviceDetailModal" tabindex="-1" aria-labelledby="serviceDetailModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold" id="serviceDetailModalLabel">
                        <iconify-icon icon="solar:danger-circle-linear" class="me-2"></iconify-icon>Chi tiết dịch vụ
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12 mb-3">
                            <h6 class="fw-semibold mb-2">Tên dịch vụ</h6>
                            <div class="d-flex align-items-center gap-3">
                                <div id="modal-service-icon-container">
                                    <div class="avtar avtar-lg btn-light-primary">
                                        <iconify-icon icon="solar:monitor-linear" class="f-24"></iconify-icon>
                                    </div>
                                </div>
                                <h4 class="fw-bold mb-0 text-dark" id="modal-service-name">-</h4>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <h6 class="fw-semibold mb-2">Giá</h6>
                            <p class="mb-0">
                                <span class="badge bg-success fs-6" id="modal-service-price">-</span>
                                <span class="text-muted small ms-2" id="modal-service-pricing-type"></span>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <h6 class="fw-semibold mb-2">Thời gian trung bình</h6>
                            <p class="mb-0">
                                <span class="badge bg-secondary" id="modal-service-average-time">-</span>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <h6 class="fw-semibold mb-2">Hỗ trợ hủy</h6>
                            <p class="mb-0">
                                <span class="badge" id="modal-service-cancel">-</span>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <h6 class="fw-semibold mb-2">Hỗ trợ bảo hành</h6>
                            <p class="mb-0">
                                <span class="badge" id="modal-service-refill">-</span>
                            </p>
                        </div>
                        <div class="col-12 mb-3">
                            <h6 class="fw-semibold mb-2">Mô tả dịch vụ</h6>
                            <div class="bg-light rounded p-3" id="modal-service-desc">
                                <p class="mb-0 text-muted">Không có mô tả</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <a href="#" class="btn btn-primary" id="modal-order-btn">
                        <iconify-icon icon="solar:cart-large-minimalistic-linear" class="me-1"></iconify-icon>Đặt hàng ngay
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection