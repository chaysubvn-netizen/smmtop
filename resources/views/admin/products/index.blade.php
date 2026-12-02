@extends('admin.layouts.app')

@section('title', 'Quản lý sản phẩm - Admin')

@section('content')
    <script type="application/json" id="admin-products-index-config">@json($adminProductsIndexConfig ?? [])</script>
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Quản lý sản phẩm</h4>
                    <p class="text-muted mb-0">Quản lý các sản phẩm bán hàng</p>
                </div>
                @if(!\App\Models\Site::getCurrentSite()?->isChildSite())
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-2"></i>Thêm sản phẩm
                    </a>
                </div>
                @endif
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

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="ti ti-package me-2"></i>Danh sách sản phẩm
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('admin.products.index') }}" class="mb-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="search" class="form-label fw-semibold small">Tìm kiếm:</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="ti ti-search"></i>
                                    </span>
                                    <input type="text" 
                                           name="search" 
                                           id="search" 
                                           class="form-control fw-semibold" 
                                           placeholder="Tên sản phẩm, SKU..." 
                                           value="{{ request('search') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="category_id" class="form-label fw-semibold small">Lọc theo danh mục:</label>
                                <select name="category_id" id="category_id" class="form-control fw-semibold">
                                    <option value="">-- Tất cả danh mục --</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="is_active" class="form-label fw-semibold small">Trạng thái:</label>
                                <select name="is_active" id="is_active" class="form-control fw-semibold">
                                    <option value="">-- Tất cả --</option>
                                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Hoạt động</option>
                                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Tạm dừng</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="ti ti-filter me-2"></i>Lọc
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-borderless">
                            <thead>
                                <tr>
                                    <th class="text-muted small">ID</th>
                                    <th class="text-muted small">Hình ảnh</th>
                                    <th class="text-muted small">Tên sản phẩm</th>
                                    <th class="text-muted small">Danh mục</th>
                                    <th class="text-muted small">Giá</th>
                                    <th class="text-muted small">Tồn kho</th>
                                    <th class="text-muted small">Đã bán</th>
                                    <th class="text-muted small">Trạng thái</th>
                                    <th class="text-muted small text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($products as $product)
                                    <tr>
                                        <td><span class="badge bg-light-primary">#{{ $product->id }}</span></td>
                                        <td>
                                            @if($product->image)
                                                <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                            @else
                                                <div class="avtar avtar-xs btn-light-secondary">
                                                    <i class="ti ti-package f-10"></i>
                                                </div>
                                            @endif
                                        </td>
                                        <td>
                                            <div>
                                                <span class="fw-semibold">{{ $product->name }}</span>
                                                @if($product->is_featured)
                                                    <span class="badge bg-warning text-dark ms-2">Nổi bật</span>
                                                @endif
                                                @if($product->sku)
                                                    <br><small class="text-muted">SKU: {{ $product->sku }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light-info">{{ $product->category->name ?? 'N/A' }}</span>
                                        </td>
                                        <td>
                                            <div>
                                                @if($product->sale_price)
                                                    <span class="text-decoration-line-through text-muted small">{{ number_format($product->price, 0, ',', '.') }}₫</span>
                                                    <br>
                                                    <span class="fw-bold text-danger">{{ number_format($product->sale_price, 0, ',', '.') }}₫</span>
                                                @else
                                                    <span class="fw-bold">{{ number_format($product->price, 0, ',', '.') }}₫</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            @if(($product->delivery_type ?? 'manual') == 'manual')
                                                <span class="badge bg-light-warning text-warning">Cần liên hệ</span>
                                            @elseif(($product->available_stock ?? 0) > 0)
                                                <span class="badge bg-light-success">{{ $product->available_stock }}</span>
                                                <small class="text-muted d-block">/ {{ $product->total_items ?? 0 }} tổng</small>
                                            @else
                                                <span class="badge bg-light-danger">Hết hàng</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-light-primary">{{ $product->sold_count ?? 0 }}</span>
                                        </td>
                                        <td>
                                            @if($product->is_active)
                                                <span class="badge bg-light-success text-success">
                                                    <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Hoạt động
                                                </span>
                                            @else
                                                <span class="badge bg-light-danger text-danger">
                                                    <i class="ti ti-circle-filled me-1" style="font-size: 8px;"></i>Tạm dừng
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                             <div class="d-flex gap-2 justify-content-end flex-wrap">
                                                 @if(!($isChildSite ?? false) && ($product->delivery_type ?? 'manual') == 'auto')
                                                     <a href="{{ route('admin.products.add-items', $product) }}" class="btn btn-outline-success fw-semibold" title="Thêm sản phẩm">
                                                         <i class="ti ti-plus me-1"></i>Add
                                                     </a>
                                                 @endif
                                                 <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline-info fw-semibold" title="Sửa">
                                                     <i class="ti ti-edit me-1"></i>Sửa
                                                 </a>
                                                 @if(!($isChildSite ?? false))
                                                 <button type="button" class="btn btn-outline-danger fw-semibold" onclick="deleteProduct({{ $product->id }})" title="Xóa">
                                                     <i class="ti ti-trash me-1"></i>Xóa
                                                 </button>
                                                 @endif
                                             </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="ti ti-inbox f-48 mb-3 d-block"></i>
                                                <p class="mb-0 fw-semibold">Chưa có sản phẩm nào</p>
                                                @if(!($isChildSite ?? false))
                                                <a href="{{ route('admin.products.create') }}" class="btn btn-primary mt-3">
                                                    <i class="ti ti-plus me-2"></i>Thêm sản phẩm đầu tiên
                                                </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($products->hasPages())
                        <div class="mt-4">
                            @include('components.pagination', ['paginator' => $products])
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

