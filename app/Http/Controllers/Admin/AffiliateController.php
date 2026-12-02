<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateConfig;
use App\Models\AffiliateWithdrawal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AffiliateController extends Controller
{
    /**
     * Display affiliate configuration and withdrawals
     */
    public function index(Request $request)
    {
        $config = AffiliateConfig::getConfig();
        
        // Statistics
        $totalWithdrawn = AffiliateWithdrawal::where('status', AffiliateWithdrawal::STATUS_COMPLETED)
            ->sum('amount');
        
        $withdrawnThisMonth = AffiliateWithdrawal::where('status', AffiliateWithdrawal::STATUS_COMPLETED)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('amount');
        
        $withdrawnThisWeek = AffiliateWithdrawal::where('status', AffiliateWithdrawal::STATUS_COMPLETED)
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->sum('amount');
        
        $withdrawnToday = AffiliateWithdrawal::where('status', AffiliateWithdrawal::STATUS_COMPLETED)
            ->whereDate('created_at', today())
            ->sum('amount');
        
        // Chuẩn bị giá trị phần trăm — loại bỏ .0 thừa để input hiển thị đẹp
        $depositPercent = old('deposit_commission_percent', $config->deposit_commission_percent ?? 0);
        $depositPercent = (float)$depositPercent == (int)(float)$depositPercent
            ? (int)(float)$depositPercent
            : (float)$depositPercent;

        $firstDepositPercent = old('first_deposit_commission_percent', $config->first_deposit_commission_percent ?? 0);
        $firstDepositPercent = (float)$firstDepositPercent == (int)(float)$firstDepositPercent
            ? (int)(float)$firstDepositPercent
            : (float)$firstDepositPercent;

        // Danh sách phương thức rút tiền hợp lệ
        $availableMethods = ['Vietcombank', 'MBBank', 'Techcombank', 'BIDV', 'ACB', 'TPBank', 'VCB'];

        // Phương thức đang được chọn (old input ưu tiên)
        $withdrawMethods = old('withdraw_methods', $config->withdraw_methods ?? []);

        // Tháng hiện tại (truyền sang view để tránh gọi now() trong blade)
        $currentMonth = now()->month;

        return Inertia::render('Admin/Affiliate', [
            'affiliate' => [
                'is_enabled' => (bool) $config->is_enabled,
                'deposit_commission_percent' => $depositPercent,
                'first_deposit_commission_percent' => $firstDepositPercent,
                'first_deposit_max' => (int) $config->first_deposit_max,
                'min_withdraw_amount' => (int) $config->min_withdraw_amount,
                'withdraw_methods' => array_values($withdrawMethods ?: []),
                'note' => $config->note,
            ],
            'stats' => [
                'total' => (int) $totalWithdrawn,
                'month' => (int) $withdrawnThisMonth,
                'week' => (int) $withdrawnThisWeek,
                'today' => (int) $withdrawnToday,
                'current_month' => $currentMonth,
            ],
            'availableMethods' => $availableMethods,
            'config' => [
                'updateUrl' => route('admin.affiliate.config.update'),
                'withdrawalsUrl' => route('admin.affiliate.withdrawals'),
            ],
        ]);    }

    /**
     * Update affiliate configuration
     */
    public function updateConfig(Request $request)
    {
        $validated = $request->validate([
            'is_enabled' => 'nullable|in:0,1',
            'deposit_commission_percent' => 'required|numeric|min:0|max:100',
            'first_deposit_commission_percent' => 'required|numeric|min:0|max:100',
            'first_deposit_max' => 'required|integer|min:0',
            'min_withdraw_amount' => 'required|integer|min:0',
            'withdraw_methods' => 'nullable|array',
            'withdraw_methods.*' => 'string',
            'note' => 'nullable|string|max:1000',
        ]);

        // Handle checkbox - if not present, set to false
        $validated['is_enabled'] = $request->has('is_enabled') && $request->is_enabled == '1';

        $config = AffiliateConfig::getConfig();
        $config->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật cấu hình affiliate thành công!'
            ]);
        }

        return back()->with('success', 'Cập nhật cấu hình affiliate thành công!');
    }

    /**
     * Display withdrawals list
     */
    public function withdrawals(Request $request)
    {
        $perPage = $request->get('per_page', 20);
        $userId = $request->get('user_id');
        $username = $request->get('username');
        $transactionId = $request->get('transaction_id');
        $accountNumber = $request->get('account_number');
        $reason = $request->get('reason');
        $status = $request->get('status');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $query = AffiliateWithdrawal::with('user');

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($username) {
            $query->whereHas('user', function($q) use ($username) {
                $q->where('username', 'like', "%{$username}%")
                  ->orWhere('name', 'like', "%{$username}%");
            });
        }

        if ($transactionId) {
            $query->where('transaction_id', 'like', "%{$transactionId}%");
        }

        if ($accountNumber) {
            $query->where('account_number', 'like', "%{$accountNumber}%");
        }

        if ($reason) {
            $query->where('reason', 'like', "%{$reason}%");
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $withdrawals = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $withdrawals->through(fn (AffiliateWithdrawal $item) => [
            'id'=>$item->id,'transaction_id'=>$item->transaction_id,'user_id'=>$item->user_id,
            'user'=>$item->user?['username'=>$item->user->username,'name'=>$item->user->name]:null,
            'amount'=>(int)$item->amount,'type'=>$item->type,'bank_name'=>$item->bank_name,
            'account_number'=>$item->account_number,'account_name'=>$item->account_name,
            'status'=>$item->status,'reason'=>$item->reason,'created_at'=>$item->created_at->format('d/m/Y H:i:s'),
            'update_url'=>route('admin.affiliate.withdrawals.update-status',$item->id),
        ]);
        return Inertia::render('Admin/AffiliateWithdrawals', [
            'withdrawals'=>$withdrawals,
            'filters'=>['per_page'=>(int)$perPage,'user_id'=>$userId,'username'=>$username,'transaction_id'=>$transactionId,'account_number'=>$accountNumber,'reason'=>$reason,'status'=>$status,'date_from'=>$dateFrom,'date_to'=>$dateTo],
            'config'=>['baseUrl'=>route('admin.affiliate.withdrawals'),'affiliateUrl'=>route('admin.affiliate.index')],
        ]);
    }

    /**
     * Update withdrawal status
     */
    public function updateWithdrawalStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,completed,rejected',
            'reason' => 'nullable|string|max:500',
        ]);

        $withdrawal = AffiliateWithdrawal::findOrFail($id);

        DB::transaction(function () use ($withdrawal, $validated) {
            $oldStatus = $withdrawal->status;
            $withdrawal->status = $validated['status'];
            $withdrawal->reason = $validated['reason'] ?? null;
            $withdrawal->save();

            // If status changed to completed, update user's total withdrawn
            if ($validated['status'] === AffiliateWithdrawal::STATUS_COMPLETED && $oldStatus !== AffiliateWithdrawal::STATUS_COMPLETED) {
                $user = $withdrawal->user;
                $user->total_affiliate_withdrawn += $withdrawal->amount;
                
                // If type is balance, add to user balance
                if ($withdrawal->type === 'balance') {
                    $user->balance += $withdrawal->amount;
                }
                
                $user->save();
            }

            // If status changed from completed to rejected, reverse the changes
            if ($validated['status'] === AffiliateWithdrawal::STATUS_REJECTED && $oldStatus === AffiliateWithdrawal::STATUS_COMPLETED) {
                $user = $withdrawal->user;
                $user->total_affiliate_withdrawn -= $withdrawal->amount;
                
                if ($withdrawal->type === 'balance') {
                    $user->balance -= $withdrawal->amount;
                }
                
                $user->save();
            }
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật trạng thái đơn rút tiền thành công!'
            ]);
        }

        return back()->with('success', 'Cập nhật trạng thái đơn rút tiền thành công!');
    }
}
