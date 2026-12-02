@extends('admin.layouts.app')

@section('title', 'Quản lý đơn hàng sản phẩm - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý đơn hàng sản phẩm</h4>
                    <p class="text-muted mb-0">Quản lý và xem chi tiết các đơn hàng sản phẩm</p>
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
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-package me-2"></i>Danh sách đơn hàng
                    </h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('admin.product-orders.index') }}" class="mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-medium">Tìm kiếm</label>
                                <input type="text" name="search" class="form-control" placeholder="ID, tên người dùng, email, sản phẩm..." value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Trạng thái</label>
                                <select name="status" class="form-control">
                                    <option value="">Tất cả</option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Đang chờ</option>
                                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Hoàn thành</option>
                                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Đã hủy</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-medium">Sản phẩm</label>
                                <select name="product_id" class="form-control">
                                    <option value="">Tất cả</option>
                                    @foreach($products as $product)
                                        <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-medium">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ti ti-filter me-2"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="mb-3" id="bulk-actions" style="display: none;">
                        <button type="button" class="btn btn-danger fw-semibold" id="bulk-delete-btn" onclick="bulkDeleteOrders()">
                            <i class="ti ti-trash me-2"></i>Xóa đã chọn
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">
                                        <input type="checkbox" id="select-all-orders" class="form-check-input" onchange="toggleSelectAll(this)">
                                    </th>
                                    <th>ID</th>
                                    <th>Người dùng</th>
                                    <th>Sản phẩm</th>
                                    <th>Số lượng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                    <th class="text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($orders as $order)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input order-checkbox" value="{{ $order->id }}" onchange="updateBulkActionButtons()">
                                        </td>
                                        <td>#{{ $order->id }}</td>
                                        <td>
                                            <div>
                                                <span class="fw-semibold">{{ $order->user->username }}</span>
                                                <br><small class="text-muted">{{ $order->user->email }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <span class="fw-semibold">{{ $order->product->name }}</span>
                                                @if($order->product->category)
                                                    <br><small class="text-muted">{{ $order->product->category->name }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td>{{ $order->quantity }}</td>
                                        <td class="fw-bold text-primary">{{ number_format($order->total_price, 0, ',', '.') }} ₫</td>
                                        <td>
                                            <span class="badge {{ $order->status_badge_class }}">{{ $order->status_text }}</span>
                                        </td>
                                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="text-end">
                                            <div class="d-flex gap-2 justify-content-end flex-wrap">
                                                <a href="{{ route('admin.product-orders.show', $order) }}" class="btn btn-outline-info fw-semibold" title="Xem chi tiết">
                                                    <i class="ti ti-eye me-1"></i>Xem
                                                </a>
                                                <button type="button" class="btn btn-outline-danger fw-semibold" onclick="deleteProductOrder({{ $order->id }})" title="Xóa">
                                                    <i class="ti ti-trash me-1"></i>Xóa
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox f-48 mb-3 d-block"></i>
                                                <p class="mb-0">Chưa có đơn hàng nào</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($orders->hasPages())
                        <div class="mt-4">
                            {{ $orders->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

