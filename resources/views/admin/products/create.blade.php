@extends('admin.layouts.app')

@section('title', 'Thêm sản phẩm - Admin')

@section('content')
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-sm-flex align-items-center justify-content-between">
                <div>
                    <h4 class="mb-1">Thêm sản phẩm</h4>
                    <p class="text-muted mb-0">Thêm sản phẩm mới</p>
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
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form id="productForm" method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3" id="delivery_type_wrapper"
                                 style="{{ ($oldProductType ?? 'normal') === 'tut' ? 'display:none;' : '' }}">
                                <label class="form-label fw-semibold">Danh mục sản phẩm <span class="text-danger">*</span></label>
                                <select class="form-control fw-semibold" name="product_category_id" id="product_category_id" required>
                                    <option value="">-- Chọn danh mục --</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('product_category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('product_category_id')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Tên sản phẩm <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" value="{{ old('name') }}" placeholder="Ví dụ: iPhone 15 Pro Max" required>
                                @error('name')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Slug</label>
                                <input type="text" class="form-control" name="slug" value="{{ old('slug') }}" placeholder="Tự động tạo từ tên nếu để trống">
                                @error('slug')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Slug sẽ được tạo tự động từ tên nếu để trống</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">SKU</label>
                                <input type="text" class="form-control" name="sku" value="{{ old('sku') }}" placeholder="Ví dụ: IPHONE15PM-256GB">
                                @error('sku')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Mã SKU duy nhất cho sản phẩm</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Giá sản phẩm (₫) <span class="text-danger">*</span></label>
                                <input type="text" class="form-control price-input" name="price" id="price" value="{{ old('price') }}" placeholder="0" required>
                                @error('price')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Ví dụ: 10.000</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Giá khuyến mãi (₫)</label>
                                <input type="text" class="form-control price-input" name="sale_price" id="sale_price" value="{{ old('sale_price') }}" placeholder="0">
                                @error('sale_price')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Để trống nếu không có khuyến mãi. Ví dụ: 9.000</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Thứ tự hiển thị</label>
                                <input type="number" class="form-control" name="order" value="{{ old('order', 0) }}" placeholder="0" min="0">
                                @error('order')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Thứ tự hiển thị (số nhỏ hơn sẽ hiển thị trước)</small>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Hình ảnh sản phẩm</label>
                                <input type="file" class="form-control" name="image" id="image" accept="image/*">
                                @error('image')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Hỗ trợ: jpeg, png, jpg, gif, svg, webp (tối đa 2MB)</small>
                                <div id="imagePreview" class="mt-2" style="display: none;">
                                    <img id="previewImg" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Thông tin của sản phẩm</label>
                                <textarea name="description" id="description-editor" class="form-control" rows="10">{{ old('description', '') }}</textarea>
                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Hỗ trợ định dạng HTML - Nhấn nút "Source code" để chỉnh sửa HTML trực tiếp</small>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Chính sách bảo hành</label>
                                <textarea name="content" id="content-editor" class="form-control" rows="10">{{ old('content', '') }}</textarea>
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
                                           {{ $oldDeliveryType === 'auto' ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="delivery_type_switch">
                                        Tự động add sản phẩm (không cần nhập thông tin)
                                    </label>
                                </div>
                                <small class="text-muted d-block mt-1">
                                    Tắt: Cần admin liên hệ (nhập thông tin liên lạc). Bật: Tự động add sản phẩm.
                                </small>
                                @error('delivery_type')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <input type="hidden" name="delivery_type" id="delivery_type_hidden" value="{{ $oldDeliveryType }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold d-block">Kiểu sản phẩm</label>
                                <div class="btn-group w-100" role="group" aria-label="Kiểu sản phẩm">
                                    <input type="radio"
                                           class="btn-check"
                                           name="product_type"
                                           id="product_type_normal"
                                           value="normal"
                                           {{ ($oldProductType ?? 'normal') === 'normal' ? 'checked' : '' }}>
                                    <label class="btn btn-outline-secondary" for="product_type_normal">
                                        Sản phẩm thường
                                    </label>

                                    <input type="radio"
                                           class="btn-check"
                                           name="product_type"
                                           id="product_type_tut"
                                           value="tut"
                                           {{ ($oldProductType ?? '') === 'tut' ? 'checked' : '' }}>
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
                                 style="{{ ($oldProductType ?? 'normal') === 'tut' ? '' : 'display:none;' }}">
                                <label class="form-label fw-semibold">Nội dung TUT / hướng dẫn</label>
                                <textarea name="tut_content" id="tut-content-editor" class="form-control" rows="8">{{ old('tut_content', '') }}</textarea>
                                @error('tut_content')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                                <small class="text-muted">Khách mua đơn TUT có thể copy nội dung này trong lịch sử đơn hàng.</small>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" {{ old('is_active', true) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">Kích hoạt sản phẩm</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" {{ old('is_featured') ? 'checked' : '' }}>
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
                                        <i class="ti ti-device-floppy me-2"></i>Lưu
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

