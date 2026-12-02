<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductItem;
use App\Services\FacebookLiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckLiveProductItemsController extends Controller
{
    /**
     * Check live status of unsold product accounts for Facebook clone products.
     * Route: /CronJobs/CheckLiveAccounts
     */
    public function check(Request $request): JsonResponse
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(180);
        }

        $startedAt = microtime(true);
        $limit = min(max((int) $request->input('limit', 50), 1), 200);
        $productId = $request->input('product_id');

        // Find product IDs configured with Facebook clone live check
        $productQuery = Product::query()->where('delivery_type', 'auto');
        if ($productId) {
            $productQuery->where('id', $productId);
        }
        $products = $productQuery->get()->filter(function ($p) {
            $attrs = $p->attributes ?? [];
            return ($attrs['check_live_type'] ?? '') === 'clone_via_fb';
        });

        $productIds = $products->pluck('id')->all();

        if (empty($productIds)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Không có sản phẩm nào kích hoạt kiểm tra live Facebook.',
                'checked' => 0,
                'live' => 0,
                'die' => 0,
                'duration_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ]);
        }

        // Fetch unsold items prioritizing those never checked or checked longest ago
        $items = ProductItem::whereIn('product_id', $productIds)
            ->where('is_sold', false)
            ->orderByRaw('last_checked_at IS NULL DESC, last_checked_at ASC')
            ->limit($limit)
            ->get();

        $liveCount = 0;
        $dieCount = 0;
        $results = [];

        foreach ($items as $item) {
            $res = FacebookLiveService::checkItem($item);
            if ($res['status'] === 'live') {
                $liveCount++;
            } else {
                $dieCount++;
            }
            $results[] = [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'username' => $item->username,
                'status' => $res['status'],
            ];
        }

        $durationMs = round((microtime(true) - $startedAt) * 1000, 2);

        return response()->json([
            'status' => 'success',
            'message' => "Đã kiểm tra {$items->count()} tài khoản: {$liveCount} Live, {$dieCount} Die.",
            'checked' => $items->count(),
            'live' => $liveCount,
            'die' => $dieCount,
            'duration_ms' => $durationMs,
            'items' => $results,
        ]);
    }
}

