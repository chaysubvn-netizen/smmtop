<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use App\Models\Order;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class RepeatOrderController extends Controller
{
    /** Xử lý đơn lặp đến giờ. Gọi: /CronJobs/RepeatOrder?provider=... */
    public function processRepeatOrders(Request $request)
    {
        $providerName = $request->get('provider');
        $limit = max(1, min((int) $request->get('limit', 200), 1000));
        if (!$providerName) {
            return response()->json(['status' => 'error', 'message' => 'Provider name is required'], 400);
        }

        $provider = Provider::where('name', $providerName)
            ->where('is_active', true)
            ->first();

        if (!$provider) {
            return response()->json([
                'status' => 'error',
                'message' => 'Provider not found or inactive'
            ], 404);
        }

        $repeatOrders = Order::where('provider_id', $provider->id)
            ->where('is_repeat', true)
            ->where('is_scheduled', true)
            ->where('status', 'Pending')
            ->whereNotNull('scheduled_time')
            ->where('scheduled_time', '<=', now())
            ->whereNotNull('repeat_parent_order_id')
            ->with('service')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($repeatOrders->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'No repeat orders to process',
                'processed' => 0
            ]);
        }

        $processedCount = 0;
        $errors = [];

        foreach ($repeatOrders as $order) {
            /** @var Order $order */
            try {
                // 1. Kiểm tra số dư trước khi gọi API (Sử dụng Transaction để lock user)
                $balanceCheck = DB::transaction(function () use ($order, &$errors) {
                    $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
                    if (!$lockedOrder || $lockedOrder->status !== 'Pending' || !$lockedOrder->is_scheduled) {
                        return ['status' => 'skip'];
                    }

                    $user = User::where('id', $lockedOrder->user_id)->lockForUpdate()->first();
                    if (!$user) {
                        $lockedOrder->status = 'Canceled';
                        $lockedOrder->cancel_note = 'Không tìm thấy tài khoản khi xử lý đơn lặp lại';
                        $lockedOrder->save();
                        return ['status' => 'error', 'message' => "Order #{$lockedOrder->order_id}: User not found"];
                    }

                    if ($user->balance < $lockedOrder->charge) {
                        $lockedOrder->status = 'Canceled';
                        $lockedOrder->cancel_note = 'Số dư không đủ khi xử lý đơn lặp lại';
                        $lockedOrder->save();
                        return ['status' => 'error', 'message' => "Order #{$lockedOrder->order_id}: Insufficient balance"];
                    }

                    // Tạm khấu trừ tiền trước khi gọi API
                    $balanceBefore = $user->balance;
                    $user->balance -= $lockedOrder->charge;
                    $user->save();

                    return [
                        'status' => 'success',
                        'user' => $user,
                        'balance_before' => $balanceBefore
                    ];
                });

                if ($balanceCheck['status'] === 'skip') continue;
                if ($balanceCheck['status'] === 'error') {
                    $errors[] = $balanceCheck['message'];
                    continue;
                }

                $user = $balanceCheck['user'];
                $balanceBefore = $balanceCheck['balance_before'];

                // 2. Gọi API nhà cung cấp
                $apiData = $order->api_data ?? [];
                if (!isset($apiData['action'])) $apiData['action'] = 'add';
                $apiData['service'] = $order->service_api_id ?? ($order->service ? $order->service->service_id : null);
                $apiData['link'] = $order->link;
                if (!isset($apiData['quantity']) && $order->quantity > 0) $apiData['quantity'] = $order->quantity;
                $apiData['key'] = $provider->api_key;

                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) $apiUrl .= '/api/v2';
                
                $response = Http::timeout(20)->asForm()->post($apiUrl, $apiData);
                $apiResponse = $response->json();

                if (!$response->successful() || isset($apiResponse['error'])) {
                    $errorMsg = !$response->successful() 
                        ? "API request failed (HTTP {$response->status()})"
                        : (is_string($apiResponse['error']) ? $apiResponse['error'] : json_encode($apiResponse['error']));

                    $errors[] = "Order #{$order->order_id}: " . $errorMsg;

                    // Refund lại tiền nếu API lỗi
                    DB::transaction(function () use ($user, $order, $errorMsg) {
                        $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                        if ($lockedUser) {
                            $lockedUser->balance += $order->charge;
                            $lockedUser->save();
                        }
                        $order->status = 'Canceled';
                        $order->cancel_note = "API Error (Refunded): " . $errorMsg;
                        $order->save();
                    });
                    continue;
                }

                // 3. API thành công, cập nhật đơn hàng và ghi log dòng tiền
                DB::transaction(function () use ($order, $user, $balanceBefore, $apiData, $apiResponse, &$processedCount) {
                    $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
                    
                    $serviceName = $lockedOrder->service_name
                        ?? optional($lockedOrder->service)->name
                        ?? 'Dịch vụ';

                    Cashflow::createRecord(
                        $user,
                        Cashflow::TYPE_ORDER,
                        -$lockedOrder->charge,
                        "Đặt hàng lặp lại: {$serviceName} - Mã đơn: #{$lockedOrder->order_id}",
                        $lockedOrder->id,
                        'Order',
                        $balanceBefore
                    );

                    $lockedOrder->api_order_id = $apiResponse['order'] ?? null;
                    $lockedOrder->api_data = $apiData;
                    $lockedOrder->api_response = $apiResponse;
                    $lockedOrder->status = 'Processing';
                    $lockedOrder->is_scheduled = false;
                    $lockedOrder->scheduled_time = null;
                    $lockedOrder->save();

                    $processedCount++;
                });

            } catch (\Exception $e) {
                $errors[] = "Order #{$order->order_id}: " . $e->getMessage();
                $order->status = 'Canceled';
                $order->cancel_note = "System Exception: " . $e->getMessage();
                $order->save();
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Processed {$processedCount} repeat order(s)",
            'processed' => $processedCount,
            'batch_limit' => $limit,
            'errors' => $errors
        ]);
    }
}
