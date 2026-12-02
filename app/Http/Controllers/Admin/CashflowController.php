<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CashflowController extends Controller
{
    /** Danh sách dòng tiền */
    public function index(Request $request)
    {
        $userId = $request->integer('user_id') ?: null;
        $type = (string) $request->input('type', 'all');
        $search = trim((string) $request->input('search', ''));
        $perPage = in_array((int) $request->input('per_page', 20), [10, 15, 20, 25, 50, 100], true)
            ? (int) $request->input('per_page', 20)
            : 20;
        $sortBy = in_array($request->input('sort_by'), ['created_at', 'amount'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortOrder = in_array($request->input('sort_order'), ['asc', 'desc'], true)
            ? $request->input('sort_order')
            : 'desc';

        $types = [
            Cashflow::TYPE_INITIAL => 'Tạo tài khoản',
            Cashflow::TYPE_DEPOSIT => 'Nạp tiền',
            Cashflow::TYPE_REFUND => 'Hoàn tiền đơn hàng',
            Cashflow::TYPE_ORDER => 'Đặt hàng',
            Cashflow::TYPE_PRODUCT_ORDER => 'Mua sản phẩm',
            Cashflow::TYPE_PRODUCT_REFUND => 'Hoàn tiền sản phẩm',
            Cashflow::TYPE_BIRTHDAY_GIFT => 'Quà sinh nhật',
            Cashflow::TYPE_MANUAL => 'Điều chỉnh thủ công',
        ];

        if ($type !== 'all' && !array_key_exists($type, $types)) {
            $type = 'all';
        }

        $query = Cashflow::with('user:id,username,name,email');
        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ($type !== 'all') {
            $query->where('type', $type);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $cashflows = $query->orderBy($sortBy, $sortOrder)->paginate($perPage)->withQueryString();
        $cashflows->through(fn (Cashflow $cashflow) => [
            'id' => $cashflow->id,
            'user' => $cashflow->user ? [
                'id' => $cashflow->user->id,
                'username' => $cashflow->user->username,
                'name' => $cashflow->user->name,
                'email' => $cashflow->user->email,
            ] : null,
            'type' => $cashflow->type,
            'type_text' => $types[$cashflow->type] ?? 'Không xác định',
            'amount' => (int) $cashflow->amount,
            'balance_before' => (int) $cashflow->balance_before,
            'balance_after' => (int) $cashflow->balance_after,
            'description' => $cashflow->description,
            'reference_id' => $cashflow->reference_id,
            'reference_type' => $cashflow->reference_type,
            'created_at' => $cashflow->created_at->format('d/m/Y H:i:s'),
        ]);

        return Inertia::render('Admin/Cashflows', [
            'cashflows' => $cashflows,
            'stats' => [
                'total' => Cashflow::count(),
                'total_deposit' => (int) Cashflow::where('type', Cashflow::TYPE_DEPOSIT)->sum('amount'),
                'total_order' => abs((int) Cashflow::where('type', Cashflow::TYPE_ORDER)->sum('amount')),
                'total_refund' => (int) Cashflow::where('type', Cashflow::TYPE_REFUND)->sum('amount'),
            ],
            'types' => collect($types)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'filters' => [
                'user_id' => $userId,
                'type' => $type,
                'search' => $search,
                'per_page' => $perPage,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            'config' => [
                'baseUrl' => route('admin.cashflows.index'),
                'addBalanceUrl' => route('admin.users.add-balance'),
            ],
        ]);
    }}
