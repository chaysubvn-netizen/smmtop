@extends('client.layouts.app')

@section('title', ($category->name ?? 'Sản phẩm') . ($site ? ' - ' . $site->site_name : ''))

@section('content')
    @php
        $selectedProduct = $defaultProduct ?? ($products && $products->count() > 0 ? $products->first() : null);
    @endphp

    <div class="row g-5 mb-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border">
                <div class="card-body p-3">
                    @if($selectedProduct && $selectedProduct->image)
                        <img src="{{ asset($selectedProduct->image) }}" alt="{{ $selectedProduct->name }}" class="img-fluid rounded w-100" id="product-main-image" style="max-width: 100%; max-height: 400px; object-fit: contain; border-radius: 0.475rem;">
                    @elseif($category->icon)
                        <img src="{{ asset($category->icon) }}" alt="{{ $category->name }}" class="img-fluid rounded w-100" id="product-main-image" style="max-width: 100%; max-height: 400px; object-fit: contain; border-radius: 0.475rem;">
                    @else
                        <div class="bg-light d-flex align-items-center justify-content-center rounded border" style="height: 300px; border-radius: 0.475rem;">
                            <i class="ti ti-package fs-48 text-muted"></i>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="row">
                <div class="col-lg-12">
                    <div class="mb-2">
                        <h2 class="text-dark fw-bold fs-3 mb-1" id="product-main-name">{{ $selectedProduct->name ?? $category->name }}</h2>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="product-meta-badge bg-light-success text-success" id="product-stock-wrapper">
                            <i class="ti ti-package me-1"></i> Có sẵn: <b id="product-stock">{{ $selectedProduct->display_stock_text ?? 0 }}</b>
                        </span>
                        <a class="product-meta-badge bg-light-primary text-primary text-decoration-none" href="{{ route('client.products.view', $category->slug) }}">
                            <i class="ti ti-folder me-1"></i> {{ $category->name }}
                        </a>
                        @if($selectedProduct && ($selectedProduct->product_type ?? 'normal') === 'tut')
                            <span class="badge bg-light-warning text-warning border border-warning border-dashed px-3 py-2 rounded-pill">
                                <i class="ti ti-book-2 me-1"></i> TUT / Hướng dẫn
                            </span>
                        @endif
                    </div>
                    <div class="mb-4">  
                        <div class="price-chip">
                            <span class="price-value" id="product-price">
                                @if($selectedProduct)
                                    {{ $selectedProduct->display_price_formatted ?? '0' }}
                                @else
                                    0
                                @endif
                            </span>
                            <span class="price-currency" id="product-currency">
                                @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
                                    {{ $selectedCurrency->symbol_right ?: $selectedCurrency->code }}
                                @else
                                    ₫
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="border-bottom border-2 mb-3"></div>
                    
                    @if($products && $products->count() > 0)
                        <div class="fw-semibold fs-6 mb-3 d-inline-flex align-items-center gap-2">
                            <span class="badge bg-light-success text-success border border-success border-dashed px-3 py-2 rounded-pill">
                                <i class="ti ti-check me-1"></i> Chọn sản phẩm
                            </span>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex flex-wrap gap-2 product-options">
                                @foreach($products as $product)
                                    <input type="radio" name="product" id="product-{{ $product->id }}" value="{{ $product->id }}" 
                                           data-name="{{ $product->name }}" 
                                           data-price="{{ $product->sale_price ?? $product->price }}" 
                                           data-inventory="{{ $product->available_stock }}" 
                                           data-image="{{ $product->image ? asset($product->image) : ($category->icon ? asset($category->icon) : '') }}"
                                           data-product-id="{{ $product->id }}"
                                           {{ ($selectedProduct && $selectedProduct->id == $product->id) ? 'checked' : (!$selectedProduct && $loop->first ? 'checked' : '') }}
                                           onchange="changeProduct()" class="d-none">
                                    <label for="product-{{ $product->id }}" class="product-option-btn">
                                        <i class="ti ti-package me-2 text-primary"></i>{{ $product->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold mb-2">
                            <i class="ti ti-shopping-cart me-1"></i>Số lượng
                        </label>
                        <div class="quantity-selector-wrapper">
                            <div class="input-group quantity-input-group">
                                <button class="btn btn-outline-secondary" type="button" id="btn-minus" onclick="decreaseQuantity()">
                                    <i class="ti ti-minus"></i>
                                </button>
                                <input type="number" class="form-control text-center fw-semibold" id="quantity" name="quantity" value="1" min="1" max="999" onchange="updateQuantity()">
                                <button class="btn btn-outline-secondary" type="button" id="btn-plus" onclick="increaseQuantity()">
                                    <i class="ti ti-plus"></i>
                                </button>
                            </div>
                            <div class="mt-2" id="max-quantity-text">
                                @if($selectedProduct && ($selectedProduct->delivery_type ?? 'manual') == 'auto')
                                    <small class="text-muted">
                                        Tồn kho: <span id="max-quantity" class="fw-semibold text-primary">{{ $selectedProduct->available_stock ?? 0 }}</span>
                                    </small>
                                @else
                                    <span id="max-quantity" style="display: none;"></span>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <div class="contact-info-section" style="display: {{ ($selectedProduct && ($selectedProduct->delivery_type ?? 'manual') == 'manual') ? 'block' : 'none' }};">
                        <div class="fw-semibold fs-6 mb-2">
                            <i class="ti ti-info-circle fs-5 me-2"></i>
                            <span>Vui lòng nhập thông tin liên lạc như sdt, zalo, facebook,... nhân viên sẽ giao đơn hàng đến cho bạn</span>
                        </div>
                        <div class="mb-3">
                            <textarea class="form-control border" id="contact_info" name="contact_info" rows="4" placeholder="Nhập thông tin liên lạc..." {{ ($selectedProduct && ($selectedProduct->delivery_type ?? 'manual') == 'manual') ? 'required' : '' }}></textarea>
                        </div>
                    </div>
                    
                    <div class="border-bottom border-2 mb-3"></div>
                    
                    <button type="button" id="btn-buy" class="btn btn-primary" onclick="showConfirmModal()">
                        <i class="ti ti-shopping-cart me-2"></i>Mua ngay
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <div class="card shadow-sm mb-3">
            <div class="card-body p-3">
                <ul class="nav nav-pills mb-0" id="productTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-info-tab" data-bs-toggle="tab" data-bs-target="#tab-info" type="button" role="tab">
                            <i class="ti ti-info-circle me-2"></i>Thông tin sản phẩm
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-policy-tab" data-bs-toggle="tab" data-bs-target="#tab-policy" type="button" role="tab">
                            <i class="ti ti-shield-check me-2"></i>Chính sách bảo hành
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <div class="tab-content" id="productTabsContent">
            <div class="tab-pane fade show active" id="tab-info" role="tabpanel">
                <div class="card shadow-sm border">
                    <div class="card-body" id="product-description-content">
                        @if($selectedProduct && $selectedProduct->description)
                            {!! $selectedProduct->description !!}
                        @else
                            <p class="text-muted mb-0">Chưa có thông tin sản phẩm.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="tab-pane fade" id="tab-policy" role="tabpanel">
                <div class="card shadow-sm border">
                    <div class="card-body" id="product-policy-content">
                        @if($selectedProduct && $selectedProduct->content)
                            {!! $selectedProduct->content !!}
                        @else
                            <p class="text-muted mb-0">Chưa có chính sách bảo hành.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-confirm" tabindex="-1" aria-labelledby="modal-confirmLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false" style="display: none;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modal-confirmLabel">Xác nhận đơn hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body text-center py-4 px-4">
                    <div id="confirm-content">
                        <div class="mb-4" id="confirm-details">
                            <div class="alert bg-light-info border border-1 border-dashed border-info text-info rounded-3 mb-3 mx-auto" style="max-width: 500px;">
                                <div class="d-flex align-items-start">
                                    <div class="flex-shrink-0 me-3">
                                        <i class="ti ti-package f-24 text-info"></i>
                                    </div>
                                    <div class="flex-grow-1 text-start">
                                        <h6 class="mb-2 fw-semibold text-info">Thông tin đơn hàng</h6>
                                        <p class="mb-1 f-13"><strong>Sản phẩm:</strong> <span id="confirm-product-name"></span></p>
                                        <p class="mb-1 f-13"><strong>Số lượng:</strong> <span id="confirm-quantity">1</span></p>
                                        <p class="mb-1 f-13"><strong>Thông tin liên lạc:</strong> <span id="confirm-contact"></span></p>
                                        <p class="mb-0 f-13 text-success"><strong>Tổng thanh toán:</strong> <span id="confirm-total"></span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-check mb-3 d-flex justify-content-start">
                            <input class="form-check-input" type="checkbox" id="agree-policy" value="">
                            <label class="form-check-label ms-2 f-13" for="agree-policy">
                                Tôi đồng ý với chính sách bảo hành
                            </label>
                        </div>
                        
                        @if($paymentPinRequired)
                        <div class="mb-3 text-start">
                            <label for="product-payment-pin-input" class="form-label fw-semibold">
                                <i class="ti ti-key me-2"></i>Mã PIN thanh toán <span class="text-danger">*</span>
                            </label>
                            <input type="password" 
                                   class="form-control" 
                                   id="product-payment-pin-input" 
                                   name="payment_pin" 
                                   placeholder="Nhập mã PIN 6 chữ số" 
                                   maxlength="6" 
                                   pattern="[0-9]{6}"
                                   inputmode="numeric"
                                   required>
                            <small class="text-muted">Nhập mã PIN 6 chữ số để xác nhận thanh toán</small>
                        </div>
                        @endif
                        
                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" class="btn btn-primary fw-semibold" id="btn-confirm" onclick="buyProduct()">
                                <i class="ti ti-check me-2"></i>Xác nhận
                            </button>
                            <button type="button" class="btn btn-secondary fw-semibold" data-bs-dismiss="modal" id="btn-close-modal">
                                <i class="ti ti-x me-2"></i>Đóng
                            </button>
                        </div>
                    </div>
                    <div id="processing-content" style="display: none;">
                        <div class="mb-4">
                            <div class="order-processing-spinner">
                                <div class="spinner-ring"></div>
                                <div class="spinner-ring"></div>
                                <div class="spinner-ring"></div>
                                <div class="spinner-ring"></div>
                            </div>
                        </div>
                        <h5 class="mb-4 fw-bold">Đang xử lý đơn hàng...</h5>
                        <div class="alert bg-light-warning border border-1 border-dashed border-warning text-warning rounded-3 mb-0 mx-auto" style="max-width: 500px;">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0 me-3">
                                    <i class="ti ti-alert-triangle f-24 text-warning"></i>
                                </div>
                                <div class="flex-grow-1 text-start">
                                    <h6 class="mb-2 fw-semibold text-warning">Lưu ý quan trọng</h6>
                                    <p class="mb-0 f-13">
                                        Vui lòng <strong>không F5 lại trang</strong> hoặc <strong>đóng tab</strong> trong khi đang xử lý.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@push('styles')
    <style>
        /* Prevent modal flash on page load */
        .modal:not(.show):not(.showing) {
            display: none !important;
        }
        .modal.show,
        .modal.showing {
            display: block !important;
        }
        
        .product-option-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 14px;
            border: 1.25px solid #d0d7de;
            border-radius: 12px;
            background: #f8fafc;
            color: #0f172a;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
        }
        .product-option-btn:hover {
            border-color: #9ab6ff;
            background: #eef4ff;
        }
        input[type="radio"]:checked + .product-option-btn {
            background-color: #e8f0ff !important;
            border-color: #4c7dff !important;
            color: #0b2f6a !important;
            box-shadow: 0 4px 10px rgba(76, 125, 255, 0.18);
        }
        .nav-pills .nav-link {
            border: 1px solid #dee2e6;
            margin-right: 0.5rem;
        }
        .nav-pills .nav-link.active {
            background-color: var(--dh-primary-color);
            border-color: var(--dh-primary-color);
            color: white;
        }
        .card {
            border: 1px solid #dee2e6 !important;
        }
        .card-body {
            color: #212529;
        }
        
        /* Quantity Selector */
        .quantity-selector-wrapper {
            max-width: 220px;
        }
        
        .quantity-input-group {
            border: 1.25px solid #d0d7de;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .quantity-input-group .form-control {
            border: none;
            padding: 10px 12px;
            font-size: 15px;
        }
        
        .quantity-input-group .form-control:focus {
            box-shadow: none;
        }
        
        .quantity-input-group .btn {
            padding: 10px 14px;
            border: none;
            color: #1e293b;
        }
        
        .quantity-input-group .btn:hover {
            background-color: #eef2f7;
        }
        
        .quantity-input-group .btn:focus {
            box-shadow: none;
        }

        /* Meta badges & price chip */
        .product-meta-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 13px;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .price-chip {
            display: inline-flex;
            align-items: baseline;
            gap: 6px;
            background: #f1f5ff;
            border: 1px solid #dbe7ff;
            color: #1d4ed8;
            padding: 12px 16px;
            border-radius: 14px;
            box-shadow: 0 6px 16px rgba(59, 130, 246, 0.12);
        }

        .price-chip .price-value {
            font-weight: 800;
            font-size: 32px;
            line-height: 1;
        }

        .price-chip .price-currency {
            font-weight: 700;
            font-size: 18px;
            line-height: 1;
        }
        
        /* Order Processing Spinner */
        .order-processing-spinner {
            position: relative;
            width: 80px;
            height: 80px;
            margin: 0 auto;
        }
        
        .order-processing-spinner .spinner-ring {
            position: absolute;
            width: 100%;
            height: 100%;
            border: 4px solid transparent;
            border-top-color: #4680ff;
            border-radius: 50%;
            animation: spin 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite;
        }
        
        .order-processing-spinner .spinner-ring:nth-child(1) {
            animation-delay: -0.45s;
            border-top-color: #4680ff;
        }
        
        .order-processing-spinner .spinner-ring:nth-child(2) {
            animation-delay: -0.3s;
            border-top-color: #5d8eff;
            width: 70px;
            height: 70px;
            top: 5px;
            left: 5px;
        }
        
        .order-processing-spinner .spinner-ring:nth-child(3) {
            animation-delay: -0.15s;
            border-top-color: #749cff;
            width: 60px;
            height: 60px;
            top: 10px;
            left: 10px;
        }
        
        .order-processing-spinner .spinner-ring:nth-child(4) {
            border-top-color: #8baaff;
            width: 50px;
            height: 50px;
            top: 15px;
            left: 15px;
        }
        
        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        // Currency configuration
        const currencyConfig = {
            @if(isset($selectedCurrency) && $selectedCurrency && $selectedCurrency->code !== 'VND')
            code: {!! json_encode($selectedCurrency->code) !!},
            rate: {{ floatval($selectedCurrency->rate_to_vnd) }},
            decimals: {{ $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places }},
            symbol: {!! json_encode($selectedCurrency->symbol_right ?: $selectedCurrency->code) !!},
            isVND: false
            @else
            code: 'VND',
            rate: 1,
            decimals: 0,
            symbol: '₫',
            isVND: true
            @endif
        };
        
        // Store products data
        const productsData = {
            @foreach($products as $product)
            {{ $product->id }}: {
                id: {{ $product->id }},
                name: {!! json_encode($product->name) !!},
                price: {{ $product->sale_price ?? $product->price }},
                stock: {{ $product->available_stock }},
                image: {!! json_encode($product->image ? asset($product->image) : ($category->icon ? asset($category->icon) : '')) !!},
                description: {!! json_encode($product->description ?? '') !!},
                content: {!! json_encode($product->content ?? '') !!},
                delivery_type: {!! json_encode($product->delivery_type ?? 'manual') !!}
            }{{ !$loop->last ? ',' : '' }}
            @endforeach
        };
        
        let currentProduct = {
            @if($selectedProduct)
            id: {{ $selectedProduct->id }},
            name: {!! json_encode($selectedProduct->name) !!},
            price: {{ $selectedProduct->sale_price ?? $selectedProduct->price }},
            stock: {{ $selectedProduct->available_stock }},
            image: {!! json_encode($selectedProduct->image ? asset($selectedProduct->image) : ($category->icon ? asset($category->icon) : '')) !!},
            description: {!! json_encode($selectedProduct->description ?? '') !!},
            content: {!! json_encode($selectedProduct->content ?? '') !!},
            delivery_type: {!! json_encode($selectedProduct->delivery_type ?? 'manual') !!}
            @else
            id: 0,
            name: '',
            price: 0,
            stock: 0,
            image: '',
            description: '',
            content: '',
            delivery_type: 'manual'
            @endif
        };
        
        function changeProduct() {
            const selected = document.querySelector('input[name="product"]:checked');
            if (selected && productsData[selected.value]) {
                currentProduct = productsData[selected.value];
                
                const mainImage = document.getElementById('product-main-image');
                const mainName = document.getElementById('product-main-name');
                const stockEl = document.getElementById('product-stock');
                const stockWrapper = document.getElementById('product-stock-wrapper');
                const priceEl = document.getElementById('product-price');
                const descContent = document.getElementById('product-description-content');
                const policyContent = document.getElementById('product-policy-content');
                
                if (mainImage && currentProduct.image) {
                    mainImage.src = currentProduct.image;
                }
                if (mainName) {
                    mainName.textContent = currentProduct.name;
                }
                if (stockEl) {
                    if (stockWrapper) {
                        stockWrapper.classList.remove('bg-light-success','text-success','bg-light-warning','text-warning');
                        stockWrapper.classList.add('bg-light-success','text-success');
                    }
                    if (currentProduct.delivery_type === 'manual') {
                        stockEl.textContent = 'Cần liên hệ';
                        if (stockWrapper) {
                            stockWrapper.classList.remove('bg-light-success','text-success');
                            stockWrapper.classList.add('bg-light-warning','text-warning');
                        }
                    } else {
                        stockEl.textContent = currentProduct.stock;
                    }
                }
                if (priceEl) {
                    const currencyEl = document.getElementById('product-currency');
                    if (currencyEl) {
                        currencyEl.textContent = currencyConfig.symbol;
                    }
                    priceEl.textContent = formatPrice(currentProduct.price);
                }
                if (descContent) {
                    if (currentProduct.description) {
                        descContent.innerHTML = currentProduct.description;
                    } else {
                        descContent.innerHTML = '<p class="text-muted mb-0">Chưa có thông tin sản phẩm.</p>';
                    }
                }
                if (policyContent) {
                    if (currentProduct.content) {
                        policyContent.innerHTML = currentProduct.content;
                    } else {
                        policyContent.innerHTML = '<p class="text-muted mb-0">Chưa có chính sách bảo hành.</p>';
                    }
                }
                
                // Show/hide contact info section based on delivery_type
                const contactInfoSection = document.querySelector('.contact-info-section');
                const contactInfoTextarea = document.getElementById('contact_info');
                if (contactInfoSection) {
                    if (currentProduct.delivery_type === 'manual') {
                        contactInfoSection.style.display = 'block';
                        if (contactInfoTextarea) {
                            contactInfoTextarea.setAttribute('required', 'required');
                        }
                    } else {
                        contactInfoSection.style.display = 'none';
                        if (contactInfoTextarea) {
                            contactInfoTextarea.removeAttribute('required');
                            contactInfoTextarea.value = '';
                        }
                    }
                }
                
                // Update max quantity
                const maxQuantityEl = document.getElementById('max-quantity');
                const maxQuantityText = document.getElementById('max-quantity-text');
                const quantityEl = document.getElementById('quantity');
                if (currentProduct.delivery_type === 'auto') {
                    if (maxQuantityEl) {
                        maxQuantityEl.textContent = currentProduct.stock;
                    }
                    if (maxQuantityText) {
                        maxQuantityText.style.display = 'block';
                    }
                    if (quantityEl) {
                        quantityEl.setAttribute('max', currentProduct.stock);
                        if (parseInt(quantityEl.value) > currentProduct.stock) {
                            quantityEl.value = currentProduct.stock;
                        }
                    }
                } else {
                    if (maxQuantityText) {
                        maxQuantityText.style.display = 'none';
                    }
                    if (quantityEl) {
                        quantityEl.removeAttribute('max');
                    }
                }
            }
        }
        
        function increaseQuantity() {
            const quantityEl = document.getElementById('quantity');
            const maxQuantity = parseInt(document.getElementById('max-quantity').textContent) || 999;
            const currentQty = parseInt(quantityEl.value) || 1;
            if (currentQty < maxQuantity) {
                quantityEl.value = currentQty + 1;
            }
        }
        
        function decreaseQuantity() {
            const quantityEl = document.getElementById('quantity');
            const currentQty = parseInt(quantityEl.value) || 1;
            if (currentQty > 1) {
                quantityEl.value = currentQty - 1;
            }
        }
        
        function updateQuantity() {
            const quantityEl = document.getElementById('quantity');
            const maxQuantity = parseInt(document.getElementById('max-quantity').textContent) || 999;
            let qty = parseInt(quantityEl.value) || 1;
            if (qty < 1) qty = 1;
            if (qty > maxQuantity) qty = maxQuantity;
            quantityEl.value = qty;
        }
        
        function formatPrice(price) {
            if (!currencyConfig.isVND) {
                // Convert price to selected currency
                const convertedPrice = price / currencyConfig.rate;
                return convertedPrice.toFixed(currencyConfig.decimals).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            } else {
                return new Intl.NumberFormat('vi-VN').format(price);
            }
        }
        
        function showConfirmModal() {
            const contactInfoEl = document.getElementById('contact_info');
            const contactInfo = contactInfoEl ? contactInfoEl.value.trim() : '';
            const quantityEl = document.getElementById('quantity');
            const quantity = parseInt(quantityEl.value) || 1;
            
            // Validate quantity
            if (quantity < 1) {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'Số lượng phải lớn hơn 0!' });
                } else {
                    alert('Số lượng phải lớn hơn 0!');
                }
                return;
            }
            
            if (currentProduct.delivery_type === 'auto') {
                const maxQuantityEl = document.getElementById('max-quantity');
                const maxQuantity = maxQuantityEl ? parseInt(maxQuantityEl.textContent) || 0 : 0;
                if (quantity > maxQuantity) {
                    if (typeof Toast !== 'undefined') {
                        Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'Số lượng vượt quá tồn kho!' });
                    } else {
                        alert('Số lượng vượt quá tồn kho!');
                    }
                    return;
                }
            }
            
            // Only require contact info if delivery_type is manual
            if (currentProduct.delivery_type === 'manual' && !contactInfo) {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'Vui lòng nhập thông tin liên lạc!' });
                } else {
                    alert('Vui lòng nhập thông tin liên lạc!');
                }
                return;
            }
            
            // Reset modal state
            const confirmContent = document.getElementById('confirm-content');
            const processingContent = document.getElementById('processing-content');
            const btnClose = document.getElementById('btn-close-modal');
            
            if (confirmContent) confirmContent.style.display = 'block';
            if (processingContent) processingContent.style.display = 'none';
            if (btnClose) btnClose.disabled = false;
            
            const totalPrice = currentProduct.price * quantity;
            
            document.getElementById('confirm-product-name').textContent = currentProduct.name;
            document.getElementById('confirm-quantity').textContent = quantity;
            document.getElementById('confirm-contact').textContent = contactInfo || 'Không cần (tự động add)';
            document.getElementById('confirm-total').textContent = formatPrice(totalPrice) + ' ' + currencyConfig.symbol;
            
            const modal = new bootstrap.Modal(document.getElementById('modal-confirm'));
            modal.show();
            
            // Focus on payment PIN input when modal is shown
            setTimeout(function() {
                const pinInput = document.getElementById('product-payment-pin-input');
                if (pinInput) {
                    pinInput.focus();
                }
            }, 300);
        }
        
        function buyProduct() {
            const agreeCheckbox = document.getElementById('agree-policy');
            if (!agreeCheckbox.checked) {
                if (typeof Toast !== 'undefined') {
                    Toast.fire({ icon: 'warning', title: 'Cảnh báo', message: 'Vui lòng đồng ý với chính sách bảo hành!' });
                } else {
                    alert('Vui lòng đồng ý với chính sách bảo hành!');
                }
                return;
            }
            
            // Check if payment PIN is required
            const pinInput = document.getElementById('product-payment-pin-input');
            const paymentPinRequired = pinInput !== null; // If input exists, PIN is required
            
            let paymentPin = '';
            if (paymentPinRequired) {
                // Get payment PIN from input
                paymentPin = pinInput ? pinInput.value.trim() : '';
                
                // Validate payment PIN
                if (!paymentPin || paymentPin.length !== 6) {
                    if (typeof Toast !== 'undefined') {
                        Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Vui lòng nhập mã PIN 6 chữ số' });
                    } else {
                        alert('Vui lòng nhập mã PIN 6 chữ số');
                    }
                    if (pinInput) {
                        pinInput.focus();
                    }
                    return;
                }
                
                if (!/^[0-9]{6}$/.test(paymentPin)) {
                    if (typeof Toast !== 'undefined') {
                        Toast.fire({ icon: 'error', title: 'Lỗi', message: 'Mã PIN chỉ được chứa số từ 0-9' });
                    } else {
                        alert('Mã PIN chỉ được chứa số từ 0-9');
                    }
                    if (pinInput) {
                        pinInput.focus();
                    }
                    return;
                }
            }
            
            const contactInfoEl = document.getElementById('contact_info');
            const contactInfo = contactInfoEl ? contactInfoEl.value.trim() : '';
            const quantityEl = document.getElementById('quantity');
            const quantity = parseInt(quantityEl.value) || 1;
            
            // Function to submit product order
            const submitProductOrder = function(paymentPin) {
                // Show processing state
                const confirmContent = document.getElementById('confirm-content');
                const processingContent = document.getElementById('processing-content');
                const btnClose = document.getElementById('btn-close-modal');
                
                if (confirmContent) confirmContent.style.display = 'none';
                if (processingContent) processingContent.style.display = 'block';
                if (btnClose) btnClose.disabled = true;
                
                // Prepare data
                const orderData = {
                    _token: '{{ csrf_token() }}',
                    product_id: currentProduct.id,
                    quantity: quantity,
                    contact_info: contactInfo
                };
                
                // Only add payment_pin if provided
                if (paymentPin && paymentPin.length > 0) {
                    orderData.payment_pin = paymentPin;
                }
                
                // Call API
                $.ajax({
                    url: '{{ route("client.products.order") }}',
                    method: 'POST',
                    data: orderData,
                success: function(response) {
                    if (response.status === 'success') {
                        // Close modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('modal-confirm'));
                        if (modal) {
                            modal.hide();
                        }
                        
                        // Show success toast
                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: 'success', title: 'Thành công', message: response.message });
                        } else {
                            alert(response.message);
                        }
                        
                        // Redirect to order history after a short delay
                        setTimeout(() => {
                            window.location.href = '{{ route("client.product-orders.index") }}';
                        }, 1000);
                    } else {
                        // Show error toast
                        if (typeof Toast !== 'undefined') {
                            Toast.fire({ icon: 'error', title: 'Thất bại', message: response.message || 'Có lỗi xảy ra!' });
                        } else {
                            alert(response.message || 'Có lỗi xảy ra!');
                        }
                        
                        // Reset UI
                        if (confirmContent) confirmContent.style.display = 'block';
                        if (processingContent) processingContent.style.display = 'none';
                        if (btnClose) btnClose.disabled = false;
                    }
                },
                error: function(xhr) {
                    let message = 'Có lỗi xảy ra!';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    
                    // Show error toast
                    if (typeof Toast !== 'undefined') {
                        Toast.fire({ icon: 'error', title: 'Thất bại', message: message });
                    } else {
                        alert(message);
                    }
                    
                    // Reset UI
                    if (confirmContent) confirmContent.style.display = 'block';
                    if (processingContent) processingContent.style.display = 'none';
                    if (btnClose) btnClose.disabled = false;
                }
                });
            };
            
            // Submit with payment PIN (empty string if not required)
            submitProductOrder(paymentPin);
            
            // Clear PIN input for next time
            if (pinInput) {
                pinInput.value = '';
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize
        });
    </script>
@endpush

@endsection

