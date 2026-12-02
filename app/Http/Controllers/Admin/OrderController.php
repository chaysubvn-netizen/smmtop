<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Cronjob\OrderStatusController;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Models\Order;
use App\Models\Refill;
use App\Models\Service;
use App\Models\Site;
use App\Models\ServiceLevelPrice;
use App\Models\User;
use App\Support\PaginationWindow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;

class OrderController extends Controller
{
    /** Danh sách đơn hàng (query tối ưu + bộ lọc Alpine) */
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $userId = $request->get('user_id');
        $serviceId = $request->get('service_id');
        $orderCode = $request->get('order_code');
        $perPage = (int) $request->get('per_page', 15);
        $sortBy = in_array($request->get('sort_by'), ['id', 'order_id', 'user_id', 'service_id', 'charge', 'quantity', 'status', 'created_at'], true)
            ? $request->get('sort_by')
            : 'created_at';
        $sortOrder = in_array(strtolower((string) $request->get('sort_order')), ['asc', 'desc'], true)
            ? strtolower((string) $request->get('sort_order'))
            : 'desc';
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $startDateQuery = $startDate ? \Carbon\Carbon::parse($startDate)->startOfDay() : null;
        $endDateQuery = $endDate ? \Carbon\Carbon::parse($endDate)->endOfDay() : null;

        $stats = $this->getOrdersStats();
        $totalRevenue = Order::where('status', '!=', 'Canceled')->sum('charge');
        [$totalProfit, $todayProfit] = $this->getProfitTotals();

        $query = Order::query()
            ->select([
                'id',
                'order_id',
                'user_id',
                'service_id',
                'provider_id',
                'service_name',
                'api_order_id',
                'link',
                'status',
                'charge',
                'base_rate',
                'quantity',
                'start_count',
                'remains',
                'created_at',
                'is_scheduled',
                'scheduled_time',
                'is_dripfeed',
                'dripfeed_runs',
                'dripfeed_interval',
                'dripfeed_current_run',
                'dripfeed_next_run',
            ])
            ->with([
                'service:id,name,rate,service_id,category_id,cancel,refill',
                'service.category:id,name,platform_id',
                'service.category.platform:id,icon,name',
                'user:id,username,name',
                'user.childPanels:id,user_id,domain',
                'provider:id,name,pricing_type,domain',
            ])
            ->byStatus($status)
            ->byDateRange($startDateQuery, $endDateQuery);

        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ($serviceId) {
            $query->where('service_id', $serviceId);
        }
        if ($orderCode) {
            $query->where('order_id', 'like', '%' . $orderCode . '%');
        }

        $summaryOrders = (clone $query)->get();
        $stats = [
            'total' => $summaryOrders->count(),
            'completed' => $summaryOrders->where('status', 'Completed')->count(),
            'pending' => $summaryOrders->where('status', 'Pending')->count(),
            'canceled' => $summaryOrders->where('status', 'Canceled')->count(),
            'processing' => $summaryOrders->where('status', 'Processing')->count(),
            'in_progress' => $summaryOrders->where('status', 'In progress')->count(),
        ];
        $totalRevenue = $summaryOrders->where('status', '!=', 'Canceled')->sum('charge');
        $totalProfit = 0;
        $todayProfit = 0;
        $today = now()->startOfDay();
        foreach ($summaryOrders as $summaryOrder) {
            $this->attachOrderProfit($summaryOrder);
            $totalProfit += $summaryOrder->profit;
            if ($summaryOrder->created_at >= $today) $todayProfit += $summaryOrder->profit;
        }
        $orders = $query->orderBy($sortBy, $sortOrder)->paginate($perPage)->withQueryString();
        $orders->getCollection()->transform(function ($order) {
            $this->attachOrderProfit($order);
            $order->view_platform_icon_url = $order->service && $order->service->category && $order->service->category->platform && $order->service->category->platform->icon
                ? asset($order->service->category->platform->icon)
                : null;
            $order->view_status_badge_tw = $this->statusBadgeTailwind($order->status_badge_color);
            // Có thể hủy nếu service hỗ trợ HOẶC nếu là đơn đặt lịch chưa chạy
            $order->view_can_cancel = (bool) (
                ($order->is_scheduled && $order->status === 'Pending') ||
                ($order->service && $order->service->cancel && !in_array(strtolower($order->status), ['canceled', 'completed']))
            );
            $order->view_can_cancel_repeat = (bool) ($order->is_repeat && $order->repeat_count > 0 && $order->repeat_current_count < $order->repeat_count && !in_array($order->status, ['Canceled']));
            $order->view_can_refill = (bool) ($order->service && $order->service->refill && strtolower($order->status) === 'completed');
            $order->view_can_process_scheduled = (bool) ($order->is_scheduled && $order->status === 'Pending' && $order->scheduled_time && $order->scheduled_time <= now());
            return $order;
        });

        $currentSite = Site::getCurrentSite();
        $isMainSite = $currentSite && $currentSite->main_site;
        $startDateFormatted = $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : '';
        $endDateFormatted = $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : '';

        $paginationData = PaginationWindow::build($orders);

        $filterStatusOptions = $this->getFilterStatusOptions();
        $filterUserOptions = $this->getFilterUserOptions();
        $filterServiceOptions = $this->getFilterServiceOptions();
        $filterPerPageOptions = $this->getFilterPerPageOptions();

