@extends('client.layouts.app')

@section('title', 'Sản phẩm' . ($site ? ' - ' . $site->site_name : ''))

@section('content')
<style>
                            .product-card-modern {
                                border-radius: 10px;
                                overflow: hidden;
                                transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
                                background: #ffffff;
                                border: 1px solid #f1f5f9;
                            }
                            .product-card-modern:hover {
                                transform: translateY(-5px);
                                box-shadow: 0 15px 35px rgba(0,0,0,0.06) !important;
                                border-color: rgba(var(--bs-primary-rgb), 0.2);
                            }
                            .product-thumb-modern {
                                width: 100%;
                                padding-top: 75%; /* 4:3 Aspect Ratio */
                                position: relative;
                                background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
                                overflow: hidden;
                            }
                            .product-thumb-modern img {
                                position: absolute;
                                top: 0;
                                left: 0;
                                width: 100%;
                                height: 100%;
                                object-fit: cover;
                                transition: transform 0.5s ease;
                            }
                            .product-card-modern:hover .product-thumb-modern img {
                                transform: scale(1.05);
                            }
                            .thumb-placeholder-modern {
                                position: absolute;
                                top: 0;
                                left: 0;
                                width: 100%;
                                height: 100%;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                            }
                            .thumb-placeholder-modern i {
                                font-size: 3rem;
                                color: #94a3b8;
                                opacity: 0.5;
                            }
                            .product-price-box {
                                background: #f8fafc;
                                border-radius: 10px;
                                padding: 10px 12px;
                                margin-top: 12px;
                                margin-bottom: 16px;
                                border: 1px dashed #cbd5e1;
                            }
                            .product-btn-buy {
                                border-radius: 10px;
                                padding: 10px 0;
                                font-weight: 600;
                                letter-spacing: 0.4px;
                                transition: all 0.2s;
                            }
                            .product-btn-buy:active {
                                transform: scale(0.97);
                            }
                        </style>
    <div class="content flex-column-fluid" id="kt_content">
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4 col-12">
                        <label class="form-label fw-semibold mb-2">Danh mục</label>
                        <button type="button"
                                id="btn-category-chooser"
                                class="btn category-filter-button w-100 fw-semibold text-start d-flex align-items-center justify-content-between"
                                data-selected-category-id="{{ $selectedCategoryId ?? '' }}">
                            <span class="d-inline-flex align-items-center gap-2 text-truncate" id="categoryDropdownLabel">
                                <span class="avatar avatar-xs rounded bg-light d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;">
                                    <i class="ti ti-list"></i>
                                </span>
                                <span class="text-truncate">
                                    {{ empty($selectedCategoryId) ? 'Tất cả danh mục' : ($selectedCategoryName ?? 'Tất cả danh mục') }}
                                </span>
                            </span>
                            <i class="ti ti-chevron-down ms-2 text-muted"></i>
                        </button>
                    </div>
                    <div class="col-md-8 col-12">
                        <label class="form-label fw-semibold mb-2">Từ khóa</label>
                        <div class="input-group input-group-solid">
                            <input type="text" id="ipt-keyword" class="form-control" placeholder="Nhập tên sản phẩm"
                                   value="{{ $keyword }}">
                            <button type="button" id="btn-search" class="btn btn-primary fw-semibold"
                                    onclick="onSearch()">
                                <i class="ti ti-search me-1"></i>Tìm kiếm
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @forelse($categories as $category)
            <div class="card mb-5 shadow-sm border-0">
                <div class="card-body pb-0">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between mb-3">
                        <div class="d-flex align-items-center gap-2">
                            @if($category['icon'])
                                <span class="avatar avatar-sm rounded bg-light">
                                    <img src="{{ $category['icon'] }}" alt="{{ $category['name'] }}" class="rounded" style="width:28px;height:28px;object-fit:contain;">
                                </span>
                            @else
                                <span class="avatar avatar-sm rounded bg-light text-primary d-inline-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                                    <i class="ti ti-folder"></i>
                                </span>
                            @endif
                            <h4 class="ls-1 mb-0 fw-bold">{{ $category['name'] }}</h4>
                        </div>
                        <div class="separator border-3 border-secondary w-100 d-sm-none my-2"></div>
                    </div>
                    <div class="separator border-2 border-secondary mb-3 d-none d-sm-block"></div>

                    <div class="row g-4 pb-3">
                        @foreach($category['products'] as $product)
                            <div class="col-6 col-md-4 col-lg-3 col-xxl-2">
                                <div class="card product-card-modern shadow-sm h-100 d-flex flex-column">
                                    <a href="{{ route('client.products.view', ['slug' => $category['slug'], 'product_id' => $product['id']]) }}" class="product-thumb-modern d-block">
                                        @if($product['image'])
                                            <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}">
                                        @else
                                            <div class="thumb-placeholder-modern">
                                                <i class="ti ti-package"></i>
                                            </div>
                                        @endif
                                        
                                        @if($product['delivery_type'] === 'manual')
                                            <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2 px-2 py-1 shadow-sm">Cần liên hệ</span>
                                        @elseif($product['available_stock'] <= 0)
                                            <span class="badge bg-danger position-absolute top-0 end-0 m-2 px-2 py-1 shadow-sm">Hết hàng</span>
                                        @endif
                                        
                                        @if($product['is_featured'])
                                            <span class="badge bg-danger position-absolute top-0 start-0 m-2 px-2 py-1 shadow-sm"><i class="ti ti-flame me-1"></i>Hot</span>
                                        @endif
                                    </a>
                                    
                                    <div class="card-body px-3 py-3 d-flex flex-column flex-grow-1">
                                        <a href="{{ route('client.products.view', ['slug' => $category['slug'], 'product_id' => $product['id']]) }}" class="text-decoration-none">
                                            <p class="mb-0 fw-bold text-dark text-truncate-2" style="font-size: 1.05rem; line-height: 1.4;">{{ $product['name'] }}</p>
                                        </a>
                                        
                                        <div class="product-price-box mt-auto">
                                            <div class="mb-1 text-muted" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Giá sản phẩm</div>
                                            <div class="d-flex align-items-center flex-wrap gap-2">
                                                @if($product['sale_price'])
                                                    <span class="fw-bold text-primary" style="font-size: 1.15rem;">
                                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                            {{ $selectedCurrency->format($product['sale_price_display'], $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                        @else
                                                            {{ number_format($product['sale_price'], 0, ',', '.') }}<sup class="ms-1">₫</sup>
                                                        @endif
                                                    </span>
                                                    <span class="text-muted text-decoration-line-through" style="font-size: 0.85rem;">
                                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                            {{ $selectedCurrency->format($product['price_display'], $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                        @else
                                                            {{ number_format($product['price'], 0, ',', '.') }}<sup class="ms-1">₫</sup>
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="fw-bold text-primary" style="font-size: 1.15rem;">
                                                        @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                                            {{ $selectedCurrency->format($product['price_display'], $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places) }}
                                                        @else
                                                            {{ number_format($product['price'], 0, ',', '.') }}<sup class="ms-1">₫</sup>
                                                        @endif
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            @if($product['delivery_type'] === 'auto')
                                                <span class="badge bg-light-primary text-primary px-2 py-1"><i class="ti ti-archive me-1"></i>Kho: {{ $product['available_stock'] }}</span>
                                            @else
                                                <span class="badge bg-light-secondary text-secondary px-2 py-1"><i class="ti ti-user me-1"></i>Thủ công</span>
                                            @endif
                                        </div>
                                        
                                        <a class="btn btn-primary product-btn-buy w-100 mt-auto" href="{{ route('client.products.view', ['slug' => $category['slug'], 'product_id' => $product['id']]) }}">
                                            <i class="ti ti-shopping-cart me-2"></i>Mua Ngay
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="text-muted">
                        <i class="ti ti-inbox fs-1 d-block mb-2"></i>
                        Chưa có sản phẩm nào
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div id="clientProductsConfig" class="d-none"
         data-index-url="{{ route('client.products.index') }}">
    </div>

    <!-- Category Select Modal -->
    <div class="modal fade" id="categorySelectModal" tabindex="-1" aria-labelledby="categorySelectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categorySelectModalLabel">Chọn danh mục</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item">
                            <button type="button"
                                    class="btn w-100 text-start d-flex align-items-center gap-2 category-modal-item {{ empty($selectedCategoryId) ? 'active' : '' }}"
                                    data-category-id="">
                                <span class="avatar avatar-xs rounded bg-light d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;">
                                    <i class="ti ti-list"></i>
                                </span>
                                <span>Tất cả danh mục</span>
                            </button>
                        </li>
                        @foreach($allCategories as $cat)
                            <li class="list-group-item">
                                <button type="button"
                                        class="btn w-100 text-start d-flex align-items-center gap-2 category-modal-item {{ $cat['is_selected'] ? 'active' : '' }}"
                                        data-category-id="{{ $cat['id'] }}"
                                        data-category-name="{{ $cat['name'] }}"
                                        data-category-icon="{{ $cat['icon'] }}">
                                    @if($cat['icon'])
                                        <img src="{{ $cat['icon'] }}" width="24" height="24" class="rounded" style="object-fit: contain;">
                                    @else
                                        <span class="avatar avatar-xs rounded bg-light d-inline-flex align-items-center justify-content-center" style="width:24px;height:24px;">
                                            <i class="ti ti-folder"></i>
                                        </span>
                                    @endif
                                    <span class="text-truncate">{{ $cat['name'] }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

