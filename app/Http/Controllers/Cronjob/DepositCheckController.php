<?php

namespace App\Http\Controllers\Cronjob;

use App\Http\Controllers\Controller;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Models\AffiliateCommission;
use App\Models\AffiliateConfig;
use App\Models\Bank;
use App\Models\CardSource;
use App\Models\Cashflow;
use App\Models\Deposit;
use App\Models\Site;
use App\Models\Trc20Wallet;
use App\Models\User;
use App\Services\BinancePayService;
use App\Services\Trc20Service;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DepositCheckController extends Controller
{
    /**
     * Kiểm tra nạp tiền theo ID ngân hàng (route: /CronJobs/DepositCheck/ByBank/{bank})
     * Mỗi ngân hàng độc lập: SPAY5S hoặc ACB Direct theo api_provider.
     */
    public function checkByBank($bankId)
    {
        $bank = Bank::where('id', $bankId)->where('is_active', true)->first();
        if (!$bank) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ngân hàng không tồn tại hoặc chưa kích hoạt',
            ], 404);
        }
        try {
            $result = $this->checkBankDeposits($bank);
            return response()->json([
                'status' => 'success',
                'message' => "Đã xử lý {$result['processed']} giao dịch",
                'processed' => $result['processed'],
                'errors' => $result['errors'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function checkByTrc20Wallet($walletId)
    {
        $wallet = Trc20Wallet::whereKey($walletId)->where('is_active', true)->first();
        if (!$wallet) {
            return response()->json(['status' => 'error', 'message' => 'Ví TRC20 không tồn tại hoặc chưa kích hoạt.'], 404);
        }

        $result = $this->fetchAndProcessFromTrc20($wallet);
        return response()->json([
            'status' => ($result['errors'] ?? 0) ? 'error' : 'success',
            'message' => 'Đã xử lý ' . ($result['processed'] ?? 0) . ' giao dịch TRC20.',
            'processed' => $result['processed'] ?? 0,
            'errors' => $result['errors'] ?? 0,
        ], ($result['errors'] ?? 0) ? 502 : 200);
    }

    /**
     * Kiểm tra nạp tiền tự động cho Binance Pay (Cron)
     */
    public function checkBinance()
    {
        $sources = CardSource::where('is_active', true)->get();
        if ($sources->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chưa có nguồn Binance Pay nào được cấu hình.',
            ], 404);
        }

        $binance = app(BinancePayService::class);
        $processed = 0;
        $scanned = 0;
        $errors = 0;
        $checkedSources = 0;

        foreach ($sources as $source) {
            $pending = Deposit::where('card_source_id', $source->id)
                ->where('status', Deposit::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->orderBy('created_at')
                ->get();

            if ($pending->isEmpty()) {
                continue;
            }

            $startTime = $pending->first()->created_at->copy()->subMinute()->getTimestampMs();
            $endTime = now()->addMinute()->getTimestampMs();
            $checkedSources++;

            try {
                $transactions = $binance->getTransactions($source, $startTime, $endTime);
                $scanned += count($transactions);

                foreach ($transactions as $transaction) {
                    if ($this->processNativeBinanceTransaction($source, $transaction, $binance)) {
                        $processed++;
                    }
                }
            } catch (\Throwable $e) {
                $errors++;
                Log::error('DepositCheck Error [Binance native]', [
                    'source_id' => $source->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $allChecksFailed = $checkedSources > 0 && $errors === $checkedSources;

        return response()->json([
            'status' => $allChecksFailed ? 'error' : 'success',
            'message' => "Đã quét {$scanned} giao dịch, tự động duyệt {$processed} hóa đơn Binance.",
            'sources' => $sources->count(),
            'checked_sources' => $checkedSources,
            'scanned' => $scanned,
            'processed' => $processed,
            'errors' => $errors,
        ], $allChecksFailed ? 500 : 200);
    }

    /**
     * Check deposits: chỉ gọi đúng API theo api_provider (coderent | acb_direct), độc lập.
     */
    private function checkBankDeposits(Bank $bank)
    {
        if ($bank->api_provider === 'acb_direct') {
            return $this->fetchAndProcessFromAcbDirect($bank);
        }

        if ($bank->api_provider === 'trc20') {
            return $this->fetchAndProcessFromTrc20($bank);
        }

        if ($bank->api_provider === Bank::API_PROVIDER_CODERENT) {
            $coderentUrl = $bank->getSpay5sHistoryV2Url();
            if ($coderentUrl) {
                $result = $this->fetchAndProcessFromSpay5sV2($bank, $coderentUrl);
                return $result ?? ['processed' => 0, 'errors' => 1];
            }
            return ['processed' => 0, 'errors' => 1];
        }

        return ['processed' => 0, 'errors' => 0];

    }

    /**
     * Fetch TRC20 transactions and process
     */
    private function fetchAndProcessFromTrc20(Bank|Trc20Wallet $target): array
    {
        try {
            $trc20Service = new Trc20Service();
            $address = $target instanceof Bank ? $target->account_number : $target->address;
            
            if (empty($address)) {
                return ['processed' => 0, 'errors' => 1];
            }

            $result = $trc20Service->get_lsgd($address, 50);

            if (($result['status'] ?? 'error') !== 'success' || empty($result['data'])) {
                return ['processed' => 0, 'errors' => 1];
            }

            $transactions = [];
            foreach ($result['data'] as $txn) {
                // Check if it's an incoming transfer to the system's address
                if (($txn['to'] ?? '') !== $address) {
                    continue;
                }

                // Only credit the official Tether USDT contract on TRON.
                $tokenAddress = $txn['token_info']['address'] ?? '';
                if (!hash_equals('TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t', (string) $tokenAddress)) {
                    continue;
                }

                // TRC20 tokens (like USDT) have value in precision (usually 6 decimals)
                // 1 USDT = 1000000
                // We'll treat the token amount by shifting decimal places (assuming USDT = 6 decimals)
                $tokenInfo = $txn['token_info'] ?? [];
                $decimals = intval($tokenInfo['decimals'] ?? 6);
                $value = floatval($txn['value'] ?? 0);
                
                if ($value <= 0) {
                    continue;
                }
                
                $actualAmount = $value / pow(10, $decimals);

                $time = '---';
                if (isset($txn['block_timestamp'])) {
                    $time = date('Y-m-d H:i:s', $txn['block_timestamp'] / 1000);
                }

                $transactions[] = [
                    'amount' => $actualAmount, // This is expected to match usd_amount in transaction_data
                    'transaction_id' => $txn['transaction_id'] ?? '',
                    'from' => $txn['from'] ?? '',
                    'date' => $time,
                    'raw' => $txn,
                ];
            }

            $processed = 0;
            foreach ($transactions as $transaction) {
                if ($this->processTrc20Transaction($target, $transaction)) {
                    $processed++;
                }
            }

            return ['processed' => $processed, 'errors' => 0];
        } catch (\Exception $e) {
            \Log::error("DepositCheck Error [Trc20]: " . $e->getMessage());
            return ['processed' => 0, 'errors' => 1];
        }
    }

    /**
     * Tách biệt logic match TRC20 
     */
    private function processTrc20Transaction(Bank|Trc20Wallet $target, $transaction)
    {
        try {
            $amount = $transaction['amount'] ?? 0;
            $transactionId = $transaction['transaction_id'] ?? '';

            if ($amount <= 0 || empty($transactionId)) {
                return false;
            }

            // Check if this transaction_id has already been processed
            $alreadyProcessed = Deposit::where('transaction_id', $transactionId)
                ->where('status', Deposit::STATUS_COMPLETED)
                ->exists();

            if ($alreadyProcessed) {
                return false;
            }

            // Find pending deposit with exact usd_amount
            $depositQuery = Deposit::where($target instanceof Bank ? 'bank_id' : 'trc20_wallet_id', $target->id)
                ->where('status', Deposit::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->orderBy('created_at', 'asc');
            $deposits = $depositQuery->get();

            // Lọc ra deposit có transaction_data->usd_amount khớp
            $matchedDeposit = $deposits->first(function ($deposit) use ($amount) {
                $expectedAmount = (float) data_get($deposit->transaction_data, 'usd_amount', 0);
                return $expectedAmount > 0 && abs($expectedAmount - $amount) <= 0.00000001;
            });

            if ($matchedDeposit) {
                return $this->completeDeposit($matchedDeposit, $transaction);
            }

            return false;
        } catch (\Exception $e) {
            \Log::error("DepositCheck Error [processTrc20Transaction]: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Gọi SPAY5S V2 (historyv2), parse response và xử lý giao dịch.
     * Trả về array ['processed' => n, 'errors' => 0|1] khi thành công/thất bại; null để fallback sieuthicode.
     */
    private function fetchAndProcessFromSpay5sV2(Bank $bank, string $historyV2BaseUrl): ?array
    {
        try {
            $url = $historyV2BaseUrl . $bank->api_token;
            $response = Http::timeout(30)->get($url);

            if (!$response->successful()) {
                return ['processed' => 0, 'errors' => 1];
            }

            $data = $response->json();
            if (empty($data['status']) || (string) $data['status'] !== 'success') {
                return ['processed' => 0, 'errors' => 0];
            }

            $transactions = $this->parseSpay5sV2Transactions($data);
            $processed = 0;
            foreach ($transactions as $transaction) {
                if ($this->processTransaction($bank, $transaction)) {
                    $processed++;
                }
            }
            return ['processed' => $processed, 'errors' => 0];
        } catch (\Exception $e) {
            \Log::error("DepositCheck Error [Spay5sV2]: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Parse response SPAY5S V2 (transactions[]: transactionID, amount, description, transactionDate, type).
     */
    private function parseSpay5sV2Transactions(array $data): array
    {
        $list = [];
        $rows = $data['transactions'] ?? [];
        if (!is_array($rows)) {
            return $list;
        }
        foreach ($rows as $txn) {
            $type = $txn['type'] ?? '';
            if (strtoupper((string) $type) !== 'IN') {
                continue;
            }
            $amount = isset($txn['amount']) ? (int) preg_replace('/[^0-9-]/', '', (string) $txn['amount']) : 0;
            if ($amount <= 0) {
                continue;
            }
            $list[] = [
                'description' => $txn['description'] ?? '',
                'amount' => $amount,
                'transaction_id' => $txn['transactionID'] ?? $txn['transactionId'] ?? '',
                'date' => $txn['transactionDate'] ?? '',
                'raw' => $txn,
            ];
        }
        return $list;
    }



    /**
     * Process a transaction and match with pending deposits
     */
    private function processTransaction(Bank $bank, $transaction)
    {
        try {
            $description = $transaction['description'] ?? '';
            $amount = $transaction['amount'] ?? 0;
            $transactionId = $transaction['transaction_id'] ?? '';

            if (empty($description) || $amount <= 0) {
                return false;
            }

            // CRITICAL: Check if this transaction_id has already been processed to prevent replay attacks
            // and multi-invoice fulfillment with a single transfer.
            if (!empty($transactionId)) {
                $alreadyProcessed = Deposit::where('transaction_id', $transactionId)
                    ->where('bank_id', $bank->id)
                    ->where('status', Deposit::STATUS_COMPLETED)
                    ->exists();

                if ($alreadyProcessed) {
                    return false;
                }
            }

            // Find pending deposits for this bank with the EXACT amount
            $deposits = Deposit::where('bank_id', $bank->id)
                ->where('status', Deposit::STATUS_PENDING)
                ->where('amount', $amount)
                ->where('expires_at', '>', now())
                ->orderBy('created_at', 'asc') // Process oldest first
                ->get();

            if ($deposits->isEmpty()) {
                return false;
            }

            foreach ($deposits as $deposit) {
                /** @var Deposit $deposit */

                $isMatched = false;

                // For MB bank, use special matching logic
                if (in_array($bank->code, ['MBBANK', 'MB'], true)) {
                    if ($this->matchMBTransaction($description, $deposit)) {
                        $isMatched = true;
                    }
                } else {
                    // For other banks, check if description contains invoice content
                    if (stripos($description, $deposit->invoice_content) !== false) {
                        $isMatched = true;
                    }
                }

                if ($isMatched) {
                    // Match found! Process the deposit
                    return $this->completeDeposit($deposit, $transaction);
                }
            }

            return false;
        } catch (\Exception $e) {
            \Log::error("DepositCheck Error [processTransaction]: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Match a native Binance Pay credit to exactly one active invoice.
     */
    private function processNativeBinanceTransaction(CardSource $source, mixed $transaction, BinancePayService $binance): bool
    {
        if (!is_array($transaction)) {
            return false;
        }

        $transactionId = trim((string) ($transaction['transactionId'] ?? ''));
        $amount = (float) ($transaction['amount'] ?? 0);
        $currency = strtoupper(trim((string) ($transaction['currency'] ?? '')));
        $transactionTime = (int) ($transaction['transactionTime'] ?? 0);

        if ($transactionId === '' || $amount <= 0 || $currency !== 'USDT' || $transactionTime <= 0) {
            return false;
        }

        $transactionIds = $binance->transactionIdAliases($transactionId);
        if (Deposit::withoutGlobalScopes()->whereIn('transaction_id', $transactionIds)->exists()) {
            return false;
        }

        $receiverId = trim((string) data_get($transaction, 'receiverInfo.binanceId', ''));
        $configuredReceiver = trim((string) $source->binance_id);
        if ($configuredReceiver !== '' && $receiverId !== '' && !hash_equals($configuredReceiver, $receiverId)) {
            return false;
        }

        $transactionAt = Carbon::createFromTimestampMs($transactionTime)->setTimezone(config('app.timezone'));
        $candidates = Deposit::with('user')
            ->where('card_source_id', $source->id)
            ->where('status', Deposit::STATUS_PENDING)
            ->where('expires_at', '>', now())
            ->where('created_at', '<=', $transactionAt->copy()->addMinute())
            ->where('expires_at', '>=', $transactionAt)
            ->get()
            ->filter(function (Deposit $deposit) use ($amount) {
                $expectedAmount = (float) data_get($deposit->transaction_data, 'usd_amount', 0);

                return $expectedAmount > 0 && abs($expectedAmount - $amount) <= 0.00000001;
            });

        if ($candidates->count() !== 1) {
            if ($candidates->count() > 1) {
                Log::warning('Skipped ambiguous Binance transaction', [
                    'source_id' => $source->id,
                    'transaction_id' => $transactionId,
                    'deposit_ids' => $candidates->pluck('id')->all(),
                ]);
            }

            return false;
        }

        $pendingDeposit = $candidates->first();

        try {
            $completed = DB::transaction(function () use ($pendingDeposit, $transaction, $transactionId, $transactionIds) {
                $deposit = Deposit::whereKey($pendingDeposit->id)->lockForUpdate()->first();
                if (!$deposit || $deposit->status !== Deposit::STATUS_PENDING || $deposit->isExpired()) {
                    return false;
                }
                if (Deposit::withoutGlobalScopes()->whereIn('transaction_id', $transactionIds)->lockForUpdate()->exists()) {
                    return false;
                }

                $user = User::whereKey($deposit->user_id)->lockForUpdate()->first();
                if (!$user) {
                    return false;
                }

                $balanceBefore = (int) $user->balance;
                $receivedAmount = $deposit->received_amount > 0 ? $deposit->received_amount : $deposit->amount;
                $deposit->update([
                    'status' => Deposit::STATUS_COMPLETED,
                    'transaction_id' => $transactionId,
                    'transaction_data' => array_merge($deposit->transaction_data ?? [], ['binance' => $transaction]),
                    'completed_at' => now(),
                ]);

                $user->balance = $balanceBefore + $receivedAmount;
                $user->total_deposit = (int) $user->total_deposit + (int) $deposit->amount;
                $user->save();

                $description = "Nạp tiền qua Binance Pay - Mã hóa đơn: {$deposit->invoice_code}";
                if ($deposit->bonus_amount > 0) {
                    $description .= ' (Khuyến mãi: +'.number_format($deposit->bonus_amount, 0, ',', '.').'đ)';
                }
                Cashflow::createRecord($user, Cashflow::TYPE_DEPOSIT, $receivedAmount, $description, $deposit->id, 'Deposit', $balanceBefore);
                if ($user->referred_by_id) {
                    $this->calculateAffiliateCommission($user, $deposit);
                }

                return true;
            }, 3);
        } catch (\Throwable $e) {
            Log::error('DepositCheck Error [processNativeBinanceTransaction]', [
                'source_id' => $source->id,
                'transaction_id' => $transactionId,
                'message' => $e->getMessage(),
            ]);

            return false;
        }

        if ($completed) {
            try {
                $deposit = Deposit::with('user')->find($pendingDeposit->id);
                $site = Site::getCurrentSite();
                if ($deposit && $site) {
                    TelegramHelper::sendDepositNotification($deposit, $deposit->user, $site);
                    if ($site->zalo_enabled) {
                        ZaloHelper::sendDepositNotification($deposit, $deposit->user, $site);
                    }
                }
            } catch (\Throwable) {
            }
        }

        return $completed;
    }

    /**
     * Lấy lịch sử giao dịch trực tiếp từ ACB Direct API (Class Acb.php) và duyệt nạp tiền.
     */
    private function fetchAndProcessFromAcbDirect(Bank $bank): array
    {
        try {
            $acb = new \App\Class\Acb();
            $result = $acb->getHistory($bank, 50);

            if (($result['status'] ?? 'error') !== 'success' || empty($result['transactions'])) {
                return ['processed' => 0, 'errors' => 1];
            }

            $transactions = [];
            foreach ($result['transactions'] as $txn) {
                if (empty($txn['amount']) || (float) $txn['amount'] <= 0) {
                    continue;
                }
                if (isset($txn['type']) && strtoupper((string) $txn['type']) !== 'IN') {
                    continue;
                }

                $time = '---';
                if (isset($txn['transactionDate'])) {
                    $time = date('Y-m-d H:i:s', $txn['transactionDate'] / 1000);
                }

                $transactions[] = [
                    'description' => $txn['description'] ?? '',
                    'amount' => (int) $txn['amount'],
                    'transaction_id' => $txn['transactionID'] ?? '',
                    'date' => $time,
                    'raw' => $txn,
                ];
            }

            $processed = 0;
            foreach ($transactions as $transaction) {
                if ($this->processTransaction($bank, $transaction)) {
                    $processed++;
                }
            }

            return ['processed' => $processed, 'errors' => 0];
        } catch (\Exception $e) {
            \Log::error("DepositCheck Error [AcbDirect]: " . $e->getMessage());
            return ['processed' => 0, 'errors' => 1];
        }
    }

    /**
     * Match MB bank transaction with deposit invoice
     * Invoice content format: {random} - số ngẫu nhiên, {date} - ngày tháng, {time} - giờ phút giây
     * Example: "UNGHO{random}" generates "UNGHO10556"
     * We need to match the full invoice_content or extract {random} part and match
     */
    private function matchMBTransaction($description, Deposit $deposit)
    {
        $description = strtoupper((string) $description);
        $invoiceContent = strtoupper((string) $deposit->invoice_content);
        $invoiceCode = (string) $deposit->invoice_code;

        if (str_contains($description, $invoiceContent)) {
            return true;
        }

        if (!empty($invoiceCode) && str_contains($description, $invoiceCode)) {
            return true;
        }

        $todayDDMMYY = date('dmy');
        $todayYYMMDD = date('yMd');
        $todayYYYYMMDD = date('Ymd');

        if (preg_match_all('/\b(\d{4,8})\b/', $invoiceContent, $invoiceMatches)) {
            $parts = array_unique($invoiceMatches[1]);
            foreach ($parts as $part) {
                // Skip common date patterns
                if ($part === $todayDDMMYY || $part === $todayYYMMDD || $part === $todayYYYYMMDD) {
                    continue;
                }

                // Skip if it's part of a very long number (like account number) in description
                // But if it's a standalone code in description, it's a match
                if (preg_match('/\b' . $part . '\b/', $description)) {
                    return true;
                }

                // Fallback: if it's at least 6 digits and exists in description
                if (strlen($part) >= 6 && str_contains($description, $part)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Complete a deposit transaction
     * IMPORTANT: Uses database lock and double-checks status to prevent duplicate processing with AI
     */
    private function completeDeposit(Deposit $deposit, $transaction)
    {
        try {
            return DB::transaction(function () use ($deposit, $transaction) {
                // Lock the deposit row to prevent concurrent processing (AI might be processing it)
                $deposit = Deposit::lockForUpdate()->find($deposit->id);

                if (!$deposit) {
                    return false;
                }

                // Double-check: Only process if still PENDING (AI might have processed it)
                if ($deposit->status !== Deposit::STATUS_PENDING) {
                    // Already processed by AI or another process
                    return false;
                }

                // Update deposit
                $deposit->status = Deposit::STATUS_COMPLETED;
                $deposit->transaction_id = $transaction['transaction_id'] ?? '';
                $transactionData = $deposit->transaction_data ?? [];
                if ($deposit->trc20_wallet_id || $deposit->bank?->api_provider === 'trc20') {
                    $transactionData['trc20_transaction'] = $transaction['raw'] ?? $transaction;
                    $deposit->transaction_data = $transactionData;
                } else {
                    $deposit->transaction_data = $transaction['raw'] ?? $transaction;
                }
                $deposit->completed_at = now();
                $deposit->save();

                // Update user balance - use received_amount (includes bonus)
                $user = $deposit->user;
                $balanceBefore = $user->balance;
                $receivedAmount = $deposit->received_amount > 0 ? $deposit->received_amount : $deposit->amount;
                $user->balance += $receivedAmount;
                $user->total_deposit += $deposit->amount; // Only count actual deposit amount, not bonus
                $user->save();

                // Record cashflow with received amount (includes bonus)
                $gatewayName = $deposit->bank?->name ?? $deposit->trc20Wallet?->name ?? 'USDT TRC20';
                $description = "Nạp tiền qua {$gatewayName} - Mã hóa đơn: {$deposit->invoice_code}";
                if ($deposit->bonus_amount > 0) {
                    $description .= " (Khuyến mãi: +" . number_format($deposit->bonus_amount, 0, ',', '.') . "đ)";
                }

                Cashflow::createRecord(
                    $user,
                    Cashflow::TYPE_DEPOSIT,
                    $receivedAmount,
                    $description,
                    $deposit->id,
                    'Deposit',
                    $balanceBefore // Pass balance_before explicitly
                );

                // Calculate affiliate commission if user was referred
                if ($user->referred_by_id) {
                    $this->calculateAffiliateCommission($user, $deposit);
                }

                // Không tự động nâng cấp level - để user chủ động nâng cấp
                // User có thể vào trang "Bảng giá dịch vụ" để nâng cấp level khi đủ điều kiện
                // $user->updateLevel();

                // Send Telegram notification
                try {
                    $site = Site::getCurrentSite();
                    if ($site) {
                        TelegramHelper::sendDepositNotification($deposit->fresh(), $deposit->user->fresh(), $site);
                    }
                } catch (\Exception $e) {
                    // Silent fail
                }

                // Send Zalo notification
                try {
                    $site = Site::getCurrentSite();
                    if ($site && $site->zalo_enabled) {
                        ZaloHelper::sendDepositNotification($deposit->fresh(), $deposit->user->fresh(), $site);
                    }
                } catch (\Exception $e) {
                    // Silent fail
                }

                return true;
            });
        } catch (\Exception $e) {
            \Log::error("DepositCheck Error [completeDeposit]: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Calculate affiliate commission for a deposit
     */
    private function calculateAffiliateCommission(User $user, Deposit $deposit)
    {
        $config = AffiliateConfig::getConfig();

        // Check if affiliate is enabled
        if (!$config->is_enabled) {
            return;
        }

        $referrer = $user->referrer;
        if (!$referrer) {
            return;
        }

        // Check if this is first deposit (check completed deposits count before this one)
        // Note: total_deposit is updated AFTER this deposit is completed, so we check if total_deposit equals this deposit amount
        $previousCompletedDeposits = Deposit::where('user_id', $user->id)
            ->where('status', Deposit::STATUS_COMPLETED)
            ->where('id', '<', $deposit->id)
            ->count();
        $isFirstDeposit = $previousCompletedDeposits == 0;

        $commissionAmount = 0;
        $commissionType = 'regular';

        if ($isFirstDeposit && $config->first_deposit_commission_percent > 0) {
            // First deposit commission
            $commissionAmount = (int) round($deposit->amount * ($config->first_deposit_commission_percent / 100));
            if ($config->first_deposit_max > 0 && $commissionAmount > $config->first_deposit_max) {
                $commissionAmount = $config->first_deposit_max;
            }
            $commissionType = 'first_deposit';
        } elseif (!$isFirstDeposit && $config->deposit_commission_percent > 0) {
            // Regular deposit commission
            $commissionAmount = (int) round($deposit->amount * ($config->deposit_commission_percent / 100));
        }

        if ($commissionAmount > 0) {
            // Create commission record
            AffiliateCommission::create([
                'user_id' => $referrer->id,
                'referred_user_id' => $user->id,
                'deposit_id' => $deposit->id,
                'amount' => $commissionAmount,
                'type' => $commissionType,
                'note' => $isFirstDeposit
                    ? "Hoa hồng nạp tiền lần đầu ({$config->first_deposit_commission_percent}%)"
                    : "Hoa hồng nạp tiền ({$config->deposit_commission_percent}%)",
            ]);

            // Update referrer's affiliate balance and total earned
            $referrer->affiliate_balance += $commissionAmount;
            $referrer->total_affiliate_earned += $commissionAmount;
            $referrer->save();
        }
    }
}
