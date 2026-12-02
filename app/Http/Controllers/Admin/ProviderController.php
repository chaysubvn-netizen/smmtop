<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class ProviderController extends Controller
{
    /** Danh sách nhà cung cấp */
    public function index()
    {
        $providers = Provider::where('domain', '!=', 'manual')->orderBy('created_at', 'desc')->get();

        $totalBalanceVnd = $providers->sum(function ($p) {
            return $p->convertToVnd($p->balance);
        });

        $stats = [
            'total' => $providers->count(),
            'active' => $providers->where('is_active', true)->count(),
            'inactive' => $providers->where('is_active', false)->count(),
            'total_balance_vnd' => round($totalBalanceVnd, 0),
        ];

        return Inertia::render('Admin/Providers', [
            'providers' => $providers->map(fn (Provider $provider) => [
                'id' => $provider->id,
                'name' => $provider->name,
                'domain' => $provider->domain,
                'api_key' => $provider->api_key,
                'currency' => $provider->currency,
                'exchange_rate' => $provider->exchange_rate ? (float) $provider->exchange_rate : null,
                'pricing_type' => $provider->pricing_type,
                'sync_categories' => (bool) $provider->sync_categories,
                'sync_services' => (bool) $provider->sync_services,
                'sync_prices' => (bool) $provider->sync_prices,
                'update_names' => (bool) $provider->update_names,
                'sanitize_html' => (bool) $provider->sanitize_html,
                'sync_advanced' => (bool) $provider->sync_advanced,
                'profit_percentage' => (float) $provider->profit_percentage,
                'cron_order_limit' => (int) $provider->cron_order_limit,
                'low_balance_threshold' => $provider->low_balance_threshold !== null ? (float) $provider->low_balance_threshold : null,
                'is_active' => (bool) $provider->is_active,
                'balance' => (float) $provider->balance,
                'balance_vnd' => (float) $provider->convertToVnd($provider->balance),
                'favicon_url' => $provider->favicon_url,
                'created_at' => $provider->created_at->format('d/m/Y H:i'),
            ])->values(),
            'stats' => $stats,
            'suggested' => $this->getSuggestedProvidersData(),
            'config' => [
                'storeUrl' => route('admin.providers.store'),
                'updateUrl' => route('admin.providers.update', ['provider' => '__ID__']),
                'deleteUrl' => route('admin.providers.destroy', ['provider' => '__ID__']),
                'testUrl' => route('admin.providers.test-connection', ['provider' => '__ID__']),
                'syncBalanceUrl' => route('admin.providers.sync-balance'),
                'saveSuggestedUrl' => route('admin.providers.save-suggested'),
            ],
        ]);
    }

    /** Lấy danh sách nhà cung cấp gợi ý */
    private function getSuggestedProvidersData(): array
    {
        $currentSite = \App\Models\Site::getCurrentSite();
        $mainSite = \App\Models\Site::getMainSite() ?? $currentSite;
        $canManage = !$currentSite || !$currentSite->isChildSite();

        $defaultContact = $mainSite?->admin_telegram ?: ($mainSite?->admin_zalo ?: ($mainSite?->admin_facebook ?: 'https://t.me/top1smm'));
        if ($defaultContact && !str_starts_with($defaultContact, 'http')) {
            $defaultContact = 'https://t.me/' . ltrim($defaultContact, '@');
        }

        $mainDomain = $mainSite?->domain ?: 'top1smm.vn';
        $mainName = $mainSite?->site_name ?: 'TOP1SMM.VN';

        $defaults = [
            'report_url' => $defaultContact,
            'register_url' => $defaultContact,
            'items' => [
                [
                    'id' => 'sp-1',
                    'name' => $mainName,
                    'website' => 'https://' . $mainDomain,
                    'domain' => 'https://' . $mainDomain . '/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'logo-main',
                    'logo_url' => $mainSite?->logo ?: '',
                    'size' => 'sm',
                ],
                [
                    'id' => 'sp-2',
                    'name' => 'The Social Market',
                    'website' => 'https://thesocialmarket.net',
                    'domain' => 'https://thesocialmarket.net/api/v2',
                    'currency' => 'USD',
                    'pricing_type' => 'per_1000',
                    'preset' => 'social-market',
                    'logo_url' => '',
                    'size' => 'lg',
                ],
                [
                    'id' => 'sp-3',
                    'name' => 'ShopClone77',
                    'website' => 'https://shopclone77.com',
                    'domain' => 'https://shopclone77.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'shopclone77',
                    'logo_url' => '',
                    'size' => 'lg',
                ],
                [
                    'id' => 'sp-4',
                    'name' => 'D Clone & Via',
                    'website' => 'https://dclone.vn',
                    'domain' => 'https://dclone.vn/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'green-d',
                    'logo_url' => '',
                    'size' => 'lg',
                ],
                [
                    'id' => 'sp-5',
                    'name' => 'ZaloXMDT.Com',
                    'website' => 'https://zaloxmdt.com',
                    'domain' => 'https://zaloxmdt.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'zaloxmdt',
                    'logo_url' => '',
                    'size' => 'sm',
                ],
                [
                    'id' => 'sp-6',
                    'name' => 'USA Dating Facebook',
                    'website' => 'https://usadatingfb.com',
                    'domain' => 'https://usadatingfb.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'usa-dating',
                    'logo_url' => '',
                    'size' => 'md',
                ],
                [
                    'id' => 'sp-7',
                    'name' => 'USA Dating VIP',
                    'website' => 'https://usadatingvip.com',
                    'domain' => 'https://usadatingvip.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'usa-dating',
                    'logo_url' => '',
                    'size' => 'md',
                ],
                [
                    'id' => 'sp-8',
                    'name' => 'Clone86.Com',
                    'website' => 'https://clone86.com',
                    'domain' => 'https://clone86.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'clone86',
                    'logo_url' => '',
                    'size' => 'sm',
                ],
                [
                    'id' => 'sp-9',
                    'name' => 'Tổng Kho VIA 2FA',
                    'website' => 'https://tongkhovia2fa.com',
                    'domain' => 'https://tongkhovia2fa.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'via-2fa',
                    'logo_url' => '',
                    'size' => 'lg',
                ],
                [
                    'id' => 'sp-10',
                    'name' => 'Facebook Dating Acctbank',
                    'website' => 'https://acctbank.com',
                    'domain' => 'https://acctbank.com/api/v2',
                    'currency' => 'VND',
                    'pricing_type' => 'per_1000',
                    'preset' => 'fb-dating',
                    'logo_url' => '',
                    'size' => 'lg',
                ],
            ],
        ];

        $filePath = storage_path('app/suggested_providers.json');
        if (file_exists($filePath)) {
            $saved = json_decode((string) file_get_contents($filePath), true);
            if (is_array($saved) && isset($saved['items']) && is_array($saved['items'])) {
                return [
                    'report_url' => $saved['report_url'] ?? $defaults['report_url'],
                    'register_url' => $saved['register_url'] ?? $defaults['register_url'],
                    'items' => array_values($saved['items']),
                    'can_manage' => $canManage,
                ];
            }
        }

        return array_merge($defaults, ['can_manage' => $canManage]);
    }

    /** Lưu danh sách nhà cung cấp gợi ý */
    public function saveSuggested(Request $request)
    {
        $currentSite = \App\Models\Site::getCurrentSite();
        if ($currentSite && $currentSite->isChildSite()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chỉ site mẹ mới được phép cấu hình danh sách nhà cung cấp gợi ý.',
            ], 403);
        }

        $validated = $request->validate([
            'report_url' => 'nullable|string|max:500',
            'register_url' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:30',
            'items.*.id' => 'nullable|string|max:64',
            'items.*.name' => 'required|string|max:255',
            'items.*.website' => 'required|string|max:500',
            'items.*.domain' => 'required|string|max:500',
            'items.*.currency' => 'required|in:USD,VND',
            'items.*.pricing_type' => 'required|in:per_1000,per_1',
            'items.*.preset' => 'nullable|string|max:64',
            'items.*.logo_url' => 'nullable|string|max:1000',
            'items.*.size' => 'nullable|in:sm,md,lg',
        ]);

        $items = [];
        foreach ($validated['items'] as $idx => $item) {
            $items[] = [
                'id' => $item['id'] ?? ('sp-' . ($idx + 1) . '-' . uniqid()),
                'name' => trim($item['name']),
                'website' => trim($item['website']),
                'domain' => trim($item['domain']),
                'currency' => $item['currency'],
                'pricing_type' => $item['pricing_type'],
                'preset' => $item['preset'] ?? 'custom',
                'logo_url' => trim((string) ($item['logo_url'] ?? '')),
                'size' => $item['size'] ?? 'lg',
            ];
        }

        $payload = [
            'report_url' => trim((string) ($validated['report_url'] ?? '')),
            'register_url' => trim((string) ($validated['register_url'] ?? '')),
            'items' => $items,
        ];

        file_put_contents(
            storage_path('app/suggested_providers.json'),
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Đã lưu danh sách nhà cung cấp gợi ý!',
        ]);
    }

    /** Form thêm nhà cung cấp */
    public function create()
    {
        $currencyConfig = [
            'options' => [
                ['value' => 'USD', 'label' => 'USD (Đô la Mỹ)'],
                ['value' => 'VND', 'label' => 'VND (Việt Nam Đồng)'],
            ],
            'name' => 'currency',
            'placeholder' => 'Chọn tiền tệ',
            'searchPlaceholder' => 'Tìm...',
            'selected' => old('currency', 'USD'),
        ];
        $pricingTypeConfig = [
            'options' => [
                ['value' => 'per_1000', 'label' => 'Trên 1000 đơn vị (Rate = giá cho 1000 đơn vị)'],
                ['value' => 'per_1', 'label' => 'Trên 1 đơn vị (Rate = giá cho 1 đơn vị)'],
            ],
            'name' => 'pricing_type',
            'placeholder' => 'Chọn loại tính giá',
            'searchPlaceholder' => 'Tìm...',
            'selected' => old('pricing_type', 'per_1000'),
        ];
        $adminPageAssets = ['css' => ['admin-orders', 'admin-alpine-select'], 'js' => ['admin-alpine-select', 'admin-providers-form']];
        $adminProvidersFormConfig = ['redirectUrl' => route('admin.providers.index'), 'csrfToken' => csrf_token()];

        return view('admin.providers.create', compact('currencyConfig', 'pricingTypeConfig', 'adminPageAssets', 'adminProvidersFormConfig'));
    }

    /** Lưu nhà cung cấp mới */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'api_key' => 'required|string',
            'currency' => 'required|in:USD,VND',
            'exchange_rate' => 'nullable|numeric|min:0',
            'pricing_type' => 'required|in:per_1000,per_1',
            'sync_categories' => 'required|boolean',
            'sync_services' => 'required|boolean',
            'sync_prices' => 'required|boolean',
            'update_names' => 'required|boolean',
            'sanitize_html' => 'required|boolean',
            'sync_advanced' => 'required|boolean',
            'profit_percentage' => 'required|numeric|min:0|max:1000',
            'cron_order_limit' => 'required|integer|min:1|max:10000',
            'low_balance_threshold' => 'nullable|numeric|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên nhà cung cấp',
            'domain.required' => 'Vui lòng nhập domain API',
            'api_key.required' => 'Vui lòng nhập API key',
            'currency.required' => 'Vui lòng chọn loại tiền tệ',
            'currency.in' => 'Loại tiền tệ không hợp lệ',
            'exchange_rate.numeric' => 'Tỷ giá phải là số',
            'exchange_rate.min' => 'Tỷ giá phải lớn hơn 0',
            'pricing_type.required' => 'Vui lòng chọn loại tính giá',
            'pricing_type.in' => 'Loại tính giá không hợp lệ',
        ]);

        if ($validated['currency'] === 'VND') {
            $validated['exchange_rate'] = null;
        } else {
            if (empty($validated['exchange_rate'])) {
                return back()->withInput()->withErrors(['exchange_rate' => 'Vui lòng nhập tỷ giá quy đổi (1 USD = ? VND)']);
            }
        }

        foreach (['sync_categories', 'sync_services', 'sync_prices', 'update_names', 'sanitize_html', 'sync_advanced'] as $field) {
            $validated[$field] = $request->boolean($field);
        }
        $validated['is_active'] = $request->boolean('is_active');
        $validated['balance'] = 0;

        $provider = Provider::create($validated);

        $this->clearClientOrderCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm nhà cung cấp thành công!',
                'redirect' => route('admin.providers.index'),
            ]);
        }

        return redirect()->route('admin.providers.index')->with('success', 'Thêm nhà cung cấp thành công!');
    }


    /**
     * Show the form for editing the specified provider.
     */
    public function edit(Provider $provider)
    {
        $currencySelected = old('currency', $provider->currency);
        $pricingTypeSelected = old('pricing_type', $provider->pricing_type);
        $exchangeRateValue = old('exchange_rate', $provider->exchange_rate ? str_replace(',', '.', (string) (float) $provider->exchange_rate) : '');
        $currencyConfig = [
            'options' => [
                ['value' => 'USD', 'label' => 'USD (Đô la Mỹ)'],
                ['value' => 'VND', 'label' => 'VND (Việt Nam Đồng)'],
            ],
            'name' => 'currency',
            'placeholder' => 'Chọn tiền tệ',
            'searchPlaceholder' => 'Tìm...',
            'selected' => $currencySelected,
        ];
        $pricingTypeConfig = [
            'options' => [
                ['value' => 'per_1000', 'label' => 'Trên 1000 đơn vị (Rate = giá cho 1000 đơn vị)'],
                ['value' => 'per_1', 'label' => 'Trên 1 đơn vị (Rate = giá cho 1 đơn vị)'],
            ],
            'name' => 'pricing_type',
            'placeholder' => 'Chọn loại tính giá',
            'searchPlaceholder' => 'Tìm...',
            'selected' => $pricingTypeSelected,
        ];
        $adminPageAssets = ['css' => ['admin-orders', 'admin-alpine-select'], 'js' => ['admin-alpine-select', 'admin-providers-form']];
        $adminProvidersFormConfig = ['redirectUrl' => route('admin.providers.index'), 'csrfToken' => csrf_token()];

        return view('admin.providers.edit', compact('provider', 'currencyConfig', 'pricingTypeConfig', 'exchangeRateValue', 'adminPageAssets', 'adminProvidersFormConfig'));
    }

    /** Cập nhật nhà cung cấp */
    public function update(Request $request, Provider $provider)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255',
            'api_key' => 'required|string',
            'currency' => 'required|in:USD,VND',
            'exchange_rate' => 'nullable|numeric|min:0',
            'pricing_type' => 'required|in:per_1000,per_1',
            'sync_categories' => 'required|boolean',
            'sync_services' => 'required|boolean',
            'sync_prices' => 'required|boolean',
            'update_names' => 'required|boolean',
            'sanitize_html' => 'required|boolean',
            'sync_advanced' => 'required|boolean',
            'profit_percentage' => 'required|numeric|min:0|max:1000',
            'cron_order_limit' => 'required|integer|min:1|max:10000',
            'low_balance_threshold' => 'nullable|numeric|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên nhà cung cấp',
            'domain.required' => 'Vui lòng nhập domain API',
            'api_key.required' => 'Vui lòng nhập API key',
            'currency.required' => 'Vui lòng chọn loại tiền tệ',
            'currency.in' => 'Loại tiền tệ không hợp lệ',
            'exchange_rate.numeric' => 'Tỷ giá phải là số',
            'exchange_rate.min' => 'Tỷ giá phải lớn hơn 0',
            'pricing_type.required' => 'Vui lòng chọn loại tính giá',
            'pricing_type.in' => 'Loại tính giá không hợp lệ',
        ]);

        if ($validated['currency'] === 'VND') {
            $validated['exchange_rate'] = null;
        } else {
            if (empty($validated['exchange_rate'])) {
                return back()->withInput()->withErrors(['exchange_rate' => 'Vui lòng nhập tỷ giá quy đổi (1 USD = ? VND)']);
            }
        }

        // Handle is_active checkbox (if not present, default to false)
        foreach (['sync_categories', 'sync_services', 'sync_prices', 'update_names', 'sanitize_html', 'sync_advanced'] as $field) {
            $validated[$field] = $request->boolean($field);
        }
        $validated['is_active'] = $request->boolean('is_active');

        $provider->update($validated);

        $this->clearClientOrderCache();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật nhà cung cấp thành công!',
                'redirect' => route('admin.providers.index'),
            ]);
        }

        return redirect()->route('admin.providers.index')->with('success', 'Cập nhật nhà cung cấp thành công!');
    }

    /**
     * Remove the specified provider from storage.
     */
    public function destroy(Provider $provider)
    {
        $provider->delete();

        $this->clearClientOrderCache();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa nhà cung cấp thành công!',
            ]);
        }

        return redirect()->route('admin.providers.index')->with('success', 'Xóa nhà cung cấp thành công!');
    }

    /**
     * Test API connection and get balance
     */
    public function testConnection(Provider $provider)
    {
        try {
            // Ensure domain ends with /api/v2 if not already
            $apiUrl = rtrim($provider->domain, '/');
            if (!str_ends_with($apiUrl, '/api/v2')) {
                $apiUrl .= '/api/v2';
            }
            
            // Nếu hosting chặn kết nối quốc tế, cấu hình proxy trong .env:
            // API_PROXY=http://user:password@proxy-ip:proxy-port
            $http = Http::asForm()
                ->connectTimeout(15)
                ->timeout(60)
                ->withOptions([
                    'force_ip_resolve' => 'v4',
                ]);

            $proxy = trim((string) env('API_PROXY', ''));
            if ($proxy !== '') {
                $http = $http->withOptions([
                    'proxy' => $proxy,
                ]);
            }

            $response = $http->post($apiUrl, [
                'key' => $provider->api_key,
                'action' => 'balance',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['balance'])) {
                    // Process balance value - handle string with commas, dots, etc.
                    $balance = $this->processBalanceValue($data['balance'], $provider->currency);
                    
                    // Update balance in database
                    $provider->update(['balance' => $balance]);
                    
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Kết nối thành công!',
                        'balance' => $balance,
                        'currency' => $data['currency'] ?? $provider->currency,
                    ]);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối API. Vui lòng kiểm tra lại domain và API key.',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /** Đồng bộ số dư tất cả nhà cung cấp đang bật */
    public function syncBalance()
    {
        $providers = Provider::where('is_active', true)->where('domain', '!=', 'manual')->get();
        $success = 0;
        $failed = 0;

        foreach ($providers as $provider) {
            try {
                // Ensure domain ends with /api/v2 if not already
                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) {
                    $apiUrl .= '/api/v2';
                }
                
                $response = Http::asForm()->post($apiUrl, [
                    'key' => $provider->api_key,
                    'action' => 'balance',
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['balance'])) {
                        // Process balance value - handle string with commas, dots, etc.
                        $balance = $this->processBalanceValue($data['balance'], $provider->currency);
                        $provider->update(['balance' => $balance]);
                        $success++;
                    } else {
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            } catch (\Exception $e) {
                $failed++;
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Đồng bộ thành công: $success nhà cung cấp. Thất bại: $failed nhà cung cấp.",
            'success' => $success,
            'failed' => $failed,
        ]);
    }

    /** Chuẩn hóa giá trị balance từ API (chuỗi có dấu phẩy/chấm) */
    private function processBalanceValue($balance, $currency = 'VND')
    {
        // If already numeric, return as is
        if (is_numeric($balance)) {
            $value = (float) $balance;
            // For VND, round to integer (no decimals)
            if ($currency === 'VND') {
                return round($value, 0);
            }
            // For USD, keep 2 decimal places
            return round($value, 2);
        }

        // If string, clean it up
        if (is_string($balance)) {
            // Remove all non-numeric characters except dots, commas, and minus sign
            $cleaned = preg_replace('/[^0-9.,-]/', '', $balance);
            
            // Remove all commas (assume they are thousands separators)
            $cleaned = str_replace(',', '', $cleaned);
            
            // Convert to float
            $value = (float) $cleaned;
            
            // For VND, round to integer (no decimals)
            if ($currency === 'VND') {
                return round($value, 0);
            }
            
            // For USD, keep 2 decimal places
            return round($value, 2);
        }

        // Fallback: try to cast to float
        try {
            $value = (float) $balance;
            if ($currency === 'VND') {
                return round($value, 0);
            }
            return round($value, 2);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /** Xóa bộ nhớ đệm của trang đặt hàng client để cập nhật giá/dịch vụ mới nhất */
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
