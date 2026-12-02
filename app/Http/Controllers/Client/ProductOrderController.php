<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use App\Models\Currency;
use App\Models\Product;
use App\Models\ProductItem;
use App\Models\ProductOrder;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ProductOrderController extends Controller
{
    /**
     * Mua sản phẩm
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:10',
            'contact_info' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();

        // Check if email verification is required (from site settings)
        $site = Site::getCurrentSite();
        $emailVerificationRequired = $site ? ($site->email_verification_required ?? true) : true;

        // Check if email is verified (only if email verification is required) - Commented out by request
        /*
        if ($emailVerificationRequired && !$user->hasVerifiedEmail()) {
            return response()->json([
                'status' => 'error',
                'title' => 'Email chưa được xác thực',
                'message' => 'Vui lòng xác thực email trước khi mua sản phẩm. Vui lòng kiểm tra hộp thư và click vào link xác thực, hoặc <a href="' . route('client.account') . '" style="color: #4680ff; text-decoration: underline;">gửi lại email xác thực</a>.',
            ], 403);
        }
        */

        // Check if terms are accepted
        if (!$user->hasAcceptedTerms()) {
            return response()->json([
                'status' => 'error',
                'title' => 'Chưa đồng ý điều khoản',
                'message' => 'Vui lòng đồng ý với điều khoản sử dụng trước khi mua sản phẩm. <a href="' . route('terms') . '" style="color: #4680ff; text-decoration: underline;">Xem điều khoản</a>.',
            ], 403);
        }

        // Check if payment PIN is required (from site settings)
        $site = Site::getCurrentSite();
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

            // Validate payment PIN
            $request->validate([
                'payment_pin' => 'required|string|size:6',
            ], [
                'payment_pin.required' => 'Vui lòng nhập mã PIN thanh toán',
                'payment_pin.size' => 'Mã PIN phải có 6 chữ số',
            ]);

            // Verify payment PIN
            if (!$user->verifyPaymentPin($request->payment_pin)) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Mã PIN không chính xác',
                    'message' => 'Mã PIN thanh toán không chính xác. Vui lòng thử lại.',
                ], 422);
            }
        }

        $product = Product::findOrFail($request->product_id);

        // Kiểm tra sản phẩm có đang hoạt động không
        if (!$product->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sản phẩm không khả dụng!'
            ], 400);
        }

        // Tính tổng tiền
        $price = $product->sale_price ?? $product->price;
        $totalPrice = $price * $request->quantity;

        // Kiểm tra số dư
        if ($user->balance < $totalPrice) {
            return response()->json([
                'status' => 'error',
                'message' => 'Số dư không đủ! Vui lòng nạp thêm tiền.'
            ], 400);
        }

        DB::beginTransaction();
        try {
            // Lock user row để tránh race condition
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            // Kiểm tra lại số dư sau khi lock
            if ($user->balance < $totalPrice) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số dư không đủ! Vui lòng nạp thêm tiền.'
                ], 400);
            }

            // Lưu số dư trước khi trừ
            $balanceBefore = $user->balance;

            // Trừ tiền
            $user->balance -= $totalPrice;
            $user->save();

            // Nếu là Site con, cần gọi API sang Site Mẹ để mua
            $isChildSite = $site && $site->isChildSite();
            $motherSite = Site::getMainSite();

            if ($isChildSite && $motherSite) {
                $motherUrl = (app()->environment('local') ? 'http://' : 'https://') . $motherSite->domain;
                $apiUrl = $motherUrl . '/api/v2';

                // SKU lưu ID sản phẩm trên Site Mẹ
                $motherProductId = $product->sku;

                if (!$motherProductId) {
                    DB::rollBack();
                    return response()->json(['status' => 'error', 'message' => 'Sản phẩm này không được liên kết với Site Mẹ.'], 400);
                }

                $apiResponse = Http::timeout(60)->post($apiUrl, [
                    'key' => $motherSite->api_key, // API key của site con trên site mẹ
                    'action' => 'buy_product',
                    'product' => $motherProductId,
                    'quantity' => $request->quantity,
                    'contact_info' => $request->contact_info ?? "Order from {$site->domain}",
                ]);

                if (!$apiResponse->successful()) {
                    DB::rollBack();
                    return response()->json(['status' => 'error', 'message' => 'Lỗi kết nối tới Site Mẹ.'], 500);
                }

                $data = $apiResponse->json();
                if (isset($data['error'])) {
                    DB::rollBack();
                    return response()->json(['status' => 'error', 'message' => 'Site Mẹ phản hồi: ' . $data['error']], 400);
                }

                // Nếu mua thành công trên Site Mẹ
                $orders = [];
                if ($product->delivery_type === 'auto' && isset($data['items'])) {
                    foreach ($data['items'] as $itemData) {
                        // Tạo item local trên site con
                        $item = ProductItem::create([
                            'product_id' => $product->id,
                            'username' => $itemData['username'] ?? '',
                            'password' => $itemData['password'] ?? '',
                            'two_factor' => $itemData['two_factor'] ?? null,
                            'is_sold' => true,
                            'sold_to_user_id' => $user->id,
                            'sold_at' => now(),
                        ]);

                        $order = ProductOrder::create([
                            'user_id' => $user->id,
                            'product_id' => $product->id,
                            'product_item_id' => $item->id,
                            'quantity' => 1,
                            'total_price' => $price,
                            'status' => 'completed',
                            'api_order_id' => $data['order_ids'][0] ?? null, // Lưu ID đơn từ site mẹ
                        ]);
                        $orders[] = $order;
                    }
                } else {
                    // Manual delivery
                    $order = ProductOrder::create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'quantity' => $request->quantity,
                        'total_price' => $totalPrice,
                        'status' => 'pending',
                        'contact_info' => $request->contact_info,
                        'api_order_id' => $data['order_ids'][0] ?? null,
                    ]);
                    $orders[] = $order;
                }

                // Ghi Cashflow
                Cashflow::createRecord(
                    $user,
                    Cashflow::TYPE_PRODUCT_ORDER,
                    -(float) $totalPrice,
                    "Mua sản phẩm: {$product->name} (SL: {$request->quantity})",
                    $orders[0]->id,
                    ProductOrder::class,
                    $balanceBefore
                );

            } else {
                // Logic cũ (Dành cho Site Mẹ tự bán sản phẩm của mình)
                if ($product->delivery_type === 'auto') {
                    // Kiểm tra số lượng tồn kho
                    $availableStock = $product->available_stock;
                    if ($availableStock < $request->quantity) {
                        DB::rollBack();
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Sản phẩm không đủ số lượng!'
                        ], 400);
                    }

                    // Lấy đủ số lượng product items theo cấu hình ưu tiên bán
                    $attributes = $product->attributes ?? [];
                    $sellingPriority = $attributes['selling_priority'] ?? 'last_checked_live';

                    $itemsQuery = ProductItem::where('product_id', $product->id)
                        ->where('is_sold', false);

                    if ($sellingPriority === 'last_checked_live') {
                        // Ưu tiên tài khoản Live và được kiểm tra gần đây nhất
                        $itemsQuery->orderByRaw("CASE WHEN live_status = 'live' THEN 0 WHEN live_status = 'unknown' THEN 1 ELSE 2 END ASC")
                                   ->orderByRaw('last_checked_at IS NULL ASC, last_checked_at DESC, id ASC');
                    } elseif ($sellingPriority === 'lifo') {
                        // Mới nhất trước (LIFO)
                        $itemsQuery->orderBy('id', 'desc');
                    } else {
                        // Cũ nhất trước (FIFO)
                        $itemsQuery->orderBy('id', 'asc');
                    }

                    $productItems = $itemsQuery->lockForUpdate()
                        ->limit($request->quantity)
                        ->get();

                    if ($productItems->count() < $request->quantity) {
                        DB::rollBack();
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Sản phẩm không đủ số lượng!'
                        ], 400);
                    }

                    // Tạo order cho mỗi product item
                    /** @var ProductItem $item */
                    foreach ($productItems as $item) {
                        // Đánh dấu đã bán
                        $item->is_sold = true;
                        $item->sold_to_user_id = $user->id;
                        $item->sold_at = now();
                        $item->save();

                        $order = ProductOrder::create([
                            'user_id' => $user->id,
                            'product_id' => $product->id,
                            'product_item_id' => $item->id,
                            'quantity' => 1,
                            'total_price' => $price,
                            'contact_info' => null,
                            'status' => 'completed',
                        ]);

                        $orders[] = $order;
                    }

                    // Tạo cashflow
                    Cashflow::createRecord(
                        $user,
                        Cashflow::TYPE_PRODUCT_ORDER,
                        -(float) $totalPrice,
                        "Mua sản phẩm: {$product->name} (Số lượng: {$request->quantity})",
                        $orders[0]->id,
                        ProductOrder::class,
                        $balanceBefore
                    );
                } else {
                    // Manual delivery
                    $order = ProductOrder::create([
                        'user_id' => $user->id,
                        'product_id' => $product->id,
                        'product_item_id' => null,
                        'quantity' => $request->quantity,
                        'total_price' => $totalPrice,
                        'contact_info' => $request->contact_info,
                        'status' => 'pending',
                    ]);

                    $orders[] = $order;

                    // Tạo cashflow
                    Cashflow::createRecord(
                        $user,
                        Cashflow::TYPE_PRODUCT_ORDER,
                        -(float) $totalPrice,
                        "Mua sản phẩm: {$product->name} (Số lượng: {$request->quantity}) - Đang chờ xử lý",
                        $order->id,
                        ProductOrder::class,
                        $balanceBefore
                    );
                }
            }

            // Cập nhật số lượng đã bán (local)
            $product->increment('sales_count', $request->quantity);

            DB::commit();

            $message = $product->delivery_type === 'auto'
                ? 'Mua hàng thành công! Vui lòng kiểm tra lịch sử đơn hàng để xem tài khoản.'
                : 'Đặt hàng thành công! Admin sẽ liên hệ với bạn sớm nhất.';

            if (count($orders) > 1) {
                $message = 'Mua hàng thành công! Đã tạo ' . count($orders) . ' đơn hàng. Vui lòng kiểm tra lịch sử đơn hàng để xem tài khoản.';
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'order_id' => $orders[0]->id,
                'order_count' => count($orders),
            ]);

            // Cập nhật số lượng đã bán
            $product->increment('sales_count', $request->quantity);

            DB::commit();

            $message = $product->delivery_type === 'auto'
                ? 'Mua hàng thành công! Vui lòng kiểm tra lịch sử đơn hàng để xem tài khoản.'
                : 'Đặt hàng thành công! Admin sẽ liên hệ với bạn sớm nhất.';

            if (count($orders) > 1) {
                $message = 'Mua hàng thành công! Đã tạo ' . count($orders) . ' đơn hàng. Vui lòng kiểm tra lịch sử đơn hàng để xem tài khoản.';
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'order_id' => $orders[0]->id,
                'order_count' => count($orders),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lịch sử đơn hàng sản phẩm
     * Eager load product + category; format giá/ngày trong controller để Blade chỉ render.
     */
    public function index(Request $request = null)
    {
        $request = $request ?: request();
        $user = Auth::user();

        $baseQuery = ProductOrder::where('user_id', $user->id);
        $stats = [
            'total' => (int) (clone $baseQuery)->count(),
            'completed' => (int) (clone $baseQuery)->where('status', 'completed')->count(),
            'pending' => (int) (clone $baseQuery)->where('status', 'pending')->count(),
            'cancelled' => (int) (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $query = ProductOrder::where('user_id', $user->id)
            ->with(['product.category', 'productItem'])
            ->orderBy('created_at', 'desc');

        $filterStatus = trim((string) $request->get('status', ''));
        if (in_array($filterStatus, ['completed', 'pending', 'cancelled'], true)) {
            $query->where('status', $filterStatus);
        } else {
            $filterStatus = '';
        }

        $filterSearch = trim((string) $request->get('search', ''));
        if ($filterSearch !== '') {
            $cleanId = ltrim($filterSearch, '#');
            $query->where(function ($q) use ($filterSearch, $cleanId) {
                if (is_numeric($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }
                $q->orWhereHas('product', function ($pq) use ($filterSearch) {
                    $pq->where('name', 'like', "%{$filterSearch}%")
                        ->orWhereHas('category', function ($cq) use ($filterSearch) {
                            $cq->where('name', 'like', "%{$filterSearch}%");
                        });
                });
            });
        }

        $perPage = (int) $request->get('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;
        $orders = $query->paginate($perPage)->withQueryString();

        $selectedCurrency = $this->getSelectedCurrency();

        $orders->getCollection()->transform(function ($order) use ($selectedCurrency) {
            $amount = $selectedCurrency && $selectedCurrency->code !== 'VND'
                ? $selectedCurrency->convertFromVnd($order->total_price)
                : (float) $order->total_price;
            $decimals = ($selectedCurrency && $selectedCurrency->code === 'VND')
                ? 0
                : max(2, (int) ($selectedCurrency->decimal_places ?? 2));
            $order->total_price_formatted = $selectedCurrency
                ? $selectedCurrency->format($amount, $decimals)
                : number_format($amount, 0, ',', '.') . ' ₫';
            $order->product_name = $order->product->name ?? '';
            $order->category_name = $order->product->category?->name ?? null;
            $order->created_at_formatted = $order->created_at->format('d/m/Y H:i');
            return $order;
        });

        $filters = [
            'status' => $filterStatus,
            'search' => $filterSearch,
            'per_page' => $perPage,
        ];

        return view('client.product-orders.index', compact('orders', 'stats', 'filters'));
    }

    /**
     * Lấy currency đang chọn từ session (dùng chung cho index/show)
     */
    private function getSelectedCurrency()
    {
        $id = session('selected_currency_id');
        $currency = $id ? Currency::find($id) : null;
        if (!$currency || !$currency->is_active) {
            $currency = Currency::getDefault();
        }
        return $currency;
    }

    /**
     * Chi tiết đơn hàng
     * Format và dữ liệu hiển thị xử lý trong controller, Blade chỉ render.
     */
    public function show($orderId)
    {
        $user = Auth::user();
        $order = ProductOrder::where('id', $orderId)
            ->where('user_id', $user->id)
            ->with(['product.category', 'productItem'])
            ->firstOrFail();

        $selectedCurrency = $this->getSelectedCurrency();
        $amount = $selectedCurrency && $selectedCurrency->code !== 'VND'
            ? $selectedCurrency->convertFromVnd($order->total_price)
            : (float) $order->total_price;
        $decimals = ($selectedCurrency && $selectedCurrency->code === 'VND')
            ? 0
            : max(2, (int) ($selectedCurrency->decimal_places ?? 2));
        $order->total_price_formatted = $selectedCurrency
            ? $selectedCurrency->format($amount, $decimals)
            : number_format($amount, 0, ',', '.') . ' ₫';
        $order->product_name = $order->product->name ?? '';
        $order->category_name = $order->product->category?->name ?? 'N/A';
        $order->created_at_formatted = $order->created_at->format('d/m/Y H:i:s');

        $order->has_product_item = (bool) ($order->product_item_id && $order->productItem);
        $order->account_display_text = '';
        if ($order->has_product_item) {
            $pi = $order->productItem;
            $order->account_display_text = $pi->username . '|' . $pi->password;
            if (!empty($pi->two_factor)) {
                $order->account_display_text .= '|' . $pi->two_factor;
            }
        }

        $attributes = $order->product->attributes ?? [];
        $order->has_tut = ($attributes['product_type'] ?? null) === 'tut' && !empty($attributes['tut_content']);
        $order->tut_content_plain = $order->has_tut ? strip_tags($attributes['tut_content']) : '';

        return view('client.product-orders.show', compact('order'));
    }
}
