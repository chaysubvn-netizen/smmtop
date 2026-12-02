<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\ProductOrder;
use App\Models\ActivityLog;
use App\Models\Cashflow;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class StatisticsController extends Controller
{
    /**
     * Display statistics page
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedCurrency = Currency::getSelectedCurrency() ?? Currency::getDefault();
        
        // Số dư khả dụng
        $availableBalance = $user->balance ?? 0;
        
        // Tổng tiền nạp tháng hiện tại
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();
        $totalDepositThisMonth = Deposit::where('user_id', $user->id)
            ->where('status', Deposit::STATUS_COMPLETED)
            ->whereBetween('completed_at', [$monthStart, $monthEnd])
            ->sum('received_amount') ?? 0;
        
        // Tổng đơn hàng
        $totalOrders = Order::where('user_id', $user->id)->count();
        $ordersToday = Order::where('user_id', $user->id)->whereDate('created_at', Carbon::today())->count();
        $ordersThisWeek = Order::where('user_id', $user->id)->where('created_at', '>=', Carbon::now()->startOfWeek())->count();
        $orderStatusCounts = [
            'completed' => Order::where('user_id', $user->id)->where('status', 'Completed')->count(),
            'in_progress' => Order::where('user_id', $user->id)->where('status', 'In progress')->count(),
            'processing' => Order::where('user_id', $user->id)->where('status', 'Processing')->count(),
            'pending' => Order::where('user_id', $user->id)->where('status', 'Pending')->count(),
            'partial' => Order::where('user_id', $user->id)->where('status', 'Partial')->count(),
            'canceled' => Order::where('user_id', $user->id)->whereIn('status', ['Canceled', 'Cancelled', 'Refunded'])->count(),
        ];
        
        // Tổng sản phẩm đã mua
        $totalProductsPurchased = ProductOrder::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();
        
        // Format tiền hiển thị
        $isForeign = $selectedCurrency && $selectedCurrency->code !== 'VND';
        if ($isForeign) {
            $availableBalance      = $selectedCurrency->convertFromVnd($availableBalance);
            $totalDepositThisMonth = $selectedCurrency->convertFromVnd($totalDepositThisMonth);
        }

        $displayBalance  = $isForeign
            ? $selectedCurrency->format($availableBalance, max(2, $selectedCurrency->decimal_places ?? 2))
            : number_format($availableBalance, 0, ',', '.') . '₫';

        $displayDeposit  = $isForeign
            ? $selectedCurrency->format($totalDepositThisMonth, max(2, $selectedCurrency->decimal_places ?? 2))
            : number_format($totalDepositThisMonth, 0, ',', '.') . '₫';

        // Chart data
        $chartData = $this->getChartData($user, $selectedCurrency);
        $totalUsage = Order::where('user_id', $user->id)->sum('charge') ?? 0;
        $totalRefund = abs(Cashflow::where('user_id', $user->id)->where('type', Cashflow::TYPE_REFUND)->sum('amount') ?? 0);
        $averageOrder = $totalOrders > 0 ? $totalUsage / $totalOrders : 0;
        $formatMoney = fn ($amount) => $isForeign ? $selectedCurrency->format($selectedCurrency->convertFromVnd($amount), max(2, $selectedCurrency->decimal_places ?? 2)) : number_format($amount, 0, ',', '.') . ' ₫';
        $displayUsage = $formatMoney($totalUsage);
        $displayRefund = $formatMoney($totalRefund);
        $displayAverageOrder = $formatMoney($averageOrder);
        $weekDeposit = Deposit::where('user_id', $user->id)->where('status', Deposit::STATUS_COMPLETED)->where('completed_at', '>=', now()->startOfWeek())->sum('received_amount');
        $totalDeposit = Deposit::where('user_id', $user->id)->where('status', Deposit::STATUS_COMPLETED)->sum('received_amount');
        $displayWeekDeposit = $formatMoney($weekDeposit);
        $displayTotalDeposit = $formatMoney($totalDeposit);
        $displayTotalSpending = $formatMoney($totalUsage);
        $rawBalance = $user->balance ?? 0;
        $balanceUsagePercent = ($rawBalance + $totalUsage) > 0
            ? min(100, round(($totalUsage / ($rawBalance + $totalUsage)) * 100, 1))
            : 0;

        // Đơn hàng gần đây
        $recentOrders = Order::with(['service.category.platform'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->transform(function ($order) use ($isForeign, $selectedCurrency) {
                $charge = $isForeign
                    ? $selectedCurrency->convertFromVnd($order->charge)
                    : $order->charge;

                $order->display_charge = $isForeign
                    ? $selectedCurrency->format($charge, max(2, $selectedCurrency->decimal_places ?? 2))
                    : number_format($charge, 0, ',', '.') . '₫';

                $order->display_id   = $order->order_id ?? $order->id;
                $order->display_time = $order->created_at->diffForHumans();
                $order->service_name_display = $order->service?->name
                    ?: $order->service_name
                    ?: ($order->service_id ? 'Dịch vụ #' . $order->service_id : 'Dịch vụ không còn tồn tại');

                $order->status_label = match($order->status) {
                    'Completed'  => 'Hoàn thành',
                    'Pending'    => 'Chờ xử lý',
                    'Processing' => 'Đang chạy',
                    default      => $order->status,
                };
                $order->status_class = match($order->status) {
                    'Completed'  => 'bg-light-success text-success',
                    'Pending'    => 'bg-light-warning text-warning',
                    'Processing' => 'bg-light-primary text-primary',
                    default      => 'bg-light-secondary text-secondary',
                };

                return $order;
            });

        $lastDeposit = Deposit::where('user_id', $user->id)->latest('created_at')->first();
        $lastOrder = Order::where('user_id', $user->id)->latest('created_at')->first();
        $lastLogin = ActivityLog::where('user_id', $user->id)
            ->where('activity_type', 'login')->latest('created_at')->first();
        $activitySummary = [
            'deposit' => $lastDeposit ? ['relative' => $lastDeposit->created_at->diffForHumans(), 'date' => $lastDeposit->created_at->format('d/m/Y H:i:s')] : null,
            'order' => $lastOrder ? ['relative' => $lastOrder->created_at->diffForHumans(), 'date' => $lastOrder->created_at->format('d/m/Y H:i:s')] : null,
            'login' => $lastLogin ? ['relative' => $lastLogin->created_at->diffForHumans(), 'date' => $lastLogin->created_at->format('d/m/Y H:i:s')] : null,
            'joined' => $user->created_at ? ['relative' => $user->created_at->diffForHumans(), 'date' => $user->created_at->format('d/m/Y H:i:s')] : null,
        ];

        // Danh sách nạp tiền gần đây của tất cả thành viên trên hệ thống
        $recentDeposits = Deposit::with(['user:id,username,name', 'bank:id,name,icon', 'cardSource:id,name', 'trc20Wallet:id,name'])
            ->where('status', Deposit::STATUS_COMPLETED)
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function ($deposit) use ($isForeign, $selectedCurrency) {
                $rawUsername = $deposit->user?->username ?: ($deposit->user?->name ?: 'member');
                $len = mb_strlen($rawUsername);
                $maskedUsername = $len <= 3
                    ? mb_substr($rawUsername, 0, 1) . '***'
                    : mb_substr($rawUsername, 0, min(4, $len - 2)) . '***' . mb_substr($rawUsername, -1);

                $amountVal = $deposit->received_amount ?: $deposit->amount;
                $displayAmount = $isForeign
                    ? $selectedCurrency->format($selectedCurrency->convertFromVnd($amountVal), max(2, $selectedCurrency->decimal_places ?? 2))
                    : number_format($amountVal, 0, ',', '.') . '₫';

                $method = $deposit->bank?->name
                    ?: ($deposit->telco ? 'Thẻ ' . strtoupper($deposit->telco) : null)
                    ?: ($deposit->trc20Wallet ? 'USDT TRC20' : null)
                    ?: ($deposit->cardSource?->name ?: null)
                    ?: (filled(data_get($deposit->transaction_data, 'paypal.order_id')) ? 'PayPal' : null)
                    ?: (filled(data_get($deposit->transaction_data, 'cryptomus')) ? 'Cryptomus' : 'Auto Bank');

                $timePoint = $deposit->completed_at ?? $deposit->created_at;

                return [
                    'id' => $deposit->id,
                    'username' => $maskedUsername,
                    'display_amount' => '+' . $displayAmount,
                    'method' => $method,
                    'bank_icon' => $deposit->bank?->icon ? asset($deposit->bank->icon) : null,
                    'relative_time' => $timePoint ? $timePoint->diffForHumans() : '',
                    'date' => $timePoint ? $timePoint->format('d/m/Y H:i') : '',
                ];
            })
            ->values();

        return view('client.statistics.index', compact(
            'displayBalance',
            'displayDeposit',
            'totalOrders',
            'ordersToday',
            'ordersThisWeek',
            'orderStatusCounts',
            'totalProductsPurchased',
            'chartData',
            'recentOrders',
            'recentDeposits',
            'activitySummary',
            'displayUsage',
            'displayRefund',
            'displayAverageOrder',
            'displayWeekDeposit',
            'displayTotalDeposit',
            'displayTotalSpending',
            'balanceUsagePercent'
        ));
    }
    
    /**
     * Get chart data for statistics
     */
    private function getChartData($user, $selectedCurrency)
    {
        $months = [];
        $depositData = [];
        $orderData = [];
        $usageData = [];
        $refundData = [];
        
        // Lấy dữ liệu 6 tháng gần nhất
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthStart = $date->copy()->startOfMonth();
            $monthEnd = $date->copy()->endOfMonth();
            
            $months[] = $date->format('M Y');
            
            // Tổng tiền nạp trong tháng
            $depositAmount = Deposit::where('user_id', $user->id)
                ->where('status', Deposit::STATUS_COMPLETED)
                ->whereBetween('completed_at', [$monthStart, $monthEnd])
                ->sum('received_amount') ?? 0;
            
            // Tổng đơn hàng trong tháng
            $orderCount = Order::where('user_id', $user->id)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();

            $usageAmount = Order::where('user_id', $user->id)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('charge') ?? 0;
            $refundAmount = Cashflow::where('user_id', $user->id)
                ->where('type', Cashflow::TYPE_REFUND)
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0;
            
            // Convert currency if needed
            if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                $depositAmount = $selectedCurrency->convertFromVnd($depositAmount);
            }
            
            $depositData[] = round($depositAmount, 2);
            $orderData[] = $orderCount;
            $usageData[] = round($selectedCurrency && $selectedCurrency->code !== 'VND' ? $selectedCurrency->convertFromVnd($usageAmount) : $usageAmount, 2);
            $refundData[] = round($selectedCurrency && $selectedCurrency->code !== 'VND' ? $selectedCurrency->convertFromVnd(abs($refundAmount)) : abs($refundAmount), 2);
        }
        
        return [
            'months' => $months,
            'deposits' => $depositData,
            'orders' => $orderData,
            'usage' => $usageData,
            'refunds' => $refundData,
        ];
    }
}

