<?php

namespace App\Services;

use App\Models\CardSource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BinancePayService
{
    private const BASE_URL = 'https://api.binance.com';

    public function findIncomingTransaction(CardSource $source, string $transactionId, int $startTime, int $endTime): ?array
    {
        foreach ($this->getTransactions($source, $startTime, $endTime) as $transaction) {
            if ($this->transactionIdsMatch((string) ($transaction['transactionId'] ?? ''), $transactionId)) {
                return $transaction;
            }
        }

        return null;
    }

    public function getTransactions(CardSource $source, int $startTime, int $endTime): array
    {
        $apiKey = trim((string) $source->api_token);
        $secret = trim((string) $source->partner_key);
        if ($apiKey === '' || $secret === '') {
            throw new RuntimeException('Nguồn Binance chưa cấu hình API Key và Secret Key.');
        }

        $serverTime = $this->serverTime();
        $params = [
            'startTime' => $startTime,
            'endTime' => $endTime,
            'limit' => 100,
            'recvWindow' => 10000,
            'timestamp' => $serverTime,
        ];
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $params['signature'] = hash_hmac('sha256', $query, $secret);

        try {
            $response = Http::baseUrl(self::BASE_URL)
                ->acceptJson()
                ->withHeaders(['X-MBX-APIKEY' => $apiKey])
                ->connectTimeout(5)
                ->timeout(15)
                ->retry(2, 250, throw: false)
                ->get('/sapi/v1/pay/transactions', $params);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Không thể kết nối Binance API.', previous: $e);
        }

        $payload = $response->json();
        if (! $response->successful()) {
            throw new RuntimeException('Binance API: '.($payload['msg'] ?? 'HTTP '.$response->status()));
        }
        if (($payload['code'] ?? null) !== '000000' || ! is_array($payload['data'] ?? null)) {
            throw new RuntimeException('Phản hồi lịch sử Binance Pay không hợp lệ.');
        }

        return $payload['data'];
    }

    /**
     * Binance receipts show the numeric Order ID while the API may prefix the
     * same ID (for example, M_P_71505104267788288).
     */
    public function transactionIdAliases(string $transactionId): array
    {
        $transactionId = trim($transactionId);
        if ($transactionId === '') {
            return [];
        }

        $aliases = [$transactionId];
        if (preg_match('/(?:^|_)(\d{12,})$/', $transactionId, $matches)) {
            $aliases[] = $matches[1];
        }

        return array_values(array_unique($aliases));
    }

    private function transactionIdsMatch(string $apiTransactionId, string $submittedId): bool
    {
        foreach ($this->transactionIdAliases($apiTransactionId) as $apiAlias) {
            foreach ($this->transactionIdAliases($submittedId) as $submittedAlias) {
                if (hash_equals($apiAlias, $submittedAlias)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function serverTime(): int
    {
        try {
            $response = Http::baseUrl(self::BASE_URL)->acceptJson()->connectTimeout(5)->timeout(8)->get('/api/v3/time');
            if ($response->successful() && is_numeric($response->json('serverTime'))) {
                return (int) $response->json('serverTime');
            }
        } catch (ConnectionException) {
        }
        throw new RuntimeException('Không đồng bộ được thời gian với Binance.');
    }
}
