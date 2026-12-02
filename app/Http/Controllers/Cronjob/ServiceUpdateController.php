<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Provider;
use App\Models\Platform;
use App\Helpers\HtmlSanitizer;
use App\Models\Service;
use App\Models\LevelPriceDefault;
use App\Models\ServiceLevelPrice;
use App\Models\ServiceUpdateLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServiceUpdateController extends Controller
{
    /** Đồng bộ dịch vụ từ API nhà cung cấp. Gọi: /CronJobs/ServiceUpdate?provider=... */
    public function updateServices(Request $request)
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }

        $providerId = $request->integer('provider_id');
        $providerName = $request->get('provider');
        if (!$providerId && !$providerName) {
            return response()->json(['status' => 'error', 'message' => 'Provider ID or name is required'], 400);
        }

        $provider = Provider::query()
            ->when($providerId, fn ($query) => $query->whereKey($providerId))
            ->when(!$providerId, fn ($query) => $query->where('name', $providerName))
            ->where('is_active', true)
            ->first();

        if (!$provider) {
            return response()->json([
                'status' => 'error',
                'message' => 'Provider not found or inactive'
            ], 404);
        }

        if ($provider->domain === 'manual') {
            return response()->json([
                'status' => 'success',
                'message' => 'Manual provider services are skipped as requested.'
            ], 200);
        }

        try {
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
                    'message' => 'Cannot connect to API'
                ], 422);
            }

            $apiServices = $response->json();

            if (!is_array($apiServices)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid API response'
                ], 422);
            }

            $balanceWarning = $this->syncProviderBalanceAndCheckThreshold($provider, $apiUrl);

            $apiServicesKeyed = [];
            foreach ($apiServices as $service) {
                $serviceId = $service['service'] ?? null;
                if ($serviceId !== null) {
                    $apiServicesKeyed[$serviceId] = $service;
                }
            }

            $stats = [
                'services_processed' => 0,
                'services_added' => 0,
                'services_updated' => 0,
                'services_disabled' => 0,
                'errors' => []
            ];

            $existingServices = Service::where('provider_id', $provider->id)
                ->get();

            $existingServiceIds = $existingServices->pluck('service_id')->toArray();
            $apiServiceIds = array_keys($apiServicesKeyed);

            foreach ($existingServices as $existingService) {
                try {
                    $serviceId = $existingService->service_id;

                    // Skip services without a source service ID (likely manual services)
                    if (empty($serviceId)) {
                        continue;
                    }

                    if (isset($apiServicesKeyed[$serviceId])) {
                        // Service exists in API - update it
                        $updated = $this->updateServiceIfChanged(
                            $existingService,
                            $apiServicesKeyed[$serviceId],
                            $provider
                        );
                        if ($updated) {
                            $stats['services_updated']++;
                        }
                    } elseif ($provider->sync_services) {
                        // Service missing from source: only disable when service synchronization is enabled.
                        if ($existingService->is_active) {
                            $existingService->is_active = false;
                            $existingService->save();

                            // Log service disabled
                            ServiceUpdateLog::create([
                                'site_id' => $provider->site_id,
                                'log_type' => 'service',
                                'provider_id' => $provider->id,
                                'category_id' => $existingService->category_id,
                                'service_id' => $existingService->id,
                                'action' => 'updated', // Use updated for status change
                                'old_data' => [
                                    'is_active' => true,
                                    'change_types' => ['disabled_from_api']
                                ],
                                'new_data' => ['is_active' => false],
                            ]);
                            $stats['services_disabled']++;
                        }
                    }
                    $stats['services_processed']++;
                } catch (\Exception $e) {
                    $stats['errors'][] = "Update Service {$existingService->id}: " . $e->getMessage();
                }
            }

            // Phase 2: create missing source categories and add new services.
            $apiServicesByCat = [];
            foreach ($apiServices as $service) {
                $catName = trim((string) ($service['category'] ?? ''));
                if ($catName !== '') {
                    $apiServicesByCat[$catName][] = $service;
                }
            }

            $categories = Category::whereNotNull('api_category_name')
                ->get()
                ->keyBy('api_category_name');

            if ($provider->sync_categories) {
                foreach (array_keys($apiServicesByCat) as $categoryName) {
                    if (!$categories->has($categoryName)) {
                        $category = $this->createSourceCategory($provider, $categoryName);
                        $categories->put($categoryName, $category);
                        $stats['categories_added'] = ($stats['categories_added'] ?? 0) + 1;
                    }
                }
            }

            if ($provider->sync_services) {
                foreach ($categories as $categoryName => $category) {
                    try {
                        $catServices = $apiServicesByCat[$categoryName] ?? [];
                        $stats['services_added'] += $this->addNewServicesToCategory($category, $provider, $catServices);
                    } catch (\Exception $e) {
                        $stats['errors'][] = "Category {$category->name}: " . $e->getMessage();
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Service update completed',
                'balance_warning' => $balanceWarning,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add new services from API to a specific category
     */
    private function addNewServicesToCategory(Category $category, Provider $provider, array $apiServices)
    {
        $addedCount = 0;

        foreach ($apiServices as $apiService) {
            $serviceId = $apiService['service'] ?? null;
            if ($serviceId === null)
                continue;

            // Check if service already exists for ANY category from this provider
            $exists = Service::where('provider_id', $provider->id)
                ->where('service_id', $serviceId)
                ->exists();

            if (!$exists) {
                try {
                    $service = $this->addService($category, $provider, $apiService);
                    if ($service) {
                        // Log service added
                        ServiceUpdateLog::create([
                            'site_id' => $provider->site_id,
                            'log_type' => 'service',
                            'provider_id' => $provider->id,
                            'category_id' => $category->id,
                            'service_id' => $service->id,
                            'action' => 'added',
                            'old_data' => null,
                            'new_data' => [
                                'service_id' => $serviceId,
                                'name' => $service->name,
                                'api_service_name' => $service->api_service_name,
                                'desc' => $service->desc,
                                'rate' => $service->rate,
                                'min' => $service->min,
                                'max' => $service->max,
                                'type' => $service->type,
                                'refill' => $service->refill,
                                'cancel' => $service->cancel,
                                'dripfeed' => $service->dripfeed,
                            ],
                        ]);
                        $addedCount++;
                    }
                } catch (\Exception $e) {
                    // Skip if error
                }
            }
        }

        return $addedCount;
    }

    /**
     * Parse max value - handle large numbers correctly
     * BIGINT trong MySQL có thể lưu từ -9223372036854775808 đến 9223372036854775807
     * Parse từ string để tránh mất độ chính xác với số lớn
     */
    private function parseMaxValue($value)
    {
        // Parse từ string để tránh mất độ chính xác
        $maxStr = trim((string) $value);

        // Loại bỏ phần thập phân nếu có (ví dụ: "1000000000000.0" -> "1000000000000")
        if (strpos($maxStr, '.') !== false) {
            $parts = explode('.', $maxStr);
            $maxStr = $parts[0];
        }

        // Validate là số nguyên dương
        if (!preg_match('/^\d+$/', $maxStr)) {
            return 1000; // Default value
        }

        // BIGINT max = 9223372036854775807
        $bigintMax = '9223372036854775807';

        // So sánh string để tránh overflow
        if (
            strlen($maxStr) > strlen($bigintMax) ||
            (strlen($maxStr) === strlen($bigintMax) && strcmp($maxStr, $bigintMax) > 0)
        ) {
            // Nếu giá trị > BIGINT max, giới hạn ở BIGINT max
            return $bigintMax;
        }

        // Trả về string, MySQL sẽ tự động convert sang BIGINT khi lưu
        // Hoặc convert sang int nếu <= PHP_INT_MAX để tối ưu
        if (strlen($maxStr) <= 9) { // Số có <= 9 chữ số chắc chắn <= PHP_INT_MAX
            return (int) $maxStr;
        } else {
            // Số lớn, giữ nguyên string để MySQL tự convert
            return $maxStr;
        }
    }

    /**
     * Add a new service from API
     */
    private function addService(Category $category, Provider $provider, array $source): ?Service
    {
        $serviceId = $source['service'] ?? null;
        if (!$serviceId) {
            return null;
        }

        if (Service::where('provider_id', $provider->id)->where('service_id', $serviceId)->exists()) {
            return null;
        }

        return DB::transaction(function () use ($category, $provider, $source, $serviceId) {
            $name = trim((string) ($source['name'] ?? "Service {$serviceId}"));
            return Service::create([
                'site_id' => $provider->site_id,
                'category_id' => $category->id,
                'provider_id' => $provider->id,
                'service_id' => $serviceId,
                'name' => $name,
                'api_service_name' => $name,
                'icon' => !empty($source['icon']) ? $source['icon'] : $category->platform?->icon,
                'desc' => $this->prepareDescription($provider, $source['desc'] ?? ($source['description'] ?? null)),
                'type' => $this->normalizeServiceType($source['type'] ?? 'Default'),
                'rate' => $this->calculateSyncedRate($provider, $source['rate'] ?? 0),
                'min' => max(1, (int) ($source['min'] ?? 1)),
                'max' => $this->parseMaxValue($source['max'] ?? 1000),
                'refill' => $provider->sync_advanced ? (bool) ($source['refill'] ?? false) : false,
                'cancel' => $provider->sync_advanced ? (bool) ($source['cancel'] ?? false) : false,
                'dripfeed' => $provider->sync_advanced ? (bool) ($source['dripfeed'] ?? false) : false,
                'is_active' => true,
            ]);
        });
    }

    private function updateServiceIfChanged(Service $service, array $source, Provider $provider): bool
    {
        $oldData = [
            'name' => $service->name,
            'desc' => $service->desc,
            'rate' => (int) $service->rate,
            'min' => (int) $service->min,
            'max' => (string) $service->max,
            'refill' => (bool) $service->refill,
            'cancel' => (bool) $service->cancel,
            'dripfeed' => (bool) $service->dripfeed,
        ];

        $sourceName = trim((string) ($source['name'] ?? $service->api_service_name ?? $service->name));
        if ($provider->update_names) {
            $service->api_service_name = $sourceName;
        }

        if ($provider->sync_prices) {
            $service->rate = $this->calculateSyncedRate($provider, $source['rate'] ?? 0);
        }

        if ($provider->sync_services) {
            $service->min = max(1, (int) ($source['min'] ?? 1));
            $service->max = $this->parseMaxValue($source['max'] ?? 1000);
            $service->type = $this->normalizeServiceType($source['type'] ?? $service->type);
        }

        if ($provider->update_names) {
            $service->name = $sourceName;
            $description = $this->prepareDescription($provider, $source['desc'] ?? ($source['description'] ?? null));
            if ($description !== null && trim($description) !== '') {
                $service->desc = $description;
            }
        }

        if ($provider->sync_advanced) {
            $service->refill = (bool) ($source['refill'] ?? false);
            $service->cancel = (bool) ($source['cancel'] ?? false);
            $service->dripfeed = (bool) ($source['dripfeed'] ?? false);
        }

        if (!$service->isDirty()) {
            return false;
        }

        $service->save();
        $newData = [
            'name' => $service->name,
            'desc' => $service->desc,
            'rate' => (int) $service->rate,
            'min' => (int) $service->min,
            'max' => (string) $service->max,
            'refill' => (bool) $service->refill,
            'cancel' => (bool) $service->cancel,
            'dripfeed' => (bool) $service->dripfeed,
        ];
        $changeTypes = [];
        foreach ($oldData as $field => $oldValue) {
            if ($oldValue !== $newData[$field]) {
                $changeTypes[] = "{$field}_changed";
            }
        }

        ServiceUpdateLog::create([
            'site_id' => $provider->site_id,
            'log_type' => 'service',
            'provider_id' => $provider->id,
            'category_id' => $service->category_id,
            'service_id' => $service->id,
            'action' => 'updated',
            'old_data' => array_merge($oldData, ['change_types' => $changeTypes]),
            'new_data' => $newData,
        ]);

        return true;
    }

    private function calculateSyncedRate(Provider $provider, mixed $sourceRate): int
    {
        $rate = $provider->convertToVnd((float) $sourceRate);
        if ($provider->pricing_type === 'per_1') {
            $rate *= 1000;
        }
        $rate *= 1 + ((float) $provider->profit_percentage / 100);

        return max(0, (int) round($rate));
    }

    private function prepareDescription(Provider $provider, mixed $description): ?string
    {
        if ($description === null) {
            return null;
        }
        $description = (string) $description;
        return $provider->sanitize_html ? HtmlSanitizer::sanitizeForDisplay($description) : $description;
    }

    private function normalizeServiceType(mixed $type): string
    {
        $allowed = ['Default', 'Package', 'SEO', 'Custom Comments', 'Custom Comments Package',
            'Mentions Hashtag', 'Mentions with Hashtags', 'Mentions Custom List',
            'Mentions User Followers', 'Mentions Media Likers', 'Comment Likes', 'Poll',
            'Comment Replies', 'Invites from Groups', 'Subscriptions', 'Web Traffic'];
        return in_array($type, $allowed, true) ? $type : 'Default';
    }

    private function createSourceCategory(Provider $provider, string $categoryName): Category
    {
        $platform = $this->resolvePlatform($provider, $categoryName);
        return Category::firstOrCreate(
            ['site_id' => $provider->site_id, 'api_category_name' => $categoryName],
            ['platform_id' => $platform->id, 'name' => $categoryName, 'is_active' => true, 'order' => 0]
        );
    }

    private function resolvePlatform(Provider $provider, string $categoryName): Platform
    {
        $haystack = mb_strtolower($categoryName);
        $platformNames = ['facebook', 'instagram', 'tiktok', 'youtube', 'telegram', 'twitter', 'x.com', 'spotify', 'discord', 'threads', 'linkedin', 'google'];
        foreach ($platformNames as $candidate) {
            if (str_contains($haystack, $candidate)) {
                return Platform::firstOrCreate(
                    ['site_id' => $provider->site_id, 'name' => ucfirst($candidate)],
                    ['is_active' => true, 'order' => 0]
                );
            }
        }
        return Platform::firstOrCreate(
            ['site_id' => $provider->site_id, 'name' => 'Other'],
            ['is_active' => true, 'order' => 0]
        );
    }

    private function syncProviderBalanceAndCheckThreshold(Provider $provider, string $apiUrl): ?array
    {
        try {
            $response = Http::asForm()->post($apiUrl, ['key' => $provider->api_key, 'action' => 'balance']);
            $data = $response->successful() ? $response->json() : null;
            if (!is_array($data) || !isset($data['balance'])) {
                return null;
            }
            $balance = (float) preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string) $data['balance']));
            $provider->update(['balance' => $balance]);
            if ($provider->low_balance_threshold !== null && $balance < (float) $provider->low_balance_threshold) {
                $warning = [
                    'provider_id' => $provider->id,
                    'provider' => $provider->name,
                    'balance' => $balance,
                    'threshold' => (float) $provider->low_balance_threshold,
                    'currency' => $provider->currency,
                ];
                Log::warning('Provider balance is below configured threshold.', $warning);
                return $warning;
            }
        } catch (\Throwable $exception) {
            Log::warning('Provider balance check failed.', ['provider_id' => $provider->id, 'error' => $exception->getMessage()]);
        }
        return null;
    }
}
