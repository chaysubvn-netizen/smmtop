@extends('admin.layouts.app')

@section('title', 'Quản lý nhà cung cấp - Admin')

@section('content')
    <script type="application/json" id="admin-providers-index-config">@json($adminProvidersIndexConfig ?? [])</script>
    <div class="ao-page">
    <div class="ao-header">
        <h1 class="ao-title">Quản lý nhà cung cấp</h1>
        <p class="ao-desc">Quản lý các nhà cung cấp dịch vụ SMM và kết nối API</p>
    </div>

    {{-- Thống kê --}}
    <div class="ao-stats ao-stats--4">
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:server-2-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Tổng nhà cung cấp</span>
                <span class="ao-stat__value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:check-circle-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Đang hoạt động</span>
                <span class="ao-stat__value">{{ number_format($stats['active'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--danger"><iconify-icon icon="solar:pause-circle-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Tạm dừng</span>
                <span class="ao-stat__value">{{ number_format($stats['inactive'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:wallet-money-bold"></iconify-icon></div>
            <div class="ao-stat__content">
                <span class="ao-stat__label">Tổng số dư (VND)</span>
                <span class="ao-stat__value ao-stat__value--money">{{ number_format($stats['total_balance_vnd'] ?? 0, 0, ',', '.') }}₫</span>
            </div>
        </div>
    </div>

    {{-- Danh sách --}}
    <div class="ao-list-card">
        <div class="ao-list-card__head">
            <h2 class="ao-list-card__title"><iconify-icon icon="solar:list-bold"></iconify-icon> Danh sách nhà cung cấp <span class="ao-list-card__count">{{ $providers->count() }}</span></h2>
            <div class="ao-list-card__actions">
                <button type="button" class="ao-btn ao-btn--secondary" onclick="syncAllBalance()">
                    <iconify-icon icon="solar:refresh-bold"></iconify-icon> Đồng bộ số dư
                </button>
                <a href="{{ route('admin.providers.create') }}" class="ao-btn ao-btn--primary">
                    <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Thêm nhà cung cấp
                </a>
            </div>
        </div>
        <div class="ao-list-card__body">
            @if($providers->count() > 0)
                <table class="ao-table">
                    <thead>
                        <tr>
                            <th>Nhà cung cấp / Domain</th>
                            <th class="ao-table__center">Tiền tệ</th>
                            <th class="ao-table__center">Tỷ giá</th>
                            <th class="ao-table__center">Loại giá</th>
                            <th class="ao-table__right">Số dư</th>
                            <th class="ao-table__center">Trạng thái</th>
                            <th class="ao-table__right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($providers as $provider)
                            <tr>
                                <td>
                                    <div class="ao-order-cell">
                                        @if($provider->favicon_url)
                                            <img src="{{ $provider->favicon_url }}" alt="" class="ao-order-cell__img ao-provider-favicon" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <span class="ao-order-cell__placeholder ao-provider-favicon-fallback" style="display: none;"><iconify-icon icon="solar:server-2-bold"></iconify-icon></span>
                                        @else
                                            <span class="ao-order-cell__placeholder"><iconify-icon icon="solar:server-2-bold"></iconify-icon></span>
                                        @endif
                                        <div class="ao-order-cell__info">
                                            <span class="ao-order-cell__name">{{ $provider->name }}</span>
                                            <span class="ao-order-cell__id" title="{{ $provider->domain }}">{{ Str::limit($provider->domain, 50) }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="ao-table__center">
                                    <span class="ao-badge ao-badge--{{ $provider->currency === 'USD' ? 'info' : 'success' }}">{{ $provider->currency }}</span>
                                </td>
                                <td class="ao-table__center">
                                    @if($provider->currency === 'USD' && $provider->exchange_rate)
                                        <span class="ao-provider-rate">1 USD = {{ number_format($provider->exchange_rate, 0, ',', '.') }} VND</span>
                                    @else
                                        <span class="ao-provider-muted">—</span>
                                    @endif
                                </td>
                                <td class="ao-table__center">
                                    <span class="ao-badge ao-badge--secondary">{{ $provider->pricing_type === 'per_1000' ? 'Rate/1000' : 'Rate/1' }}</span>
                                </td>
                                <td class="ao-table__right">
                                    <span class="ao-order-charge">
                                        @if($provider->currency === 'VND')
                                            {{ number_format($provider->balance, 0, ',', '.') }} {{ $provider->currency }}
                                        @else
                                            {{ number_format($provider->balance, 2, '.', ',') }} {{ $provider->currency }}
                                        @endif
                                    </span>
                                    @if($provider->currency === 'USD' && $provider->exchange_rate)
                                        <br><small class="ao-provider-muted">≈ {{ number_format($provider->convertToVnd($provider->balance), 0, ',', '.') }}₫</small>
                                    @endif
                                </td>
                                <td class="ao-table__center">
                                    @if($provider->is_active)
                                        <span class="ao-badge ao-badge--success">Hoạt động</span>
                                    @else
                                        <span class="ao-badge ao-badge--danger">Tạm dừng</span>
                                    @endif
                                </td>
                                <td class="ao-table__right">
                                    <div class="ao-actions">
                                        <button type="button" class="ao-actions__btn ao-actions__btn--primary" onclick="testConnection({{ $provider->id }})" title="Test kết nối"><iconify-icon icon="solar:plug-circle-bold"></iconify-icon></button>
                                        <a href="{{ route('admin.providers.edit', $provider) }}" class="ao-actions__btn ao-actions__btn--ghost" title="Sửa"><iconify-icon icon="solar:pen-2-bold"></iconify-icon></a>
                                        <button type="button" class="ao-actions__btn ao-actions__btn--ghost" onclick="deleteProvider({{ $provider->id }})" title="Xóa"><iconify-icon icon="solar:trash-bin-2-bold"></iconify-icon></button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="ao-empty">
                    <iconify-icon icon="solar:server-path-bold" class="ao-empty__icon"></iconify-icon>
                    <p class="ao-empty__title">Chưa có nhà cung cấp nào</p>
                    <p class="ao-empty__desc">Thêm nhà cung cấp đầu tiên để kết nối API</p>
                    <a href="{{ route('admin.providers.create') }}" class="ao-btn ao-btn--primary mt-3"><iconify-icon icon="solar:add-circle-bold"></iconify-icon> Thêm nhà cung cấp</a>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal xác nhận xóa nhà cung cấp --}}
<div class="modal fade" id="deleteProviderModal" tabindex="-1" aria-labelledby="deleteProviderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-3">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold mb-0" id="deleteProviderModalLabel"><iconify-icon icon="solar:trash-bin-2-bold" class="text-danger me-2"></iconify-icon>Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body px-4 pt-3 pb-2">
                <p class="mb-0">Bạn có chắc chắn muốn xóa nhà cung cấp này? Hành động này không thể hoàn tác.</p>
            </div>
            <div class="modal-footer border-0 pt-2 pb-4 px-4 gap-2">
                <button type="button" class="ao-btn ao-btn--secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-danger" id="deleteProviderConfirmBtn">
                    <iconify-icon icon="solar:trash-bin-2-bold"></iconify-icon> Xóa
                </button>
            </div>
        </div>
    </div>
    </div>
@endsection
