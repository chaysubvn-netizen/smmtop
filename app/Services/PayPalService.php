<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PayPalService
{
    private function setting(string $key, mixed $default = null): mixed
    {
        $site = Site::getCurrentSite();
        $column = 'paypal_'.$key;

        $value = $site && isset($site->{$column})
            ? $site->{$column}
            : config('services.paypal.'.$key, $default);

        if ($key === 'client_secret' && filled($value) && $site && $value === $site->paypal_client_secret) {
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return '';
            }
        }

        return $value;
    }

    public function isConfigured(): bool
    {
        $site = Site::getCurrentSite();

        return (!$site || (bool) $site->paypal_enabled)
            && filled($this->setting('client_id'))
            && filled($this->setting('client_secret'));
    }

    public function usdVndRate(): int
    {
        return max(1, (int) $this->setting('usd_vnd_rate', 25000));
    }

    public function minUsd(): float
    {
        return max(1, (float) $this->setting('min_usd', 50));
    }

    public function createOrder(string $amountUsd, string $invoiceCode, int $depositId, string $returnUrl, string $cancelUrl): array
    {
        $response = Http::acceptJson()
            ->withToken($this->accessToken())
            ->withHeaders([
                'PayPal-Request-Id' => (string) Str::uuid(),
                'Prefer' => 'return=representation',
            ])
            ->timeout(20)
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => 'deposit-'.$depositId,
                    'custom_id' => (string) $depositId,
                    'invoice_id' => $invoiceCode,
                    'description' => 'Account deposit '.$invoiceCode,
                    'amount' => ['currency_code' => 'USD', 'value' => $amountUsd],
                ]],
                'payment_source' => [
                    'paypal' => [
                        'experience_context' => [
                            'brand_name' => mb_substr((string) config('app.name', 'Website'), 0, 127),
                            'user_action' => 'PAY_NOW',
                            'landing_page' => 'GUEST_CHECKOUT',
                            'shipping_preference' => 'NO_SHIPPING',
                            'return_url' => $returnUrl,
                            'cancel_url' => $cancelUrl,
                        ],
                    ],
                ],
            ]);

        if (!$response->successful()) {
            report(new RuntimeException('PayPal create order failed: HTTP '.$response->status().' '.$response->body()));
            throw new RuntimeException('PayPal chưa tạo được đơn thanh toán. Vui lòng thử lại sau.');
        }

        $order = $response->json();
        $approvalUrl = collect($order['links'] ?? [])->first(fn ($link) => in_array($link['rel'] ?? '', ['payer-action', 'approve'], true))['href'] ?? null;
        if (empty($order['id']) || !$approvalUrl) {
            throw new RuntimeException('PayPal trả về thông tin đơn thanh toán không hợp lệ.');
        }

        return ['id' => (string) $order['id'], 'approval_url' => (string) $approvalUrl, 'raw' => $order];
    }

    public function captureOrder(string $orderId): array
    {
        $response = Http::acceptJson()
            ->withToken($this->accessToken())
            ->withHeaders([
                'PayPal-Request-Id' => (string) Str::uuid(),
                'Prefer' => 'return=representation',
            ])
            ->timeout(20)
            ->post($this->baseUrl().'/v2/checkout/orders/'.rawurlencode($orderId).'/capture', (object) []);

        if (!$response->successful()) {
            $existingOrder = Http::acceptJson()
                ->withToken($this->accessToken())
                ->timeout(15)
                ->get($this->baseUrl().'/v2/checkout/orders/'.rawurlencode($orderId));
            if ($existingOrder->successful() && $existingOrder->json('status') === 'COMPLETED') {
                return $existingOrder->json();
            }

            report(new RuntimeException('PayPal capture failed: HTTP '.$response->status().' '.$response->body()));
            throw new RuntimeException('PayPal chưa xác nhận được khoản thanh toán. Vui lòng tải lại trang hoặc liên hệ hỗ trợ.');
        }

        return $response->json();
    }

    private function accessToken(): string
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('PayPal chưa được cấu hình Client ID và Client Secret.');
        }

        $clientId = (string) $this->setting('client_id');
        $clientSecret = (string) $this->setting('client_secret');
        $mode = (string) $this->setting('mode', 'sandbox');
        $cacheKey = 'paypal.oauth.'.hash('sha256', $clientId.'|'.$clientSecret.'|'.$mode);
        $cachedToken = Cache::get($cacheKey);
        if (is_string($cachedToken) && $cachedToken !== '') return $cachedToken;

        $response = Http::asForm()
            ->withBasicAuth($clientId, $clientSecret)
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (!$response->successful() || !($response->json('access_token'))) {
            report(new RuntimeException('PayPal OAuth failed: HTTP '.$response->status().' '.$response->body()));
            if ($response->status() === 401 || $response->json('error') === 'invalid_client') {
                throw new RuntimeException('PayPal rejected the API credentials. Verify the Client ID and Secret are a matching pair for the selected Sandbox or Live environment.');
            }
            throw new RuntimeException('Không thể kết nối PayPal. Vui lòng thử lại sau.');
        }

        $lifetime = max(60, (int) $response->json('expires_in', 300) - 60);
        Cache::put($cacheKey, $response->json('access_token'), now()->addSeconds($lifetime));

        return $response->json('access_token');
    }

    private function baseUrl(): string
    {
        return $this->setting('mode', 'sandbox') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
}
