<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Models\Currency;
use App\Models\Order;
use App\Models\Refill;
use App\Models\Service;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /** Lịch sử đơn hàng */
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($request->has('order_id') && $request->ajax()) {
            return $this->show($request);
        }

        $status = $request->get('status', 'all');
        $platformId = $request->get('platform_id');
        $serviceId = $request->get('service_id');
        $searchId = $request->get('id');
        $link = $request->get('link');
        $categoryId = $request->get('category_id');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $orderType = $request->get('order_type');
        $hasRefill = $request->boolean('has_refill');
        $canCancel = $request->boolean('can_cancel');
        $perPage = $request->get('per_page', 10);
        $sortBy = in_array($request->get('sort_by'), ['id', 'order_id', 'service_id', 'charge', 'quantity', 'status', 'created_at', 'updated_at'], true)
            ? $request->get('sort_by')
            : 'created_at';
        $sortOrder = in_array(strtolower((string) $request->get('sort_order')), ['asc', 'desc'], true)
            ? strtolower((string) $request->get('sort_order'))
            : 'desc';

        $orders = $this->getOrdersWithFilters($user, $status, $platformId, $serviceId, $sortBy, $sortOrder, $perPage, $searchId, $link, $categoryId, $dateFrom, $dateTo, $orderType, $hasRefill, $canCancel);
        $stats = $this->getOrderStatistics($user);
        $totalPaidVnd = $this->getTotalPaid($user);
        $this->calculateOrderBaseCosts($orders);

        $currencies = Currency::getActive();
        $defaultCurrency = Currency::getDefault();
        $selectedCurrency = $this->getSelectedCurrency($defaultCurrency);
        $totalPaid = $this->convertOrdersCurrency($orders, $totalPaidVnd, $selectedCurrency);

        $statusConfig = [
            'Pending' => ['label' => 'Đang chờ', 'badge' => 'warning'],
            'Processing' => ['label' => 'Đang xử lý', 'badge' => 'info'],
            'In progress' => ['label' => 'Đang chạy', 'badge' => 'primary'],
            'Completed' => ['label' => 'Hoàn thành', 'badge' => 'success'],
            'Partial' => ['label' => 'Một phần', 'badge' => 'warning'],
            'Canceled' => ['label' => 'Đã hủy', 'badge' => 'danger'],
            'Scheduled' => ['label' => 'Đặt lịch', 'badge' => 'info'],
        ];
        $orders->getCollection()->transform(function ($order) use ($statusConfig) {
            $effectiveStatus = ($order->is_scheduled && $order->status === 'Pending') ? 'Scheduled' : $order->status;
            $order->status_label = $statusConfig[$effectiveStatus]['label'] ?? $order->status;
            $order->status_badge = $statusConfig[$effectiveStatus]['badge'] ?? 'secondary';
            $order->status_lower = strtolower($order->status);
            return $order;
        });

        $this->prepareOrdersForView($orders->getCollection(), $selectedCurrency);
        $platforms = $this->getPlatformsWithServices($user);

        $filterBase = $request->except('page');
        $perPageKey = (int) $perPage;
        $sortByKey = (string) $sortBy;
        $sortOrderKey = (string) $sortOrder;

        $perPageOptionsRaw = [10 => '10', 25 => '25', 50 => '50', 100 => '100', 500 => '500'];
        $perPageOptions = [];
        foreach ($perPageOptionsRaw as $value => $label) {
            $perPageOptions[] = [
                'label' => $label,
                'url' => route('client.orders', array_merge($filterBase, ['per_page' => $value, 'page' => 1])),
                'is_active' => $perPageKey === (int) $value,
            ];
        }

        $sortByLabelsRaw = [
            'created_at' => 'Thời gian đặt hàng',
            'order_id' => 'Mã đơn hàng',
            'status' => 'Trạng thái',
            'charge' => 'Thanh toán',
        ];
        $sortByLabels = [];
        foreach ($sortByLabelsRaw as $value => $label) {
            $sortByLabels[] = [
                'label' => $label,
                'url' => route('client.orders', array_merge($filterBase, ['sort_by' => $value, 'page' => 1])),
                'is_active' => $sortByKey === $value,
            ];
        }

        $sortOrderLabelsRaw = ['desc' => 'Mới nhất', 'asc' => 'Cũ nhất'];
        $sortOrderLabels = [];
        foreach ($sortOrderLabelsRaw as $value => $label) {
            $sortOrderLabels[] = [
                'label' => $label,
                'url' => route('client.orders', array_merge($filterBase, ['sort_order' => $value, 'page' => 1])),
                'is_active' => $sortOrderKey === $value,
            ];
        }

        $perPageLabel = $perPageOptionsRaw[$perPageKey] ?? (string) $perPage;
        $sortByLabel = $sortByLabelsRaw[$sortByKey] ?? $sortByKey;
        $sortOrderLabel = $sortOrderLabelsRaw[$sortOrderKey] ?? $sortOrderKey;

        $platformFilters = collect($platforms)
            ->unique('id')
            ->values()
            ->map(function ($platform) use ($platformId, $serviceId) {
                $platformIcon = $platform->icon ? asset($platform->icon) : '';
                $hasServices = isset($platform->services) && $platform->services && $platform->services->count() > 0;
                $isActive = isset($platformId) && (string) $platformId === (string) $platform->id && !isset($serviceId);

                return [
                    'id' => $platform->id,
                    'name' => $platform->name,
                    'icon' => $platformIcon,
                    'has_services' => $hasServices,
                    'is_active' => $isActive,
                ];
            });

        // GIF icons for status filter (stored in public/frontend/package/)
        // Order: all, loading, pending, running, complete, refund, canceled
        $statusGifIcons = [
            'all' => 'frontend/package/all.gif',
            'Processing' => 'frontend/package/loading.gif',
            'Pending' => 'frontend/package/pending.gif',
            'In progress' => 'frontend/package/running.gif',
            'Completed' => 'frontend/package/complete.gif',
            'Partial' => 'frontend/package/refund.gif',
            'Canceled' => 'frontend/package/canceled.gif',
        ];

        // Platform services data for modal (render-only in blade, consumed by external JS)
        $platformServicesData = collect($platforms)
            ->filter(function ($platform) {
                return isset($platform->services) && $platform->services && $platform->services->count() > 0;
            })
            ->mapWithKeys(function ($platform) {
                $iconUrl = $platform->icon ? asset($platform->icon) : '';
                return [
                    (string) $platform->id => [
                        'name' => (string) $platform->name,
                        'icon' => (string) $iconUrl,
                        'services' => $platform->services->map(function ($service) {
                            return [
                                'id' => $service->id,
                                'name' => (string) $service->name,
                                'category_id' => $service->category_id,
                                'category_name' => (string) optional($service->category)->name,
                            ];
                        })->values()->all(),
                    ],
                ];
            })
            ->all();

        // URLs needed by external JS (avoid inline scripts in blade)
        $ordersPageUrls = [
            'cancel' => route('api.v2.orders.store'), // POST /api/v2 với action=cancel, orders=...
            'refill' => route('api.v2.orders.store'), // POST /api/v2 với action=refill, order=...
            'cancel_repeat' => route('client.orders.cancel-repeat'),
            'refills' => route('client.refills'),
        ];

        // URLs cho filter/href, chuẩn bị sẵn cho Blade chỉ render
        $ordersIndexUrl = route('client.orders');

        // Meta phân trang cho Blade
        $ordersMeta = [
            'first_item' => $orders->firstItem() ?? 0,
            'last_item' => $orders->lastItem() ?? 0,
            'total' => $orders->total(),
        ];

        // Tổng tiền đã thanh toán dạng chuỗi hiển thị
        if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
            $totalPaidLabel = $selectedCurrency->format(
                $totalPaid,
                $selectedCurrency->decimal_places < 4 ? 4 : $selectedCurrency->decimal_places
            );
        } else {
            $totalPaidLabel = number_format($totalPaid, 0, ',', '.') . '₫';
        }

        // Dữ liệu platforms/services cho JS (JSON string an toàn)
        $platformServicesJson = e(json_encode($platformServicesData));

        $pageTitle = 'Lịch sử đơn hàng';
        $site = Site::getCurrentSite();
        if ($site && $site->site_name) {
            $pageTitle .= ' - ' . $site->site_name;
        }

        return view('client.orders.index', compact(
            'orders',
            'stats',
            'totalPaid',
            'status',
            'platformId',
            'serviceId',
            'perPage',
            'sortBy',
            'sortOrder',
            'currencies',
            'defaultCurrency',
            'selectedCurrency',
            'platforms',
            'pageTitle',
            'statusConfig',
            'filterBase',
            'perPageOptions',
            'sortByLabels',
            'sortOrderLabels',
            'perPageLabel',
            'sortByLabel',
            'sortOrderLabel',
            'platformFilters',
            'statusGifIcons',
            'platformServicesData',
            'ordersPageUrls',
            'ordersIndexUrl',
            'ordersMeta',
            'totalPaidLabel',
            'platformServicesJson'
        ));
    }

    /**
     * Get orders with filters applied
     */
    private function getOrdersWithFilters($user, $status, $platformId, $serviceId, $sortBy, $sortOrder, $perPage, $searchId = null, $link = null, $categoryId = null, $dateFrom = null, $dateTo = null, $orderType = null, $hasRefill = false, $canCancel = false)
    {
        $query = Order::with(['service.category.platform', 'provider', 'service'])
            ->where('user_id', $user->id)
            ->byStatus($status)
            ->orderBy($sortBy, $sortOrder);

        if ($searchId) {
            $query->where(function ($q) use ($searchId) {
                $q->where('order_id', 'LIKE', '%' . $searchId . '%')
                  ->orWhere('id', 'LIKE', '%' . $searchId . '%');
            });
        }

        if ($link) {
            $query->where('link', 'LIKE', '%' . $link . '%');
        }

        if ($categoryId) {
            $query->whereHas('service', fn ($q) => $q->where('category_id', $categoryId));
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($orderType === 'scheduled') {
            $query->where('is_scheduled', true);
        } elseif ($orderType === 'normal') {
            $query->where(fn ($q) => $q->where('is_scheduled', false)->orWhereNull('is_scheduled'));
        }

        if ($hasRefill) {
            $query->whereHas('service', fn ($q) => $q->where('refill', true));
        }

        if ($canCancel) {
            $query->whereHas('service', fn ($q) => $q->where('cancel', true));
        }

        if ($serviceId) {
            $query->where('service_id', $serviceId);
        } elseif ($platformId) {
            $query->whereHas('service.category', function ($q) use ($platformId) {
                $q->where('platform_id', $platformId);
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Get order statistics by status
     */
    private function getOrderStatistics($user)
    {
        return [
            'all' => Order::where('user_id', $user->id)->count(),
            'processing' => Order::where('user_id', $user->id)->where('status', 'Processing')->count(),
            'pending' => Order::where('user_id', $user->id)->where('status', 'Pending')->count(),
            'in_progress' => Order::where('user_id', $user->id)->where('status', 'In progress')->count(),
            'completed' => Order::where('user_id', $user->id)->where('status', 'Completed')->count(),
            'partial' => Order::where('user_id', $user->id)->where('status', 'Partial')->count(),
            'canceled' => Order::where('user_id', $user->id)->where('status', 'Canceled')->count(),
        ];
    }

    /**
     * Get total paid amount in VND
     */
    private function getTotalPaid($user)
    {
        return Order::where('user_id', $user->id)
            ->where('status', '!=', 'Canceled')
            ->sum('charge');
    }

    /**
     * Calculate base cost for each order
     */
    private function calculateOrderBaseCosts($orders)
    {
        $orders->getCollection()->transform(function ($order) {
            $baseCost = 0;

            if ($order->service && $order->provider && $order->charge > 0) {
                // Ưu tiên dùng base_rate từ order (giá gốc tại thời điểm tạo đơn)
                // Nếu không có, fallback về service->rate (cho các đơn cũ)
                $baseRate = $order->base_rate ?? $order->service->rate ?? 0;

                if ($baseRate > 0) {
                    $baseCost = ceil(($baseRate * $order->quantity) / 1000);
                }
            }

            $order->base_cost = $baseCost;
            return $order;
        });
    }

    /**
     * Get selected currency or default
     */
    private function getSelectedCurrency($defaultCurrency)
    {
        $selectedCurrencyId = session('selected_currency_id');
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
            if ($selectedCurrency) {
                return $selectedCurrency;
            }
        }
        return $defaultCurrency;
    }

    /**
     * Convert orders currency if not VND
     */
    private function convertOrdersCurrency($orders, $totalPaidVnd, $selectedCurrency)
    {
        $totalPaid = $totalPaidVnd;

        if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
            foreach ($orders as $order) {
                if ($order->charge > 0) {
                    $order->charge_converted = $selectedCurrency->convertFromVnd($order->charge);
                } else {
                    $order->charge_converted = 0;
                }
            }

            if ($totalPaidVnd > 0) {
                $totalPaid = $selectedCurrency->convertFromVnd($totalPaidVnd);
            }
        }

        return $totalPaid;
    }

    /**
     * Chuẩn bị các field hiển thị cho từng order (view-model cho Blade)
     */
    private function prepareOrdersForView($orders, $selectedCurrency)
    {
        foreach ($orders as $order) {
            // Platform info
            $platform = $order->service && $order->service->category ? $order->service->category->platform : null;
            $order->platform_icon_url = $platform && $platform->icon ? asset($platform->icon) : '';
            $order->platform_name = $platform->name ?? '';

            // Giá thanh toán label
            if ($selectedCurrency && $selectedCurrency->code !== 'VND' && isset($order->charge_converted)) {
                $order->charge_label = $selectedCurrency->format(
                    $order->charge_converted,
                    $selectedCurrency->decimal_places < 4 ? 4 : $selectedCurrency->decimal_places
                );
            } else {
                $charge = (float) ($order->charge ?? 0);
                $order->charge_label = number_format($charge, 0, ',', '.') . '₫';
            }

            // Số lượng / start / remains label
            $order->quantity_label = number_format($order->quantity, 0, ',', '.');
            $order->start_count_label = number_format($order->start_count, 0, ',', '.');
            $order->remains_label = number_format($order->remains, 0, ',', '.');

            // Thời gian hiển thị
            $order->created_at_label = $order->created_at
                ? $order->created_at->format('d/m/Y H:i')
                : '';
            $order->updated_at_label = $order->updated_at
                ? $order->updated_at->format('d/m/Y H:i')
                : '';

            // Tên dịch vụ rút gọn
            $serviceName = (string) ($order->service_name_display ?? '');
            $order->service_name_short = mb_strlen($serviceName) > 40
                ? mb_substr($serviceName, 0, 37) . '...'
                : $serviceName;
            $order->service_name_short_mobile = mb_strlen($serviceName) > 50
                ? mb_substr($serviceName, 0, 47) . '...'
                : $serviceName;

            // Link rút gọn
            $link = (string) ($order->link ?? '');
            $order->link_short = mb_strlen($link) > 50
                ? mb_substr($link, 0, 47) . '...'
                : $link;
            $order->link_short_mobile = mb_strlen($link) > 40
                ? mb_substr($link, 0, 37) . '...'
                : $link;

            // Lý do huỷ
            $cancelNote = (string) ($order->cancel_note ?? '');
            $order->cancel_note_short = mb_strlen($cancelNote) > 50
                ? mb_substr($cancelNote, 0, 47) . '...'
                : $cancelNote;
            $order->cancel_note_encoded = e($cancelNote);

            // Comments encode để dùng trong data-attr
            if ($order->comments) {
                $order->comments_encoded = e(json_encode($order->comments));
            } else {
                $order->comments_encoded = '';
            }

            // Repeat status
            $order->can_cancel_repeat = $order->is_repeat && $order->repeat_count > 0 && $order->repeat_current_count < $order->repeat_count && !in_array($order->status, ['Canceled']);
        }
    }

    /**
     * Get platforms with services for user's orders
     */
    private function getPlatformsWithServices($user)
    {
        // Load every active service so the advanced filters are populated even
        // when the current user has not ordered that service before.
        $services = Service::query()
            ->select(['id', 'category_id', 'name'])
            ->with(['category:id,platform_id,name,is_active', 'category.platform:id,name,icon,is_active,order'])
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->whereHas('category.platform', fn ($query) => $query->where('is_active', true))
            ->get()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return $services
            ->groupBy(fn ($service) => $service->category->platform_id)
            ->map(function ($platformServices) {
                $platform = $platformServices->first()->category->platform;
                $platform->setRelation('services', $platformServices->values());
                return $platform;
            })
            ->sortBy(fn ($platform) => [$platform->order ?? 999, $platform->name])
            ->values();
    }
    /**
     * Show order details
     */
    public function show(Request $request)
    {
        $user = Auth::user();
        $orderId = $request->get('order_id');

        $order = Order::with(['service.category.platform', 'provider', 'service'])
            ->where('user_id', $user->id)
            ->where('order_id', $orderId)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng không tồn tại'
            ], 404);
        }

        $statusColors = [
            'Pending' => 'warning',
            'Processing' => 'info',
            'In progress' => 'primary',
            'Completed' => 'success',
            'Partial' => 'warning',
            'Canceled' => 'danger',
        ];

        $statusNames = [
            'Pending' => 'Đang chờ',
            'Processing' => 'Đang xử lý',
            'In progress' => 'Đang chạy',
            'Completed' => 'Hoàn thành',
            'Partial' => 'Một phần',
            'Canceled' => 'Đã hủy',
            'Scheduled' => 'Đặt lịch',
        ];

        $effectiveStatus = ($order->is_scheduled && $order->status === 'Pending') ? 'Scheduled' : $order->status;
        $badgeColor = $statusColors[$effectiveStatus] ?? 'secondary';
        $displayName = $statusNames[$effectiveStatus] ?? $order->status;

        $html = view('client.orders.details', compact('order', 'badgeColor', 'displayName'))->render();

        return response()->json([
            'success' => true,
            'html' => $html
        ]);
    }

    /**
     * Cancel order(s).
     * - API format: action=cancel, orders=id1,id2,... (comma-separated, tối đa 100). Response: [{ order: id, cancel: 1|{error: "..."} }, ...]
     * - Legacy: order_id=... (một đơn). Response: giữ format cũ (array 1 phần tử hoặc từ provider).
     */
    public function cancel(Request $request)
    {
        $user = Auth::user();

        // API format: action=cancel, orders=id1,id2,id3 (tối đa 100)
        $ordersParam = $request->input('orders');
        $action = $request->input('action');
        if (($action === 'cancel' || $request->has('orders')) && $ordersParam !== null && $ordersParam !== '') {
            return $this->cancelBatch($request, $user, $ordersParam);
        }

        // Legacy: single order_id
        $orderId = $request->get('order_id');
        $order = Order::with(['service', 'provider'])
            ->where('user_id', $user->id)
            ->where('order_id', $orderId)
            ->first();

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Đơn hàng không tồn tại'
            ], 404);
        }

        $result = $this->cancelSingleOrder($order);
        if (isset($result['error'])) {
            return response()->json([
                [
                    'order' => (int) $order->order_id,
                    'cancel' => ['error' => $result['error']]
                ]
            ], $result['code'] ?? 400);
        }

        return response()->json($result['response'], $result['statusCode']);
    }

    /**
     * Hủy nhiều đơn: orders = chuỗi id cách nhau bởi dấu phẩy (tối đa 100).
     * Response: [{ order: id, cancel: 1 }, { order: id, cancel: { error: "..." } }, ...]
     */
    private function cancelBatch(Request $request, $user, string $ordersParam)
    {
        $orderIdsArray = array_map('trim', explode(',', $ordersParam));
        $orderIdsArray = array_filter($orderIdsArray);
        $orderIdsArray = array_slice($orderIdsArray, 0, 100);

        $result = [];
        foreach ($orderIdsArray as $orderId) {
            $order = Order::with(['service', 'provider'])
                ->where('user_id', $user->id)
                ->where('order_id', $orderId)
                ->first();

            if (!$order) {
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Incorrect order ID']
                ];
                continue;
            }

            $single = $this->cancelSingleOrder($order);
            if (isset($single['error'])) {
                $result[] = [
                    'order' => (int) $order->order_id,
                    'cancel' => ['error' => $single['error']]
                ];
                continue;
            }

            $result[] = [
                'order' => (int) $order->order_id,
                'cancel' => 1
            ];
        }

        return response()->json($result);
    }

    /**
     * Helper to call provider API (usually Mother Site for Child Panels)
     */
    private function callProviderApi($provider, $action, array $params = [])
    {
        if (!$provider || !$provider->is_active) {
            return ['error' => 'Nhà cung cấp không khả dụng'];
        }

        if ($provider->domain === 'manual') {
            return ['error' => 'manual']; // Special flag for internal handling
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
            $request = Http::asForm()->connectTimeout(15)->timeout(60)
                ->withOptions(['force_ip_resolve' => 'v4']);
            $proxy = trim((string) env('API_PROXY', ''));
            if ($proxy !== '') $request = $request->withOptions(['proxy' => $proxy]);
            $response = $request->post($apiUrl, $apiData);
            return ['response' => $response->json(), 'statusCode' => $response->status()];
        } catch (\Exception $e) {
            return ['error' => 'Lỗi kết nối nhà cung cấp: ' . $e->getMessage()];
        }
    }

    /**
     * Hủy một đơn: gọi provider API, trả về response hoặc error.
     * @return array{response?: mixed, statusCode?: int}|array{error: string, code?: int}
     */
    private function cancelSingleOrder(Order $order)
    {
        if ($order->status === 'Canceled') {
            return ['error' => 'Đơn hàng đã được hủy trước đó'];
        }
        if ($order->status === 'Completed') {
            return ['error' => 'Không thể hủy đơn hàng đã hoàn thành'];
        }
        if (!$order->service || ($order->status !== 'Pending' && !$order->service->cancel)) {
            if (!($order->is_scheduled && $order->status === 'Pending')) {
                return ['error' => 'Dịch vụ này không hỗ trợ hủy đơn hàng'];
            }
        }

        // Handle internal cancellation if no API order ID or manual provider
        if (!$order->api_order_id || ($order->provider && $order->provider->domain === 'manual')) {
            return $this->processInternalCancel($order, 'Đã hủy đơn hàng (Xử lý nội bộ)');
        }

        // Call Provider/Mother Site API
        $apiResult = $this->callProviderApi($order->provider, 'cancel', [
            'orders' => $order->api_order_id
        ]);

        if (isset($apiResult['error'])) {
            // If manual flag returned (redundant check but safe), handle internally
            if ($apiResult['error'] === 'manual') {
                return $this->processInternalCancel($order, 'Hủy đơn hàng thủ công');
            }
            return ['error' => $apiResult['error']];
        }

        $apiResponse = $apiResult['response'];
        $statusCode = $apiResult['statusCode'];

        if (!$apiResponse) {
            return [
                'response' => [
                    ['order' => (int) $order->order_id, 'cancel' => ['error' => 'Không thể kết nối với nhà cung cấp. Vui lòng thử lại sau.']]
                ],
                'statusCode' => $statusCode ?: 500
            ];
        }

        // Check if cancellation was successful in API response
        $isSuccess = false;
        if (is_array($apiResponse)) {
            foreach ($apiResponse as $item) {
                // SMM API usually returns cancel: 1 or cancel: true. 
                // Also treat "not found" as success because it means it's gone from provider.
                if (isset($item['cancel']) && ($item['cancel'] == 1 || $item['cancel'] === true || (isset($item['cancel']['error']) && str_contains(strtolower($item['cancel']['error']), 'not found')))) {
                    $isSuccess = true;
                    break;
                }
            }
        }

        if ($isSuccess) {
            return $this->processInternalCancel($order, 'Đã hủy đơn hàng (API)');
        }

        // Map API Order ID back to Website Order ID in response for error cases
        $webOrderId = (int) $order->order_id;
        $apiOrderId = $order->api_order_id;
        if (is_array($apiResponse)) {
            foreach ($apiResponse as &$item) {
                if (isset($item['order']) && $item['order'] == $apiOrderId) {
                    $item['order'] = $webOrderId;
                }
            }
        }

        return ['response' => $apiResponse, 'statusCode' => $statusCode];
    }

    /**
     * Hủy đơn nội bộ (hoàn tiền + cập nhật status)
     */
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
                    $cronController = new \App\Http\Controllers\Cronjob\OrderStatusController();
                    $cronController->updateLinkedOrders($order);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Status propagation failed in Client\OrderController: ' . $e->getMessage());
                }
            });

            return [
                'response' => [['order' => (int) $order->order_id, 'cancel' => 1]],
                'statusCode' => 200
            ];
        } catch (\Exception $e) {
            return ['error' => 'Lỗi khi hủy đơn nội bộ: ' . $e->getMessage()];
        }
    }

    /**
     * Bảo hành đơn hàng. API v2: action=refill, order=Order ID. Response: { "refill": "..." }
     */
    public function refill(Request $request)
    {
        $user = Auth::user();
        $orderId = $request->input('order') ?? $request->input('order_id');

        $order = Order::with(['service', 'provider'])
            ->where('user_id', $user->id)
            ->where('order_id', $orderId)
            ->first();

        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Đơn hàng không tồn tại'], 404);
        }

        if ($order->status !== 'Completed') {
            return response()->json(['status' => 'error', 'message' => 'Chỉ có thể bảo hành đơn hàng đã hoàn thành'], 400);
        }

        if (!$order->service->refill) {
            return response()->json(['status' => 'error', 'message' => 'Dịch vụ này không hỗ trợ bảo hành'], 400);
        }

        if (!$order->api_order_id) {
            return response()->json(['status' => 'error', 'message' => 'Không tìm thấy ID đơn hàng gốc tại nhà cung cấp'], 400);
        }

        // Gọi API qua hàm helper
        $apiResult = $this->callProviderApi($order->provider, 'refill', [
            'order' => $order->api_order_id
        ]);

        if (isset($apiResult['error'])) {
            return response()->json(['status' => 'error', 'message' => $apiResult['error']], 400);
        }

        $apiResponse = $apiResult['response'];
        $statusCode = $apiResult['statusCode'];

        if (!$apiResponse) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối với nhà cung cấp. Vui lòng thử lại sau.'
            ], $statusCode ?: 500);
        }

        // Check for error in response
        if (isset($apiResponse['error'])) {
            $errorMessage = is_string($apiResponse['error']) ? $apiResponse['error'] : 'Không thể bảo hành đơn hàng.';
            return response()->json(['status' => 'error', 'message' => $errorMessage], 400);
        }

        if (isset($apiResponse['refill'])) {
            if (is_array($apiResponse['refill']) && isset($apiResponse['refill']['error'])) {
                return response()->json(['status' => 'error', 'message' => $apiResponse['refill']['error']], 400);
            }

            $refillId = (string) $apiResponse['refill'];
            if (empty($refillId)) {
                return response()->json(['status' => 'error', 'message' => 'ID bảo hành không hợp lệ từ nhà cung cấp.'], 400);
            }

            // Tạo bản ghi bảo hành local
            \App\Models\Refill::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'refill_id' => $refillId,
                'status' => 'Pending'
            ]);

            // Send notifications before returning success
            try {
                $site = \App\Models\Site::getCurrentSite();
                if ($site) {
                    \App\Helpers\TelegramHelper::sendRefillNotification($order->fresh()->load('service'), $user->fresh(), $site, $order->quantity);
                    if ($site->zalo_enabled) {
                        \App\Helpers\ZaloHelper::sendRefillNotification($order->fresh()->load('service'), $user->fresh(), $site, $order->quantity);
                    }
                }
            } catch (\Exception $e) {
                // Silent fail
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Gửi yêu cầu bảo hành thành công! Mã bảo hành: ' . $refillId,
                'refill' => $refillId,
                'refill_order_id' => $refillId
            ]);
        }

        return response()->json(['status' => 'error', 'message' => 'Phản hồi từ nhà cung cấp không đúng định dạng.'], 400);
    }

    /**
     * Hủy lặp lại đơn hàng
     */
    public function cancelRepeat(Request $request)
    {
        $user = Auth::user();
        $orderId = $request->input('order_id');

        $order = Order::where('user_id', $user->id)
            ->where('order_id', $orderId)
            ->first();

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Đơn hàng không tồn tại'
            ], 404);
        }

        if (!$order->is_repeat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Đơn hàng này không phải là đơn hàng lặp lại'
            ], 400);
        }

        // Dừng lặp lại bằng cách đánh dấu đã chạy đủ số lượng
        $order->repeat_count = $order->repeat_current_count;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã dừng lặp lại đơn hàng thành công. Các lượt lặp tiếp theo sẽ không được thực hiện.'
        ]);
    }
}
