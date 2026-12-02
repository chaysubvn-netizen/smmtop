<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\HtmlSanitizer;
use App\Models\{
    Category,
    LevelPriceDefault,
    Platform,
    Provider,
    Service,
    ServiceLevelPrice,
    ServiceUpdateLog,
    Site,
    UserLevel,
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class ServiceController extends Controller
{
    /** Danh sách dịch vụ */
    public function index(Request $request)
    {
        UserLevel::ensureDefaultLevels();

        $categoryId = $request->get('category_id');
        $search = $request->get('search');
        $perPage = $request->get('per_page', 20);
        $status = $request->get('status', 'active');

        $query = Service::with(['category.platform', 'provider', 'levelPrices'])
            ->join('categories', 'services.category_id', '=', 'categories.id')
            ->where('categories.is_active', true);

        if ($status === 'trash') {
            $query->where('services.is_active', false);
        } else {
            $query->where('services.is_active', true);
        }

        if ($categoryId) {
            $query->where('services.category_id', $categoryId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('services.name', 'like', '%' . $search . '%')
                    ->orWhere('services.service_id', 'like', '%' . $search . '%')
                    ->orWhere('services.custom_id', 'like', '%' . $search . '%');

                if (is_numeric($search)) {
                    $q->orWhere('services.id', $search);
                }
            });
        }

        $query->orderByRaw('(CASE WHEN categories.order = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN categories.order = 0 THEN categories.created_at END) DESC')
            ->orderBy('categories.order', 'asc')
            ->orderBy('services.created_at', 'asc')
            ->select('services.*');

        $filteredTotal = (clone $query)->count();
        $services = $query->paginate($perPage)->withQueryString();
        $levels = UserLevel::getActiveLevels();
        $defaultLevelPrices = LevelPriceDefault::getActiveDefaults();

        $services->getCollection()->transform(function ($service) use ($levels, $defaultLevelPrices) {
            $baseRate = $service->rate;
            $providerOriginalRate = $service->provider?->convertFromVnd($baseRate) ?? $baseRate;
            $serviceLevelPricesMap = $service->levelPrices->keyBy('level');

            $levelPrices = [];
            foreach ($levels as $level) {
                $levelPrice = $serviceLevelPricesMap->get($level->name);
                $priceIncreasePercent = $levelPrice ? $levelPrice->price_increase_percent :
                    (isset($defaultLevelPrices[$level->name]) ? $defaultLevelPrices[$level->name]->price_increase_percent : 0);

                // Tính giá sau khi tăng
                $finalRate = $baseRate * (1 + ($priceIncreasePercent / 100));

                $p = $priceIncreasePercent;
                $pFmt = is_numeric($p) ? (floatval($p) == intval($p) ? intval($p) : number_format(floatval($p), 1)) : $p;

                $levelPrices[$level->name] = [
                    'display_name' => $level->display_name,
                    'price_increase_percent' => $priceIncreasePercent,
                    'price_increase_formatted' => $pFmt,
                    'final_rate' => $finalRate,
                    'slug' => \Illuminate\Support\Str::slug($level->name),
                ];
            }

            $service->provider_original_rate = $providerOriginalRate;
            $service->base_rate_vnd = $baseRate;
            $service->level_prices_data = $levelPrices;

            $serviceAttributes = [];
            if (!empty($service->attributes)) {
                $decoded = json_decode($service->attributes, true);
                $arr = is_array($decoded) ? $decoded : [];
                foreach ($arr as $idx => $tag) {
                    $tStyle = $tag['style'] ?? 'secondary';
                    $tStyleType = $tag['styleType'] ?? 'solid';
                    $tCustom = $tag['customColor'] ?? null;
                    $styleClass = 'service-card__tag--' . $tStyle . ' service-card__tag--' . $tStyleType;
                    $inlineStyle = '';
                    if ($tStyle === 'custom' && $tCustom) {
                        $bg = $tStyleType === 'solid' ? $tCustom : '#fff';
                        $border = '1px ' . ($tStyleType === 'outline' ? 'dashed' : 'solid') . ' ' . $tCustom;
                        $color = $tStyleType === 'solid' ? '#fff' : $tCustom;
                        $inlineStyle = "background:{$bg}; border:{$border}; color:{$color};";
                    }
                    $serviceAttributes[] = [
                        'name' => $tag['name'] ?? '',
                        'icon' => $tag['icon'] ?? '',
                        'icon_type' => $tag['iconType'] ?? 'iconify',
                        'style_class' => $styleClass,
                        'inline_style' => $inlineStyle,
                        'index' => $idx,
                    ];
                }
            }
            $service->attributes_array = $serviceAttributes;

            return $service;
        });

        // Get all categories for filter dropdown
        $categories = Category::with('platform')
            ->where('is_active', true)
            ->orderBy('platform_id')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
            ->get();

        // Stats (services in active categories only)
        $baseStatsQuery = Service::query()
            ->join('categories', 'services.category_id', '=', 'categories.id')
            ->where('categories.is_active', true);
        $stats = [
            'total' => (clone $baseStatsQuery)->count(),
            'active' => (clone $baseStatsQuery)->where('services.is_active', true)->count(),
            'inactive' => (clone $baseStatsQuery)->where('services.is_active', false)->count(),
        ];

        // View data: site, child site, level config warning
        $site = Site::getCurrentSite();
        $isChildSite = $site?->isChildSite();
        $levelConfigWarning = false;
        if ($isChildSite) {
            $levelPriceDefaults = LevelPriceDefault::where('is_active', true)->get();
            if ($levelPriceDefaults->isEmpty() || $levelPriceDefaults->every(fn($item) => $item->price_increase_percent <= 0)) {
                $levelConfigWarning = true;
            }
        }

        // Category dropdown config (cho Alpine/select)
        $servicesCategoryOptions = [['value' => '', 'label' => '— Tất cả —', 'icon' => null]];
        foreach ($categories as $cat) {
            $platformName = $cat->platform->name ?? '';
            $categoryName = $cat->name;
            $displayText = $platformName ? $platformName . ' - ' . $categoryName : $categoryName;
            if (mb_strlen($displayText) > 50) {
                $displayText = mb_substr($displayText, 0, 47) . '...';
            }
            $iconUrl = ($cat->platform && !empty($cat->platform->icon))
                ? asset(ltrim($cat->platform->icon, '/'))
                : null;
            $servicesCategoryOptions[] = ['value' => (string) $cat->id, 'label' => $displayText, 'icon' => $iconUrl];
        }
        $servicesCategoryConfig = [
            'options' => $servicesCategoryOptions,
            'name' => 'category_id',
            'placeholder' => '— Tất cả —',
            'searchPlaceholder' => 'Tìm...',
            'selected' => $categoryId ? (string) $categoryId : '',
        ];
        $servicesPerPageConfig = [
            'options' => [
                ['value' => '10', 'label' => '10'],
                ['value' => '20', 'label' => '20'],
                ['value' => '50', 'label' => '50'],
                ['value' => '100', 'label' => '100'],
            ],
            'name' => 'per_page',
            'placeholder' => 'Hiển thị',
            'searchPlaceholder' => 'Tìm...',
            'selected' => (string) $perPage,
        ];
        $servicesDescMap = $services->keyBy('id')->map(fn($s) => $s->desc ?? '')->toArray();

        // Config cho JS (routes, csrf) — blade chỉ render, không chứa logic
        $adminServicesIndexConfig = [
            'routes' => [
                'defaultPrices' => route('admin.levels.default-prices'),
                'updateDefaultPrices' => route('admin.levels.update-default-prices'),
                'bulkDelete' => route('admin.services.bulk-delete'),
                'uploadTagIcon' => route('admin.services.upload-tag-icon'),
                'bulkUpdateAttributes' => route('admin.services.bulk-update-attributes'),
                'bulkUpdateDesc' => route('admin.services.bulk-update-desc'),
                'syncFromMother' => route('admin.services.sync-from-mother'),
            ],
            'baseUrl' => url('admin/services'),
            'csrfToken' => csrf_token(),
        ];

        $adminPageAssets = [
            'css' => ['admin-orders', 'admin-alpine-select', 'admin-services-index'],
            'js' => ['admin-alpine-select', 'admin-services-index'],
        ];

        $platforms = Platform::where('is_active', true)->orderBy('order')->orderBy('name')->get();

        return Inertia::render('Admin/Services', [
            'services' => [
                'data' => $services->getCollection()->map(fn ($service) => [
                    'id' => $service->id,
                    'service_id' => $service->service_id,
                    'custom_id' => $service->custom_id,
                    'name' => $service->name,
                    'desc' => $service->desc ? HtmlSanitizer::sanitizeForDisplay((string) $service->desc) : null,
                    'type' => $service->type,
                    'rate' => (float) $service->base_rate_vnd,
                    'provider_rate' => (float) $service->provider_original_rate,
                    'provider_currency' => $service->provider?->currency ?? 'VND',
                    'provider_name' => $service->provider?->name ?? 'Không rõ',
                    'category_id' => $service->category_id,
                    'category_name' => $service->category?->name,
                    'platform_id' => $service->category?->platform_id,
                    'platform_name' => $service->category?->platform?->name,
                    'platform_icon' => $service->category?->platform?->icon,
                    'icon' => $service->icon,
                    'min' => (int) $service->min,
                    'max' => (int) $service->max,
                    'refill' => (bool) $service->refill,
                    'cancel' => (bool) $service->cancel,
                    'dripfeed' => (bool) $service->dripfeed,
                    'is_active' => (bool) $service->is_active,
                    'level_prices' => array_values($service->level_prices_data ?? []),
                    'attributes' => $service->attributes_array ?? [],
                ])->values(),
                'current_page' => $services->currentPage(),
                'last_page' => $services->lastPage(),
                'per_page' => $services->perPage(),
                'total' => $services->total(),
                'filtered_total' => $filteredTotal,
                'from' => $services->firstItem(),
                'to' => $services->lastItem(),
                'links' => $services->linkCollection(),
            ],
            'categories' => $categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'platform_id' => $category->platform_id,
                'platform_name' => $category->platform?->name,
                'platform_icon' => $category->platform?->icon,
            ])->values(),
            'platforms' => $platforms->map(fn ($platform) => [
                'id' => $platform->id,
                'name' => $platform->name,
                'icon' => $platform->icon,
            ])->values(),
            'filters' => [
                'category_id' => $categoryId ? (string) $categoryId : '',
                'search' => $search ?? '',
                'per_page' => (string) $perPage,
                'status' => $status,
            ],
            'stats' => $stats,
            'isChildSite' => (bool) $isChildSite,
            'levelConfigWarning' => $levelConfigWarning,
            'config' => [
                'indexUrl' => route('admin.services.index'),
                'createUrl' => route('admin.services.create'),
                'importUrl' => route('admin.services.import-from-api'),
                'editUrl' => route('admin.services.edit', ['service' => '__ID__']),
                'deleteUrl' => route('admin.services.destroy', ['service' => '__ID__']),
                'restoreUrl' => route('admin.services.restore', ['service' => '__ID__']),
                'bulkDeleteUrl' => route('admin.services.bulk-delete'),
                'bulkUpdateDescUrl' => route('admin.services.bulk-update-desc'),
                'bulkUpdateAttributesUrl' => route('admin.services.bulk-update-attributes'),
                'moveCategoryUrl' => route('admin.services.move-category'),
                'defaultPricesUrl' => route('admin.levels.default-prices'),
                'updateDefaultPricesUrl' => route('admin.levels.update-default-prices'),
                'trashUrl' => route('admin.services.index', ['status' => 'trash']),
                'syncFromMotherUrl' => route('admin.services.sync-from-mother'),
            ],
        ]);
    }

    /**
     * Show the form for creating a new service.
     */
    public function create()
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.services.index')->with('error', 'Site con không có quyền thêm dịch vụ thủ công.');
        }
        // Sắp xếp categories: platform_id ASC, sau đó order = 0 (mới thêm, mặc định) hiển thị đầu tiên theo created_at DESC (mới nhất trước)
        // Sau đó order > 0 hiển thị theo order ASC
        $categories = Category::with('platform')
            ->where('is_active', true)
            ->orderBy('platform_id')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
            ->get();
        $providers = Provider::where('is_active', true)->orderBy('name')->get();
        $platforms = Platform::where('is_active', true)->orderBy('name')->get();

        // Get levels and default prices for level pricing
        UserLevel::ensureDefaultLevels();
        $levels = UserLevel::getActiveLevels();
        $defaultPrices = LevelPriceDefault::getActiveDefaults();

        $site = Site::getCurrentSite();
        $isChildSite = $site?->isChildSite();

        return Inertia::render('Admin/ServiceCreate', [
            'categories' => $categories->map(fn ($c) => ['id'=>$c->id,'name'=>$c->name,'platform'=>$c->platform?->name])->values(),
            'providers' => $providers->map(fn ($p) => ['id'=>$p->id,'name'=>$p->name,'currency'=>$p->currency])->values(),
            'platforms' => $platforms->map(fn ($p) => ['id'=>$p->id,'name'=>$p->name])->values(),
            'levels' => $levels->map(fn ($l) => ['name'=>$l->name,'display_name'=>$l->display_name])->values(),
            'isChildSite' => (bool) $isChildSite,
        ]);
    }

    /**
     * Store a newly created service in storage.
     */
    public function store(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền thêm dịch vụ thủ công.'], 403);
        }

        if ($request->has('rate')) {
            $request->merge(['rate' => str_replace(',', '.', (string) $request->input('rate'))]);
        }
        if ($request->has('original_rate')) {
            $request->merge(['original_rate' => str_replace(',', '.', (string) $request->input('original_rate'))]);
        }
        if ($request->has('level_prices') && is_array($request->level_prices)) {
            $levelPrices = $request->level_prices;
            foreach ($levelPrices as $key => $levelPrice) {
                if (isset($levelPrice['price_increase_percent'])) {
                    $levelPrices[$key]['price_increase_percent'] = str_replace(',', '.', (string) $levelPrice['price_increase_percent']);
                }
            }
            $request->merge(['level_prices' => $levelPrices]);
        }

        if (!$request->filled('provider_id')) {
            $manualProvider = Provider::firstOrCreate(
                ['domain' => 'manual'],
                [
                    'name' => 'Đơn tay',
                    'api_key' => 'manual',
                    'currency' => 'VND',
                    'exchange_rate' => 1,
                    'is_active' => true,
                ]
            );
            $request->merge(['provider_id' => $manualProvider->id]);
            $request->merge(['is_manual' => 1]);

            if (!$request->filled('service_id')) {
                $maxId = Service::where('provider_id', $manualProvider->id)->max('service_id') ?: 1000;
                $request->merge(['service_id' => $maxId + 1]);
            }
        }

        if ($request->get('is_manual') == 1) {
            $manualProvider = Provider::firstOrCreate(
                ['domain' => 'manual'],
                [
                    'name' => 'Đơn tay',
                    'api_key' => 'manual',
                    'currency' => 'VND',
                    'exchange_rate' => 1,
                    'is_active' => true,
                ]
            );
            $request->merge(['provider_id' => $manualProvider->id]);

            if (!$request->filled('service_id')) {
                $maxId = Service::where('provider_id', $manualProvider->id)->max('service_id') ?: 1000;
                $request->merge(['service_id' => $maxId + 1]);
            }
        } else {
            if ($request->has('category_id') && !is_numeric($request->category_id) && $request->provider_id) {
                $categoryName = trim($request->category_id);
                $provider = Provider::find($request->provider_id);
                if ($provider && $provider->domain !== 'manual') {
                    $platformName = $request->get('platform_id');
                    $existingCategory = null;

                    if ($platformName) {
                        $platform = Platform::where('name', $platformName)->first();
                        if ($platform) {
                            $existingCategory = Category::where('name', $categoryName)
                                ->where('platform_id', $platform->id)
                                ->first();
                        }
                    }

                    if (!$existingCategory) {
                        $existingCategory = Category::where('name', $categoryName)->first();
                    }

                    if ($existingCategory) {
                        $request->merge(['category_id' => $existingCategory->id]);
                    } else {
                        // Fetch services from API to get platform name
                        $apiUrl = rtrim($provider->domain, '/');
                        if (!str_ends_with($apiUrl, '/api/v2')) {
                            $apiUrl .= '/api/v2';
                        }
                        $apiResponse = Http::asForm()->post($apiUrl, [
                            'key' => $provider->api_key,
                            'action' => 'services',
                        ]);
                        if ($apiResponse->successful()) {
                            $allServices = $apiResponse->json();
                            if (is_array($allServices)) {
                                $pName = $platformName ?: 'Other';
                                foreach ($allServices as $s) {
                                    if (trim($s['category'] ?? '') === $categoryName) {
                                        if (!empty($s['platform'])) {
                                            $pName = $s['platform'];
                                        }
                                        break;
                                    }
                                }

                                $platform = Platform::firstOrCreate(
                                    ['name' => $pName],
                                    ['is_active' => true, 'order' => 0]
                                );

                                $category = Category::firstOrCreate(
                                    ['name' => $categoryName, 'platform_id' => $platform->id],
                                    ['is_active' => true, 'order' => 0]
                                );
                                $request->merge(['category_id' => $category->id]);
                            }
                        }
                    }
                }
            }
        }

        if (!$request->filled('custom_id')) {
            do {
                $randId = rand(1000, 99999);
            } while (\App\Models\Service::where('custom_id', $randId)->exists());
            $request->merge(['custom_id' => $randId]);
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'provider_id' => 'required|exists:providers,id',
            'service_id' => 'required|integer|min:1',
            'custom_id' => 'required|integer|min:1|unique:services,custom_id',
            'name' => 'required|string|max:255',
            'desc' => 'nullable|string',
            'type' => 'required|in:Default,Package,Custom Comments,Custom Comments Package,Mentions Hashtag,Mentions with Hashtags,Mentions Custom List,Mentions User Followers,Mentions Media Likers,Comment Likes,Poll,Comment Replies,Invites from Groups,Subscriptions,Web Traffic,SEO,Pokes',
            'rate' => 'required|numeric|min:0',
            'min' => 'required|integer|min:1',
            'max' => 'required|integer|min:1|gte:min',
        ], [
            'category_id.required' => 'Vui lòng chọn danh mục',
            'category_id.exists' => 'Danh mục không tồn tại',
            'provider_id.required' => 'Vui lòng chọn nhà cung cấp',
            'provider_id.exists' => 'Nhà cung cấp không tồn tại',
            'service_id.required' => 'Vui lòng nhập Service ID',
            'service_id.integer' => 'Service ID phải là số nguyên',
            'service_id.min' => 'Service ID phải lớn hơn 0',
            'custom_id.required' => 'Vui lòng nhập Web Service ID',
            'custom_id.integer' => 'Web Service ID phải là số nguyên',
            'custom_id.min' => 'Web Service ID phải lớn hơn 0',
            'custom_id.unique' => 'Web Service ID (ID của Web) này đã tồn tại, vui lòng chọn ID khác',
            'name.required' => 'Vui lòng nhập tên dịch vụ',
            'type.required' => 'Vui lòng chọn loại dịch vụ',
            'type.in' => 'Loại dịch vụ không hợp lệ',
            'rate.required' => 'Vui lòng nhập giá',
            'rate.numeric' => 'Giá phải là số',
            'rate.min' => 'Giá phải lớn hơn hoặc bằng 0',
            'min.required' => 'Vui lòng nhập số lượng tối thiểu',
            'min.integer' => 'Số lượng tối thiểu phải là số nguyên',
            'min.min' => 'Số lượng tối thiểu phải lớn hơn 0',
            'max.required' => 'Vui lòng nhập số lượng tối đa',
            'max.integer' => 'Số lượng tối đa phải là số nguyên',
            'max.min' => 'Số lượng tối đa phải lớn hơn 0',
            'max.gte' => 'Số lượng tối đa phải lớn hơn hoặc bằng số lượng tối thiểu',
        ]);

        $provider = Provider::find($validated['provider_id']);
        $rateInProviderCurrency = floatval($validated['rate']);
        $rateInVnd = $provider->convertToVnd($rateInProviderCurrency);

        // Nếu provider tính rate theo per_1, cần nhân 1000 để chuẩn hóa về per_1000 trong DB
        if ($provider->pricing_type === 'per_1') {
            $rateInVnd = $rateInVnd * 1000;
        }

        $validated['rate'] = round($rateInVnd);
        $validated['desc'] = isset($validated['desc']) ? HtmlSanitizer::sanitizeForDisplay((string) $validated['desc']) : null;
        $validated['refill'] = $request->has('refill');
        $validated['cancel'] = $request->has('cancel');
        $validated['dripfeed'] = $request->has('dripfeed');
        $validated['is_active'] = $request->boolean('is_active');
        
        // Xử lý Icon
        $icon = null;
        if ($request->input('icon_type') === 'upload') {
            if ($request->hasFile('icon_file')) {
                $iconFile = $request->file('icon_file');
                $validation = \App\Helpers\FileUploadHelper::validateAndSanitize($iconFile, 'image', 2048);
                if ($validation['valid']) {
                    $uploadPath = public_path('uploads/service-icons');
                    $fullPath = \App\Helpers\FileUploadHelper::moveToSafeLocation($iconFile, $validation['sanitized_name'], $uploadPath);
                    if ($fullPath) {
                        $icon = '/uploads/service-icons/' . $validation['sanitized_name'];
                    } else {
                        return back()->withInput()->withErrors(['icon_file' => 'Không thể lưu file, vui lòng kiểm tra quyền thư mục.']);
                    }
                } else {
                    return back()->withInput()->withErrors(['icon_file' => $validation['error']]);
                }
            }
        } elseif ($request->input('icon_type') === 'link' && $request->filled('icon_link')) {
            $icon = $request->input('icon_link');
        }
        if (!$icon) {
            $icon = Category::with('platform:id,icon')->find($validated['category_id'])?->platform?->icon;
        }
        $validated['icon'] = $icon;

        $service = Service::updateOrCreate(
            [
                'provider_id' => $validated['provider_id'],
                'service_id' => $validated['service_id']
            ],
            $validated
        );

        if ($request->has('level_prices') && is_array($request->level_prices)) {
            foreach ($request->level_prices as $levelPrice) {
                if (isset($levelPrice['level']) && isset($levelPrice['price_increase_percent'])) {
                    ServiceLevelPrice::updateOrCreate(
                        [
                            'service_id' => $service->id,
                            'level' => $levelPrice['level'],
                        ],
                        [
                            'price_increase_percent' => $levelPrice['price_increase_percent'],
                        ]
                    );
                }
            }
        }

        \Illuminate\Support\Facades\Cache::store('file')->flush();

        // Log service added
        ServiceUpdateLog::create([
            'site_id' => $service->site_id ?? (Site::getCurrentSite()?->id ?? 1),
            'log_type' => 'service',
            'provider_id' => $service->provider_id,
            'category_id' => $service->category_id,
            'service_id' => $service->id,
            'action' => 'added',
            'old_data' => null,
            'new_data' => [
                'service_id' => $service->custom_id ?? $service->service_id,
                'name' => $service->name,
                'rate' => $service->rate,
                'min' => $service->min,
                'max' => $service->max,
            ],
        ]);

        if (($request->expectsJson() || $request->ajax()) && !$request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Thêm dịch vụ thành công!',
                'redirect' => route('admin.services.index'),
            ]);
        }

        return redirect()->route('admin.services.index')->with('success', 'Thêm dịch vụ thành công!');
    }

    /**
     * Show the form for editing the specified service.
     */
    public function edit(Service $service)
    {
        $site = Site::getCurrentSite();
        $isChildSite = $site?->isChildSite();

        // Sắp xếp categories: platform_id ASC, sau đó order = 0 (mới thêm, mặc định) hiển thị đầu tiên theo created_at DESC (mới nhất trước)
        // Sau đó order > 0 hiển thị theo order ASC
        $categories = Category::with('platform')
            ->where('is_active', true)
            ->orderBy('platform_id')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
            ->get();
        $providers = Provider::where('is_active', true)->orderBy('name')->get();

        // Load provider relationship if not loaded
        if (!$service->relationLoaded('provider')) {
            $service->load('provider');
        }

        // Convert rate from VND to provider currency for display
        try {
            $service->rate_display = $service->provider ? $service->provider->convertFromVnd($service->rate) : $service->rate;
        } catch (\Exception $e) {
            $service->rate_display = $service->rate;
        }

        // Get levels and default prices for level pricing
        UserLevel::ensureDefaultLevels();
        $levels = UserLevel::getActiveLevels();
        $defaultPrices = LevelPriceDefault::getActiveDefaults();

        // Get existing level prices for this service
        $levelPrices = ServiceLevelPrice::where('service_id', $service->id)->get()->keyBy('level');

        $iconType = !$service->icon
            ? 'default'
            : ((str_starts_with($service->icon, 'http') || str_starts_with($service->icon, '//')) ? 'link' : 'upload');

        return Inertia::render('Admin/ServiceEdit', [
            'service' => [
                'id' => $service->id,
                'category_id' => $service->category_id,
                'provider_id' => $service->provider_id,
                'service_id' => $service->service_id,
                'custom_id' => $service->custom_id,
                'name' => $service->name,
                'desc' => $service->desc,
                'type' => $service->type,
                'rate' => $service->rate_display ?? $service->rate,
                'original_rate' => $service->original_rate,
                'min' => $service->min,
                'max' => $service->max,
                'dripfeed' => (bool) $service->dripfeed,
                'refill' => (bool) $service->refill,
                'cancel' => (bool) $service->cancel,
                'is_active' => (bool) $service->is_active,
                'icon' => $service->icon
                    ? ((str_starts_with($service->icon, 'http') || str_starts_with($service->icon, '//')) ? $service->icon : asset($service->icon))
                    : null,
                'icon_type' => $iconType,
                'icon_link' => $iconType === 'link' ? $service->icon : '',
                'attributes' => $service->attributes_array,
            ],
            'categories' => $categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'platform_name' => $category->platform?->name ?? 'Other',
            ])->values(),
            'providers' => $providers->map(fn ($provider) => [
                'id' => $provider->id,
                'name' => $provider->name,
                'domain' => $provider->domain,
                'currency' => $provider->currency,
                'pricing_type' => $provider->pricing_type,
            ])->values(),
            'levels' => $levels->map(function ($level) use ($levelPrices, $defaultPrices) {
                $price = $levelPrices->get($level->name) ?? $defaultPrices->get($level->name);
                return [
                    'level' => $level->name,
                    'display_name' => $level->display_name ?? $level->name,
                    'price_increase_percent' => (float) data_get($price, 'price_increase_percent', 0),
                ];
            })->values(),
            'isChildSite' => (bool) $isChildSite,
            'config' => [
                'updateUrl' => route('admin.services.update', $service),
                'indexUrl' => route('admin.services.index'),
            ],
        ]);
    }

    /**
     * Update the specified service in storage.
     */
    public function update(Request $request, Service $service)
    {
        if ($request->has('rate')) {
            $request->merge(['rate' => str_replace(',', '.', (string) $request->input('rate'))]);
        }
        if ($request->has('level_prices') && is_array($request->level_prices)) {
            $levelPrices = $request->level_prices;
            foreach ($levelPrices as $key => $levelPrice) {
                if (isset($levelPrice['price_increase_percent'])) {
                    $levelPrices[$key]['price_increase_percent'] = str_replace(',', '.', (string) $levelPrice['price_increase_percent']);
                }
            }
            $request->merge(['level_prices' => $levelPrices]);
        }

        $isChildSite = Site::getCurrentSite()?->isChildSite();

        if ($isChildSite) {
            // Site con chỉ được phép cập nhật trạng thái và giá cấp bậc
            if ($request->has('is_active')) {
                $service->is_active = $request->boolean('is_active');
            }

            // Xử lý cập nhật giá cấp bậc (Level Prices)
            if ($request->has('level_prices')) {
                $levelPrices = $request->input('level_prices');
                foreach ($levelPrices as $lp) {
                    if (isset($lp['level']) && isset($lp['price_increase_percent'])) {
                        ServiceLevelPrice::updateOrCreate(
                            ['service_id' => $service->id, 'level' => $lp['level']],
                            ['price_increase_percent' => floatval($lp['price_increase_percent'])]
                        );
                    }
                }
            }

            $service->save();

            \Illuminate\Support\Facades\Cache::store('file')->flush();

            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật trạng thái và giá thành công. Các thông tin khác được đồng bộ từ Site Mẹ.',
            ]);
        }
        if (!$request->filled('custom_id')) {
            do {
                $randId = rand(1000, 99999);
            } while (\App\Models\Service::where('custom_id', $randId)->where('id', '!=', $service->id)->exists());
            $request->merge(['custom_id' => $randId]);
        }

        if (!$request->filled('provider_id')) {
            $manualProvider = Provider::firstOrCreate(
                ['domain' => 'manual'],
                [
                    'name' => 'Đơn tay',
                    'api_key' => 'manual',
                    'currency' => 'VND',
                    'exchange_rate' => 1,
                    'is_active' => true,
                ]
            );
            $request->merge(['provider_id' => $manualProvider->id]);

            if (!$request->filled('service_id')) {
                $maxId = Service::where('provider_id', $manualProvider->id)->max('service_id') ?: 1000;
                $request->merge(['service_id' => $maxId + 1]);
            }
        }

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'provider_id' => 'required|exists:providers,id',
            'service_id' => 'required|integer|min:1',
            'custom_id' => 'required|integer|min:1|unique:services,custom_id,' . $service->id,
            'name' => 'required|string|max:255',
            'desc' => 'nullable|string',
            'type' => 'required|in:Default,Package,Custom Comments,Custom Comments Package,Mentions Hashtag,Mentions with Hashtags,Mentions Custom List,Mentions User Followers,Mentions Media Likers,Comment Likes,Poll,Comment Replies,Invites from Groups,Subscriptions,Web Traffic,SEO,Pokes',
            'rate' => 'required|numeric|min:0',
            'min' => 'required|integer|min:1',
            'max' => 'required|integer|min:1|gte:min',
        ], [
            'category_id.required' => 'Vui lòng chọn danh mục',
            'category_id.exists' => 'Danh mục không tồn tại',
            'provider_id.required' => 'Vui lòng chọn nhà cung cấp',
            'provider_id.exists' => 'Nhà cung cấp không tồn tại',
            'service_id.required' => 'Vui lòng nhập Service ID',
            'service_id.integer' => 'Service ID phải là số nguyên',
            'service_id.min' => 'Service ID phải lớn hơn 0',
            'custom_id.required' => 'Vui lòng nhập Web Service ID',
            'custom_id.integer' => 'Web Service ID phải là số nguyên',
            'custom_id.min' => 'Web Service ID phải lớn hơn 0',
            'custom_id.unique' => 'Web Service ID (ID của Web) này đã tồn tại, vui lòng chọn ID khác',
            'name.required' => 'Vui lòng nhập tên dịch vụ',
            'type.required' => 'Vui lòng chọn loại dịch vụ',
            'type.in' => 'Loại dịch vụ không hợp lệ',
            'rate.required' => 'Vui lòng nhập giá',
            'rate.numeric' => 'Giá phải là số',
            'rate.min' => 'Giá phải lớn hơn hoặc bằng 0',
            'min.required' => 'Vui lòng nhập số lượng tối thiểu',
            'min.integer' => 'Số lượng tối thiểu phải là số nguyên',
            'min.min' => 'Số lượng tối thiểu phải lớn hơn 0',
            'max.required' => 'Vui lòng nhập số lượng tối đa',
            'max.integer' => 'Số lượng tối đa phải là số nguyên',
            'max.min' => 'Số lượng tối đa phải lớn hơn 0',
            'max.gte' => 'Số lượng tối đa phải lớn hơn hoặc bằng số lượng tối thiểu',
        ]);

        // Get provider to convert rate
        $provider = Provider::find($validated['provider_id']);
        $validated['desc'] = isset($validated['desc']) ? HtmlSanitizer::sanitizeForDisplay((string) $validated['desc']) : null;

        // Rate từ form đã là giá theo currency của provider
        // Cần convert sang VND để lưu vào database
        // Lưu ý: rate đã được tính theo pricing_type của provider (per 1000 hoặc per 1)
        $rateInProviderCurrency = floatval($validated['rate']);
        $rateInVnd = $provider->convertToVnd($rateInProviderCurrency);

        // Nếu provider tính rate theo per_1, cần nhân 1000 để chuẩn hóa về per_1000 trong DB
        if ($provider->pricing_type === 'per_1') {
            $rateInVnd = $rateInVnd * 1000;
        }

        $validated['rate'] = round($rateInVnd);

        // Handle checkboxes (if not present, default to false)
        $validated['refill'] = $request->has('refill');
        $validated['cancel'] = $request->has('cancel');
        $validated['dripfeed'] = $request->has('dripfeed');
        $validated['is_active'] = $request->boolean('is_active');

        // Xử lý Icon
        if ($request->input('icon_type') === 'upload') {
            if ($request->hasFile('icon_file')) {
                $iconFile = $request->file('icon_file');
                $validation = \App\Helpers\FileUploadHelper::validateAndSanitize($iconFile, 'image', 2048);
                if ($validation['valid']) {
                    $uploadPath = public_path('uploads/service-icons');
                    if ($service->icon && !str_starts_with($service->icon, 'http') && file_exists(public_path($service->icon))) {
                        @unlink(public_path($service->icon));
                    }
                    $fullPath = \App\Helpers\FileUploadHelper::moveToSafeLocation($iconFile, $validation['sanitized_name'], $uploadPath);
                    if ($fullPath) {
                        $validated['icon'] = '/uploads/service-icons/' . $validation['sanitized_name'];
                    } else {
                        return back()->withInput()->withErrors(['icon_file' => 'Không thể lưu file, vui lòng kiểm tra quyền thư mục.']);
                    }
                } else {
                    return back()->withInput()->withErrors(['icon_file' => $validation['error']]);
                }
            } else {
                // Not returning error here to allow keeping old icon if they don't pick a new file.
            }
        } elseif ($request->input('icon_type') === 'link' && $request->filled('icon_link')) {
            $validated['icon'] = $request->input('icon_link');
        } elseif ($request->input('icon_type') === 'default') {
            if ($service->icon && !str_starts_with($service->icon, 'http') && file_exists(public_path($service->icon))) {
                @unlink(public_path($service->icon));
            }
            $validated['icon'] = null;
        }

        if ($request->has('attributes')) {
            $attrs = $request->input('attributes');
            $validated['attributes'] = is_array($attrs) ? json_encode($attrs, JSON_UNESCAPED_UNICODE) : trim((string) $attrs);
        }

        $service->update($validated);

        // Save level prices if provided
        if ($request->has('level_prices') && is_array($request->level_prices)) {
            foreach ($request->level_prices as $levelPrice) {
                if (isset($levelPrice['level']) && isset($levelPrice['price_increase_percent'])) {
                    ServiceLevelPrice::updateOrCreate(
                        [
                            'service_id' => $service->id,
                            'level' => $levelPrice['level'],
                        ],
                        [
                            'price_increase_percent' => $levelPrice['price_increase_percent'],
                        ]
                    );
                }
            }
        }

        \Illuminate\Support\Facades\Cache::store('file')->flush();

        // Log service updated
        ServiceUpdateLog::create([
            'site_id' => $service->site_id ?? (Site::getCurrentSite()?->id ?? 1),
            'log_type' => 'service',
            'provider_id' => $service->provider_id,
            'category_id' => $service->category_id,
            'service_id' => $service->id,
            'action' => 'updated',
            'old_data' => ['change_types' => ['manual_update']],
            'new_data' => [
                'service_id' => $service->custom_id ?? $service->service_id,
                'rate' => $service->rate,
                'min' => $service->min,
                'max' => $service->max,
            ],
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật dịch vụ thành công!',
                'redirect' => route('admin.services.index'),
            ]);
        }

        return redirect()->route('admin.services.index')->with('success', 'Cập nhật dịch vụ thành công!');
    }

    /**
     * Remove the specified service from storage.
     */
    public function destroy(Service $service)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa dịch vụ thủ công.'], 403);
        }
        $service->update(['is_active' => false]);

        \Illuminate\Support\Facades\Cache::store('file')->flush();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa dịch vụ thành công!',
            ]);
        }

        return redirect()->route('admin.services.index')->with('success', 'Xóa dịch vụ thành công!');
    }

    /**
     * Khôi phục dịch vụ.
     */
    public function restore(Service $service)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền khôi phục dịch vụ.'], 403);
        }
        $service->update(['is_active' => true]);

        \Illuminate\Support\Facades\Cache::store('file')->flush();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Khôi phục dịch vụ thành công!',
            ]);
        }

        return redirect()->route('admin.services.index', ['status' => 'trash'])->with('success', 'Khôi phục dịch vụ thành công!');
    }

    /**
     * Sync services from provider API
     */
    public function syncFromProvider(Request $request, Provider $provider)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.services.index')->with('error', 'Site con không có quyền đồng bộ dịch vụ từ nhà cung cấp thủ công.');
        }
        try {
            // Ensure domain ends with /api/v2 if not already
            $apiUrl = rtrim($provider->domain, '/');
            if (!str_ends_with($apiUrl, '/api/v2')) {
                $apiUrl .= '/api/v2';
            }

            $response = Http::asForm()->post($apiUrl, [
                'key' => $provider->api_key,
                'action' => 'services',
            ]);

            if ($response->successful()) {
                $services = $response->json();

                if (is_array($services)) {
                    $synced = 0;
                    $skipped = 0;

                    foreach ($services as $serviceData) {
                        // Check if service already exists
                        $existingService = Service::where('provider_id', $provider->id)
                            ->where('service_id', $serviceData['service'] ?? null)
                            ->first();

                        if (!$existingService) {
                            // Service doesn't exist, need category_id
                            // For now, skip or create a default category
                            // User will need to assign category manually
                            $skipped++;
                        } else {
                            // Update existing service
                            $rate = floatval($serviceData['rate'] ?? 0);
                            $rateInVnd = round($provider->convertToVnd($rate));

                            // Validate and normalize service type
                            $serviceType = $serviceData['type'] ?? 'Default';
                            $allowedTypes = [
                                'Default',
                                'Package',
                                'SEO',
                                'Custom Comments',
                                'Custom Comments Package',
                                'Mentions Hashtag',
                                'Mentions with Hashtags',
                                'Mentions Custom List',
                                'Mentions User Followers',
                                'Mentions Media Likers',
                                'Comment Likes',
                                'Poll',
                                'Comment Replies',
                                'Invites from Groups',
                                'Subscriptions',
                                'Web Traffic'
                            ];

                            // If type from API is not in allowed types, keep existing type or default to 'Default'
                            if (!in_array($serviceType, $allowedTypes)) {
                                $serviceType = $existingService->type ?? 'Default';
                            }

                            // Mô tả từ API có thể dùng key "desc" hoặc "description"
                            $apiDesc = $serviceData['desc'] ?? ($serviceData['description'] ?? null);
                            $apiDesc = $apiDesc ? HtmlSanitizer::sanitizeForDisplay((string) $apiDesc) : null;

                            $existingService->update([
                                'name' => $serviceData['name'] ?? '',
                                'desc' => $apiDesc,
                                'rate' => $rateInVnd,
                                'min' => intval($serviceData['min'] ?? 1),
                                'max' => intval($serviceData['max'] ?? 1000),
                            ]);


                            $synced++;
                        }
                    }

                    return response()->json([
                        'status' => 'success',
                        'message' => "Đồng bộ thành công: $synced dịch vụ. Bỏ qua: $skipped dịch vụ (chưa có danh mục).",
                        'synced' => $synced,
                        'skipped' => $skipped,
                    ]);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối API hoặc dữ liệu không hợp lệ.',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Fetch categories and services from provider API for dynamic selects
     */
    public function fetchProviderCategories(Request $request)
    {
        try {
            $request->validate([
                'provider_id' => 'required|exists:providers,id',
            ], [
                'provider_id.required' => 'Vui lòng chọn nhà cung cấp',
                'provider_id.exists' => 'Nhà cung cấp không tồn tại',
            ]);

            $provider = Provider::find($request->provider_id);

            // Ensure domain ends with /api/v2 if not already
            $apiUrl = rtrim($provider->domain, '/');
            if (!str_ends_with($apiUrl, '/api/v2')) {
                $apiUrl .= '/api/v2';
            }

            $response = Http::asForm()->post($apiUrl, [
                'key' => $provider->api_key,
                'action' => 'services',
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể kết nối API. Vui lòng kiểm tra lại thông tin nhà cung cấp.',
                ], 422);
            }

            $services = $response->json();

            if (!is_array($services)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Dữ liệu từ API không hợp lệ.',
                ], 422);
            }

            $existingServiceIds = \App\Models\Service::where('provider_id', $provider->id)
                ->pluck('service_id')
                ->map(fn($id) => (string) $id)
                ->toArray();
            $availableServices = [];
            $skippedExisting = 0;

            $categories = [];
            foreach ($services as $serviceData) {
                // Chỉ hiện những dịch vụ chưa có trong hệ thống
                $serviceId = $serviceData['service'] ?? null;
                if ($serviceId === null || !is_array($serviceData)) {
                    continue;
                }
                if (in_array((string) $serviceId, $existingServiceIds, true)) {
                    $skippedExisting++;
                    continue;
                }
                $availableServices[] = $serviceData;

                $categoryName = $serviceData['category'] ?? 'Default';
                $categoryName = trim($categoryName);
                if (empty($categoryName)) {
                    $categoryName = 'Default';
                }

                if (!isset($categories[$categoryName])) {
                    $categories[$categoryName] = [
                        'name' => $categoryName,
                        'services' => [],
                    ];
                }
                $categories[$categoryName]['services'][] = $serviceData;
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Lấy danh sách danh mục thành công!',
                'data' => [
                    'categories' => array_values($categories),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show the form for importing services from API
     */
    public function importFromApi()
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return redirect()->route('admin.services.index')->with('error', 'Site con không có quyền nhập dịch vụ từ API.');
        }

        $providers = Provider::where('is_active', true)->where('domain', '!=', 'manual')->orderBy('name')->get();
        $platforms = Platform::where('is_active', true)->orderedByDisplayOrder()->get();
        $existingCategories = Category::with('platform')
            ->where('is_active', true)
            ->orderBy('platform_id')
            ->orderedByDisplayOrder()
            ->get();

        return Inertia::render('Admin/ServiceImport', [
            'providers' => $providers->map(fn ($provider) => [
                'id' => $provider->id,
                'name' => $provider->name,
                'domain' => $provider->domain,
                'currency' => $provider->currency,
            ])->values(),
            'platforms' => $platforms->map(fn ($platform) => [
                'id' => $platform->id,
                'name' => $platform->name,
                'icon' => $platform->icon,
            ])->values(),
            'existingCategories' => $existingCategories->map(fn ($cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'platform_id' => $cat->platform_id,
                'platform_name' => $cat->platform?->name,
            ])->values(),
            'config' => [
                'fetchUrl' => route('admin.services.import-from-api.fetch'),
                'processUrl' => route('admin.services.import-from-api.process'),
                'indexUrl' => route('admin.services.index'),
            ],
        ]);
    }
    /**
     * Fetch services from provider API and filter by platform
     */
    public function fetchServicesFromApi(Request $request)
    {
        try {
            $request->validate([
                'provider_id' => 'required|exists:providers,id',
                'platform_id' => 'required|exists:platforms,id',
            ], [
                'provider_id.required' => 'Vui lòng chọn nhà cung cấp',
                'provider_id.exists' => 'Nhà cung cấp không tồn tại',
                'platform_id.required' => 'Vui lòng chọn nền tảng',
                'platform_id.exists' => 'Nền tảng không tồn tại',
            ]);

            $provider = Provider::find($request->provider_id);
            $platform = Platform::find($request->platform_id);

            // Ensure domain ends with /api/v2 if not already
            $apiUrl = rtrim($provider->domain, '/');
            if (!str_ends_with($apiUrl, '/api/v2')) {
                $apiUrl .= '/api/v2';
            }

            $response = Http::asForm()->post($apiUrl, [
                'key' => $provider->api_key,
                'action' => 'services',
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể kết nối API. Vui lòng kiểm tra lại thông tin nhà cung cấp.',
                ], 422);
            }

            $services = $response->json();

            if (!is_array($services)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Dữ liệu từ API không hợp lệ.',
                ], 422);
            }

            // Filter services by platform - simple matching logic
            $platformName = trim($platform->name);
            $platformNameLower = strtolower($platformName);
            $filteredServices = [];
            $categories = [];

            $existingServiceIds = \App\Models\Service::where('provider_id', $provider->id)
                ->pluck('service_id')
                ->map(fn($id) => (string) $id)
                ->toArray();
            $availableServices = [];
            $skippedExisting = 0;

            foreach ($services as $serviceData) {
                $serviceId = $serviceData['service'] ?? null;
                if ($serviceId === null || !is_array($serviceData)) {
                    continue;
                }
                if (in_array((string) $serviceId, $existingServiceIds, true)) {
                    $skippedExisting++;
                    continue;
                }
                $availableServices[] = $serviceData;

                $apiPlatform = trim($serviceData['platform'] ?? '');
                $apiPlatformLower = strtolower($apiPlatform);
                $categoryName = $serviceData['category'] ?? '';
                $categoryNameLower = strtolower(trim($categoryName));

                $shouldInclude = false;

                // Strategy 1: Exact match (case-insensitive)
                if (!empty($apiPlatform) && $apiPlatformLower === $platformNameLower) {
                    $shouldInclude = true;
                }
                // Strategy 2: Substring matching - check if one contains the other
                elseif (!empty($apiPlatform)) {
                    // Check if API platform name contains website platform name
                    // Example: "Dịch Vụ Facebook" contains "Facebook"
                    if (str_contains($apiPlatformLower, $platformNameLower)) {
                        $shouldInclude = true;
                    }
                    // Check if website platform name contains API platform name
                    // Example: "Facebook" contains "Facebook" (already covered above, but for completeness)
                    elseif (str_contains($platformNameLower, $apiPlatformLower)) {
                        $shouldInclude = true;
                    }
                }
                // Strategy 3: Fallback - check category name contains platform name
                if (!$shouldInclude && !empty($categoryName) && strlen($platformNameLower) >= 3) {
                    if (str_contains($categoryNameLower, $platformNameLower)) {
                        $shouldInclude = true;
                    }
                }

                if ($shouldInclude) {
                    // Group by category
                    if (!isset($categories[$categoryName])) {
                        $categories[$categoryName] = [
                            'name' => $categoryName,
                            'services' => [],
                        ];
                    }
                    $categories[$categoryName]['services'][] = $serviceData;
                    $filteredServices[] = $serviceData;
                }
            }

            $usedFallback = false;
            if (empty($filteredServices) && !empty($availableServices)) {
                $usedFallback = true;
                foreach ($availableServices as $serviceData) {
                    $categoryName = trim((string) ($serviceData['category'] ?? '')) ?: 'Danh mục Other';
                    if (!isset($categories[$categoryName])) {
                        $categories[$categoryName] = ['name' => $categoryName, 'services' => []];
                    }
                    $categories[$categoryName]['services'][] = $serviceData;
                    $filteredServices[] = $serviceData;
                }
            }
            return response()->json([
                'status' => 'success',
                'message' => 'Lấy danh sách dịch vụ thành công!',
                'data' => [
                    'categories' => array_values($categories),
                    'services_count' => count($filteredServices),
                    'categories_count' => count($categories),
                    'provider_currency' => $provider->currency ?? 'VND',
                    'provider_exchange_rate' => $provider->exchange_rate ?? 1,
                    'provider_pricing_type' => $provider->pricing_type ?? 'per_1000',
                    'api_services_count' => count($services),
                    'available_services_count' => count($availableServices),
                    'skipped_existing_count' => $skippedExisting,
                    'filter_fallback' => $usedFallback,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process importing categories and services from API
     */
    public function importFromApiProcess(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền nhập dịch vụ từ API.'], 403);
        }
        try {
            $isBatch = $request->has('is_batch') && $request->is_batch == '1';
            $batchIndex = $request->batch_index ?? 0;

            // Validation rules
            $rules = [
                'provider_id' => 'required|exists:providers,id',
                'platform_id' => 'required|exists:platforms,id',
                'services' => 'required|array|min:1',
            ];

            $messages = [
                'provider_id.required' => 'Vui lòng chọn nhà cung cấp',
                'provider_id.exists' => 'Nhà cung cấp không tồn tại',
                'platform_id.required' => 'Vui lòng chọn nền tảng',
                'platform_id.exists' => 'Nền tảng không tồn tại',
                'services.required' => 'Vui lòng chọn ít nhất một dịch vụ',
                'services.min' => 'Vui lòng chọn ít nhất một dịch vụ',
            ];

            // Categories are optional when all selected services are assigned to custom/existing categories
            if (!$isBatch || $batchIndex == 0) {
                $rules['categories'] = 'nullable|array';
                $rules['categories.*'] = 'nullable|string';
            }

            $request->validate($rules, $messages);

            $provider = Provider::find($request->provider_id);
            $platform = Platform::find($request->platform_id);
            $selectedCategories = $request->categories ?? []; // Tên gốc từ API
            $categoryNames = $request->category_names ?? []; // Tên đã chỉnh sửa
            $categoryApiNames = $request->category_api_names ?? []; // Tên gốc từ API (để lưu vào api_category_name)
            $selectedServices = $request->services;
            $serviceNames = $request->service_names ?? []; // Tên đã chỉnh sửa
            $serviceApiNames = $request->service_api_names ?? []; // Tên gốc từ API (để lưu vào api_service_name)

            // Parse services from JSON strings
            $parsedServices = [];
            $serviceIndex = 0;
            foreach ($selectedServices as $service) {
                if (is_string($service)) {
                    $serviceData = json_decode($service, true);
                    if ($serviceData && isset($serviceData['category'])) {
                        // Thêm tên đã chỉnh sửa và tên gốc từ API
                        if (isset($serviceNames[$serviceIndex])) {
                            $serviceData['edited_name'] = $serviceNames[$serviceIndex];
                        }
                        if (isset($serviceApiNames[$serviceIndex])) {
                            $serviceData['api_name'] = $serviceApiNames[$serviceIndex];
                        } elseif (isset($serviceData['api_name'])) {
                            // Giữ nguyên nếu đã có
                        } else {
                            $serviceData['api_name'] = $serviceData['name'] ?? '';
                        }
                        // Cho phép service ID rỗng (sẽ tìm bằng tên sau)
                        $parsedServices[] = $serviceData;
                        $serviceIndex++;
                    }
                } else {
                    $parsedServices[] = $service;
                    $serviceIndex++;
                }
            }

            // Ensure domain ends with /api/v2 if not already
            $apiUrl = rtrim($provider->domain, '/');
            if (!str_ends_with($apiUrl, '/api/v2')) {
                $apiUrl .= '/api/v2';
            }

            // Fetch all services from API
            $response = Http::asForm()->post($apiUrl, [
                'key' => $provider->api_key,
                'action' => 'services',
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể kết nối API. Vui lòng kiểm tra lại thông tin nhà cung cấp.',
                ], 422);
            }

            $allServices = $response->json();

            if (!is_array($allServices)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Dữ liệu từ API không hợp lệ.',
                ], 422);
            }

            // Create a map of all services from API for quick lookup
            $apiServicesMap = [];
            foreach ($allServices as $serviceData) {
                $serviceId = $serviceData['service'] ?? null;
                if ($serviceId !== null) {
                    $apiServicesMap[$serviceId] = $serviceData;
                }
            }

            // Create a map of categories by name
            $categoriesMap = [];
            $importedCategories = [];

            // Process categories only for first batch (when API source categories are used)
            if ((!$isBatch || $batchIndex == 0) && count($selectedCategories) > 0) {
                // Category đầu tiên (index 0) sẽ có order = 1 (hiển thị đầu tiên khi sắp xếp order ASC)
                // Category thứ 2 có order = 2, ... category cuối có order = totalCategories
                $totalCategories = count($selectedCategories);

                // Lấy tất cả categories hiện tại của platform này (không tính categories được import)
                $existingCategories = Category::where('platform_id', $platform->id)
                    ->whereNotIn('name', $selectedCategories)
                    ->get();

                // Lấy order cao nhất hiện tại
                $maxOrder = Category::where('platform_id', $platform->id)
                    ->where('order', '>', 0)
                    ->max('order') ?? 0;

                // Đẩy tất cả categories cũ (không được import) có order <= totalCategories xuống sau
                // Để nhường chỗ cho categories mới (order 1-totalCategories)
                foreach ($existingCategories as $existingCategory) {
                    if ($existingCategory->order > 0 && $existingCategory->order <= $totalCategories) {
                        // Đẩy category cũ xuống sau (tăng order lên để tránh conflict)
                        $newOrder = $maxOrder + $existingCategory->order + $totalCategories;
                        DB::table('categories')->where('id', $existingCategory->id)->update(['order' => $newOrder]);
                    }
                }

                // Import categories theo thứ tự
                foreach ($selectedCategories as $index => $categoryApiName) {
                    // Lấy tên đã chỉnh sửa (nếu có) hoặc dùng tên gốc
                    $categoryName = isset($categoryNames[$index]) ? $categoryNames[$index] : $categoryApiName;
                    $categoryApiNameToSave = isset($categoryApiNames[$index]) ? $categoryApiNames[$index] : $categoryApiName;

                    // Check if category already exists (tìm theo tên đã chỉnh sửa hoặc api_category_name)
                    $category = Category::where('platform_id', $platform->id)
                        ->where(function ($query) use ($categoryName, $categoryApiNameToSave) {
                            $query->where('name', $categoryName)
                                ->orWhere('api_category_name', $categoryApiNameToSave);
                        })
                        ->first();

                    if (!$category) {
                        // Calculate order: category đầu tiên (index 0) có order = 1 (hiển thị đầu tiên)
                        // Category thứ 2 có order = 2, ... category cuối có order = totalCategories
                        $order = $index + 1;

                        // Create new category với tên đã chỉnh sửa và lưu tên gốc
                        $category = Category::create([
                            'platform_id' => $platform->id,
                            'name' => $categoryName, // Tên đã chỉnh sửa
                            'api_category_name' => $categoryApiNameToSave, // Tên gốc từ API
                            'is_active' => true,
                            'order' => $order,
                        ]);
                        $importedCategories[] = $category->name;
                    } else {
                        // If category exists, update name (nếu đã chỉnh sửa) và api_category_name, order
                        $order = $index + 1;
                        $category->update([
                            'name' => $categoryName, // Cập nhật tên đã chỉnh sửa
                            'api_category_name' => $categoryApiNameToSave, // Cập nhật tên gốc
                            'order' => $order,
                        ]);
                    }

                    $categoriesMap[$categoryApiName] = $category; // Dùng api name làm key để map với services
                }
            } else {
                // For subsequent batches, load existing categories
                // Map by both api_category_name and name to ensure correct mapping
                $allCategories = Category::where('platform_id', $platform->id)->get();
                foreach ($allCategories as $category) {
                    // Map by api_category_name (preferred)
                    if ($category->api_category_name) {
                        $categoriesMap[$category->api_category_name] = $category;
                    }
                    // Also map by name as fallback
                    $categoriesMap[$category->name] = $category;
                }
            }

            // Import services theo đúng thứ tự từ trên xuống dưới (theo thứ tự trong parsedServices)
            $importedServices = 0;
            $skippedServices = 0;
            $customCategoryCacheById = [];
            $customCategoryCacheByName = [];

            foreach ($parsedServices as $serviceInfo) {
                // Kiểm tra category bắt buộc
                if (!isset($serviceInfo['category'])) {
                    continue;
                }

                $serviceId = $serviceInfo['service'] ?? '';
                $categoryApiName = $serviceInfo['category']; // Tên category gốc từ API
                $serviceApiName = $serviceInfo['api_name'] ?? $serviceInfo['name'] ?? ''; // Tên service gốc từ API
                $serviceName = $serviceInfo['edited_name'] ?? $serviceInfo['name'] ?? $serviceApiName; // Tên service đã chỉnh sửa

                // Resolve target category: ưu tiên danh mục riêng từng dịch vụ (existing ID hoặc tên tự tạo mới)
                $category = null;
                $targetCatId = isset($serviceInfo['target_category_id']) && is_numeric($serviceInfo['target_category_id'])
                    ? (int) $serviceInfo['target_category_id']
                    : null;
                $targetCatName = isset($serviceInfo['target_category_name'])
                    ? trim((string) $serviceInfo['target_category_name'])
                    : '';

                if ($targetCatId) {
                    if (!array_key_exists($targetCatId, $customCategoryCacheById)) {
                        $foundCat = Category::find($targetCatId);
                        if ($foundCat && !$foundCat->is_active) {
                            $foundCat->update(['is_active' => true]);
                        }
                        $customCategoryCacheById[$targetCatId] = $foundCat;
                    }
                    $category = $customCategoryCacheById[$targetCatId];
                } elseif ($targetCatName !== '') {
                    $cacheKey = mb_strtolower($targetCatName);
                    if (!array_key_exists($cacheKey, $customCategoryCacheByName)) {
                        $foundCat = Category::where('platform_id', $platform->id)
                            ->where('name', $targetCatName)
                            ->first();
                        if ($foundCat) {
                            if (!$foundCat->is_active) {
                                $foundCat->update(['is_active' => true]);
                            }
                        } else {
                            $foundCat = Category::create([
                                'platform_id' => $platform->id,
                                'name' => $targetCatName,
                                'api_category_name' => null,
                                'is_active' => true,
                                'order' => 0,
                            ]);
                            $importedCategories[] = $foundCat->name;
                        }
                        $customCategoryCacheByName[$cacheKey] = $foundCat;
                    }
                    $category = $customCategoryCacheByName[$cacheKey];
                } elseif (isset($categoriesMap[$categoryApiName])) {
                    $category = $categoriesMap[$categoryApiName];
                }

                // Skip if no valid target category resolved
                if (!$category) {
                    continue;
                }

                // Get service data from API
                // Nếu service ID rỗng hoặc không tìm thấy, tìm bằng api_name hoặc name
                $serviceData = null;
                $foundServiceId = $serviceId;

                if (!empty($serviceId) && isset($apiServicesMap[$serviceId])) {
                    $serviceData = $apiServicesMap[$serviceId];
                    $foundServiceId = $serviceId;
                } else {
                    // Tìm service bằng api_name hoặc name trong API response
                    // Ưu tiên: api_name (tên gốc) > name (tên đã chỉnh sửa)
                    foreach ($allServices as $apiService) {
                        $apiServiceName = $apiService['name'] ?? '';
                        $apiServiceCategory = $apiService['category'] ?? '';
                        $apiServiceId = $apiService['service'] ?? '';

                        // So khớp category trước (phải khớp chính xác)
                        if (trim($apiServiceCategory) !== trim($categoryApiName)) {
                            continue;
                        }

                        // So khớp với api_name trước (tên gốc từ API) - exact match
                        if (!empty($serviceApiName) && trim($apiServiceName) === trim($serviceApiName)) {
                            $serviceData = $apiService;
                            $foundServiceId = $apiServiceId;
                            break;
                        }
                        // Nếu không có api_name hoặc không khớp, so với name đã chỉnh sửa - exact match
                        elseif (!empty($serviceName) && trim($apiServiceName) === trim($serviceName)) {
                            $serviceData = $apiService;
                            $foundServiceId = $apiServiceId;
                            break;
                        }
                        // Fallback: So khớp một phần (contains) nếu exact match không tìm thấy
                        elseif (!empty($serviceApiName) && stripos(trim($apiServiceName), trim($serviceApiName)) !== false) {
                            $serviceData = $apiService;
                            $foundServiceId = $apiServiceId;
                            break;
                        } elseif (!empty($serviceName) && stripos(trim($apiServiceName), trim($serviceName)) !== false) {
                            $serviceData = $apiService;
                            $foundServiceId = $apiServiceId;
                            break;
                        }
                    }
                }

                // Nếu không tìm thấy service data, skip
                if (!$serviceData) {
                    $skippedServices++;
                    continue;
                }

                // Verify service belongs to this category (so sánh với tên gốc từ API)
                if (($serviceData['category'] ?? '') !== $categoryApiName) {
                    $skippedServices++;
                    continue;
                }

                // Nếu service ID vẫn rỗng sau khi tìm, skip
                if (empty($foundServiceId)) {
                    $skippedServices++;
                    continue;
                }

                // Sử dụng service ID đã tìm được
                $serviceId = $foundServiceId;

                // Check if service already exists
                // Kiểm tra theo provider_id, category_id và service_id (từ API) để tránh trùng lặp
                $existingService = Service::where('provider_id', $provider->id)
                    ->where('category_id', $category->id)
                    ->where('service_id', $serviceId)
                    ->first();

                if (!$existingService) {
                    // Sử dụng DB transaction để đảm bảo tính nguyên tử
                    DB::beginTransaction();
                    try {
                        // Kiểm tra lại service đã tồn tại chưa (trong transaction)
                        $existingServiceInTransaction = Service::where('provider_id', $provider->id)
                            ->where('category_id', $category->id)
                            ->where('service_id', $serviceId)
                            ->lockForUpdate()
                            ->first();

                        if ($existingServiceInTransaction) {
                            // Service đã tồn tại, rollback và skip
                            DB::rollBack();
                            $skippedServices++;
                            continue;
                        }

                        // Convert rate to VND and round to integer
                        // Xử lý pricing_type: per_1000 (rate từ API là giá cho 1000) vs per_1 (rate từ API là giá cho 1)
                        $rate = floatval($serviceData['rate'] ?? 0);
                        $rateInVnd = round($provider->convertToVnd($rate));

                        // Nếu provider tính rate theo per_1, cần nhân 1000 để chuẩn hóa về per_1000 trong DB
                        // (Vì trong DB luôn lưu rate theo per_1000 để dễ tính toán)
                        if ($provider->pricing_type === 'per_1') {
                            $rateInVnd = $rateInVnd * 1000;
                        }

                        // Validate and normalize service type
                        $serviceType = $serviceData['type'] ?? 'Default';
                        $allowedTypes = [
                            'Default',
                            'Package',
                            'SEO',
                            'Custom Comments',
                            'Custom Comments Package',
                            'Mentions Hashtag',
                            'Mentions with Hashtags',
                            'Mentions Custom List',
                            'Mentions User Followers',
                            'Mentions Media Likers',
                            'Comment Likes',
                            'Poll',
                            'Comment Replies',
                            'Invites from Groups',
                            'Subscriptions',
                            'Web Traffic'
                        ];

                        // If type from API is not in allowed types, default to 'Default'
                        if (!in_array($serviceType, $allowedTypes)) {
                            $serviceType = 'Default';
                        }

                        // Mô tả: ưu tiên từ form (đã sửa), không có thì lấy từ API (desc hoặc description)
                        $apiDesc = $serviceInfo['desc'] ?? ($serviceData['desc'] ?? ($serviceData['description'] ?? null));
                        $apiDesc = $apiDesc ? HtmlSanitizer::sanitizeForDisplay($apiDesc) : null;

                        // Create new service với tên đã chỉnh sửa và lưu tên gốc
                        $service = Service::create([
                            'category_id' => $category->id,
                            'provider_id' => $provider->id,
                            'service_id' => $serviceId,
                            'name' => $serviceName, // Tên đã chỉnh sửa
                            'api_service_name' => $serviceApiName, // Tên gốc từ API
                            'icon' => !empty($serviceData['icon']) ? $serviceData['icon'] : $platform->icon,
                            'desc' => $apiDesc,
                            'type' => $serviceType,
                            'rate' => $rateInVnd,
                            'min' => intval($serviceData['min'] ?? 1),
                            'max' => intval($serviceData['max'] ?? 1000),
                            'refill' => $serviceData['refill'] ?? false,
                            'cancel' => $serviceData['cancel'] ?? false,
                            'dripfeed' => $serviceData['dripfeed'] ?? false,
                            'is_active' => true,
                        ]);

                        // Không tự động tạo ServiceLevelPrice khi import
                        // Để dịch vụ tự động fallback về LevelPriceDefault (giúp quản lý giá tập trung)

                        // Log service added
                        ServiceUpdateLog::create([
                            'site_id' => $service->site_id ?? (Site::getCurrentSite()?->id ?? 1),
                            'log_type' => 'service',
                            'provider_id' => $service->provider_id,
                            'category_id' => $service->category_id,
                            'service_id' => $service->id,
                            'action' => 'added',
                            'old_data' => null,
                            'new_data' => [
                                'service_id' => $service->custom_id ?? $service->service_id,
                                'name' => $service->name,
                                'rate' => $service->rate,
                                'min' => $service->min,
                                'max' => $service->max,
                            ],
                        ]);

                        // Commit transaction
                        DB::commit();
                        $importedServices++;

                        // Small delay để đảm bảo created_at khác nhau giữa các services
                        // Điều này đảm bảo thứ tự import được giữ nguyên
                        usleep(1000); // 1ms delay
                    } catch (\Exception $e) {
                        // Rollback transaction nếu có lỗi
                        DB::rollBack();
                        $skippedServices++;
                        continue;
                    }
                } else {
                    $skippedServices++;
                }
            }

            \Illuminate\Support\Facades\Cache::store('file')->flush();

            return response()->json([
                'status' => 'success',
                'message' => "Import thành công! Đã tạo " . count($importedCategories) . " danh mục và $importedServices dịch vụ. Bỏ qua: $skippedServices dịch vụ (đã tồn tại).",
                'data' => [
                    'imported_categories' => count($importedCategories),
                    'imported_services' => $importedServices,
                    'skipped_services' => $skippedServices,
                ],
                'redirect' => route('admin.services.index'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk delete services
     */
    public function bulkDelete(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền xóa dịch vụ thủ công.'], 403);
        }

        if ($request->boolean('select_all')) {
            $request->validate([
                'confirm_all' => 'required|in:DELETE_ALL',
                'category_id' => 'nullable|integer|exists:categories,id',
                'search' => 'nullable|string|max:255',
            ]);

            $query = Service::query()
                ->where('services.is_active', true)
                ->whereHas('category', fn ($category) => $category->where('is_active', true));

            if ($request->filled('category_id')) {
                $query->where('services.category_id', $request->integer('category_id'));
            }

            if ($request->filled('search')) {
                $search = $request->string('search')->toString();
                $query->where(function ($serviceQuery) use ($search) {
                    $serviceQuery->where('services.name', 'like', "%{$search}%")
                        ->orWhere('services.service_id', 'like', "%{$search}%")
                        ->orWhere('services.custom_id', 'like', "%{$search}%");
                    if (is_numeric($search)) {
                        $serviceQuery->orWhere('services.id', $search);
                    }
                });
            }

            $deletedCount = $query->update(['is_active' => false]);
        } else {
            $validated = $request->validate([
                'service_ids' => 'required|array|min:1',
                'service_ids.*' => 'required|integer|exists:services,id',
            ]);
            $deletedCount = Service::whereIn('id', $validated['service_ids'])->update(['is_active' => false]);
        }

        \Illuminate\Support\Facades\Cache::store('file')->flush();

        return response()->json([
            'status' => 'success',
            'message' => "Đã chuyển {$deletedCount} dịch vụ vào thùng rác!",
            'deleted_count' => $deletedCount,
        ]);
    }

    /**
     * Move one or multiple services into an existing category or a newly created custom category.
     */
    public function moveCategory(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Site con không có quyền thay đổi danh mục dịch vụ.',
            ], 403);
        }

        $mode = $request->input('mode', 'existing');

        $rules = [
            'mode' => 'required|in:existing,new',
            'select_all' => 'nullable|boolean',
            'filter_category_id' => 'nullable|integer',
            'filter_search' => 'nullable|string|max:255',
        ];

        if (!$request->boolean('select_all')) {
            $rules['service_ids'] = 'required|array|min:1';
            $rules['service_ids.*'] = 'required|integer|exists:services,id';
        }

        if ($mode === 'new') {
            $rules['platform_id'] = 'required|integer|exists:platforms,id';
            $rules['new_category_name'] = 'required|string|max:255';
            $rules['new_category_order'] = 'nullable|integer|min:0';
        } else {
            $rules['category_id'] = 'required|integer|exists:categories,id';
        }

        $validated = $request->validate($rules, [
            'service_ids.required' => 'Vui lòng chọn ít nhất một dịch vụ.',
            'service_ids.min' => 'Vui lòng chọn ít nhất một dịch vụ.',
            'category_id.required' => 'Vui lòng chọn danh mục đích.',
            'category_id.exists' => 'Danh mục đích không tồn tại.',
            'platform_id.required' => 'Vui lòng chọn nền tảng cho danh mục mới.',
            'platform_id.exists' => 'Nền tảng không tồn tại.',
            'new_category_name.required' => 'Vui lòng nhập tên danh mục riêng.',
            'new_category_name.max' => 'Tên danh mục không được vượt quá 255 ký tự.',
        ]);

        $createdNewCategory = false;

        if ($mode === 'new') {
            $name = trim($validated['new_category_name']);
            $platformId = (int) $validated['platform_id'];
            $order = isset($validated['new_category_order']) ? (int) $validated['new_category_order'] : 0;

            $targetCategory = Category::where('platform_id', $platformId)
                ->where('name', $name)
                ->first();

            if ($targetCategory) {
                if (!$targetCategory->is_active) {
                    $targetCategory->update(['is_active' => true]);
                }
            } else {
                $targetCategory = Category::create([
                    'platform_id' => $platformId,
                    'name' => $name,
                    'api_category_name' => null,
                    'is_active' => true,
                    'order' => $order,
                ]);
                $createdNewCategory = true;
            }
        } else {
            $targetCategory = Category::findOrFail((int) $validated['category_id']);
            if (!$targetCategory->is_active) {
                $targetCategory->update(['is_active' => true]);
            }
        }

        $targetCategory->load('platform');

        if ($request->boolean('select_all')) {
            $query = Service::query()
                ->where('services.is_active', true)
                ->whereHas('category', fn ($category) => $category->where('is_active', true));

            if ($request->filled('filter_category_id')) {
                $query->where('services.category_id', $request->integer('filter_category_id'));
            }

            if ($request->filled('filter_search')) {
                $search = $request->string('filter_search')->toString();
                $query->where(function ($serviceQuery) use ($search) {
                    $serviceQuery->where('services.name', 'like', "%{$search}%")
                        ->orWhere('services.service_id', 'like', "%{$search}%")
                        ->orWhere('services.custom_id', 'like', "%{$search}%");
                    if (is_numeric($search)) {
                        $serviceQuery->orWhere('services.id', $search);
                    }
                });
            }

            $movedCount = $query->update(['category_id' => $targetCategory->id]);
        } else {
            $movedCount = Service::whereIn('id', $validated['service_ids'])
                ->update(['category_id' => $targetCategory->id]);
        }

        \Illuminate\Support\Facades\Cache::store('file')->flush();

        $catLabel = ($targetCategory->platform?->name ? $targetCategory->platform->name . ' — ' : '') . $targetCategory->name;
        $msg = $createdNewCategory
            ? "Đã tạo danh mục \"{$catLabel}\" và chuyển {$movedCount} dịch vụ vào danh mục này!"
            : "Đã chuyển {$movedCount} dịch vụ vào danh mục \"{$catLabel}\"!";

        return response()->json([
            'status' => 'success',
            'message' => $msg,
            'moved_count' => $movedCount,
            'created_new_category' => $createdNewCategory,
            'category' => [
                'id' => $targetCategory->id,
                'name' => $targetCategory->name,
                'platform_id' => $targetCategory->platform_id,
                'platform_name' => $targetCategory->platform?->name,
            ],
        ]);
    }
    /**
     * Bulk update description for services
     */
    public function bulkUpdateDesc(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền sửa mô tả hàng loạt.'], 403);
        }
        $request->validate([
            'service_ids' => 'required|array|min:1',
            'service_ids.*' => 'required|integer|exists:services,id',
            'desc' => 'required|string',
        ], [
            'service_ids.required' => 'Vui lòng chọn ít nhất một dịch vụ',
            'service_ids.array' => 'Dữ liệu không hợp lệ',
            'service_ids.min' => 'Vui lòng chọn ít nhất một dịch vụ',
            'service_ids.*.exists' => 'Một hoặc nhiều dịch vụ không tồn tại',
            'desc.required' => 'Vui lòng nhập mô tả',
            'desc.string' => 'Mô tả không hợp lệ',
        ]);

        $serviceIds = $request->input('service_ids');
        $desc = $request->input('desc');

        // Sanitize description to prevent XSS
        $sanitizedDesc = HtmlSanitizer::sanitizeForDisplay($desc);
        $updatedCount = Service::whereIn('id', $serviceIds)->update(['desc' => $sanitizedDesc]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => "Đã cập nhật mô tả cho $updatedCount dịch vụ thành công!",
                'updated_count' => $updatedCount,
            ]);
        }

        return redirect()->route('admin.services.index')->with('success', "Đã cập nhật mô tả cho $updatedCount dịch vụ thành công!");
    }

    /**
     * Bulk update attributes for services
     */
    public function bulkUpdateAttributes(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền sửa thuộc tính hàng loạt.'], 403);
        }

        $scope = $request->input('scope', 'selected');
        $mode = $request->input('mode', 'replace');

        $rules = [
            'scope' => 'nullable|in:all,filtered,selected',
            'mode' => 'nullable|in:replace,append,clear',
            'attributes' => 'nullable|string|max:5000',
            'category_id' => 'nullable|integer',
            'search' => 'nullable|string|max:255',
        ];

        if ($scope === 'selected') {
            $rules['service_ids'] = 'required|string';
        }

        if ($mode !== 'clear') {
            $rules['attributes'] = 'required|string|max:5000';
        }

        $request->validate($rules, [
            'service_ids.required' => 'Vui lòng chọn ít nhất một dịch vụ',
            'attributes.required' => 'Vui lòng thêm ít nhất một thuộc tính',
            'attributes.string' => 'Thuộc tính không hợp lệ',
            'attributes.max' => 'Thuộc tính không được vượt quá 5000 ký tự',
        ]);

        $query = Service::query();

        if ($scope === 'selected') {
            $serviceIds = array_filter(array_map('trim', explode(',', $request->input('service_ids', ''))));
            if (empty($serviceIds)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Vui lòng chọn ít nhất một dịch vụ',
                ], 422);
            }
            $query->whereIn('id', $serviceIds);
        } elseif ($scope === 'filtered') {
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->integer('category_id'));
            }
            if ($request->filled('search')) {
                $search = $request->string('search')->toString();
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('service_id', 'like', "%{$search}%")
                        ->orWhere('custom_id', 'like', "%{$search}%");
                    if (is_numeric($search)) {
                        $q->orWhere('id', $search);
                    }
                });
            }
        }
        // If $scope === 'all', $query encompasses all services

        if ($mode === 'clear') {
            $updatedCount = $query->update([
                'attributes' => null,
                'updated_at' => now(),
            ]);
        } elseif ($mode === 'append') {
            $newTags = json_decode($request->input('attributes', '[]'), true) ?: [];
            $updatedCount = 0;
            $query->chunk(200, function ($services) use ($newTags, &$updatedCount) {
                foreach ($services as $service) {
                    $existing = is_string($service->attributes) ? json_decode($service->attributes, true) : (is_array($service->attributes) ? $service->attributes : []);
                    $existing = is_array($existing) ? $existing : [];
                    $existingNames = array_map(fn($t) => mb_strtolower(trim($t['name'] ?? '')), $existing);
                    foreach ($newTags as $nt) {
                        $name = mb_strtolower(trim($nt['name'] ?? ''));
                        if ($name && !in_array($name, $existingNames, true)) {
                            $existing[] = $nt;
                            $existingNames[] = $name;
                        }
                    }
                    $service->attributes = json_encode($existing, JSON_UNESCAPED_UNICODE);
                    $service->save();
                    $updatedCount++;
                }
            });
        } else {
            // replace
            $attributes = trim($request->input('attributes', ''));
            $updatedCount = $query->update([
                'attributes' => $attributes ?: null,
                'updated_at' => now(),
            ]);
        }

        \Illuminate\Support\Facades\Cache::store('file')->flush();
        try {
            \Illuminate\Support\Facades\Cache::flush();
        } catch (\Throwable $e) {}

        $targetDesc = match ($scope) {
            'all' => 'toàn bộ',
            'filtered' => 'theo bộ lọc cho',
            default => 'cho',
        };

        $msg = "Đã cập nhật thuộc tính $targetDesc $updatedCount dịch vụ thành công!";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => $msg,
                'updated_count' => $updatedCount,
            ]);
        }

        return redirect()->route('admin.services.index')->with('success', $msg);
    }

    /**
     * Update attributes for a single service (e.g. remove one tag).
     */
    public function updateAttributes(Request $request, Service $service)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền sửa thuộc tính.'], 403);
        }
        $request->validate([
            'attributes' => 'required|string|max:5000',
        ], [
            'attributes.required' => 'Thuộc tính không được để trống',
            'attributes.max' => 'Thuộc tính không được vượt quá 5000 ký tự',
        ]);
        $service->attributes = trim($request->input('attributes'));
        $service->save();
        return response()->json([
            'status' => 'success',
            'message' => 'Đã cập nhật thuộc tính.',
        ]);
    }

    /**
     * Upload image for tag icon (PNG, JPG, GIF). Lưu vào public/uploads/tag-icons, trả về URL tuyệt đối.
     */
    public function uploadTagIcon(Request $request)
    {
        if (Site::getCurrentSite()?->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Site con không có quyền upload.'], 403);
        }
        $request->validate([
            'icon' => 'required|image|mimes:png,jpg,jpeg,gif|max:512',
        ], [
            'icon.required' => 'Vui lòng chọn ảnh',
            'icon.image' => 'File phải là ảnh (PNG, JPG, GIF)',
            'icon.mimes' => 'Chỉ chấp nhận PNG, JPG, GIF',
            'icon.max' => 'Ảnh tối đa 512KB',
        ]);
        $file = $request->file('icon');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
            return response()->json(['status' => 'error', 'message' => 'Định dạng ảnh không hợp lệ.'], 422);
        }
        $filename = \Illuminate\Support\Str::random(40) . '.' . $ext;
        $dir = public_path('uploads/tag-icons');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $filename);
        $url = asset('uploads/tag-icons/' . $filename);
        return response()->json([
            'status' => 'success',
            'url' => $url,
        ]);
    }

    /**
     * Đồng bộ dịch vụ từ site mẹ dành cho site con (Thủ công)
     */
    public function syncFromMotherSiteManual(Request $request)
    {
        $site = Site::getCurrentSite();
        if (!$site || !$site->isChildSite()) {
            return redirect()->back()->with('error', 'Chức năng này chỉ dành cho Website Con.');
        }

        $mainSiteDomain = env('MAIN_SITE');
        $apiKey = $site->mother_api_key;

        if (!$mainSiteDomain || !$apiKey) {
            return redirect()->back()->with('error', 'Chưa cấu hình thông tin Website Mẹ hoặc API key.');
        }

        // Chuẩn hóa URL API
        $apiUrl = $mainSiteDomain;
        if (!str_starts_with($apiUrl, 'http')) {
            $apiUrl = 'https://' . $apiUrl;
        }
        $apiUrl = rtrim($apiUrl, '/') . '/api/v2';

        try {
            // 1. Tạo Provider là Site Mẹ
            $provider = Provider::updateOrCreate([
                'domain' => $mainSiteDomain
            ], [
                'name' => 'Hệ thống mẹ (' . $mainSiteDomain . ')',
                'api_key' => $apiKey,
                'currency' => 'VND',
                'exchange_rate' => 1,
                'is_active' => true,
            ]);

            // 2. Gọi API lấy danh sách dịch vụ
            $response = Http::get($apiUrl, [
                'key' => $apiKey,
                'action' => 'services'
            ]);

            if (!$response->successful()) {
                return redirect()->back()->with('error', 'Không thể kết nối API Website Mẹ.');
            }

            $services = $response->json();
            if (!is_array($services)) {
                return redirect()->back()->with('error', 'Dữ liệu API Website Mẹ không hợp lệ.');
            }

            $synced = 0;
            foreach ($services as $s) {
                // Tìm hoặc tạo Platform
                $platform = Platform::firstOrCreate([
                    'name' => $s['platform'] ?? 'Other'
                ], [
                    'is_active' => true,
                    'order' => 0
                ]);

                // Tìm hoặc tạo Category
                $category = Category::firstOrCreate([
                    'name' => $s['category'] ?? 'General',
                    'platform_id' => $platform->id
                ], [
                    'is_active' => true,
                    'order' => 0
                ]);

                // Chuyển đổi rate sang VND
                $rateVnd = floatval($s['rate'] ?? 0);
                
                // Nếu site mẹ trả về giá không phải VND, mới cần nhân tỉ giá
                // API site mẹ thường trả về giá theo setting của họ, mặc định là VND
                // Ở đây ta giả định site mẹ trả về VND, nếu sau này cần linh hoạt hơn có thể check field currency từ API
                if (($s['currency'] ?? 'VND') !== 'VND') {
                    $usdRate = $site->usd_exchange_rate ?: 25000;
                    $rateVnd = $rateVnd * $usdRate;
                }

                // Nếu site mẹ dùng giá per_1, nhân 1000
                if (($s['pricing_type'] ?? 'per_1000') === 'per_1') {
                    $rateVnd = $rateVnd * 1000;
                }

                $rateVnd = round($rateVnd);

                // Tạo/Cập nhật Service
                Service::updateOrCreate([
                    'service_id' => $s['service'], // ID dịch vụ trên site mẹ
                    'provider_id' => $provider->id
                ], [
                    'category_id' => $category->id,
                    'name' => $s['name'],
                    'icon' => !empty($s['icon']) ? $s['icon'] : $platform->icon,
                    'desc' => $s['desc'] ?? '',
                    'type' => $s['type'] ?? 'Default',
                    'rate' => $rateVnd,
                    'min' => $s['min'] ?? 10,
                    'max' => $s['max'] ?? 1000000,
                    'refill' => $s['refill'] ?? false,
                    'cancel' => $s['cancel'] ?? false,
                    'dripfeed' => $s['dripfeed'] ?? false,
                    'is_active' => true,
                ]);
                $synced++;
            }

            // Cleanup: Xóa dịch vụ trên site con nếu không còn trên site mẹ
            $motherServiceIds = collect($services)->pluck('service')->toArray();
            Service::where('provider_id', $provider->id)
                ->whereNotIn('service_id', $motherServiceIds)
                ->delete();

            return redirect()->route('admin.services.index')->with('success', "Đã đồng bộ và dọn dẹp thành công $synced dịch vụ từ Website Mẹ.");

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Lỗi đồng bộ dịch vụ site con: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Lỗi: ' . $e->getMessage());
        }
    }
    /**
     * Đồng bộ dịch vụ từ Site Mẹ (Dành cho Child Panel)
     */
    public function syncFromMotherSite()
    {
        $site = Site::getCurrentSite();
        if (!$site || !$site->isChildSite()) {
            return response()->json(['status' => 'error', 'message' => 'Chức năng này chỉ dành cho Site con.'], 403);
        }

        $mainSite = Site::getMainSite();
        if (!$mainSite) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy cấu hình Site Mẹ.'], 500);
        }

        $motherUrl = (app()->environment('local') ? 'http://' : 'https://') . $mainSite->domain;
        $syncUrl = $motherUrl . '/CronJobs/SyncChildPanelServices';

        try {
            $response = Http::timeout(60)->get($syncUrl, [
                'secret' => $mainSite->cron_job_secret,
                'domain' => $site->domain
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if ($data['status'] === 'success' || $data['status'] === 'partial') {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Đồng bộ từ Site Mẹ thành công!'
                    ]);
                }
                return response()->json(['status' => 'error', 'message' => $data['message'] ?? 'Đồng bộ thất bại.']);
            }

            return response()->json(['status' => 'error', 'message' => 'Kết nối tới Site Mẹ thất bại (Mã lỗi: ' . $response->status() . ')']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('SyncFromMother error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Lỗi kết nối: ' . $e->getMessage()]);
        }
    }
}
