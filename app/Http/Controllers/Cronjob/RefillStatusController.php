<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Provider;
use App\Models\Refill;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class RefillStatusController extends Controller
{
    /** Cập nhật trạng thái refill từ API */
    public function updateStatus(Request $request)
    {
        $providerId = $request->get('provider_id');
        if ($providerId) {
            $provider = Provider::find($providerId);
            if (!$provider || !$provider->is_active) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Provider not found or inactive'
                ], 404);
            }

            $this->updateRefillsForProvider($provider);

            return response()->json([
                'status' => 'success',
                'message' => "Refill statuses updated for provider: {$provider->name}"
            ]);
        }

        $providers = Provider::where('is_active', true)->get();
        $updated = 0;

        foreach ($providers as $provider) {
            /** @var Provider $provider */
            $this->updateRefillsForProvider($provider);
            $updated++;
        }

        return response()->json([
            'status' => 'success',
            'message' => "Refill statuses updated for {$updated} provider(s)"
        ]);
    }

    /** Cập nhật trạng thái refill cho một provider */
    private function updateRefillsForProvider(Provider $provider)
    {
        $refillsToCheck = Refill::whereIn('status', [Refill::STATUS_PENDING, Refill::STATUS_IN_PROGRESS])
            ->whereHas('order', function ($query) use ($provider) {
                $query->where('provider_id', $provider->id);
            })
            ->with('order')
            ->get();

        if ($refillsToCheck->isEmpty()) {
            return;
        }

        $apiUrl = rtrim($provider->domain, '/');
        if (!str_ends_with($apiUrl, '/api/v2')) {
            $apiUrl .= '/api/v2';
        }

        foreach ($refillsToCheck as $refill) {
            /** @var Refill $refill */
            try {
                // Skip if already in final status
                if ($refill->isFinalStatus()) {
                    continue;
                }

                // Call API to check refill status
                $apiData = [
                    'key' => $provider->api_key,
                    'action' => 'refill_status',
                    'refill' => $refill->refill_id,
                ];

                $response = Http::timeout(30)->asForm()->post($apiUrl, $apiData);

                if ($response->successful()) {
                    $apiResponse = $response->json();

                    // Handle array response (some providers return [{...}])
                    if (is_array($apiResponse) && !isset($apiResponse['status']) && isset($apiResponse[0]['status'])) {
                        $apiResponse = $apiResponse[0];
                    }

                    if (isset($apiResponse['status'])) {
                        // Normalize status from API response
                        $apiStatus = $apiResponse['status'];
                        $normalizedStatus = Refill::normalizeStatus($apiStatus);

                        // Update refill status if changed
                        if ($refill->status !== $normalizedStatus) {
                            DB::transaction(function () use ($refill, $normalizedStatus, $apiResponse) {
                                $refill->update([
                                    'status' => $normalizedStatus,
                                    'api_response' => array_merge($refill->api_response ?? [], $apiResponse),
                                ]);
                            });

                            // Propagate status change to child orders if this is the main site
                            $this->updateLinkedRefills($refill);
                        } else {
                            // Update API response even if status hasn't changed
                            DB::transaction(function () use ($refill, $apiResponse) {
                                $refill->update([
                                    'api_response' => array_merge($refill->api_response ?? [], $apiResponse),
                                ]);
                            });
                        }
                    }
                }
            } catch (\Exception $e) {
                // Continue with next refill on error
                continue;
            }
        }
    }

    /**
     * Propagate refill status updates from mother site to child panel refills in the same database
     */
    public function updateLinkedRefills(Refill $refill)
    {
        $motherSite = Site::withoutGlobalScopes()->find($refill->site_id);
        if (!$motherSite) {
            return;
        }

        $motherDomain = $this->normalizeDomain($motherSite->domain);
        if (empty($motherDomain)) {
            return;
        }

        // Tìm các refill ở site khác có refill_id khớp với ID nội bộ của refill mẹ này
        $linkedRefills = Refill::withoutGlobalScope('site')
            ->where('refill_id', (string) $refill->id)
            ->where('site_id', '!=', $refill->site_id)
            ->where('status', '!=', $refill->status)
            ->get();

        if ($linkedRefills->isEmpty()) {
            return;
        }

        foreach ($linkedRefills as $linkedRefill) {
            /** @var Refill $linkedRefill */

            // Kiểm tra đơn hàng liên quan để lấy provider
            $order = Order::withoutGlobalScope('site')->find($linkedRefill->order_id);
            if (!$order)
                continue;

            $provider = Provider::withoutGlobalScope('site')->find($order->provider_id);
            if ($provider) {
                $providerDomain = $this->normalizeDomain($provider->domain);

                // So sánh chính xác domain
                if ($providerDomain === $motherDomain) {
                    $this->syncStatusToLinkedRefill($linkedRefill, $refill);
                }
            }
        }
    }

    /**
     * Sync refill status to child panel refill
     */
    private function syncStatusToLinkedRefill(Refill $childRefill, Refill $motherRefill)
    {
        $childRefill->status = $motherRefill->status;

        if (isset($motherRefill->api_response)) {
            $childRefill->api_response = array_merge($childRefill->api_response ?? [], $motherRefill->api_response);
        }

        $childRefill->save();

        // Đệ quy đồng bộ tiếp cho các site "cháu"
        $this->updateLinkedRefills($childRefill);
    }

    /** Chuẩn hóa domain để so sánh chính xác (bỏ protocol, www, trailing slash) */
    private function normalizeDomain($domain)
    {
        if (!$domain)
            return '';
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = preg_replace('#^www\.#', '', $domain);
        $domain = rtrim($domain, '/');
        // Bỏ phần path /api/v2 nếu có
        $domain = preg_replace('#/api/v2$#', '', $domain);
        return $domain;
    }

}

