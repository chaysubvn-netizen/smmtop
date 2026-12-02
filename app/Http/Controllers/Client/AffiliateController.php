<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Models\AffiliateConfig;
use App\Models\AffiliateCommission;
use App\Models\AffiliateWithdrawal;
use App\Models\Currency;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AffiliateController extends Controller
{
    /** Trang affiliate */
    public function index(Request $request)
    {
        $user = Auth::user();
        $user->generateReferralCode();
        
        $config = AffiliateConfig::getConfig();
        $selectedCurrency = Currency::getSelectedCurrency() ?? Currency::getDefault();
        
        // Thống kê
        $referralsCount = $user->referrals()->count();
        $totalEarned = $user->total_affiliate_earned ?? 0;
        $totalWithdrawn = $user->total_affiliate_withdrawn ?? 0;
        $affiliateBalance = $user->affiliate_balance ?? 0;
        $clicks = $user->affiliate_clicks ?? 0;
        
        // % hoa hồng (hiển thị first_deposit_commission_percent)
        $commissionPercent = (float)($config->first_deposit_commission_percent ?? 0);

        $fmtPct = fn($v) => rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') ?: '0';
        $percentDisplay          = $fmtPct($commissionPercent);
        $firstPercentDisplay     = $fmtPct($config->first_deposit_commission_percent ?? 0);
        $regularPercentDisplay   = $fmtPct($config->deposit_commission_percent ?? 0);
        $firstDepositMaxFormatted = number_format($config->first_deposit_max ?? 0, 0, ',', '.');
        
        // Quy đổi sang tiền tệ đang chọn
        $totalEarnedDisplay = $totalEarned;
        $totalWithdrawnDisplay = $totalWithdrawn;
        $affiliateBalanceDisplay = $affiliateBalance;
        if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
            $totalEarnedDisplay = $selectedCurrency->convertFromVnd($totalEarned);
            $totalWithdrawnDisplay = $selectedCurrency->convertFromVnd($totalWithdrawn);
            $affiliateBalanceDisplay = $selectedCurrency->convertFromVnd($affiliateBalance);
        }
        
        // Danh sách người giới thiệu kèm thống kê hoa hồng
        $referrals = $user->referrals()
            ->select('users.*')
            ->selectRaw('(SELECT COALESCE(SUM(amount), 0) FROM affiliate_commissions WHERE user_id = ? AND referred_user_id = users.id) as total_commission', [$user->id])
            ->selectRaw('(SELECT COUNT(*) FROM affiliate_commissions WHERE user_id = ? AND referred_user_id = users.id) as commission_count', [$user->id])
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Lịch sử hoa hồng
        $perPage = $request->get('per_page', 20);
        $member = $request->get('member');
        
        $commissionsQuery = AffiliateCommission::where('user_id', $user->id)
            ->with('referredUser');
        
        if ($member) {
            $commissionsQuery->whereHas('referredUser', function($q) use ($member) {
                $q->where('username', 'like', "%{$member}%")
                  ->orWhere('name', 'like', "%{$member}%");
            });
        }
        
        $commissions = $commissionsQuery->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();
        
        // Lịch sử rút tiền
        $withdrawals = AffiliateWithdrawal::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        // Dữ liệu biểu đồ: người giới thiệu theo tháng (12 tháng)
        $referralsChartData = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = $user->referrals()
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $referralsChartData[] = [
                'month' => $date->format('M Y'),
                'count' => $count
            ];
        }
        
        // Dữ liệu biểu đồ: hoa hồng theo tháng (12 tháng)
        $commissionsChartData = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $amount = AffiliateCommission::where('user_id', $user->id)
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->sum('amount');
            $commissionsChartData[] = [
                'month' => $date->format('M Y'),
                'amount' => $amount
            ];
        }
        
        return view('client.affiliate.index', compact(
            'user',
            'config',
            'selectedCurrency',
            'referralsCount',
            'totalEarned',
            'totalEarnedDisplay',
            'totalWithdrawn',
            'totalWithdrawnDisplay',
            'affiliateBalance',
            'affiliateBalanceDisplay',
            'clicks',
            'commissionPercent',
            'percentDisplay',
            'firstPercentDisplay',
            'regularPercentDisplay',
            'firstDepositMaxFormatted',
            'referrals',
            'commissions',
            'withdrawals',
            'referralsChartData',
            'commissionsChartData',
            'perPage',
            'member'
        ));
    }

    /**
     * Handle withdrawal request
     */
    public function withdraw(Request $request)
    {
        $user = Auth::user();
        $config = AffiliateConfig::getConfig();
        
        $validated = $request->validate([
            'type' => 'required|in:1,2', // 1 = balance, 2 = bank
            'amount' => 'required|integer|min:' . $config->min_withdraw_amount,
            'bank_name' => 'required_if:type,2|nullable|string|max:255',
            'account_number' => 'required_if:type,2|nullable|string|max:255',
            'account_name' => 'required_if:type,2|nullable|string|max:255',
            'note' => 'nullable|string|max:500',
        ], [
            'amount.min' => "Số tiền rút tối thiểu là " . number_format($config->min_withdraw_amount, 0, ',', '.') . " VNĐ",
            'bank_name.required_if' => 'Vui lòng chọn ngân hàng',
            'account_number.required_if' => 'Vui lòng nhập số tài khoản',
            'account_name.required_if' => 'Vui lòng nhập tên chủ tài khoản',
        ]);

        // Kiểm tra có cho phép rút qua ngân hàng
        if ($validated['type'] == '2') {
            $withdrawMethods = $config->withdraw_methods ?? [];
            if (empty($withdrawMethods)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Chức năng rút tiền về ngân hàng chưa được cấu hình!'
                ], 422);
            }
            
            if (!in_array($validated['bank_name'], $withdrawMethods)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Phương thức rút tiền không được phép!'
                ], 422);
            }
            
            // Kiểm tra các trường ngân hàng không trống
            if (empty($validated['bank_name']) || empty($validated['account_number']) || empty($validated['account_name'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Vui lòng điền đầy đủ thông tin ngân hàng!'
                ], 422);
            }
        }

        // Transaction + khóa dòng để tránh race condition
        return DB::transaction(function () use ($user, $validated) {
            // Khóa dòng user để tránh sửa số dư đồng thời
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            
            if (!$lockedUser) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không tìm thấy thông tin người dùng.'
                ], 404);
            }

            // Kiểm tra lại số dư sau khi khóa (tránh race condition)
            if ($lockedUser->affiliate_balance < $validated['amount']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số dư hoa hồng không đủ!'
                ], 422);
            }

            // Tạo yêu cầu rút tiền
            $withdrawal = AffiliateWithdrawal::create([
                'transaction_id' => AffiliateWithdrawal::generateTransactionId(),
                'user_id' => $lockedUser->id,
                'amount' => $validated['amount'],
                'type' => $validated['type'] == '1' ? 'balance' : 'bank',
                'bank_name' => $validated['type'] == '2' ? $validated['bank_name'] : null,
                'account_number' => $validated['type'] == '2' ? $validated['account_number'] : null,
                'account_name' => $validated['type'] == '2' ? $validated['account_name'] : null,
                'status' => AffiliateWithdrawal::STATUS_PENDING,
                'note' => $validated['note'] ?? null,
            ]);

            // Trừ vào số dư affiliate
            $lockedUser->affiliate_balance -= $validated['amount'];
            $lockedUser->save();
            
            // Gửi thông báo Telegram
            try {
                $site = Site::getCurrentSite();
                if ($site) {
                    TelegramHelper::sendAffiliateWithdrawNotification($withdrawal->fresh(), $lockedUser->fresh(), $site);
                }
            } catch (\Exception $e) {
                // Bỏ qua lỗi
            }
            
            // Gửi thông báo Zalo
            try {
                $site = Site::getCurrentSite();
                if ($site && $site->zalo_enabled) {
                    ZaloHelper::sendAffiliateWithdrawNotification($withdrawal->fresh(), $lockedUser->fresh(), $site);
                }
            } catch (\Exception $e) {
                // Bỏ qua lỗi
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Yêu cầu rút tiền đã được gửi thành công!'
            ]);
        });
    }

    /**
     * Track affiliate link click
     */
    public function trackClick(Request $request)
    {
        $user = Auth::user();
        $user->increment('affiliate_clicks');
        
        return response()->json([
            'status' => 'success'
        ]);
    }
}
