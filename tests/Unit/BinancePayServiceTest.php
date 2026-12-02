<?php

namespace Tests\Unit;

use App\Models\CardSource;
use App\Services\BinancePayService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BinancePayServiceTest extends TestCase
{
    public function test_it_matches_the_numeric_receipt_order_id_to_the_prefixed_api_transaction_id(): void
    {
        Http::fake([
            'api.binance.com/api/v3/time' => Http::response(['serverTime' => 1_725_000_000_000]),
            'api.binance.com/sapi/v1/pay/transactions*' => Http::response([
                'code' => '000000',
                'message' => 'success',
                'data' => [[
                    'transactionId' => 'M_P_451635329992630272',
                    'transactionTime' => 1_725_000_000_000,
                    'amount' => '1',
                    'currency' => 'USDT',
                ]],
                'success' => true,
            ]),
        ]);

        $transaction = (new BinancePayService)->findIncomingTransaction(
            $this->source(),
            '451635329992630272',
            1_724_999_000_000,
            1_725_001_000_000,
        );

        $this->assertSame('M_P_451635329992630272', $transaction['transactionId']);
    }

    public function test_it_does_not_match_a_different_numeric_order_id(): void
    {
        Http::fake([
            'api.binance.com/api/v3/time' => Http::response(['serverTime' => 1_725_000_000_000]),
            'api.binance.com/sapi/v1/pay/transactions*' => Http::response([
                'code' => '000000',
                'message' => 'success',
                'data' => [['transactionId' => 'M_P_451635329992630272']],
                'success' => true,
            ]),
        ]);

        $transaction = (new BinancePayService)->findIncomingTransaction(
            $this->source(),
            '451635329992630273',
            1_724_999_000_000,
            1_725_001_000_000,
        );

        $this->assertNull($transaction);
    }

    public function test_it_exposes_native_binance_transaction_history_for_cron_processing(): void
    {
        $transactions = [
            ['transactionId' => 'M_P_451635329992630272', 'amount' => '1', 'currency' => 'USDT'],
            ['transactionId' => 'M_P_451635329992630273', 'amount' => '-1', 'currency' => 'USDT'],
        ];

        Http::fake([
            'api.binance.com/api/v3/time' => Http::response(['serverTime' => 1_725_000_000_000]),
            'api.binance.com/sapi/v1/pay/transactions*' => Http::response([
                'code' => '000000',
                'message' => 'success',
                'data' => $transactions,
                'success' => true,
            ]),
        ]);

        $result = (new BinancePayService)->getTransactions(
            $this->source(),
            1_724_999_000_000,
            1_725_001_000_000,
        );

        $this->assertSame($transactions, $result);
    }

    private function source(): CardSource
    {
        $source = new CardSource;
        $source->api_token = 'api-key';
        $source->partner_key = 'secret-key';

        return $source;
    }
}
