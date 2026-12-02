@extends('admin.layouts.app')

@section('title', 'Thêm sản phẩm vào ' . $product->name . ' - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Thêm sản phẩm vào: {{ $product->name }}</h4>
                    <p class="text-muted mb-0">Thêm các tài khoản sản phẩm (định dạng: tk|mk|2fa)</p>
                </div>
                <div>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-2"></i>Quay lại
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-plus me-2"></i>Thêm sản phẩm
                    </h5>
                </div>
                <div class="card-body">
                    <form id="addItemsForm" method="POST" action="{{ route('admin.products.store-items', $product) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nhập sản phẩm <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="items" id="items" rows="15" placeholder="Nhập định dạng: tk|mk|2fa&#10;Mỗi dòng là một sản phẩm&#10;&#10;Ví dụ:&#10;username1|password1|2fa_code1&#10;username2|password2|2fa_code2&#10;username3|password3" required>{{ old('items') }}</textarea>
                            @error('items')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                            <small class="text-muted">Định dạng: <code>tk|mk|2fa</code> (mỗi dòng là một sản phẩm). 2fa có thể để trống.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Hoặc upload file TXT</label>
                            <input type="file" class="form-control" name="file" id="file" accept=".txt">
                            @error('file')
                                <small class="text-danger">{{ $message }}</small>
                            @enderror
                            <small class="text-muted">File TXT với định dạng tương tự (tối đa 5MB)</small>
                        </div>
                        <div class="alert alert-info">
                            <div class="d-flex align-items-start">
                                <i class="ti ti-info-circle me-2 mt-1"></i>
                                <div>
                                    <strong>Lưu ý:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Hệ thống sẽ tự động kiểm tra và bỏ qua các sản phẩm trùng lặp</li>
                                        <li>Định dạng: <code>username|password|2fa</code> (2fa có thể để trống)</li>
                                        <li>Mỗi dòng là một sản phẩm</li>
                                        <li>Các sản phẩm trùng lặp sẽ được hiển thị sau khi thêm</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                                <i class="ti ti-x me-2"></i>Hủy
                            </a>
                            <button type="submit" class="btn btn-primary btn-loading">
                                <i class="ti ti-device-floppy me-2"></i>Thêm sản phẩm
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-info-circle me-2"></i>Thông tin sản phẩm
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block">Tên sản phẩm</small>
                        <span class="fw-semibold">{{ $product->name }}</span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Tổng số sản phẩm đã thêm</small>
                        <span class="badge bg-light-info fw-semibold">{{ $product->total_items ?? 0 }}</span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Tồn kho (chưa bán)</small>
                        <span class="badge bg-light-success fw-semibold">{{ $product->available_stock ?? 0 }}</span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Đã bán</small>
                        <span class="badge bg-light-primary fw-semibold">{{ $product->sold_count ?? 0 }}</span>
                    </div>
                    <hr>
                    <div class="mb-0">
                        <small class="text-muted d-block mb-2">Giá sản phẩm</small>
                        @if($product->sale_price)
                            <div>
                                <span class="text-decoration-line-through text-muted small">{{ number_format($product->price, 0, ',', '.') }}₫</span>
                                <br>
                                <span class="fw-bold text-danger">{{ number_format($product->sale_price, 0, ',', '.') }}₫</span>
                            </div>
                        @else
                            <span class="fw-bold">{{ number_format($product->price, 0, ',', '.') }}₫</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script type="application/json" id="admin-products-add-items-config">@json($adminProductsAddItemsConfig ?? [])</script>
@endsection

