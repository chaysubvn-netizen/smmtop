<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Provider;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class DripfeedController extends Controller
{
    /** Xử lý đơn dripfeed đến lịch. Gọi: /CronJobs/Dripfeed?provider=... */
    public function processDripfeedOrders(Request $request)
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

        $dripfeedOrders = Order::where('provider_id', $provider->id)
            ->where('is_dripfeed', true)
            ->whereIn('status', ['Processing', 'In progress', 'Partial'])
            ->whereNotNull('dripfeed_next_run')
            ->whereNotNull('dripfeed_runs')
            ->whereNotNull('dripfeed_interval')
            ->where('dripfeed_next_run', '<=', now()) // now() uses app timezone from config/app.php
            ->whereColumn('dripfeed_current_run', '<', 'dripfeed_runs')
            ->with(['service', 'user', 'provider'])
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($dripfeedOrders->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'message' => 'No dripfeed orders to process',
                'processed' => 0
            ]);
        }

        $processedCount = 0;
        $errors = [];

        // Process each dripfeed order
        foreach ($dripfeedOrders as $order) {
            /** @var Order $order */
            try {
                // Check if service still exists and is valid
                if (!$order->service || !$order->service->is_active) {
                    $errors[] = "Order #{$order->order_id}: Service not found or inactive";
                    continue;
                }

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
                    $apiData['quantity'] = $order->quantity;
                }

                // Ensure current provider API key is used (check both possible field names)
                $apiData['key'] = $provider->api_key;
                if (isset($apiData['api_key'])) {
                    $apiData['api_key'] = $provider->api_key;
                }

                // Update dripfeed parameters for next run
                $apiData['runs'] = $order->dripfeed_runs;
                $apiData['interval'] = $order->dripfeed_interval;

                // Prepare API URL
                $apiUrl = rtrim($provider->domain, '/');
                if (!str_ends_with($apiUrl, '/api/v2')) {
                    $apiUrl .= '/api/v2';
                }

                // For dripfeed orders:
                // - First run (current_run == 0): Call API to create order with dripfeed parameters
                // - Subsequent runs: Provider handles distribution automatically, we only track progress

                if ($order->dripfeed_current_run == 0) {
                    // First run - create order via API with dripfeed parameters
                    // Provider API will handle distributing the order over time based on runs and interval
                    $response = Http::asForm()->post($apiUrl, $apiData);

                    if (!$response->successful()) {
                        $responseBody = $response->body();
                        $errors[] = "Order #{$order->order_id}: API request failed (HTTP {$response->status()})";
                        continue;
                    }

                    $apiResponse = $response->json();

                    if (isset($apiResponse['order'])) {
                        // Order created successfully with dripfeed enabled
                        $order->api_order_id = $apiResponse['order'];
                        $order->api_data = $apiData; // Lưu API data đã dựng lại
                        $order->api_response = $apiResponse;
                        $order->status = 'Processing';
                        $order->dripfeed_current_run = 1; // Mark first run as completed

                        // Calculate next run time for tracking (provider distributes automatically)
                        $nextRunTime = now()->addMinutes((int) $order->dripfeed_interval);
                        $order->dripfeed_next_run = $nextRunTime;
                        $order->save();

                        $processedCount++;
                    } else {
                        $errorMessage = $apiResponse['error'] ?? 'Unknown error';
                        $errors[] = "Order #{$order->order_id}: {$errorMessage}";
                    }
                } else {
                    // Subsequent runs - Provider API handles dripfeed automatically after first call
                    // We only need to track the progress by incrementing counter
                    // No need to call API again - provider distributes orders over time automatically

                    $order->dripfeed_current_run += 1;

                    // Check if we've reached the total runs
                    if ($order->dripfeed_current_run >= $order->dripfeed_runs) {
                        // All runs completed
                        $order->dripfeed_next_run = null;
                    } else {
                        // Schedule next run for tracking purposes only
                        // Note: Provider actually distributes orders automatically based on interval
                        $nextRunTime = now()->addMinutes((int) $order->dripfeed_interval);
                        $order->dripfeed_next_run = $nextRunTime;
                    }

                    $order->save();
                    $processedCount++;
                }
            } catch (\Exception $e) {
                $errors[] = "Order #{$order->order_id}: " . $e->getMessage();
            }
        }

        $result = [
            'status' => 'success',
            'message' => "Processed {$processedCount} dripfeed order(s)",
            'processed' => $processedCount,
            'total' => $dripfeedOrders->count(),
            'batch_limit' => $limit,
        ];

        if (!empty($errors)) {
            $result['errors'] = $errors;
        }

        return response()->json($result);
    }
}
