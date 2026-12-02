<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use App\Models\Site;
use App\Helpers\FileUploadHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PlatformController extends Controller
{
    /** Danh sách nền tảng */
    public function index()
    {
        $platforms = Platform::with(['categories' => fn ($query) => $query->withCount('services')->orderedByDisplayOrder()])->withCount('categories')->orderedByDisplayOrder()->get();
        $isChildSite = Site::getCurrentSite()?->isChildSite() ?? false;

        return Inertia::render('Admin/Platforms', [
            'platforms' => $platforms->map(fn (Platform $platform) => [
                'id' => $platform->id,
                'name' => $platform->name,
                'icon' => $platform->icon,
                'order' => (int) $platform->order,
                'is_active' => (bool) $platform->is_active,
                'categories_count' => (int) $platform->categories_count,
                'categories' => $platform->categories->map(fn ($category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'order' => (int) $category->order,
                    'is_active' => (bool) $category->is_active,
                    'services_count' => (int) $category->services_count,
                ])->values(),
                'created_at' => $platform->created_at->format('d/m/Y H:i'),
            ])->values(),
            'isChildSite' => $isChildSite,
            'stats' => [
                'total' => $platforms->count(),
                'active' => $platforms->where('is_active', true)->count(),
                'inactive' => $platforms->where('is_active', false)->count(),
                'categories' => $platforms->sum('categories_count'),
            ],
            'config' => [
                'storeUrl' => route('admin.platforms.store'),
                'updateUrl' => route('admin.platforms.update', ['platform' => '__ID__']),
                'deleteUrl' => route('admin.platforms.destroy', ['platform' => '__ID__']),
                'bulkDeleteUrl' => route('admin.platforms.bulk-delete'),
                'updateOrderUrl' => route('admin.platforms.update-order'),
                'updateCategoryOrderUrl' => route('admin.platforms.update-category-order'),
            ],
        ]);
    }

    /** Di chuyển và sắp xếp danh mục giữa các nền tảng. */
    public function updateCategoryOrder(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền di chuyển danh mục thủ công.'], 403);
        }

        $validated = $request->validate([
            'categories' => 'required|array|min:1',
            'categories.*.id' => 'required|integer|exists:categories,id',
            'categories.*.platform_id' => 'required|integer|exists:platforms,id',
            'categories.*.order' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['categories'] as $item) {
                \App\Models\Category::whereKey($item['id'])->update([
                    'platform_id' => $item['platform_id'],
                    'order' => $item['order'],
                ]);
            }
        });

        $this->clearClientOrderCache();

        return response()->json(['status' => 'success', 'message' => 'Đã cập nhật vị trí danh mục.']);
    }
    public function bulkDelete(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa nền tảng.'], 403);
        }
        $validated = $request->validate([
            'platform_ids' => 'required|array|min:1',
            'platform_ids.*' => 'required|integer|exists:platforms,id',
            'confirm' => 'required|in:DELETE_PLATFORMS',
        ]);
        $platforms = Platform::whereIn('id', $validated['platform_ids'])->get();
        $categoriesCount = $platforms->sum(fn ($platform) => $platform->categories()->count());
        $servicesCount = \App\Models\Service::whereHas('category', fn ($query) => $query->whereIn('platform_id', $platforms->pluck('id')))->count();
        DB::transaction(function () use ($platforms) {
            foreach ($platforms as $platform) {
                if ($platform->icon && file_exists(public_path($platform->icon))) {
                    @unlink(public_path($platform->icon));
                }
                $platform->delete();
            }
        });
        $this->clearClientOrderCache();
        return response()->json(['status' => 'success', 'message' => 'Đã xóa '.$platforms->count().' nền tảng, '.$categoriesCount.' danh mục và '.$servicesCount.' dịch vụ.']);
    }
    /** Form thêm nền tảng */
    public function create()
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.platforms.index')->with('error', 'Site con không có quyền thêm nền tảng thủ công.');
        }
        $adminPageAssets = ['css' => [], 'js' => ['admin-platform-form']];
        return view('admin.platforms.create', compact('adminPageAssets'));
    }

    /** Lưu nền tảng mới */
    public function store(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site con không có quyền thêm nền tảng thủ công.',
            ], 403);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên nền tảng',
            'icon.image' => 'Icon phải là file hình ảnh',
            'icon.mimes' => 'Icon phải có định dạng: jpeg, png, jpg, gif, svg, webp',
            'icon.max' => 'Icon không được vượt quá 2MB',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        if ($request->hasFile('icon')) {
            $uploadPath = public_path('uploads');
            $icon = $request->file('icon');
            $validation = FileUploadHelper::validateAndSanitize($icon, 'image', 2048);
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

        $validated['is_active'] = $request->boolean('is_active');
        $validated['order'] = $request->input('order', 0);

        $platform = Platform::create($validated);

        $this->clearClientOrderCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm nền tảng thành công!',
                'redirect' => route('admin.platforms.index'),
            ]);
        }

        return redirect()->route('admin.platforms.index')->with('success', 'Thêm nền tảng thành công!');
    }

    /** Form sửa nền tảng */
    public function edit(Platform $platform)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.platforms.index')->with('error', 'Site con không có quyền chỉnh sửa nền tảng thủ công.');
        }
        $adminPageAssets = ['css' => [], 'js' => ['admin-platform-form']];
        return view('admin.platforms.edit', compact('platform', 'adminPageAssets'));
    }

    /** Cập nhật nền tảng */
    public function update(Request $request, Platform $platform)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site con không có quyền chỉnh sửa nền tảng thủ công.',
            ], 403);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên nền tảng',
            'icon.image' => 'Icon phải là file hình ảnh',
            'icon.mimes' => 'Icon phải có định dạng: jpeg, png, jpg, gif, svg, webp',
            'icon.max' => 'Icon không được vượt quá 2MB',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        if ($request->hasFile('icon')) {
            $uploadPath = public_path('uploads');

            $icon = $request->file('icon');
            $validation = FileUploadHelper::validateAndSanitize($icon, 'image', 2048);
            if (!$validation['valid']) {
                return back()->with('error', 'Icon: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($icon, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                if ($platform->icon && file_exists(public_path($platform->icon))) {
                    @unlink(public_path($platform->icon));
                }
                $validated['icon'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file icon.')->withInput();
            }
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['order'] = $request->input('order', $platform->order);

        $platform->update($validated);

        $this->clearClientOrderCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật nền tảng thành công!',
                'redirect' => route('admin.platforms.index'),
            ]);
        }

        return redirect()->route('admin.platforms.index')->with('success', 'Cập nhật nền tảng thành công!');
    }

    /** Xóa nền tảng */
    public function destroy(Platform $platform)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site con không có quyền xóa nền tảng thủ công.',
            ], 403);
        }
        // Delete icon if exists
        if ($platform->icon && file_exists(public_path($platform->icon))) {
            @unlink(public_path($platform->icon));
        }

        $platform->delete();

        $this->clearClientOrderCache();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa nền tảng thành công!',
            ]);
        }

        return redirect()->route('admin.platforms.index')->with('success', 'Xóa nền tảng thành công!');
    }

    /**
     * Update order of platforms (for drag and drop)
     */
    public function updateOrder(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site con không có quyền cập nhật thứ tự nền tảng thủ công.',
            ], 403);
        }
        $request->validate([
            'platforms' => 'required|array',
            'platforms.*.id' => 'required|exists:platforms,id',
            'platforms.*.order' => 'required|integer|min:0',
        ], [
            'platforms.required' => 'Danh sách nền tảng không được để trống',
            'platforms.array' => 'Dữ liệu không hợp lệ',
            'platforms.*.id.required' => 'ID nền tảng không được để trống',
            'platforms.*.id.exists' => 'Nền tảng không tồn tại',
            'platforms.*.order.required' => 'Thứ tự không được để trống',
            'platforms.*.order.integer' => 'Thứ tự phải là số nguyên',
            'platforms.*.order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        try {
            foreach ($request->platforms as $platformData) {
                Platform::where('id', $platformData['id'])
                    ->update(['order' => $platformData['order']]);
            }

            $this->clearClientOrderCache();

            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật thứ tự thành công!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cập nhật thứ tự thất bại: ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Xóa bộ nhớ đệm của trang đặt hàng client để cập nhật danh sách nền tảng mới nhất */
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
