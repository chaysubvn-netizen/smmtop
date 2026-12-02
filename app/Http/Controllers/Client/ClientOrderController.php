<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Platform;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceLevelPrice;
use App\Models\Order;
use App\Models\Currency;
use App\Models\Product;
use App\Models\UserLevel;
use App\Models\Deposit;
use App\Models\Site;
use App\Models\Cashflow;
use App\Models\User;
use App\Helpers\MailHelper;
use App\Helpers\TelegramHelper;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ClientOrderController extends Controller
{
    /**
     * Hiển thị trang chủ với form đặt hàng
     */
    public function massIndex()
    {
        $site = Site::getCurrentSite();
        $user = Auth::user();
        $paymentPinRequired = $site ? ($site->payment_pin_required ?? true) : true;
        
        return view('client.mass-order.index', compact('site', 'user', 'paymentPinRequired'));
    }

    public function index(Request $request, $platform_slug = null, $category_id = null)
    {
        if ($category_id) {
            $request->merge(['category_id' => $category_id]);
        }

        $user = Auth::user();
        $userLevel = $user->level ?? 'dong';

        // Lấy danh sách tiền tệ đang hoạt động và tiền tệ mặc định
        $currencies = Currency::getActive();
        $defaultCurrency = Currency::getDefault();
        $selectedCurrency = $this->getSelectedCurrency();

        // Tính toán cấp bậc, tổng nạp, tiến độ, remaining... cho sidebar
        [
            'currentLevel' => $currentLevel,
            'nextLevel' => $nextLevel,
            'remainingAmount' => $remainingAmount,
            'progressPercent' => $progressPercent,
            'levelName' => $levelName,
            'displayLevelName' => $displayLevelName,
            'totalDeposit' => $totalDeposit,
            'totalDepositDisplay' => $totalDepositDisplay,
            'totalDepositThisMonth' => $totalDepositThisMonth,
            'totalDepositThisMonthDisplay' => $totalDepositThisMonthDisplay,
            'remainingAmountDisplay' => $remainingAmountDisplay,
            'displayRemainingAmount' => $displayRemainingAmount,
        ] = $this->calculateUserLevelAndDeposits($user, $selectedCurrency);

        // Dữ liệu order (platforms, categories, services) render sẵn — frontend chỉ render, không gọi AJAX /client/order/data
        // Cập nhật: để host load nhanh, đổi sang null để JS tự fetch qua AJAX
        $preloadedData = null;

        // Lấy danh sách sản phẩm đang hoạt động (chỉ select các cột cần dùng + eager load gọn)
        $products = Product::where('is_active', true)
            ->select([
                'id',
                'name',
                'image',
                'is_featured',
                'delivery_type',
                'price',
                'sale_price',
                'sales_count',
                'description',
            ])
            ->with(['category:id,slug'])
            ->withCount(['availableItems as available_stock'])
            ->orderBy('is_featured', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        // Site & payment PIN
        $site = Site::getCurrentSite();
        $paymentPinRequired = $site ? ($site->payment_pin_required ?? true) : true;
        $alertEnabled = $site && $site->alert_notification_enabled && $site->alert_notification;
        $alertContent = $alertEnabled ? \App\Helpers\HtmlSanitizer::sanitizeForDisplay($site->alert_notification) : null;

        // Formatted display strings
        $isForeign = $selectedCurrency && $selectedCurrency->code !== 'VND';

        if ($isForeign) {
            $balanceDisplay = $selectedCurrency->convertFromVnd($user->balance ?? 0);
            $displayBalance = $selectedCurrency->format(
                $balanceDisplay,
                $selectedCurrency->decimal_places ?? 2
            );
        } else {
            $displayBalance = number_format($user->balance ?? 0, 0, ',', '.') . '₫';
        }

        if ($isForeign) {
            $dec = max(4, $selectedCurrency->decimal_places ?? 4);
            $displayTotalDeposit = $selectedCurrency->format($totalDepositDisplay, $dec);
        } else {
            $displayTotalDeposit = number_format($user->total_deposit ?? 0, 0, '.', '.') . '₫';
        }

        if ($isForeign) {
            $rDec = max(2, $selectedCurrency->decimal_places ?? 2);
            $rSep = ($selectedCurrency->thousand_separator === ',') ? ',' : '.';
            $rDp = ($selectedCurrency->thousand_separator === ',') ? '.' : ',';
            $rSym = $selectedCurrency->symbol_right ?: $selectedCurrency->code;
            $displayRemainingAmount = number_format($remainingAmountDisplay ?? $remainingAmount, $rDec, $rDp, $rSep) . ' ' . $rSym;
        } else {
            $displayRemainingAmount = number_format($remainingAmount, 0, '.', '.') . '₫';
        }

        // Transform products — add display properties
        $products->transform(function ($product) use ($isForeign, $selectedCurrency) {
            $price = $product->price ?? 0;
            $salePrice = $product->sale_price ?? 0;

            if ($isForeign) {
                $priceDisplay = $selectedCurrency->convertFromVnd($price);
                $salePriceDisplay = $selectedCurrency->convertFromVnd($salePrice);
                $dec = max(2, $selectedCurrency->decimal_places ?? 2);
                $sep = ($selectedCurrency->thousand_separator === ',') ? ',' : '.';
                $dp = ($selectedCurrency->thousand_separator === ',') ? '.' : ',';
                $sym = $selectedCurrency->symbol_right ?: $selectedCurrency->code;
                $product->display_price = number_format($priceDisplay, $dec, $dp, $sep) . ' ' . $sym;
                $product->display_sale_price = number_format($salePriceDisplay, $dec, $dp, $sep) . ' ' . $sym;
            } else {
                $product->display_price = number_format($price, 0, ',', '.') . '₫';
                $product->display_sale_price = number_format($salePrice, 0, ',', '.') . '₫';
            }

            $product->has_sale = $salePrice > 0 && $salePrice < $price;

            if (isset($product->delivery_type) && $product->delivery_type === 'manual') {
                $product->stock_badge_class = 'product-badge-contact';
                $product->stock_badge_icon = 'ti-phone';
                $product->stock_badge_text = 'Cần liên hệ';
            } elseif (isset($product->available_stock)) {
                $inStock = $product->available_stock > 0;
                $product->stock_badge_class = 'product-badge-stock ' . ($inStock ? 'stock-available' : 'stock-out');
                $product->stock_badge_icon = 'ti-package';
                $product->stock_badge_text = $inStock
                    ? number_format($product->available_stock, 0, ',', '.') . ' tồn'
                    : 'Hết hàng';
            } else {
                $product->stock_badge_class = null;
            }

            if ($product->sales_count > 0) {
                $product->display_sales_count = number_format($product->sales_count, 0, ',', '.');
            } else {
                $product->display_sales_count = null;
            }

            $product->display_description = $product->description
                ? Str::limit(strip_tags($product->description), 100)
                : null;

            return $product;
        });

        return view('client.new-order.index', compact(
            'user',
            'nextLevel',
            'remainingAmount',
            'remainingAmountDisplay',
            'displayRemainingAmount',
            'progressPercent',
            'currentLevel',
            'currencies',
            'defaultCurrency',
            'selectedCurrency',
            'totalDepositDisplay',
            'totalDeposit',
            'products',
            'totalDepositThisMonthDisplay',
            'totalDepositThisMonth',
            'levelName',
            'site',
            'paymentPinRequired',
            'alertEnabled',
            'alertContent',
            'displayBalance',
            'displayTotalDeposit',
            'displayLevelName',
            'preloadedData',
        ));
    }

    /**
     * Hiển thị trang đặt hàng cho một Category cụ thể
     */
    public function categoryOrder($id)
    {
        return redirect()->route('client.order', ['category_id' => $id]);
    }

    /**
     * API: trả về dữ liệu preload (platforms, categories, services) + thống kê user
     * Dùng cho client-new-order.js để lazy-load sau khi trang HTML đã render.
     */
    public function data(Request $request)
    {
        $user = $request->user();
        $userLevel = $user->level ?? 'dong';
        $selectedCurrency = $this->getSelectedCurrency();

        $preloadedData = $this->getDataForPreload($userLevel, $selectedCurrency);
        $stats = $this->calculateUserLevelAndDeposits($user, $selectedCurrency);

        return response()->json([
            'preloadedData' => $preloadedData,
            'stats' => $stats,
        ]);
    }



    /**
     * Helper to get all data for preloading
     */
    private function getDataForPreload($userLevel, $selectedCurrency)
    {
        // Sử dụng file cache riêng (không dùng DB cache) để trả dữ liệu gần như ngay lập tức sau lần đầu
        $cache = Cache::store('file');
        $siteId = \App\Models\Site::getCurrentSite()->id ?? 0;

        // Tie cache keys to the source data so newly imported categories/services
        // are available immediately instead of waiting for the old cache to expire.
        $dataVersion = md5(implode('|', [
            Platform::count(),
            Platform::max('updated_at'),
            Category::count(),
            Category::max('updated_at'),
            Service::where('site_id', $siteId)->count(),
            Service::where('site_id', $siteId)->max('updated_at'),
        ]));

        $platformsArray = $cache->remember("client_order_platforms_{$siteId}_{$dataVersion}", 600, function () {
            return $this->getPlatformsData();
        });

        $categoriesArray = $cache->remember("client_order_categories_{$siteId}_{$dataVersion}", 600, function () {
            return $this->getCategoriesData();
        });

        $servicesCacheKey = "client_order_services_{$siteId}_{$dataVersion}_{$userLevel}_" . ($selectedCurrency->code ?? 'VND');
        $servicesData = $cache->remember($servicesCacheKey, 600, function () use ($userLevel, $selectedCurrency) {
            return $this->getServicesDataGrouped($userLevel, $selectedCurrency);
        });

        return [
            'platforms' => $platformsArray,
            'categories' => $categoriesArray,
            'services' => $servicesData['all'],
        ];
    }

    /**
     * Tính toán cấp bậc, tổng nạp, tiến độ và các số liệu hiển thị cho sidebar
     */
    private function calculateUserLevelAndDeposits(?User $user, ?Currency $selectedCurrency): array
    {
        if (!$user) {
            return [
                'currentLevel' => null,
                'nextLevel' => null,
                'remainingAmount' => 0,
                'progressPercent' => 0,
                'levelName' => 'Đồng',
                'displayLevelName' => 'Đồng',
                'totalDeposit' => 0,
                'totalDepositDisplay' => 0,
                'totalDepositThisMonth' => 0,
                'totalDepositThisMonthDisplay' => 0,
                'remainingAmountDisplay' => 0,
                'displayRemainingAmount' => '0 đ',
            ];
        }
        $currentLevel = UserLevel::getByName($user->level ?? 'dong');
        $nextLevel = null;
        $remainingAmount = 0;
        $progressPercent = 0;

        if ($currentLevel) {
            $nextLevel = UserLevel::where('is_active', true)
                ->where('order', '>', $currentLevel->order)
                ->orderBy('order', 'asc')
                ->first();

            if ($nextLevel) {
                $remainingAmount = $nextLevel->min_deposit - ($user->total_deposit ?? 0);
                $currentDeposit = $user->total_deposit ?? 0;
                $currentLevelMinDeposit = $currentLevel->min_deposit ?? 0;
                $nextLevelMinDeposit = $nextLevel->min_deposit;
                $neededAmount = $nextLevelMinDeposit - $currentLevelMinDeposit;
                $progressAmount = max(0, $currentDeposit - $currentLevelMinDeposit);

                if ($neededAmount > 0) {
                    $progressPercent = min(100, max(0, ($progressAmount / $neededAmount) * 100));
                }
            }
        } else {
            $firstLevel = UserLevel::where('is_active', true)
                ->orderBy('order', 'asc')
                ->first();

            if ($firstLevel) {
                $nextLevel = $firstLevel;
                $remainingAmount = $firstLevel->min_deposit - ($user->total_deposit ?? 0);
                if ($firstLevel->min_deposit > 0) {
                    $progressPercent = min(
                        100,
                        max(0, (($user->total_deposit ?? 0) / $firstLevel->min_deposit) * 100)
                    );
                }
            }
        }

        // Tổng nạp lifetime
        $totalDeposit = $user->total_deposit ?? 0;
        $totalDepositDisplay = $totalDeposit;
        if ($selectedCurrency && $selectedCurrency->code !== 'VND' && $totalDeposit > 0) {
            $totalDepositDisplay = $selectedCurrency->convertFromVnd($totalDeposit);
        }

        // Tổng nạp tháng hiện tại
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();
        $totalDepositThisMonth = Deposit::where('user_id', $user->id)
            ->where('status', Deposit::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->sum('received_amount');

        $totalDepositThisMonthDisplay = $totalDepositThisMonth;
        if ($selectedCurrency && $selectedCurrency->code !== 'VND' && $totalDepositThisMonth > 0) {
            $totalDepositThisMonthDisplay = $selectedCurrency->convertFromVnd($totalDepositThisMonth);
        }

        // Remaining amount hiển thị
        $remainingAmountDisplay = $remainingAmount;
        if ($selectedCurrency && $selectedCurrency->code !== 'VND' && $remainingAmount > 0) {
            $remainingAmountDisplay = $selectedCurrency->convertFromVnd($remainingAmount);
        }

        // Tên cấp bậc
        $levelName = $currentLevel ? $currentLevel->name : ($user->level ?? 'Đồng');
        $displayLevelName = $currentLevel
            ? ($currentLevel->display_name ?? ucfirst($currentLevel->name))
            : ucfirst($user->level ?? 'dong');

        return [
            'currentLevel' => $currentLevel,
            'nextLevel' => $nextLevel,
            'remainingAmount' => $remainingAmount,
            'progressPercent' => $progressPercent,
            'levelName' => $levelName,
            'displayLevelName' => $displayLevelName,
            'totalDeposit' => $totalDeposit,
            'totalDepositDisplay' => $totalDepositDisplay,
            'totalDepositThisMonth' => $totalDepositThisMonth,
            'totalDepositThisMonthDisplay' => $totalDepositThisMonthDisplay,
            'remainingAmountDisplay' => $remainingAmountDisplay,
            'displayRemainingAmount' => null, // sẽ được format theo currency ở ngoài
        ];
    }

    /**
     * Get processed platforms data
     */
    private function getPlatformsData()
    {
        return Platform::where('is_active', true)
            ->select('id', 'name', 'icon', 'order', 'created_at')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
            ->get()
            ->map(fn($p) => $this->formatPlatformData($p))
            ->toArray();
    }

    /**
     * Get processed categories data
     */
    private function getCategoriesData()
    {
        return Category::where('is_active', true)
            ->select(['id', 'platform_id', 'name', 'is_active', 'order'])
            ->with(['platform:id,icon'])
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
            ->get()
            ->map(fn($c) => $this->formatCategoryData($c))
            ->toArray();
    }

    /**
     * Get processed and grouped services data
     */
    private function getServicesDataGrouped($userLevel, $selectedCurrency)
    {
        // Preload all price increases for the current user level to avoid N+1 query problem
        $levelPrices = \App\Models\ServiceLevelPrice::whereRaw('LOWER(level) = ?', [strtolower($userLevel)])
            ->pluck('price_increase_percent', 'service_id')
            ->toArray();
        $defaultIncrease = \App\Models\LevelPriceDefault::getPriceIncreasePercent($userLevel);

        // Chỉ lấy các cột cần thiết để giảm tải DB + băng thông
        $services = Service::where('is_active', true)
            ->select([
                'id',
                'service_id',
                'category_id',
                'provider_id',
                'name',
                'type',
                'min',
                'max',
                'rate',
                'desc',
                'average_completion_time',
                'refill',
                'cancel',
                'dripfeed',
                'is_active',
                'attributes',
                'created_at',
                'updated_at',
                'custom_id',
                'icon',
            ])
            ->with([
                'provider:id,pricing_type',
                'category.platform:id,icon',
            ])
            ->get();

        // Preload recent orders grouped by service_id to avoid N+1 queries for services
        $recentOrders = \App\Models\Order::query()
            ->where('created_at', '>=', now()->subDays(90))
            ->where(function ($q) {
                $q->whereNotNull('started_at')
                  ->orWhereIn('status', ['In progress', 'Processing', 'Completed', 'Partial']);
            })
            ->get(['id', 'service_id', 'created_at', 'started_at', 'updated_at', 'completed_at', 'status', 'quantity', 'remains'])
            ->groupBy('service_id');

        // Lấy thông số thời gian & tốc độ từ nhà cung cấp (web mẹ)
        $providerMetrics = $this->getProviderMetricsMap();

        $grouped = [];
        $all = [];

        foreach ($services as $service) {
            $increasePercent = $levelPrices[$service->id] ?? $defaultIncrease;
            $serviceOrders = $recentOrders->get($service->id);
            $serviceKey = $service->provider_id . '_' . $service->service_id;
            $parentMetrics = $providerMetrics[$serviceKey] ?? null;
            $data = $this->formatServiceData($service, $increasePercent, $selectedCurrency, $serviceOrders, $parentMetrics);
            $grouped[$service->category_id][] = $data;
            $all[] = $data;
        }

        return ['all' => $all];
    }

    /**
     * Get selected currency from session or default
     */
    private function getSelectedCurrency()
    {
        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }
        return $selectedCurrency ?: Currency::getDefault();
    }

    /**
     * Format platform data for response
     */
    private function formatPlatformData($platform)
    {
        $data = [
            'id' => $platform->id,
            'name' => $platform->name,
            'order' => $platform->order,
        ];

        if ($platform->icon) {
            $iconPath = trim($platform->icon);
            if (!empty($iconPath)) {
                $data['icon'] = filter_var($iconPath, FILTER_VALIDATE_URL)
                    ? $iconPath
                    : asset(ltrim($iconPath, '/'));
            } else {
                $data['icon'] = null;
            }
        } else {
            $data['icon'] = null;
        }

        return $data;
    }

    /**
     * Format category data for response
     */
    private function formatCategoryData($category)
    {
        $data = [
            'id' => $category->id,
            'platform_id' => $category->platform_id,
            'name' => $category->name,
            'slug' => Str::slug($category->name),
            'is_active' => $category->is_active,
            'order' => $category->order,
        ];

        if ($category->platform && $category->platform->icon) {
            $iconPath = trim($category->platform->icon);
            if (!empty($iconPath)) {
                $data['icon'] = filter_var($iconPath, FILTER_VALIDATE_URL)
                    ? $iconPath
                    : asset(ltrim($iconPath, '/'));
            } else {
                $data['icon'] = null;
            }
        } else {
            $data['icon'] = null;
        }

        return $data;
    }

    /**
     * Format service data for response
     */
    private function formatServiceData($service, $increasePercent, $selectedCurrency, $serviceOrders = null, $parentMetrics = null)
    {
        $serviceMetrics = $this->getServiceMetrics($service, $serviceOrders, $parentMetrics);
        // Calculate rate with level increase
        $baseRate = $service->rate;
        $finalRate = $baseRate;
        if ($increasePercent > 0) {
            $finalRate = $baseRate * (1 + ($increasePercent / 100));
        }

        // Calculate rate display
        $currencyCode = 'VND';
        if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
            $rateDisplay = $selectedCurrency->convertFromVnd($finalRate);
            $currencyCode = $selectedCurrency->code;
        } else {
            $rateDisplay = $finalRate;
        }

        $data = [
            'id' => $service->id,
            'service_id' => $service->service_id,
            'custom_id' => $service->custom_id,
            'category_id' => $service->category_id,
            'platform_id' => $service->category && $service->category->platform
                ? $service->category->platform->id
                : null,
            'name' => $service->name,
            'type' => $service->type,
            'min' => (string) $service->min,
            'max' => (string) $service->max,
            'rate' => $finalRate,
            'rate_display' => $rateDisplay,
            'currency' => $currencyCode,
            'desc' => $service->desc ?? '',
            'average_time' => $service->formatted_average_completion_time ?? '-',
            'formatted_average_completion_time' => $service->formatted_average_completion_time ?? '-',
            'average_completion_time' => $service->average_completion_time ?? 0,
            'start_time' => $serviceMetrics['start_time'],
            'delivery_speed' => $serviceMetrics['delivery_speed'],
            'refill' => $service->refill ?? false,
            'cancel' => $service->cancel ?? false,
            'dripfeed' => $service->dripfeed ?? false,
            'is_active' => $service->is_active ?? true,
            'attributes' => $service->attributes_array,
            'created_at' => $service->created_at,
            'updated_at' => $service->updated_at,
        ];

        $data['pricing_type'] = $service->provider ? $service->provider->pricing_type : 'per_1000';

        // Add icon
        if ($service->icon) {
            $iconPath = trim($service->icon);
            if (!empty($iconPath)) {
                $data['icon'] = (str_starts_with($iconPath, 'http') || str_starts_with($iconPath, '//'))
                    ? $iconPath
                    : asset(ltrim($iconPath, '/'));
            } else {
                $data['icon'] = null;
            }
        } elseif ($service->category && $service->category->platform && $service->category->platform->icon) {
            $iconPath = trim($service->category->platform->icon);
            if (!empty($iconPath)) {
                $data['icon'] = filter_var($iconPath, FILTER_VALIDATE_URL)
                    ? $iconPath
                    : asset(ltrim($iconPath, '/'));
            } else {
                $data['icon'] = null;
            }
        } else {
            $data['icon'] = null;
        }

        return $data;
    }

    /**
     * Calculate service performance from provider metrics (web mẹ) and real orders.
     */
    private function getServiceMetrics($service, $orders = null, $parentMetrics = null): array
    {
        $serviceId = is_object($service) ? $service->id : $service;
        $locale = app()->getLocale();

        if ($orders === null) {
            $orders = \App\Models\Order::query()
                ->where('service_id', $serviceId)
                ->where('created_at', '>=', now()->subDays(90))
                ->where(function ($q) {
                    $q->whereNotNull('started_at')
                      ->orWhereIn('status', ['In progress', 'Processing', 'Completed', 'Partial']);
                })
                ->get(['created_at', 'started_at', 'updated_at', 'completed_at', 'status', 'quantity', 'remains']);
        }

        $startDurations = collect();
        $completedOrders = collect();

        foreach ($orders as $order) {
            $created = $order->created_at ? \Illuminate\Support\Carbon::parse($order->created_at) : null;
            $started = $order->started_at ? \Illuminate\Support\Carbon::parse($order->started_at) : null;
            $updated = $order->updated_at ? \Illuminate\Support\Carbon::parse($order->updated_at) : null;
            $completed = $order->completed_at ? \Illuminate\Support\Carbon::parse($order->completed_at) : null;

            // Start time duration from order creation to when it started/updated
            if ($started && $created && $started->greaterThanOrEqualTo($created)) {
                $startDurations->push($started->diffInSeconds($created));
            } elseif ($created && $updated && $updated->greaterThanOrEqualTo($created) && in_array($order->status, ['In progress', 'Processing', 'Completed', 'Partial'])) {
                $diff = $updated->diffInSeconds($created);
                if ($diff > 0) {
                    $startDurations->push($diff);
                }
            } elseif ($created && $completed && $completed->greaterThanOrEqualTo($created)) {
                $diff = $completed->diffInSeconds($created);
                if ($diff > 0) {
                    $startDurations->push(min(600, $diff));
                }
            }

            if (in_array($order->status, ['Completed', 'Partial']) && $completed && $created && $order->quantity > 0) {
                $completedOrders->push([
                    'delivered' => max(0, (int) $order->quantity - (int) ($order->remains ?? 0)),
                    'seconds' => max(60, $completed->diffInSeconds($created)),
                ]);
            }
        }

        $startSeconds = $startDurations->isNotEmpty() ? (int) round($startDurations->avg()) : null;

        // Delivery speed from real orders
        $totalDelivered = 0;
        $totalDays = 0;
        foreach ($completedOrders as $item) {
            $totalDelivered += $item['delivered'];
            $totalDays += max($item['seconds'] / 86400, 1 / 1440);
        }
        $perDay = $totalDays > 0 ? (int) round($totalDelivered / $totalDays) : null;

        // 1. TỐC ĐỘ (SPEED):
        // Ưu tiên 1: Lấy chuẩn từ web mẹ (nhà cung cấp / provider API)
        $deliverySpeed = null;
        if (!empty($parentMetrics['speed'])) {
            $deliverySpeed = $this->translateMetricText($parentMetrics['speed'], $locale);
        }

        // Ưu tiên 2: Nếu mẹ không có hoặc trả về N/A, tính theo dữ liệu đơn hàng thật
        if (!$deliverySpeed && $perDay !== null) {
            $deliverySpeed = $this->formatMetricQuantity($perDay);
        }

        // Ưu tiên 3: Nếu đơn hàng chưa có, bóc tách từ tên dịch vụ
        if (!$deliverySpeed) {
            $sourceSpeed = $this->extractSourceSpeed($service);
            if ($sourceSpeed) {
                $formatted = str_starts_with($sourceSpeed, '≈') ? $sourceSpeed : '≈ ' . $sourceSpeed;
                $deliverySpeed = $this->translateMetricText($formatted, $locale);
            }
        }

        // 2. THỜI GIAN BẮT ĐẦU (START TIME):
        // Ưu tiên 1: Lấy chuẩn từ web mẹ (nhà cung cấp / provider API)
        $startTime = null;
        if (!empty($parentMetrics['start_time'])) {
            $startTime = $this->translateMetricText($parentMetrics['start_time'], $locale);
        }

        // Ưu tiên 2: Tính từ đơn hàng thật
        if (!$startTime && $startSeconds !== null) {
            $startTime = $this->formatMetricMinutes($startSeconds);
        }

        // Ưu tiên 3: Bóc tách từ tên/mô tả hoặc fallback
        if (!$startTime && is_object($service)) {
            $text = ($service->name ?? '') . ' | ' . strip_tags($service->desc ?? '');
            if (preg_match('/(?:Start|Bắt\s*đầu)\s*:\s*([^\|,\(\)\[\]\<\>\n\r]+)/i', $text, $matches)) {
                $val = trim($matches[1]);
                $val = preg_replace('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]+/u', '', $val);
                $startTime = '≈ ' . trim($val);
            } else {
                $startTime = $locale === 'en' ? '≈ 0 - 15 mins' : '≈ 0 - 15 phút';
            }
        }

        return [
            'start_time' => $startTime,
            'delivery_speed' => $deliverySpeed,
        ];
    }

    /**
     * Lấy thông số từ API của các nhà cung cấp (web mẹ) và lưu cache 30 phút.
     */
    private function getProviderMetricsMap(): array
    {
        return Cache::remember('provider_services_metrics_map', 1800, function () {
            $metrics = [];
            $providers = \App\Models\Provider::whereNotNull('api_key')
                ->whereNotNull('domain')
                ->get();

            foreach ($providers as $provider) {
                try {
                    $domain = rtrim($provider->domain, '/');
                    if (!str_ends_with($domain, '/api/v2')) {
                        $domain .= '/api/v2';
                    }
                    $response = Http::timeout(8)->asForm()->post($domain, [
                        'key' => $provider->api_key,
                        'action' => 'services',
                    ]);
                    if ($response->successful()) {
                        $services = $response->json();
                        if (is_array($services)) {
                            foreach ($services as $item) {
                                $apiServiceId = $item['service'] ?? null;
                                if ($apiServiceId !== null) {
                                    $key = $provider->id . '_' . $apiServiceId;
                                    $metrics[$key] = [
                                        'speed' => !empty($item['speed']) && !in_array(strtolower(trim($item['speed'])), ['n/a', '-', '--', 'null']) ? trim($item['speed']) : null,
                                        'start_time' => !empty($item['start_time']) && !in_array(strtolower(trim($item['start_time'])), ['n/a', '-', '--', 'null']) ? trim($item['start_time']) : null,
                                        'avg_time' => !empty($item['avg_time']) && !in_array(strtolower(trim($item['avg_time'])), ['n/a', '-', '--', 'null']) ? trim($item['avg_time']) : null,
                                    ];
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning('Lỗi lấy metrics từ provider: ' . $e->getMessage());
                }
            }

            return $metrics;
        });
    }

    /**
     * Dịch các đơn vị thời gian từ tiếng Anh sang tiếng Việt
     */
    private function translateMetricText(?string $text, string $locale = 'vi'): ?string
    {
        if (empty($text) || in_array(strtolower(trim($text)), ['n/a', '-', '--', 'null'])) {
            return null;
        }
        $text = trim($text);

        // Chuẩn hóa /Day, /Ngày, /day thành /D theo yêu cầu
        $text = preg_replace('/\/(?:Day|Days|Ngày|ngày|day)\b/iu', '/D', $text);

        if ($locale !== 'vi') {
            return $text;
        }

        $replacements = [
            '/\b(hours?|hrs?)\b/i' => 'giờ',
            '/\b(minutes?|mins?)\b/i' => 'phút',
            '/\b(seconds?|secs?)\b/i' => 'giây',
            '/\b(days?)\b/i' => 'ngày',
        ];

        return preg_replace(array_keys($replacements), array_values($replacements), $text);
    }

    /**
     * Bóc tách tốc độ từ thông tin nguồn của dịch vụ (name, api_service_name, desc)
     */
    private function extractSourceSpeed($service): ?string
    {
        if (!is_object($service)) {
            return null;
        }

        $text = strip_tags(($service->name ?? '') . ' | ' . ($service->api_service_name ?? '') . ' | ' . ($service->desc ?? ''));

        // 1. Explicit "Speed: ..." or "Tốc độ: ..."
        if (preg_match('/(?:Speed|Tốc\s*độ)\s*:\s*([^\|,()\[\]<>\r\n]+)/iu', $text, $m)) {
            $val = trim($m[1]);
            $val = preg_replace('/[\x{1F300}-\x{1F9FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]+/u', '', $val);
            $val = trim($val);
            if (!empty($val) && !in_array(strtolower($val), ['n/a', '-', '--', 'none', 'unknown'])) {
                return $val;
            }
        }

        // 2. Standalone speed tokens: e.g. "1-5K/D", "100K/D", "10K/Days", "50k/Day", "10K/H", "500/D", "1M/Day", "Up to 50K/D"
        if (preg_match('/\b(?:Up\s*to\s*)?(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?\s*[KkMm]?\s*\/\s*(?:D|Days?|H|Hours?|Ngày|Giờ))\b/iu', $text, $m)) {
            return trim($m[1]);
        }

        // 3. "Day 10K", "Days 50K", "Ngày 10K"
        if (preg_match('/\b(?:Day|Days|Ngày)\s*(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?\s*[KkMm]?)\b/iu', $text, $m)) {
            return trim($m[1]) . '/D';
        }

        // 4. "Speed ... /Day" or "Speed ... /Ngày"
        if (preg_match('/(?:Speed|Tốc\s*độ)[^\w\d]*(\d+(?:\.\d+)?(?:\s*-\s*\d+(?:\.\d+)?)?\s*[KkMm]?(?:\s*\/\s*(?:D|Days?|H|Hours?|Ngày|Giờ))?)/iu', $text, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function formatMetricMinutes(int $seconds): string
    {
        if ($seconds < 60) {
            $sec = $seconds > 0 ? $seconds : 30;
            return '≈ ' . $sec . ' ' . (app()->getLocale() === 'en' ? 'seconds' : 'giây');
        }
        if ($seconds < 3600) {
            $minutes = max(1, (int) round($seconds / 60));
            return '≈ ' . $minutes . ' ' . (app()->getLocale() === 'en' ? ($minutes > 1 ? 'mins' : 'min') : 'phút');
        }
        $hours = round($seconds / 3600, 1);
        $value = fmod($hours, 1.0) === 0.0 ? (string) (int) $hours : number_format($hours, 1, '.', '');
        return '≈ ' . $value . ' ' . (app()->getLocale() === 'en' ? ($hours > 1 ? 'hours' : 'hour') : 'giờ');
    }

    private function formatMetricQuantity(int $quantity): string
    {
        $value = $quantity >= 1000 ? number_format($quantity / 1000, 1, '.', '') . 'K' : number_format($quantity, 0, '.', ',');
        return '≈ ' . $value . '/D';
    }



    /**
     * API v2: action=add (đặt hàng) | action=cancel (hủy đơn). POST /api/v2
     */
    public function submitOrder(Request $request)
    {
        if ($request->input('action') === 'cancel') {
            return app(OrderController::class)->cancel($request);
        }
        if ($request->input('action') === 'refill') {
            return app(OrderController::class)->refill($request);
        }

        try {
            // API giống nhà cung cấp: chấp nhận "service" hoặc "service_id"
            $serviceInput = $request->input('service') ?? $request->input('service_id');
            if ($serviceInput !== null && $serviceInput !== '') {
                $serviceInput = is_string($serviceInput) ? trim($serviceInput) : $serviceInput;
                $site = Site::getCurrentSite();
                // Prioritize local ID (id) over provider's ID (service_id)
                $query = Service::where('id', $serviceInput);
                if ($site && $site->id) {
                    $query->where('site_id', $site->id);
                }
                $foundService = $query->first();

                if (!$foundService) {
                    $query2 = Service::where('service_id', $serviceInput);
                    if ($site && $site->id) {
                        $query2->where('site_id', $site->id);
                    }
                    $foundService = $query2->first();
                }

                if ($foundService) {
                    // Mapped to local ID
                    $request->merge(['service_id' => $foundService->id]);
                } else {
                    $request->merge(['service_id' => $serviceInput]);
                }
            }

            $user = Auth::user();

            // Check if email verification is required (from site settings)
            $site = Site::getCurrentSite();
            $emailVerificationRequired = $site ? ($site->email_verification_required ?? true) : true;

            /*
            if ($emailVerificationRequired && !$user->hasVerifiedEmail()) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Email chưa được xác thực',
                    'message' => 'Vui lòng xác thực email trước khi đặt hàng. Vui lòng kiểm tra hộp thư và click vào link xác thực, hoặc <a href="' . route('client.account') . '" style="color: #4680ff; text-decoration: underline;">gửi lại email xác thực</a>.',
                ], 403);
            }
            */

            // Check if terms are accepted
            if (!$user->hasAcceptedTerms()) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Chưa đồng ý điều khoản',
                    'message' => 'Vui lòng đồng ý với điều khoản sử dụng trước khi đặt hàng. <a href="' . route('terms') . '" style="color: #4680ff; text-decoration: underline;">Xem điều khoản</a>.',
                ], 403);
            }

            // Validate service_id: ID dịch vụ từ website (cột id), scope theo site hiện tại
            $serviceIdRule = Rule::exists('services', 'id');
            if ($site && $site->id) {
                $serviceIdRule = $serviceIdRule->where('site_id', $site->id);
            }

            // Check if payment PIN is required (from site settings)
            $paymentPinRequired = $site ? ($site->payment_pin_required ?? true) : true;

            if ($paymentPinRequired) {
                // Check if payment PIN is set
                if (!$user->hasPaymentPin()) {
                    return response()->json([
                        'status' => 'error',
                        'title' => 'Chưa đặt mã PIN',
                        'message' => 'Bạn cần đặt mã PIN thanh toán trước khi đặt hàng. <a href="' . route('client.account') . '#profile-tab-2" style="color: #4680ff; text-decoration: underline;">Đặt mã PIN ngay</a>.',
                    ], 403);
                }

                $validator = Validator::make($request->all(), [
                    'service_id' => ['required', $serviceIdRule],
                    'link' => 'required',
                    'payment_pin' => 'required|string|size:6',
                ], [
                    'service_id.required' => 'Vui lòng chọn dịch vụ',
                    'service_id.exists' => 'Dịch vụ không tồn tại',
                    'link.required' => 'Vui lòng nhập liên kết hoặc UID',
                    'payment_pin.required' => 'Vui lòng nhập mã PIN thanh toán',
                    'payment_pin.size' => 'Mã PIN phải có 6 chữ số',
                ]);
                if ($validator->fails()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => implode('. ', $validator->errors()->all()),
                    ], 422);
                }

                // Verify payment PIN
                if (!$user->verifyPaymentPin($request->payment_pin)) {
                    return response()->json([
                        'status' => 'error',
                        'title' => 'Mã PIN không chính xác',
                        'message' => 'Mã PIN thanh toán không chính xác. Vui lòng thử lại.',
                    ], 422);
                }
            } else {
                $validator = Validator::make($request->all(), [
                    'service_id' => ['required', $serviceIdRule],
                    'link' => 'required',
                ], [
                    'service_id.required' => 'Vui lòng chọn dịch vụ',
                    'service_id.exists' => 'Dịch vụ không tồn tại',
                    'link.required' => 'Vui lòng nhập liên kết hoặc UID',
                ]);
                if ($validator->fails()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => implode('. ', $validator->errors()->all()),
                    ], 422);
                }
            }

            // Get service by local ID
            $service = Service::with('provider')->findOrFail($request->service_id);

            $submittedLinks = preg_split('/\r\n|\r|\n/', trim((string) $request->link));
            $submittedLinks = array_values(array_filter(array_map('trim', $submittedLinks)));
            if (count($submittedLinks) !== 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Mỗi yêu cầu chỉ được chứa một liên kết. Vui lòng dùng chế độ Mua nhiều link.',
                ], 422);
            }
            if (preg_match('/^\s*(javascript|vbscript|data):/i', $submittedLinks[0])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Liên kết không hợp lệ.',
                ], 422);
            }
            $request->merge(['link' => $submittedLinks[0]]);

            if (!$service->is_active) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Dịch vụ này không khả dụng.',
                ], 400);
            }

            $provider = $service->provider;
            if (!$provider || !$provider->is_active) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Nhà cung cấp không khả dụng.',
                ], 400);
            }

            // Get user level and calculate rate with level increase
            $userLevel = $user->level ?? 'dong';
            $baseRate = $service->rate; // Base rate in VND
            $increasePercent = ServiceLevelPrice::getPriceIncreasePercent($service->id, $userLevel);
            $finalRate = $baseRate;
            if ($increasePercent > 0) {
                $finalRate = $baseRate * (1 + ($increasePercent / 100));
            }

            // Chuẩn hóa và validate quantity phía backend (không phụ thuộc 100% JS)
            // Ép kiểu int, không cho âm, và giới hạn trên để tránh overflow / đặt nhầm quá lớn
            $rawQuantity = $request->quantity;
            $quantity = (int) ($rawQuantity ?? 0);
            if ($quantity < 0) {
                $quantity = 0;
            }

            // Lấy min / max từ service (nếu có) để đảm bảo đúng rule backend
            $serviceMin = (int) ($service->min ?? 0);
            $serviceMax = (int) ($service->max ?? 0);

            if ($serviceMin > 0 && $quantity < $serviceMin) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số lượng tối thiểu cho dịch vụ này là ' . number_format($serviceMin, 0, ',', '.') . '.',
                ], 422);
            }

            if ($serviceMax > 0 && $quantity > $serviceMax) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số lượng tối đa cho dịch vụ này là ' . number_format($serviceMax, 0, ',', '.') . '.',
                ], 422);
            }

            // Giới hạn hard limit để tránh quantity cực lớn (ví dụ gửi nhầm thêm vài số 0)
            $hardMaxQuantity = 1000000000; // 1 tỷ đơn vị — đủ lớn nhưng tránh overflow
            if ($quantity > $hardMaxQuantity) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số lượng vượt quá giới hạn cho phép. Vui lòng nhập lại.',
                ], 422);
            }

            // Calculate total multiplier (Drip-feed needs full payment upfront)
            $multiplier = 1;
            if ($request->has('is_dripfeed') && $request->is_dripfeed) {
                $multiplier = (int) ($request->runs ?? 1);
            }

            // Calculate price with level increase
            // Rate trong DB luôn được lưu theo per_1000 (đã chuẩn hóa khi import)
            // Nên luôn tính giá theo công thức: (rate * quantity * multiplier) / 1000
            $price = ($finalRate * $quantity * $multiplier) / 1000;

            // Round price to 2 decimal places
            $price = round($price, 2);

            // Check balance (initial check before transaction)
            if ($price > $user->balance) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số dư không đủ. Số dư hiện tại: ' . number_format($user->balance, 0, ',', '.') . '₫. Tổng tiền cần thanh toán: ' . number_format($price, 0, ',', '.') . '₫',
                ], 400);
            }

            // Prepare API request data
            $apiData = [
                'key' => $provider->api_key,
                'action' => 'add',
                'service' => $service->service_id,
                'link' => $request->link,
            ];

            // Add fields based on service type
            $serviceType = $service->type;

            if ($serviceType === 'Package') {
                // Package - no quantity
            } else if ($serviceType === 'SEO') {
                $apiData['quantity'] = $quantity;
                $apiData['keywords'] = $request->keywords ?? '';
            } else if ($serviceType === 'Custom Comments') {
                $apiData['quantity'] = $quantity;
                $apiData['comments'] = $request->comments ?? '';
            } else if ($serviceType === 'Custom Comments Package') {
                $apiData['comments'] = $request->comments ?? '';
            } else if ($serviceType === 'Mentions Hashtag') {
                $apiData['quantity'] = $quantity;
                $apiData['hashtag'] = $request->hashtag ?? '';
            } else if ($serviceType === 'Mentions with Hashtags') {
                $apiData['quantity'] = $quantity;
                $apiData['usernames'] = $request->usernames ?? '';
                $apiData['hashtags'] = $request->hashtags ?? '';
            } else if ($serviceType === 'Mentions Custom List') {
                $apiData['quantity'] = $quantity;
                $apiData['usernames'] = $request->usernames ?? '';
            } else if ($serviceType === 'Mentions User Followers') {
                $apiData['quantity'] = $quantity;
                $apiData['username'] = $request->username ?? '';
            } else if ($serviceType === 'Mentions Media Likers') {
                $apiData['quantity'] = $quantity;
                $apiData['media'] = $request->media ?? '';
            } else if ($serviceType === 'Comment Likes') {
                $apiData['quantity'] = $quantity;
                $apiData['username'] = $request->comment_likes_username ?? '';
            } else if ($serviceType === 'Poll') {
                $apiData['quantity'] = $quantity;
                $apiData['answer_number'] = $request->answer_number ?? '';
            } else if ($serviceType === 'Comment Replies') {
                $apiData['username'] = $request->comment_replies_username ?? '';
                $apiData['comments'] = $request->comment_replies_comments ?? '';
            } else if ($serviceType === 'Invites from Groups') {
                $apiData['quantity'] = $quantity;
                $apiData['groups'] = $request->groups ?? '';
            } else if ($serviceType === 'Subscriptions') {
                $apiData['username'] = $request->subscription_username ?? '';
                $apiData['min'] = $request->min_posts ?? 100;
                $apiData['max'] = $request->max_posts ?? 110;
                if ($request->has('posts') && $request->posts != '0') {
                    $apiData['posts'] = $request->posts;
                }
                if ($request->has('old_posts') && $request->old_posts != '0') {
                    $apiData['old_posts'] = $request->old_posts;
                }
                $apiData['delay'] = $request->delay ?? 30;
                if ($request->has('expiry') && !empty($request->expiry)) {
                    $apiData['expiry'] = $request->expiry;
                }
            } else if ($serviceType === 'Web Traffic') {
                $apiData['quantity'] = $quantity;
                $apiData['country'] = $request->country ?? 'US';
                $apiData['device'] = $request->device ?? '1';
                $apiData['type_of_traffic'] = $request->type_of_traffic ?? '1';
                if ($request->type_of_traffic == '1') {
                    $apiData['google_keyword'] = $request->google_keyword ?? '';
                } else if ($request->type_of_traffic == '2') {
                    $apiData['referring_url'] = $request->referring_url ?? '';
                }
            } else {
                // Default - quantity only
                $apiData['quantity'] = $quantity;
            }

            // Check if scheduled order
            $isScheduled = false;
            $scheduledTime = null;
            if ($request->has('schedule_time') && $request->schedule_time) {
                try {
                    $scheduledTime = Carbon::parse($request->schedule_time);
                    if ($scheduledTime > now()) {
                        $isScheduled = true;
                    }
                } catch (\Exception $e) {
                    // Invalid date, ignore
                }
            }

            // Check if dripfeed order
            $isDripfeed = false;
            $dripfeedRuns = null;
            $dripfeedInterval = null;
            $dripfeedNextRun = null;

            if ($request->has('is_dripfeed') && $request->is_dripfeed) {
                $isDripfeed = true;
                $dripfeedRuns = (int) ($request->runs ?? 1);
                $dripfeedInterval = (int) ($request->interval ?? 1);

                // If scheduled, calculate next run after scheduled time, otherwise use now
                if ($isScheduled && $scheduledTime) {
                    $dripfeedNextRun = $scheduledTime->copy()->addMinutes($dripfeedInterval);
                } else {
                    $dripfeedNextRun = now()->addMinutes($dripfeedInterval);
                }

                // Add dripfeed to API data
                $apiData['runs'] = $dripfeedRuns;
                $apiData['interval'] = $dripfeedInterval;
            }

            // Check if repeat order
            $isRepeat = false;
            $repeatCount = null;
            $repeatInterval = null;

            if ($request->has('is_repeat') && $request->is_repeat) {
                $isRepeat = true;
                $repeatCount = (int) ($request->repeat_count ?? 1);
                $repeatInterval = (int) ($request->repeat_interval ?? 0);
            }

            // If scheduled, don't call API immediately - save order as scheduled
            if ($isScheduled) {
                // Use database transaction with row locking to prevent race condition
                return DB::transaction(function () use ($user, $price, $service, $provider, $request, $serviceType, $quantity, $apiData, $isScheduled, $scheduledTime, $isDripfeed, $dripfeedRuns, $dripfeedInterval, $dripfeedNextRun, $isRepeat, $repeatCount, $repeatInterval, $baseRate) {
                    // Lock user row for update to prevent concurrent balance modifications
                    $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

                    if (!$lockedUser) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Không tìm thấy thông tin người dùng.',
                        ], 404);
                    }

                    // Check balance again after locking (to prevent race condition)
                    if ($price > $lockedUser->balance) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Số dư không đủ. Số dư hiện tại: ' . number_format($lockedUser->balance, 0, ',', '.') . '₫. Tổng tiền cần thanh toán: ' . number_format($price, 0, ',', '.') . '₫',
                        ], 400);
                    }

                    // Deduct balance immediately even for scheduled orders
                    $balanceBefore = $lockedUser->balance;
                    $lockedUser->balance -= $price;
                    $lockedUser->save();

                    // Record cashflow - lưu vào $cashflow để update sau khi có order ID
                    $cashflow = Cashflow::createRecord(
                        $lockedUser,
                        Cashflow::TYPE_ORDER,
                        -$price,
                        "Đặt hàng dịch vụ (đặt lịch): {$service->name}",
                        null,
                        'Order',
                        $balanceBefore // Pass balance_before explicitly
                    );

                    // Generate website order code
                    $websiteOrderCode = Order::generateOrderCode();

                    // Save comments
                    $comments = null;
                    if ($serviceType === 'Custom Comments' || $serviceType === 'Custom Comments Package') {
                        $comments = $request->comments ?? '';
                    } else if ($serviceType === 'Comment Replies') {
                        $comments = $request->comment_replies_comments ?? '';
                    }

                    // Create scheduled order (status = Pending, will be processed by cronjob)
                    $order = Order::create([
                        'user_id' => $lockedUser->id,
                        'service_id' => $service->id,
                        'provider_id' => $provider->id,
                        'service_name' => $service->name, // Backup tên dịch vụ
                        'service_api_id' => $service->service_id, // Backup service ID từ API
                        'order_id' => $websiteOrderCode,
                        'api_order_id' => null, // Will be set when cronjob processes it
                        'link' => $request->link,
                        'comments' => $comments,
                        'status' => 'Pending',
                        'charge' => $price,
                        'base_rate' => $baseRate, // Lưu giá gốc tại thời điểm tạo đơn
                        'quantity' => $quantity,
                        'start_count' => 0,
                        'remains' => 0,
                        'api_data' => $apiData, // Store API data for later use
                        'api_response' => null, // Will be set when cronjob processes it
                        'scheduled_time' => $scheduledTime,
                        'is_scheduled' => true,
                        'is_dripfeed' => $isDripfeed,
                        'dripfeed_runs' => $dripfeedRuns,
                        'dripfeed_interval' => $dripfeedInterval,
                        'dripfeed_current_run' => 0,
                        'dripfeed_next_run' => $dripfeedNextRun,
                        'is_repeat' => $isRepeat,
                        'repeat_count' => $repeatCount,
                        'repeat_interval' => $repeatInterval,
                        'repeat_current_count' => 0,
                        'repeat_parent_order_id' => null,
                    ]);

                    // Update cashflow with order reference - dùng $cashflow variable trực tiếp, KHÔNG query lại
                    // (tránh bug match nhầm cashflow cũ khi có concurrent requests)
                    if ($cashflow) {
                        $cashflow->reference_id = $order->id;
                        $cashflow->description = "Đặt hàng dịch vụ (đặt lịch): {$service->name} - Mã đơn: #{$websiteOrderCode}";
                        $cashflow->save();
                    }

                    $lockedUser->refresh();

                    // Send order success email notification
                    try {
                        MailHelper::sendOrderSuccessNotification($order->fresh()->load(['service.category']), $lockedUser->fresh());
                    } catch (\Exception $e) {
                        // Silent fail - don't block order creation if email fails
                    }

                    // Send Telegram order notification
                    try {
                        $site = Site::getCurrentSite();
                        if ($site && $site->telegram_enabled) {
                            TelegramHelper::sendApiOrderNotification($order->fresh()->load(['service', 'provider']), $lockedUser->fresh(), $site);
                        }
                    } catch (\Exception $e) {
                        // Silent fail - don't block order creation if Telegram fails
                    }

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Đã đặt hàng thành công! Đơn hàng sẽ được xử lý vào lúc ' . $scheduledTime->format('d/m/Y H:i:s'),
                        'order_id' => $websiteOrderCode,
                        'balance' => $lockedUser->balance,
                        'scheduled' => true,
                        'scheduled_time' => $scheduledTime->format('Y-m-d H:i:s'),
                    ]);
                });
            }

            // For non-scheduled orders: Lock user, check balance, and deduct BEFORE calling API
            // This ensures that if balance is insufficient, API won't be called
            return DB::transaction(function () use ($user, $price, $service, $provider, $request, $serviceType, $quantity, $apiData, $isDripfeed, $dripfeedRuns, $dripfeedInterval, $dripfeedNextRun, $isRepeat, $repeatCount, $repeatInterval, $baseRate) {
                // Lock user row for update to prevent concurrent balance modifications
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

                if (!$lockedUser) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Không tìm thấy thông tin người dùng.',
                    ], 404);
                }

                // Check balance again after locking (to prevent race condition)
                if ($price > $lockedUser->balance) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Số dư không đủ. Số dư hiện tại: ' . number_format($lockedUser->balance, 0, ',', '.') . '₫. Tổng tiền cần thanh toán: ' . number_format($price, 0, ',', '.') . '₫',
                    ], 400);
                }

                // Deduct balance BEFORE calling API to prevent API call if insufficient balance
                $balanceBefore = $lockedUser->balance;
                $lockedUser->balance -= $price;
                $lockedUser->save();

                // Record cashflow (will be updated after order creation)
                $cashflow = Cashflow::createRecord(
                    $lockedUser,
                    Cashflow::TYPE_ORDER,
                    -$price, // Negative amount for order
                    "Đặt hàng dịch vụ: {$service->name}",
                    null, // Will be updated after order is created
                    'Order',
                    $balanceBefore // Pass balance_before explicitly
                );

                $currentSite = Site::getCurrentSite();
                $usesParentApi = $currentSite && $currentSite->mother_api_key && $currentSite->parent_site_id;

                if ($provider->domain === 'manual') {
                    $apiOrderId = null;
                    $orderStatus = 'Pending';
                    $apiResponse = ['status' => 'success', 'message' => 'Đơn tay - Xử lý nội bộ'];
                    $cancelNote = null;
                } else {
                    if ($usesParentApi) {
                        $parentSite = Site::find($currentSite->parent_site_id);
                        $scheme = request()->getScheme();
                        $parentApiUrl = $parentSite ? ($scheme . '://' . $parentSite->domain . '/api/v2') : null;

                        if (!$parentApiUrl) {
                            $lockedUser->balance += $price;
                            $lockedUser->save();
                            if ($cashflow)
                                $cashflow->delete();

                            return response()->json([
                                'status' => 'error',
                                'message' => 'Không thể xác định API của site cha. Vui lòng liên hệ quản trị viên.',
                            ], 500);
                        }

                        // Chuẩn bị payload gọi parent API (SMM panel standard /api/v2 format)
                        $parentApiData = array_merge($apiData, [
                            'key' => $currentSite->mother_api_key,
                            'action' => 'add',
                        ]);
                        // Ghi đè service ID bằng service_id của service hiện tại
                        // (parent site dùng cùng service_id nếu đã sync)
                        $parentApiData['service'] = $service->service_id;

                        $response = Http::timeout(30)->asForm()->post($parentApiUrl, $parentApiData);
                    } else {
                        // Gọi provider API trực tiếp (main site hoặc child site không có parent)
                        $apiUrl = rtrim($provider->domain, '/');
                        if (!str_ends_with($apiUrl, '/api/v2')) {
                            $apiUrl .= '/api/v2';
                        }
                        $httpRequest = Http::asForm()->connectTimeout(15)->timeout(60)
                            ->withOptions(['force_ip_resolve' => 'v4']);
                        $proxy = trim((string) env('API_PROXY', ''));
                        if ($proxy !== '') $httpRequest = $httpRequest->withOptions(['proxy' => $proxy]);
                        $response = $httpRequest->post($apiUrl, $apiData);
                    }

                    if (!$response->successful()) {
                        // API call failed - refund the deducted balance
                        $lockedUser->balance += $price;
                        $lockedUser->save();

                        // Delete the cashflow record
                        if ($cashflow) {
                            $cashflow->delete();
                        }

                        // Try to parse the error message from the child panel or provider
                        $errorMessage = 'Lỗi kết nối nhà cung cấp. Vui lòng thử lại sau.';
                        $bodyData = json_decode($response->body(), true);
                        if (is_array($bodyData) && isset($bodyData['error'])) {
                            $errorMessage = $bodyData['error'];
                        } elseif (is_array($bodyData) && isset($bodyData['message'])) {
                            $errorMessage = $bodyData['message'];
                        }

                        return response()->json([
                            'status' => 'error',
                            'message' => $errorMessage,
                        ], 400);
                    }

                    $apiBody = $response->body();
                    $apiResponse = $response->json() ?? ['raw_response' => $apiBody];

                    // Các provider chuẩn dùng `order`, nhưng một số provider
                    // trả về `order_id` hoặc bọc mã đơn trong `data`.
                    $providerOrderId = $apiResponse['order']
                        ?? $apiResponse['order_id']
                        ?? ($apiResponse['data']['order'] ?? null)
                        ?? ($apiResponse['data']['order_id'] ?? null);

                    if ($providerOrderId !== null && $providerOrderId !== '') {
                        // Order created successfully at provider
                        $apiOrderId = (string) $providerOrderId;
                        $orderStatus = 'Processing';
                        $cancelNote = null;
                    } else {
                        // Order creation failed at provider
                        $errorMessage = $apiResponse['error'] ?? $apiResponse['message'] ?? 'Không thể tạo đơn hàng API';
                        $errorMsgStr = is_string($errorMessage) ? $errorMessage : json_encode($errorMessage);

                        // SPECIAL CASE: If API call returns "Low balance" error, we REFUND and return error to user
                        $responseStr = json_encode($apiResponse);
                        $lowBalanceKeywords = ['balance', 'fund', 'số dư', 'tiền'];
                        $isLowBalance = false;
                        foreach ($lowBalanceKeywords as $keyword) {
                            if (stripos($responseStr, $keyword) !== false) {
                                $isLowBalance = true;
                                break;
                            }
                        }

                        if ($isLowBalance) {
                            // API call failed - refund the deducted balance
                            $lockedUser->balance += $price;
                            $lockedUser->save();

                            // Delete the cashflow record
                            if ($cashflow) {
                                $cashflow->delete();
                            }

                            return response()->json([
                                'status' => 'error',
                                'message' => 'Hệ Thống Đang Bảo Trì, Mua Lại Sau',
                            ], 400);
                        }

                        // For other errors, we still create as Pending
                        $apiOrderId = null;
                        $orderStatus = 'Pending';
                        $cancelNote = $errorMsgStr;
                    }
                }

                // Save order to database
                $comments = null;
                if ($serviceType === 'Custom Comments' || $serviceType === 'Custom Comments Package') {
                    $comments = $request->comments ?? '';
                } else if ($serviceType === 'Comment Replies') {
                    $comments = $request->comment_replies_comments ?? '';
                }

                // Generate website order code (7 digits)
                $websiteOrderCode = Order::generateOrderCode();

                // Calculate dripfeed next run if dripfeed is enabled
                $dripfeedNextRun = null;
                if ($isDripfeed && $dripfeedRuns > 0 && $dripfeedInterval > 0) {
                    $dripfeedNextRun = now()->addMinutes($dripfeedInterval);
                }

                $order = Order::create([
                    'user_id' => $lockedUser->id,
                    'service_id' => $service->id,
                    'provider_id' => $provider->id,
                    'service_name' => $service->name, // Backup tên dịch vụ
                    'service_api_id' => $service->service_id, // Backup service ID từ API
                    'order_id' => $websiteOrderCode, // Mã đơn hàng của website
                    'api_order_id' => $apiOrderId, // Mã đơn hàng từ API (null if failed)
                    'link' => $request->link,
                    'comments' => $comments,
                    'status' => $orderStatus,
                    'charge' => $price,
                    'base_rate' => $baseRate, // Lưu giá gốc tại thời điểm tạo đơn
                    'quantity' => $quantity,
                    'start_count' => 0,
                    'remains' => 0,
                    'api_data' => array_diff_key(isset($parentApiData) ? $parentApiData : $apiData, array_flip(['key', 'api_key'])), // Hide sensitive keys for display
                    'api_response' => $apiResponse,
                    'cancel_note' => $cancelNote, // Store error reason
                    'scheduled_time' => null,
                    'is_scheduled' => false,
                    'is_dripfeed' => $isDripfeed,
                    'dripfeed_runs' => $dripfeedRuns,
                    'dripfeed_interval' => $dripfeedInterval,
                    'dripfeed_current_run' => $isDripfeed ? 1 : 0, // First run if dripfeed
                    'dripfeed_next_run' => $dripfeedNextRun,
                    'is_repeat' => $isRepeat,
                    'repeat_count' => $repeatCount,
                    'repeat_interval' => $repeatInterval,
                    'repeat_current_count' => 0,
                    'repeat_parent_order_id' => null,
                ]);

                // Update cashflow with order reference
                if ($cashflow) {
                    $cashflow->reference_id = $order->id;
                    $cashflow->description = "Đặt hàng dịch vụ: {$service->name} - Mã đơn: #{$websiteOrderCode}";
                    $cashflow->save();
                }

                // Refresh user to get updated balance
                $lockedUser->refresh();

                // Send Telegram order notification
                try {
                    $site = Site::getCurrentSite();
                    if ($site && $site->telegram_enabled) {
                        TelegramHelper::sendApiOrderNotification($order->fresh()->load(['service', 'provider']), $lockedUser->fresh(), $site);
                    }
                } catch (\Exception $e) {
                    // Silent fail - don't block order creation if Telegram fails
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Đã đặt hàng thành công!',
                    'order_id' => $websiteOrderCode, // Trả về mã đơn hàng của website
                    'balance' => $lockedUser->balance, // Return updated balance
                ]);
            }); // End of DB::transaction

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Set currency in session
     */
    public function setCurrency(Request $request)
    {
        try {
            $request->validate([
                'currency_id' => 'required|exists:currencies,id',
            ], [
                'currency_id.required' => 'Vui lòng chọn tiền tệ',
                'currency_id.exists' => 'Tiền tệ không tồn tại',
            ]);

            $currency = Currency::findOrFail($request->currency_id);

            if (!$currency->is_active) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tiền tệ không hoạt động',
                ], 400);
            }

            // Save currency ID to session
            session(['selected_currency_id' => $currency->id]);

            return response()->json([
                'status' => 'success',
                'message' => 'Đã chuyển đổi tiền tệ thành công',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }



}
