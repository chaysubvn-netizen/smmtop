<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\FileUploadHelper;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductItem;
use App\Models\Site;
use App\Services\FacebookLiveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller
{
    /** Danh sách sản phẩm */
    public function index(Request $request)
    {
        $categoryId = $request->get('category_id');
        $status = $request->get('status', 'all');
        $search = trim((string) $request->get('search', ''));
        $perPage = min(100, max(10, (int) $request->get('per_page', 20)));

        $query = Product::with('category')
            ->withCount(['items as total_items', 'availableItems as available_stock', 'soldItems as sold_count']);

        if ($categoryId) {
            $query->where('product_category_id', $categoryId);
        }
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $products = $query->orderedByDisplayOrder()->paginate($perPage)->withQueryString();
        $categories = ProductCategory::where('is_active', true)->orderedForSelect()->get();

        $isChildSite = Site::getCurrentSite()?->isChildSite() ?? false;
        $stats = [
            'total' => Product::count(),
            'active' => Product::where('is_active', true)->count(),
            'featured' => Product::where('is_featured', true)->count(),
            'available_stock' => ProductItem::where('is_sold', false)->count(),
        ];

        return Inertia::render('Admin/Products', [
            'products' => [
                'data' => $products->getCollection()->map(fn (Product $product) => [
                    'id' => $product->id, 'name' => $product->name, 'sku' => $product->sku,
                    'image' => $product->image ? asset(ltrim($product->image, '/')) : null,
                    'category_name' => $product->category?->name,
                    'price' => (float) $product->price,
                    'sale_price' => $product->sale_price !== null ? (float) $product->sale_price : null,
                    'delivery_type' => $product->delivery_type ?? 'manual',
                    'product_type' => $product->attributes['product_type'] ?? 'normal',
                    'available_stock' => (int) $product->available_stock,
                    'total_items' => (int) $product->total_items,
                    'sold_count' => (int) $product->sold_count,
                    'is_active' => (bool) $product->is_active,
                    'is_featured' => (bool) $product->is_featured,
                ])->values(),
                'total' => $products->total(), 'from' => $products->firstItem(),
                'to' => $products->lastItem(), 'links' => $products->linkCollection(),
            ],
            'categories' => $categories->map(fn (ProductCategory $category) => ['id' => $category->id, 'name' => $category->name])->values(),
            'filters' => ['search' => $search, 'category_id' => $categoryId ? (string) $categoryId : '', 'status' => $status, 'per_page' => (string) $perPage],
            'stats' => $stats, 'isChildSite' => (bool) $isChildSite,
            'config' => [
                'indexUrl' => route('admin.products.index'), 'createUrl' => route('admin.products.create'),
                'categoriesUrl' => route('admin.product-categories.index'),
                'editUrl' => route('admin.products.edit', ['product' => '__ID__']),
                'deleteUrl' => route('admin.products.destroy', ['product' => '__ID__']),
                'addItemsUrl' => route('admin.products.add-items', ['product' => '__ID__']),
            ],
        ]);
    }

    /** Form thêm sản phẩm */
    public function create()
    {
        abort_if(Site::getCurrentSite()?->isChildSite(), 403);
        $categories = ProductCategory::where('is_active', true)->orderedForSelect()->get();
        return Inertia::render('Admin/ProductCreate', [
            'categories' => $categories->map(fn (ProductCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])->values(),
            'config' => [
                'storeUrl' => route('admin.products.store'),
                'indexUrl' => route('admin.products.index'),
                'categoriesUrl' => route('admin.product-categories.index'),
            ],
        ]);
    }

    /** Lưu sản phẩm mới */
    public function store(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền thêm sản phẩm thủ công.'], 403);
        }

        $site = Site::getCurrentSite();
        $siteId = $site?->id;

        $validated = $request->validate([
            'product_category_id' => 'required|exists:product_categories,id',
            'name' => 'required|string|max:255',
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->where(function ($query) use ($siteId) {
                    return $siteId ? $query->where('site_id', $siteId) : $query;
                }),
            ],
            'description' => 'nullable|string',
            'content' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:20480',
            'price' => 'required|numeric|min:0',
            'sale_price' => [
                'nullable',
                'numeric',
                'min:0',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value !== null && $request->price && $value >= $request->price) {
                        $fail('Giá khuyến mãi phải nhỏ hơn giá gốc.');
                    }
                },
            ],
            'sku' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->where(function ($query) use ($siteId) {
                    return $siteId ? $query->where('site_id', $siteId) : $query;
                }),
            ],
            'order' => 'nullable|integer|min:0',
            'delivery_type' => 'required|in:auto,manual',
            'product_type' => 'nullable|in:normal,tut',
            'tut_content' => 'nullable|string',
        ], [
            'product_category_id.required' => 'Vui lòng chọn danh mục',
            'product_category_id.exists' => 'Danh mục không tồn tại',
            'name.required' => 'Vui lòng nhập tên sản phẩm',
            'slug.unique' => 'Slug này đã tồn tại trên hệ thống',
            'image.image' => 'File phải là hình ảnh',
            'image.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, gif, webp',
            'image.max' => 'Hình ảnh tối đa 20MB',
            'price.required' => 'Vui lòng nhập giá sản phẩm',
            'price.numeric' => 'Giá phải là số',
            'price.min' => 'Giá phải lớn hơn hoặc bằng 0',
            'sale_price.numeric' => 'Giá khuyến mãi phải là số',
            'sale_price.min' => 'Giá khuyến mãi phải lớn hơn hoặc bằng 0',
            'sku.unique' => 'Mã SKU này đã tồn tại trên hệ thống',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        if ($request->hasFile('image')) {
            $uploadPath = public_path('uploads/products');
            $image = $request->file('image');
            $validation = FileUploadHelper::validateAndSanitize($image, 'image', 20480);
            if (!$validation['valid']) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => 'Hình ảnh: ' . $validation['error'], 'errors' => ['image' => [$validation['error']]]], 422);
                }
                return back()->with('error', 'Hình ảnh: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($image, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                $validated['image'] = '/uploads/products/' . $validation['sanitized_name'];
            } else {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => 'Không thể lưu file hình ảnh.'], 422);
                }
                return back()->with('error', 'Không thể lưu file hình ảnh.')->withInput();
            }
        }

        // Tự động tạo slug duy nhất theo site nếu không nhập
        if (empty($validated['slug'])) {
            $baseSlug = Str::slug($validated['name']);
            if (empty($baseSlug)) {
                $baseSlug = 'product-' . time();
            }
            $slug = $baseSlug;
            $counter = 1;
            $slugQuery = Product::withoutGlobalScopes();
            if ($siteId) {
                $slugQuery->where('site_id', $siteId);
            }
            while ((clone $slugQuery)->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $validated['slug'] = $slug;
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        if (empty($validated['sku'])) {
            $validated['sku'] = null;
        } else {
            $validated['sku'] = trim($validated['sku']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['order'] = $request->input('order', 0);
        if (isset($validated['description'])) {
            $validated['description'] = \App\Helpers\HtmlSanitizer::sanitizeForDisplay((string) $validated['description']);
        }
        if (isset($validated['content'])) {
            $validated['content'] = \App\Helpers\HtmlSanitizer::sanitizeForDisplay((string) $validated['content']);
        }

        $attributes = [];
        $productType = $request->input('product_type', 'normal');
        if ($productType && $productType !== 'normal') {
            $attributes['product_type'] = $productType;
        }
        if ($productType === 'tut' && $request->filled('tut_content')) {
            $attributes['tut_content'] = $request->input('tut_content');
        }
        if ($request->filled('duration_label')) {
            $attributes['duration_label'] = trim((string) $request->input('duration_label'));
        }
        if ($request->filled('short_description')) {
            $attributes['short_description'] = trim((string) $request->input('short_description'));
        }
        if ($request->filled('input_prompt')) {
            $attributes['input_prompt'] = trim((string) $request->input('input_prompt'));
        }

        if ($request->has('show_input')) {
            $attributes['show_input'] = $request->boolean('show_input');
        }
        if ($request->filled('check_live_type')) {
            $attributes['check_live_type'] = $request->input('check_live_type');
        }
        if ($request->filled('selling_priority')) {
            $attributes['selling_priority'] = $request->input('selling_priority');
        }
        if (!empty($attributes)) {
            $validated['attributes'] = $attributes;
        }
        if ($productType === 'tut') {
            $validated['delivery_type'] = 'manual';
        }

        try {
            DB::beginTransaction();
            $product = Product::create($validated);
            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Thêm sản phẩm thành công!',
                    'redirect' => route('admin.products.index'),
                ]);
            }

            return redirect()->route('admin.products.index')->with('success', 'Thêm sản phẩm thành công!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Lỗi thêm sản phẩm: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Lỗi khi lưu sản phẩm: ' . $e->getMessage(),
                ], 422);
            }

            return back()->with('error', 'Lỗi khi lưu sản phẩm: ' . $e->getMessage())->withInput();
        }
    }

    /** Form sửa sản phẩm */
    public function edit(Product $product)
    {
        $product->loadCount(['items as total_items', 'availableItems as available_stock', 'soldItems as sold_count']);
        $categories = ProductCategory::where('is_active', true)->orderedForSelect()->get();
        $isChildSite = Site::getCurrentSite()?->isChildSite() ?? false;
        $attrs = $product->attributes ?? [];

        return Inertia::render('Admin/ProductEdit', [
            'product' => [
                'id' => $product->id,
                'product_category_id' => $product->product_category_id,
                'name' => $product->name,
                'slug' => $product->slug ?? '',
                'sku' => $product->sku ?? '',
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price !== null ? (float) $product->sale_price : null,
                'order' => (int) ($product->order ?? 0),
                'description' => $product->description ?? '',
                'content' => $product->content ?? '',
                'image_url' => $product->image ? asset(ltrim($product->image, '/')) : '',
                'delivery_type' => $product->delivery_type ?? 'manual',
                'product_type' => $attrs['product_type'] ?? 'normal',
                'tut_content' => $attrs['tut_content'] ?? '',
                'duration_label' => $attrs['duration_label'] ?? '',
                'short_description' => $attrs['short_description'] ?? '',
                'input_prompt' => $attrs['input_prompt'] ?? '',
                'show_input' => isset($attrs['show_input']) ? (bool) $attrs['show_input'] : true,
                'check_live_type' => $attrs['check_live_type'] ?? 'none',
                'selling_priority' => $attrs['selling_priority'] ?? 'last_checked_live',
                'is_active' => (bool) $product->is_active,
                'is_featured' => (bool) $product->is_featured,
                'total_items' => (int) ($product->total_items ?? 0),
                'available_stock' => (int) ($product->available_stock ?? 0),
                'sold_count' => (int) ($product->sold_count ?? 0),
            ],
            'categories' => $categories->map(fn (ProductCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
            ])->values(),
            'isChildSite' => (bool) $isChildSite,
            'config' => [
                'updateUrl' => route('admin.products.update', $product),
                'indexUrl' => route('admin.products.index'),
                'categoriesUrl' => route('admin.product-categories.index'),
                'addItemsUrl' => route('admin.products.add-items', $product),
            ],
        ]);
    }

    /** Cập nhật sản phẩm */
    public function update(Request $request, Product $product)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền cập nhật sản phẩm thủ công.'], 403);
        }

        $site = Site::getCurrentSite();
        $siteId = $site?->id;

        $validated = $request->validate([
            'product_category_id' => 'required|exists:product_categories,id',
            'name' => 'required|string|max:255',
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->ignore($product->id)->where(function ($query) use ($siteId) {
                    return $siteId ? $query->where('site_id', $siteId) : $query;
                }),
            ],
            'description' => 'nullable|string',
            'content' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:20480',
            'price' => 'required|numeric|min:0',
            'sale_price' => [
                'nullable',
                'numeric',
                'min:0',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value !== null && $request->price && $value >= $request->price) {
                        $fail('Giá khuyến mãi phải nhỏ hơn giá gốc.');
                    }
                },
            ],
            'sku' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'sku')->ignore($product->id)->where(function ($query) use ($siteId) {
                    return $siteId ? $query->where('site_id', $siteId) : $query;
                }),
            ],
            'order' => 'nullable|integer|min:0',
            'delivery_type' => 'required|in:auto,manual',
            'product_type' => 'nullable|in:normal,tut',
            'tut_content' => 'nullable|string',
            'duration_label' => 'nullable|string|max:100',
            'short_description' => 'nullable|string|max:500',
            'input_prompt' => 'nullable|string|max:500',
        ], [
            'product_category_id.required' => 'Vui lòng chọn danh mục',
            'product_category_id.exists' => 'Danh mục không tồn tại',
            'name.required' => 'Vui lòng nhập tên sản phẩm',
            'slug.unique' => 'Slug này đã tồn tại trên hệ thống',
            'image.image' => 'File phải là hình ảnh',
            'image.mimes' => 'Hình ảnh phải có định dạng: jpeg, png, jpg, gif, webp',
            'image.max' => 'Hình ảnh tối đa 20MB',
            'price.required' => 'Vui lòng nhập giá sản phẩm',
            'price.numeric' => 'Giá phải là số',
            'price.min' => 'Giá phải lớn hơn hoặc bằng 0',
            'sale_price.numeric' => 'Giá khuyến mãi phải là số',
            'sale_price.min' => 'Giá khuyến mãi phải lớn hơn hoặc bằng 0',
            'sku.unique' => 'Mã SKU này đã tồn tại trên hệ thống',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
            'delivery_type.required' => 'Vui lòng chọn loại giao hàng',
            'delivery_type.in' => 'Loại giao hàng không hợp lệ',
        ]);

        if ($request->hasFile('image')) {
            FileUploadHelper::deleteFile($product->image);

            $uploadPath = public_path('uploads/products');
            $image = $request->file('image');
            $validation = FileUploadHelper::validateAndSanitize($image, 'image', 20480);
            if (!$validation['valid']) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => 'Hình ảnh: ' . $validation['error'], 'errors' => ['image' => [$validation['error']]]], 422);
                }
                return back()->with('error', 'Hình ảnh: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($image, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                $validated['image'] = '/uploads/products/' . $validation['sanitized_name'];
            } else {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => 'Không thể lưu file hình ảnh.'], 422);
                }
                return back()->with('error', 'Không thể lưu file hình ảnh.')->withInput();
            }
        }

        // Tự động tạo slug duy nhất theo site nếu không nhập
        if (empty($validated['slug'])) {
            $baseSlug = Str::slug($validated['name']);
            if (empty($baseSlug)) {
                $baseSlug = 'product-' . $product->id;
            }
            $slug = $baseSlug;
            $counter = 1;
            $slugQuery = Product::withoutGlobalScopes()->where('id', '!=', $product->id);
            if ($siteId) {
                $slugQuery->where('site_id', $siteId);
            }
            while ((clone $slugQuery)->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
            $validated['slug'] = $slug;
        } else {
            $validated['slug'] = Str::slug($validated['slug']);
        }

        if (empty($validated['sku'])) {
            $validated['sku'] = null;
        } else {
            $validated['sku'] = trim($validated['sku']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['order'] = $request->input('order', $product->order);
        if (isset($validated['description'])) {
            $validated['description'] = \App\Helpers\HtmlSanitizer::sanitizeForDisplay((string) $validated['description']);
        }
        if (isset($validated['content'])) {
            $validated['content'] = \App\Helpers\HtmlSanitizer::sanitizeForDisplay((string) $validated['content']);
        }

        $attributes = $product->attributes ?? [];
        $productType = $request->input('product_type', $attributes['product_type'] ?? 'normal');
        $attributes['product_type'] = $productType;
        if ($productType === 'tut' && $request->filled('tut_content')) {
            $attributes['tut_content'] = $request->input('tut_content');
        } else {
            unset($attributes['tut_content']);
        }
        foreach (['duration_label', 'short_description', 'input_prompt'] as $attrKey) {
            if ($request->filled($attrKey)) {
                $attributes[$attrKey] = trim((string) $request->input($attrKey));
            } else {
                unset($attributes[$attrKey]);
            }
        }
        if ($request->has('show_input')) {
            $attributes['show_input'] = $request->boolean('show_input');
        }
        if ($request->filled('check_live_type')) {
            $attributes['check_live_type'] = $request->input('check_live_type');
        }
        if ($request->filled('selling_priority')) {
            $attributes['selling_priority'] = $request->input('selling_priority');
        }
        $validated['attributes'] = $attributes;
        if ($productType === 'tut') {
            $validated['delivery_type'] = 'manual';
        }

        try {
            DB::beginTransaction();
            $product->update($validated);
            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Cập nhật sản phẩm thành công!',
                    'redirect' => route('admin.products.index'),
                ]);
            }

            return redirect()->route('admin.products.index')->with('success', 'Cập nhật sản phẩm thành công!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Lỗi cập nhật sản phẩm: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Lỗi khi cập nhật sản phẩm: ' . $e->getMessage(),
                ], 422);
            }

            return back()->with('error', 'Lỗi khi cập nhật sản phẩm: ' . $e->getMessage())->withInput();
        }
    }

    /** Xóa sản phẩm */
    public function destroy(Product $product)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa sản phẩm.'], 403);
        }
        if ($product->image && file_exists(public_path($product->image))) {
            @unlink(public_path($product->image));
        }

        $product->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa sản phẩm thành công!',
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Xóa sản phẩm thành công!');
    }

    /**
     * Check FB UID live via API (server-side proxy for reliability)
     */
    public function checkLiveUid(Request $request)
    {
        $uid = $request->input('uid');
        if (empty($uid)) {
            return response()->json([
                'status' => 'error',
                'message' => 'UID không được để trống.',
            ], 422);
        }

        $result = FacebookLiveService::checkUid($uid);

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * Show the form for adding items to a product
     */
    public function showAddItems(Product $product)
    {
        $product->loadCount(['items as total_items', 'availableItems as available_stock', 'soldItems as sold_count']);
        $isChildSite = Site::getCurrentSite()?->isChildSite() ?? false;
        $attrs = $product->attributes ?? [];

        $liveCount = ProductItem::where('product_id', $product->id)
            ->where('is_sold', false)
            ->where('live_status', 'live')
            ->count();

        $dieCount = ProductItem::where('product_id', $product->id)
            ->where('is_sold', false)
            ->where('live_status', 'die')
            ->count();

        return Inertia::render('Admin/ProductAddItems', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku ?? '',
                'price' => (float) $product->price,
                'sale_price' => $product->sale_price !== null ? (float) $product->sale_price : null,
                'image_url' => $product->image ? asset(ltrim($product->image, '/')) : '',
                'total_items' => (int) ($product->total_items ?? 0),
                'available_stock' => (int) ($product->available_stock ?? 0),
                'sold_count' => (int) ($product->sold_count ?? 0),
                'check_live_type' => $attrs['check_live_type'] ?? 'none',
                'selling_priority' => $attrs['selling_priority'] ?? 'last_checked_live',
                'in_stock_live_count' => $liveCount,
                'in_stock_die_count' => $dieCount,
            ],
            'isChildSite' => (bool) $isChildSite,
            'config' => [
                'storeItemsUrl' => route('admin.products.store-items', $product),
                'checkLiveUrl' => route('admin.products.check-live-uid'),
                'editUrl' => route('admin.products.edit', $product),
                'indexUrl' => route('admin.products.index'),
            ],
        ]);
    }

    /**
     * Store items for a product
     */
    public function storeItems(Request $request, Product $product)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền thêm sản phẩm vào kho thủ công.'], 403);
        }

        $validated = $request->validate([
            'items' => 'nullable|string',
            'file' => 'nullable|file|max:10240',
            'check_live_type' => 'nullable|string',
            'selling_priority' => 'nullable|string',
            'default_live_status' => 'nullable|string',
        ], [
            'file.file' => 'File tải lên không hợp lệ.',
            'file.max' => 'File không được vượt quá 10MB.',
        ]);

        if ($request->hasFile('file')) {
            $ext = strtolower($request->file('file')->getClientOriginalExtension());
            if (!empty($ext) && !in_array($ext, ['txt', 'csv', 'text', 'dat', 'log'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'File phải có định dạng .txt hoặc .csv.',
                    'errors' => ['file' => ['File phải có định dạng văn bản .txt hoặc .csv.']],
                ], 422);
            }
        }

        $itemsText = (string) ($request->input('items', ''));

        if ($request->hasFile('file')) {
            $fileContent = file_get_contents($request->file('file')->getRealPath());
            $itemsText = trim($itemsText . "\n" . $fileContent);
        }

        if (empty(trim($itemsText))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Vui lòng nhập danh sách sản phẩm hoặc tải lên file TXT.',
                'errors' => ['items' => ['Vui lòng nhập sản phẩm hoặc upload file TXT.']],
            ], 422);
        }

        // Update product attributes if changed
        $attrs = $product->attributes ?? [];
        $attrsChanged = false;
        if ($request->filled('check_live_type')) {
            $attrs['check_live_type'] = $request->input('check_live_type');
            $attrsChanged = true;
        }
        if ($request->filled('selling_priority')) {
            $attrs['selling_priority'] = $request->input('selling_priority');
            $attrsChanged = true;
        }
        if ($attrsChanged) {
            $product->attributes = $attrs;
            $product->save();
        }

        $siteId = Site::getCurrentSite()?->id ?? $product->site_id ?? 1;
        $lines = preg_split('/\r\n|\r|\n/', $itemsText);
        $items = [];
        $duplicates = [];
        $seenInBatch = [];
        $added = 0;
        $skipped = 0;
        $defaultLiveStatus = $request->input('default_live_status', 'live');
        $checkLiveType = $attrs['check_live_type'] ?? 'none';

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            // Hỗ trợ phân cách | hoặc \t (tab) hoặc :
            if (str_contains($line, '|')) {
                $parts = explode('|', $line);
            } elseif (str_contains($line, "\t")) {
                $parts = explode("\t", $line);
            } elseif (str_contains($line, ':')) {
                $parts = explode(':', $line);
            } else {
                continue;
            }

            if (count($parts) < 2) {
                continue;
            }

            $username = trim($parts[0]);
            $password = trim($parts[1]);
            $twoFactor = count($parts) > 2 ? trim(implode('|', array_slice($parts, 2))) : null;
            if ($twoFactor === '') {
                $twoFactor = null;
            }

            $batchHash = md5($username . '|' . $password . '|' . ($twoFactor ?? ''));
            if (isset($seenInBatch[$batchHash])) {
                $duplicates[] = $line;
                $skipped++;
                continue;
            }
            $seenInBatch[$batchHash] = true;

            if (ProductItem::isDuplicate($product->id, $username, $password, $twoFactor)) {
                $duplicates[] = $line;
                $skipped++;
                continue;
            }

            $items[] = [
                'site_id' => $siteId,
                'product_id' => $product->id,
                'username' => $username,
                'password' => $password,
                'two_factor' => $twoFactor,
                'is_sold' => false,
                'live_status' => $defaultLiveStatus,
                'last_checked_at' => ($checkLiveType === 'clone_via_fb' || $defaultLiveStatus === 'live') ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $added++;
        }

        if (!empty($items)) {
            // Chèn theo chunks 100 dòng để tránh lỗi prepared statement too many placeholders
            foreach (array_chunk($items, 100) as $chunk) {
                DB::table('product_items')->insert($chunk);
            }
        }

        $message = "Đã thêm {$added} sản phẩm thành công!";
        if ($skipped > 0) {
            $message .= " Bỏ qua {$skipped} sản phẩm trùng lặp.";
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'added' => $added,
                'skipped' => $skipped,
                'duplicates' => $duplicates,
                'redirect' => route('admin.products.index'),
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', $message);
    }
}
