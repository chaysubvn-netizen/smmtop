<?php

namespace Tests\Feature;

use App\Http\Controllers\Cronjob\DepositCheckController;
use App\Models\CardSource;
use App\Models\Deposit;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BinanceCronTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('domain');
            $table->boolean('main_site')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('zalo_enabled')->default(false);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->string('name');
            $table->string('username');
            $table->string('email');
            $table->string('password');
            $table->integer('balance')->default(0);
            $table->integer('total_deposit')->default(0);
            $table->unsignedBigInteger('referred_by_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('card_sources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->string('name');
            $table->text('partner_key')->nullable();
            $table->text('api_token')->nullable();
            $table->string('binance_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('card_source_id')->nullable();
            $table->string('invoice_code')->unique();
            $table->text('invoice_content');
            $table->integer('amount');
            $table->unsignedBigInteger('milestone_id')->nullable();
            $table->decimal('bonus_percent', 8, 2)->default(0);
            $table->integer('bonus_amount')->default(0);
            $table->integer('received_amount')->default(0);
            $table->integer('status')->default(0);
            $table->timestamp('expires_at');
            $table->string('transaction_id')->nullable();
            $table->text('transaction_data')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('cashflows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('type');
            $table->integer('amount');
            $table->integer('balance_before');
            $table->integer('balance_after');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_type')->nullable();
            $table->timestamps();
        });
    }

    public function test_native_binance_cron_completes_a_unique_matching_invoice_once(): void
    {
        [$source, $user] = $this->sourceAndUser();
        $deposit = $this->pendingDeposit($source, $user, 'INV0001');
        $this->fakeBinanceHistory($source, 'M_P_451635329992630272');

        $response = (new DepositCheckController)->checkBinance();

        $this->assertSame(200, $response->status());
        $this->assertSame(1, $response->getData(true)['processed'], json_encode($response->getData(true)));
        $this->assertSame(Deposit::STATUS_COMPLETED, $deposit->fresh()->status);
        $this->assertSame('M_P_451635329992630272', $deposit->fresh()->transaction_id);
        $this->assertSame(25_000, $user->fresh()->balance);
        $this->assertDatabaseCount('cashflows', 1);

        $secondResponse = (new DepositCheckController)->checkBinance();

        $this->assertSame(0, $secondResponse->getData(true)['processed']);
        $this->assertDatabaseCount('cashflows', 1);
    }

    public function test_native_binance_cron_skips_ambiguous_invoices_with_the_same_amount(): void
    {
        [$source, $firstUser] = $this->sourceAndUser();
        $secondUser = $this->user('second', 'second@example.com');
        $firstDeposit = $this->pendingDeposit($source, $firstUser, 'INV0002');
        $secondDeposit = $this->pendingDeposit($source, $secondUser, 'INV0003');
        $this->fakeBinanceHistory($source, 'M_P_451635329992630273');

        $response = (new DepositCheckController)->checkBinance();

        $this->assertSame(0, $response->getData(true)['processed']);
        $this->assertSame(Deposit::STATUS_PENDING, $firstDeposit->fresh()->status);
        $this->assertSame(Deposit::STATUS_PENDING, $secondDeposit->fresh()->status);
        $this->assertSame(0, $firstUser->fresh()->balance);
        $this->assertSame(0, $secondUser->fresh()->balance);
        $this->assertDatabaseCount('cashflows', 0);
    }

    private function sourceAndUser(): array
    {
        $source = CardSource::create([
            'name' => 'Binance native',
            'binance_id' => '977545217',
            'api_token' => 'api-key',
            'partner_key' => 'secret-key',
            'is_active' => true,
        ]);

        return [$source, $this->user('first', 'first@example.com')];
    }

    private function user(string $username, string $email): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'email' => $email,
            'password' => 'password',
            'balance' => 0,
            'total_deposit' => 0,
        ]);
    }

    private function pendingDeposit(CardSource $source, User $user, string $invoiceCode): Deposit
    {
        return Deposit::create([
            'user_id' => $user->id,
            'card_source_id' => $source->id,
            'invoice_code' => $invoiceCode,
            'invoice_content' => $user->username,
            'amount' => 25_000,
            'received_amount' => 25_000,
            'status' => Deposit::STATUS_PENDING,
            'expires_at' => now()->addMinutes(20),
            'transaction_data' => ['usd_amount' => 1, 'usd_rate' => 25_000],
        ]);
    }

    private function fakeBinanceHistory(CardSource $source, string $transactionId): void
    {
        Http::fake([
            'api.binance.com/api/v3/time' => Http::response(['serverTime' => now()->getTimestampMs()]),
            'api.binance.com/sapi/v1/pay/transactions*' => Http::response([
                'code' => '000000',
                'message' => 'success',
                'data' => [[
                    'transactionId' => $transactionId,
                    'transactionTime' => now()->getTimestampMs(),
                    'amount' => '1',
                    'currency' => 'USDT',
                    'receiverInfo' => ['binanceId' => $source->binance_id],
                ]],
                'success' => true,
            ]),
        ]);
    }
}
