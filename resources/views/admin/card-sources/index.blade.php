@extends('admin.layouts.app')

@section('title', 'Quản lý nguồn Binance Pay - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý nguồn Binance Pay</h4>
                    <p class="text-muted mb-0">Quản lý các nguồn Binance Pay API Auto và thông tin đồng bộ giao dịch.</p>
                </div>
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSourceModal">
                        <i class="ti ti-plus me-2"></i>Thêm nguồn Binance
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

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- Cột trái: Danh sách nguồn -->
        <div class="col-lg-7">
            <div class="card h-100 mb-0">
                <div class="card-header bg-white border-bottom-0 pb-0">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-list me-2"></i>Danh sách nguồn Binance
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th class="text-muted small">Tên nguồn</th>
                                    <th class="text-muted small">Thông tin nguồn Binance</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($sources as $source)
                                    <tr class="{{ $selectedSourceId == $source->id ? 'table-primary-light' : '' }}">
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avtar avtar-xs btn-light-primary me-2">
                                                    <i class="ti ti-credit-card"></i>
                                                </div>
                                                <div>
                                                    <a href="{{ route('admin.card-sources.index', ['source_id' => $source->id]) }}" class="fw-bold text-dark text-decoration-none">
                                                        {{ $source->name }}
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($source->binance_id)
                                                <div class="small">ID Binance: <code>{{ Str::limit($source->binance_id, 18) }}</code></div>
                                            @endif
                                            @if($source->account_name)
                                                <div class="small mt-1">TK: <code>{{ Str::limit($source->account_name, 14) }}</code></div>
                                            @endif
                                            @if($source->qr_code_url)
                                                <div class="small mt-1">QR: <code>{{ Str::limit($source->qr_code_url, 18) }}</code></div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($source->is_active)
                                                <span class="badge bg-light-success">Hoạt động</span>
                                            @else
                                                <span class="badge bg-light-danger">Tạm dừng</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2">
                                                <button type="button" class="btn btn-sm btn-light-primary" title="Sửa"
                                                        data-bs-toggle="modal" data-bs-target="#editSourceModal{{ $source->id }}">
                                                    <i class="ti ti-edit"></i>
                                                </button>
                                                <form action="{{ route('admin.card-sources.destroy', $source->id) }}" method="POST" 
                                                      onsubmit="return confirm('Xóa nguồn này sẽ xóa toàn bộ bảng phí liên quan. Bạn có chắc chắn?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-light-danger" title="Xóa">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </form>
                                            </div>

                                            <!-- Edit Modal Inside Loop -->
                                            <div class="modal fade" id="editSourceModal{{ $source->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered text-start">
                                                    <div class="modal-content">
                                                        <form action="{{ route('admin.card-sources.update', $source->id) }}" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Sửa nguồn Binance</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Tên nguồn Binance <span class="text-danger">*</span></label>
                                                                    <input type="text" class="form-control" name="name" value="{{ $source->name }}" required placeholder="Ví dụ: Binance Pay API 1">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">ID Binance</label>
                                                                    <input type="text" class="form-control" name="binance_id" value="{{ $source->binance_id }}">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Tên tài khoản</label>
                                                                    <input type="text" class="form-control" name="account_name" value="{{ $source->account_name }}">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Binance API Key</label>
                                                                    <input type="text" class="form-control" name="api_token" autocomplete="off" placeholder="Để trống nếu không đổi">
                                                                </div>
<div class="mb-3"><label class="form-label fw-semibold">Binance Secret Key</label><input type="password" class="form-control" name="partner_key" autocomplete="new-password" placeholder="Để trống nếu không đổi"></div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold">Link mã QR</label>
                                                                    <input type="url" class="form-control" name="qr_code_url" value="{{ $source->qr_code_url }}">
                                                                </div>
                                                                <div class="form-check form-switch">
                                                                    <input class="form-check-input" type="checkbox" name="is_active" id="edit_active{{ $source->id }}" value="1" {{ $source->is_active ? 'checked' : '' }}>
                                                                    <label class="form-check-label" for="edit_active{{ $source->id }}">Kích hoạt nguồn này</label>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer border-0">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                                                                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">Chưa có nguồn Binance nào.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

</div>


    <!-- Add Modal -->
    <div class="modal fade" id="addSourceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('admin.card-sources.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Thêm nguồn Binance mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-start">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tên nguồn Binance <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="Ví dụ: Binance Pay API 1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ID Binance</label>
                            <input type="text" class="form-control" name="binance_id" placeholder="Nhập ID Binance">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tên tài khoản</label>
                            <input type="text" class="form-control" name="account_name" placeholder="Nhập tên tài khoản Binance">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Binance API Key</label>
                            <input type="text" class="form-control" name="api_token" placeholder="Nhập API Token">
                        </div>
<div class="mb-3"><label class="form-label fw-semibold">Binance Secret Key</label><input type="password" class="form-control" name="partner_key" autocomplete="new-password" placeholder="Để trống nếu không đổi"></div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Link mã QR</label>
                            <input type="url" class="form-control" name="qr_code_url" placeholder="Nhập link mã QR">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Kích hoạt nguồn này</label>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Thêm ngay</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <style>
        .table-primary-light {
            background-color: rgba(66, 133, 244, 0.05);
        }
        .nav-pills .nav-link.active {
            background-color: #4285F4;
            box-shadow: 0 4px 12px rgba(66, 133, 244, 0.35);
        }
        .bg-light-soft {
            background-color: #f8f9fa;
        }
        .card-telco {
            transition: all 0.25s ease;
            border-radius: 12px !important;
            overflow: hidden;
            border: 1px solid #4285F4 !important;
        }
        .input-group-text {
            background-color: #f8f9fa;
        }
        .form-control:focus {
            box-shadow: none;
            border-color: #4285F4;
        }
    </style>
@endsection
