<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class ScheduledOrderController extends Controller
{
    /** Xử lý đơn đặt lịch đến giờ. Gọi: /CronJobs/ScheduledOrder?provider=... */
    public function processScheduledOrders(Request $request)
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

        // Get all scheduled orders that are ready to be processed
        // Status should be 'Pending' and scheduled_time <= now (using app timezone: Asia/Ho_Chi_Minh)
        // NOTE: Money was already deducted when user created the scheduled order
        // This cron job only calls the provider API to actually create the order
        $scheduledOrders = Order::where('provider_id', $provider->id)
            ->where('is_scheduled', true)
            ->where('status', 'Pending')
            ->whereNull('repeat_parent_order_id') // Exclude repeat orders (handled by RepeatOrderController)
            ->whereNotNull('scheduled_time')
            ->where('scheduled_time', '<=', now()) // now() uses app timezone from config/app.php
            ->with(['service', 'user', 'provider'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($scheduledOrders->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'No scheduled orders to process',
                'processed' => 0
            ]);
        }

        $processedCount = 0;
        $errors = [];

        foreach ($scheduledOrders as $order) {
            /** @var Order $order */
            try {
                if (!$order->service || !$order->user || !$order->service->is_active) {
                    $errors[] = "Order #{$order->order_id}: Service or user not found or inactive";
                    continue;
                }

                $user = $order->user;

                // Balance check and deduction logic using transaction with locking
                $balanceStatus = DB::transaction(function () use ($order, $user) {
                    $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                    $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();

                    // 1. Check if already paid (has Cashflow record)
                    $isPaid = \App\Models\Cashflow::where('reference_id', $lockedOrder->id)
                        ->where('reference_type', 'Order')
                        ->where('type', \App\Models\Cashflow::TYPE_ORDER)
                        ->exists();

                    if ($isPaid) {
                        return ['status' => 'success', 'message' => 'Already paid'];
                    }

                    // 2. Not paid yet - perform balance check and deduction
                    $price = $lockedOrder->charge;
                    if ($lockedUser->balance < $price) {
                        return ['status' => 'insufficient', 'message' => 'Số dư không đủ để thực hiện đơn hàng đã lên lịch.'];
                    }

                    // Deduct balance
                    $balanceBefore = $lockedUser->balance;
                    $lockedUser->balance -= $price;
                    $lockedUser->save();

                    // Create cashflow record
                    \App\Models\Cashflow::createRecord(
                        $lockedUser,
                        \App\Models\Cashflow::TYPE_ORDER,
                        -$price,
                        "Hệ thống tự động thực hiện đơn hàng: " . ($lockedOrder->service_nameDisplay) . " - Mã đơn: #{$lockedOrder->order_id}",
                        $lockedOrder->id,
                        'Order',
                        $balanceBefore
                    );

                    return ['status' => 'success', 'message' => 'Payment deducted'];
                });

                if ($balanceStatus['status'] === 'insufficient') {
                    // Canceled due to truly insufficient balance OR system error
                    // NOTE: If it was already paid, it wouldn't reach here.
                    // If it WAS already paid (but isPaid check failed), this cancels it without refunding.
                    // To be safe, if the order status is already 'Canceled' from here, we should refund anyway if money was taken.

                    $order->status = 'Canceled';
                    $order->cancel_note = $balanceStatus['message'];
                    $order->is_scheduled = false;
                    $order->save();

                    // Even if we thought it wasn't paid, let's check one more time before giving up
                    // to avoid stealing user's money if the 'isPaid' check above had any issue.
                    $this->ensureRefundIfCanceled($order);

                    $errors[] = "Order #{$order->order_id}: {$balanceStatus['message']}";
                    continue;
                }

                // Call provider API
                $apiData = $order->api_data ?? [];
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
                    $apiData['quantity'] = $order->quantity;
                }
                $apiData['key'] = $provider->api_key;
                if (isset($apiData['api_key'])) {
                    $apiData['api_key'] = $provider->api_key;
                }

                // Prepare API URL
                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) {
                    $apiUrl .= '/api/v2';
                }
                $response = Http::asForm()->post($apiUrl, $apiData);

                if (!$response->successful()) {
                    $errorMsg = "API request failed (HTTP {$response->status()})";
                    $errors[] = "Order #{$order->order_id}: {$errorMsg}";

                    // Since it failed, we leave the status as Pending/Scheduled so it can retry later.
                    // The money was already deducted (or was already paid), so it won't be deducted again.
                    continue;
                }

                $apiResponse = $response->json();

                if (isset($apiResponse['order'])) {
                    $order->api_order_id = $apiResponse['order'];
                    $order->api_data = $apiData;
                    $order->api_response = $apiResponse;
                    $order->status = 'Processing';
                    $order->is_scheduled = false;
                    $order->scheduled_time = null;

                    if ($order->is_dripfeed && $order->dripfeed_runs > 0 && $order->dripfeed_interval > 0) {
                        $order->dripfeed_current_run = 1;
                        $order->dripfeed_next_run = now()->addMinutes((int) $order->dripfeed_interval);
                    }

                    $order->save();

                    $processedCount++;
                } else {
                    $errorMessage = $apiResponse['error'] ?? $apiResponse['message'] ?? 'Unknown error';
                    $errors[] = "Order #{$order->order_id}: {$errorMessage}";

                    $order->status = 'Canceled'; // Set status to Canceled
                    $order->is_scheduled = false;
                    $order->cancel_note = is_string($errorMessage) ? $errorMessage : json_encode($errorMessage);
                    $order->save();

                    // Refund the money!
                    $this->ensureRefundIfCanceled($order);
                }
            } catch (\Exception $e) {
                $errors[] = "Order #{$order->order_id}: " . $e->getMessage();
                // In case of major failure, we don't cancel/refund automatically here to allow admin investigation
                // unless it's a known state.
            }
        }

        $result = [
            'status' => 'success',
            'message' => "Processed {$processedCount} scheduled order(s)",
            'processed' => $processedCount,
            'total' => $scheduledOrders->count(),
            'batch_limit' => $limit,
        ];

        if (!empty($errors)) {
            $result['errors'] = $errors;
        }

        return response()->json($result);
    }

    /**
     * Helper to ensure user is refunded if an order is canceled and they were charged.
     */
    private function ensureRefundIfCanceled(Order $order)
    {
        if ($order->status !== 'Canceled')
            return;

        // Use transaction to check and refund
        DB::transaction(function () use ($order) {
            $orderId = $order->id;

            // 1. Check if user was charged (has Order Cashflow)
            $chargedRecord = \App\Models\Cashflow::withoutGlobalScope('site')
                ->where('reference_id', $orderId)
                ->where('reference_type', 'Order')
                ->where('type', \App\Models\Cashflow::TYPE_ORDER)
                ->first();

            if (!$chargedRecord)
                return; // Never charged

            // 2. Check if already refunded
            $alreadyRefunded = \App\Models\Cashflow::withoutGlobalScope('site')
                ->where('reference_id', $orderId)
                ->where('reference_type', 'Order')
                ->where('type', \App\Models\Cashflow::TYPE_REFUND)
                ->exists();

            if ($alreadyRefunded)
                return; // Already refunded

            // 3. Process refund
            $user = User::withoutGlobalScope('site')->find($order->user_id);
            if (!$user)
                return;

            $refundAmount = (float) $order->charge;
            if ($refundAmount <= 0)
                return;

            $balanceBefore = $user->balance;
            $user->balance += $refundAmount;
            $user->save();

            \App\Models\Cashflow::createRecord(
                $user,
                \App\Models\Cashflow::TYPE_REFUND,
                $refundAmount,
                "Hoàn tiền đơn hàng đặt lịch bị hủy: #{$order->order_id}",
                $orderId,
                'Order',
                $balanceBefore
            );
        });
    }
}
