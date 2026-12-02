<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Deposit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepositController extends Controller
{
    /** Danh sách nạp tiền */
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->get('per_page', 20), [20, 50, 100], true)
            ? (int) $request->get('per_page', 20)
            : 20;
        $status = $request->get('status', '');
        $search = trim((string) $request->get('search', ''));

        $query = Deposit::with(['user:id,name,username,email', 'bank:id,name,code,icon,api_provider', 'cardSource:id,name', 'trc20Wallet:id,name,address'])
            ->whereNull('telco');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_code', 'like', "%{$search}%")
                    ->orWhere('invoice_content', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $deposits = $query->latest()->paginate($perPage)->withQueryString();
        $deposits->through(fn (Deposit $deposit) => [
            'id' => $deposit->id,
            'invoice_code' => $deposit->invoice_code,
            'invoice_content' => $deposit->invoice_content,
            'user' => $deposit->user ? [
                'id' => $deposit->user->id,
                'name' => $deposit->user->name,
                'username' => $deposit->user->username,
                'email' => $deposit->user->email,
            ] : null,
            'payment_method' => ($deposit->trc20Wallet || $deposit->bank?->api_provider === 'trc20') ? 'USDT TRC20' : (filled(data_get($deposit->transaction_data, 'paypal.order_id')) ? 'PayPal' : ($deposit->cardSource ? 'Binance Pay (' . $deposit->cardSource->name . ')' : ($deposit->bank?->name ?? 'N/A'))),
            'payment_icon' => $deposit->cardSource
                ? asset('landing/images/nft/wallet/binance.png')
                : ($deposit->bank?->icon ? asset(ltrim($deposit->bank->icon, '/')) : null),
            'payment_type' => ($deposit->trc20Wallet || $deposit->bank?->api_provider === 'trc20') ? 'trc20' : (filled(data_get($deposit->transaction_data, 'paypal.order_id')) ? 'paypal' : ($deposit->cardSource ? 'binance' : ($deposit->bank ? 'bank' : 'other'))),
            'amount' => (int) $deposit->amount,
            'bonus_amount' => (int) $deposit->bonus_amount,
            'bonus_percent' => $deposit->display_bonus_percent,
            'received_amount' => (int) $deposit->effective_received_amount,
            'status' => (int) $deposit->status,
            'is_expired' => $deposit->isExpired() && $deposit->isPending(),
            'created_at' => $deposit->created_at->format('d/m/Y H:i'),
            'show_url' => route('admin.deposits.show', $deposit->id),
        ]);

        $baseStats = Deposit::whereNull('telco');
        $completedAmount = (int) Deposit::whereNull('telco')
            ->where('status', Deposit::STATUS_COMPLETED)
            ->selectRaw('COALESCE(SUM(CASE WHEN received_amount > 0 THEN received_amount ELSE amount END), 0) AS total')
            ->value('total');

        return Inertia::render('Admin/Deposits', [
            'deposits' => $deposits,
            'filters' => [
                'search' => $search,
                'status' => (string) $status,
                'per_page' => $perPage,
            ],
            'stats' => [
                'total' => (clone $baseStats)->count(),
                'pending' => (clone $baseStats)->where('status', Deposit::STATUS_PENDING)->count(),
                'completed' => (clone $baseStats)->where('status', Deposit::STATUS_COMPLETED)->count(),
                'amount' => $completedAmount,
            ],
            'config' => [
                'baseUrl' => route('admin.deposits.index'),
                'cardHistoryUrl' => route('admin.deposits.cards'),
            ],
        ]);
    }
    /** Lịch sử nạp thẻ cào */
    public function cardHistory(Request $request)
    {
        $perPage = in_array((int) $request->get('per_page', 20), [20, 50, 100], true) ? (int) $request->get('per_page', 20) : 20;
        $status = $request->get('status', '');
        $search = trim((string) $request->get('search', ''));
        $trc20BankIds = Bank::where('api_provider', 'trc20')->select('id');
        $query = Deposit::with(['user:id,name,username,email', 'bank:id,name,api_provider', 'trc20Wallet:id,name'])
            ->where(fn ($q) => $q->whereIn('bank_id', $trc20BankIds)->orWhereNotNull('trc20_wallet_id'));

        if ($status !== '') $query->where('status', $status);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_code', 'like', "%{$search}%")
                    ->orWhere('invoice_content', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $deposits = $query->latest()->paginate($perPage)->withQueryString();
        $deposits->through(fn (Deposit $deposit) => [
            'id' => $deposit->id, 'invoice_code' => $deposit->invoice_code,
            'user' => $deposit->user ? ['id' => $deposit->user->id, 'name' => $deposit->user->name, 'username' => $deposit->user->username, 'email' => $deposit->user->email] : null,
            'gateway' => 'USDT TRC20', 'invoice_content' => $deposit->invoice_content,
            'transaction_id' => $deposit->transaction_id,
            'usd_amount' => (float) data_get($deposit->transaction_data, 'usd_amount', 0),
            'usd_rate' => (int) data_get($deposit->transaction_data, 'usd_rate', 0),
            'amount' => (int) $deposit->amount,
            'received_amount' => $deposit->status === Deposit::STATUS_COMPLETED ? (int) $deposit->effective_received_amount : 0,
            'status' => (int) $deposit->status, 'created_at' => $deposit->created_at->format('d/m/Y H:i'),
            'show_url' => route('admin.deposits.show', $deposit->id),
        ]);

        $base = Deposit::where(fn ($q) => $q->whereIn('bank_id', $trc20BankIds)->orWhereNotNull('trc20_wallet_id'));
        $amount = (int) Deposit::where(fn ($q) => $q->whereIn('bank_id', $trc20BankIds)->orWhereNotNull('trc20_wallet_id'))->where('status', Deposit::STATUS_COMPLETED)
            ->selectRaw('COALESCE(SUM(CASE WHEN received_amount > 0 THEN received_amount ELSE amount END), 0) AS total')->value('total');

        return Inertia::render('Admin/CardDeposits', [
            'deposits' => $deposits,
            'filters' => ['search' => $search, 'status' => (string) $status, 'per_page' => $perPage],
            'stats' => ['total' => (clone $base)->count(), 'pending' => (clone $base)->where('status', 0)->count(), 'completed' => (clone $base)->where('status', 1)->count(), 'amount' => $amount],
            'config' => ['baseUrl' => route('admin.deposits.cards'), 'depositHistoryUrl' => route('admin.deposits.index')],
        ]);
    }
    /** Cập nhật trạng thái nạp tiền (Duyệt tay) */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:1,2', // 1: Thành công, 2: Thất bại/Hủy
            'add_balance' => 'nullable|boolean',
            'received_amount' => 'nullable|numeric|min:0',
        ]);

        $deposit = Deposit::findOrFail($id);
        
        if ($deposit->status != 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Giao dịch này đã được xử lý trước đó.'
            ], 400);
        }

        $status = (int) $request->status;
        $addBalance = $request->boolean('add_balance');
        $receivedAmount = $request->input('received_amount', $deposit->received_amount ?: $deposit->amount);

        if ($status === 1) {
            $deposit->status = 1;
            $deposit->received_amount = $receivedAmount;
            $deposit->completed_at = now();
            $deposit->save();

            if ($addBalance) {
                $user = $deposit->user;
                if ($user) {
                    $oldBalance = $user->balance;
                    $user->increment('balance', $receivedAmount);
                    $user->increment('total_deposit', $deposit->amount);

                    \App\Models\Cashflow::createRecord(
                        $user,
                        \App\Models\Cashflow::TYPE_DEPOSIT,
                        $receivedAmount,
                        "Nạp thẻ {$deposit->telco} " . number_format($deposit->amount) . "đ (Admin duyệt tay)",
                        $deposit->id,
                        'Deposit',
                        $oldBalance
                    );

                    \App\Helpers\ActivityLogger::log('deposit_card_approve_manual', "Admin duyệt tay cộng tiền thẻ {$deposit->telco} " . number_format($deposit->amount) . "đ (Mã đơn: {$deposit->invoice_code})", [
                        'invoice_code' => $deposit->invoice_code,
                        'amount' => $receivedAmount
                    ], $user->id);
                }
            } else {
                \App\Helpers\ActivityLogger::log('deposit_card_approve_no_balance', "Admin duyệt thẻ không cộng tiền {$deposit->telco} " . number_format($deposit->amount) . "đ (Mã đơn: {$deposit->invoice_code})", [
                    'invoice_code' => $deposit->invoice_code
                ], $deposit->user_id);
            }
        } else {
            $deposit->status = 2;
            $deposit->save();

            \App\Helpers\ActivityLogger::log('deposit_card_cancel_manual', "Admin hủy nạp thẻ {$deposit->telco} " . number_format($deposit->amount) . "đ (Mã đơn: {$deposit->invoice_code})", [
                'invoice_code' => $deposit->invoice_code
            ], $deposit->user_id);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật trạng thái thành công!'
        ]);
    }

    /** Chi tiết giao dịch nạp tiền */
    public function show(string $id)
    {
        $deposit = Deposit::with(['user', 'bank', 'cardSource', 'trc20Wallet'])->findOrFail($id);

        $paymentType = match (true) {
            $deposit->trc20_wallet_id || $deposit->bank?->api_provider === 'trc20' => 'trc20',
            filled(data_get($deposit->transaction_data, 'paypal.order_id')) => 'paypal',
            (bool) $deposit->cardSource => 'binance',
            (bool) $deposit->telco => 'card',
            default => 'bank',
        };

        return Inertia::render('Admin/DepositDetail', [
            'deposit' => [
                'id' => $deposit->id,
                'invoice_code' => $deposit->invoice_code,
                'invoice_content' => $deposit->invoice_content,
                'status' => (int) $deposit->status,
                'amount' => (int) $deposit->amount,
                'bonus_amount' => (int) $deposit->bonus_amount,
                'bonus_percent' => $deposit->display_bonus_percent,
                'received_amount' => (int) $deposit->effective_received_amount,
                'payment_type' => $paymentType,
                'telco' => $deposit->telco,
                'serial' => $deposit->serial,
                'pin' => $deposit->pin,
                'payment_name' => match ($paymentType) {
                    'trc20' => 'USDT TRC20 Auto',
                    'paypal' => 'PayPal',
                    'binance' => 'Binance Pay',
                    'card' => strtoupper((string) $deposit->telco),
                    default => $deposit->bank?->name ?? $deposit->trc20Wallet?->name ?? 'N/A',
                },
                'account_name' => $deposit->cardSource?->name,
                'account_detail' => $deposit->cardSource?->account_name,
                'bank_account' => $deposit->bank?->account_number ?? $deposit->trc20Wallet?->address,
                'transaction_id' => $deposit->transaction_id,
                'transaction_data' => $deposit->transaction_data,
                'created_at' => $deposit->created_at->format('d/m/Y H:i:s'),
                'expires_at' => $deposit->expires_at?->format('d/m/Y H:i:s'),
                'completed_at' => $deposit->completed_at?->format('d/m/Y H:i:s'),
                'is_expired' => $deposit->isExpired() && $deposit->isPending(),
                'user' => $deposit->user ? [
                    'id' => $deposit->user->id,
                    'name' => $deposit->user->name,
                    'username' => $deposit->user->username,
                    'email' => $deposit->user->email,
                    'balance' => (float) $deposit->user->balance,
                    'total_deposit' => (float) $deposit->user->total_deposit,
                ] : null,
            ],
            'config' => [
                'backUrl' => $paymentType === 'card'
                    ? route('admin.deposits.cards')
                    : route('admin.deposits.index'),
                'updateStatusUrl' => route('admin.deposits.update-status', $deposit->id),
            ],
        ]);
    }
}
