@extends('admin.layouts.app')

@section('title', 'Chi tiết đơn hàng #' . $order->id . ' - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Chi tiết đơn hàng #{{ $order->id }}</h4>
                    <p class="text-muted mb-0">Xem và quản lý đơn hàng sản phẩm</p>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-danger" onclick="deleteProductOrder({{ $order->id }})">
                        <i class="ti ti-trash me-2"></i>Xóa đơn hàng
                    </button>
                    <a href="{{ route('admin.product-orders.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-2"></i>Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="ti ti-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Thông tin đơn hàng</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted">ID:</td>
                            <td class="fw-semibold">#{{ $order->id }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Sản phẩm:</td>
                            <td class="fw-semibold">{{ $order->product->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Danh mục:</td>
                            <td>{{ $order->product->category->name ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Số lượng:</td>
                            <td>{{ $order->quantity }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tổng tiền:</td>
                            <td class="fw-bold text-primary">{{ number_format($order->total_price, 0, ',', '.') }} ₫</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Trạng thái:</td>
                            <td>
                                <span class="badge {{ $order->status_badge_class }}">{{ $order->status_text }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Ngày đặt:</td>
                            <td>{{ $order->created_at->format('d/m/Y H:i:s') }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Thông tin người dùng</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted">Username:</td>
                            <td class="fw-semibold">{{ $order->user->username }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Email:</td>
                            <td>{{ $order->user->email }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tên:</td>
                            <td>{{ $order->user->name ?? 'N/A' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if($order->contact_info || $order->productItem)
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Chi tiết giao hàng</h5>
                    </div>
                    <div class="card-body">
                        @if($order->contact_info)
                            <div class="mb-3">
                                <h6 class="fw-semibold mb-2">Thông tin liên lạc</h6>
                                <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3">
                                    <p class="mb-0">{{ $order->contact_info }}</p>
                                </div>
                            </div>
                        @endif
                        
                        @if($order->product_item_id && $order->productItem)
                            <div>
                                <h6 class="fw-semibold mb-2">Tài khoản đã giao</h6>
                                <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3">
                                    <p class="mb-1"><strong>Username:</strong> {{ $order->productItem->username }}</p>
                                    <p class="mb-1"><strong>Password:</strong> {{ $order->productItem->password }}</p>
                                    @if($order->productItem->two_factor)
                                        <p class="mb-0"><strong>2FA:</strong> {{ $order->productItem->two_factor }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Cập nhật trạng thái</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.product-orders.update-status', $order) }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4">
                                <label class="form-label">Trạng thái mới</label>
                                <select name="status" class="form-control" required>
                                    <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>Đang chờ</option>
                                    <option value="completed" {{ $order->status == 'completed' ? 'selected' : '' }}>Hoàn thành</option>
                                    <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                                </select>
                            </div>
                            <div class="col-md-8 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti ti-device-floppy me-2"></i>Cập nhật
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

