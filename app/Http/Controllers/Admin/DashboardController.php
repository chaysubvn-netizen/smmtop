<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    ActivityLog,
    Cashflow,
    Deposit,
    Order,
    ServiceUpdateLog,
    Ticket,
    User,
};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /** Trang tổng quan admin */
    public function index(Request $request)
    {
        $now = Carbon::now();
        $analysisPeriod = $request->string('period', 'year')->toString();
        $analysisPeriod = in_array($analysisPeriod, ['today', 'yesterday', 'week', 'month', 'year', 'custom'], true) ? $analysisPeriod : 'year';

        [$analysisStart, $analysisEnd] = match ($analysisPeriod) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'custom' => [
                Carbon::parse($request->input('start_date', $now->copy()->startOfMonth()->toDateString()))->startOfDay(),
                Carbon::parse($request->input('end_date', $now->toDateString()))->endOfDay(),
            ],
            default => [$now->copy()->subMonths(11)->startOfMonth(), $now->copy()->endOfMonth()],
        };
        if ($analysisStart->gt($analysisEnd)) {
            [$analysisStart, $analysisEnd] = [$analysisEnd->copy()->startOfDay(), $analysisStart->copy()->endOfDay()];
        }
        $todayStart = $now->copy()->startOfDay();
        $weekStart = $now->copy()->startOfWeek();
        $monthStart = $now->copy()->startOfMonth();

        $totalUsers = User::whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $usersToday = User::whereDate('created_at', $todayStart)->count();
        $usersThisWeek = User::where('created_at', '>=', $weekStart)->count();
        $usersThisMonth = User::where('created_at', '>=', $monthStart)->count();
        $totalUserBalance = User::sum('balance');

        $totalDeposits = Deposit::where('status', Deposit::STATUS_COMPLETED)->whereBetween('completed_at', [$analysisStart, $analysisEnd])->sum('received_amount');
        $depositsToday = Deposit::where('status', Deposit::STATUS_COMPLETED)
            ->whereDate('completed_at', $todayStart)
            ->sum('received_amount');
        $depositsThisWeek = Deposit::where('status', Deposit::STATUS_COMPLETED)
            ->where('completed_at', '>=', $weekStart)
            ->sum('received_amount');
        $depositsThisMonth = Deposit::where('status', Deposit::STATUS_COMPLETED)
            ->where('completed_at', '>=', $monthStart)
            ->sum('received_amount');

        $totalOrders = Order::whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ordersToday = Order::whereDate('created_at', $todayStart)->count();
        $ordersPending = Order::where('status', 'Pending')->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ordersProcessing = Order::where('status', 'Processing')->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ordersInProgress = Order::where('status', 'In progress')->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ordersCompleted = Order::where('status', 'Completed')->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();

        $totalRevenue = Order::whereBetween('created_at', [$analysisStart, $analysisEnd])->sum('charge');
        $totalUserSpending = Order::whereBetween('created_at', [$analysisStart, $analysisEnd])->sum('charge');

        $totalProfit = Order::query()->whereBetween('created_at', [$analysisStart, $analysisEnd])
            ->with(['service', 'provider'])
            ->get()
            ->sum(function ($order) {
                if (!$order->service || !$order->provider || $order->charge <= 0) {
                    return 0;
                }
                $baseRate = $order->base_rate ?? $order->service->rate ?? 0;
                $baseCost = ceil(($baseRate * $order->quantity) / 1000);
                
                $status = strtolower($order->status ?? '');
                if ($status === 'canceled') {
                    if ($order->remains >= $order->quantity) {
                        return 0;
                    }
                    $deliveredQty = max(0, $order->quantity - (int)($order->remains ?? 0));
                    return $order->quantity > 0 ? ($order->charge - $baseCost) * ($deliveredQty / $order->quantity) : 0;
                } elseif ($status === 'partial') {
                    $deliveredQty = max(0, $order->quantity - (int)($order->remains ?? 0));
                    return $order->quantity > 0 ? ($order->charge - $baseCost) * ($deliveredQty / $order->quantity) : 0;
                }
                
                return $order->charge - $baseCost;
            });

        $totalTickets = Ticket::whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ticketsOpen = Ticket::where('status', Ticket::STATUS_OPEN)->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ticketsInProgress = Ticket::where('status', Ticket::STATUS_IN_PROGRESS)->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ticketsResolved = Ticket::where('status', Ticket::STATUS_RESOLVED)->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $ticketsClosed = Ticket::where('status', Ticket::STATUS_CLOSED)->whereBetween('created_at', [$analysisStart, $analysisEnd])->count();

        $totalActivityLogs = ActivityLog::whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $activityLogsToday = ActivityLog::whereDate('created_at', $todayStart)->count();
        $activityLogsThisWeek = ActivityLog::where('created_at', '>=', $weekStart)->count();
        $activityLogsThisMonth = ActivityLog::where('created_at', '>=', $monthStart)->count();

        $activityByType = ActivityLog::select('activity_type', DB::raw('count(*) as count'))->whereBetween('created_at', [$analysisStart, $analysisEnd])
            ->groupBy('activity_type')
            ->orderByDesc('count')
            ->limit(10)
            ->get();

        $totalServiceUpdates = ServiceUpdateLog::whereBetween('created_at', [$analysisStart, $analysisEnd])->count();
        $serviceUpdatesToday = ServiceUpdateLog::whereDate('created_at', $todayStart)->count();
        $serviceUpdatesThisWeek = ServiceUpdateLog::where('created_at', '>=', $weekStart)->count();
        $serviceUpdatesThisMonth = ServiceUpdateLog::where('created_at', '>=', $monthStart)->count();

        $recentOrders = Order::with(['user', 'service'])->whereBetween('created_at', [$analysisStart, $analysisEnd])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        $recentUsers = User::where('role', 'user')->whereBetween('created_at', [$analysisStart, $analysisEnd])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $recentTickets = Ticket::with(['user', 'department'])->whereBetween('created_at', [$analysisStart, $analysisEnd])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $totalCashflowDeposit = Cashflow::where('type', Cashflow::TYPE_DEPOSIT)->whereBetween('created_at', [$analysisStart, $analysisEnd])->sum('amount');
        $totalCashflowOrder = abs(Cashflow::where('type', Cashflow::TYPE_ORDER)->whereBetween('created_at', [$analysisStart, $analysisEnd])->sum('amount'));
        $totalCashflowRefund = Cashflow::where('type', Cashflow::TYPE_REFUND)->whereBetween('created_at', [$analysisStart, $analysisEnd])->sum('amount');

        $monthlyDeposits = [];
        $monthlyOrders = [];
        $monthlyLabels = [];
        $useHours = in_array($analysisPeriod, ['today', 'yesterday'], true);
        $useMonths = $analysisPeriod === 'year' || $analysisStart->diffInDays($analysisEnd) > 62;
        $cursor = $analysisStart->copy();
        while ($cursor->lte($analysisEnd)) {
            if ($useHours) {
                $bucketStart = $cursor->copy();
                $bucketEnd = $cursor->copy()->addHours(1)->subSecond();
                $label = $cursor->format('H:i');
                $cursor->addHour();
            } elseif ($useMonths) {
                $bucketStart = $cursor->copy()->startOfMonth()->max($analysisStart);
                $bucketEnd = $cursor->copy()->endOfMonth()->min($analysisEnd);
                $label = $cursor->format('m/Y');
                $cursor->addMonth()->startOfMonth();
            } else {
                $bucketStart = $cursor->copy()->startOfDay();
                $bucketEnd = $cursor->copy()->endOfDay()->min($analysisEnd);
                $label = $cursor->format('d/m');
                $cursor->addDay()->startOfDay();
            }
            $monthlyLabels[] = $label;
            $monthlyDeposits[] = (int) Deposit::where('status', Deposit::STATUS_COMPLETED)->whereBetween('completed_at', [$bucketStart, $bucketEnd])->sum('received_amount');
            $monthlyOrders[] = Order::whereBetween('created_at', [$bucketStart, $bucketEnd])->count();
        }
        $analysisFilter = [
            'period' => $analysisPeriod,
            'startDate' => $analysisStart->toDateString(),
            'endDate' => $analysisEnd->toDateString(),
            'label' => $analysisStart->format('d/m/Y').' - '.$analysisEnd->format('d/m/Y'),
        ];
        
        $dashboard = compact(
            'totalUsers',
            'usersToday',
            'usersThisWeek',
            'usersThisMonth',
            'totalUserBalance',
            // Nạp tiền
            'totalDeposits',
            'depositsToday',
            'depositsThisWeek',
            'depositsThisMonth',
            'totalOrders',
            'ordersToday',
            'ordersPending',
            'ordersProcessing',
            'ordersInProgress',
            'ordersCompleted',
            'totalRevenue',
            'totalUserSpending',
            'totalProfit',
            'totalTickets',
            'ticketsOpen',
            'ticketsInProgress',
            'ticketsResolved',
            'ticketsClosed',
            'totalActivityLogs',
            'activityLogsToday',
            'activityLogsThisWeek',
            'activityLogsThisMonth',
            'activityByType',
            'totalServiceUpdates',
            'serviceUpdatesToday',
            'serviceUpdatesThisWeek',
            'serviceUpdatesThisMonth',
            'recentOrders',
            'recentUsers',
            'recentTickets',
            'totalCashflowDeposit',
            'totalCashflowOrder',
            'totalCashflowRefund',
            'monthlyDeposits',
            'monthlyOrders',
            'monthlyLabels',
            'analysisFilter'
        );

        $currentSite = \App\Models\Site::getCurrentSite();

        return Inertia::render('Admin/Dashboard', [
            'dashboard' => $dashboard,
            'system' => [
                'version' => config('updater.version', '1.0.0'),
                'isMainSite' => (bool) (!$currentSite || $currentSite->main_site),
                'checkUrl' => route('admin.system-settings.check-update'),
                'updateUrl' => route('admin.system-settings.run-update'),
            ],
        ]);
    }
}
