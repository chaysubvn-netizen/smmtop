<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\InputSanitizer;
use App\Helpers\MailHelper;
use App\Helpers\SecurityHelper;
use App\Models\BlockedIp;
use App\Models\Cashflow;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductItem;
use App\Models\ProductOrder;
use App\Models\Provider;
use App\Models\Refill;
use App\Models\Service;
use App\Models\ServiceLevelPrice;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Helpers\TelegramHelper;


class ApiController extends Controller
{
    /**
     * Định dạng số tiền USD - xóa các số 0 thừa ở cuối
     */
    private function formatUsdAmount($amount)
    {
        return rtrim(rtrim(number_format($amount, 5, '.', ''), '0'), '.');
    }

    /**
     * Xử lý các yêu cầu API
     */
    public function handle(Request $request)
    {
        try {
            // Kiểm tra IP có bị chặn không
            $ipAddress = BlockedIp::getClientIp($request);
            $blocked = BlockedIp::isBlocked($ipAddress);
            if ($blocked) {
                return response()->json(['error' => 'IP bị chặn: ' . ($blocked->reason ?? 'Vi phạm bảo mật')], 403);
            }

            // Lấy action trước để kiểm tra xem có phải thao tác ghi không
            // Chuẩn hóa action về chữ thường để kiểm tra nhất quán
            $action = strtolower(trim($request->input('action', '')));

            // Kiểm tra chế độ bảo trì cho các thao tác ghi (add, cancel, refill)
            // Các thao tác đọc (services, status, balance, refill_status) được phép
            $writeActions = ['add', 'cancel', 'refill', 'buy', 'buy_product'];
            if (in_array($action, $writeActions)) {
                $site = Site::getCurrentSite();
                if ($site && $site->maintenance_enabled) {
                    return response()->json([
                        'error' => 'Website đang bảo trì',
                        'message' => 'Website đang trong quá trình bảo trì nâng cấp. Vui lòng thử lại sau.'
                    ], 503);
                }
            }

            // Xác thực API key
            $apiKey = $request->input('key');
            if (!$apiKey) {
                return response()->json([
                    'error' => 'API key là bắt buộc',
                    'message' => 'Vui lòng cung cấp API key của bạn trong yêu cầu. Bạn có thể tìm API key trong cài đặt tài khoản.'
                ], 400);
            }

            $user = User::where('api_key', $apiKey)->first();
            if (!$user || $user->is_banned) {
                // Theo dõi các lần thử API key thất bại
                $result = SecurityHelper::checkAndRecordAttempt($request, 'api_key');
                if ($result['blocked']) {
                    return response()->json(['error' => 'IP bị chặn: ' . $result['message']], 403);
                }
                return response()->json(['error' => 'API key không hợp lệ'], 401);
            }

            // Check API whitelist if enabled
            $site = Site::getCurrentSite();
            if ($site && $user->api_whitelist) {
                $whitelistIps = array_filter(array_map('trim', explode("\n", $user->api_whitelist)));
                if (!empty($whitelistIps) && !in_array($ipAddress, $whitelistIps)) {
                    // Track failed API whitelist attempts
                    $result = SecurityHelper::checkAndRecordAttempt($request, 'api_whitelist', $user->id);
                    if ($result['blocked']) {
                        return response()->json(['error' => 'IP bị chặn: ' . $result['message']], 403);
                    }
                    return response()->json(['error' => 'IP không có trong whitelist'], 403);
                }
            }

            // Đặt lại số lần thử khi xác thực API key thành công
            SecurityHelper::resetAttempts($request, 'api_key');
            SecurityHelper::resetAttempts($request, 'api_whitelist', $user->id);

            switch ($action) {
                case 'services':
                    return $this->getServices($user);
                case 'add':
                    return $this->addOrder($request, $user);
                case 'status':
                    return $this->getOrderStatus($request, $user);
                case 'cancel':
                    return $this->cancelOrders($request, $user);
                case 'balance':
                    return $this->getBalance($user);
                case 'refill':
                    return $this->createRefill($request, $user);
                case 'refill_status':
                    return $this->getRefillStatus($request, $user);
                case 'products':
                    return $this->getProducts($user);
                case 'category':
                case 'categories':
                    return $this->getProductCategories($request, $user);
                case 'buy_product':
                case 'buy':
                    return $this->buyProduct($request, $user);
                case 'history':
                case 'orders':
                case 'product_orders':
                    return $this->getProductOrdersHistory($request, $user);
                default:
                    return response()->json(['error' => 'Hành động không hợp lệ'], 400);
            }
        } catch (ValidationException $e) {
            // Xử lý lỗi validation - trả về JSON thay vì HTML
            return response()->json([
                'error' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            // Xử lý các exception khác - trả về JSON thay vì HTML

            return response()->json([
                'error' => 'Đã xảy ra lỗi khi xử lý yêu cầu',
                'message' => config('app.debug') ? $e->getMessage() : 'Vui lòng thử lại sau.'
            ], 500);
        }
    }

    private function getManualOrders(Request $request, $user)
    {
        $query = Order::with('service')->where('user_id', $user->id)
            ->whereHas('provider', fn ($q) => $q->where('domain', 'manual'))
            ->latest();
        if ($request->filled('order')) $query->where('id', $request->integer('order'));
        $orders = $query->limit(min($request->integer('limit', 100), 500))->get();
        return response()->json($orders->map(fn ($order) => [
            'order' => $order->id, 'service' => $order->service_id, 'service_name' => $order->service_name,
            'link' => $order->link, 'status' => $order->status, 'charge' => (string) $order->charge,
            'quantity' => (string) $order->quantity, 'start_count' => (string) $order->start_count,
            'remains' => (string) $order->remains, 'created_at' => $order->created_at?->toISOString(),
        ])->values());
    }

    private function updateManualOrder(Request $request, $user)
    {
        $data = $request->validate([
            'order' => ['required', 'integer'], 'status' => ['nullable', 'string', 'max:30'],
            'start_count' => ['nullable', 'integer', 'min:0'], 'remains' => ['nullable', 'integer', 'min:0'],
            'charge' => ['nullable', 'numeric', 'min:0'], 'cancel_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $order = Order::where('id', $data['order'])->where('user_id', $user->id)
            ->whereHas('provider', fn ($q) => $q->where('domain', 'manual'))->first();
        if (!$order) return response()->json(['error' => 'Đơn tay không tồn tại hoặc không thuộc tài khoản'], 404);
        $allowed = ['status','start_count','remains','charge','cancel_note'];
        $order->fill(array_intersect_key($data, array_flip($allowed)))->save();
        return response()->json(['order' => $order->id, 'status' => $order->status, 'message' => 'Cập nhật đơn tay thành công']);
    }

    /**
     * Get services list
     */
    private function getServices($user)
    {
        // Make sure desc column is selected and visible
        $services = Service::with(['category.platform', 'provider'])
            ->where('is_active', true)
            ->select('*') // Explicitly select all columns including desc
            ->get()
            ->makeVisible(['desc']); // Make desc visible if it's hidden

        $userLevel = $user->level ?? 'dong';
        $site = Site::getCurrentSite();
        $usdRate = $site ? ($site->usd_exchange_rate ?? 1) : 1;

        $result = $services->map(function ($service) use ($userLevel, $usdRate) {
            // Tính toán rate với mức tăng cấp độ
            // Lưu ý: rate trong DB luôn được lưu theo per_1000 (đã chuẩn hóa khi import)
            $baseRate = $service->rate; // Base rate in VND (per 1000 trong DB)
            $increasePercent = ServiceLevelPrice::getPriceIncreasePercent($service->id, $userLevel);
            $finalRateVnd = $baseRate;
            if ($increasePercent > 0) {
                $finalRateVnd = $baseRate * (1 + ($increasePercent / 100));
            }

            $finalRateUsd = $finalRateVnd / $usdRate;

            $serviceId = (int) $service->id;
            $desc = '';

            try {
                $rawDesc = DB::selectOne("SELECT `desc` FROM services WHERE id = ?", [$serviceId]);
                $desc = $rawDesc ? ($rawDesc->desc ?? '') : '';
            } catch (\Exception $e) {
                try {
                    $desc = DB::table('services')->where('id', $serviceId)->value('desc') ?? '';
                } catch (\Exception $e2) {
                    $desc = '';
                }
            }

            // Phương án dự phòng dùng query builder nếu raw query không hoạt động
            if (empty($desc)) {
                try {
                    $desc = DB::table('services')->where('id', $serviceId)->value('desc') ?? '';
                } catch (\Exception $e) {
                    $desc = '';
                }
            }

            // Chỉ xử lý nếu desc không rỗng
            if (!empty($desc) && trim($desc) !== '') {
                try {
                    // Giải mã HTML entities trước (ví dụ: &#7883; -> ị, &aacute; -> á)
                    $desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                    // Xóa khai báo XML nếu có (<?xml encoding="UTF-8">)
                    $desc = preg_replace('/^<\?xml[^>]*\?>/i', '', $desc);

                    // Làm sạch khoảng trắng thừa nhưng giữ cấu trúc HTML
                    $desc = trim($desc);
                } catch (\Exception $e) {
                    // Nếu xử lý thất bại, sử dụng chuỗi rỗng
                    $desc = '';
                }
            } else {
                $desc = '';
            }

            // Đảm bảo desc luôn được đặt (kể cả nếu rỗng)
            // Ép desc thành string (không phải null)
            $desc = (string) $desc;

            return [
                'service' => $service->id,
                'service_id' => $service->id,
                'name' => $service->name,
                'desc' => $desc,
                'type' => $service->type ?? 'Default',
                'category' => $service->category->name ?? '',
                'platform' => $service->category->platform->name ?? '',
                'rate' => $this->formatUsdAmount($finalRateUsd),
                'min' => (string) $service->min,
                'max' => (string) $service->max,
                'refill' => $service->refill ?? false,
                'cancel' => $service->cancel ?? false,
                'dripfeed' => $service->dripfeed ?? false,
            ];
        });

        // Chuyển đổi sang array và đảm bảo desc được giữ lại
        $resultArray = $result->values()->all();

        return response()->json($resultArray);
    }

    /**
     * Thêm đơn hàng mới
     */
    private function addOrder(Request $request, $user)
    {
        // Chuẩn hóa service ID - giữ nguyên chuỗi nếu không phải số hoàn toàn (hỗ trợ custom_id là string)
        $serviceInput = $request->input('service');
        if ($serviceInput !== null) {
            $serviceInput = trim((string) $serviceInput);
            if (is_numeric($serviceInput)) {
                $request->merge(['service' => (int) $serviceInput]);
            } else {
                $request->merge(['service' => $serviceInput]);
            }
        }

        // Chuẩn hóa số lượng nếu được cung cấp
        $quantityInput = $request->input('quantity');
        if ($quantityInput !== null && $quantityInput !== '') {
            if (is_string($quantityInput) && is_numeric(trim($quantityInput))) {
                $request->merge(['quantity' => (int) trim($quantityInput)]);
            } elseif (is_numeric($quantityInput)) {
                $request->merge(['quantity' => (int) $quantityInput]);
            }
        }

        $request->validate([
            'service' => 'required',
            'link' => 'required|string',
            'quantity' => 'nullable|integer|min:1',
            'comments' => 'nullable|string',
            // SEO
            'keywords' => 'nullable|string',
            // Nhắc đến (Mentions)
            'hashtag' => 'nullable|string',
            'usernames' => 'nullable|string',
            'hashtags' => 'nullable|string',
            'username' => 'nullable|string',
            'media' => 'nullable|string',
            // Thích bình luận (Comment Likes)
            'comment_likes_username' => 'nullable|string',
            // Bình chọn (Poll)
            'answer_number' => 'nullable|numeric',
            // Trả lời bình luận (Comment Replies)
            'comment_replies_username' => 'nullable|string',
            'comment_replies_comments' => 'nullable|string',
            // Mời từ nhóm (Invites from Groups)
            'groups' => 'nullable|string',
            // Đăng ký (Subscriptions)
            'subscription_username' => 'nullable|string',
            'min_posts' => 'nullable|numeric',
            'max_posts' => 'nullable|numeric',
            'posts' => 'nullable|numeric',
            'old_posts' => 'nullable|numeric',
            'delay' => 'nullable|numeric',
            'expiry' => 'nullable|string',
            // Lưu lượng web (Web Traffic)
            'country' => 'nullable|string',
            'device' => 'nullable|string',
            'type_of_traffic' => 'nullable|string',
            'google_keyword' => 'nullable|string',
            'referring_url' => 'nullable|string',
        ]);

        // Tìm dịch vụ theo ID (mã hệ thống), service_id (Mã Service Web) hoặc custom_id
        $serviceIdFromRequest = (string) $request->input('service');
        
        // Prioritize local ID (id)
        $service = Service::where('id', $serviceIdFromRequest)
            ->where('is_active', true)
            ->with('provider')
            ->first();

        // Fallback to service_id or custom_id
        if (!$service) {
            $service = Service::where(function ($query) use ($serviceIdFromRequest) {
                $query->where('service_id', $serviceIdFromRequest)
                    ->orWhere('custom_id', $serviceIdFromRequest);
            })
                ->where('is_active', true)
                ->with('provider')
                ->first();
        }

        if (!$service) {
            return response()->json(['error' => 'Không tìm thấy dịch vụ'], 404);
        }

        $provider = $service->provider;
        if (!$provider || !$provider->is_active) {
            return response()->json(['error' => 'Nhà cung cấp không khả dụng'], 400);
        }

        // Get quantity
        $quantity = $request->input('quantity', 0);

        // Validate quantity for service types that require it
        $serviceType = $service->type ?? 'Default';
        if (!in_array($serviceType, ['Package', 'Custom Comments Package', 'Subscriptions'])) {
            // Quantity is required for non-package services
            if ($quantity <= 0) {
                return response()->json(['error' => 'Số lượng là bắt buộc'], 400);
            }

            // Validate quantity against service min/max
            $minQuantity = $service->min ?? 0;
            $maxQuantity = $service->max ?? 0;

            if ($minQuantity > 0 && $quantity < $minQuantity) {
                return response()->json([
                    'error' => "Số lượng tối thiểu là {$minQuantity}. Bạn đã nhập {$quantity}."
                ], 400);
            }

            if ($maxQuantity > 0 && $quantity > $maxQuantity) {
                return response()->json([
                    'error' => "Số lượng tối đa là {$maxQuantity}. Bạn đã nhập {$quantity}."
                ], 400);
            }
        }

        // Validate comments for Custom Comments
        if (in_array($serviceType, ['Custom Comments', 'Custom Comments Package']) && !$request->input('comments')) {
            return response()->json(['error' => 'Bình luận là bắt buộc cho loại dịch vụ này'], 400);
        }

        // Calculate price
        // Lưu ý: rate trong DB luôn được lưu theo per_1000 (đã chuẩn hóa khi import)
        $userLevel = $user->level ?? 'dong';
        $baseRate = $service->rate; // Base rate in VND (per 1000 trong DB)
        $increasePercent = ServiceLevelPrice::getPriceIncreasePercent($service->id, $userLevel);
        $finalRateVnd = $baseRate;
        if ($increasePercent > 0) {
            $finalRateVnd = $baseRate * (1 + ($increasePercent / 100));
        }

        // Rate trong DB đã được chuẩn hóa về per_1000, nên luôn tính: (rate * quantity) / 1000
        $price = ($finalRateVnd * $quantity) / 1000;
        $price = round($price, 2);

        // Generate website order code (7 digits) - same as website
        $orderId = Order::generateOrderCode();

        // Sanitize link - accept both URL and UID
        $linkInput = trim($request->input('link'));

        // Check if input is a valid URL
        if (filter_var($linkInput, FILTER_VALIDATE_URL)) {
            // It's a URL - sanitize and validate
            $link = InputSanitizer::sanitizeUrl($linkInput);
            if ($link === false) {
                return response()->json(['error' => 'URL link không hợp lệ'], 422);
            }
        } else {
            // It's not a URL - treat as UID (alphanumeric, digits, and some special chars)
            // Sanitize UID - allow alphanumeric, digits, underscore, dash, dot
            $link = InputSanitizer::sanitizeString($linkInput, 500);
            if (empty($link)) {
                return response()->json(['error' => 'Link hoặc UID không hợp lệ'], 422);
            }
        }

        // Prepare API data for provider
        $apiData = [
            'key' => $provider->api_key,
            'action' => 'add',
            'service' => $service->service_id,
            'link' => $link,
        ];

        // Add fields based on service type - sanitize all inputs
        if ($serviceType === 'Package') {
            // Package - no quantity
        } else if ($serviceType === 'SEO') {
            $apiData['quantity'] = $quantity;
            $keywords = InputSanitizer::sanitizeKeywords($request->input('keywords', ''), 500);
            $apiData['keywords'] = $keywords;
        } else if ($serviceType === 'Custom Comments') {
            $apiData['quantity'] = $quantity;
            $comments = InputSanitizer::sanitizeComments($request->input('comments', ''), 10000);
            $apiData['comments'] = $comments;
        } else if ($serviceType === 'Custom Comments Package') {
            $comments = InputSanitizer::sanitizeComments($request->input('comments', ''), 10000);
            $apiData['comments'] = $comments;
        } else if ($serviceType === 'Mentions Hashtag') {
            $apiData['quantity'] = $quantity;
            $hashtag = InputSanitizer::sanitizeUsername($request->input('hashtag', ''), 100);
            $apiData['hashtag'] = $hashtag;
        } else if ($serviceType === 'Mentions with Hashtags') {
            $apiData['quantity'] = $quantity;
            $usernames = InputSanitizer::sanitizeUsernamesList($request->input('usernames', ''), 5000);
            $apiData['usernames'] = $usernames;
            $hashtags = InputSanitizer::sanitizeKeywords($request->input('hashtags', ''), 500);
            $apiData['hashtags'] = $hashtags;
        } else if ($serviceType === 'Mentions Custom List') {
            $apiData['quantity'] = $quantity;
            $usernames = InputSanitizer::sanitizeUsernamesList($request->input('usernames', ''), 5000);
            $apiData['usernames'] = $usernames;
        } else if ($serviceType === 'Mentions User Followers') {
            $apiData['quantity'] = $quantity;
            $username = InputSanitizer::sanitizeUsername($request->input('username', ''), 100);
            $apiData['username'] = $username;
        } else if ($serviceType === 'Mentions Media Likers') {
            $apiData['quantity'] = $quantity;
            $media = InputSanitizer::sanitizeUrl($request->input('media', ''));
            if ($media === false) {
                return response()->json(['error' => 'URL media không hợp lệ'], 422);
            }
            $apiData['media'] = $media;
        } else if ($serviceType === 'Comment Likes') {
            $apiData['quantity'] = $quantity;
            $username = InputSanitizer::sanitizeUsername($request->input('comment_likes_username', ''), 100);
            $apiData['username'] = $username;
        } else if ($serviceType === 'Poll') {
            $apiData['quantity'] = $quantity;
            $answerNumber = InputSanitizer::sanitizeInteger($request->input('answer_number'), 1);
            if ($answerNumber === false) {
                return response()->json(['error' => 'Số câu trả lời không hợp lệ'], 422);
            }
            $apiData['answer_number'] = $answerNumber;
        } else if ($serviceType === 'Comment Replies') {
            $username = InputSanitizer::sanitizeUsername($request->input('comment_replies_username', ''), 100);
            $apiData['username'] = $username;
            $comments = InputSanitizer::sanitizeComments($request->input('comment_replies_comments', ''), 10000);
            $apiData['comments'] = $comments;
        } else if ($serviceType === 'Invites from Groups') {
            $apiData['quantity'] = $quantity;
            $groups = InputSanitizer::sanitizeGroupsList($request->input('groups', ''), 5000);
            $apiData['groups'] = $groups;
        } else if ($serviceType === 'Subscriptions') {
            $username = InputSanitizer::sanitizeUsername($request->input('subscription_username', ''), 100);
            $apiData['username'] = $username;
            $minPosts = InputSanitizer::sanitizeInteger($request->input('min_posts', 100), 1);
            $apiData['min'] = $minPosts !== false ? $minPosts : 100;
            $maxPosts = InputSanitizer::sanitizeInteger($request->input('max_posts', 110), 1);
            $apiData['max'] = $maxPosts !== false ? $maxPosts : 110;
            if ($request->has('posts') && $request->input('posts') != '0') {
                $posts = InputSanitizer::sanitizeInteger($request->input('posts'), 0);
                if ($posts !== false) {
                    $apiData['posts'] = $posts;
                }
            }
            if ($request->has('old_posts') && $request->input('old_posts') != '0') {
                $oldPosts = InputSanitizer::sanitizeInteger($request->input('old_posts'), 0);
                if ($oldPosts !== false) {
                    $apiData['old_posts'] = $oldPosts;
                }
            }
            $delay = InputSanitizer::sanitizeInteger($request->input('delay', 30), 1);
            $apiData['delay'] = $delay !== false ? $delay : 30;
            if ($request->has('expiry') && !empty($request->input('expiry'))) {
                $expiry = InputSanitizer::sanitizeString($request->input('expiry'), 50);
                $apiData['expiry'] = $expiry;
            }
        } else if ($serviceType === 'Web Traffic') {
            $apiData['quantity'] = $quantity;
            $country = InputSanitizer::sanitizeString($request->input('country', 'US'), 10);
            $apiData['country'] = $country ?: 'US';
            $device = InputSanitizer::sanitizeString($request->input('device', '1'), 10);
            $apiData['device'] = $device ?: '1';
            $typeOfTraffic = InputSanitizer::sanitizeString($request->input('type_of_traffic', '1'), 10);
            $apiData['type_of_traffic'] = $typeOfTraffic ?: '1';
            if ($request->input('type_of_traffic') == '1') {
                $googleKeyword = InputSanitizer::sanitizeKeywords($request->input('google_keyword', ''), 200);
                $apiData['google_keyword'] = $googleKeyword;
            } else if ($request->input('type_of_traffic') == '2') {
                $referringUrl = InputSanitizer::sanitizeUrl($request->input('referring_url', ''));
                if ($referringUrl === false) {
                    return response()->json(['error' => 'URL tham chiếu không hợp lệ'], 422);
                }
                $apiData['referring_url'] = $referringUrl;
            }
        } else {
            // Default - quantity only
            $apiData['quantity'] = $quantity;
        }

        // Use database transaction with row locking to prevent race condition
        // This ensures that if user submits orders from multiple devices/API calls simultaneously,
        // only one order will be processed at a time for balance deduction
        return DB::transaction(function () use ($user, $price, $service, $provider, $request, $serviceType, $quantity, $apiData, $orderId, $link, $baseRate) {
            // Lock user row for update to prevent concurrent balance modifications
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

            if (!$lockedUser) {
                return response()->json(['error' => 'Không tìm thấy người dùng'], 404);
            }

            // Check balance again after locking (to prevent race condition)
            if ($price > $lockedUser->balance) {
                return response()->json(['error' => 'Số dư không đủ'], 400);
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
                "Đặt hàng dịch vụ (API): {$service->name}",
                null, // Will be updated after order is created
                'Order',
                $balanceBefore // Pass balance_before explicitly
            );

            // Call provider API (balance already deducted)
            $apiOrderId = null;
            $apiResponse = null;
            $orderStatus = 'Pending';

            if ($provider->domain === 'manual') {
                $apiResponse = ['status' => 'success', 'message' => 'Đơn tay - Xử lý nội bộ'];
                $isSuccess = true;
            } else {
                // Prepare API URL (same as website)
                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) {
                    $apiUrl .= '/api/v2';
                }

                $apiResponse = $this->callProviderApi($apiUrl, $apiData);

                // If API response is null (meaning connection error), set a default
                if (!$apiResponse) {
                    $apiResponse = ['error' => 'Lỗi kết nối/timeout API nhà cung cấp'];
                }

                // Determine order status based on API response
                // Robust success check: must have 'order' ID and must NOT have 'error' message
                $isSuccess = $apiResponse && isset($apiResponse['order']) && !isset($apiResponse['error']);
            }

            // SPECIAL CASE: If API call returns "Low balance" error, we REFUND and return the maintenance error message
            if (!$isSuccess && $apiResponse) {
                // Scan the entire response string for balance-related keywords (case-insensitive)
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
                    // Refund the user immediately
                    $lockedUser->balance += $price;
                    $lockedUser->save();

                    // Cleanup the cashflow record
                    if ($cashflow) {
                        $cashflow->delete();
                    }

                    return response()->json([
                        'error' => 'Hệ Thống Đang Bảo Trì, Mua Lại Sau'
                    ], 400);
                }
            }

            $apiOrderId = ($isSuccess && isset($apiResponse['order'])) ? $apiResponse['order'] : null;
            // Processing means order sent to provider successfully. Pending means waiting to be sent/processed.
            // Manual orders are always set to Pending initially
            $orderStatus = ($isSuccess && $provider->domain !== 'manual') ? 'Processing' : 'Pending';

            // Extract error message for note if failed
            $note = null;
            if (!$isSuccess) {
                if (!$apiResponse) {
                    $note = 'Lỗi kết nối/timeout API nhà cung cấp';
                } elseif (isset($apiResponse['error'])) {
                    $note = is_string($apiResponse['error']) ? $apiResponse['error'] : json_encode($apiResponse['error']);
                } elseif (isset($apiResponse['message'])) {
                    $note = $apiResponse['message'];
                }
            }

            // Create order
            $order = Order::create([
                'user_id' => $lockedUser->id,
                'service_id' => $service->id,
                'provider_id' => $provider->id,
                'service_name' => $service->name, // Backup tên dịch vụ
                'service_api_id' => $service->service_id, // Backup service ID từ API
                'order_id' => $orderId,
                'api_order_id' => $apiOrderId,
                'link' => $link,
                'comments' => $request->input('comments'),
                'status' => $orderStatus,
                'charge' => $price,
                'base_rate' => $baseRate, // Lưu giá gốc tại thời điểm tạo đơn
                'quantity' => $quantity,
                'start_count' => 0,
                'remains' => 0,
                'api_data' => array_diff_key($apiData, array_flip(['key', 'api_key'])), // Hide sensitive keys for display
                'api_response' => $apiResponse, // Lưu phản hồi từ API (Response)
                'cancel_note' => $note,
            ]);

            // Update cashflow with order reference (same as website)
            if ($cashflow) {
                $cashflow->reference_id = $order->id;
                $cashflow->description = "Đặt hàng dịch vụ (API): {$service->name} - Mã đơn: #{$orderId}";
                $cashflow->save();
            }

            // Send order success Telegram notification
            try {
                $site = Site::getCurrentSite();
                if ($site && $site->telegram_enabled) {
                    TelegramHelper::sendApiOrderNotification($order->fresh()->load(['service', 'provider']), $lockedUser->fresh(), $site);
                }
            } catch (\Exception $e) {
            }

            // Send order success email notification

            try {
                MailHelper::sendOrderSuccessNotification($order->fresh()->load(['service.category']), $lockedUser->fresh());
            } catch (\Exception $e) {
                // Silent fail - don't block order creation if email fails
            }

            // Return order_id (website order code) and include the provider response
            // This ensures child site gets both the order code AND the provider feedback
            return response()->json(array_merge($apiResponse ?: [], [
                'order' => (int) $order->order_id,
                'provider_response' => $apiResponse
            ]));
        }); // End of DB::transaction
    }

    /**
     * Get order status
     */
    private function getOrderStatus(Request $request, $user)
    {
        $orderId = $request->input('order');
        $orderIds = $request->input('orders');

        // Multiple orders
        if ($orderIds) {
            $orderIdsArray = explode(',', $orderIds);
            $orderIdsArray = array_map('trim', $orderIdsArray);
            $orderIdsArray = array_filter($orderIdsArray);

            $result = [];
            foreach ($orderIdsArray as $oid) {
                $order = Order::where('order_id', $oid)
                    ->where('user_id', $user->id)
                    ->first();

                if (!$order) {
                    $result[$oid] = ['error' => 'Mã đơn hàng không đúng'];
                } else {
                    $site = Site::getCurrentSite();
                    $usdRate = $site ? ($site->usd_exchange_rate ?? 1) : 1;
                    $chargeUsd = $order->charge / $usdRate;

                    $result[$oid] = [
                        'charge' => $this->formatUsdAmount($chargeUsd),
                        'start_count' => (string) $order->start_count,
                        'status' => $order->status,
                        'remains' => (string) $order->remains,
                    ];
                }
            }

            return response()->json($result);
        }

        // Single order
        if (!$orderId) {
            return response()->json(['error' => 'Order ID is required'], 400);
        }

        $order = Order::where('order_id', $orderId)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Incorrect order ID'], 404);
        }

        $site = Site::getCurrentSite();
        $usdRate = $site ? ($site->usd_exchange_rate ?? 1) : 1;
        $chargeUsd = $order->charge / $usdRate;

        return response()->json([
            'charge' => $this->formatUsdAmount($chargeUsd),
            'start_count' => (string) $order->start_count,
            'status' => $order->status,
            'remains' => (string) $order->remains,
        ]);
    }

    /**
     * Cancel orders
     */
    private function cancelOrders(Request $request, $user)
    {
        $orderIds = $request->input('orders');
        if (!$orderIds) {
            return response()->json(['error' => 'Mã đơn hàng là bắt buộc'], 400);
        }

        $orderIdsArray = explode(',', $orderIds);
        $orderIdsArray = array_map('trim', $orderIdsArray);
        $orderIdsArray = array_filter($orderIdsArray);
        $orderIdsArray = array_slice($orderIdsArray, 0, 100); // Limit to 100

        $result = [];
        foreach ($orderIdsArray as $orderId) {
            $order = Order::where('order_id', $orderId)
                ->where('user_id', $user->id)
                ->first();

            if (!$order) {
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Mã đơn hàng không đúng']
                ];
                continue;
            }

            // Load service and provider relationships
            $order->load(['service', 'provider']);

            // Check if order can be cancelled
            if ($order->status === 'Canceled') {
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Đơn hàng đã được hủy']
                ];
                continue;
            }

            if ($order->status === 'Completed') {
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Đơn hàng không thể hủy']
                ];
                continue;
            }

