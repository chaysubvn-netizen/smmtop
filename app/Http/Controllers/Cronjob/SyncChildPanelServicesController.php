<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\ChildPanel;
use App\Models\Platform;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceLevelPrice;
use App\Models\ServiceUpdateLog;
use App\Models\ProductCategory;
use App\Models\Product;
use App\Models\Provider;
use App\Models\UserLevel;
use App\Models\LevelPriceDefault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class SyncChildPanelServicesController extends Controller
{
    /** Cron chạy trên site mẹ: đồng bộ dịch vụ/danh mục sang tất cả site con. */
    public function sync(Request $request)
    {
        $site = Site::getCurrentSite();
        if (!$site || !$site->main_site) {
            return response()->json(['status' => 'error', 'message' => 'Chức năng này chỉ dành cho Site Mẹ.'], 403);
        }

        $mainSiteId = $site->id;
        $targetDomain = $request->get('domain');

        $query = ChildPanel::withoutGlobalScope('site')
            ->with('user')
            ->where('status', 'active')
            ->whereNotNull('created_site_id');

        if ($targetDomain) {
            $query->where('domain', $targetDomain);
        }

        $childPanels = $query->get();

        if ($childPanels->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => $targetDomain ? "Không tìm thấy Child Panel active có domain: {$targetDomain}" : 'Không có child panel nào đang active.',
                'synced_sites' => 0,
            ], 404);
        }

        $globalSyncResult = $this->syncGlobalData();

        // Data nguồn luôn từ MAIN SITE — tất cả site con đều nhận cùng catalog dịch vụ
        $motherData = $this->getMotherSiteData($mainSiteId);

        $results = [];
        $totalErrors = 0;

        foreach ($childPanels as $panel) {
            $childSiteId = $panel->created_site_id;

            try {
                DB::beginTransaction();

                // Xác định parent site trực tiếp:
                // - panel.site_id = site tạo ra panel này
                //   + nếu là main site → site con của main (child)
                //   + nếu là child site → site cháu (grandchild), cha trực tiếp là child site đó
                // Provider của site được set là parent trực tiếp (để order đẩy đúng chain)
                $parentSiteId = $panel->site_id ?? $mainSiteId;
                $parentSite = Site::find($parentSiteId) ?? $site;
                $parentDomain = $parentSite->domain;

                $syncResult = $this->syncToChildSite(
                    $childSiteId,
                    $mainSiteId,
                    $motherData,
                    $panel->user?->level ?? 'Bronze',
                    $parentDomain   // Provider của site này = site cha trực tiếp
                );

                DB::commit();

                $results[] = array_merge([
                    'domain' => $panel->domain,
                    'site_id' => $childSiteId,
                    'parent' => $parentDomain,
                    'status' => 'success',
                ], $syncResult);

            } catch (\Exception $e) {
                DB::rollBack();
                $totalErrors++;
                $results[] = [
                    'domain' => $panel->domain,
                    'site_id' => $childSiteId,
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'status' => $totalErrors === 0 ? 'success' : 'partial',
            'message' => 'Đồng bộ hoàn tất cho ' . count($results) . ' site con/cháu/chắt.',
            'synced_sites' => count($results) - $totalErrors,
            'errors' => $totalErrors,
            'global_sync' => $globalSyncResult,
            'details' => $results,
        ]);
    }

    private function syncGlobalData()
    {
        UserLevel::ensureDefaultLevels();
        return [
            'user_levels' => UserLevel::count(),
            'level_price_defaults' => LevelPriceDefault::count()
        ];
    }

    private function getMotherSiteData($mainSiteId)
    {
        $mainSite = Site::find($mainSiteId);
        $platforms = Platform::withoutGlobalScope('site')->where('site_id', $mainSiteId)->where('is_active', true)->get();
        $categories = Category::withoutGlobalScope('site')->where('site_id', $mainSiteId)->where('is_active', true)->get();
        $services = Service::withoutGlobalScope('site')
            ->with('provider')
            ->where('site_id', $mainSiteId)
            ->where('is_active', true)
            ->get();

        $serviceIds = $services->pluck('id')->toArray();
        $levelPrices = ServiceLevelPrice::whereIn('service_id', $serviceIds)->get()->groupBy('service_id');

        $productCategories = ProductCategory::withoutGlobalScope('site')->where('site_id', $mainSiteId)->where('is_active', true)->get();
        $products = Product::withoutGlobalScope('site')->where('site_id', $mainSiteId)->where('is_active', true)->get();

        return [
            'mainDomain' => $this->normalizeDomain($mainSite->domain ?? ''),
            'platforms' => $platforms,
            'categories' => $categories,
            'services' => $services,
            'levelPrices' => $levelPrices,
            'productCategories' => $productCategories,
            'products' => $products
        ];
    }

    private function syncToChildSite($childSiteId, $mainSiteId, $motherData, $userLevel, $parentDomain = null)
    {
        // Provider domain = parent trực tiếp của site này
        // grandchild → dùng domain của child site làm provider
        // child → dùng domain của main site
        $providerDomain = $parentDomain ?? $motherData['mainDomain'];

        // Khởi tạo/Cập nhật Provider cho Site con
        $motherProviderId = $this->ensureMotherProvider($childSiteId, $providerDomain);

        $platformStats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $categoryStats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $serviceStats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $levelPriceStats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $productCategoryStats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $productStats = ['added' => 0, 'updated' => 0, 'deleted' => 0];

        $platformMap = $this->syncPlatforms($childSiteId, $motherData['platforms'], $platformStats, $motherData['mainDomain']);
        $categoryMap = $this->syncCategories($childSiteId, $mainSiteId, $motherCategories = $motherData['categories'], $platformMap, $categoryStats);

        $serviceIdMap = $this->syncServices(
            $childSiteId,
            $motherData['services'],
            $motherData['categories'],
            $categoryMap,
            $motherData['levelPrices'],
            $userLevel,
            $serviceStats,
            $motherProviderId,
            $motherData['mainDomain']
        );

        // $levelPriceStats = $this->syncServiceLevelPrices($motherData['services'], $serviceIdMap, $motherData['levelPrices']);

        $productCategoryMap = $this->syncProductCategories($childSiteId, $motherData['productCategories'], $motherData['mainDomain'], $productCategoryStats);
        $this->syncProducts($childSiteId, $motherData['products'], $productCategoryMap, $motherData['mainDomain'], $productStats);

        return [
            'platforms' => $platformStats,
            'categories' => $categoryStats,
            'services' => $serviceStats,
            'level_prices' => $levelPriceStats,
            'product_categories' => $productCategoryStats,
            'products' => $productStats,
        ];
    }

    private function syncPlatforms($childSiteId, $motherPlatforms, &$stats, $mainDomain)
    {
        $stats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $platformMap = [];
        $childPlatforms = Platform::withoutGlobalScope('site')->where('site_id', $childSiteId)->get()->keyBy('name');

        foreach ($motherPlatforms as $mp) {
            $icon = $mp->icon;
            if ($icon && !str_starts_with($icon, 'http')) {
                $icon = 'https://' . $mainDomain . '/' . ltrim($icon, '/');
            }
            $data = ['icon' => $icon, 'is_active' => $mp->is_active, 'order' => $mp->order];
            if ($childPlatforms->has($mp->name)) {
                $childPlatform = $childPlatforms[$mp->name];
                $childPlatform->update($data);
                $stats['updated']++;
            } else {
                $childPlatform = Platform::withoutGlobalScope('site')->create(array_merge($data, ['site_id' => $childSiteId, 'name' => $mp->name]));
                $stats['added']++;
            }
            $platformMap[$mp->id] = $childPlatform->id;
        }

        $motherNames = $motherPlatforms->pluck('name')->toArray();
        $toDelete = Platform::withoutGlobalScope('site')->where('site_id', $childSiteId)->whereNotIn('name', $motherNames)->get();

        foreach ($toDelete as $p) {
            $this->cascadeDeletePlatform($childSiteId, $p);
            $stats['deleted']++;
        }

        return $platformMap;
    }

    private function cascadeDeletePlatform($childSiteId, $platform)
    {
        $catIds = Category::withoutGlobalScope('site')->where('site_id', $childSiteId)->where('platform_id', $platform->id)->pluck('id');
        if ($catIds->isNotEmpty()) {
            $svcIds = Service::withoutGlobalScope('site')->where('site_id', $childSiteId)->whereIn('category_id', $catIds)->pluck('id');
            if ($svcIds->isNotEmpty()) {
                ServiceLevelPrice::whereIn('service_id', $svcIds)->delete();
                Service::withoutGlobalScope('site')->whereIn('id', $svcIds)->delete();
            }
            Category::withoutGlobalScope('site')->whereIn('id', $catIds)->delete();
        }
        $platform->delete();
    }

    private function syncCategories($childSiteId, $mainSiteId, $motherCategories, $platformMap, &$stats)
    {
        $stats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $categoryMap = [];
        $allPlatforms = Platform::withoutGlobalScope('site')->whereIn('site_id', [$mainSiteId, $childSiteId])->get()->keyBy('id');
        $childCategories = Category::withoutGlobalScope('site')->where('site_id', $childSiteId)->get();

        $childCatIndex = [];
        foreach ($childCategories as $cc) {
            $key = ($allPlatforms->get($cc->platform_id)?->name ?? '') . '|' . $cc->name;
            $childCatIndex[$key] = $cc;
        }

        foreach ($motherCategories as $mc) {
            $key = ($allPlatforms->get($mc->platform_id)?->name ?? '') . '|' . $mc->name;
            $childPlatformId = $platformMap[$mc->platform_id] ?? null;
            if (!$childPlatformId)
                continue;

            $data = ['platform_id' => $childPlatformId, 'api_category_name' => $mc->api_category_name, 'is_active' => $mc->is_active, 'order' => $mc->order];
            if (isset($childCatIndex[$key])) {
                $childCatIndex[$key]->update($data);
                $categoryMap[$mc->id] = $childCatIndex[$key]->id;
                $stats['updated']++;
            } else {
                $newCat = Category::withoutGlobalScope('site')->create(array_merge($data, ['site_id' => $childSiteId, 'name' => $mc->name]));
                $categoryMap[$mc->id] = $newCat->id;
                $stats['added']++;
            }
        }

        $validKeys = [];
        foreach ($motherCategories as $mc) {
            $validKeys[] = ($allPlatforms->get($mc->platform_id)?->name ?? '') . '|' . $mc->name;
        }

        foreach ($childCatIndex as $key => $cc) {
            if (!in_array($key, $validKeys)) {
                $this->cascadeDeleteCategory($childSiteId, $cc);
                $stats['deleted']++;
            }
        }

        return $categoryMap;
    }

    private function cascadeDeleteCategory($childSiteId, $category)
    {
        $svcIds = Service::withoutGlobalScope('site')->where('site_id', $childSiteId)->where('category_id', $category->id)->pluck('id');
        if ($svcIds->isNotEmpty()) {
            ServiceLevelPrice::whereIn('service_id', $svcIds)->delete();
            Service::withoutGlobalScope('site')->whereIn('id', $svcIds)->delete();
        }
        $category->delete();
    }

    private function syncServices($childSiteId, $motherServices, $motherCategories, $categoryMap, $motherLevelPrices, $userLevel, &$stats, $motherProviderId, $mainDomain)
    {
        $stats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $serviceIdMap = [];
        $levelDefaults = LevelPriceDefault::getActiveDefaults();
        $defaultIncrease = isset($levelDefaults[$userLevel]) ? $levelDefaults[$userLevel]->price_increase_percent : 0;

        $childCatNames = Category::withoutGlobalScope('site')->where('site_id', $childSiteId)->get()->keyBy('id');
        $childServices = Service::withoutGlobalScope('site')
            ->where('site_id', $childSiteId)
            ->where('provider_id', $motherProviderId)
            ->get();
        $motherCatNames = $motherCategories->pluck('name', 'id');

        $childSvcIndex = [];
        foreach ($childServices as $cs) {
            $key = ($childCatNames->get($cs->category_id)?->name ?? '') . '|' . $cs->service_id;
            $childSvcIndex[$key] = $cs;
        }

        $validKeys = [];
        foreach ($motherServices as $ms) {
            $childCatId = $categoryMap[$ms->category_id] ?? null;
            if (!$childCatId)
                continue;

            // Key dựa trên ID nội bộ của site mẹ
            $key = ($motherCatNames->get($ms->category_id) ?? '') . '|' . $ms->id;
            $validKeys[] = $key;

            // Skip manual services from mother site
            if ($ms->provider && $ms->provider->domain === 'manual') {
                continue;
            }

            $specificPrice = $motherLevelPrices->get($ms->id, collect())->where('level', $userLevel)->first();
            $increase = $specificPrice ? $specificPrice->price_increase_percent : $defaultIncrease;
            $childRate = round($ms->rate * (1 + ($increase / 100)));

            // Safety check: if mother rate is > 0 but child rate is 0 (due to rounding or negative increase)
            // ensure it's at least 1 (or keep it as 0 only if mother rate is 0)
            if ($ms->rate > 0 && $childRate <= 0) {
                $childRate = $ms->rate; // Fallback to cost
            }

            $data = [
                'category_id' => $childCatId,
                'name' => $ms->name,
                'api_service_name' => $ms->api_service_name,
                'desc' => $this->fixImageLinks($ms->desc, $mainDomain),
                'attributes' => $ms->attributes,
                'type' => $ms->type,
                'rate' => $childRate,
                'min' => $ms->min,
                'max' => $ms->max,
                'refill' => $ms->refill,
                'cancel' => $ms->cancel,
                'dripfeed' => $ms->dripfeed,
                'is_active' => $ms->is_active,
                'provider_id' => $motherProviderId,
                'service_id' => $ms->id, // Quan trọng: service_id của con = id nội bộ của mẹ
            ];

            if (isset($childSvcIndex[$key])) {
                $cs = $childSvcIndex[$key];
                if (!$cs->is_active)
                    continue; // User requested: only update active services

                // Track changes for logging
                $oldData = [
                    'service_id' => $cs->service_id,
                    'name' => $cs->name,
                    'api_service_name' => $cs->api_service_name,
                    'desc' => $cs->desc,
                    'rate' => (int) $cs->rate,
                    'min' => (int) $cs->min,
                    'max' => (string) $cs->max,
                    'type' => $cs->type,
                    'refill' => (bool) $cs->refill,
                    'cancel' => (bool) $cs->cancel,
                    'dripfeed' => (bool) $cs->dripfeed,
                ];

                $cs->update($data);

                // Compare and log if changed
                $this->logServiceChangeIfAny($childSiteId, $cs, $oldData, $data);

                $serviceIdMap[$ms->id] = $cs->id;
                $stats['updated']++;
            } else {
                // DON'T create new services if they are already inactive on mother site
                // This keeps child panel catalogs clean
                if (!$ms->is_active)
                    continue;

                $newSvc = Service::withoutGlobalScope('site')->create(array_merge($data, ['site_id' => $childSiteId]));

                // Log added service
                ServiceUpdateLog::create([
                    'site_id' => $childSiteId,
                    'provider_id' => $motherProviderId,
                    'category_id' => $childCatId,
                    'service_id' => $newSvc->id,
                    'action' => 'added',
                    'old_data' => null,
                    'new_data' => [
                        'service_id' => $ms->id,
                        'name' => $ms->name,
                        'api_service_name' => $ms->api_service_name,
                        'desc' => $ms->desc,
                        'rate' => $childRate,
                        'min' => $ms->min,
                        'max' => $ms->max,
                        'type' => $ms->type,
                        'refill' => $ms->refill,
                        'cancel' => $ms->cancel,
                        'dripfeed' => $ms->dripfeed,
                    ],
                ]);

                $serviceIdMap[$ms->id] = $newSvc->id;
                $stats['added']++;
            }
        }

        foreach ($childSvcIndex as $key => $cs) {
            if (!in_array($key, $validKeys)) {
                // Log deleted service
                ServiceUpdateLog::create([
                    'site_id' => $childSiteId,
                    'provider_id' => $cs->provider_id,
                    'category_id' => $cs->category_id,
                    'service_id' => $cs->id,
                    'action' => 'deleted',
                    'old_data' => [
                        'service_id' => $cs->service_id,
                        'name' => $cs->name,
                        'api_service_name' => $cs->api_service_name,
                        'desc' => $cs->desc,
                        'rate' => (int) $cs->rate,
                        'min' => (int) $cs->min,
                        'max' => (string) $cs->max,
                        'type' => $cs->type,
                        'refill' => (bool) $cs->refill,
                        'cancel' => (bool) $cs->cancel,
                        'dripfeed' => (bool) $cs->dripfeed,
                    ],
                    'new_data' => null,
                ]);

                ServiceLevelPrice::where('service_id', $cs->id)->delete();
                $cs->delete();
                $stats['deleted']++;
            }
        }

        return $serviceIdMap;
    }

    private function syncServiceLevelPrices($motherServices, $serviceIdMap, $motherLevelPrices)
    {
        $stats = ['synced' => 0, 'deleted' => 0];
        foreach ($motherServices as $ms) {
            $childSvcId = $serviceIdMap[$ms->id] ?? null;
            if (!$childSvcId)
                continue;

            $motherPrices = $motherLevelPrices->get($ms->id, collect());
            if ($motherPrices->isEmpty()) {
                $stats['deleted'] += ServiceLevelPrice::where('service_id', $childSvcId)->delete();
                continue;
            }

            ServiceLevelPrice::where('service_id', $childSvcId)->delete();
            foreach ($motherPrices as $mlp) {
                ServiceLevelPrice::create(['service_id' => $childSvcId, 'level' => $mlp->level, 'price_increase_percent' => $mlp->price_increase_percent]);
                $stats['synced']++;
            }
        }
        return $stats;
    }

    /**
     * Log service update if any meaningful fields changed.
     */
    private function logServiceChangeIfAny($childSiteId, $service, $oldData, $newData)
    {
        $changeTypes = [];

        // Price
        if ($oldData['rate'] != $newData['rate']) {
            $changeTypes[] = $newData['rate'] > $oldData['rate'] ? 'price_increased' : 'price_decreased';
        }

        // Min
        if ($oldData['min'] != $newData['min']) {
            $changeTypes[] = 'min_changed';
        }

        // Max
        if ($oldData['max'] !== (string) $newData['max']) {
            $changeTypes[] = 'max_changed';
        }

        // Name
        if (isset($newData['name']) && $oldData['name'] !== $newData['name']) {
            $changeTypes[] = 'name_changed';
        }

        // API Name
        if (isset($newData['api_service_name']) && $oldData['api_service_name'] !== $newData['api_service_name']) {
            $changeTypes[] = 'api_service_name_changed';
        }

        // Desc
        $oldDesc = $oldData['desc'] !== null ? trim($oldData['desc']) : null;
        $newDesc = isset($newData['desc']) ? trim($newData['desc']) : null;
        if ($oldDesc !== $newDesc) {
            $changeTypes[] = 'desc_changed';
        }

        // Features
        if ((bool) ($oldData['refill'] ?? false) !== (bool) ($newData['refill'] ?? false))
            $changeTypes[] = 'refill_changed';
        if ((bool) ($oldData['cancel'] ?? false) !== (bool) ($newData['cancel'] ?? false))
            $changeTypes[] = 'cancel_changed';
        if ((bool) ($oldData['dripfeed'] ?? false) !== (bool) ($newData['dripfeed'] ?? false))
            $changeTypes[] = 'dripfeed_changed';

        if (!empty($changeTypes)) {
            ServiceUpdateLog::create([
                'site_id' => $childSiteId,
                'provider_id' => $service->provider_id,
                'category_id' => $service->category_id,
                'service_id' => $service->id,
                'action' => 'updated',
                'old_data' => array_merge($oldData, ['change_types' => $changeTypes]),
                'new_data' => [
                    'service_id' => $service->service_id,
                    'name' => $service->name,
                    'api_service_name' => $service->api_service_name,
                    'desc' => $service->desc,
                    'rate' => (int) $service->rate,
                    'min' => (int) $service->min,
                    'max' => (string) $service->max,
                    'type' => $service->type,
                    'refill' => (bool) $service->refill,
                    'cancel' => (bool) $service->cancel,
                    'dripfeed' => (bool) $service->dripfeed,
                ],
            ]);
        }
    }

    private function syncProductCategories($childSiteId, $motherCategories, $mainDomain, &$stats)
    {
        $stats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $categoryMap = [];
        $childCategories = ProductCategory::withoutGlobalScope('site')->where('site_id', $childSiteId)->get()->keyBy('name');

        foreach ($motherCategories as $mc) {
            $icon = $mc->icon;
            if ($icon && !str_starts_with($icon, 'http')) {
                $icon = 'https://' . $mainDomain . '/' . ltrim($icon, '/');
            }

            $data = [
                'slug' => $mc->slug,
                'description' => $this->fixImageLinks($mc->description, $mainDomain),
                'icon' => $icon,
                'is_active' => $mc->is_active,
                'order' => $mc->order
            ];

            if ($childCategories->has($mc->name)) {
                $childCategory = $childCategories[$mc->name];

                $oldData = [
                    'name' => $childCategory->name,
                    'slug' => $childCategory->slug,
                    'description' => $childCategory->description,
                    'icon' => $childCategory->icon,
                    'is_active' => $childCategory->is_active,
                    'order' => $childCategory->order,
                ];

                $childCategory->update($data);
                $this->logProductCategoryChangeIfAny($childSiteId, $childCategory, $oldData, $data);
                $stats['updated']++;
            } else {
                $childCategory = ProductCategory::withoutGlobalScope('site')->create(array_merge($data, ['site_id' => $childSiteId, 'name' => $mc->name]));

                ServiceUpdateLog::create([
                    'site_id' => $childSiteId,
                    'log_type' => 'product_category',
                    'product_category_id' => $childCategory->id,
                    'action' => 'added',
                    'new_data' => [
                        'name' => $childCategory->name,
                        'slug' => $childCategory->slug,
                        'description' => $childCategory->description,
                        'icon' => $childCategory->icon,
                        'is_active' => $childCategory->is_active,
                        'order' => $childCategory->order,
                    ],
                ]);

                $stats['added']++;
            }
            $categoryMap[$mc->id] = $childCategory->id;
        }

        $motherNames = $motherCategories->pluck('name')->toArray();
        ProductCategory::withoutGlobalScope('site')->where('site_id', $childSiteId)
            ->whereNotIn('name', $motherNames)->get()
            ->each(function ($c) use (&$stats, $childSiteId) {
                ServiceUpdateLog::create([
                    'site_id' => $childSiteId,
                    'log_type' => 'product_category',
                    'product_category_id' => $c->id,
                    'action' => 'deleted',
                    'old_data' => [
                        'name' => $c->name,
                    ],
                ]);
                $c->delete();
                $stats['deleted']++;
            });

        return $categoryMap;
    }

    private function syncProducts($childSiteId, $motherProducts, $productCategoryMap, $mainDomain, &$stats)
    {
        $stats = ['added' => 0, 'updated' => 0, 'deleted' => 0];
        $childProducts = Product::withoutGlobalScope('site')->where('site_id', $childSiteId)->get()->keyBy('name');

        foreach ($motherProducts as $mp) {
            $childCatId = $productCategoryMap[$mp->product_category_id] ?? null;
            if (!$childCatId)
                continue;

            $image = $mp->image;
            if ($image && !str_starts_with($image, 'http')) {
                $image = 'https://' . $mainDomain . '/' . ltrim($image, '/');
            }

            $data = [
                'product_category_id' => $childCatId,
                'slug' => $mp->slug,
                'description' => $this->fixImageLinks($mp->description, $mainDomain),
                'content' => $this->fixImageLinks($mp->content, $mainDomain),
                'image' => $image,
                'price' => $mp->sale_price ?? $mp->price,
                'sale_price' => null, // Reset sale_price on child site so they can set their own if needed
                'sku' => $mp->id, // Use Mother Product ID as SKU for reference when buying via API
                'attributes' => $mp->attributes,
                'is_active' => $mp->is_active,
                'is_featured' => $mp->is_featured,
                'order' => $mp->order,
                'delivery_type' => $mp->delivery_type,
            ];

            if ($childProducts->has($mp->name)) {
                $childProduct = $childProducts[$mp->name];

                $oldData = [
                    'product_category_id' => $childProduct->product_category_id,
                    'name' => $childProduct->name,
                    'slug' => $childProduct->slug,
                    'description' => $childProduct->description,
                    'image' => $childProduct->image,
                    'price' => $childProduct->price,
                    'sale_price' => $childProduct->sale_price,
                    'sku' => $childProduct->sku,
                    'is_active' => $childProduct->is_active,
                    'delivery_type' => $childProduct->delivery_type,
                ];

                $childProduct->update($data);
                $this->logProductChangeIfAny($childSiteId, $childProduct, $oldData, $data);
                $stats['updated']++;
            } else {
                $newProduct = Product::withoutGlobalScope('site')->create(array_merge($data, ['site_id' => $childSiteId, 'name' => $mp->name]));

                ServiceUpdateLog::create([
                    'site_id' => $childSiteId,
                    'log_type' => 'product',
                    'product_category_id' => $newProduct->product_category_id,
                    'product_id' => $newProduct->id,
                    'action' => 'added',
                    'new_data' => [
                        'name' => $newProduct->name,
                        'price' => $newProduct->price,
                        'sale_price' => $newProduct->sale_price,
                    ],
                ]);

                $stats['added']++;
            }
        }

        $motherNames = $motherProducts->pluck('name')->toArray();
        Product::withoutGlobalScope('site')->where('site_id', $childSiteId)
            ->whereNotIn('name', $motherNames)->get()
            ->each(function ($p) use (&$stats, $childSiteId) {
                ServiceUpdateLog::create([
                    'site_id' => $childSiteId,
                    'log_type' => 'product',
                    'product_category_id' => $p->product_category_id,
                    'product_id' => $p->id,
                    'action' => 'deleted',
                    'old_data' => [
                        'name' => $p->name,
                    ],
                ]);
                $p->delete();
                $stats['deleted']++;
            });
    }

    private function logProductCategoryChangeIfAny($childSiteId, $category, $oldData, $newData)
    {
        $changeTypes = [];

        if (trim($oldData['name']) !== trim($category->name))
            $changeTypes[] = 'name_changed';
        if (trim($oldData['description'] ?? '') !== trim($newData['description'] ?? ''))
            $changeTypes[] = 'desc_changed';
        if ($oldData['icon'] !== $newData['icon'])
            $changeTypes[] = 'icon_changed';
        if ((bool) $oldData['is_active'] !== (bool) $newData['is_active'])
            $changeTypes[] = 'status_changed';

        if (!empty($changeTypes)) {
            ServiceUpdateLog::create([
                'site_id' => $childSiteId,
                'log_type' => 'product_category',
                'product_category_id' => $category->id,
                'action' => 'updated',
                'old_data' => array_merge($oldData, ['change_types' => $changeTypes]),
                'new_data' => [
                    'name' => $category->name,
                    'description' => $category->description,
                    'icon' => $category->icon,
                    'is_active' => $category->is_active,
                ],
            ]);
        }
    }

    private function logProductChangeIfAny($childSiteId, $product, $oldData, $newData)
    {
        $changeTypes = [];

        if (trim($oldData['name']) !== trim($product->name))
            $changeTypes[] = 'name_changed';
        if (trim($oldData['description'] ?? '') !== trim($newData['description'] ?? ''))
            $changeTypes[] = 'desc_changed';
        if ($oldData['image'] !== $newData['image'])
            $changeTypes[] = 'image_changed';

        $oldPrice = (float) ($oldData['price'] ?? 0);
        $newPrice = (float) ($newData['price'] ?? 0);
        if ($oldPrice < $newPrice)
            $changeTypes[] = 'price_increased';
        elseif ($oldPrice > $newPrice)
            $changeTypes[] = 'price_decreased';

        $oldSalePrice = (float) ($oldData['sale_price'] ?? 0);
        $newSalePrice = (float) ($newData['sale_price'] ?? 0);
        if ($oldSalePrice != $newSalePrice)
            $changeTypes[] = 'sale_price_changed';

        if ((bool) $oldData['is_active'] !== (bool) $newData['is_active'])
            $changeTypes[] = 'status_changed';
        if ($oldData['delivery_type'] !== $newData['delivery_type'])
            $changeTypes[] = 'delivery_type_changed';

        if (!empty($changeTypes)) {
            ServiceUpdateLog::create([
                'site_id' => $childSiteId,
                'log_type' => 'product',
                'product_category_id' => $product->product_category_id,
                'product_id' => $product->id,
                'action' => 'updated',
                'old_data' => array_merge($oldData, ['change_types' => $changeTypes]),
                'new_data' => [
                    'name' => $product->name,
                    'price' => $product->price,
                    'sale_price' => $product->sale_price,
                    'image' => $product->image,
                    'is_active' => $product->is_active,
                    'delivery_type' => $product->delivery_type,
                ],
            ]);
        }
    }

    /**
     * Đảm bảo site con có Provider trỏ về site cha được cấu hình đúng.
     * - child site: provider = main site
     * - grandchild site: provider = child site (cha trực tiếp)
     */
    private function ensureMotherProvider($childSiteId, $parentDomain)
    {
        $childSite = Site::withoutGlobalScopes()->find($childSiteId);
        $motherApiKey = $childSite ? $childSite->mother_api_key : null;

        // Chuẩn hóa domain (bỏ https://)
        $domainKey = preg_replace('#^https?://#', '', rtrim($parentDomain, '/'));
        $domainUrl = str_starts_with($parentDomain, 'http') ? $parentDomain : ('https://' . $parentDomain);

        // Tìm provider theo domain (để xử lý cả child và grandchild)
        $provider = Provider::withoutGlobalScope('site')
            ->where('site_id', $childSiteId)
            ->where(function ($q) use ($domainKey, $domainUrl) {
                $q->where('domain', $domainUrl)
                    ->orWhere('domain', $domainKey)
                    ->orWhere('name', 'Mother Site');   // legacy compat
            })
            ->first();

        if ($provider) {
            $provider->api_key = $motherApiKey;
            $provider->save();
        } else {
            $provider = Provider::withoutGlobalScope('site')->create([
                'site_id' => $childSiteId,
                'name' => 'Mother Site',
                'domain' => $domainUrl,
                'api_key' => $motherApiKey,
                'is_active' => true,
            ]);
        }

        return $provider->id;
    }

    /**
     * Normalize domain to avoid double protocol or trailing slashes.
     */
    private function normalizeDomain($domain)
    {
        if (!$domain)
            return '';
        // Remove protocol
        $domain = preg_replace('#^https?://#', '', $domain);
        // Remove trailing slash
        $domain = rtrim($domain, '/');
        return $domain;
    }

    /**
     * Fix relative image links in content by making them absolute to the main domain.
     */
    private function fixImageLinks($content, $mainDomain)
    {
        if (empty($content) || empty($mainDomain))
            return $content;

        // Ensure mainDomain doesn't have protocol for replacement logic
        $cleanDomain = $this->normalizeDomain($mainDomain);

        // Regex to find src="/uploads/..."
        // Handles both double and single quotes
        $pattern = '/src=["\']\/uploads\/(.*?)["\']/i';
        $replacement = 'src="https://' . $cleanDomain . '/uploads/$1"';

        return preg_replace($pattern, $replacement, $content);
    }
}
