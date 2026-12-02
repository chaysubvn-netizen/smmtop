<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserLevel;
use App\Models\Service;
use App\Models\ServiceLevelPrice;
use App\Models\LevelPriceDefault;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LevelController extends Controller
{
    /**
     * Display a listing of user levels (deposit thresholds)
     */
    public function index()
    {
        // Đảm bảo 4 cấp bậc chính luôn tồn tại
        UserLevel::ensureDefaultLevels();
        
        $levels = UserLevel::orderBy('order', 'asc')->get();
        $defaultPrices = LevelPriceDefault::getActiveDefaults();

        return Inertia::render('Admin/Levels', [
            'levels' => $levels->map(fn (UserLevel $level) => [
                'id' => $level->id,
                'name' => $level->name,
                'display_name' => $level->display_name,
                'description' => $level->description,
                'benefits' => $level->benefits,
                'order' => (int) $level->order,
                'min_deposit' => (int) $level->min_deposit,
                'price_increase_percent' => (float) ($defaultPrices->get($level->name)?->price_increase_percent ?? 0),
                'is_active' => (bool) $level->is_active,
            ])->values(),
            'stats' => [
                'total' => $levels->count(),
                'active' => $levels->where('is_active', true)->count(),
                'highest_deposit' => (int) $levels->max('min_deposit'),
                'highest_price_percent' => (float) $levels->max(fn ($level) => (float) ($defaultPrices->get($level->name)?->price_increase_percent ?? 0)),
            ],
            'config' => [
                'updateThresholdsUrl' => route('admin.levels.update-deposit-thresholds'),
                'updateDefaultPricesUrl' => route('admin.levels.update-default-prices'),
            ],
        ]);
    }

    /**
     * Update user levels (deposit thresholds)
     */
    public function updateDepositThresholds(Request $request)
    {
        $request->validate([
            'levels' => 'required|array',
            'levels.*.id' => 'required|exists:user_levels,id',
            'levels.*.min_deposit' => 'required|numeric|min:0|integer',
            'levels.*.benefits' => 'nullable|string|max:1000',
        ], [
            'levels.required' => 'Vui lòng nhập thông tin cấp bậc',
            'levels.*.id.required' => 'ID cấp bậc không hợp lệ',
            'levels.*.id.exists' => 'Cấp bậc không tồn tại',
            'levels.*.min_deposit.required' => 'Vui lòng nhập mốc nạp tiền',
            'levels.*.min_deposit.numeric' => 'Mốc nạp tiền phải là số',
            'levels.*.min_deposit.integer' => 'Mốc nạp tiền phải là số nguyên',
            'levels.*.min_deposit.min' => 'Mốc nạp tiền phải lớn hơn hoặc bằng 0',
            'levels.*.benefits.string' => 'Lợi ích phải là chuỗi',
            'levels.*.benefits.max' => 'Lợi ích không được vượt quá 1000 ký tự',
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->levels as $levelData) {
                $level = UserLevel::find($levelData['id']);
                if ($level) {
                    // Ensure min_deposit is an integer
                    $minDeposit = (int) $levelData['min_deposit'];
                    $benefits = $levelData['benefits'] ?? null;
                    
                    $level->update([
                        'min_deposit' => $minDeposit,
                        'benefits' => $benefits,
                    ]);
                }
            }

            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Cập nhật mốc nạp tiền và lợi ích thành công!',
                ]);
            }

            return redirect()->route('admin.levels.index')->with('success', 'Cập nhật mốc nạp tiền và lợi ích thành công!');
        } catch (\Exception $e) {
            DB::rollBack();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Lỗi: ' . $e->getMessage(),
                ], 500);
            }

            return redirect()->back()->with('error', 'Lỗi: ' . $e->getMessage());
        }
    }

    /**
     * Show service level prices configuration modal
     */
    public function showServiceLevelPrices($serviceId)
    {
        // Đảm bảo 4 cấp bậc chính luôn tồn tại
        UserLevel::ensureDefaultLevels();
        
        $service = Service::findOrFail($serviceId);
        $levels = UserLevel::getActiveLevels();
        
        // Get existing level prices for this service
        $levelPrices = ServiceLevelPrice::where('service_id', $serviceId)->get()->keyBy('level');
        
        return response()->json([
            'status' => 'success',
            'service' => $service,
            'levels' => $levels,
            'levelPrices' => $levelPrices,
        ]);
    }

    /**
     * Update service level prices
     */
    public function updateServiceLevelPrices(Request $request, $serviceId)
    {
        $request->validate([
            'level_prices' => 'required|array',
            'level_prices.*.level' => 'required|string',
            'level_prices.*.price_increase_percent' => 'required|numeric|min:0|max:1000',
        ], [
            'level_prices.required' => 'Vui lòng nhập thông tin giá',
            'level_prices.*.level.required' => 'Cấp bậc không hợp lệ',
            'level_prices.*.price_increase_percent.required' => 'Vui lòng nhập % tăng giá',
            'level_prices.*.price_increase_percent.numeric' => '% tăng giá phải là số',
            'level_prices.*.price_increase_percent.min' => '% tăng giá phải lớn hơn hoặc bằng 0',
            'level_prices.*.price_increase_percent.max' => '% tăng giá phải nhỏ hơn hoặc bằng 1000',
        ]);

        $service = Service::findOrFail($serviceId);

        try {
            DB::beginTransaction();

            // Delete existing level prices for this service
            ServiceLevelPrice::where('service_id', $serviceId)->delete();

            // Create new level prices
            foreach ($request->level_prices as $levelPriceData) {
                if (isset($levelPriceData['price_increase_percent'])) {
                    ServiceLevelPrice::create([
                        'service_id' => $serviceId,
                        'level' => $levelPriceData['level'],
                        'price_increase_percent' => floatval($levelPriceData['price_increase_percent']),
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật cấu hình giá theo cấp bậc thành công!',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show default level price configuration
     */
    public function showDefaultLevelPrices()
    {
        // Đảm bảo 4 cấp bậc chính luôn tồn tại
        UserLevel::ensureDefaultLevels();
        
        $levels = UserLevel::getActiveLevels();
        $defaultPrices = LevelPriceDefault::getActiveDefaults();
        
        // Format price_increase_percent to remove unnecessary decimals
        $formattedPrices = $defaultPrices->map(function ($price) {
            $percent = floatval($price->price_increase_percent);
            // If it's a whole number, return as integer
            if ($percent == intval($percent)) {
                $price->price_increase_percent = intval($percent);
            } else {
                $price->price_increase_percent = $percent;
            }
            return $price;
        });
        
        return response()->json([
            'status' => 'success',
            'levels' => $levels,
            'defaultPrices' => $formattedPrices->keyBy('level'),
        ]);
    }

    /**
     * Update default level prices
     */
    public function updateDefaultLevelPrices(Request $request)
    {
        // Validate input
        $request->validate([
            'level_prices' => 'required|array|min:1',
            'level_prices.*.level' => 'required|string|exists:user_levels,name',
            'level_prices.*.price_increase_percent' => 'required|numeric|min:0|max:1000',
        ], [
            'level_prices.required' => 'Vui lòng nhập thông tin giá',
            'level_prices.array' => 'Dữ liệu giá không hợp lệ',
            'level_prices.min' => 'Vui lòng nhập ít nhất một cấp bậc',
            'level_prices.*.level.required' => 'Cấp bậc không hợp lệ',
            'level_prices.*.level.exists' => 'Cấp bậc không tồn tại',
            'level_prices.*.price_increase_percent.required' => 'Vui lòng nhập % tăng giá',
            'level_prices.*.price_increase_percent.numeric' => '% tăng giá phải là số',
            'level_prices.*.price_increase_percent.min' => '% tăng giá phải lớn hơn hoặc bằng 0',
            'level_prices.*.price_increase_percent.max' => '% tăng giá phải nhỏ hơn hoặc bằng 1000',
        ]);

        try {
            DB::beginTransaction();

            // Delete all existing defaults
            LevelPriceDefault::query()->delete();

            // Create new defaults and update existing service prices
            foreach ($request->level_prices as $levelPriceData) {
                if (isset($levelPriceData['level']) && isset($levelPriceData['price_increase_percent'])) {
                    $priceIncreasePercent = floatval($levelPriceData['price_increase_percent']);
                    $levelName = $levelPriceData['level'];
                    
                    // Create new default record
                    LevelPriceDefault::create([
                        'level' => $levelName,
                        'price_increase_percent' => $priceIncreasePercent,
                        'is_active' => true,
                    ]);

                    // Update all existing service-specific level prices to match the new default
                    // This ensures the changes apply to all services immediately
                    // ServiceLevelPrice::where('level', $levelName)
                    //     ->update(['price_increase_percent' => $priceIncreasePercent]);
                }
            }

            DB::commit();

            // CLEAR CLIENT CACHE
            try {
                $cache = \Illuminate\Support\Facades\Cache::store('file');
                $siteId = \App\Models\Site::getCurrentSite()->id ?? 0;
                
                // Clear common keys
                $cache->forget("client_order_platforms_{$siteId}");
                $cache->forget("client_order_categories_{$siteId}");
                
                // Fetch all levels and currencies to clear specific services caches
                $activeLevels = UserLevel::getActiveLevels();
                $activeCurrencies = Currency::getActive();
                
                foreach ($activeLevels as $lvl) {
                    $variations = [strtolower($lvl->name), $lvl->name, strtolower($lvl->id_name ?? '')];
                    
                    foreach (array_unique(array_filter($variations)) as $v) {
                        $cache->forget("client_order_services_{$siteId}_{$v}_VND");
                        foreach ($activeCurrencies as $curr) {
                            $cache->forget("client_order_services_{$siteId}_{$v}_{$curr->code}");
                        }
                    }
                }
                
                // Also clear for potential guest/default levels
                foreach (['dong', 'bac', 'vang', 'bachkim'] as $v) {
                    $cache->forget("client_order_services_{$siteId}_{$v}_VND");
                    foreach ($activeCurrencies as $curr) {
                        $cache->forget("client_order_services_{$siteId}_{$v}_{$curr->code}");
                    }
                }

            } catch (\Exception $cacheEx) {
                // Ignore cache clearing errors
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật cấu hình giá mặc định theo cấp bậc và đồng bộ cho tất cả dịch vụ thành công!',
            ]);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi: ' . $e->getMessage(),
            ], 500);
        }
    }
}
