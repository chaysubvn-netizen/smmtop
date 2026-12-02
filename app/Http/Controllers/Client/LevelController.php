<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\UserLevel;
use App\Models\LevelPriceDefault;
use App\Models\Service;
use App\Models\ServiceLevelPrice;
use App\Models\Platform;
use App\Models\Category;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LevelController extends Controller
{
    /**
     * Hiển thị trang bảng giá dịch vụ
     */
    public function index(Request $request)
    {
        // Đảm bảo 4 cấp bậc chính luôn tồn tại
        UserLevel::ensureDefaultLevels();

        $user = Auth::user();
        $levels = UserLevel::getActiveLevels();

        // Lấy cấp bậc hiện tại của user
        $currentLevel = UserLevel::getByName($user->level ?? 'dong');

        // Map level names to display names theo yêu cầu
        $levelDisplayMap = [
            'dong' => 'Khách lẻ',
            'bac' => 'Cộng tác viên',
            'vang' => 'Đại lý',
            'bach_kim' => 'Nhà phân phối',
        ];

        // Lấy price increase percent cho rank đồng (làm chuẩn)
        $dongPriceIncrease = LevelPriceDefault::getPriceIncreasePercent('dong');
        if ($dongPriceIncrease == 0) {
            // Nếu chưa có cấu hình, mặc định là 20%
            $dongPriceIncrease = 20;
        }

        // Lấy tất cả level price defaults
        $levelPriceDefaults = LevelPriceDefault::getActiveDefaults();

        // Tính toán thông tin cho từng cấp bậc
        $levelsWithInfo = $levels->map(function ($level) use ($user, $currentLevel, $dongPriceIncrease, $levelPriceDefaults, $levelDisplayMap) {
            $isCurrent = false;
            $isLocked = false;
            $canUpgrade = false;
            $remainingAmount = 0;
            $discountPercent = 0;
            $priceNote = '';

            // Lấy price increase percent cho level này
            $levelPriceDefault = isset($levelPriceDefaults[$level->name]) ? $levelPriceDefaults[$level->name] : null;
            $levelPriceIncrease = $levelPriceDefault ? $levelPriceDefault->price_increase_percent : $dongPriceIncrease;

            // Tính % giảm giá so với rank đồng
            if ($level->name === 'dong') {
                $priceNote = 'Áp dụng giá tiêu chuẩn';
                $discountPercent = 0;
            } else {
                $discountPercent = $dongPriceIncrease - $levelPriceIncrease;
                if ($discountPercent > 0) {
                    $priceNote = 'Ưu đãi đặc biệt';
                } else if ($discountPercent < 0) {
                    $priceNote = 'Tăng ' . number_format(abs($discountPercent), 1) . '% so với khách lẻ';
                } else {
                    $priceNote = 'Giá tiêu chuẩn';
                }
            }

            // Kiểm tra cấp bậc hiện tại
            $currentOrder = $currentLevel ? $currentLevel->order : 0;

            if ($currentLevel && $level->name === $currentLevel->name) {
                // Đây là cấp bậc hiện tại
                $isCurrent = true;
                $isLocked = false;
                $canUpgrade = false;
            } elseif ($level->order > $currentOrder) {
                // Cấp bậc cao hơn - kiểm tra có đủ điều kiện không
                if ($user->total_deposit >= $level->min_deposit) {
                    // Đủ điều kiện - có thể nâng cấp
                    $isLocked = false;
                    $canUpgrade = true;
                } else {
                    // Chưa đủ điều kiện
                    $isLocked = true;
                    $canUpgrade = false;
                    $remainingAmount = max(0, $level->min_deposit - ($user->total_deposit ?? 0));
                }
            } else {
                // Cấp bậc thấp hơn - đã qua
                $isLocked = false;
                $canUpgrade = false;
            }

            // Get display name from map, fallback to level display_name
            $displayName = $levelDisplayMap[$level->name] ?? $level->display_name;

            return [
                'id' => $level->id,
                'name' => $level->name,
                'display_name' => $displayName,
                'original_display_name' => $level->display_name,
                'order' => $level->order,
                'min_deposit' => $level->min_deposit,
                'description' => $level->description,
                'benefits' => $level->benefits,
                'is_current' => $isCurrent,
                'is_locked' => $isLocked,
                'can_upgrade' => $canUpgrade,
                'remaining_amount' => $remainingAmount,
                'discount_percent' => $discountPercent,
                'price_note' => $priceNote,
                'price_increase_percent' => $levelPriceIncrease,
            ];
        });

        // Get platforms and categories for filters
        $platforms = Platform::where('is_active', true)
            ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
            ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
            ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
            ->get();

        // Get filter parameters
        $platformId = $request->get('platform_id');
        $categoryId = $request->get('category_id');
        $search = $request->get('search');
        $perPage = $request->get('per_page', 20);

        // Get services based on filters
        $servicesQuery = Service::with(['category.platform', 'provider'])
            ->where('is_active', true);

        // Search filter
        if ($search) {
            $servicesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('service_id', 'like', '%' . $search . '%');

                // If search is numeric, also search by id
                if (is_numeric($search)) {
                    $q->orWhere('id', $search);
                }
            });
        }

        if ($categoryId) {
            $servicesQuery->where('category_id', $categoryId);
        } elseif ($platformId) {
            $servicesQuery->whereHas('category', function ($q) use ($platformId) {
                $q->where('platform_id', $platformId);
            });
        }

        // Get selected currency from session
        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }

        // If no selected currency, use default
        if (!$selectedCurrency) {
            $selectedCurrency = Currency::getDefault();
        }

        // Tên cấp bậc hiện tại (dùng cho cả level info và services)
        $currentLevelName = $currentLevel->name ?? 'dong';

        // Convert min_deposit to selected currency if not VND and generate dynamic description
        $levelsWithInfo = $levelsWithInfo->map(function ($level) use ($selectedCurrency, $levelDisplayMap) {
            $minDeposit = $level['min_deposit'];
            $minDepositDisplay = $minDeposit;

            if ($selectedCurrency && $selectedCurrency->code !== 'VND' && $minDeposit > 0) {
                $minDepositDisplay = $selectedCurrency->convertFromVnd($minDeposit);
            }

            $remainingAmount = $level['remaining_amount'];
            $remainingAmountDisplay = $remainingAmount;

            if ($selectedCurrency && $selectedCurrency->code !== 'VND' && $remainingAmount > 0) {
                $remainingAmountDisplay = $selectedCurrency->convertFromVnd($remainingAmount);
            }

            // Generate dynamic description based on min_deposit
            $displayName = $level['display_name'];
            if ($minDeposit > 0) {
                if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                    $formattedAmount = $selectedCurrency->format($minDepositDisplay, $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places);
                    $level['description'] = 'Cấp bậc ' . $displayName . ' - Nạp từ ' . $formattedAmount;
                } else {
                    $formattedAmount = number_format($minDeposit, 0, ',', '.');
                    $level['description'] = 'Cấp bậc ' . $displayName . ' - Nạp từ ' . $formattedAmount . ' VNĐ';
                }
            } else {
                $level['description'] = 'Cấp bậc ' . $displayName . ' - Cấp bậc cơ bản';
            }

            $level['min_deposit_display'] = $minDepositDisplay;
            $level['remaining_amount_display'] = $remainingAmountDisplay;

            // Chuẩn bị sẵn chuỗi hiển thị tiền nạp tối thiểu / còn thiếu cho Blade
            if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                $minLabelAmount = $minDepositDisplay > 0 ? $minDepositDisplay : 0;
                $remainingLabelAmount = $remainingAmountDisplay > 0 ? $remainingAmountDisplay : 0;

                $level['min_deposit_label'] = $selectedCurrency->format(
                    $minLabelAmount,
                    $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places
                );

                $level['remaining_amount_label'] = $selectedCurrency->format(
                    $remainingLabelAmount,
                    $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places
                );
            } else {
                $level['min_deposit_label'] = $minDeposit > 0
                    ? number_format($minDeposit, 0, ',', '.') . 'đ'
                    : '0đ';

                $level['remaining_amount_label'] = $remainingAmount > 0
                    ? number_format($remainingAmount, 0, ',', '.') . 'đ'
                    : '0đ';
            }

            return $level;
        });

        // Paginate services
        $services = $servicesQuery->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString(); // Preserve query string for pagination

        // Calculate prices for each service and level, then convert to selected currency
        $servicesData = $services->getCollection()->map(function ($service) use ($levels, $selectedCurrency, $currentLevelName) {
            $baseRate = $service->rate;
            $servicePrices = [];

            foreach ($levels as $level) {
                // Get price increase percent for this service and level
                $increasePercent = ServiceLevelPrice::getPriceIncreasePercent($service->id, $level->name);

                // Calculate final rate
                $finalRate = $baseRate;
                if ($increasePercent > 0) {
                    $finalRate = $baseRate * (1 + ($increasePercent / 100));
                }

                $servicePrices[$level->name] = [
                    'rate' => $finalRate,
                    'increase_percent' => $increasePercent,
                ];
            }

            // Get platform and category info
            $platform = $service->category->platform ?? null;
            $category = $service->category ?? null;
            $provider = $service->provider ?? null;

            // Get icon from platform
            $icon = null;
            if ($platform && $platform->icon) {
                $iconPath = trim($platform->icon);
                if (!empty($iconPath)) {
                    if (filter_var($iconPath, FILTER_VALIDATE_URL)) {
                        $icon = $iconPath;
                    } else {
                        $icon = asset(ltrim($iconPath, '/'));
                    }
                }
            }

            // Convert prices to selected currency
            $convertedPrices = [];
            foreach ($levels as $level) {
                $rateVnd = $servicePrices[$level->name]['rate'];
                $rateDisplay = $rateVnd;

                if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                    $rateDisplay = $selectedCurrency->convertFromVnd($rateVnd);
                }

                $convertedPrices[$level->name] = [
                    'rate' => $rateVnd,
                    'rate_display' => $rateDisplay,
                    'increase_percent' => $servicePrices[$level->name]['increase_percent'],
                ];
            }

            // Chuẩn bị label giá hiện tại theo cấp bậc user + suffix /1000, /1
            $priceForCurrent = $convertedPrices[$currentLevelName] ?? reset($convertedPrices);

            if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                $currentPriceLabel = $selectedCurrency->format(
                    $priceForCurrent['rate_display'],
                    $selectedCurrency->decimal_places < 4 ? 4 : $selectedCurrency->decimal_places
                );
            } else {
                $currentPriceLabel = number_format($priceForCurrent['rate'], 0, ',', '.') . 'đ';
            }

            $pricingType = $provider->pricing_type ?? 'per_1000';
            $pricingSuffix = '';
            if ($pricingType === 'per_1000') {
                $pricingSuffix = '/1000';
            } elseif ($pricingType === 'per_1') {
                $pricingSuffix = '/1';
            }

            // Encode mô tả để nhét vào data-attribute an toàn
            $descEncoded = e($service->desc ?? '');

            return [
                'id' => $service->id,
                'service_id' => $service->service_id,
                'name' => $service->name,
                'type' => $service->type,
                'min' => $service->min,
                'max' => $service->max,
                'pricing_type' => $pricingType,
                'prices' => $convertedPrices,
                'platform_id' => $platform->id ?? null,
                'platform_name' => $platform->name ?? null,
                'category_id' => $category->id ?? null,
                'category_name' => $category->name ?? null,
                'icon' => $icon,
                'average_time' => $service->formatted_average_completion_time ?? '-', // Lấy từ database
                'refill' => $service->refill ?? false,
                'cancel' => $service->cancel ?? false,
                'attributes' => $service->attributes_array,
                'desc' => $service->desc ?? '',
                'current_price_label' => $currentPriceLabel,
                'pricing_suffix' => $pricingSuffix,
                'desc_encoded' => $descEncoded,
            ];
        });

        // Replace collection with transformed data (keeps pagination metadata)
        $services->setCollection($servicesData);

        // Chuẩn bị thêm dữ liệu hiển thị cho Blade (chỉ render)

        // Thông tin avatar user
        $userName = $user->name ?? 'User';
        $avatarUrl = 'https://ui-avatars.com/api/?background=random&name=' . urlencode($userName);

        // Map khung level cho avatar
        $levelFrameMap = [
            'dong' => 'idol.webp',
            'bac' => 'sss.webp',
            'vang' => 'premium.webp',
            'bach_kim' => 'legacy.webp',
        ];
        $levelRankMap = [
            'dong' => 'member.gif',
            'bac' => 'collaborator.gif',
            'vang' => 'agency.gif',
            'bach_kim' => 'distributor.gif',
        ];

        // Gắn sẵn đường dẫn khung avatar vào từng level
        $levelsWithInfo = $levelsWithInfo->map(function (array $level) use ($levelFrameMap, $levelRankMap) {
            $level['rank_image'] = 'ranks/' . ($levelRankMap[$level['name']] ?? 'member.gif');
            $level['frame_image'] = 'frontend/package/' . ($levelFrameMap[$level['name']] ?? 'idol.webp');
            return $level;
        });

        // Tên cấp bậc hiện tại dùng cho bảng giá
        $currentLevelData = $levelsWithInfo->firstWhere('name', $currentLevelName);
        $currentLevelDisplayName = $currentLevelData['display_name'] ?? 'Thành viên';

        // Group services theo category để Blade chỉ render
        $servicesByCategory = [];
        foreach ($services->getCollection() as $service) {
            $categoryName = $service['category_name'] ?? 'Khác';
            if (!isset($servicesByCategory[$categoryName])) {
                $servicesByCategory[$categoryName] = [];
            }
            $servicesByCategory[$categoryName][] = $service;
        }

        // Get categories for selected platform
        $categories = collect();
        if ($platformId) {
            $categories = Category::where('platform_id', $platformId)
                ->where('is_active', true)
                ->orderByRaw('(CASE WHEN `order` = 0 THEN 1 ELSE 0 END) DESC')
                ->orderByRaw('(CASE WHEN `order` = 0 THEN `created_at` END) DESC')
                ->orderByRaw('(CASE WHEN `order` > 0 THEN `order` END) ASC')
                ->get();
        }

        return view('client.levels.index', [
            'levels' => $levelsWithInfo,
            'currentLevel' => $currentLevel,
            'user' => $user,
            'services' => $services,
            'servicesByCategory' => $servicesByCategory,
            'platforms' => $platforms,
            'categories' => $categories,
            'selectedPlatformId' => $platformId,
            'selectedCategoryId' => $categoryId,
            'selectedCurrency' => $selectedCurrency,
            'search' => $search,
            'perPage' => $perPage,
            'userName' => $userName,
            'avatarUrl' => $avatarUrl,
            'currentLevelName' => $currentLevelName,
            'currentLevelDisplayName' => $currentLevelDisplayName,
        ]);
    }

    /**
     * Nâng cấp cấp bậc
     */
    public function upgrade(Request $request)
    {
        $request->validate([
            'level' => 'required|string|exists:user_levels,name',
        ], [
            'level.required' => 'Vui lòng chọn cấp bậc',
            'level.exists' => 'Cấp bậc không tồn tại',
        ]);

        $user = Auth::user();
        $targetLevel = UserLevel::getByName($request->level);

        if (!$targetLevel) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cấp bậc không tồn tại',
            ], 404);
        }

        // Kiểm tra cấp bậc hiện tại
        $currentLevel = UserLevel::getByName($user->level);

        // Nếu không có currentLevel, mặc định là cấp bậc đầu tiên (order = 1)
        $currentOrder = $currentLevel ? $currentLevel->order : 0;

        // Không thể hạ cấp
        if ($targetLevel->order <= $currentOrder) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bạn không thể hạ cấp bậc',
            ], 400);
        }

        // Kiểm tra điều kiện nạp tiền
        if ($user->total_deposit < $targetLevel->min_deposit) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bạn chưa đủ điều kiện để nâng cấp. Tổng nạp tiền cần: ' . number_format($targetLevel->min_deposit, 0, ',', '.') . '₫',
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Cập nhật cấp bậc
            $user->level = $targetLevel->name;
            $user->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Nâng cấp cấp bậc thành công!',
                'level' => [
                    'name' => $targetLevel->name,
                    'display_name' => $targetLevel->display_name,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }
}
