<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\FileUploadHelper;
use App\Models\ProductCategory;
use App\Models\Site;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductCategoryController extends Controller
{
    /** Danh sách danh mục sản phẩm */
    public function index()
    {
        $categories = ProductCategory::withCount('products')->orderedByDisplayOrder()->get();
        $isChildSite = Site::getCurrentSite()?->isChildSite() ?? false;

        return Inertia::render('Admin/ProductCategories', [
            'categories' => $categories->map(fn (ProductCategory $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'icon' => $category->icon ? asset(ltrim($category->icon, '/')) : null,
                'products_count' => (int) $category->products_count,
                'order' => (int) $category->order,
                'is_active' => (bool) $category->is_active,
            ])->values(),
            'stats' => [
                'total' => $categories->count(),
                'active' => $categories->where('is_active', true)->count(),
                'inactive' => $categories->where('is_active', false)->count(),
                'products' => $categories->sum('products_count'),
            ],
            'isChildSite' => (bool) $isChildSite,
            'config' => [
                'storeUrl' => route('admin.product-categories.store'),
                'updateUrl' => route('admin.product-categories.update', ['product_category' => '__ID__']),
                'deleteUrl' => route('admin.product-categories.destroy', ['product_category' => '__ID__']),
                'productsUrl' => route('admin.products.index'),
            ],
        ]);
    }

    /** Form thêm danh mục SP */
    public function create()
    {
        return view('admin.product-categories.create');
    }

    /** Lưu danh mục SP mới */
    public function store(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền thêm danh mục sản phẩm thủ công.'], 403);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:product_categories,slug',
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:20480',
            'order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục',
            'slug.unique' => 'Slug này đã tồn tại',
            'icon.image' => 'Icon phải là file hình ảnh',
            'icon.mimes' => 'Icon phải có định dạng: jpeg, png, jpg, gif, svg, webp',
            'icon.max' => 'Icon không được vượt quá 20MB',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        // Xử lý upload icon
        if ($request->hasFile('icon')) {
            $uploadPath = public_path('uploads');
            $icon = $request->file('icon');
            $validation = FileUploadHelper::validateAndSanitize($icon, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'Icon: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($icon, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                $validated['icon'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file icon.')->withInput();
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['order'] = $request->input('order', 0);

        $category = ProductCategory::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm danh mục sản phẩm thành công!',
                'redirect' => route('admin.product-categories.index'),
            ]);
        }

        return redirect()->route('admin.product-categories.index')->with('success', 'Thêm danh mục sản phẩm thành công!');
    }

    /** Form sửa danh mục SP */
    public function edit(ProductCategory $productCategory)
    {
        return view('admin.product-categories.edit', compact('productCategory'));
    }

    /** Cập nhật danh mục SP */
    public function update(Request $request, ProductCategory $productCategory)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền cập nhật danh mục sản phẩm thủ công.'], 403);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:product_categories,slug,' . $productCategory->id,
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:20480',
            'order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục',
            'slug.unique' => 'Slug này đã tồn tại',
            'icon.image' => 'Icon phải là file hình ảnh',
            'icon.mimes' => 'Icon phải có định dạng: jpeg, png, jpg, gif, svg, webp',
            'icon.max' => 'Icon không được vượt quá 20MB',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        if ($request->hasFile('icon')) {
            if ($productCategory->icon && file_exists(public_path($productCategory->icon))) {
                @unlink(public_path($productCategory->icon));
            }
            $uploadPath = public_path('uploads');
            $icon = $request->file('icon');
            $validation = FileUploadHelper::validateAndSanitize($icon, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'Icon: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($icon, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                $validated['icon'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file icon.')->withInput();
            }
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['order'] = $request->input('order', $productCategory->order);

        $productCategory->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật danh mục sản phẩm thành công!',
                'redirect' => route('admin.product-categories.index'),
            ]);
        }

        return redirect()->route('admin.product-categories.index')->with('success', 'Cập nhật danh mục sản phẩm thành công!');
    }

    /** Xóa danh mục SP */
    public function destroy(ProductCategory $productCategory)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa danh mục sản phẩm.'], 403);
        }
        if ($productCategory->products()->count() > 0) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể xóa danh mục này vì đang có sản phẩm!',
                ], 422);
            }
            return redirect()->route('admin.product-categories.index')->with('error', 'Không thể xóa danh mục này vì đang có sản phẩm!');
        }
        if ($productCategory->icon && file_exists(public_path($productCategory->icon))) {
            @unlink(public_path($productCategory->icon));
        }

        $productCategory->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa danh mục sản phẩm thành công!',
            ]);
        }

        return redirect()->route('admin.product-categories.index')->with('success', 'Xóa danh mục sản phẩm thành công!');
    }
}
