<?php

namespace App\Http\Controllers\Client;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\Proxy;
use App\Models\ProxyOrder;
use App\Models\ProxyOrderDetail;

class ProxyController
{
    private const BASE_URL = 'https://proxy.muaproxy.shop/api/proxy/';

    private function call(string $endpoint, array $query): JsonResponse
    {
        $token = config('services.proxy.user_token');
        abort_unless($token, 503, 'Proxy API chưa được cấu hình user token.');

        $response = Http::connectTimeout(10)->timeout(30)->get(self::BASE_URL . $endpoint, [
            ...$query,
            'userToken' => $token,
        ]);

        return response()->json($response->json() ?: [
            'status' => $response->status(),
            'message' => 'Proxy API không trả về dữ liệu hợp lệ.',
        ], $response->successful() ? 200 : 502);
    }

    public function buy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'productCode' => ['required', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'day' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $product = Proxy::where('productCode', $data['productCode'])->where('status', 'active')->firstOrFail();
        $total = (float) $product->price * $data['quantity'] * $data['day'];
        $user = Auth::user();
        if ((float) $user->balance < $total) return response()->json(['status'=>402,'message'=>'Số dư không đủ để mua proxy.'], 402);
        $buy = Http::timeout(30)->get(self::BASE_URL.'buyProxy', [...$data, 'userToken'=>config('services.proxy.user_token')]);
        $payload = $buy->json(); $apiOrder = data_get($payload,'data.orderId');
        if (!$buy->successful() || !$apiOrder) return response()->json(['status'=>502,'message'=>data_get($payload,'message','Không thể mua proxy từ nhà cung cấp.')],502);
        $detail = data_get($payload, 'data.proxies.0'); $lastProviderResponse = $payload;
        for ($i=0; !$detail && $i<60; $i++) {
            sleep(1);
            $get = Http::connectTimeout(10)->timeout(30)->get(self::BASE_URL.'getProxy', [
                'userToken' => config('services.proxy.user_token'), 'orderId' => $apiOrder,
            ]);
            $lastProviderResponse = $get->json();
            $proxies = data_get($lastProviderResponse, 'data.proxies', []);
            if ($get->successful() && is_array($proxies) && count($proxies)) { $detail = $proxies[0]; break; }
        }
        if (!$detail) return response()->json(['status'=>504,'message'=>'Nhà cung cấp vẫn đang xử lý đơn. Vui lòng vào lịch sử sau ít phút để nhận proxy.','provider'=>$lastProviderResponse,'providerOrderId'=>$apiOrder],504);
        $order = DB::transaction(function() use($user,$product,$data,$total,$detail) { $user->decrement('balance',$total); $order=ProxyOrder::create(['user_id'=>$user->id,'order_code'=>'P'.strtoupper(Str::random(10)),'proxy_id'=>$product->id,'price'=>$product->price,'qty'=>$data['quantity'],'days'=>$data['day'],'total_price'=>$total,'status'=>'completed']); ProxyOrderDetail::create(['order_id'=>$order->id,'proxy_id_api'=>$detail['proxy_id']??null,'token'=>$detail['token']??null,'host'=>$detail['host']??null,'username'=>$detail['username']??null,'password'=>$detail['password']??null,'port_http'=>$detail['port_http']??null,'port_socks5'=>$detail['port_socks5']??null,'ip_public'=>$detail['ip_public']??null,'proxy_exp'=>$detail['proxy_exp']??null]); return $order; });
        return response()->json(['status'=>200,'message'=>'Mua proxy thành công','data'=>['orderId'=>$order->id,'orderCode'=>$order->order_code,'proxy'=>$detail]]);
    }

    public function get(Request $request): JsonResponse
    {
        $data = $request->validate(['orderId' => ['required', 'string', 'max:100']]);
        return $this->call('getProxy', $data);
    }

    public function action(Request $request, string $action): JsonResponse
    {
        abort_unless(in_array($action, ['changeIp', 'refresh'], true), 404);
        $data = $request->validate(['tokenProxy' => ['required', 'string', 'max:150']]);
        return $this->call($action, $data);
    }

    public function renew(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tokenProxy' => ['required', 'string', 'max:150'],
            'day' => ['required', 'integer', 'min:1', 'max:365'],
        ]);
        return $this->call('gia-han', $data);
    }
}
