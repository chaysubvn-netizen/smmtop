@extends('admin.layouts.app')

@section('title', 'Quản lý ngân hàng - Admin')

@section('content')
<style>
    .banks-action-btn {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        min-height: 34px !important;
        flex-shrink: 0 !important;
        border-radius: 50% !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        transition: all 0.22s ease !important;
        border: none !important;
        cursor: pointer !important;
        text-decoration: none !important;
    }
    .banks-action-btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.12) !important;
        opacity: 0.85 !important;
    }
    .banks-action-btn.btn-edit {
        background-color: rgba(66, 133, 244, 0.1) !important;
        color: #4285F4 !important;
    }
    .banks-action-btn.btn-delete {
        background-color: rgba(220, 53, 69, 0.1) !important;
        color: #DC3545 !important;
    }
</style>
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý ngân hàng</h4>
                    <p class="text-muted mb-0">Quản lý các ngân hàng và token API</p>
                </div>
                <div>
                    <a href="{{ route('admin.banks.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>Thêm ngân hàng
                    </a>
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

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="ti ti-alert-triangle me-2"></i>{{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-login me-2"></i>Cấu hình ACB Direct API (Auto Bank)
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('admin.banks.save-acb') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Tài khoản đăng nhập ACB</label>
                                <input type="text" class="form-control" name="username"
                                    value="{{ old('username', $acbConfig ? $acbConfig->bank_account : '') }}"
                                    placeholder="Tên đăng nhập ACB app" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Mật khẩu ACB</label>
                                <input type="password" class="form-control" name="password"
                                    value="{{ old('password', $acbConfig ? $acbConfig->bank_password : '') }}"
                                    placeholder="Nhập mật khẩu" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Số tài khoản nhận tiền</label>
                                <input type="text" class="form-control" name="account_number"
                                    value="{{ old('account_number', $acbConfig ? $acbConfig->account_number : '') }}"
                                    placeholder="Ví dụ: 123456" required>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ti ti-login me-1"></i>Đăng nhập
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-building-bank me-2"></i>Danh sách ngân hàng
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="banksTable" class="table table-hover table-borderless"
                            data-delete-base-url="{{ url('/admin/banks') }}">
                            <thead>
                                <tr>
                                    <th class="text-muted small">#</th>
                                    <th class="text-muted small">Icon</th>
                                    <th class="text-muted small">Tên ngân hàng</th>
                                    <th class="text-muted small">Mã</th>
                                    <th class="text-muted small">Số tài khoản</th>
                                    <th class="text-muted small">Tên chủ TK</th>
                                    <th class="text-muted small">Status</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($banks as $bank)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $bank->id }}</span></td>
                                        <td>
                                            @if($bank->icon)
                                                <img src="{{ asset($bank->icon) }}" alt="{{ $bank->name }}" class="rounded"
                                                    width="40" height="40" style="object-fit:cover">
                                            @else
                                                <div class="avtar avtar-xs btn-light-info">
                                                    <i class="ti ti-building-bank f-12"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-semibold">{{ $bank->name }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-primary">{{ $bank->code }}</span>
                                        </td>
                                        <td>
                                            <span class="text-muted">{{ $bank->account_number }}</span>
                                        </td>
                                        <td>
                                            <span class="text-muted">{{ $bank->account_name }}</span>
                                        </td>
                                        <td>
                                            @if($bank->is_active)
                                                <span class="badge bg-light-success">Hoạt động</span>
                                            @else
                                                <span class="badge bg-light-danger">Tạm dừng</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-2 align-items-center">
                                                <a href="{{ route('admin.banks.edit', $bank->id) }}"
                                                    class="banks-action-btn btn-edit" title="Sửa">
                                                    <i class="ti ti-edit f-16"></i>
                                                </a>
                                                <a href="javascript:void(0)"
                                                    class="banks-action-btn btn-delete"
                                                    data-action="delete" data-id="{{ $bank->id }}"
                                                    data-name="{{ $bank->name }}" title="Xóa">
                                                    <i class="ti ti-trash f-16"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                                                Chưa có ngân hàng nào
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($banks->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $banks])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection