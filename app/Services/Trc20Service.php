<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class Trc20Service
{
  
    public function get_lsgd($address, $limit = 200)
    {
        $limit = max(1, min((int) $limit, 200));
        $response = Http::acceptJson()
            ->connectTimeout(10)
            ->timeout(30)
            ->get('https://api.trongrid.io/v1/accounts/' . rawurlencode($address) . '/transactions/trc20', [
                'limit' => $limit,
                'order_by' => 'block_timestamp,desc',
            ]);
        $result = $response->json();

        if ($response->successful() && is_array($result) && isset($result['data']) && is_array($result['data'])) {
            return [
                'status' => 'success',
                'data' => $result['data']
            ];
        } else {
            return [
                'status' => 'error',
                'msg' => 'Lỗi kết nối API TronGrid hoặc ví không hợp lệ',
                'raw' => $result
            ];
        }
    }
}
