@extends('admin.layouts.app')

@section('title', 'Danh sách IP bị chặn - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Danh sách IP bị chặn</h4>
                    <p class="text-muted mb-0">Quản lý danh sách IP bị chặn</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBlockedIpModal">
                        <i class="ti ti-plus me-2"></i>Thêm IP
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
                        <i class="ti ti-list me-2"></i>Danh sách IP bị chặn
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.blocked-ips.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Tìm IP</label>
                                <input type="text" name="search" class="form-control fw-semibold" 
                                       placeholder="Nhập IP hoặc lý do..." value="{{ $search }}">
                            </div>
                            <div class="col-md-2">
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
                                    <option value="banned_at" {{ $sortBy == 'banned_at' ? 'selected' : '' }}>Ngày chặn</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Thứ tự</label>
                                <select name="sort_order" class="form-control fw-semibold">
                                    <option value="desc" {{ $sortOrder == 'desc' ? 'selected' : '' }}>Mới nhất</option>
                                    <option value="asc" {{ $sortOrder == 'asc' ? 'selected' : '' }}>Cũ nhất</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold w-100">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table id="blocked-ips-table" class="table table-hover table-borderless"
                            data-base-url="{{ route('admin.blocked-ips.index') }}">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Địa chỉ IP</th>
                                    <th class="text-muted small">Vị trí</th>
                                    <th class="text-muted small">Thiết bị</th>
                                    <th class="text-muted small">Attempts</th>
                                    <th class="text-muted small">Banned</th>
                                    <th class="text-muted small">Lý do</th>
                                    <th class="text-muted small">Thời gian</th>
                                    <th class="text-muted small">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($blockedIps as $blockedIp)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold font-monospace">{{ $blockedIp->ip_address }}</span>
                                        </td>
                                        <td>
                                            <span class="text-muted small">
                                                <i class="ti ti-map-pin me-1"></i>
                                                {{ $blockedIp->location ?? 'Unknown' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-muted small">
                                                <i class="ti ti-device-desktop me-1"></i>
                                                {{ $blockedIp->device_info ?? 'Unknown' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-warning">{{ $blockedIp->attempts }}</span>
                                        </td>
                                        <td>
                                            @if($blockedIp->is_banned)
                                                <span class="badge bg-light-danger">Banned</span>
                                            @else
                                                <span class="badge bg-light-success">Active</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="text-muted small">{{ $blockedIp->reason ?? 'Đăng nhập thất bại quá nhiều lần' }}</span>
                                        </td>
                                        <td>
                                            <div class="small">
                                                @if($blockedIp->banned_at)
                                                    {{ $blockedIp->banned_at->format('Y-m-d H:i:s') }}
                                                @else
                                                    {{ $blockedIp->created_at->format('Y-m-d H:i:s') }}
                                                @endif
                                                @if($blockedIp->expires_at && $blockedIp->expires_at > now())
                                                    <br><span class="text-muted">Hết hạn: {{ $blockedIp->expires_at->format('H:i:s') }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                @if($blockedIp->is_banned)
                                                    <button type="button" class="btn btn-outline-success fw-semibold btn-sm unblock-ip" 
                                                        data-id="{{ $blockedIp->id }}"
                                                        data-ip="{{ $blockedIp->ip_address }}"
                                                        title="Mở khóa IP">
                                                        <i class="ti ti-lock-open me-1"></i>Mở khóa
                                                    </button>
                                                @endif
                                                <button type="button" class="btn btn-outline-danger fw-semibold btn-sm delete-ip" 
                                                    data-id="{{ $blockedIp->id }}"
                                                    data-ip="{{ $blockedIp->ip_address }}"
                                                    title="Xóa">
                                                    <i class="ti ti-trash me-1"></i>Xóa
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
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
                    @if($blockedIps->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $blockedIps])
                        </div>
                    @endif

                    @if($blockedIps->count() > 0)
                        <div class="text-muted small mt-3">
                            Showing {{ $blockedIps->firstItem() }} to {{ $blockedIps->lastItem() }} of {{ $blockedIps->total() }} Results
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Add Blocked IP Modal -->
    <div class="modal fade" id="addBlockedIpModal" tabindex="-1" aria-labelledby="addBlockedIpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="avtar avtar-s btn-light-danger me-3">
                            <i class="ti ti-ban f-20"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-semibold" id="addBlockedIpModalLabel">
                                <i class="ti ti-plus me-2"></i>Thêm IP cần Block
                            </h5>
                            <small class="text-muted">Chặn địa chỉ IP truy cập hệ thống</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="addBlockedIpForm" method="POST" action="{{ route('admin.blocked-ips.store') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Địa chỉ IP cần Block <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" name="ip_addresses" rows="5" 
                                      placeholder="Nhập địa chỉ IP cần Block, mỗi địa chỉ một dòng&#10;VD:&#10;123.25.78.130&#10;14.242.197.59&#10;116.104.179.174" required></textarea>
                            <small class="text-muted">Nhập địa chỉ IP cần Block, mỗi địa chỉ một dòng</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                Lý do chặn (nếu có)
                            </label>
                            <textarea class="form-control" name="reason" rows="3" 
                                      placeholder="Nhập lý do block ip nếu có"></textarea>
                            <small class="text-muted">Nhập lý do block ip nếu có</small>
                        </div>
                    </div>
                </form>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" form="addBlockedIpForm" class="btn btn-primary fw-semibold" id="submitAddBtn">
                        <i class="ti ti-device-floppy me-1"></i><span class="btn-text">Lưu</span>
                        <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection


