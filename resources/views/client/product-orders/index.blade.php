@extends('client.layouts.app')

@section('title', 'Lịch sử đơn hàng sản phẩm' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-package me-2"></i>Lịch sử đơn hàng sản phẩm
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Sản phẩm</th>
                                    <th>Số lượng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($orders as $order)
                                    <tr>
                                        <td>#{{ $order->id }}</td>
                                        <td>
                                            <div>
                                                <span class="fw-semibold">{{ $order->product_name }}</span>
                                                @if($order->category_name)
                                                    <br><small class="text-muted">{{ $order->category_name }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td>{{ $order->quantity }}</td>
                                        <td class="fw-bold text-primary">{{ $order->total_price_formatted }}</td>
                                        <td>
                                            <span class="badge {{ $order->status_badge_class }}">{{ $order->status_text }}</span>
                                        </td>
                                        <td>{{ $order->created_at_formatted }}</td>
                                        <td>
                                            <a href="{{ route('client.product-orders.show', $order) }}" class="btn btn-sm btn-info">
                                                <i class="ti ti-eye me-1"></i>Xem
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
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
