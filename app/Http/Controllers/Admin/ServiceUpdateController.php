<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Platform;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Provider;
use App\Models\ServiceUpdateLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceUpdateController extends Controller
{
    /** Danh sách log cập nhật dịch vụ/sản phẩm */
    public function index(Request $request)
    {
        $providerId = $request->get('provider_id');
        $platformId = $request->get('platform_id');
        $categoryId = $request->get('category_id');
        $action = $request->get('action');
        $perPage = $request->get('per_page', 20);

        $query = ServiceUpdateLog::with(['provider', 'category.platform', 'service', 'productCategory', 'product']);

        $logType = $request->get('log_type');
        $productCategoryId = $request->get('product_category_id');

        if ($logType) {
            $query->where('log_type', $logType);
        }

        if ($providerId) {
            $query->where('provider_id', $providerId);
        }

        if ($platformId) {
            $query->whereHas('category', function ($q) use ($platformId) {
                $q->where('platform_id', $platformId);
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($productCategoryId) {
            $query->where('product_category_id', $productCategoryId);
        }

        if ($action) {
            $query->where('action', $action);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $providers = Provider::where('is_active', true)->orderBy('name')->get();
        $platforms = Platform::where('is_active', true)->orderBy('name')->get();

        $categories = Category::with('platform')
            ->where('is_active', true)
            ->when($platformId, fn ($q) => $q->where('platform_id', $platformId))
            ->orderBy('name')
            ->get();

        $productCategories = ProductCategory::where('is_active', true)->orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();
        $categoriesAll = Category::with('platform')->where('is_active', true)->orderBy('name')->get();

        $filterProviderOptions = array_merge(
            [['value' => '', 'label' => 'Tất cả', 'icon' => null, 'iconSvg' => 'ti ti-list']],
            $providers->map(fn ($p) => [
                'value' => (string) $p->id,
                'label' => $p->name,
                'icon' => null,
                'iconSvg' => 'ti ti-building-store',
            ])->values()->all()
        );
        $filterPlatformOptions = array_merge(
            [['value' => '', 'label' => 'Tất cả', 'icon' => null, 'iconSvg' => 'ti ti-devices']],
            $platforms->map(fn ($p) => [
                'value' => (string) $p->id,
                'label' => $p->name,
                'icon' => $p->icon ? asset($p->icon) : null,
                'iconSvg' => 'ti ti-devices',
            ])->values()->all()
        );
        $filterCategoryOptions = array_merge(
            [['value' => '', 'label' => 'Tất cả', 'platform_id' => '', 'icon' => null, 'iconSvg' => 'ti ti-folder']],
            $categoriesAll->map(fn ($c) => [
                'value' => (string) $c->id,
                'label' => ($c->platform->name ?? '') . ' - ' . $c->name,
                'platform_id' => (string) $c->platform_id,
                'icon' => $c->platform && $c->platform->icon ? asset($c->platform->icon) : null,
                'iconSvg' => 'ti ti-folder',
            ])->values()->all()
        );
        $filterActionOptions = [
            ['value' => '', 'label' => 'Tất cả', 'icon' => null, 'iconSvg' => 'ti ti-filter'],
            ['value' => 'added', 'label' => 'Dịch vụ mới', 'icon' => null, 'iconSvg' => 'ti ti-plus'],
            ['value' => 'updated', 'label' => 'Thay đổi', 'icon' => null, 'iconSvg' => 'ti ti-edit'],
            ['value' => 'deleted', 'label' => 'Xóa dịch vụ', 'icon' => null, 'iconSvg' => 'ti ti-trash'],
        ];
        $filterProductCategoryOptions = $productCategories->map(fn ($c) => [
            'value' => (string) $c->id,
            'label' => $c->name,
            'icon' => $c->icon ? asset($c->icon) : null,
            'iconSvg' => 'ti ti-category',
        ])->values()->all();
        $filterProductCategoryOptions = array_merge(
            [['value' => '', 'label' => 'Tất cả', 'icon' => null, 'iconSvg' => 'ti ti-category']],
            $filterProductCategoryOptions
        );
        $filterLogTypeOptions = [
            ['value' => '', 'label' => 'Tất cả', 'icon' => null, 'iconSvg' => 'ti ti-list'],
            ['value' => 'service', 'label' => 'Dịch vụ', 'icon' => null, 'iconSvg' => 'ti ti-devices'],
            ['value' => 'product', 'label' => 'Sản phẩm', 'icon' => null, 'iconSvg' => 'ti ti-package'],
            ['value' => 'product_category', 'label' => 'Danh mục SP', 'icon' => null, 'iconSvg' => 'ti ti-folder'],
        ];

        $stats = [
            'total' => ServiceUpdateLog::count(),
            'added' => ServiceUpdateLog::where('action', 'added')->count(),
            'updated' => ServiceUpdateLog::where('action', 'updated')->count(),
            'deleted' => ServiceUpdateLog::where('action', 'deleted')->count(),
            'today' => ServiceUpdateLog::whereDate('created_at', today())->count(),
        ];

        $logs->getCollection()->transform(function (ServiceUpdateLog $log) {
            $target = $log->service ?? $log->product ?? $log->productCategory;
            $category = $log->category ?? $log->productCategory;
            return [
                'id' => $log->id,
                'log_type' => $log->log_type ?: 'service',
                'action' => $log->action,
                'created_at' => $log->created_at?->toISOString(),
                'provider' => $log->provider?->only(['id', 'name']),
                'platform' => $log->category?->platform ? [
                    'id' => $log->category->platform->id,
                    'name' => $log->category->platform->name,
                    'icon' => $log->category->platform->icon ? asset($log->category->platform->icon) : null,
                ] : null,
                'category' => $category ? ['id' => $category->id, 'name' => $category->name] : null,
                'target' => $target ? ['id' => $target->id, 'name' => $target->name, 'service_id' => $target->service_id ?? null] : null,
                'old_data' => $log->old_data ?: [],
                'new_data' => $log->new_data ?: [],
                'change_types' => $log->old_data['change_types'] ?? [],
            ];
        });

        return Inertia::render('Admin/ServiceUpdates', [
            'logs' => $logs,
            'stats' => $stats,
            'filters' => [
                'provider_id' => (string) ($providerId ?? ''), 'platform_id' => (string) ($platformId ?? ''),
                'category_id' => (string) ($categoryId ?? ''), 'product_category_id' => (string) ($productCategoryId ?? ''),
                'action' => $action ?? '', 'log_type' => $logType ?? '', 'per_page' => (int) $perPage,
            ],
            'options' => [
                'providers' => $filterProviderOptions, 'platforms' => $filterPlatformOptions,
                'categories' => $filterCategoryOptions, 'actions' => $filterActionOptions,
                'productCategories' => $filterProductCategoryOptions, 'logTypes' => $filterLogTypeOptions,
            ],
        ]);    }

    /** Xóa toàn bộ lịch sử cập nhật thuộc site hiện tại. */
    public function clearAll()
    {
        $deleted = ServiceUpdateLog::query()->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Đã xóa {$deleted} lịch sử cập nhật dịch vụ.",
            'deleted' => $deleted,
        ]);
    }}
