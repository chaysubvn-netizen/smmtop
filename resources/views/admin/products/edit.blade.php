@extends('admin.layouts.app')

@section('title', 'Sửa sản phẩm - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Sửa sản phẩm</h4>
                    <p class="text-muted mb-0">Chỉnh sửa thông tin sản phẩm</p>
                </div>
                <div>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                        <i class="ti ti-arrow-left me-2"></i>Quay lại
                    </a>
                </div>
            </div>
            @if($isChildSite)
                <div class="alert alert-warning mt-3 mb-0">
                    <i class="ti ti-alert-circle me-2"></i>
                    <strong>Lưu ý:</strong> Bạn đang ở giao diện site con. Bạn chỉ có quyền thay đổi <strong>Giá sản phẩm</strong> và <strong>Giá khuyến mãi</strong>. Các thông tin khác được đồng bộ từ site mẹ.
                </div>
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form id="productForm" method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Danh mục sản phẩm <span class="text-danger">*</span></label>
                                <select class="form-control fw-semibold" name="product_category_id" id="product_category_id" required {{ $isChildSite ? 'disabled' : '' }}>
                                    <option value="">-- Chọn danh mục --</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('product_category_id', $product->product_category_id) == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($isChildSite) <input type="hidden" name="product_category_id" value="{{ $product->product_category_id }}"> @endif
                                @error('product_category_id')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên sản phẩm <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" value="{{ old('name', $product->name) }}" placeholder="Ví dụ: iPhone 15 Pro Max" required {{ $isChildSite ? 'readonly' : '' }}>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Slug</label>
                                <input type="text" class="form-control" name="slug" value="{{ old('slug', $product->slug) }}" placeholder="Tự động tạo từ tên nếu để trống" {{ $isChildSite ? 'readonly' : '' }}>
                                @error('slug')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Slug sẽ được tạo tự động từ tên nếu để trống</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">SKU</label>
                                <input type="text" class="form-control" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="Ví dụ: IPHONE15PM-256GB" {{ $isChildSite ? 'readonly' : '' }}>
                                @error('sku')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Mã SKU duy nhất cho sản phẩm</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Giá sản phẩm (₫) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control price-input" name="price" id="price" value="{{ $priceFormatted }}" placeholder="0" required>
                                @error('price')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Ví dụ: 10.000</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Giá khuyến mãi (₫)</label>
                                <input type="text" class="form-control price-input" name="sale_price" id="sale_price" value="{{ $salePriceFormatted }}" placeholder="0">
                                @error('sale_price')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Để trống nếu không có khuyến mãi. Ví dụ: 9.000</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Thứ tự hiển thị</label>
                                <input type="number" class="form-control" name="order" value="{{ old('order', $product->order) }}" placeholder="0" min="0" {{ $isChildSite ? 'readonly' : '' }}>
                                @error('order')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Thứ tự hiển thị (số nhỏ hơn sẽ hiển thị trước)</small>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Hình ảnh sản phẩm</label>
                                @if($product->image)
                                    <div class="mb-2">
                                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                        <p class="text-muted small mb-0 mt-1">Hình ảnh hiện tại</p>
                                    </div>
                                @endif
                                @if(!$isChildSite)
                                <input type="file" class="form-control" name="image" id="image" accept="image/*">
                                @error('image')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Hỗ trợ: jpeg, png, jpg, gif, svg, webp (tối đa 2MB). Để trống nếu không muốn thay đổi.</small>
                                <div id="imagePreview" class="mt-2" style="display: none;">
                                    <img id="previewImg" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                    <p class="text-muted small mb-0 mt-1">Hình ảnh mới</p>
                                </div>
                                @endif
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Thông tin của sản phẩm</label>
                                <textarea name="description" id="description-editor" class="form-control" rows="10" {{ $isChildSite ? 'readonly' : '' }}>{{ old('description', $product->description) }}</textarea>
                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Hỗ trợ định dạng HTML - Nhấn nút "Source code" để chỉnh sửa HTML trực tiếp</small>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Chính sách bảo hành</label>
                                <textarea name="content" id="content-editor" class="form-control" rows="10" {{ $isChildSite ? 'readonly' : '' }}>{{ old('content', $product->content) }}</textarea>
                                @error('content')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Hỗ trợ định dạng HTML - Nhấn nút "Source code" để chỉnh sửa HTML trực tiếp</small>
                            </div>
                            <div class="col-md-6 mb-3" id="delivery_type_wrapper">
                                <label class="form-label fw-semibold d-block">Loại giao hàng <span class="text-danger">*</span></label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch"
                                           id="delivery_type_switch"
                                           {{ $oldDeliveryType === 'auto' ? 'checked' : '' }} {{ $isChildSite ? 'disabled' : '' }}>
                                    <label class="form-check-label fw-semibold" for="delivery_type_switch">
                                        Tự động add sản phẩm (không cần nhập thông tin)
                                    </label>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    Tắt: Cần admin liên hệ (nhập thông tin liên lạc). Bật: Tự động add sản phẩm.
                                </small>
                                <input type="hidden" name="delivery_type" id="delivery_type_hidden" value="{{ $oldDeliveryType }}">
                                @error('delivery_type')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold d-block">Kiểu sản phẩm</label>
                                <div class="btn-group w-100" role="group" aria-label="Kiểu sản phẩm">
                                    <input type="radio"
                                           class="btn-check"
                                           name="product_type"
                                           id="product_type_normal"
                                           value="normal"
                                           {{ $productType === 'normal' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-secondary" for="product_type_normal">
                                        Sản phẩm thường
                                    </label>

                                    <input type="radio"
                                           class="btn-check"
                                           name="product_type"
                                           id="product_type_tut"
                                           value="tut"
                                           {{ $productType === 'tut' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-secondary" for="product_type_tut">
                                        Bán TUT / hướng dẫn
                                    </label>
                                </div>
                                <small class="text-muted">
                                    Chọn <strong>Bán TUT / hướng dẫn</strong> cho các sản phẩm kiểu "tut rip fb", "tip change fb"… Nội dung TUT chỉ hiện cho khách sau khi mua.
                                </small>
                            </div>
                            <div class="col-12 mb-3"
                                 id="tut_content_wrapper"
                                 style="{{ $productType === 'tut' ? '' : 'display:none;' }}">
                                <label class="form-label fw-semibold">Nội dung TUT / hướng dẫn</label>
                                <textarea name="tut_content" id="tut-content-editor" class="form-control" rows="8">{{ $tutContent }}</textarea>
                                @error('tut_content')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Khách mua đơn TUT có thể copy nội dung này trong lịch sử đơn hàng.</small>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', $product->is_active) ? 'checked' : '' }} {{ $isChildSite ? 'disabled' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Kích hoạt sản phẩm</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" {{ old('is_featured', $product->is_featured) ? 'checked' : '' }} {{ $isChildSite ? 'disabled' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_featured">Sản phẩm nổi bật</label>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                                        <i class="ti ti-x me-2"></i>Hủy
                                    </a>
                                    <button type="submit" class="btn btn-primary btn-loading">
                                        <i class="ti ti-device-floppy me-2"></i>Cập nhật
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script type="application/json" id="admin-products-form-config">@json($adminProductsFormConfig ?? [])</script>
@endsection

