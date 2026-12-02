@extends('client.layouts.app')

@section('title', 'Chi tiết đơn hàng #' . $order->id . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-package me-2"></i>Chi tiết đơn hàng #{{ $order->id }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="fw-semibold mb-3">Thông tin đơn hàng</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-muted">Sản phẩm:</td>
                                    <td class="fw-semibold">{{ $order->product_name }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Danh mục:</td>
                                    <td>{{ $order->category_name }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Số lượng:</td>
                                    <td>{{ $order->quantity }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tổng tiền:</td>
                                    <td class="fw-bold text-primary">{{ $order->total_price_formatted }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Trạng thái:</td>
                                    <td>
                                        <span class="badge {{ $order->status_badge_class }}">{{ $order->status_text }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Ngày đặt:</td>
                                    <td>{{ $order->created_at_formatted }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            @if($order->contact_info)
                                <h6 class="fw-semibold mb-3">Thông tin liên lạc</h6>
                                <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3">
                                    <p class="mb-0">{{ $order->contact_info }}</p>
                                </div>
                            @endif

                            @if($order->has_product_item)
                                <h6 class="fw-semibold mb-3">Tài khoản</h6>
                                <div class="alert bg-light-success border border-1 border-dashed border-success text-success rounded-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold">Định dạng: tk|mk|2fa</span>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="copyFullAccount()">
                                            <i class="ti ti-copy me-1"></i>Copy
                                        </button>
                                    </div>
                                    <textarea class="form-control" id="account-text" rows="3" readonly style="background: white; font-family: monospace; font-size: 13px;">{{ $order->account_display_text }}</textarea>
                                </div>
                            @endif

                            @if($order->has_tut)
                                <h6 class="fw-semibold mb-3">Nội dung TUT / hướng dẫn</h6>
                                <div class="alert bg-light border border-1 border-dashed border-secondary rounded-3">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold">Bạn có thể copy toàn bộ nội dung TUT bên dưới.</span>
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyTutContent()">
                                            <i class="ti ti-copy me-1"></i>Copy TUT
                                        </button>
                                    </div>
                                    <textarea class="form-control" id="tut-content-text" rows="6" readonly style="background: #fff; font-size: 13px;">{{ $order->tut_content_plain }}</textarea>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="text-end">
                        <a href="{{ route('client.product-orders.index') }}" class="btn btn-secondary">
                            <i class="ti ti-arrow-left me-2"></i>Quay lại
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
