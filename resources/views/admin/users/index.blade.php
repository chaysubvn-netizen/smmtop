@extends('admin.layouts.app')

@section('title', 'Quản lý thành viên - Admin')

@section('content')
    <script type="application/json" id="users-filter-config">@json($usersFilterConfig ?? [])</script>
    <script type="application/json" id="admin-users-index-config">@json($adminUsersIndexConfig ?? [])</script>
    <script>
        (function(){ var el = document.getElementById('users-filter-config'); if (el && el.textContent) { try { window.serviceUpdateFilterConfig = JSON.parse(el.textContent); } catch(e) {} } })();
    </script>

    <div class="ao-page">
        <div class="ao-header">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h1 class="ao-title">Quản lý thành viên</h1>
                    <p class="ao-desc">Quản lý tài khoản, số dư và cấp bậc thành viên</p>
                </div>
                <div class="d-flex gap-2 flex-wrap mt-3 mt-sm-0">
                    <a href="{{ route('admin.users.export-emails') }}" class="ao-btn ao-btn--secondary" title="Xuất file email">
                        <iconify-icon icon="solar:download-bold"></iconify-icon> Xuất Email
                    </a>
                    <button type="button" class="ao-btn ao-btn--outline" onclick="logoutAll()" title="Đăng xuất tất cả thành viên">
                        <iconify-icon icon="solar:logout-2-bold"></iconify-icon> Đăng xuất tất cả
                    </button>
                    <button type="button" class="ao-btn ao-btn--outline" onclick="regenerateAllApiKeys()" title="Tạo lại API key cho tất cả thành viên">
                        <iconify-icon icon="solar:key-bold"></iconify-icon> Tạo lại API Key
                    </button>
                </div>
            </div>
        </div>

        {{-- Thống kê --}}
        <div class="ao-stats ao-stats--4">
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--primary"><iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Tổng thành viên</span>
                    <span class="ao-stat__value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--success"><iconify-icon icon="solar:user-check-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Hoạt động</span>
                    <span class="ao-stat__value">{{ number_format($stats['active'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--danger"><iconify-icon icon="solar:user-block-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Bị ban</span>
                    <span class="ao-stat__value">{{ number_format($stats['banned'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="ao-stat">
                <div class="ao-stat__icon ao-stat__icon--info"><iconify-icon icon="solar:shield-user-bold"></iconify-icon></div>
                <div class="ao-stat__content">
                    <span class="ao-stat__label">Quản trị viên</span>
                    <span class="ao-stat__value">{{ number_format($stats['admin'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        {{-- Bộ lọc --}}
        <div class="ao-filter-card">
            <form method="GET" action="{{ route('admin.users.index') }}" class="ao-filter">
                <div class="ao-filter__row ao-filter__row--1">
                    <div class="ao-filter__group">
                        <label class="ao-filter__label">Tìm kiếm</label>
                        <input type="text" name="search" class="ao-filter__input" value="{{ $search ?? '' }}" placeholder="Username, tên, email, SĐT...">
                    </div>
                    <div class="ao-filter__group" x-data="adminSimpleSelect('role')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Vai trò</label>
                        <input type="hidden" name="role" :value="selected">
                        <div class="alpine-select ao-filter__select-wrap">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-users') + ' alpine-select-icon-svg'"></i>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <i :class="(opt.iconSvg || 'ti ti-user') + ' alpine-select-icon-svg'"></i>
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ao-filter__group" x-data="adminSimpleSelect('is_banned')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Trạng thái</label>
                        <input type="hidden" name="is_banned" :value="selected">
                        <div class="alpine-select ao-filter__select-wrap">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-list') + ' alpine-select-icon-svg'"></i>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <i :class="(opt.iconSvg || 'ti ti-list') + ' alpine-select-icon-svg'"></i>
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ao-filter__group" x-data="adminSimpleSelect('per_page')" @click.outside="close()" :class="{ 'alpine-select-open': open }">
                        <label class="ao-filter__label">Hiển thị</label>
                        <input type="hidden" name="per_page" :value="selected">
                        <div class="alpine-select ao-filter__select-wrap">
                            <button type="button" class="alpine-select-toggle" @click="toggle()">
                                <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-list-numbers') + ' alpine-select-icon-svg'"></i>
                                <span class="alpine-select-text" x-text="selectedLabel || placeholder"></span>
                                <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                            </button>
                            <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                <div class="alpine-select-search"><input type="text" :placeholder="searchPlaceholder" x-model="searchQuery" @click.stop></div>
                                <div class="alpine-select-options">
                                    <template x-for="opt in filteredOptions" :key="opt.value">
                                        <div class="alpine-select-item" @click="selectOption(opt)">
                                            <i :class="(opt.iconSvg || 'ti ti-list-numbers') + ' alpine-select-icon-svg'"></i>
                                            <span class="alpine-select-text" x-text="opt.label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ao-filter__actions">
                        <button type="submit" class="ao-btn ao-btn--primary"><iconify-icon icon="solar:magnifer-bold"></iconify-icon> Tìm kiếm</button>
                        <a href="{{ route('admin.users.index') }}" class="ao-btn ao-btn--secondary"><iconify-icon icon="solar:refresh-bold"></iconify-icon> Làm mới</a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Danh sách thành viên --}}
        <div class="ao-list-card">
            <div class="ao-list-card__head">
                <h2 class="ao-list-card__title"><iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon> Danh sách thành viên <span class="ao-list-card__count">{{ $users->total() }}</span></h2>
            </div>
            <div class="ao-list-card__body">
                @if($users->count() > 0)
                    <div class="table-responsive">
                        <table class="ao-table">
                            <thead>
                                <tr>
                                    <th>Thành viên / Thông tin</th>
                                    <th>Vai trò & Cấp bậc</th>
                                    <th class="ao-table__right">Số dư / Tổng nạp</th>
                                    <th class="ao-table__center">Trạng thái</th>
                                    <th class="ao-table__right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                    <tr>
                                        <td>
                                            <div class="ao-order-cell">
                                                <span class="ao-order-cell__placeholder"><iconify-icon icon="solar:user-bold"></iconify-icon></span>
                                                <div class="ao-order-cell__info">
                                                    <span class="ao-order-cell__name" title="{{ $user->name }}">{{ $user->username }}</span>
                                                    <span class="ao-order-cell__id">#{{ $user->id }}</span>
                                                    <span class="ao-order-cell__meta text-muted small">{{ $user->name }}</span>
                                                    <span class="ao-order-cell__meta text-muted small">{{ $user->email }}</span>
                                                    @if($user->phone)
                                                        <span class="ao-order-cell__meta text-muted small">{{ $user->phone }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                                @if ($user->role === 'admin')
                                                    <span class="ao-badge ao-badge--danger">Admin</span>
                                                @else
                                                    <span class="ao-badge ao-badge--primary">Thành viên</span>
                                                @endif
                                                <span class="badge bg-info">{{ $user->userLevel->display_name ?? $user->level }}</span>
                                                @if($user->registration_source === 'zalo')
                                                    <span class="badge bg-primary" title="Đăng ký qua Zalo">Zalo</span>
                                                @elseif($user->registration_source === 'google')
                                                    <span class="badge bg-danger" title="Đăng ký qua Google"><i class="ti ti-brand-google me-1"></i>Google</span>
                                                @else
                                                    <span class="badge bg-secondary">Web</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="ao-table__right">
                                            <span class="ao-order-charge text-success fw-semibold">{{ number_format($user->balance) }}₫</span>
                                            <span class="d-block small text-muted">Nạp: {{ number_format($user->total_deposit ?? 0) }}₫</span>
                                        </td>
                                        <td class="ao-table__center">
                                            @if ($user->is_banned)
                                                <span class="ao-badge ao-badge--danger">Bị ban</span>
                                            @else
                                                <span class="ao-badge ao-badge--success">Hoạt động</span>
                                            @endif
                                            @if ($user->two_factor_enabled)
                                                <span class="badge bg-success ms-1">2FA</span>
                                            @endif
                                            <span class="d-block small text-muted mt-1">{{ $user->created_at->format('d/m/Y H:i') }}</span>
                                        </td>
                                        <td class="ao-table__right">
                                            <div class="ao-actions">
                                                <button type="button" class="ao-actions__btn ao-actions__btn--primary" onclick="editUser({{ $user->id }})" title="Sửa"><iconify-icon icon="solar:pen-2-bold"></iconify-icon></button>
                                                <div class="ao-dropdown">
                                                    <button type="button" class="ao-actions__btn ao-actions__btn--ghost" data-bs-toggle="dropdown" aria-expanded="false"><iconify-icon icon="solar:menu-dots-bold"></iconify-icon></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="editUser({{ $user->id }})"><iconify-icon icon="solar:pen-2-bold" class="me-2"></iconify-icon>Sửa</a></li>
                                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="updateBalance({{ $user->id }})"><iconify-icon icon="solar:wallet-bold" class="me-2"></iconify-icon>Cộng/Trừ tiền</a></li>
                                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="updateLevel({{ $user->id }})"><iconify-icon icon="solar:star-bold" class="me-2"></iconify-icon>Cấp bậc</a></li>
                                                        @if ($user->two_factor_enabled)
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="disable2FA({{ $user->id }})"><iconify-icon icon="solar:shield-off-bold" class="me-2"></iconify-icon>Tắt 2FA</a></li>
                                                        @endif
                                                        @if ($user->payment_pin)
                                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="resetPaymentPin({{ $user->id }})"><iconify-icon icon="solar:key-off-bold" class="me-2"></iconify-icon>Reset PIN</a></li>
                                                        @endif
                                                        @if ($user->role !== 'admin')
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a class="dropdown-item {{ $user->is_banned ? 'text-success' : 'text-danger' }}" href="javascript:void(0)" onclick="toggleBan({{ $user->id }}, {{ $user->is_banned ? 'true' : 'false' }})"><iconify-icon icon="solar:{{ $user->is_banned ? 'user-check' : 'user-block' }}-bold" class="me-2"></iconify-icon>{{ $user->is_banned ? 'Gỡ ban' : 'Ban' }}</a></li>
                                                            <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="deleteUser({{ $user->id }})"><iconify-icon icon="solar:trash-bin-2-bold" class="me-2"></iconify-icon>Xóa</a></li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="ao-empty">
                        <iconify-icon icon="solar:users-group-rounded-bold" class="ao-empty__icon"></iconify-icon>
                        <p class="ao-empty__title">Không tìm thấy thành viên nào</p>
                        <p class="ao-empty__desc">Thử thay đổi bộ lọc để xem kết quả</p>
                    </div>
                @endif
            </div>
        </div>

        @if($users->hasPages())
            <div class="ao-pagination-wrap">
                @include('components.pagination', ['paginator' => $users])
            </div>
        @endif
    </div>

    {{-- Modal Sửa thông tin thành viên --}}
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header border-0 pb-0 pt-4 px-4 bg-light rounded-top-3">
                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                        <span class="flex-shrink-0 text-primary" style="font-size: 1.5rem;"><iconify-icon icon="solar:pen-2-bold"></iconify-icon></span>
                        <div class="min-w-0">
                            <h5 class="modal-title fw-bold mb-0" id="editUserModalLabel">Sửa thông tin thành viên</h5>
                            <p class="text-muted small mb-0 mt-1">Cập nhật họ tên, email, số điện thoại và mật khẩu</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <form id="editUserForm">
                    <div class="modal-body px-4 pt-3 pb-4">
                        <input type="hidden" id="edit_user_id" name="user_id">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Họ tên <span class="text-danger">*</span></label>
                            <input type="text" class="form-control fw-semibold" id="edit_name" name="name" placeholder="Nhập họ tên" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control fw-semibold" id="edit_email" name="email" placeholder="email@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Số điện thoại</label>
                            <input type="text" class="form-control fw-semibold" id="edit_phone" name="phone" placeholder="Số điện thoại (tùy chọn)">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Vai trò <span class="text-danger">*</span></label>
                            <select class="form-control fw-semibold" id="edit_role" name="role" required>
                                <option value="member">Thành viên</option>
                                <option value="admin">Quản trị viên</option>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Mật khẩu mới</label>
                            <input type="password" class="form-control fw-semibold" id="edit_password" name="password" minlength="6" placeholder="Để trống nếu không đổi">
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light px-4 py-3 rounded-bottom-3">
                        <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary fw-semibold" id="editUserSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                            <span class="btn-text">Lưu thay đổi</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Cộng/Trừ tiền --}}
    <div class="modal fade" id="updateBalanceModal" tabindex="-1" aria-labelledby="updateBalanceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header border-0 pb-0 pt-4 px-4 bg-light rounded-top-3">
                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                        <span class="flex-shrink-0 text-success" style="font-size: 1.5rem;"><iconify-icon icon="solar:wallet-bold"></iconify-icon></span>
                        <div class="min-w-0">
                            <h5 class="modal-title fw-bold mb-0" id="updateBalanceModalLabel">Cộng/Trừ tiền</h5>
                            <p class="text-muted small mb-0 mt-1">Cộng hoặc trừ số dư vào tài khoản thành viên</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <form id="updateBalanceForm">
                    <div class="modal-body px-4 pt-3 pb-4">
                        <input type="hidden" id="balance_user_id" name="user_id">
                        <div class="mb-3" x-data="balanceTypeSelect()" @click.outside="open = false" :class="{ 'alpine-select-open': open }">
                            <label class="form-label fw-semibold">Loại thao tác <span class="text-danger">*</span></label>
                            <input type="hidden" name="type" id="balance_type" :value="selected">
                            <div class="alpine-select">
                                <button type="button" class="alpine-select-toggle form-control form-select text-start" @click="toggle()">
                                    <iconify-icon :icon="selected === 'add' ? 'solar:add-circle-bold' : 'solar:minus-circle-bold'" class="alpine-select-icon-svg"></iconify-icon>
                                    <span class="alpine-select-text" x-text="selectedLabel"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-options">
                                        <div class="alpine-select-item" @click="selectOption({ value: 'add', label: 'Cộng tiền' })">
                                            <iconify-icon icon="solar:add-circle-bold" class="alpine-select-icon-svg"></iconify-icon>
                                            <span class="alpine-select-text">Cộng tiền</span>
                                        </div>
                                        <div class="alpine-select-item" @click="selectOption({ value: 'subtract', label: 'Trừ tiền' })">
                                            <iconify-icon icon="solar:minus-circle-bold" class="alpine-select-icon-svg"></iconify-icon>
                                            <span class="alpine-select-text">Trừ tiền</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Số tiền (₫) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control fw-semibold" id="balance_amount" name="amount" min="1" placeholder="Nhập số tiền" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Ghi chú</label>
                            <textarea class="form-control fw-semibold" id="balance_note" name="note" rows="3" maxlength="500" placeholder="Ghi chú (tùy chọn)"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light px-4 py-3 rounded-bottom-3">
                        <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary fw-semibold" id="updateBalanceSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                            <span class="btn-text">Xác nhận</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Cấp bậc --}}
    <script>
        window.__levelModalOptions = @json($levels->map(fn($l) => ['value' => $l->name, 'label' => $l->display_name])->values()->toArray());
    </script>
    <div class="modal fade" id="updateLevelModal" tabindex="-1" aria-labelledby="updateLevelModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-3">
                <div class="modal-header border-0 pb-0 pt-4 px-4 bg-light rounded-top-3">
                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                        <span class="flex-shrink-0 text-warning" style="font-size: 1.5rem;"><iconify-icon icon="solar:star-bold"></iconify-icon></span>
                        <div class="min-w-0">
                            <h5 class="modal-title fw-bold mb-0" id="updateLevelModalLabel">Nâng cấp cấp bậc</h5>
                            <p class="text-muted small mb-0 mt-1">Chọn cấp bậc áp dụng cho thành viên</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <form id="updateLevelForm">
                    <div class="modal-body px-4 pt-3 pb-4">
                        <input type="hidden" id="level_user_id" name="user_id">
                        <div class="mb-0" x-data="levelSelectInModal(window.__levelModalOptions || [])" @click.outside="open = false" :class="{ 'alpine-select-open': open }">
                            <label class="form-label fw-semibold">Cấp bậc <span class="text-danger">*</span></label>
                            <input type="hidden" name="level" id="level_select" :value="selected">
                            <div class="alpine-select">
                                <button type="button" class="alpine-select-toggle form-control form-select text-start" @click="toggle()">
                                    <i :class="(selectedOption && selectedOption.iconSvg ? selectedOption.iconSvg : 'ti ti-star') + ' alpine-select-icon-svg'"></i>
                                    <span class="alpine-select-text" x-text="selectedLabel || '— Chọn cấp bậc —'"></span>
                                    <iconify-icon icon="solar:alt-arrow-down-bold" class="alpine-select-arrow"></iconify-icon>
                                </button>
                                <div class="alpine-select-menu" x-show="open" x-transition x-cloak>
                                    <div class="alpine-select-search"><input type="text" placeholder="Tìm cấp bậc..." x-model="searchQuery" @click.stop></div>
                                    <div class="alpine-select-options">
                                        <template x-for="opt in filteredOptions" :key="opt.value">
                                            <div class="alpine-select-item" @click="selectOption(opt)">
                                                <i class="ti ti-star alpine-select-icon-svg"></i>
                                                <span class="alpine-select-text" x-text="opt.label"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 bg-light px-4 py-3 rounded-bottom-3">
                        <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary fw-semibold" id="updateLevelSubmitBtn">
                            <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                            <span class="btn-text">Cập nhật</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', function() {
            Alpine.data('levelSelectInModal', function(options) {
                var opts = Array.isArray(options) ? options : [];
                return {
                    options: opts,
                    selected: '',
                    open: false,
                    searchQuery: '',
                    get selectedOption() {
                        if (!this.selected) return null;
                        return this.options.find(function(o) { return o.value === this.selected; }.bind(this)) || null;
                    },
                    get selectedLabel() { var o = this.selectedOption; return o ? o.label : ''; },
                    get filteredOptions() {
                        var q = (this.searchQuery || '').toLowerCase().trim();
                        if (!q) return this.options;
                        return this.options.filter(function(o) { return (o.label || '').toLowerCase().indexOf(q) !== -1; });
                    },
                    selectOption: function(opt) { this.selected = opt.value; this.open = false; },
                    toggle: function() { this.open = !this.open; if (this.open) this.searchQuery = ''; },
                    init: function() { var self = this; window.__levelModalSetSelected = function(v) { self.selected = v || ''; }; }
                };
            });
            Alpine.data('balanceTypeSelect', function() {
                return {
                    selected: 'add',
                    open: false,
                    get selectedLabel() { return this.selected === 'add' ? 'Cộng tiền' : 'Trừ tiền'; },
                    selectOption: function(opt) { this.selected = opt.value; this.open = false; },
                    toggle: function() { this.open = !this.open; }
                };
            });
        });
    </script>
@endsection
