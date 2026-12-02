<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Platform;
use App\Models\Site;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CategoryController extends Controller
{
    /** Danh sách danh mục */
    public function index()
    {
        $categories = Category::with('platform:id,name,icon')->withCount('services')
            ->orderBy('platform_id')->orderedByDisplayOrder()->get();
        $platforms = Platform::orderedByDisplayOrder()->get(['id', 'name', 'icon', 'is_active']);
        $isChildSite = Site::getCurrentSite()?->isChildSite() ?? false;

        return Inertia::render('Admin/Categories', [
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->id,
                'platform_id' => $category->platform_id,
                'platform_name' => $category->platform?->name,
                'platform_icon' => $category->platform?->icon,
                'name' => $category->name,
                'order' => (int) $category->order,
                'is_active' => (bool) $category->is_active,
                'services_count' => (int) $category->services_count,
            ])->values(),
            'platforms' => $platforms,
            'isChildSite' => $isChildSite,
            'stats' => [
                'total' => $categories->count(),
                'active' => $categories->where('is_active', true)->count(),
                'inactive' => $categories->where('is_active', false)->count(),
                'services' => $categories->sum('services_count'),
            ],
            'config' => [
                'storeUrl' => route('admin.categories.store'),
                'updateUrl' => route('admin.categories.update', ['category' => '__ID__']),
                'deleteUrl' => route('admin.categories.destroy', ['category' => '__ID__']),
                'bulkDeleteUrl' => route('admin.categories.bulk-delete'),
                'updateOrderUrl' => route('admin.platforms.update-category-order'),
            ],
        ]);
    }
    public function bulkDelete(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa danh mục.'], 403);
        }
        $validated = $request->validate([
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'required|integer|exists:categories,id',
            'confirm' => 'required|in:DELETE_CATEGORIES',
        ]);
        $categories = Category::whereIn('id', $validated['category_ids'])->get();
        $servicesCount = \App\Models\Service::whereIn('category_id', $categories->pluck('id'))->count();
        \Illuminate\Support\Facades\DB::transaction(fn () => $categories->each->delete());
        $this->clearClientOrderCache();
        return response()->json(['status' => 'success', 'message' => 'Đã xóa '.$categories->count().' danh mục và '.$servicesCount.' dịch vụ trực thuộc.']);
    }
    /** Form thêm danh mục */
    public function create()
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.categories.index')->with('error', 'Site con không có quyền thêm danh mục thủ công.');
        }
        $platforms = Platform::where('is_active', true)->orderedByDisplayOrder()->get();
        $adminPageAssets = ['css' => [], 'js' => ['admin-platform-form']];
        return view('admin.categories.create', compact('platforms', 'adminPageAssets'));
    }

    /** Lưu danh mục mới */
    public function store(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền thêm danh mục thủ công.'], 403);
        }
        $validated = $request->validate([
            'platform_id' => 'required|exists:platforms,id',
            'name' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
        ], [
            'platform_id.required' => 'Vui lòng chọn nền tảng',
            'platform_id.exists' => 'Nền tảng không tồn tại',
            'name.required' => 'Vui lòng nhập tên danh mục',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['order'] = $request->input('order', 0);

        $category = Category::create($validated);

        $this->clearClientOrderCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm danh mục thành công!',
                'redirect' => route('admin.categories.index'),
            ]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Thêm danh mục thành công!');
    }

    /** Form sửa danh mục */
    public function edit(Category $category)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.categories.index')->with('error', 'Site con không có quyền chỉnh sửa danh mục thủ công.');
        }
        $platforms = Platform::where('is_active', true)->orderedByDisplayOrder()->get();
        $adminPageAssets = ['css' => [], 'js' => ['admin-platform-form']];
        return view('admin.categories.edit', compact('category', 'platforms', 'adminPageAssets'));
    }

    /** Cập nhật danh mục */
    public function update(Request $request, Category $category)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site con không có quyền chỉnh sửa danh mục thủ công.',
            ], 403);
        }
        $validated = $request->validate([
            'platform_id' => 'required|exists:platforms,id',
            'name' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
        ], [
            'platform_id.required' => 'Vui lòng chọn nền tảng',
            'platform_id.exists' => 'Nền tảng không tồn tại',
            'name.required' => 'Vui lòng nhập tên danh mục',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['order'] = $request->input('order', $category->order);

        $category->update($validated);

        $this->clearClientOrderCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật danh mục thành công!',
                'redirect' => route('admin.categories.index'),
            ]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Cập nhật danh mục thành công!');
    }

    /** Xóa danh mục */
    public function destroy(Category $category)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa danh mục thủ công.'], 403);
        }
        $category->delete();

        $this->clearClientOrderCache();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa danh mục thành công!',
            ]);
        }

        return redirect()->route('admin.categories.index')->with('success', 'Xóa danh mục thành công!');
    }

    /** Xóa bộ nhớ đệm của trang đặt hàng client để cập nhật danh sách danh mục mới nhất */
    private function clearClientOrderCache()
    {
        $siteId = \App\Models\Site::getCurrentSite()->id ?? 0;
        $cache = \Illuminate\Support\Facades\Cache::store('file');
        
        $cache->forget("client_order_platforms_{$siteId}");
        $cache->forget("client_order_categories_{$siteId}");
        
        $activeLevels = \App\Models\UserLevel::where('is_active', true)->pluck('name')->toArray();
        $activeLevels[] = 'dong'; 
        $activeLevels = array_unique($activeLevels);

        $currencies = \App\Models\Currency::where('is_active', true)->pluck('code')->toArray();
        $currencies[] = 'VND';
        $currencies = array_unique($currencies);

        foreach ($activeLevels as $level) {
            foreach ($currencies as $currency) {
                $cache->forget("client_order_services_{$siteId}_{$level}_{$currency}");
            }
        }
    }
}
            