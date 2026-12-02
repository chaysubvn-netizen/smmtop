@extends('admin.layouts.app')

@section('title', 'Nhật ký Bot Zalo - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">NHẬT KÝ BOT ZALO</h4>
                    <p class="text-muted mb-0">Xem lịch sử thông báo Zalo đã gửi</p>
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-info">
                                <i class="ti ti-message-circle f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Tổng thông báo</p>
                            <h5 class="mb-0">{{ $stats['total'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-success">
                                <i class="ti ti-check f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Thành công</p>
                            <h5 class="mb-0">{{ $stats['success'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-s btn-light-danger">
                                <i class="ti ti-x f-24"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <p class="text-muted mb-1">Thất bại</p>
                            <h5 class="mb-0">{{ $stats['failed'] ?? 0 }}</h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list me-2"></i>Danh sách nhật ký
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('admin.zalo-logs.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Loại thông báo</label>
                                <select name="type" class="form-control fw-semibold">
                                    <option value="all" {{ $type == 'all' ? 'selected' : '' }}>Tất cả</option>
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}" {{ $type == $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">Trạng thái</label>
                                <select name="status" class="form-control fw-semibold">
                                    <option value="all" {{ $status == 'all' ? 'selected' : '' }}>Tất cả</option>
                                    <option value="success" {{ $status == 'success' ? 'selected' : '' }}>Thành công</option>
                                    <option value="failed" {{ $status == 'failed' ? 'selected' : '' }}>Thất bại</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control fw-semibold" 
                                       placeholder="Tìm kiếm..." value="{{ $search }}">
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
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary fw-semibold w-100">
                                    <i class="ti ti-filter me-1"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Table -->
                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Loại</th>
                                    <th class="text-muted small">Nội dung</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small">Thời gian</th>
                                    <th class="text-muted small">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>
                                            <span class="badge bg-light-primary">{{ $log->type_label }}</span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold small">{{ Str::limit($log->message, 100) }}</span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $log->status_badge }}">{{ $log->status_text }}</span>
                                        </td>
                                        <td>
                                            <div class="small">{{ $log->created_at->format('Y-m-d H:i:s') }}</div>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-outline-info fw-semibold btn-sm view-log" 
                                                data-log-id="{{ $log->id }}"
                                                data-type="{{ $log->type_label }}"
                                                data-message="{{ $log->message }}"
                                                data-status="{{ $log->status_text }}"
                                                data-variables="{{ json_encode($log->variables, JSON_PRETTY_PRINT) }}"
                                                data-response="{{ json_encode($log->response, JSON_PRETTY_PRINT) }}"
                                                data-error="{{ $log->error_message }}"
                                                data-time="{{ $log->created_at->format('Y-m-d H:i:s') }}">
                                                <i class="ti ti-eye me-1"></i>Xem
                                            </button>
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
                    @if($logs->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $logs])
                        </div>
                    @endif

                    @if($logs->count() > 0)
                        <div class="text-muted small mt-3">
                            Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} of {{ $logs->total() }} Results
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- View Log Modal -->
    <div class="modal fade" id="viewLogModal" tabindex="-1" aria-labelledby="viewLogModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <div class="d-flex align-items-center">
                        <div class="avtar avtar-s btn-light-info me-3">
                            <i class="ti ti-eye f-20"></i>
                        </div>
                        <div>
                            <h5 class="modal-title mb-0 fw-semibold" id="viewLogModalLabel">
                                Chi tiết nhật ký
                            </h5>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Loại thông báo</label>
                        <div class="badge bg-light-primary" id="modal-type"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Trạng thái</label>
                        <div>
                            <span class="badge" id="modal-status"></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thời gian</label>
                        <div class="small" id="modal-time"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nội dung</label>
                        <pre class="bg-light p-3 rounded small" id="modal-message" style="white-space: pre-wrap; word-wrap: break-word;"></pre>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Variables</label>
                        <pre class="bg-light p-3 rounded small" id="modal-variables" style="max-height: 200px; overflow-y: auto;"></pre>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Response</label>
                        <pre class="bg-light p-3 rounded small" id="modal-response" style="max-height: 200px; overflow-y: auto;"></pre>
                    </div>
                    <div class="mb-3 d-none" id="error-section">
                        <label class="form-label fw-semibold text-danger">Lỗi</label>
                        <div class="alert alert-danger mb-0" id="modal-error"></div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('.view-log').on('click', function() {
            const type = $(this).data('type');
            const message = $(this).data('message');
            const status = $(this).data('status');
            const variables = $(this).data('variables');
            const response = $(this).data('response');
            const error = $(this).data('error');
            const time = $(this).data('time');

            $('#modal-type').text(type);
            $('#modal-status').text(status);
            $('#modal-status').removeClass('bg-light-success bg-light-danger');
            $('#modal-status').addClass(status === 'Thành công' ? 'bg-light-success' : 'bg-light-danger');
            $('#modal-time').text(time);
            $('#modal-message').text(message);
            $('#modal-variables').text(JSON.stringify(variables, null, 2));
            $('#modal-response').text(JSON.stringify(response, null, 2));
            
            if (error) {
                $('#error-section').removeClass('d-none');
                $('#modal-error').text(error);
            } else {
                $('#error-section').addClass('d-none');
            }

            new bootstrap.Modal(document.getElementById('viewLogModal')).show();
        });
    });
</script>
@endpush


