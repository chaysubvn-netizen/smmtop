<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\Site;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ApiDocumentationController extends Controller
{
    /**
     * Display API documentation page
     */
    public function index(Request $request)
    {
        $site = Site::getCurrentSite();
        $apiUrl = url('/api/v2');
        $productApiUrl = url('/api/product');

        $user = Auth::user();

        return Inertia::render('Client/ApiDocumentation', [
            'apiUrl' => $apiUrl,
            'productApiUrl' => $productApiUrl,
            'apiKey' => $user?->api_key,
            'apiWhitelist' => $user?->api_whitelist ?? '',
            'currentIp' => request()->ip(),
            'siteName' => $site?->site_name,
            'usdExchangeRate' => (float) ($site?->usd_exchange_rate ?: 25000),
            'initialTab' => $request->query('tab', 'smm'),
        ]);
    }

    /**
     * Display Product API documentation page
     */
    public function productsApi(Request $request)
    {
        $site = Site::getCurrentSite();
        $apiUrl = url('/api/v2');
        $productApiUrl = url('/api/product');

        $user = Auth::user();

        return Inertia::render('Client/ApiDocumentation', [
            'apiUrl' => $apiUrl,
            'productApiUrl' => $productApiUrl,
            'apiKey' => $user?->api_key,
            'apiWhitelist' => $user?->api_whitelist ?? '',
            'currentIp' => request()->ip(),
            'siteName' => $site?->site_name,
            'usdExchangeRate' => (float) ($site?->usd_exchange_rate ?: 25000),
            'initialTab' => 'product',
        ]);
    }

    /**
     * Save API IP Whitelist
     */
    public function saveApiWhitelist(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bạn cần đăng nhập để sử dụng tính năng này.'
            ], 401);
        }

        $request->validate([
            'api_whitelist' => 'nullable|string|max:5000',
        ]);

        $user->api_whitelist = $request->input('api_whitelist');
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã lưu danh sách IP Whitelist thành công!'
        ]);
    }
}
