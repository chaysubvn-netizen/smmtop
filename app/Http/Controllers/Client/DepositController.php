<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Deposit;
use App\Models\DepositConfig;
use App\Models\Currency;
use App\Models\DepositMilestone;
use App\Models\Site;
use App\Models\BlockedIp;
use App\Models\CardSource;
use App\Models\Cashflow;
use App\Models\Trc20Wallet;
use App\Models\User;
use App\Services\BinancePayService;
use App\Services\PayPalService;
use App\Services\CryptomusService;
use App\Helpers\SecurityHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DepositController extends Controller
{
    /** Cache TTL (seconds) for config, banks, milestones */
    private const DEPOSIT_INDEX_CACHE_TTL = 300;

    /** Trang nạp tiền */
    public function index(PayPalService $paypal, CryptomusService $cryptomus)
    {
        $siteId = optional(Site::getCurrentSite())->id ?? 0;
        $cacheKey = fn(string $type) => "client.deposit.index.{$type}.{$siteId}";

        $config = Cache::remember($cacheKey('config'), self::DEPOSIT_INDEX_CACHE_TTL, fn() => DepositConfig::getActive());

        if (!$config) {
            return redirect()->route('client.statistics')
                ->with('error', 'Hệ thống nạp tiền đang bảo trì. Vui lòng thử lại sau!');
        }

        $banks = Cache::remember($cacheKey('banks'), self::DEPOSIT_INDEX_CACHE_TTL, fn() => Bank::where('is_active', true)
            ->where(fn ($query) => $query->whereNull('api_provider')->orWhere('api_provider', '<>', 'trc20'))
            ->get());
        $milestones = Cache::remember($cacheKey('milestones'), self::DEPOSIT_INDEX_CACHE_TTL, fn() => DepositMilestone::where('is_active', true)->orderBy('min_amount', 'asc')->get());

        $selectedCurrency = Currency::getSelectedCurrency();
        $currencies = Currency::getActive();
        $defaultCurrency = $currencies->firstWhere('is_default', true) ?? $selectedCurrency;

        $minAmountDisplay = $config->min_amount;
        $maxAmountDisplay = $config->max_amount;
        if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
            $minAmountDisplay = $selectedCurrency->convertFromVnd($config->min_amount);
            $maxAmountDisplay = $selectedCurrency->convertFromVnd($config->max_amount);
        }

        $userDeposits = Deposit::query()
            ->select(['id', 'user_id', 'bank_id', 'card_source_id', 'trc20_wallet_id', 'invoice_code', 'invoice_content', 'amount', 'bonus_amount', 'bonus_percent', 'received_amount', 'status', 'expires_at', 'transaction_data', 'created_at'])
            ->with([
                'bank:id,name,icon,account_number,account_name,api_provider',
                'cardSource:id,name,binance_id,account_name,qr_code_url',
                'trc20Wallet:id,name,address,qr_code',
            ])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->each(function (Deposit $deposit) {
                $deposit->amount_usdt = (float) data_get($deposit->transaction_data, 'usd_amount', 0);
                $deposit->payment_method = filled(data_get($deposit->transaction_data, 'paypal.order_id')) ? 'PayPal' : null;
                $deposit->makeHidden('transaction_data');
            });

        $activeCardFees = \App\Models\CardFee::whereHas('source', function ($q) {
            $q->where('is_active', true);
        })
            ->where('is_active', true)
            ->orderBy('telco')
            ->orderBy('value')
            ->get()
            ->groupBy('telco');

        $binanceSources = CardSource::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'binance_id', 'account_name', 'qr_code_url']);

        $paypalEnabled = $paypal->isConfigured();
        $paypalMinUsd = $paypal->minUsd();
        $paypalUsdVndRate = $paypal->usdVndRate();
        // Hiển thị tab theo công tắc Admin; lỗi thiếu credential sẽ được báo khi tạo thanh toán.
        $cryptomusEnabled = (bool) (optional(Site::getCurrentSite())->cryptomus_enabled ?? false);
        if (!$cryptomusEnabled) $cryptomusEnabled = $cryptomus->isConfigured();
        $cryptomusMinUsd = $cryptomus->minUsd();
        $cryptomusUsdVndRate = $cryptomus->usdVndRate();

        return view('client.deposit.index', compact('banks', 'config', 'currencies', 'defaultCurrency', 'selectedCurrency', 'minAmountDisplay', 'maxAmountDisplay', 'milestones', 'userDeposits', 'activeCardFees', 'binanceSources', 'paypalEnabled', 'paypalMinUsd', 'paypalUsdVndRate', 'cryptomusEnabled', 'cryptomusMinUsd', 'cryptomusUsdVndRate'));
    }

    /** Xóa cache trang nạp tiền (admin gọi khi cập nhật config/banks/milestones) */
    public static function forgetDepositIndexCache(string $type, ?int $siteId = null): void
    {
        $siteId = $siteId ?? optional(Site::getCurrentSite())->id ?? 0;
        Cache::forget("client.deposit.index.{$type}.{$siteId}");
    }

    /** Tạo yêu cầu nạp tiền */
    public function store(Request $request)
    {
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            return response()->json([
                'status' => 'error',
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật')
            ], 403);
        }

        $result = SecurityHelper::checkAndRecordAttempt($request, 'deposit', auth()->id());
        if ($result['blocked']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 403);
        }

        $config = DepositConfig::getActive();

        if (!$config || !$config->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hệ thống nạp tiền đang bảo trì. Vui lòng thử lại sau!'
            ], 400);
        }

        $request->validate([
            'bank_id' => 'required|exists:banks,id',
            'amount' => 'required|integer|min:' . $config->min_amount . '|max:' . $config->max_amount,
        ], [
            'bank_id.required' => 'Vui lòng chọn ngân hàng',
            'bank_id.exists' => 'Ngân hàng không hợp lệ',
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.integer' => 'Số tiền phải là số nguyên',
            'amount.min' => 'Số tiền tối thiểu là ' . number_format($config->min_amount, 0, ',', '.') . '₫',
            'amount.max' => 'Số tiền tối đa là ' . number_format($config->max_amount, 0, ',', '.') . '₫',
        ]);

        $bank = Bank::findOrFail($request->bank_id);

        if (!$bank->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ngân hàng này đang tạm dừng. Vui lòng chọn ngân hàng khác!'
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Mã hóa đơn 7 chữ số, unique
            do {
                $invoiceCode = str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
            } while (Deposit::where('invoice_code', $invoiceCode)->exists());

            // Nội dung hóa đơn
            $invoiceContent = $config->generateInvoiceContent();

            // Tính thời gian hết hạn
            $expiresAt = now()->addMinutes($config->invoice_expire_minutes);

            // Milestone khớp để tính thưởng
            $milestone = DepositMilestone::where('is_active', true)
                ->where('min_amount', '<=', $request->amount)
                ->orderBy('min_amount', 'desc')
                ->first();

            $bonusPercent = 0;
            $bonusAmount = 0;
            $milestoneId = null;

            if ($milestone) {
                $milestoneId = $milestone->id;
                $bonusPercent = $milestone->bonus_percent;
                $bonusAmount = (int) round($request->amount * ($milestone->bonus_percent / 100));
            }

            $receivedAmount = $request->amount + $bonusAmount;
            
            $transactionData = null;

            $deposit = Deposit::create([
                'site_id' => optional(Site::getCurrentSite())->id ?? 0,
                'user_id' => auth()->id(),
                'bank_id' => $bank->id,
                'invoice_code' => $invoiceCode,
                'invoice_content' => $invoiceContent,
                'amount' => $request->amount,
                'milestone_id' => $milestoneId,
                'bonus_percent' => $bonusPercent,
                'bonus_amount' => $bonusAmount,
                'received_amount' => $receivedAmount,
                'status' => Deposit::STATUS_PENDING,
                'expires_at' => $expiresAt,
                'transaction_data' => $transactionData,
            ]);

            DB::commit();

            // Reset số lần thử khi tạo nạp thành công
            SecurityHelper::resetAttempts($request, 'deposit', auth()->id());

            return response()->json([
                'status' => 'success',
                'message' => 'Tạo hóa đơn thành công!',
                'deposit_id' => $deposit->id,
                'redirect' => route('client.deposit.show', $deposit->id)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store Binance Pay deposit invoice
     */
    public function storeBinance(Request $request)
    {
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            return response()->json([
                'status' => 'error',
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật')
            ], 403);
        }

        $result = SecurityHelper::checkAndRecordAttempt($request, 'deposit', auth()->id());
        if ($result['blocked']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 403);
        }

        $config = DepositConfig::getActive();

        if (!$config || !$config->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hệ thống nạp tiền đang bảo trì. Vui lòng thử lại sau!'
            ], 400);
        }

        $request->validate([
            'binance_id' => 'required|exists:card_sources,id',
            'amount' => 'required|numeric|min:0.01',
        ], [
            'binance_id.required' => 'Vui lòng chọn tài khoản Binance',
            'binance_id.exists' => 'Tài khoản Binance không hợp lệ',
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.numeric' => 'Số tiền phải là số hợp lệ',
            'amount.min' => 'Số tiền tối thiểu là 0.01 USD',
        ]);

        $source = CardSource::findOrFail($request->binance_id);

        if (!$source->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Nguồn nạp này đang tạm dừng. Vui lòng thử lại sau!'
            ], 400);
        }

        // Get actual exchange rate (strictly hardcoded to 25000 for Binance Pay)
        $usdRate = 25000;

        // Convert USD amount to VND
        $vndAmount = (int) round($request->amount * $usdRate);

        // Validate converted VND amount satisfies limits
        if ($vndAmount < $config->min_amount || $vndAmount > $config->max_amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Số tiền nạp quy đổi phải từ ' . number_format($config->min_amount, 0, ',', '.') . '₫ đến ' . number_format($config->max_amount, 0, ',', '.') . '₫'
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Mã hóa đơn 7 chữ số, unique
            do {
                $invoiceCode = str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
            } while (Deposit::where('invoice_code', $invoiceCode)->exists());

            // Nội dung hóa đơn - Dùng chính auth()->user()->username để đồng bộ
            $invoiceContent = auth()->user()->username;

            // Tính thời gian hết hạn
            $expiresAt = now()->addMinutes($config->invoice_expire_minutes);

            // Milestone khớp để tính thưởng
            $milestone = DepositMilestone::where('is_active', true)
                ->where('min_amount', '<=', $vndAmount)
                ->orderBy('min_amount', 'desc')
                ->first();

            $bonusPercent = 0;
            $bonusAmount = 0;
            $milestoneId = null;

            if ($milestone) {
                $milestoneId = $milestone->id;
                $bonusPercent = $milestone->bonus_percent;
                $bonusAmount = (int) round($vndAmount * ($milestone->bonus_percent / 100));
            }

            $receivedAmount = $vndAmount + $bonusAmount;

            // Tạo giao dịch nạp cho Binance
            $deposit = Deposit::create([
                'site_id' => optional(Site::getCurrentSite())->id,
                'user_id' => auth()->id(),
                'bank_id' => null,
                'card_source_id' => $source->id,
                'invoice_code' => $invoiceCode,
                'invoice_content' => $invoiceContent,
                'amount' => $vndAmount,
                'milestone_id' => $milestoneId,
                'bonus_percent' => $bonusPercent,
                'bonus_amount' => $bonusAmount,
                'received_amount' => $receivedAmount,
                'status' => Deposit::STATUS_PENDING,
                'expires_at' => $expiresAt,
                'transaction_data' => [
                    'usd_amount' => $request->amount,
                    'usd_rate' => $usdRate,
                ]
            ]);

            DB::commit();

            // Reset số lần thử khi tạo nạp thành công
            SecurityHelper::resetAttempts($request, 'deposit', auth()->id());

            return response()->json([
                'status' => 'success',
                'message' => 'Tạo hóa đơn thành công!',
                'deposit_id' => $deposit->id,
                'redirect' => route('client.deposit.show', $deposit->id),
                'deposit' => [
                    'id' => $deposit->id,
                    'amount_usdt' => (float) $request->amount,
                    'binance_id' => $source->binance_id,
                    'account_name' => $source->account_name,
                    'qr_code_url' => $source->qr_code_url ? asset($source->qr_code_url) : null,
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Show deposit invoice
     */
    public function show($id)
    {
        $deposit = Deposit::with(['bank', 'cardSource', 'trc20Wallet'])
            ->whereKey($id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $selectedCurrency = session('selected_currency_id')
            ? Currency::find(session('selected_currency_id'))
            : null;
        $selectedCurrency ??= Currency::getDefault();
        $rawReceived = $deposit->received_amount > 0 ? $deposit->received_amount : $deposit->amount;
        $convert = fn (int|float $amount) => $selectedCurrency && $selectedCurrency->code !== 'VND'
            ? $selectedCurrency->convertFromVnd($amount)
            : $amount;
        $trc20Address = $deposit->bank?->api_provider === 'trc20'
            ? $deposit->bank->account_number
            : $deposit->trc20Wallet?->address;
        $paymentMethod = match (true) {
            $deposit->trc20_wallet_id || $deposit->bank?->api_provider === 'trc20' => 'USDT TRC20',
            filled(data_get($deposit->transaction_data, 'paypal.order_id')) => 'PayPal',
            $deposit->cardSource !== null => 'Binance Pay',
            $deposit->telco !== null => strtoupper((string) $deposit->telco),
            default => $deposit->bank?->name ?? 'Bank transfer',
        };
        $qrUrl = $trc20Address
            ? 'https://api.qrserver.com/v1/create-qr-code/?data=' . rawurlencode($trc20Address) . '&size=300x300'
            : ($deposit->bank
                ? $deposit->bank->getQRCodeUrl($deposit->amount, $deposit->invoice_content)
                : ($deposit->cardSource?->qr_code_url ? asset($deposit->cardSource->qr_code_url) : null));

        $depositBank = $deposit->bank ? [
            'name' => $deposit->bank->name,
            'icon' => $deposit->bank->icon ? asset($deposit->bank->icon) : null,
            'account_name' => $deposit->bank->account_name,
            'account_number' => $deposit->bank->account_number,
            'api_provider' => $deposit->bank->api_provider,
            'amount_usdt' => $deposit->bank->api_provider === 'trc20' ? (float) data_get($deposit->transaction_data, 'usd_amount', 0) : null,
        ] : ($deposit->trc20Wallet ? [
            'name' => $deposit->trc20Wallet->name,
            'icon' => null,
            'account_name' => $deposit->trc20Wallet->name,
            'account_number' => $deposit->trc20Wallet->address,
            'api_provider' => 'trc20',
            'amount_usdt' => (float) data_get($deposit->transaction_data, 'usd_amount', 0),
        ] : null);

        return Inertia::render('Client/DepositDetail', [
            'deposit' => [
                'id' => $deposit->id,
                'invoice_code' => $deposit->invoice_code,
                'invoice_content' => $deposit->invoice_content,
                'amount' => $deposit->amount,
                'amount_display' => $convert($deposit->amount),
                'bonus_amount' => $deposit->bonus_amount,
                'bonus_amount_display' => $convert($deposit->bonus_amount),
                'received_amount' => $rawReceived,
                'received_amount_display' => $convert($rawReceived),
                'bonus_percent' => (float) $deposit->bonus_percent,
                'status' => $deposit->status,
                'status_text' => $deposit->status_text,
                'is_expired' => $deposit->isExpired(),
                'expires_at' => $deposit->expires_at?->toIso8601String(),
                'created_at' => $deposit->created_at?->toIso8601String(),
                'completed_at' => $deposit->completed_at?->toIso8601String(),
                'transaction_id' => $deposit->transaction_id,
                'telco' => $deposit->telco,
                'payment_method' => $paymentMethod,
                'bank' => $depositBank,
                'binance' => $deposit->cardSource ? [
                    'name' => $deposit->cardSource->name,
                    'binance_id' => $deposit->cardSource->binance_id,
                    'account_name' => $deposit->cardSource->account_name,
                    'amount_usdt' => (float) data_get($deposit->transaction_data, 'usd_amount', 0),
                ] : null,
                'qr_url' => $qrUrl,
            ],
            'currency' => $selectedCurrency ? [
                'code' => $selectedCurrency->code,
                'symbol_left' => $selectedCurrency->symbol_left,
                'symbol_right' => $selectedCurrency->symbol_right,
                'decimal_places' => $selectedCurrency->code === 'VND' ? 0 : max(4, $selectedCurrency->decimal_places),
            ] : null,
        ]);
    }

    /** Xuất hóa đơn nạp tiền dạng trang in/lưu PDF. */
    public function invoice($id)
    {
        $deposit = Deposit::with(['user', 'bank', 'cardSource', 'trc20Wallet'])
            ->whereKey($id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $site = Site::withoutGlobalScopes()->find($deposit->site_id) ?: Site::getCurrentSite();

        return view('client.deposit.invoice', compact('deposit', 'site'));
    }
    /**
     * Cancel deposit invoice
     */
    public function cancel($id)
    {
        $deposit = Deposit::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($deposit->status != Deposit::STATUS_PENDING) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chỉ có thể hủy hóa đơn đang chờ xử lý'
            ], 400);
        }

        if ($deposit->isExpired()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hóa đơn đã hết hạn, không thể hủy'
            ], 400);
        }

        $deposit->status = Deposit::STATUS_CANCELLED;
        $deposit->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Hóa đơn đã được hủy thành công'
        ]);
    }

    /**
     * Check deposit status (AJAX)
     */
    public function checkStatus($id)
    {
        $deposit = Deposit::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $isExpired = $deposit->isExpired();

        return response()->json([
            'status' => $deposit->status,
            'is_expired' => $isExpired,
            'expires_at' => $deposit->expires_at ? $deposit->expires_at->toIso8601String() : null,
            'status_text' => $deposit->status_text
        ]);
    }
    /**
     * Đồng bộ nạp Binance Pay API auto
     */
    public function verifyBinance(Request $request, int $id, BinancePayService $binance)
    {
        $validated = $request->validate(['transaction_id' => ['required', 'string', 'min:6', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/']]);
        $transactionId = trim($validated['transaction_id']);
        $deposit = Deposit::with('cardSource')->whereKey($id)->where('user_id', auth()->id())->firstOrFail();
        if ($deposit->status === Deposit::STATUS_COMPLETED) return response()->json(['status' => 'success', 'message' => 'Giao dịch đã được xác minh.']);
        if ($deposit->status !== Deposit::STATUS_PENDING || $deposit->isExpired() || !$deposit->cardSource) return response()->json(['status' => 'error', 'message' => 'Hóa đơn không còn hiệu lực.'], 422);
        if (Deposit::withoutGlobalScopes()->where('transaction_id', $transactionId)->exists()) return response()->json(['status' => 'error', 'message' => 'Order ID đã được sử dụng.'], 409);

        $start = $deposit->created_at->copy()->subMinutes(5)->getTimestampMs();
        $end = now()->addMinute()->getTimestampMs();
        try { $transaction = $binance->findIncomingTransaction($deposit->cardSource, $transactionId, $start, $end); }
        catch (\RuntimeException $e) { report($e); return response()->json(['status' => 'error', 'message' => $e->getMessage()], 502); }
        if (!$transaction) return response()->json(['status' => 'error', 'message' => 'Không tìm thấy Order ID. Hãy chờ vài giây rồi thử lại.'], 422);

        $apiTransactionId = trim((string) ($transaction['transactionId'] ?? ''));
        $transactionIds = array_values(array_unique([
            ...$binance->transactionIdAliases($transactionId),
            ...$binance->transactionIdAliases($apiTransactionId),
        ]));
        if (Deposit::withoutGlobalScopes()->whereIn('transaction_id', $transactionIds)->exists()) return response()->json(['status' => 'error', 'message' => 'Order ID đã được sử dụng.'], 409);

        $expectedUsdt = (float) data_get($deposit->transaction_data, 'usd_amount', 0);
        $actualAmount = (float) ($transaction['amount'] ?? 0);
        $currency = strtoupper((string) ($transaction['currency'] ?? ''));
        $receiverId = (string) data_get($transaction, 'receiverInfo.binanceId', '');
        $configuredReceiver = trim((string) $deposit->cardSource->binance_id);
        $transactionTime = (int) ($transaction['transactionTime'] ?? 0);
        if ($actualAmount <= 0 || $currency !== 'USDT' || abs($actualAmount - $expectedUsdt) > 0.00000001) return response()->json(['status' => 'error', 'message' => 'Số tiền hoặc loại coin không khớp hóa đơn.'], 422);
        if ($configuredReceiver !== '' && $receiverId !== '' && !hash_equals($configuredReceiver, $receiverId)) return response()->json(['status' => 'error', 'message' => 'Giao dịch không gửi tới Binance ID đã chỉ định.'], 422);
        if ($transactionTime < $start || $transactionTime > $end) return response()->json(['status' => 'error', 'message' => 'Thời gian giao dịch không thuộc hóa đơn này.'], 422);

        try {
            DB::transaction(function () use ($deposit, $transaction, $transactionId, $apiTransactionId, $transactionIds) {
                $lockedDeposit = Deposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();
                if ($lockedDeposit->status !== Deposit::STATUS_PENDING) return;
                if (Deposit::withoutGlobalScopes()->whereIn('transaction_id', $transactionIds)->lockForUpdate()->exists()) throw new \RuntimeException('Order ID đã được sử dụng.');
                $user = User::whereKey($lockedDeposit->user_id)->lockForUpdate()->firstOrFail();
                $balanceBefore = (int) $user->balance;
                $credit = $lockedDeposit->received_amount > 0 ? $lockedDeposit->received_amount : $lockedDeposit->amount;
                $lockedDeposit->update(['status' => Deposit::STATUS_COMPLETED, 'transaction_id' => $apiTransactionId !== '' ? $apiTransactionId : $transactionId, 'transaction_data' => array_merge($lockedDeposit->transaction_data ?? [], ['binance' => $transaction]), 'completed_at' => now()]);
                $user->balance = $balanceBefore + $credit;
                $user->total_deposit = (int) $user->total_deposit + (int) $lockedDeposit->amount;
                $user->save();
                Cashflow::createRecord($user, Cashflow::TYPE_DEPOSIT, $credit, 'Nạp tiền qua Binance Pay - Order ID: '.$transactionId, $lockedDeposit->id, 'Deposit', $balanceBefore);
            }, 3);
        } catch (\RuntimeException $e) { return response()->json(['status' => 'error', 'message' => $e->getMessage()], 409); }
        return response()->json(['status' => 'success', 'message' => 'Xác minh thành công. Số dư đã được cộng.', 'redirect' => route('client.deposit.index')]);
    }
    /** Create a PayPal Checkout order for a USD deposit. */
    public function storePayPal(Request $request, PayPalService $paypal)
    {
        $blocked = BlockedIp::isBlocked(BlockedIp::getClientIp($request));
        if ($blocked) return response()->json(['status' => 'error', 'message' => 'IP is blocked.'], 403);

        $attempt = SecurityHelper::checkAndRecordAttempt($request, 'deposit', auth()->id());
        if ($attempt['blocked']) return response()->json(['status' => 'error', 'message' => $attempt['message']], 403);
        if (!$paypal->isConfigured()) return response()->json(['status' => 'error', 'message' => 'PayPal Client ID and Client Secret are not configured.'], 503);

        $config = DepositConfig::getActive();
        if (!$config || !$config->is_active) return response()->json(['status' => 'error', 'message' => 'Deposits are temporarily unavailable.'], 400);

        $minUsd = $paypal->minUsd();
        $request->validate(['amount' => ['required', 'numeric', 'min:'.$minUsd, 'decimal:0,2']], [
            'amount.min' => 'The minimum PayPal deposit is $'.number_format($minUsd, 2, '.', ','),
            'amount.decimal' => 'PayPal amount must have no more than 2 decimal places.',
        ]);

        $usdAmount = number_format((float) $request->input('amount'), 2, '.', '');
        $rate = $paypal->usdVndRate();
        $vndAmount = (int) round((float) $usdAmount * $rate);
        if ($vndAmount < $config->min_amount || $vndAmount > $config->max_amount) {
            return response()->json(['status' => 'error', 'message' => 'Converted amount is outside the configured deposit limits.'], 422);
        }

        do {
            $invoiceCode = str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT);
        } while (Deposit::where('invoice_code', $invoiceCode)->exists());

        $milestone = DepositMilestone::where('is_active', true)->where('min_amount', '<=', $vndAmount)->orderByDesc('min_amount')->first();
        $bonusPercent = (float) ($milestone?->bonus_percent ?? 0);
        $bonusAmount = (int) round($vndAmount * $bonusPercent / 100);
        $deposit = Deposit::create([
            'site_id' => optional(Site::getCurrentSite())->id ?? 0,
            'user_id' => auth()->id(),
            'invoice_code' => $invoiceCode,
            'invoice_content' => 'PayPal '.$invoiceCode,
            'amount' => $vndAmount,
            'milestone_id' => $milestone?->id,
            'bonus_percent' => $bonusPercent,
            'bonus_amount' => $bonusAmount,
            'received_amount' => $vndAmount + $bonusAmount,
            'status' => Deposit::STATUS_PENDING,
            'expires_at' => now()->addHours(3),
            'transaction_data' => ['paypal' => ['amount_usd' => $usdAmount, 'usd_rate' => $rate]],
        ]);

        try {
            $order = $paypal->createOrder($usdAmount, $invoiceCode, (int) $deposit->id, route('client.deposit.paypal.return'), route('client.deposit.paypal.cancel'));
            $transactionData = $deposit->transaction_data ?? [];
            $transactionData['paypal']['order_id'] = $order['id'];
            $deposit->update(['transaction_data' => $transactionData]);
        } catch (\Throwable $e) {
            report($e);
            $deposit->update(['status' => Deposit::STATUS_CANCELLED]);
            return response()->json(['status' => 'error', 'message' => $e instanceof \RuntimeException ? $e->getMessage() : 'Unable to create the PayPal payment.'], 502);
        }

        SecurityHelper::resetAttempts($request, 'deposit', auth()->id());
        return response()->json(['status' => 'success', 'approval_url' => $order['approval_url']]);
    }

    /** Capture the approved order and credit only its matching invoice. */
    public function payPalReturn(Request $request, PayPalService $paypal)
    {
        $orderId = trim((string) $request->query('token', ''));
        if ($orderId === '' || strlen($orderId) > 64) return redirect()->route('client.deposit.index')->with('error', 'Missing PayPal order ID.');

        $deposit = Deposit::where('user_id', auth()->id())->where('transaction_data->paypal->order_id', $orderId)->firstOrFail();
        if ($deposit->status === Deposit::STATUS_COMPLETED) return redirect()->route('client.deposit.show', $deposit->id)->with('success', 'PayPal payment confirmed.');
        if ($deposit->status !== Deposit::STATUS_PENDING) return redirect()->route('client.deposit.show', $deposit->id)->with('error', 'This PayPal invoice is no longer pending.');

        try {
            $order = $paypal->captureOrder($orderId);
            $purchase = data_get($order, 'purchase_units.0', []);
            $capture = data_get($purchase, 'payments.captures.0', []);
            $expectedUsd = number_format((float) data_get($deposit->transaction_data, 'paypal.amount_usd', 0), 2, '.', '');
            $actualUsd = number_format((float) data_get($capture, 'amount.value', 0), 2, '.', '');
            $captureId = trim((string) ($capture['id'] ?? ''));
            if (($order['id'] ?? null) !== $orderId || ($order['status'] ?? null) !== 'COMPLETED'
                || ($capture['status'] ?? null) !== 'COMPLETED' || strtoupper((string) data_get($capture, 'amount.currency_code')) !== 'USD'
                || $actualUsd !== $expectedUsd || $captureId === '') {
                report(new \RuntimeException('PayPal capture did not match deposit #'.$deposit->id));
                return redirect()->route('client.deposit.show', $deposit->id)->with('error', 'PayPal has not confirmed the full payment for this invoice.');
            }

            $customId = (string) data_get($purchase, 'custom_id', '');
            $paypalInvoice = (string) data_get($purchase, 'invoice_id', '');
            if (($customId !== '' && $customId !== (string) $deposit->id) || ($paypalInvoice !== '' && $paypalInvoice !== (string) $deposit->invoice_code)) {
                report(new \RuntimeException('PayPal order metadata mismatch for deposit #'.$deposit->id));
                return redirect()->route('client.deposit.show', $deposit->id)->with('error', 'PayPal payment does not match this invoice.');
            }

            DB::transaction(function () use ($deposit, $order, $capture, $captureId) {
                $locked = Deposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();
                if ($locked->status === Deposit::STATUS_COMPLETED) return;
                if ($locked->status !== Deposit::STATUS_PENDING) throw new \RuntimeException('Invoice is no longer pending.');
                if (Deposit::withoutGlobalScopes()->where('transaction_id', $captureId)->where('id', '<>', $locked->id)->exists()) {
                    throw new \RuntimeException('PayPal capture ID has already been used.');
                }
                $user = User::whereKey($locked->user_id)->lockForUpdate()->firstOrFail();
                $balanceBefore = (int) $user->balance;
                $credit = $locked->received_amount > 0 ? (int) $locked->received_amount : (int) $locked->amount;
                $data = $locked->transaction_data ?? [];
                $data['paypal']['capture'] = $capture;
                $data['paypal']['order_status'] = $order['status'];
                $locked->update(['status' => Deposit::STATUS_COMPLETED, 'transaction_id' => $captureId, 'transaction_data' => $data, 'completed_at' => now()]);
                $user->balance = $balanceBefore + $credit;
                $user->total_deposit = (int) $user->total_deposit + (int) $locked->amount;
                $user->save();
                Cashflow::createRecord($user, Cashflow::TYPE_DEPOSIT, $credit, 'PayPal deposit - Capture ID: '.$captureId, $locked->id, 'Deposit', $balanceBefore);
            }, 3);

            $site = Site::getCurrentSite();
            $fresh = $deposit->fresh();
            $user = User::find($deposit->user_id);
            if ($site && $user) {
                try { \App\Helpers\TelegramHelper::sendDepositNotification($fresh, $user, $site); } catch (\Throwable $e) { report($e); }
                try { \App\Helpers\ZaloHelper::sendDepositNotification($fresh, $user, $site); } catch (\Throwable $e) { report($e); }
            }
            return redirect()->route('client.deposit.show', $deposit->id)->with('success', 'PayPal payment completed and balance credited.');
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('client.deposit.show', $deposit->id)->with('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Could not confirm the PayPal payment. Please retry or contact support.');
        }
    }

    public function payPalCancel(Request $request)
    {
        $orderId = trim((string) $request->query('token', ''));
        if ($orderId !== '') {
            Deposit::where('user_id', auth()->id())->where('status', Deposit::STATUS_PENDING)
                ->where('transaction_data->paypal->order_id', $orderId)->update(['status' => Deposit::STATUS_CANCELLED]);
        }
        return redirect()->route('client.deposit.index')->with('warning', 'PayPal checkout was cancelled.');
    }

    public function storeCryptomus(Request $request, CryptomusService $cryptomus)
    {
        if (!$cryptomus->isConfigured()) return response()->json(['status' => 'error', 'message' => 'Cryptomus chưa được cấu hình.'], 503);
        $config = DepositConfig::getActive();
        $minUsd = $cryptomus->minUsd();
        $request->validate(['amount' => ['required', 'numeric', 'min:'.$minUsd, 'decimal:0,2']]);
        $usd = number_format((float) $request->amount, 2, '.', '');
        $vnd = (int) round((float) $usd * $cryptomus->usdVndRate());
        if (!$config || !$config->is_active || $vnd < $config->min_amount || $vnd > $config->max_amount) return response()->json(['status' => 'error', 'message' => 'Số tiền không nằm trong giới hạn nạp.'], 422);
        do { $code = (string) random_int(1000000, 9999999); } while (Deposit::where('invoice_code', $code)->exists());
        $milestone = DepositMilestone::where('is_active', true)->where('min_amount', '<=', $vnd)->orderByDesc('min_amount')->first();
        $bonus = (int) round($vnd * (float) ($milestone?->bonus_percent ?? 0) / 100);
        $deposit = Deposit::create(['site_id' => optional(Site::getCurrentSite())->id ?? 0, 'user_id' => auth()->id(), 'invoice_code' => $code, 'invoice_content' => 'Cryptomus '.$code, 'amount' => $vnd, 'milestone_id' => $milestone?->id, 'bonus_percent' => $milestone?->bonus_percent ?? 0, 'bonus_amount' => $bonus, 'received_amount' => $vnd + $bonus, 'status' => Deposit::STATUS_PENDING, 'expires_at' => now()->addHours(3), 'transaction_data' => ['cryptomus' => ['amount_usd' => $usd, 'usd_rate' => $cryptomus->usdVndRate()]]]);
        try {
            $payment = $cryptomus->createPayment($usd, (string) $deposit->id, route('client.deposit.index'), route('webhook.cryptomus'));
            $data = $deposit->transaction_data ?? []; $data['cryptomus']['uuid'] = $payment['uuid'] ?? null; $data['cryptomus']['url'] = $payment['url'] ?? null; $deposit->update(['transaction_data' => $data]);
            return response()->json(['status' => 'success', 'payment_url' => $payment['url'], 'redirect' => $payment['url']]);
        } catch (\Throwable $e) { $deposit->update(['status' => Deposit::STATUS_CANCELLED]); report($e); return response()->json(['status' => 'error', 'message' => $e->getMessage()], 502); }
    }

    public function cryptomusWebhook(Request $request, CryptomusService $cryptomus)
    {
        $payload = $request->all();
        if (!$cryptomus->validWebhook($payload, $request->getContent())) return response()->json(['message' => 'Invalid signature'], 401);
        if (($payload['status'] ?? '') !== 'paid') return response()->json(['status' => 'ignored']);
        $deposit = Deposit::whereKey((int) ($payload['order_id'] ?? 0))->first();
        if (!$deposit) return response()->json(['message' => 'Deposit not found'], 404);
        DB::transaction(function () use ($deposit, $payload) {
            $locked = Deposit::whereKey($deposit->id)->lockForUpdate()->first(); if (!$locked || $locked->status === Deposit::STATUS_COMPLETED) return;
            $user = User::whereKey($locked->user_id)->lockForUpdate()->firstOrFail(); $credit = (int) ($locked->received_amount ?: $locked->amount); $before = (int) $user->balance;
            $locked->update(['status' => Deposit::STATUS_COMPLETED, 'transaction_id' => (string) ($payload['uuid'] ?? $payload['order_id']), 'transaction_data' => array_merge($locked->transaction_data ?? [], ['cryptomus_webhook' => $payload]), 'completed_at' => now()]);
            $user->balance = $before + $credit; $user->total_deposit = (int) $user->total_deposit + (int) $locked->amount; $user->save(); Cashflow::createRecord($user, Cashflow::TYPE_DEPOSIT, $credit, 'Cryptomus deposit', $locked->id, 'Deposit', $before);
        });
        return response()->json(['status' => 'success']);
    }

    public function storeCard(Request $request)
    {
        $source = CardSource::where('is_active', true)->first();
        if (!$source) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chưa có nguồn Binance Pay nào được cấu hình. Vui lòng liên hệ quản trị viên.'
            ], 500);
        }

        $apiUrl = config('services.binance_pay.history_url') ?? env('BINANCE_PAY_HISTORY_URL', 'https://thueapibank.vn/historyapibinancev2/token');
        $requestBuilder = Http::timeout(15);
        if ($source->api_token) {
            $requestBuilder = $requestBuilder->withHeaders([
                'Authorization' => 'Bearer ' . $source->api_token,
            ]);
        }

        try {
            $response = $requestBuilder->get($apiUrl);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không lấy được dữ liệu từ API Binance Pay. ' . $e->getMessage()
            ], 500);
        }

        if (!$response->successful()) {
            return response()->json([
                'status' => 'error',
                'message' => 'API Binance Pay trả về lỗi: ' . $response->status(),
            ], 500);
        }

        $resData = $response->json();
        if (!is_array($resData) || ($resData['status'] ?? '') !== 'success' || !isset($resData['transactions']) || !is_array($resData['transactions'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dữ liệu trả về không hợp lệ từ Binance Pay API.',
            ], 500);
        }

        $siteId = optional(Site::getCurrentSite())->id;
        $created = 0;
        $skipped = 0;

        foreach ($resData['transactions'] as $transaction) {
            $transactionId = trim($transaction['transactionID'] ?? '');
            $amount = intval($transaction['amount'] ?? 0);
            $description = trim($transaction['description'] ?? '');
            $type = strtoupper(trim($transaction['type'] ?? ''));
            $transactionDate = trim($transaction['transactionDate'] ?? '');

            if ($type !== 'IN' || $amount <= 0 || !$transactionId) {
                $skipped++;
                continue;
            }

            if (Deposit::where('transaction_id', $transactionId)->exists()) {
                $skipped++;
                continue;
            }

            $createdAt = null;
            if ($transactionDate) {
                try {
                    $createdAt = Carbon::createFromFormat('d/m/Y H:i:s', $transactionDate, config('app.timezone'));
                } catch (\Exception $e) {
                    $createdAt = null;
                }
            }

            // Tìm hóa đơn Pending của người dùng này với đúng số tiền
            $pendingDeposit = Deposit::where('user_id', auth()->id())
                ->where('status', Deposit::STATUS_PENDING)
                ->where('amount', $amount)
                ->whereNotNull('card_source_id') // Phải là Binance Pay
                ->orderBy('created_at', 'desc')
                ->first();

            if ($pendingDeposit) {
                // Cập nhật hóa đơn Pending
                $pendingDeposit->update([
                    'status' => Deposit::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'transaction_id' => $transactionId,
                    'transaction_data' => $transaction,
                ]);
                
                if ($createdAt) {
                    $pendingDeposit->created_at = $createdAt;
                    $pendingDeposit->save();
                }
            } else {
                // Nếu không có hóa đơn Pending thì tự tạo mới
                $deposit = Deposit::create([
                    'site_id' => $siteId,
                    'user_id' => auth()->id(),
                    'bank_id' => null,
                    'invoice_code' => $transactionId,
                    'invoice_content' => 'Binance Pay Auto: ' . ($description ?: $transactionId),
                    'amount' => $amount,
                    'received_amount' => $amount,
                    'status' => Deposit::STATUS_COMPLETED,
                    'expires_at' => now()->addDays(1),
                    'completed_at' => now(),
                    'transaction_id' => $transactionId,
                    'transaction_data' => $transaction,
                    'card_source_id' => $source->id,
                    'fee_percent' => 0,
                ]);

                if ($createdAt) {
                    $deposit->created_at = $createdAt;
                    $deposit->save();
                }
            }

            $created++;
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Đã đồng bộ ' . $created . ' giao dịch Binance C2C. Bỏ qua ' . $skipped . ' giao dịch.',
            'created' => $created,
            'skipped' => $skipped,
        ]);
    }

    /** Create a USDT TRC20 invoice matched by the TronGrid deposit scanner. */
    public function storeTrc20(Request $request)
    {
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            return response()->json([
                'status' => 'error',
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật')
            ], 403);
        }

        $result = SecurityHelper::checkAndRecordAttempt($request, 'deposit', auth()->id());
        if ($result['blocked']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message']
            ], 403);
        }

        $config = DepositConfig::getActive();

        if (!$config || !$config->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hệ thống nạp tiền đang bảo trì. Vui lòng thử lại sau!'
            ], 400);
        }

        $wallet = Trc20Wallet::where('is_active', true)->orderBy('id')->first();
        $bank = null;
        if (!$wallet) {
            $bank = Bank::where('is_active', true)
            ->where('api_provider', 'trc20')
            ->whereNotNull('account_number')
            ->where('account_number', '<>', '')
            ->first();
        }

        if (!$wallet && !$bank) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chưa cấu hình ví nhận USDT TRC20. Vui lòng liên hệ quản trị viên.'
            ], 400);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01|decimal:0,2',
        ], [
            'amount.required' => 'Vui lòng nhập số tiền',
            'amount.numeric' => 'Số tiền phải là số hợp lệ',
            'amount.min' => 'Số tiền tối thiểu là 0.01 USDT',
        ]);

        $usdRate = 25000;
        $baseUsdt = round((float) $request->amount, 2);

        // Validate converted VND amount satisfies limits
        $baseVndAmount = (int) round($baseUsdt * $usdRate);
        if ($baseVndAmount < $config->min_amount || $baseVndAmount > $config->max_amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Số tiền nạp quy đổi phải từ ' . number_format($config->min_amount, 0, ',', '.') . '₫ đến ' . number_format($config->max_amount, 0, ',', '.') . '₫'
            ], 400);
        }

        try {
            DB::beginTransaction();

            // Serialize invoice amount allocation for the selected receiving wallet.
            if ($wallet) {
                $wallet = Trc20Wallet::whereKey($wallet->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
            } else {
                $bank = Bank::whereKey($bank->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
            }

            // Give each invoice a distinct six-decimal amount so the scanner can match
            // simultaneous invoices for the same whole-USDT amount safely.
            $pendingQuery = Deposit::where($wallet ? 'trc20_wallet_id' : 'bank_id', $wallet?->id ?? $bank->id)
                ->where('status', Deposit::STATUS_PENDING)
                ->where('expires_at', '>', now());
            $pendingAmounts = $pendingQuery->get()
                ->map(fn (Deposit $deposit) => number_format((float) data_get($deposit->transaction_data, 'usd_amount', 0), 6, '.', ''))
                ->all();
            do {
                $usdAmount = round($baseUsdt + random_int(1, 999) / 1000000, 6);
                $amountKey = number_format($usdAmount, 6, '.', '');
            } while (in_array($amountKey, $pendingAmounts, true));

            $vndAmount = (int) round($usdAmount * $usdRate);
            if ($vndAmount < $config->min_amount || $vndAmount > $config->max_amount) {
                DB::rollBack();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số tiền sau khi cộng phần lẻ để phân biệt hóa đơn nằm ngoài giới hạn nạp.'
                ], 400);
            }

            // Mã hóa đơn 7 chữ số, unique
            do {
                $invoiceCode = str_pad(rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
            } while (Deposit::where('invoice_code', $invoiceCode)->exists());

            // Nội dung hóa đơn - ghi rõ USDT Auto
            $invoiceContent = 'USDT TRC20 ' . $invoiceCode;

            // Tính thời gian hết hạn
            $expiresAt = now()->addMinutes($config->invoice_expire_minutes);

            // Milestone khớp để tính thưởng
            $milestone = DepositMilestone::where('is_active', true)
                ->where('min_amount', '<=', $vndAmount)
                ->orderBy('min_amount', 'desc')
                ->first();

            $bonusPercent = 0;
            $bonusAmount = 0;
            $milestoneId = null;

            if ($milestone) {
                $milestoneId = $milestone->id;
                $bonusPercent = $milestone->bonus_percent;
                $bonusAmount = (int) round($vndAmount * ($milestone->bonus_percent / 100));
            }

            $receivedAmount = $vndAmount + $bonusAmount;

            // Create an invoice attached to the active TronGrid bank wallet.
            $deposit = Deposit::create([
                'site_id' => optional(Site::getCurrentSite())->id,
                'user_id' => auth()->id(),
                'bank_id' => $bank?->id,
                'card_source_id' => null,
                'trc20_wallet_id' => $wallet?->id,
                'telco' => null,
                'invoice_code' => $invoiceCode,
                'invoice_content' => $invoiceContent,
                'amount' => $vndAmount,
                'milestone_id' => $milestoneId,
                'bonus_percent' => $bonusPercent,
                'bonus_amount' => $bonusAmount,
                'received_amount' => $receivedAmount,
                'status' => Deposit::STATUS_PENDING,
                'expires_at' => $expiresAt,
                'transaction_data' => [
                    'usd_amount' => $usdAmount,
                    'usd_rate' => $usdRate,
                ]
            ]);

            DB::commit();
            SecurityHelper::resetAttempts($request, 'deposit', auth()->id());

            return response()->json([
                'status' => 'success',
                'message' => 'Tạo hóa đơn USDT TRC20 thành công!',
                'redirect' => route('client.deposit.show', $deposit->id),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
            ], 500);
        }
    }
}
