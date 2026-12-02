@extends('admin.layouts.app')

@section('title', 'Danh sách mốc nạp tiền - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Danh sách mốc nạp tiền</h4>
                    <p class="text-muted mb-0">Quản lý các mốc nạp tiền và khuyến mãi</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMilestoneModal">
                        <i class="ti ti-plus me-2"></i>Tạo mốc nạp tiền
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Filters and Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list me-2"></i>Danh sách mốc nạp tiền
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.deposit-milestones.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Show</label>
                                <select name="per_page" class="form-control fw-semibold">
                                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                                    <option value="15" {{ $perPage == 15 ? 'selected' : '' }}>15</option>
                                    <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                                    <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                                    <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Sort by Date</label>
                                <select name="sort_by" class="form-control fw-semibold">
                                    <option value="created_at" {{ $sortBy == 'created_at' ? 'selected' : '' }}>Tất cả</option>
                                    <option value="min_amount" {{ $sortBy == 'min_amount' ? 'selected' : '' }}>Số tiền</option>
                                    <option value="bonus_percent" {{ $sortBy == 'bonus_percent' ? 'selected' : '' }}>Khuyến mãi</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Thứ tự</label>
                                <select name="sort_order" class="form-control fw-semibold">
                                    <option value="desc" {{ $sortOrder == 'desc' ? 'selected' : '' }}>Mới nhất</option>
                                    <option value="asc" {{ $sortOrder == 'asc' ? 'selected' : '' }}>Cũ nhất</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold w-100">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table id="milestones-table" class="table table-hover table-borderless"
                            data-base-url="{{ route('admin.deposit-milestones.index') }}">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Số tiền nạp tối thiểu</th>
                                    <th class="text-muted small">Khuyến mãi thêm</th>
                                    <th class="text-muted small">Thời hạn</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($milestones as $milestone)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold">{{ number_format($milestone->min_amount, 0, ',', '.') }} VND</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-success text-success">
                                                {{ $milestone->display_bonus_percent }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($milestone->expires_at)
                                                <div class="small">
                                                    <div class="fw-semibold">{{ $milestone->expires_at->format('d/m/Y H:i') }}</div>
                                                    @if($milestone->isExpired())
                                                        <small class="text-danger">Đã hết hạn</small>
                                                    @else
                                                        <small class="text-muted">{{ $milestone->expires_at->diffForHumans() }}</small>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-muted">Không giới hạn</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($milestone->is_active)
                                                <span class="badge bg-light-success text-success">Đang hoạt động</span>
                                            @else
                                                <span class="badge bg-light-secondary text-secondary">Đã tắt</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="btn btn-outline-info fw-semibold btn-sm edit-milestone"
                                                    data-id="{{ $milestone->id }}"
                                                    data-min-amount="{{ $milestone->min_amount }}"
                                                    data-bonus-percent="{{ $milestone->bonus_percent }}"
                                                    data-is-active="{{ $milestone->is_active ? 1 : 0 }}"
                                                    data-duration-days="{{ $milestone->expires_at ? $milestone->created_at->diffInDays($milestone->expires_at) : '' }}"
                                                    title="Sửa">
                                                    <i class="ti ti-edit me-1"></i>Sửa
                                                </button>
                                                <button type="button" class="btn btn-outline-danger fw-semibold btn-sm delete-milestone"
                                                    data-id="{{ $milestone->id }}"
                                                    title="Xóa">
                                                    <i class="ti ti-trash me-1"></i>Xóa
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                                Showing {{ $perPage }} of 0 Results
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($milestones->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $milestones])
                        </div>
                    @endif

                    @if($milestones->count() > 0)
                        <div class="text-muted small mt-3">
                            Showing {{ $milestones->firstItem() }} to {{ $milestones->lastItem() }} of {{ $milestones->total() }} Results
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Add Milestone Modal -->
    <div class="modal fade" id="addMilestoneModal" tabindex="-1" aria-labelledby="addMilestoneModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="avtar avtar-s btn-light-primary me-3">
                            <i class="ti ti-wallet f-20"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-semibold" id="addMilestoneModalLabel">
                                <i class="ti ti-plus me-2"></i>Tạo mốc nạp mới
                            </h5>
                            <small class="text-muted">Thêm mốc nạp tiền với khuyến mãi</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addMilestoneForm" method="POST" action="{{ route('admin.deposit-milestones.store') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Nạp tối thiểu <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="min_amount" placeholder="Nhập số tiền nạp tối thiểu" required min="0" step="1">
                                <span class="input-group-text">VND</span>
                            </div>
                            <small class="text-muted">Số tiền nạp tối thiểu để được nhận khuyến mãi</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Khuyến mãi <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="bonus_percent" placeholder="10" required min="0" max="100" step="0.01">
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Nhập chiết khấu khuyến mãi VD: 10 (tức khuyến mãi 10% khi nhập nạp tiền đủ mốc)</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Thời hạn mốc nạp (số ngày)
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="duration_days" id="duration_days_add" placeholder="Nhập số ngày" min="1" step="1">
                                <span class="input-group-text">ngày</span>
                            </div>
                            <small class="text-muted">Sau số ngày này, mốc nạp sẽ tự động tắt. Để trống nếu không giới hạn.</small>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active_add" checked>
                                <label class="form-check-label fw-semibold" for="is_active_add">Kích hoạt</label>
                            </div>
                        </div>
                    </div>
                </form>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" form="addMilestoneForm" class="btn btn-primary fw-semibold" id="submitAddBtn">
                        <i class="ti ti-device-floppy me-1"></i><span class="btn-text">Lưu</span>
                        <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Milestone Modal -->
    <div class="modal fade" id="editMilestoneModal" tabindex="-1" aria-labelledby="editMilestoneModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="avtar avtar-s btn-light-info me-3">
                            <i class="ti ti-edit f-20"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-semibold" id="editMilestoneModalLabel">
                                <i class="ti ti-edit me-2"></i>Sửa mốc nạp
                            </h5>
                            <small class="text-muted">Cập nhật thông tin mốc nạp tiền</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editMilestoneForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Nạp tối thiểu <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="min_amount" id="edit_min_amount" placeholder="Nhập số tiền nạp tối thiểu" required min="0" step="1">
                                <span class="input-group-text">VND</span>
                            </div>
                            <small class="text-muted">Số tiền nạp tối thiểu để được nhận khuyến mãi</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Khuyến mãi <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="bonus_percent" id="edit_bonus_percent" placeholder="10" required min="0" max="100" step="0.01">
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Nhập chiết khấu khuyến mãi VD: 10 (tức khuyến mãi 10% khi nhập nạp tiền đủ mốc)</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Thời hạn mốc nạp (số ngày)
                            </label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="duration_days" id="edit_duration_days" placeholder="Nhập số ngày" min="1" step="1">
                                <span class="input-group-text">ngày</span>
                            </div>
                            <small class="text-muted">Sau số ngày này, mốc nạp sẽ tự động tắt. Để trống nếu không giới hạn.</small>
                        </div>

                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active_edit">
                                <label class="form-check-label fw-semibold" for="is_active_edit">Kích hoạt</label>
                            </div>
                        </div>
                    </div>
                </form>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" form="editMilestoneForm" class="btn btn-primary fw-semibold" id="submitEditBtn">
                        <i class="ti ti-device-floppy me-1"></i><span class="btn-text">Cập nhật</span>
                        <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