        $ordersFilterConfig = [
            'status' => ['options' => $filterStatusOptions, 'name' => 'status', 'placeholder' => 'Trạng thái', 'searchPlaceholder' => 'Tìm...', 'selected' => $status],
            'user' => ['options' => $filterUserOptions, 'name' => 'user_id', 'placeholder' => 'Người đặt', 'searchPlaceholder' => 'Tìm...', 'selected' => $userId ?? ''],
            'service' => ['options' => $filterServiceOptions, 'name' => 'service_id', 'placeholder' => 'Dịch vụ', 'searchPlaceholder' => 'Tìm...', 'selected' => $serviceId ?? ''],
            'perPage' => ['options' => $filterPerPageOptions, 'name' => 'per_page', 'placeholder' => 'Hiển thị', 'searchPlaceholder' => 'Tìm...', 'selected' => (string) $perPage],
        ];
        $adminOrdersConfig = [
            'showUrl' => route('admin.orders.show', ['id' => '__ID__']),
            'updateStatusUrl' => route('admin.orders.update-status', ['id' => '__ID__']),
            'cancelUrl' => route('admin.orders.cancel', ['id' => '__ID__']),
            'cancelRepeatUrl' => route('admin.orders.cancel-repeat', ['id' => '__ID__']),
            'refillUrl' => route('admin.orders.refill', ['id' => '__ID__']),
            'destroyUrl' => route('admin.orders.destroy', ['id' => '__ID__']),
            'processScheduledUrl' => route('admin.orders.process-scheduled', ['id' => '__ID__']),
            'filterApiUrl' => route('admin.orders.filter-api-orders'),
            'csrf' => csrf_token(),
        ];
        $adminPageAssets = [
            'css' => ['admin-alpine-select', 'admin-orders'],
            'js' => ['admin-alpine-select', 'admin-orders-boot', 'frontend/modules/js/admin-orders-filters', 'admin-orders'],
        ];