            if (!$order->service || !$order->service->cancel) {
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Dịch vụ không hỗ trợ hủy']
                ];
                continue;
            }

            $provider = $order->provider;
            if (!$provider || !$provider->is_active) {
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Nhà cung cấp không khả dụng']
                ];
                continue;
            }

            // Call provider API to cancel
            if ($order->api_order_id) {
                // Prepare API URL (same as website)
                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) {
                    $apiUrl .= '/api/v2';
                }

                $apiData = [
                    'key' => $provider->api_key,
                    'action' => 'cancel',
                    'orders' => $order->api_order_id, // Use 'orders' (plural) like website
                ];

                $apiResponse = $this->callProviderApi($apiUrl, $apiData);

                // Check API response (same format as website)
                $cancelSuccess = false;
                $providerError = null;

                if (is_array($apiResponse)) {
                    $cancelResult = null;
                    foreach ($apiResponse as $responseItem) {
                        // Check both api_order_id and order_id (website) for matching
                        if (isset($responseItem['order'])) {
                            if (
                                $responseItem['order'] == $order->api_order_id ||
                                $responseItem['order'] == $order->order_id ||
                                $responseItem['order'] == (int) $order->api_order_id ||
                                $responseItem['order'] == (int) $order->order_id
                            ) {
                                $cancelResult = $responseItem;
                                break;
                            }
                        }
                    }

                    if ($cancelResult && isset($cancelResult['cancel'])) {
                        // Check for error first
                        if (isset($cancelResult['cancel']['error'])) {
                            $providerError = $cancelResult['cancel']['error'];
                        } elseif ($cancelResult['cancel'] == 1 || $cancelResult['cancel'] === 1) {
                            // Success: cancel = 1
                            $cancelSuccess = true;
                        } elseif (is_array($cancelResult['cancel']) && isset($cancelResult['cancel']['error'])) {
                            // Nested error format
                            $providerError = $cancelResult['cancel']['error'];
                        }
                    }
                }

                // If provider returned error, return it directly
                if ($providerError) {
                    $result[] = [
                        'order' => (int) $orderId,
                        'cancel' => ['error' => $providerError]
                    ];
                    continue;
                }

                if ($cancelSuccess) {
                    // KHÔNG cập nhật trạng thái đơn hàng ở đây - để cronjob xử lý
                    // Cronjob sẽ check status từ API và cập nhật trạng thái thành "Canceled"
                    // Cronjob cũng sẽ xử lý hoàn tiền tự động

                    $result[] = [
                        'order' => (int) $orderId,
                        'cancel' => 1
                    ];
                } else {
                    // If no success and no error from provider, return generic error
                    // But try to extract any error message from response
                    $errorMsg = 'Không thể hủy đơn hàng';
                    if (is_array($apiResponse)) {
                        foreach ($apiResponse as $responseItem) {
                            if (isset($responseItem['cancel']) && is_array($responseItem['cancel']) && isset($responseItem['cancel']['error'])) {
                                $errorMsg = $responseItem['cancel']['error'];
                                break;
                            }
                        }
                    }

                    $result[] = [
                        'order' => (int) $orderId,
                        'cancel' => ['error' => $errorMsg]
                    ];
                }
            } else {
                // No API order ID - không thể hủy vì không có api_order_id
                $result[] = [
                    'order' => (int) $orderId,
                    'cancel' => ['error' => 'Không thể hủy đơn hàng này.']
                ];
            }
        }

        return response()->json($result);
    }

    /**
     * Get balance
     */
    private function getBalance($user)
    {
        $site = Site::getCurrentSite();
        $usdRate = $site ? ($site->usd_exchange_rate ?? 1) : 1;
        $balanceUsd = $user->balance / $usdRate;

        return response()->json([
            'balance' => $this->formatUsdAmount($balanceUsd),
            'currency' => 'USD'
        ]);
    }

    /**
     * Create refill
     */
    private function createRefill(Request $request, $user)
    {
        $orderId = $request->input('order');
        $orderIds = $request->input('orders');

        // Multiple orders
        if ($orderIds) {
            $orderIdsArray = explode(',', $orderIds);
            $orderIdsArray = array_map('trim', $orderIdsArray);
            $orderIdsArray = array_filter($orderIdsArray);

            $result = [];
            foreach ($orderIdsArray as $oid) {
                $order = Order::where('order_id', $oid)
                    ->where('user_id', $user->id)
                    ->with('service')
                    ->first();

                if (!$order) {
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Mã đơn hàng không đúng']
                    ];
                    continue;
                }

                // Load provider relationship
                $order->load('provider');

                // Check if order can be refilled (same as website)
                if ($order->status !== 'Completed') {
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Chỉ đơn hàng đã hoàn thành mới có thể bảo hành']
                    ];
                    continue;
                }

                if (!$order->service->refill) {
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Dịch vụ này không hỗ trợ bảo hành']
                    ];
                    continue;
                }

                $provider = $order->provider;
                if (!$provider || !$provider->is_active) {
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Nhà cung cấp không khả dụng']
                    ];
                    continue;
                }

                // Call provider API
                if (!$order->api_order_id) {
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Không tìm thấy đơn hàng ở nhà cung cấp']
                    ];
                    continue;
                }

                // Prepare API URL (same as website)
                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) {
                    $apiUrl .= '/api/v2';
                }

                $apiData = [
                    'key' => $provider->api_key,
                    'action' => 'refill',
                    'order' => $order->api_order_id,
                ];

                $apiResponse = $this->callProviderApi($apiUrl, $apiData);

                // Check if API response is valid
                if (!$apiResponse) {
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Không thể kết nối với nhà cung cấp. Vui lòng thử lại sau.']
                    ];
                    continue;
                }

                // Check for error at root level first (most common format: { "error": "..." })
                if (isset($apiResponse['error'])) {
                    $errorMessage = is_string($apiResponse['error'])
                        ? $apiResponse['error']
                        : (is_array($apiResponse['error']) && isset($apiResponse['error']['message'])
                            ? $apiResponse['error']['message']
                            : 'Không thể bảo hành đơn hàng. Vui lòng thử lại.');

                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => $errorMessage]
                    ];
                    continue;
                }

                // Check if refill exists in response
                if (isset($apiResponse['refill'])) {
                    // Check if refill is an error object/array
                    if (is_array($apiResponse['refill']) && isset($apiResponse['refill']['error'])) {
                        $errorMessage = is_string($apiResponse['refill']['error'])
                            ? $apiResponse['refill']['error']
                            : 'Không thể bảo hành đơn hàng. Vui lòng thử lại.';

                        $result[] = [
                            'order' => (int) $oid,
                            'refill' => ['error' => $errorMessage]
                        ];
                        continue;
                    }

                    // Success - refill is a string/number (bảo hành order ID)
                    // Format: { "refill": "152634" } or { "refill": 152634 }
                    $refillId = (string) $apiResponse['refill'];

                    // Validate refill ID is not empty
                    if (empty($refillId)) {
                        $result[] = [
                            'order' => (int) $oid,
                            'refill' => ['error' => 'Nhà cung cấp trả về mã bảo hành không hợp lệ.']
                        ];
                        continue;
                    }

                    // Create refill record
                    $refill = Refill::create([
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'refill_id' => $refillId,
                        'status' => 'Pending',
                        'api_response' => $apiResponse,
                    ]);

                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => (int) $refillId
                    ];
                } else {
                    // If no refill and no error, it's an unexpected response format
                    $result[] = [
                        'order' => (int) $oid,
                        'refill' => ['error' => 'Nhà cung cấp trả về response không hợp lệ. Vui lòng thử lại sau.']
                    ];
                }
            }

            return response()->json($result);
        }

        // Single order
        if (!$orderId) {
            return response()->json(['error' => 'Order ID is required'], 400);
        }

        $order = Order::where('order_id', $orderId)
            ->where('user_id', $user->id)
            ->with('service')
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Incorrect order ID'], 404);
        }

        // Load provider relationship
        $order->load('provider');

        // Check if order can be refilled (same as website)
        if ($order->status !== 'Completed') {
            return response()->json(['error' => 'Chỉ đơn hàng đã hoàn thành mới có thể bảo hành'], 400);
        }

        if (!$order->service->refill) {
            return response()->json(['error' => 'Dịch vụ này không hỗ trợ bảo hành'], 400);
        }

        $provider = $order->provider;
        if (!$provider || !$provider->is_active) {
            return response()->json(['error' => 'Nhà cung cấp không khả dụng'], 400);
        }

        // Call provider API
        if (!$order->api_order_id) {
            return response()->json(['error' => 'Không tìm thấy đơn hàng ở nhà cung cấp'], 400);
        }

        // Prepare API URL (same as website)
        $apiUrl = rtrim($provider->domain, '/');
        if (!str_ends_with($apiUrl, '/api/v2')) {
            $apiUrl .= '/api/v2';
        }

        $apiData = [
            'key' => $provider->api_key,
            'action' => 'refill',
            'order' => $order->api_order_id,
        ];

        $apiResponse = $this->callProviderApi($apiUrl, $apiData);

        // Check if API response is valid
        if (!$apiResponse) {
            return response()->json([
                'error' => 'Không thể kết nối với nhà cung cấp. Vui lòng thử lại sau.'
            ], 500);
        }

        // Check for error at root level first (most common format: { "error": "..." })
        if (isset($apiResponse['error'])) {
            $errorMessage = is_string($apiResponse['error'])
                ? $apiResponse['error']
                : (is_array($apiResponse['error']) && isset($apiResponse['error']['message'])
                    ? $apiResponse['error']['message']
                    : 'Không thể bảo hành đơn hàng. Vui lòng thử lại.');

            return response()->json([
                'error' => $errorMessage
            ], 400);
        }

        // Check if refill exists in response
        if (isset($apiResponse['refill'])) {
            // Check if refill is an error object/array
            if (is_array($apiResponse['refill']) && isset($apiResponse['refill']['error'])) {
                $errorMessage = is_string($apiResponse['refill']['error'])
                    ? $apiResponse['refill']['error']
                    : 'Không thể bảo hành đơn hàng. Vui lòng thử lại.';

                return response()->json([
                    'error' => $errorMessage
                ], 400);
            }

            // Success - refill is a string/number (bảo hành order ID)
            // Format: { "refill": "152634" } or { "refill": 152634 }
            $refillId = (string) $apiResponse['refill'];

            // Validate refill ID is not empty
            if (empty($refillId)) {
                return response()->json([
                    'error' => 'Nhà cung cấp trả về mã bảo hành không hợp lệ.'
                ], 400);
            }

            // Create refill record
            $refill = Refill::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'refill_id' => $refillId,
                'status' => 'Pending',
                'api_response' => $apiResponse,
            ]);

            return response()->json(['refill' => (string) $refillId]);
        }

        // If no refill and no error, it's an unexpected response format
        return response()->json([
            'error' => 'Nhà cung cấp trả về response không hợp lệ. Vui lòng thử lại sau.'
        ], 400);
    }

    /**
     * Get refill status
     */
    private function getRefillStatus(Request $request, $user)
    {
        $refillId = $request->input('refill');
        $refillIds = $request->input('refills');

        // Multiple refills
        if ($refillIds) {
            $refillIdsArray = explode(',', $refillIds);
            $refillIdsArray = array_map('trim', $refillIdsArray);
            $refillIdsArray = array_filter($refillIdsArray);
            $refillIdsArray = array_slice($refillIdsArray, 0, 100); // Limit to 100

            $result = [];
            foreach ($refillIdsArray as $rid) {
                $refill = Refill::where('refill_id', $rid)
                    ->where('user_id', $user->id)
                    ->first();

                if (!$refill) {
                    $result[] = [
                        'refill' => (int) $rid,
                        'status' => ['error' => 'Không tìm thấy yêu cầu bảo hành']
                    ];
                } else {
                    $result[] = [
                        'refill' => (int) $rid,
                        'status' => $refill->status
                    ];
                }
            }

            return response()->json($result);
        }

        // Single refill
        if (!$refillId) {
            return response()->json(['error' => 'Mã bảo hành là bắt buộc'], 400);
        }

        $refill = Refill::where('refill_id', $refillId)
            ->where('user_id', $user->id)
            ->first();

        if (!$refill) {
            return response()->json(['error' => 'Không tìm thấy yêu cầu bảo hành'], 404);
        }

        return response()->json(['status' => $refill->status]);
    }

    /**
     * Call provider API
     */
    private function callProviderApi($apiUrl, $data)
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20); // Tăng timeout lên 20s cho chắc chắn
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            $proxy = trim((string) env('API_PROXY', ''));
            if ($proxy !== '') {
                curl_setopt($ch, CURLOPT_PROXY, $proxy);
            }

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);

            // If curl error or no response, return null (network/connection error)
            if ($curlError || !$response) {
                return null;
            }

            // Decode JSON response
            $decodedResponse = json_decode($response, true);

            // Trả về response đã decode kể cả khi http code không phải 200 (nếu là JSON hợp lệ)
            // Điều này cho phép bắt lỗi từ nhà cung cấp (ví dụ: service bảo trì, hết tiền...)
            if ($decodedResponse) {
                return $decodedResponse;
            }

            // Fallback nếu không phải JSON nhưng có response
            return ['raw_response' => $response, 'http_code' => $httpCode];
        } catch (\Exception $e) {
            return ['error' => 'Exception: ' . $e->getMessage()];
        }
    }
    /**
     * Lấy danh sách sản phẩm
     */
    private function getProducts($user)
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->get();

        $userLevel = $user->level ?? 'Bronze';
        $site = Site::getCurrentSite();
        $usdRate = $site ? ($site->usd_exchange_rate ?? 1) : 1;

        $result = $products->map(function ($product) use ($userLevel, $usdRate) {
            $priceVnd = $product->sale_price ?? $product->price;

            return [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category->name ?? '',
                'price' => $this->formatUsdAmount($priceVnd / $usdRate),
                'delivery_type' => $product->delivery_type, // auto hoặc manual
                'stock' => $product->available_stock,
                'desc' => (string) $product->desc,
            ];
        });

        return response()->json($result);
    }

    /**
     * Lấy danh mục sản phẩm và các gói bên trong (Product API)
     */
    private function getProductCategories(Request $request, $user)
    {
        $categories = ProductCategory::where('is_active', true)
            ->with(['products' => function ($q) {
                $q->where('is_active', true)
                  ->orderBy('is_featured', 'desc')
                  ->orderBy('created_at', 'desc');
            }])
            ->orderBy('order', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $data = $categories->map(function ($cat) {
            $products = $cat->products;
            if ($products->isEmpty()) {
                return null;
            }

            // Tìm giá thấp nhất
            $lowestPrice = $products->min(function ($p) {
                return (float) ($p->sale_price ?? $p->price ?? 0);
            });

            // Map time_data / packages
            $timeData = $products->map(function ($p) {
                $stock = $p->delivery_type === 'auto' ? (int) $p->available_stock : 999;
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'duration_label' => $p->attributes['duration_label'] ?? '',
                    'price' => (string) ($p->sale_price ?? $p->price),
                    'delivery_type' => $p->delivery_type,
                    'stock' => $stock,
                    'status' => ($p->delivery_type === 'auto' && $stock <= 0) ? 'out_of_stock' : 'selling',
                ];
            });

            $hasStock = $timeData->contains(fn($t) => $t['status'] === 'selling');
            $iconUrl = $cat->icon ? (Str::startsWith($cat->icon, 'http') ? $cat->icon : url($cat->icon)) : null;

            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'price' => (string) ($lowestPrice ?? 0),
                'image' => $iconUrl,
                'thumbnail' => $iconUrl,
                'note' => $cat->description ?? '',
                'desc' => $cat->description ?? '',
                'status' => $hasStock ? 'selling' : 'out_of_stock',
                'time_data' => $timeData->values(),
            ];
        })->filter()->values();

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * Mua sản phẩm qua API (Hỗ trợ action=buy và action=buy_product)
     */
    private function buyProduct(Request $request, $user)
    {
        $productId = (int) ($request->input('id') ?? $request->input('product') ?? $request->input('product_id'));
        $quantity = max(1, (int) $request->input('quantity', 1));
        $contact = $request->input('contact') ?? $request->input('contact_info') ?? $request->input('note');

        if (!$productId) {
            return response()->json(['status' => 'error', 'error' => 'Thiếu ID sản phẩm cần mua (tham số "id")'], 400);
        }

        $product = Product::where('id', $productId)
            ->where('is_active', true)
            ->first();

        if (!$product) {
            return response()->json(['status' => 'error', 'error' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh'], 404);
        }

        if ($product->delivery_type === 'auto' && $product->available_stock < $quantity) {
            return response()->json([
                'status' => 'error',
                'error' => 'Số lượng tồn kho không đủ (Hiện còn: ' . $product->available_stock . ')',
            ], 400);
        }

        $unitPrice = (float) ($product->sale_price ?? $product->price);
        $totalPrice = $unitPrice * $quantity;

        $site = Site::getCurrentSite();
        $siteId = $site?->id ?? $product->site_id ?? 1;

        return DB::transaction(function () use ($user, $totalPrice, $unitPrice, $product, $quantity, $contact, $siteId) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

            if ($lockedUser->balance < $totalPrice) {
                return response()->json([
                    'status' => 'error',
                    'error' => 'Số dư không đủ! Vui lòng nạp thêm tiền. (Cần ' . number_format($totalPrice) . 'đ, hiện có ' . number_format($lockedUser->balance) . 'đ)',
                ], 400);
            }

            // Trừ tiền
            $balanceBefore = $lockedUser->balance;
            $lockedUser->balance -= $totalPrice;
            $lockedUser->save();

            $items = [];
            $accountLines = [];
            $orderIds = [];

            if ($product->delivery_type === 'auto') {
                $attributes = $product->attributes ?? [];
                $sellingPriority = $attributes['selling_priority'] ?? 'last_checked_live';

                $itemsQuery = ProductItem::where('product_id', $product->id)
                    ->where('is_sold', false);

                if ($sellingPriority === 'last_checked_live') {
                    $itemsQuery->orderByRaw("CASE WHEN live_status = 'live' THEN 0 WHEN live_status = 'unknown' THEN 1 ELSE 2 END ASC")
                               ->orderByRaw('last_checked_at IS NULL ASC, last_checked_at DESC, id ASC');
                } elseif ($sellingPriority === 'lifo') {
                    $itemsQuery->orderBy('id', 'desc');
                } else {
                    $itemsQuery->orderBy('id', 'asc');
                }

                $productItems = $itemsQuery->lockForUpdate()
                    ->limit($quantity)
                    ->get();

                if ($productItems->count() < $quantity) {
                    throw new \Exception('Số lượng tồn kho vừa thay đổi, vui lòng thử lại.');
                }

                /** @var ProductItem $item */
                foreach ($productItems as $item) {
                    $item->is_sold = true;
                    $item->sold_to_user_id = $lockedUser->id;
                    $item->sold_at = now();
                    $item->save();

                    $order = ProductOrder::create([
                        'site_id' => $siteId,
                        'user_id' => $lockedUser->id,
                        'product_id' => $product->id,
                        'product_item_id' => $item->id,
                        'quantity' => 1,
                        'total_price' => $unitPrice,
                        'status' => 'completed',
                    ]);

                    $orderIds[] = $order->id;

                    $items[] = [
                        'username' => $item->username,
                        'password' => $item->password,
                        'two_factor' => $item->two_factor,
                    ];

                    $line = $item->username . '|' . $item->password;
                    if (!empty($item->two_factor)) {
                        $line .= '|' . $item->two_factor;
                    }
                    $accountLines[] = $line;
                }
            } else {
                // Manual delivery
                $order = ProductOrder::create([
                    'site_id' => $siteId,
                    'user_id' => $lockedUser->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'total_price' => $totalPrice,
                    'status' => 'pending',
                    'contact_info' => $contact ?? 'API Order',
                ]);
                $orderIds[] = $order->id;
            }

            // Tạo cashflow
            Cashflow::createRecord(
                $lockedUser,
                Cashflow::TYPE_PRODUCT_ORDER,
                -(float) $totalPrice,
                "Mua sản phẩm qua API: {$product->name} (SL: {$quantity})",
                $orderIds[0],
                ProductOrder::class,
                $balanceBefore
            );

            // Cập nhật sales count
            $product->increment('sales_count', $quantity);

            return response()->json([
                'status' => 'success',
                'order' => $orderIds[0],
                'order_ids' => $orderIds,
                'charge' => (string) $totalPrice,
                'quantity' => $quantity,
                'data' => $accountLines,
                'items' => $items, // Trả về nội dung tài khoản cho site con
                'message' => $product->delivery_type === 'auto' ? 'Mua tài khoản thành công' : 'Đơn hàng đã được tạo thành công, đang chờ xử lý',
            ]);
        });
    }

    /**
     * Tra cứu lịch sử mua sản phẩm
     */
    private function getProductOrdersHistory(Request $request, $user)
    {
        $query = ProductOrder::with(['product', 'productItem'])
            ->where('user_id', $user->id)
            ->latest('id');

        if ($request->filled('order')) {
            $query->where('id', (int) $request->input('order'));
        }

        $limit = min(100, max(1, (int) $request->input('limit', 20)));
        $orders = $query->limit($limit)->get();

        $data = $orders->map(function ($order) {
            $accounts = [];
            if ($order->productItem) {
                $line = $order->productItem->username . '|' . $order->productItem->password;
                if (!empty($order->productItem->two_factor)) {
                    $line .= '|' . $order->productItem->two_factor;
                }
                $accounts[] = $line;
            }

            return [
                'order_id' => $order->id,
                'product_id' => $order->product_id,
                'product_name' => $order->product?->name ?? ('Sản phẩm #' . $order->product_id),
                'quantity' => $order->quantity,
                'total_price' => (string) $order->total_price,
                'status' => $order->status,
                'delivery_type' => $order->product?->delivery_type ?? 'manual',
                'contact_info' => $order->contact_info,
                'delivery_note' => $order->delivery_note,
                'accounts' => $accounts,
                'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
