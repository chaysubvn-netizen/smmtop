<?php
namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Helpers\MailHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Models\Cashflow;
use App\Models\Order;
use App\Models\Provider;
use App\Models\Service;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OrderStatusController extends Controller
{
    /** Cập nhật trạng thái đơn từ API nhà cung cấp. Gọi: /CronJobs/Status?provider=... */
    public function updateOrderStatus(Request $request)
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

        /** @var Collection|Order[] $orders */
        $orders = Order::where('provider_id', $provider->id)
            ->whereIn('status', ['Pending', 'Processing', 'In progress', 'Partial'])
            ->whereNotNull('api_order_id')
            ->where('is_scheduled', false)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'No orders to update',
                'updated' => 0
            ]);
        }

        $apiUrl = rtrim($provider->domain, '/');
        if (!str_ends_with($apiUrl, '/api/v2')) {
            $apiUrl .= '/api/v2';
        }

        $updatedCount = 0;
        $errors = [];

        // Check bulk status (SMM API support: action: status, orders: ID1,ID2,ID3)
        $orders->chunk(50)->each(function ($chunk) use ($apiUrl, $provider, &$updatedCount, &$errors) {
            $orderIds = $chunk->pluck('api_order_id')->filter()->unique()->implode(',');
            
            try {
                $response = Http::timeout(30)->asForm()->post($apiUrl, [
                    'key' => $provider->api_key,
                    'action' => 'status',
                    'orders' => $orderIds,
                ]);

                if (!$response->successful()) {
                    $errors[] = "Provider API ({$provider->name}) returned HTTP {$response->status()}";
                    return;
                }

                $apiResponse = $response->json();
                
                foreach ($chunk as $order) {
                    $orderData = null;
                    if (isset($apiResponse[$order->api_order_id])) {
                        $orderData = $apiResponse[$order->api_order_id];
                    } elseif (isset($apiResponse['status']) && $chunk->count() === 1) {
                        $orderData = $apiResponse;
                    }

                    // Một số provider không hỗ trợ status bulk thực sự và chỉ trả
                    // về một object trạng thái, khiến các đơn trong chunk bị bỏ qua.
                    // Thử lại riêng từng đơn để không giữ Pending vô thời hạn.
                    if (!$orderData && $chunk->count() > 1) {
                        $singleResponse = Http::timeout(30)->asForm()->post($apiUrl, [
                            'key' => $provider->api_key,
                            'action' => 'status',
                            'orders' => $order->api_order_id,
                        ]);

                        if ($singleResponse->successful()) {
                            $singleBody = $singleResponse->json();
                            $orderData = $singleBody[$order->api_order_id]
                                ?? (isset($singleBody['status']) ? $singleBody : null);
                        }
                    }

                    if (!$orderData || !isset($orderData['status'])) {
                        continue;
                    }

                    $newStatusRaw = $orderData['status'];
                    $newStatusNormalized = ucwords(strtolower(trim($newStatusRaw)));
                    if ($newStatusNormalized === 'In Progress') {
                        $newStatus = 'In progress';
                    } elseif (in_array($newStatusNormalized, ['Cancelled', 'Canceled', 'Fail', 'Error'])) {
                        $newStatus = 'Canceled';
                    } else {
                        $newStatus = $newStatusNormalized;
                    }

                    $validStatuses = ['Pending', 'Processing', 'In progress', 'Completed', 'Partial', 'Canceled'];
                    if (!in_array($newStatus, $validStatuses)) {
                        continue;
                    }

                    $wasCompleted = ($order->status === 'Completed');
                    $isNowCompleted = ($newStatus === 'Completed');
                    $wasCanceled = ($order->status === 'Canceled');
                    $isNowCanceled = ($newStatus === 'Canceled');
                    
                    $originalStatus = $order->status;
                    $originalCharge = (float) $order->charge;
                    $originalQuantity = (int) $order->quantity;

                    // Update fields
                    $order->status = $newStatus;
                    
                    if (isset($orderData['start_count'])) {
                        $order->start_count = intval($orderData['start_count']);
                    }
                    if (isset($orderData['remains'])) {
                        $order->remains = intval($orderData['remains']);
                    }
                    if (isset($orderData['note']) && trim($orderData['note'] ?? '') !== '') {
                        $order->cancel_note = trim($orderData['note']);
                    }

                    // Completion logic
                    if ($isNowCompleted && !$wasCompleted) {
                        $order->completed_at = $order->completed_at ?? now();
                        
                        // Update service metrics
                        if ($order->service) {
                            $order->service->updateAverageCompletionTime();
                        }

                        // Notifications
                        try {
                            $user = User::find($order->user_id);
                            if ($user) MailHelper::sendOrderCompletedNotification($order->fresh(), $user);
                        } catch (\Exception $e) {}

                        // Repeat logic
                        if ($order->is_repeat && $order->repeat_count > 0 && $order->repeat_current_count < $order->repeat_count) {
                            $this->scheduleNextRepeatOrder($order);
                        }
                    }

                    // Refund logic
                    if ($newStatus === 'Partial' && $originalStatus !== 'Partial' && $originalCharge > 0) {
                        $this->processPartialRefund($order, $originalCharge, $originalQuantity);
                    }
                    if ($isNowCanceled && !$wasCanceled && $originalCharge > 0) {
                        if ($originalStatus === 'Partial' && $order->remains > 0) {
                            $this->processPartialRefund($order, $originalCharge, $originalQuantity);
                        } else {
                            $this->processFullRefund($order, $originalCharge);
                        }
                    }

                    if ($order->isDirty()) {
                        $order->save();
                        $this->updateLinkedOrders($order);
                        $updatedCount++;
                    }
                }
            } catch (\Exception $e) {
                $errors[] = "Chunk error for provider {$provider->name}: " . $e->getMessage();
            }
        });

        return response()->json([
            'status' => 'success',
            'updated' => $updatedCount,
            'total' => $orders->count(),
            'errors' => $errors
        ]);
    }

    private function scheduleNextRepeatOrder(Order $order)
    {
        try {
            $repeatInterval = (int) ($order->repeat_interval ?? 0);
            $nextRepeatTime = $repeatInterval > 0 ? now()->addMinutes($repeatInterval) : now();

            $newRepeatOrder = Order::create([
                'user_id' => $order->user_id,
                'service_id' => $order->service_id,
                'provider_id' => $order->provider_id,
                'service_name' => $order->service_name,
                'service_api_id' => $order->service_api_id,
                'order_id' => Order::generateOrderCode(),
                'api_order_id' => null,
                'link' => $order->link,
                'comments' => $order->comments,
                'status' => 'Pending',
                'charge' => $order->charge,
                'base_rate' => $order->base_rate,
                'quantity' => $order->quantity,
                'start_count' => 0,
                'remains' => 0,
                'api_data' => $order->api_data,
                'api_response' => null,
                'scheduled_time' => $nextRepeatTime,
                'is_scheduled' => true,
                'is_dripfeed' => $order->is_dripfeed,
                'dripfeed_runs' => $order->dripfeed_runs,
                'dripfeed_interval' => $order->dripfeed_interval,
                'dripfeed_current_run' => 0,
                'dripfeed_next_run' => null,
                'is_repeat' => true,
                'repeat_count' => $order->repeat_count,
                'repeat_interval' => $order->repeat_interval,
                'repeat_current_count' => $order->repeat_current_count + 1,
                'repeat_parent_order_id' => $order->id,
            ]);

            $order->repeat_current_count = $order->repeat_current_count + 1;
            $order->save();
        } catch (\Exception $e) {
            Log::error("Repeat Order Creation Failed for #{$order->order_id}: " . $e->getMessage());
        }
    }

    public function updateAverageCompletionTime(Request $request)
    {
        $serviceId = $request->get('service_id');
        try {
            if ($serviceId) {
                $service = Service::find($serviceId);
                if ($service) $service->updateAverageCompletionTime();
                return response()->json(['status' => 'success']);
            }
            Service::chunk(100, function($services) {
                foreach($services as $s) $s->updateAverageCompletionTime();
            });
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function processPartialRefund(Order $order, float $originalCharge, int $originalQuantity)
    {
        if ($order->remains <= 0 || $originalQuantity <= 0 || $originalCharge <= 0) return false;
        $refundAmount = round($originalCharge * ($order->remains / $originalQuantity), 2);
        if ($refundAmount <= 0) return false;

        $hasRefund = Cashflow::withoutGlobalScope('site')
            ->where('reference_id', $order->id)
            ->where('reference_type', 'Order')
            ->where('type', Cashflow::TYPE_REFUND)
            ->exists();
        if ($hasRefund) return false;

        $refundedUser = null;
        DB::transaction(function () use ($order, $refundAmount, &$refundedUser) {
            $user = User::withoutGlobalScope('site')->find($order->user_id);
            if (!$user) return;
            $balanceBefore = $user->balance;
            $user->balance += $refundAmount;
            $user->save();
            $refundedUser = $user;
            Cashflow::createRecord($user, Cashflow::TYPE_REFUND, $refundAmount, "Hoàn tiền đơn hàng #{$order->order_id} - Hoàn tiền số lượng chưa lên: {$order->remains}", $order->id, 'Order', $balanceBefore);
            $order->save();
        });

        if ($refundedUser) {
            try {
                $site = Site::find($order->site_id);
                if ($site) TelegramHelper::sendRefundNotification($order->fresh()->load('service'), $refundedUser->fresh(), $site, $refundAmount);
            } catch (\Exception $e) {}
        }
        return true;
    }

    private function processFullRefund(Order $order, float $originalCharge)
    {
        if ($originalCharge <= 0) return false;

        $hasRefund = Cashflow::withoutGlobalScope('site')
            ->where('reference_id', $order->id)
            ->where('reference_type', 'Order')
            ->where('type', Cashflow::TYPE_REFUND)
            ->exists();
        if ($hasRefund) return false;

        $refundedUser = null;
        DB::transaction(function () use ($order, $originalCharge, &$refundedUser) {
            $user = User::withoutGlobalScope('site')->find($order->user_id);
            if (!$user) return;
            $balanceBefore = $user->balance;
            $user->balance += $originalCharge;
            $user->save();
            $refundedUser = $user;
            Cashflow::createRecord($user, Cashflow::TYPE_REFUND, $originalCharge, "Hoàn tiền đơn hàng #{$order->order_id}", $order->id, 'Order', $balanceBefore);
            $order->save();
        });
        if ($refundedUser) {
            try {
                $site = Site::find($order->site_id);
                if ($site) TelegramHelper::sendRefundNotification($order->fresh()->load('service'), $refundedUser->fresh(), $site, $originalCharge);
            } catch (\Exception $e) {}
        }
        return true;
    }

    public function updateLinkedOrders(Order $order)
    {
        $motherSite = Site::withoutGlobalScopes()->find($order->site_id);
        if (!$motherSite) return;
        $motherDomain = $this->normalizeDomain($motherSite->domain);

        $linkedOrders = Order::withoutGlobalScope('site')
            ->where('api_order_id', (string) $order->order_id)
            ->where('site_id', '!=', $order->site_id)
            ->where('status', '!=', $order->status)
            ->get();

        foreach ($linkedOrders as $linkedOrder) {
            $provider = Provider::withoutGlobalScope('site')->find($linkedOrder->provider_id);
            if ($provider) {
                $providerDomain = $this->normalizeDomain($provider->domain);
                if ($providerDomain === $motherDomain) {
                    $this->syncStatusToLinkedOrder($linkedOrder, $order);
                } else {
                    Log::info("Domain mismatch in propagation: Provider[{$provider->name}] domain normalized to '{$providerDomain}' does not match MotherSite domain '{$motherDomain}'");
                }
            }
        }
    }

    private function syncStatusToLinkedOrder(Order $childOrder, Order $motherOrder)
    {
        $originalStatus = $childOrder->status;
        $originalCharge = (float) $childOrder->charge;
        $originalQuantity = (int) $childOrder->quantity;

        $childOrder->status = $motherOrder->status;
        $childOrder->start_count = $motherOrder->start_count;
        $childOrder->remains = $motherOrder->remains;
        $childOrder->completed_at = $motherOrder->completed_at ?? now();
        $childOrder->cancel_note = $motherOrder->cancel_note;
        $childOrder->save();

        if ($childOrder->status === 'Partial' && $originalStatus !== 'Partial' && $originalCharge > 0) {
            $this->processPartialRefund($childOrder, $originalCharge, $originalQuantity);
        }
        if ($childOrder->status === 'Canceled' && $originalStatus !== 'Canceled' && $originalCharge > 0) {
            if ($originalStatus === 'Partial' && $childOrder->remains > 0) {
                $this->processPartialRefund($childOrder, $originalCharge, $originalQuantity);
            } else {
                $this->processFullRefund($childOrder, $originalCharge);
            }
        }
        $this->updateLinkedOrders($childOrder);
    }

    private function normalizeDomain($domain)
    {
        if (!$domain) return '';
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = preg_replace('#^www\.#', '', $domain);
        $domain = rtrim($domain, '/');
        $domain = preg_replace('#/api/v2$#', '', $domain);
        return $domain;
    }
}