        return Inertia::render('Admin/Orders', [
            'orders' => $orders,
            'stats' => $stats,
            'totals' => [
                'revenue' => (float) $totalRevenue,
                'profit' => (float) $totalProfit,
                'todayProfit' => (float) $todayProfit,
            ],
            'filters' => [
                'status' => $status,
                'user_id' => $userId ?? '',
                'service_id' => $serviceId ?? '',
                'order_code' => $orderCode ?? '',
                'per_page' => $perPage,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
                'start_date' => $startDate ?? '',
                'end_date' => $endDate ?? '',
            ],
            'options' => [
                'statuses' => $filterStatusOptions,
                'users' => $filterUserOptions,
                'services' => $filterServiceOptions,
                'perPage' => $filterPerPageOptions,
            ],
            'config' => $adminOrdersConfig,
            'isMainSite' => (bool) $isMainSite,
        ]);
    }
    /** Thống kê đơn hàng (một query) */
    protected function getOrdersStats(): array
    {
        $row = Order::query()
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'Canceled' THEN 1 ELSE 0 END) as canceled,
                SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) as processing,
                SUM(CASE WHEN status = 'In progress' THEN 1 ELSE 0 END) as in_progress
            ")
            ->first();
        return [
            'total' => (int) ($row->total ?? 0),
            'completed' => (int) ($row->completed ?? 0),
            'pending' => (int) ($row->pending ?? 0),
            'canceled' => (int) ($row->canceled ?? 0),
            'processing' => (int) ($row->processing ?? 0),
            'in_progress' => (int) ($row->in_progress ?? 0),
        ];
    }

    /** Tailwind badge classes for order status (no Bootstrap) */
    protected function statusBadgeTailwind(string $color): string
    {
        $map = [
            'warning' => 'bg-amber-100 text-amber-800',
            'info' => 'bg-sky-100 text-sky-800',
            'primary' => 'bg-blue-100 text-blue-800',
            'success' => 'bg-emerald-100 text-emerald-800',
            'danger' => 'bg-red-100 text-red-800',
            'secondary' => 'bg-gray-100 text-gray-800',
        ];
        return $map[$color] ?? $map['secondary'];
    }

    /** Profit totals (completed orders only), optimized with minimal load */
    protected function getProfitTotals(): array
    {
        $today = now()->startOfDay();
        $orders = Order::query()
            ->select('id', 'status', 'charge', 'base_rate', 'quantity', 'remains', 'created_at', 'provider_id', 'service_id')
            ->with(['provider:id,pricing_type', 'service:id,rate'])
            ->get();

        $totalProfit = 0;
        $todayProfit = 0;

        foreach ($orders as $order) {
            $this->attachOrderProfit($order);
            $profit = $order->profit;

            $totalProfit += $profit;
            if ($order->created_at >= $today) {
                $todayProfit += $profit;
            }
        }

        return [(int) round($totalProfit), (int) round($todayProfit)];
    }

    private function computeBaseCost($rate, $quantity, $provider)
    {
        if (!$provider || !$rate) {
            return 0;
        }

        // All rates in database are normalized to "per 1000"
        return ceil(($rate * $quantity) / 1000);
    }

    protected function attachOrderProfit($order): Order
    {
        $baseCost = 0;
        $profit = 0;
        if ($order->relationLoaded('service') && $order->relationLoaded('provider') && $order->charge > 0) {
            $baseRate = $order->base_rate ?? $order->service->rate ?? 0;
            $baseCost = $this->computeBaseCost($baseRate, $order->quantity, $order->provider);

            $status = strtolower($order->status ?? '');
            if ($status === 'canceled') {
                if ($order->remains >= $order->quantity) {
                    $profit = 0;
                } else {
                    // Partial cancel
                    $deliveredQty = max(0, $order->quantity - (int) ($order->remains ?? 0));
                    if ($order->quantity > 0) {
                        $profit = ($order->charge - $baseCost) * ($deliveredQty / $order->quantity);
                    }
                }
            } elseif ($status === 'partial') {
                $deliveredQty = max(0, $order->quantity - (int) ($order->remains ?? 0));
                if ($order->quantity > 0) {
                    $profit = ($order->charge - $baseCost) * ($deliveredQty / $order->quantity);
                }
            } else {
                // Pending, Processing, In progress, Completed
                $profit = $order->charge - $baseCost;
            }
        }
        $order->base_cost = $baseCost;
        $order->profit = (float) $profit;
        return $order;
    }

    /**
     * Helper to call provider API
     */
    private function callProviderApi($provider, $action, array $params = [])
    {
        if (!$provider || !$provider->is_active) {
            return ['error' => 'Nhà cung cấp không khả dụng'];
        }

        if ($provider->domain === 'manual') {
            return ['error' => 'manual'];
        }

        $apiUrl = rtrim($provider->domain, '/');
        if (!str_ends_with($apiUrl, '/api/v2')) {
            $apiUrl .= '/api/v2';
        }

        $apiData = array_merge([
            'key' => $provider->api_key,
            'action' => $action,
        ], $params);

        try {
            $response = Http::asForm()->timeout(30)->post($apiUrl, $apiData);
            return ['response' => $response->json(), 'statusCode' => $response->status(), 'body' => $response->body()];
        } catch (\Exception $e) {
            return ['error' => 'Lỗi kết nối nhà cung cấp: ' . $e->getMessage()];
        }
    }

    protected function getFilterStatusOptions(): array
    {
        $items = [
            'all' => ['label' => 'Tất cả', 'iconSvg' => 'ti ti-list'],
            'Completed' => ['label' => 'Hoàn thành', 'iconSvg' => 'ti ti-circle-check'],
            'Pending' => ['label' => 'Đang chờ', 'iconSvg' => 'ti ti-clock'],
            'Processing' => ['label' => 'Đang xử lý', 'iconSvg' => 'ti ti-refresh'],
            'In progress' => ['label' => 'Đang chạy', 'iconSvg' => 'ti ti-player-play'],
            'Partial' => ['label' => 'Một phần', 'iconSvg' => 'ti ti-chart-pie'],
            'Canceled' => ['label' => 'Đã hủy', 'iconSvg' => 'ti ti-circle-x'],
            'Scheduled' => ['label' => 'Đặt lịch', 'iconSvg' => 'ti ti-calendar-time'],
        ];
        $out = [];
        foreach ($items as $value => $data) {
            $out[] = ['value' => $value, 'label' => $data['label'], 'iconSvg' => $data['iconSvg']];
        }
        return $out;
    }

    protected function getFilterUserOptions(): array
    {
        $users = User::query()->select('id', 'username', 'name')->orderBy('username')->get();
        $out = [['value' => '', 'label' => 'Tất cả người dùng', 'iconSvg' => 'ti ti-users']];
        foreach ($users as $u) {
            $out[] = ['value' => (string) $u->id, 'label' => $u->username ?? $u->name ?? '#' . $u->id, 'iconSvg' => 'ti ti-user'];
        }
        return $out;
    }

    protected function getFilterServiceOptions(): array
    {
        $services = Service::query()
            ->with('category.platform:id,icon')
            ->select('id', 'name', 'category_id')
            ->orderBy('name')
            ->get();
        $out = [['value' => '', 'label' => 'Tất cả dịch vụ']];
        foreach ($services as $s) {
            $icon = null;
            if ($s->relationLoaded('category') && $s->category && $s->category->relationLoaded('platform') && $s->category->platform && $s->category->platform->icon) {
                $icon = asset($s->category->platform->icon);
            }
            $out[] = [
                'value' => (string) $s->id,
                'label' => Str::limit($s->name, 40),
                'icon' => $icon,
                'iconSvg' => 'ti ti-box',
            ];
        }
        return $out;
    }

    protected function getFilterPerPageOptions(): array
    {
        $out = [];
        foreach ([15, 25, 50, 100] as $n) {
            $out[] = ['value' => (string) $n, 'label' => $n . ' dòng', 'iconSvg' => 'ti ti-list-numbers'];
        }
        return $out;
    }

    /**
     * Get order details (for AJAX modal)
     */
    public function show(Request $request, $id)
    {
        $order = Order::with(['user', 'service.category.platform', 'provider'])
            ->findOrFail($id); // Tìm theo id (primary key)

        // Calculate base cost and profit for all orders
        $baseCost = 0;
        $profit = 0;

        // Use order->provider directly (already loaded via with())
        if ($order->service && $order->provider && $order->charge > 0) {
            $baseRate = $order->base_rate ?? $order->service->rate ?? 0;
            $baseCost = $this->computeBaseCost($baseRate, $order->quantity, $order->provider);

            $status = strtolower($order->status ?? '');
            if ($status === 'canceled') {
                if ($order->remains >= $order->quantity) {
                    $profit = 0;
                } else {
                    $deliveredQty = max(0, $order->quantity - (int) ($order->remains ?? 0));
                    if ($order->quantity > 0) {
                        $profit = ($order->charge - $baseCost) * ($deliveredQty / $order->quantity);
                    }
                }
            } elseif ($status === 'partial') {
                $deliveredQty = max(0, $order->quantity - (int) ($order->remains ?? 0));
                if ($order->quantity > 0) {
                    $profit = ($order->charge - $baseCost) * ($deliveredQty / $order->quantity);
                }
            } else {
                $profit = $order->charge - $baseCost;
            }
        }
        // If service or provider is null (deleted), profit = 0 (cannot calculate)

        $order->base_cost = $baseCost;
        $order->profit = $profit;

        $currentSite = Site::getCurrentSite();
        $isMainSite = (bool) ($currentSite && $currentSite->main_site);
        $apiResponse = $order->api_response;
        if (!$isMainSite && is_array($apiResponse)) {
            unset($apiResponse['provider_response']);
        }
        $detail = $this->getOrderDetailViewData($order);
        $html = view('admin.orders.details', array_merge($detail, [
            'isManualProvider' => $isManualProvider ?? false,
        ]))->render();

        return response()->json([
            'success' => true,
            'html' => $html,
            'order' => [
                'id' => $order->id,
                'order_id' => $order->order_id,
                'api_order_id' => $order->api_order_id,
                'status' => $order->status,
                'username' => $order->user?->username ?? $order->user?->name,
                'email' => $order->user?->email,
                'child_panel' => $order->user?->childPanels?->first()?->domain,
                'service_id' => $order->service_id,
                'service_name' => $order->service_name ?: $order->service?->name,
                'platform' => $order->service?->category?->platform?->name,
                'platform_icon' => $order->service?->category?->platform?->icon ? asset($order->service->category->platform->icon) : null,
                'provider' => $order->provider?->name,
                'link' => $order->link,
                'quantity' => (int) $order->quantity,
                'start_count' => (int) $order->start_count,
                'remains' => (int) $order->remains,
                'charge' => (float) $order->charge,
                'base_cost' => (float) $order->base_cost,
                'profit' => (float) $order->profit,
                'request' => $order->api_data,
                'response' => $apiResponse,
                'created_at' => optional($order->created_at)->format('d/m/Y H:i'),
                'updated_at' => optional($order->updated_at)->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Data for order detail modal view (blade only renders, no logic)
     */
    protected function getOrderDetailViewData(Order $order): array
    {
        $currentSite = Site::getCurrentSite();
        $isMainSite = $currentSite && $currentSite->main_site;
        $category = $order->service?->category;
        $platform = $category?->platform ?? null;
        $provider = $order->provider;
        $isManualProvider = $provider && $provider->domain === 'manual';
        $profit = (float) ($order->profit ?? 0);
        $profitClass = $profit >= 0 ? 'success' : 'danger';

        $modalStatusOptions = [
            ['value' => 'Pending', 'label' => 'Đang chờ'],
            ['value' => 'Processing', 'label' => 'Đang xử lý'],
            ['value' => 'In progress', 'label' => 'Đang chạy'],
            ['value' => 'Completed', 'label' => 'Hoàn thành'],
            ['value' => 'Partial', 'label' => 'Một phần'],
            ['value' => 'Canceled', 'label' => 'Đã hủy'],
        ];
        $statusSelectConfig = [
            'options' => $modalStatusOptions,
            'name' => 'modal_status',
            'selected' => (string) $order->status,
            'placeholder' => 'Trạng thái',
            'searchPlaceholder' => 'Tìm...',
        ];

        $platformIconUrl = ($platform && !empty($platform->icon)) ? asset($platform->icon) : null;
        $categoryName = $category ? $category->name : null;
        $providerName = $order->provider ? $order->provider->name : null;

        $user = $order->user;
        $userName = $user ? $user->username : '—';
        $userEmail = $user ? ($user->email ?: 'N/A') : 'N/A';
        $userEmailHref = ($user && $user->email) ? $user->email : '#';
        $userLevel = $user ? strtoupper($user->level ?? 'user') : 'user';
        $userDisplayName = $user ? ($user->name ?? '—') : '—';
        $userPhone = $user ? ($user->phone ?? '—') : '—';

        $chargeFormatted = number_format((float) $order->charge, 0, ',', '.') . '₫';
        $baseCostFormatted = number_format((float) ($order->base_cost ?? 0), 0, ',', '.') . '₫';
        $profitFormatted = number_format($profit, 0, ',', '.') . '₫';
        $quantityFormatted = number_format((int) $order->quantity, 0, ',', '.');
        $startCountFormatted = number_format((int) $order->start_count, 0, ',', '.');
        $remainsFormatted = number_format((int) $order->remains, 0, ',', '.');

        $scheduledTimeFormatted = $order->scheduled_time ? $order->scheduled_time->format('d/m/Y H:i') : '—';
        $dripfeedLabel = $order->is_dripfeed ? sprintf('%d lần / %d phút', (int) $order->dripfeed_runs, (int) $order->dripfeed_interval) : '';
        $dripfeedProgressPct = 0;
        if ($order->is_dripfeed && $order->dripfeed_runs > 0 && $order->dripfeed_current_run > 0) {
            $dripfeedProgressPct = min(100, (int) (($order->dripfeed_current_run / $order->dripfeed_runs) * 100));
        }
        $dripfeedCurrentRun = (int) $order->dripfeed_current_run;
        $dripfeedRuns = (int) $order->dripfeed_runs;
        $dripfeedNextRunFormatted = $order->dripfeed_next_run ? $order->dripfeed_next_run->format('H:i') : null;

        $statusLower = strtolower($order->status ?? '');
        $showCancelButton = $isMainSite && (
            ($order->is_scheduled && $order->status === 'Pending') ||
            ($order->service && $order->service->cancel && !in_array($statusLower, ['canceled', 'completed']))
        );
        $showCancelRepeatButton = (bool) ($order->is_repeat && $order->repeat_count > 0 && $order->repeat_current_count < $order->repeat_count && !in_array($order->status, ['Canceled']));
        $showRefillButton = $isMainSite && $order->service && $order->service->refill && $statusLower === 'completed';

        $createdFormatted = $order->created_at->format('d/m/Y H:i');
        $updatedFormatted = $order->updated_at->format('d/m/Y H:i');
        $apiOrderIdDisplay = $order->api_order_id ?? '—';

        return compact(
            'order',
            'isMainSite',
            'modalStatusOptions',
            'statusSelectConfig',
            'profitClass',
            'platformIconUrl',
            'categoryName',
            'providerName',
            'userName',
            'userEmail',
            'userEmailHref',
            'userLevel',
            'userDisplayName',
            'userPhone',
            'chargeFormatted',
            'baseCostFormatted',
            'profitFormatted',
            'quantityFormatted',
            'startCountFormatted',
            'remainsFormatted',
            'scheduledTimeFormatted',
            'dripfeedLabel',
            'dripfeedProgressPct',
            'dripfeedCurrentRun',
            'dripfeedRuns',
            'dripfeedNextRunFormatted',
            'showCancelButton',
            'showCancelRepeatButton',
            'showRefillButton',
            'createdFormatted',
            'updatedFormatted',
            'apiOrderIdDisplay',
            'isManualProvider'
        );
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:Pending,Processing,In progress,Completed,Partial,Canceled',
            'link' => 'nullable|string|max:2048',
            'quantity' => 'nullable|integer|min:1',
            'charge' => 'nullable|numeric|min:0',
            'start_count' => 'nullable|integer|min:0',
            'remains' => 'nullable|integer|min:0',
            'api_order_id' => 'nullable|string|max:120',
        ]);

        $order = Order::findOrFail($id);

        // Prevent child panels from updating order status manually
        $currentSite = Site::getCurrentSite();
        if ($currentSite && !$currentSite->main_site) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền cập nhật trạng thái đơn hàng. Trạng thái được đồng bộ tự động từ website mẹ.'
            ], 403);
        }

        $oldStatus = $order->status;

        // Get old status display name
        $statusMap = [
            'Pending' => 'Đang chờ',
            'Processing' => 'Đang xử lý',
            'In progress' => 'Đang chạy',
            'Completed' => 'Hoàn thành',
            'Partial' => 'Một phần',
            'Canceled' => 'Đã hủy',
        ];
        $oldStatusDisplay = $statusMap[$oldStatus] ?? $oldStatus;

        $newStatus = $request->status;
        $order->status = $newStatus;

        // Cập nhật các trường thủ công trước khi xử lý hoàn tiền
        if ($request->filled('link')) {
            $order->link = trim((string) $request->link);
        }
        if ($request->has('quantity') && $request->quantity !== null && $request->quantity !== '') {
            $order->quantity = (int) $request->quantity;
        }
        if ($request->has('charge') && $request->charge !== null && $request->charge !== '') {
            $order->charge = (float) $request->charge;
        }
        if ($request->has('start_count') && $request->start_count !== null && $request->start_count !== '') {
            $order->start_count = (int) $request->start_count;
        }
        if ($request->has('remains') && $request->remains !== null && $request->remains !== '') {
            $order->remains = (int) $request->remains;
        }
        if ($request->has('api_order_id')) {
            $order->api_order_id = $request->api_order_id !== null && trim((string) $request->api_order_id) !== ''
                ? trim((string) $request->api_order_id)
                : null;
        }

        // Xử lý hoàn tiền nếu trạng thái là Canceled hoặc Partial
        if (($newStatus === 'Canceled' && $oldStatus !== 'Canceled') || ($newStatus === 'Partial' && $oldStatus !== 'Partial')) {
            $this->processAdminManualRefund($order);
            
            return response()->json([
                'success' => true,
                'message' => 'Trạng thái đơn hàng đã được cập nhật và xử lý hoàn tiền (nếu có).',
                'order' => [
                    'id' => $order->id,
                    'status' => $order->status,
                    'status_display_name' => $order->status_display_name,
                    'status_badge_color' => $order->status_badge_color
                ]
            ]);
        }

        // Set completed_at if status is Completed
        if ($request->status === 'Completed' && !$order->completed_at) {
            $order->completed_at = now();
        }

        $order->save();

        // Propagate status change to linked child panel orders
        try {
            $cronController = new OrderStatusController();
            $cronController->updateLinkedOrders($order);
        } catch (\Exception $e) {
            Log::error('Status propagation failed in Admin\OrderController: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Trạng thái đơn hàng đã được cập nhật từ "' . $oldStatusDisplay . '" sang "' . $order->status_display_name . '"',
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
                'status_display_name' => $order->status_display_name,
                'status_badge_color' => $order->status_badge_color
            ]
        ]);
    }

    /**
     * Process scheduled order immediately (manual trigger)
     */
    public function processScheduledOrder(Request $request, $id)
    {
        $order = Order::with(['service', 'user', 'provider'])
            ->findOrFail($id);

        // Prevent child panels from processing scheduled orders manually
        $currentSite = Site::getCurrentSite();
        if ($currentSite && !$currentSite->main_site) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xử lý đơn hàng này. Mọi thay đổi phải được thực hiện từ website mẹ.'
            ], 403);
        }

        // Check if order is scheduled
        if (!$order->is_scheduled || !$order->scheduled_time) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng này không phải đơn đặt lịch chạy.'
            ], 400);
        }

        // Check if order status is Pending
        if ($order->status !== 'Pending') {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ có thể xử lý đơn hàng có trạng thái "Đang chờ".'
            ], 400);
        }

        // Check if service, user, and provider exist
        if (!$order->service || !$order->user || !$order->provider) {
            return response()->json([
                'success' => false,
                'message' => 'Thông tin đơn hàng không hợp lệ (thiếu dịch vụ, người dùng hoặc nhà cung cấp).'
            ], 400);
        }

        // Check if service is active
        if (!$order->service->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Dịch vụ này đã bị vô hiệu hóa.'
            ], 400);
        }

        // Check if provider is active
        if (!$order->provider->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Nhà cung cấp này đã bị vô hiệu hóa.'
            ], 400);
        }

        try {
            // Prepare API request data from stored api_data
            $apiData = $order->api_data ?? [];

            // Ensure mandatory fields are present (fallback to order columns if api_data is missing them)
            if (!isset($apiData['action'])) {
                $apiData['action'] = 'add';
            }

            if (!isset($apiData['service'])) {
                // Fallback to service_api_id backup or relationship
                $apiData['service'] = $order->service_api_id ?? ($order->service ? $order->service->service_id : null);
            }

            if (!isset($apiData['link'])) {
                $apiData['link'] = $order->link;
            }

            if (!isset($apiData['quantity']) && $order->quantity > 0) {
                // Check service type if needed, but most SMM APIs expect quantity
                $apiData['quantity'] = $order->quantity;
            }

            // Ensure current provider API key is used
            if (isset($apiData['key'])) {
                $apiData['key'] = $order->provider->api_key;
            }
            if (isset($apiData['api_key'])) {
                $apiData['api_key'] = $order->provider->api_key;
            }

            // If no key field exists at all, add it
            if (!isset($apiData['key']) && !isset($apiData['api_key'])) {
                $apiData['key'] = $order->provider->api_key;
            }

            // Prepare API URL
            $apiUrl = rtrim($order->provider->domain, '/');
            if (!str_ends_with($apiUrl, '/api/v2')) {
                $apiUrl .= '/api/v2';
            }

            // Call provider API to create order using optimized helper
            $apiResult = $this->callProviderApi($order->provider, 'add', $apiData);

            if (isset($apiResult['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => $apiResult['error']
                ], 400);
            }

            $apiResponse = $apiResult['response'];

            // Check if order was created successfully
            if (isset($apiResponse['order'])) {
                // Update order with API response
                $order->api_order_id = $apiResponse['order'];
                $order->api_response = $apiResponse;
                $order->status = 'Processing'; // Change status to Processing
                $order->is_scheduled = false; // Mark as no longer scheduled
                $order->scheduled_time = null; // Clear scheduled time

                // If this is a dripfeed order, set next run time
                if ($order->is_dripfeed && $order->dripfeed_runs > 0 && $order->dripfeed_interval > 0) {
                    $order->dripfeed_current_run = 1; // First run completed
                    $order->dripfeed_next_run = now()->addMinutes($order->dripfeed_interval);
                }

                $order->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Đã xử lý đặt hàng thành công.',
                    'order' => [
                        'id' => $order->id,
                        'status' => $order->status,
                        'status_display_name' => $order->status_display_name,
                        'api_order_id' => $order->api_order_id
                    ]
                ]);
            } else {
                // API returned error - show provider error details
                $errorMessage = 'Lỗi khi tạo đơn hàng.';

                // Try to extract error message from API response
                if (isset($apiResponse['error'])) {
                    $errorMessage = $apiResponse['error'];
                } elseif (isset($apiResponse['message'])) {
                    $errorMessage = $apiResponse['message'];
                } elseif (is_string($apiResponse)) {
                    $errorMessage = $apiResponse;
                }

                Log::error('Provider API Order Creation Failed:', [
                    'order_id' => $order->id,
                    'api_response' => $apiResponse,
                    'extracted_error' => $errorMessage
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Lỗi từ nhà cung cấp: ' . $errorMessage,
                    'provider_response' => $apiResponse
                ], 400);
            }
        } catch (\Exception $e) {
            Log::error('Exception in processScheduledOrder:', [
                'order_id' => $id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xử lý đơn hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete an order
     */
    public function destroy($id)
    {
        try {
            $order = Order::findOrFail($id);

            // Prevent child panels from deleting orders manually
            $currentSite = Site::getCurrentSite();
            if ($currentSite && !$currentSite->main_site) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn không có quyền xóa đơn hàng này. Mọi thay đổi phải được thực hiện từ website mẹ.'
                ], 403);
            }

            $orderCode = $order->order_id;

            // Delete the order
            $order->delete();

            return response()->json([
                'success' => true,
                'message' => 'Đơn hàng #' . $orderCode . ' đã được xóa thành công.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi xóa đơn hàng: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel order (admin can cancel for any user)
     */
    public function cancel(Request $request, $id)
    {
        $order = Order::with(['service', 'provider', 'user'])->findOrFail($id);

        $currentSite = Site::getCurrentSite();
        if ($currentSite && !$currentSite->main_site) {
            return response()->json(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện việc này.'], 403);
        }

        if ($order->status === 'Canceled')
            return response()->json(['status' => 'error', 'message' => 'Đã hủy trước đó'], 400);
        if ($order->status === 'Completed')
            return response()->json(['status' => 'error', 'message' => 'Đơn đã hoàn thành'], 400);

        // Xử lý nội bộ nếu là đơn đặt lịch chưa chạy hoặc không có API ID hoặc manual
        if (($order->is_scheduled && $order->status === 'Pending') || !$order->api_order_id || ($order->provider && $order->provider->domain === 'manual')) {
            $this->processInternalCancel($order, 'Đã hủy bởi Admin');
            return response()->json(['status' => 'success', 'message' => 'Đã hủy đơn hàng thành công.']);
        }

        // Gọi API hủy sang Web mẹ/Nhà cung cấp
        $apiResult = $this->callProviderApi($order->provider, 'cancel', [
            'orders' => $order->api_order_id
        ]);

        if (isset($apiResult['error'])) {
            return response()->json(['status' => 'error', 'message' => $apiResult['error']], 400);
        }

        $apiResponse = $apiResult['response'];
        $statusCode = $apiResult['statusCode'] ?? 200;

        $isSuccess = false;
        if (is_array($apiResponse)) {
            foreach ($apiResponse as $item) {
                if (isset($item['cancel']) && ($item['cancel'] == 1 || $item['cancel'] === true || (isset($item['cancel']['error']) && str_contains(strtolower($item['cancel']['error']), 'not found')))) {
                    $isSuccess = true;
                    break;
                }
            }
        }

        if ($isSuccess) {
            $this->processInternalCancel($order, 'Đã hủy bởi Admin (API)');
            return response()->json(['status' => 'success', 'message' => 'Đã hủy đơn hàng thành công.']);
        }

        // Return error message from API if it failed
        $errorMsg = 'Nhà cung cấp không hỗ trợ hủy.';
        if (is_array($apiResponse)) {
            foreach ($apiResponse as $item) {
                if (isset($item['cancel']['error'])) {
                    $errorMsg = $item['cancel']['error'];
                    break;
                }
            }
        }

        return response()->json(['status' => 'error', 'message' => $errorMsg], 400);
    }

    /** Hủy đơn nội bộ (hoàn tiền + cập nhật status) */
    private function processInternalCancel(Order $order, $note = null)
    {
        try {
            DB::transaction(function () use ($order, $note) {
                $user = User::withoutGlobalScope('site')->find($order->user_id);
                if (!$user) {
                    throw new \Exception('Không tìm thấy người dùng');
                }

                $originalCharge = (float) $order->charge;

                // Refund and update balance if not already refunded
                if ($originalCharge > 0) {
                    $hasRefund = \App\Models\Cashflow::withoutGlobalScope('site')
                        ->where('reference_id', $order->id)
                        ->where('reference_type', 'Order')
                        ->where('type', \App\Models\Cashflow::TYPE_REFUND)
                        ->exists();

                    if (!$hasRefund) {
                        $balanceBefore = $user->balance;
                        $user->balance += $originalCharge;
                        $user->save();

                        \App\Models\Cashflow::createRecord(
                            $user,
                            \App\Models\Cashflow::TYPE_REFUND,
                            $originalCharge,
                            "Hoàn tiền đơn hàng #{$order->order_id} (" . ($note ?? 'Hệ thống') . ")",
                            $order->id,
                            'Order',
                            $balanceBefore
                        );
                    }
                }

                // Update order status
                $order->status = 'Canceled';
                $order->is_scheduled = false; // Tắt trạng thái đặt lịch
                $order->scheduled_time = null;
                if ($note) {
                    $order->cancel_note = $note;
                }
                $order->save();

                // Propagate status change to linked orders
                try {
                    $cronController = new OrderStatusController();
                    $cronController->updateLinkedOrders($order);
                } catch (\Exception $e) {
                    Log::error('Status propagation failed in processInternalCancel: ' . $e->getMessage());
                }
            });

            return response()->json([
                [
                    'order' => (int) ($order->api_order_id ?? $order->order_id),
                    'cancel' => 1
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi khi hủy đơn nội bộ: ' . $e->getMessage()
            ], 500);
        }
    }

    /** Hỗ trợ hoàn tiền khi Admin thay đổi trạng thái thủ công */
    private function processAdminManualRefund(Order $order)
    {
        $originalCharge = (float) $order->charge;
        if ($originalCharge <= 0) return;

        // Kiểm tra đã hoàn tiền chưa
        $hasRefund = \App\Models\Cashflow::withoutGlobalScope('site')
            ->where('reference_id', $order->id)
            ->where('reference_type', 'Order')
            ->where('type', \App\Models\Cashflow::TYPE_REFUND)
            ->exists();
        if ($hasRefund) return;

        DB::transaction(function () use ($order, $originalCharge) {
            $user = User::withoutGlobalScope('site')->find($order->user_id);
            if (!$user) return;

            $refundAmount = 0;
            $note = "";

            if ($order->status === 'Canceled') {
                $refundAmount = $originalCharge;
                $note = "Hoàn tiền đơn hàng #{$order->order_id} (Admin cập nhật sang Đã hủy)";
            } elseif ($order->status === 'Partial') {
                if ($order->remains > 0 && $order->quantity > 0) {
                    $refundAmount = round($originalCharge * ($order->remains / $order->quantity), 2);
                    $note = "Hoàn tiền một phần đơn hàng #{$order->order_id} (Admin cập nhật sang Một phần) - Số lượng chưa lên: {$order->remains}";
                }
            }

            if ($refundAmount > 0) {
                $balanceBefore = $user->balance;
                $user->balance += $refundAmount;
                $user->save();

                \App\Models\Cashflow::createRecord(
                    $user,
                    \App\Models\Cashflow::TYPE_REFUND,
                    $refundAmount,
                    $note,
                    $order->id,
                    'Order',
                    $balanceBefore
                );
            }
            
            // Tắt trạng thái đặt lịch nếu có
            $order->is_scheduled = false;
            $order->scheduled_time = null;
            $order->save();

            // Propagate status change to linked orders
            try {
                $cronController = new OrderStatusController();
                $cronController->updateLinkedOrders($order);
            } catch (\Exception $e) {
                Log::error('Status propagation failed in processAdminManualRefund: ' . $e->getMessage());
            }
        });
    }

    /**
     * Refill order (admin can refill for any user)
     */
    public function refill(Request $request, $id)
    {
        $order = Order::with(['service', 'provider', 'user'])->findOrFail($id);

        $currentSite = Site::getCurrentSite();
        if ($currentSite && !$currentSite->main_site) {
            return response()->json(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện việc này.'], 403);
        }

        $apiResult = $this->callProviderApi($order->provider, 'refill', [
            'order' => $order->api_order_id
        ]);

        if (isset($apiResult['error'])) {
            return response()->json(['status' => 'error', 'message' => $apiResult['error']], 400);
        }

        $apiResponse = $apiResult['response'];

        if (isset($apiResponse['refill'])) {
            if (is_array($apiResponse['refill']) && isset($apiResponse['refill']['error'])) {
                return response()->json(['status' => 'error', 'message' => $apiResponse['refill']['error']], 400);
            }

            $refillId = (string) $apiResponse['refill'];

            Refill::create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'refill_id' => $refillId,
                'status' => 'Pending',
                'api_response' => $apiResponse,
            ]);

            // Send notifications before returning
            try {
                $site = \App\Models\Site::getCurrentSite();
                $user = $order->user;
                if ($site) {
                    \App\Helpers\TelegramHelper::sendRefillNotification($order->fresh()->load('service'), $user->fresh(), $site, $order->quantity);
                    if ($site->zalo_enabled) {
                        \App\Helpers\ZaloHelper::sendRefillNotification($order->fresh()->load('service'), $user->fresh(), $site, $order->quantity);
                    }
                }
            } catch (\Exception $e) {
            }

            return response()->json(['status' => 'success', 'message' => 'Đã gửi yêu cầu bảo hành thành công! Mã: ' . $refillId]);
        }

        $errorMsg = $apiResponse['error'] ?? 'Nhà cung cấp trả về kết quả không hợp lệ.';
        return response()->json(['status' => 'error', 'message' => $errorMsg], 400);
    }

    /**
     * Hủy lặp lại đơn hàng (Admin)
     */
    public function cancelRepeat(Request $request, $id)
    {
        $order = Order::findOrFail($id);

        if (!$order->is_repeat) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng này không phải là đơn hàng lặp lại'
            ], 400);
        }

        // Dừng lặp lại bằng cách đánh dấu đã chạy đủ số lượng
        $order->repeat_count = $order->repeat_current_count;
        $order->save();

        return response()->json([
            'success' => true,
            'message' => 'Đã dừng lặp lại đơn hàng thành công. Các lượt lặp tiếp theo sẽ không được thực hiện.'
        ]);
    }

    /**
     * Lọc mã đơn API từ danh sách mã đơn website hoặc link đã buff
     */
    public function filterApiOrders(Request $request)
    {
        $filterType = $request->input('filter_type', 'order_ids');

        if ($filterType === 'links') {
            // Validate links
            $request->validate([
                'buff_links' => 'required|array',
                'buff_links.*' => 'required|url|max:500',
            ], [
                'buff_links.required' => 'Vui lòng nhập danh sách link',
                'buff_links.*.url' => 'Link không hợp lệ',
            ]);

            $buffLinks = $request->input('buff_links', []);

            // Normalize links function
            $normalizeLink = function ($link) {
                if (empty($link)) {
                    return '';
                }
                // Parse URL
                $parsed = parse_url($link);
                if (!$parsed) {
                    return strtolower(trim($link));
                }

                // Rebuild URL without query and fragment, normalize scheme and host
                $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : 'https';
                $host = isset($parsed['host']) ? strtolower($parsed['host']) : '';
                $path = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';

                // Normalize: remove www., convert to lowercase
                $host = preg_replace('/^www\./', '', $host);

                $normalized = $scheme . '://' . $host . $path;
                return strtolower(trim($normalized));
            };

            // Normalize input links
            $normalizedLinks = array_map($normalizeLink, $buffLinks);
            $normalizedLinks = array_filter($normalizedLinks); // Remove empty

            if (empty($normalizedLinks)) {
                return response()->json([
                    'status' => 'success',
                    'api_order_ids' => [],
                    'count' => 0,
                    'message' => 'Không tìm thấy link hợp lệ'
                ]);
            }

            // Tìm các order có link khớp (so sánh normalized)
            $orders = Order::whereNotNull('api_order_id')
                ->where('api_order_id', '!=', '')
                ->whereNotNull('link')
                ->where('link', '!=', '')
                ->get()
                ->filter(function ($order) use ($normalizedLinks, $normalizeLink) {
                    $orderLink = $normalizeLink($order->link);
                    return !empty($orderLink) && in_array($orderLink, $normalizedLinks);
                })
                ->pluck('api_order_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        } else {
            // Validate order IDs
            $request->validate([
                'website_order_ids' => 'required|array',
                'website_order_ids.*' => 'required|string|max:20',
            ]);

            $websiteOrderIds = $request->input('website_order_ids', []);

            // Tìm các order có order_id trong danh sách
            $orders = Order::whereIn('order_id', $websiteOrderIds)
                ->whereNotNull('api_order_id')
                ->where('api_order_id', '!=', '')
                ->pluck('api_order_id')
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        }

        return response()->json([
            'status' => 'success',
            'api_order_ids' => $orders,
            'count' => count($orders),
            'message' => count($orders) > 0
                ? 'Tìm thấy ' . count($orders) . ' mã đơn API'
                : 'Không tìm thấy mã đơn API nào'
        ]);
    }
}
