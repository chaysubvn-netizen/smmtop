@extends('admin.layouts.app')

@section('title', 'Cộng trừ tiền thành viên - Quản trị')

@section('content')
    <div class="ao-page">
        <div class="ao-header mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary text-white rounded-3 p-2 d-flex shadow-sm">
                        <iconify-icon icon="solar:wallet-money-bold-duotone" style="font-size: 30px;"></iconify-icon>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold">Điều chỉnh quỹ thành viên</h4>
                        <p class="text-muted small mb-0">Thực hiện cộng hoặc trừ số dư thủ công cho thành viên hệ thống</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4" x-data="memberAdjustment()">
            <div class="col-xl-5 col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:pen-new-square-bold" class="text-primary fs-5"></iconify-icon>
                        <h6 class="mb-0 fw-bold">Thông Tin</h6>
                    </div>
                    <div class="card-body p-4">
                        <form id="manualAddBalanceForm" @submit.prevent="submitForm">
                            @csrf
                            <div class="mb-4">
                                <label class="form-label d-flex justify-content-between">
                                    <span class="fw-bold">1. Tìm kiếm thành viên <span class="text-danger">*</span></span>
                                    <span class="small text-primary cursor-pointer" x-show="selectedUser"
                                        @click="clearSelection()">Thay đổi</span>
                                </label>

                                <div class="position-relative">
                                    <div x-show="!selectedUser" class="animate__animated animate__fadeIn">
                                        <input type="text" class="form-control"
                                            placeholder="Nhập ID, Username, Email hoặc SĐT..." x-model="query"
                                            @input.debounce.300ms="search()" @focus="open = true"
                                            @keydown.enter.prevent="selectFirstResult()">

                                        <div class="search-results-menu shadow-lg"
                                            x-show="open && (results.length > 0 || loading)" x-cloak
                                            @click.outside="open = false">
                                            <template x-if="loading">
                                                <div class="p-3 text-center">
                                                    <div class="spinner-border spinner-border-sm text-primary"></div>
                                                    <span class="ms-2 small">Đang tìm...</span>
                                                </div>
                                            </template>
                                            <template x-for="user in results" :key="user.id">
                                                <div class="search-item p-3 border-bottom d-flex align-items-center gap-2"
                                                    @click="selectUser(user)">
                                                    <div class="avatar-sm bg-primary-light text-primary rounded-circle d-flex align-items-center justify-content-center"
                                                        style="width:32px;height:32px;">
                                                        <iconify-icon icon="solar:user-bold"></iconify-icon>
                                                    </div>
                                                    <div class="flex-grow-1 overflow-hidden">
                                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                                            <span class="fw-bold text-dark" x-text="user.username"></span>
                                                            <span class="badge bg-light text-dark fw-bold"
                                                                x-text="'ID: #' + user.id"></span>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="small text-muted text-truncate"
                                                                x-text="user.email || 'N/A'"></span>
                                                            <span class="fw-bold text-success small"
                                                                x-text="formatMoney(user.balance) + '₫'"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div x-show="selectedUser"
                                        class="selected-user-box p-3 rounded-3 shadow-sm animate__animated animate__zoomIn"
                                        x-cloak>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                                                style="width:48px;height:48px;">
                                                <iconify-icon icon="solar:user-check-bold"
                                                    style="font-size:24px;"></iconify-icon>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0 fw-bold" x-text="selectedUser?.username"></h6>
                                                <div class="d-flex align-items-center gap-2 mt-1">
                                                    <span class="text-muted small"
                                                        x-text="'ID: #' + (selectedUser?.id || '')"></span>
                                                    <span class="text-dark small border-start ps-2">Số dư: <span
                                                            class="fw-bold text-success"
                                                            x-text="formatMoney(selectedUser?.balance || 0) + '₫'"></span></span>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger border-0"
                                                @click="clearSelection()"><iconify-icon icon="solar:close-circle-bold"
                                                    class="fs-5"></iconify-icon></button>
                                        </div>
                                    </div>
                                    <input type="hidden" name="user_id" :value="selectedUser?.id || ''">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">2. Loại thao tác <span
                                        class="text-danger">*</span></label>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="type" id="type_add" value="add" checked>
                                        <label
                                            class="btn btn-outline-success w-100 py-3 d-flex flex-column align-items-center gap-1 rounded-3"
                                            for="type_add">
                                            <iconify-icon icon="solar:add-circle-bold" class="fs-3"></iconify-icon>
                                            <span class="fw-bold">Cộng tiền</span>
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <input type="radio" class="btn-check" name="type" id="type_subtract"
                                            value="subtract">
                                        <label
                                            class="btn btn-outline-danger w-100 py-3 d-flex flex-column align-items-center gap-1 rounded-3"
                                            for="type_subtract">
                                            <iconify-icon icon="solar:minus-circle-bold" class="fs-3"></iconify-icon>
                                            <span class="fw-bold">Trừ tiền</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">3. Số tiền điều chỉnh <span
                                        class="text-danger">*</span></label>
                                <div class="input-group mb-3" style="height: 60px;">
                                    <input type="number"
                                        class="form-control form-control-lg fw-bold text-center text-primary h-100"
                                        name="amount" min="1000" x-model="amount" placeholder="0" required
                                        style="font-size: 1.5rem;">
                                    <span class="input-group-text bg-white border-start-0 fw-bold h-100 px-3">₫</span>
                                </div>
                                <div class="d-flex flex-wrap gap-2 justify-content-center">
                                    <template x-for="val in [50000, 100000, 200000, 500000, 1000000]">
                                        <button type="button"
                                            class="btn btn-sm btn-light border fw-semibold px-3 py-2 rounded-pill shadow-xs transition-all"
                                            @click="amount = val" x-text="formatMoneyShort(val)">
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">4. Lý do điều chỉnh</label>
                                <textarea class="form-control border-light shadow-xs" name="note" rows="2"
                                    placeholder="Nhập lý do (tùy chọn)..."></textarea>
                            </div>

                            <button type="submit"
                                class="btn btn-primary w-100 shadow-sm d-flex align-items-center justify-content-center"
                                :disabled="submitting || !selectedUser">
                                <template x-if="!submitting">
                                    <iconify-icon icon="solar:check-read-bold" class="me-2"></iconify-icon>
                                </template>
                                <template x-if="submitting">
                                    <div class="spinner-border spinner-border-sm me-2"></div>
                                </template>
                                <span x-text="submitting ? 'Đang xử lý...' : 'Xác nhận thay đổi'"></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Cột phải: Lịch sử --}}
            <div class="col-xl-7 col-lg-6">
                <div class="card border-0 shadow-sm h-100"
                    style="border-radius: 12px; border: 1px solid #eef0f3 !important;">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:history-bold" class="text-primary fs-5"></iconify-icon>
                            <h6 class="mb-0 fw-bold">Giao dịch điều chỉnh gần đây</h6>
                        </div>
                        <a href="{{ route('admin.cashflows.index') }}?type=manual"
                            class="btn btn-sm btn-light-primary text-primary px-3 rounded-pill">Tất cả</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0" style="font-size: 13px;">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4">Thành viên</th>
                                        <th class="text-end">Biến động</th>
                                        <th class="text-end">Số dư mới</th>
                                        <th class="pe-4 text-end">Thời gian</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentTransactions as $tx)
                                        <tr>
                                            <td class="ps-4 py-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="avatar-sm bg-light text-muted rounded-circle d-flex align-items-center justify-content-center"
                                                        style="width:28px;height:28px;">
                                                        <iconify-icon icon="solar:user-bold"
                                                            style="font-size:14px;"></iconify-icon>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold">{{ $tx->user->username ?? 'Unknown' }}</div>
                                                        <div class="text-muted" style="font-size: 10px;">ID: #{{ $tx->user_id }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end py-3">
                                                <div class="fw-bold {{ $tx->amount > 0 ? 'text-success' : 'text-danger' }}">
                                                    {{ ($tx->amount > 0 ? '+' : '') . number_format($tx->amount) }}₫
                                                </div>
                                                <div class="text-muted" style="font-size: 10px;">{{ $tx->description }}</div>
                                            </td>
                                            <td class="text-end py-3">
                                                <div class="fw-bold">{{ number_format($tx->balance_after) }}₫</div>
                                                <div class="text-muted small" style="font-size: 10px;">Trước:
                                                    {{ number_format($tx->balance_before) }}₫
                                                </div>
                                            </td>
                                            <td class="pe-4 text-end py-3">
                                                <div class="fw-medium">{{ $tx->created_at->format('H:i') }}</div>
                                                <div class="text-muted" style="font-size: 10px;">
                                                    {{ $tx->created_at->format('d/m/Y') }}
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-5">
                                                <iconify-icon icon="solar:folder-error-bold"
                                                    class="fs-1 text-muted d-block mb-2"></iconify-icon>
                                                <span class="text-muted">Chưa có lịch sử điều chỉnh</span>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .input-group-text {
            border-radius: 5px !important;
        }

        .search-results-menu {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 1050;
            background: #fff;
            border: 1px solid #eef0f3;
            border-radius: 8px;
            margin-top: 5px;
            max-height: 300px;
            overflow-y: auto;
        }

        .search-item {
            cursor: pointer;
            transition: background 0.2s;
        }

        .search-item:hover {
            background: #f8fafc;
        }

        .selected-user-box {
            background: rgba(70, 128, 255, 0.05);
            border: 1px solid rgba(70, 128, 255, 0.15) !important;
        }

        .shadow-xs {
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .bg-primary-light {
            background: rgba(70, 128, 255, 0.1);
        }

        .transition-all {
            transition: all 0.2s;
        }

        .cursor-pointer {
            cursor: pointer;
        }

        /* Checkbox behavior like cards */
        .btn-check:checked+.btn-outline-success {
            background: rgba(40, 167, 69, 0.1);
            border-color: #28a745;
            color: #1e7e34;
        }

        .btn-check:checked+.btn-outline-danger {
            background: rgba(220, 53, 69, 0.1);
            border-color: #dc3545;
            color: #bd2130;
        }

        .transition-all:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1) !important;
        }
    </style>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('memberAdjustment', () => ({
                query: '',
                results: [],
                loading: false,
                open: false,
                selectedUser: null,
                amount: '',
                submitting: false,

                async search() {
                    const q = this.query.trim();
                    if (q.length < 2) {
                        this.results = [];
                        this.open = false;
                        return;
                    }

                    this.loading = true;
                    this.open = true;

                    try {
                        const response = await fetch(`{{ route('admin.users.search-ajax') }}?q=${encodeURIComponent(q)}`);
                        this.results = await response.json();

                        // Auto-select if exact match (ID or Username)
                        if (this.results.length === 1) {
                            const u = this.results[0];
                            if (u.username.toLowerCase() === q.toLowerCase() || u.id.toString() === q) {
                                this.selectUser(u);
                            }
                        }
                    } finally {
                        this.loading = false;
                    }
                },

                selectFirstResult() {
                    if (this.results.length > 0) this.selectUser(this.results[0]);
                },

                selectUser(user) {
                    this.selectedUser = user;
                    this.open = false;
                    this.query = '';
                    this.results = [];
                },

                clearSelection() {
                    this.selectedUser = null;
                    this.query = '';
                    this.open = false;
                },

                formatMoney(val) {
                    return new Intl.NumberFormat('vi-VN').format(val);
                },

                formatMoneyShort(val) {
                    if (val >= 1000000) return (val / 1000000) + ' Tr triệu';
                    if (val >= 1000) return (val / 1000) + 'k';
                    return val;
                },

                async submitForm(e) {
                    if (!this.selectedUser) {
                        Swal.fire({ icon: 'warning', title: 'Chưa chọn thành viên', text: 'Vui lòng tìm và chọn một thành viên.' });
                        return;
                    }

                    this.submitting = true;
                    const formData = new FormData(e.target);

                    try {
                        const response = await fetch('{{ route('admin.users.process-add-balance') }}', {
                            method: 'POST',
                            body: formData,
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        });

                        const res = await response.json();
                        if (res.status === 'success') {
                            await Swal.fire({ icon: 'success', title: 'Thành công', text: res.message, timer: 1500, showConfirmButton: false });
                            window.location.reload();
                        } else {
                            Swal.fire({ icon: 'error', title: 'Lỗi', text: res.message });
                        }
                    } catch (e) {
                        Swal.fire({ icon: 'error', title: 'Lỗi', text: 'Lỗi kết nối máy chủ.' });
                    } finally {
                        this.submitting = false;
                    }
                }
            }));
        });
    </script>
@endsection