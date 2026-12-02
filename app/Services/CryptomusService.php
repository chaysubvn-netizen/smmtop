<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\Site;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

class CryptomusService
{
    public function isConfigured(): bool
    {
        $site = Site::getCurrentSite();
        return (!$site || (bool) $site->cryptomus_enabled) && filled($this->setting('merchant_id')) && filled($this->setting('api_key'));
    }

    public function usdVndRate(): int { return max(1, (int) $this->setting('usd_vnd_rate', 25000)); }
    public function minUsd(): float { return max(0.01, (float) $this->setting('min_usd', 1)); }

    public function createPayment(string $amount, string $orderId, string $urlReturn, string $urlCallback): array
    {
        $body = ['amount' => $amount, 'currency' => 'USD', 'order_id' => $orderId, 'url_return' => $urlReturn, 'url_callback' => $urlCallback, 'is_payment_multiple' => false];
        $response = Http::acceptJson()->withHeaders(['merchant' => $this->setting('merchant_id'), 'sign' => $this->sign($body)])->timeout(20)->post('https://api.cryptomus.com/v1/payment', $body);
        if (!$response->successful() || !$response->json('result.uuid')) throw new RuntimeException($response->json('message') ?: 'Không thể tạo thanh toán Cryptomus.');
        return $response->json('result');
    }

    public function validWebhook(array $payload, string $raw): bool
    {
        $provided = request()->header('sign', '');
        unset($payload['sign']);
        return filled($provided) && hash_equals($this->sign($payload), $provided);
    }

    private function setting(string $key, mixed $default = null): mixed { $site = Site::getCurrentSite(); $value = $site?->{'cryptomus_'.$key}; if ($key === 'api_key' && filled($value)) { try { return Crypt::decryptString($value); } catch (\Throwable) {} } return filled($value) ? $value : config('services.cryptomus.'.$key, $default); }
    private function sign(array $body): string { return base64_encode(md5(base64_encode(json_encode($body, JSON_UNESCAPED_UNICODE)) . $this->setting('api_key'), true)); }
}
