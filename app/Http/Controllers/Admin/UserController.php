<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserLevel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserController extends Controller
{
    /** Danh sách user */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $role = $request->get('role', 'all');
        $isBanned = $request->get('is_banned', 'all');
        $perPage = (int) $request->get('per_page', 20);

        $query = User::query()->with('userLevel');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', '%' . $search . '%')
                    ->orWhere('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
        }

        if ($role !== 'all') {
            $query->where('role', $role);
        }
        if ($isBanned !== 'all') {
            $query->where('is_banned', $isBanned === 'banned');
        }

        $query->orderBy('created_at', 'desc');
        $users = $query->paginate($perPage)->withQueryString();
        $levels = UserLevel::getActiveLevels();
        $stats = [
            'total' => User::count(),
            'active' => User::where('is_banned', false)->count(),
            'banned' => User::where('is_banned', true)->count(),
            'admin' => User::where('role', 'admin')->count(),
            'client' => User::where('role', 'member')->count(),
        ];

        $adminUsersIndexConfig = [
            'baseUrl' => url('admin/users'),
            'csrfToken' => csrf_token(),
            'logoutAllUrl' => route('admin.users.logout-all'),
            'regenerateAllApiKeysUrl' => route('admin.users.regenerate-all-api-keys'),
        ];

        $roleOptions = [
            ['value' => 'all', 'label' => 'Tất cả vai trò', 'iconSvg' => 'ti ti-users'],
            ['value' => 'admin', 'label' => 'Admin', 'iconSvg' => 'ti ti-shield'],
            ['value' => 'member', 'label' => 'Thành viên', 'iconSvg' => 'ti ti-user'],
        ];
        $isBannedOptions = [
            ['value' => 'all', 'label' => 'Tất cả trạng thái', 'iconSvg' => 'ti ti-list'],
            ['value' => 'active', 'label' => 'Hoạt động', 'iconSvg' => 'ti ti-user-check'],
            ['value' => 'banned', 'label' => 'Bị ban', 'iconSvg' => 'ti ti-user-x'],
        ];
        $perPageOptions = [];
        foreach ([10, 20, 50, 100] as $n) {
            $perPageOptions[] = ['value' => (string) $n, 'label' => $n . ' dòng', 'iconSvg' => 'ti ti-list-numbers'];
        }

        $usersFilterConfig = [
            'role' => ['options' => $roleOptions, 'name' => 'role', 'placeholder' => 'Vai trò', 'searchPlaceholder' => 'Tìm...', 'selected' => $role],
            'is_banned' => ['options' => $isBannedOptions, 'name' => 'is_banned', 'placeholder' => 'Trạng thái', 'searchPlaceholder' => 'Tìm...', 'selected' => $isBanned],
            'per_page' => ['options' => $perPageOptions, 'name' => 'per_page', 'placeholder' => 'Hiển thị', 'searchPlaceholder' => 'Tìm...', 'selected' => (string) $perPage],
        ];

        $adminPageAssets = [
            'css' => ['admin-orders', 'admin-alpine-select', 'admin-users-index'],
            'js' => ['admin-alpine-select', 'admin-users-index'],
        ];

        $users->through(fn ($user) => [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'level' => $user->level,
            'level_name' => $user->userLevel?->display_name ?? $user->level,
            'balance' => (float) $user->balance,
            'total_deposit' => (float) ($user->total_deposit ?? 0),
            'is_banned' => (bool) $user->is_banned,
            'two_factor_enabled' => (bool) $user->two_factor_enabled,
            'has_payment_pin' => !empty($user->payment_pin),
            'registration_source' => $user->registration_source ?: 'web',
            'created_at' => optional($user->created_at)->format('d/m/Y H:i'),
        ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'levels' => collect($levels)->map(fn ($level) => ['name' => $level->name, 'label' => $level->display_name ?? $level->name])->values(),
            'stats' => $stats,
            'filters' => ['search' => $search ?? '', 'role' => $role, 'is_banned' => $isBanned, 'per_page' => $perPage],
            'options' => ['roles' => $roleOptions, 'statuses' => $isBannedOptions, 'perPage' => $perPageOptions],
            'config' => [
                'baseUrl' => route('admin.users.index'),
                'showUrl' => route('admin.users.show', ['id' => '__ID__']),
                'updateUrl' => route('admin.users.update', ['id' => '__ID__']),
                'balanceUrl' => route('admin.users.update-balance', ['id' => '__ID__']),
                'levelUrl' => route('admin.users.update-level', ['id' => '__ID__']),
                'toggleBanUrl' => route('admin.users.toggle-ban', ['id' => '__ID__']),
                'disable2faUrl' => route('admin.users.disable-2fa', ['id' => '__ID__']),
                'resetPinUrl' => route('admin.users.reset-payment-pin', ['id' => '__ID__']),
                'destroyUrl' => route('admin.users.destroy', ['id' => '__ID__']),
                'addBalanceUrl' => route('admin.users.add-balance'),
                'exportUrl' => route('admin.users.export-emails'),
                'logoutAllUrl' => route('admin.users.logout-all'),
                'regenerateKeysUrl' => route('admin.users.regenerate-all-api-keys'),
            ],
        ]);
    }

    /**
     * Show user details
     */
    public function show($id)
    {
        $user = User::with('userLevel')->findOrFail($id);
        $levels = UserLevel::getActiveLevels();

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => $user,
                'levels' => $levels,
            ]
        ]);
    }

    /**
     * Update user information
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6',
            'role' => 'nullable|string|in:admin,member',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;

        if ($request->filled('role')) {
            $user->role = $request->role;
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật thông tin thành viên thành công!'
        ]);
    }

    /**
     * Update user balance (add or subtract)
     */
    public function updateBalance(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:add,subtract',
            'note' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($user, $request) {
                $amount = $request->amount;
                $note = $request->note ? " - Nội dung: " . $request->note : "";
                
                $balanceBefore = $user->balance;

                if ($request->type === 'add') {
                    $description = "Cộng tiền từ Admin" . $note;
                    $user->balance += $amount;
                    $user->total_deposit += $amount;
                } else {
                    if ($user->balance < $amount) {
                         throw new \Exception("Số dư thành viên không đủ để trừ ({$user->balance} < {$amount})");
                    }
                    $description = "Trừ tiền từ Admin" . $note;
                    $user->balance -= $amount;
                }

                $user->save();

                \App\Models\Cashflow::createRecord(
                    $user, 
                    \App\Models\Cashflow::TYPE_MANUAL, 
                    $request->type === 'add' ? $amount : -$amount, 
                    $description,
                    null,
                    null,
                    $balanceBefore
                );
            });

            return response()->json([
                'status' => 'success',
                'message' => $request->type === 'add' ? 'Đã cộng tiền thành công!' : 'Đã trừ tiền thành công!',
                'balance' => number_format($user->fresh()->balance, 0, ',', '.') . '₫',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Update user level
     */
    public function updateLevel(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'level' => 'required|exists:user_levels,name',
        ]);

        $user->level = $request->level;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã cập nhật cấp bậc thành công!'
        ]);
    }

    /**
     * Ban or unban user
     */
    public function toggleBan(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Không cho ban admin
        if ($user->role === 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể ban tài khoản admin!'
            ], 400);
        }

        $user->is_banned = !$user->is_banned;
        $user->save();

        // Logout user nếu bị ban
        if ($user->is_banned) {
            // Xóa tất cả sessions của user
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->delete();
        }

        return response()->json([
            'status' => 'success',
            'message' => $user->is_banned ? 'Đã ban thành viên!' : 'Đã gỡ ban thành viên!',
            'is_banned' => $user->is_banned,
        ]);
    }

    /**
     * Disable 2FA for user
     */
    public function disable2FA($id)
    {
        $user = User::findOrFail($id);

        $user->two_factor_enabled = false;
        $user->two_factor_secret = null;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã tắt 2FA cho thành viên!'
        ]);
    }

    /**
     * Reset payment PIN for user
     */
    public function resetPaymentPin($id)
    {
        $user = User::findOrFail($id);

        $user->payment_pin = null;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã reset mã PIN thanh toán cho thành viên!'
        ]);
    }

    /**
     * Delete user
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Không cho xóa admin
        if ($user->role === 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể xóa tài khoản admin!'
            ], 400);
        }

        // Xóa tất cả sessions của user
        DB::table('sessions')
            ->where('user_id', $user->id)
            ->delete();

        // Xóa user
        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa thành viên thành công!'
        ]);
    }

    /**
     * Logout all users
     */
    public function logoutAll()
    {
        // Xóa tất cả sessions (trừ admin hiện tại)
        $currentUserId = auth()->id();
        DB::table('sessions')
            ->where('user_id', '!=', $currentUserId)
            ->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã đăng xuất tất cả thành viên thành công!'
        ]);
    }

    /**
     * Regenerate all API keys for all users
     */
    public function regenerateAllApiKeys()
    {
        $updated = 0;

        DB::transaction(function () use (&$updated) {
            $users = User::whereNotNull('api_key')->get();

            foreach ($users as $user) {
                // Tạo API key mới
                $newApiKey = Str::random(32);

                // Đảm bảo unique
                while (User::where('api_key', $newApiKey)->exists()) {
                    $newApiKey = Str::random(32);
                }

                $user->api_key = $newApiKey;
                $user->save();
                $updated++;
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => "Đã tạo lại API key cho {$updated} thành viên thành công!",
            'updated' => $updated
        ]);
    }

    /**
     * Export all user emails to CSV file
     */
    public function exportEmails()
    {
        $users = User::select('id', 'username', 'name', 'email', 'phone', 'role', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'users_emails_' . date('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($users) {
            $file = fopen('php://output', 'w');

            // Add BOM for UTF-8
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Add headers
            fputcsv($file, ['ID', 'Username', 'Họ tên', 'Email', 'SĐT', 'Vai trò', 'Ngày tạo']);

            // Add data
            foreach ($users as $user) {
                fputcsv($file, [
                    $user->id,
                    $user->username,
                    $user->name,
                    $user->email,
                    $user->phone ?? '',
                    $user->role === 'admin' ? 'Admin' : 'Thành viên',
                    $user->created_at->format('Y-m-d H:i:s')
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }

    /**
     * Show add balance page
     */
    public function showAddBalance()
    {
        $recentTransactions = \App\Models\Cashflow::with('user')
            ->where('type', \App\Models\Cashflow::TYPE_MANUAL)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn ($transaction) => [
                'id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'username' => $transaction->user?->username ?? 'Unknown',
                'amount' => (float) $transaction->amount,
                'description' => $transaction->description,
                'balance_before' => (float) $transaction->balance_before,
                'balance_after' => (float) $transaction->balance_after,
                'time' => $transaction->created_at->format('H:i'),
                'date' => $transaction->created_at->format('d/m/Y'),
            ]);

        return Inertia::render('Admin/AddBalance', [
            'recentTransactions' => $recentTransactions,
            'config' => [
                'searchUrl' => route('admin.users.search-ajax'),
                'submitUrl' => route('admin.users.process-add-balance'),
                'cashflowsUrl' => route('admin.cashflows.index', ['type' => 'manual']),
                'usersUrl' => route('admin.users.index'),
            ],
        ]);
    }

    /**
     * Process add/subtract balance from the manual page
     */
    public function processAddBalance(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:add,subtract',
            'note' => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($request->user_id);

        try {
            return DB::transaction(function () use ($user, $request) {
                $amount = $request->amount;
                $note = $request->note ? " - Nội dung: " . $request->note : "";
                
                $balanceBefore = $user->balance;

                if ($request->type === 'add') {
                    $description = "Cộng tiền từ Admin" . $note;
                    $user->balance += $amount;
                    $user->total_deposit += $amount;
                } else {
                    if ($user->balance < $amount) {
                         return response()->json([
                            'status' => 'error',
                            'message' => "Số dư thành viên không đủ để trừ ({$user->balance} < {$amount})"
                        ], 400);
                    }
                    $description = "Trừ tiền từ Admin" . $note;
                    $user->balance -= $amount;
                }

                $user->save();

                \App\Models\Cashflow::createRecord(
                    $user, 
                    \App\Models\Cashflow::TYPE_MANUAL, 
                    $request->type === 'add' ? $amount : -$amount, 
                    $description,
                    null,
                    null,
                    $balanceBefore
                );

                return response()->json([
                    'status' => 'success',
                    'message' => 'Điều chỉnh số dư thành công!',
                    'balance' => number_format($user->fresh()->balance, 0, ',', '.') . '₫'
                ]);
            });

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * AJAX Search for members
     */
    public function searchAjax(Request $request)
    {
        $search = $request->get('q');
        if (empty($search)) {
            return response()->json([]);
        }

        $users = User::where(function ($q) use ($search) {
            $q->where('id', $search)
                ->orWhere('username', 'like', "%$search%")
                ->orWhere('email', 'like', "%$search%")
                ->orWhere('phone', 'like', "%$search%");
        })
            ->limit(10)
            ->get(['id', 'username', 'email', 'phone', 'balance']);

        return response()->json($users);
    }
}
