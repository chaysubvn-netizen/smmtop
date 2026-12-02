<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\LevelPriceDefault;
use App\Models\Service;
use App\Models\ServiceLevelPrice;
use App\Models\ServiceUpdateLog;
use App\Models\Site;
use App\Models\UserLevel;
use App\View\Client\ServiceUpdateLogDisplayBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceUpdateController extends Controller
{
    /** Lịch sử cập nhật dịch vụ (client) */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Tiền tệ đang chọn
        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }
        
        if (!$selectedCurrency || !$selectedCurrency->is_active) {
            $selectedCurrency = Currency::getDefault();
        }
        
        // Cấp độ user
        $userLevel = $user->level ?? 'dong';
        
        // Thống kê (cùng site, không lọc action)
        $stats = [
            'total' => (int) ServiceUpdateLog::count(),
            'added' => (int) ServiceUpdateLog::where('action', 'added')->count(),
            'updated' => (int) ServiceUpdateLog::where('action', 'updated')->count(),
            'deleted' => (int) ServiceUpdateLog::where('action', 'deleted')->count(),
            'today' => (int) ServiceUpdateLog::whereDate('created_at', today())->count(),
        ];

        // Query cơ bản, có thể lọc theo action & search
        $query = ServiceUpdateLog::with(['provider', 'category.platform', 'service'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('action')) {
            $action = $request->get('action');
            if ($action === 'today') {
                $query->whereDate('created_at', today());
            } elseif (in_array($action, ['added', 'updated', 'deleted'], true)) {
                $query->where('action', $action);
            }
        }

        $filterSearch = trim((string) $request->get('search', ''));
        if ($filterSearch !== '') {
            $cleanId = ltrim($filterSearch, '#');
            $query->where(function ($q) use ($filterSearch, $cleanId) {
                $q->whereHas('service', function ($sq) use ($filterSearch, $cleanId) {
                    $sq->where('name', 'like', "%{$filterSearch}%")
                        ->orWhere('service_id', 'like', "%{$cleanId}%")
                        ->orWhere('custom_id', 'like', "%{$cleanId}%");
                })
                ->orWhereHas('category', function ($cq) use ($filterSearch) {
                    $cq->where('name', 'like', "%{$filterSearch}%");
                })
                ->orWhere('new_data', 'like', "%{$filterSearch}%")
                ->orWhere('old_data', 'like', "%{$filterSearch}%");
            });
        }

        $perPage = (int) $request->get('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;
        $logs = $query->paginate($perPage)->withQueryString();

        $filterAction = $request->get('action', '');
        $filterPerPage = $perPage;

        $actionLabels = ['' => 'Tất cả', 'added' => 'Dịch vụ mới', 'updated' => 'Cập nhật', 'deleted' => 'Xóa dịch vụ'];
        $filterActionLabel = $actionLabels[$filterAction] ?? 'Tất cả';
        
        // Process logs to add level prices for client view
        $logs->getCollection()->transform(function ($log) use ($userLevel, $selectedCurrency) {
            $priceIncreasePercent = 0;
            $serviceId = null;
            
            // Lấy service_id và % tăng giá
            if ($log->service) {
                $serviceId = $log->service->id;
                $priceIncreasePercent = ServiceLevelPrice::getPriceIncreasePercent($serviceId, $userLevel);
            } elseif ($log->action === 'added' && $log->new_data && isset($log->new_data['service_id'])) {
                // Với dịch vụ mới thêm: tìm service theo service_id, ưu tiên category_id
                if ($log->category_id) {
                    $service = Service::where('service_id', $log->new_data['service_id'])
                        ->where('category_id', $log->category_id)
                        ->first();
                } else {
                    $service = Service::where('service_id', $log->new_data['service_id'])
                        ->first();
                }
                
                if ($service) {
                    $serviceId = $service->id;
                    $priceIncreasePercent = ServiceLevelPrice::getPriceIncreasePercent($serviceId, $userLevel);
                } else {
                    // If service not found, use default level price
                    $priceIncreasePercent = LevelPriceDefault::getPriceIncreasePercent($userLevel);
                }
            } elseif ($log->action === 'added' && $log->new_data) {
                // Không có service_id trong new_data thì dùng giá mặc định theo cấp
                $priceIncreasePercent = LevelPriceDefault::getPriceIncreasePercent($userLevel);
            }
            
            // Xử lý new_data (dịch vụ thêm mới)
            if ($log->new_data) {
                $newData = $log->new_data;
                $newRate = $newData['rate'] ?? 0;
                
                // Chỉ tính khi rate > 0
                if ($newRate > 0) {
                    $newFinalRate = $newRate * (1 + ($priceIncreasePercent / 100));
                    $newRateDisplay = $newFinalRate;
                    if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                        $newRateDisplay = $selectedCurrency->convertFromVnd($newFinalRate);
                    }
                    $newData['final_rate'] = $newFinalRate;
                    $newData['rate_display'] = $newRateDisplay;
                } else {
                    $newData['final_rate'] = 0;
                    $newData['rate_display'] = 0;
                }
                $log->new_data = $newData;
            }
            
            // Xử lý old_data (dịch vụ cập nhật/xóa)
            if ($log->old_data) {
                $oldData = $log->old_data;
                $oldRate = $oldData['rate'] ?? 0;
                $oldFinalRate = $oldRate * (1 + ($priceIncreasePercent / 100));
                $oldRateDisplay = $oldFinalRate;
                if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                    $oldRateDisplay = $selectedCurrency->convertFromVnd($oldFinalRate);
                }
                $oldData['final_rate'] = $oldFinalRate;
                $oldData['rate_display'] = $oldRateDisplay;
                $log->old_data = $oldData;
            }
            
            // Thêm vào dữ liệu log nếu service tồn tại
            if ($log->service) {
                $baseRate = $log->service->rate;
                $finalRate = $baseRate * (1 + ($priceIncreasePercent / 100));
                $rateDisplay = $finalRate;
                if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                    $rateDisplay = $selectedCurrency->convertFromVnd($finalRate);
                }
                $log->final_rate = $finalRate;
                $log->rate_display = $rateDisplay;
            }
            
            $log->currency = $selectedCurrency;
            $log->price_increase_percent = $priceIncreasePercent;
            $log->display = ServiceUpdateLogDisplayBuilder::build($log, $selectedCurrency);
            return $log;
        });

        $pageTitle = 'Cập nhật dịch vụ';
        $site = Site::getCurrentSite();
        if ($site && $site->site_name) {
            $pageTitle .= ' - ' . $site->site_name;
        }

        return view('client.service-update.index', compact(
            'logs',
            'selectedCurrency',
            'userLevel',
            'stats',
            'filterAction',
            'filterSearch',
            'filterPerPage',
            'filterActionLabel',
            'pageTitle'
        ));
    }
}
