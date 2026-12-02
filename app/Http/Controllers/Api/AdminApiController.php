<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\User;
use App\Models\Deposit;
use App\Models\Cashflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminApiController extends Controller
{
    /** Danh sách đơn hàng với bộ lọc nâng cao */
    public function getOrders(Request $request)
    {
        $query = Order::query();

        // external_order_ids (api_order_id)
        if ($request->filled('external_order_ids')) {
            $ids = explode(',', $request->external_order_ids);
            $query->whereIn('api_order_id', $ids);
        }

        // created_from / created_to (UNIX timestamp)
        if ($request->filled('created_from')) {
            $query->where('created_at', '>=', date('Y-m-d H:i:s', $request->created_from));
        }
        if ($request->filled('created_to')) {
            $query->where('created_at', '<=', date('Y-m-d H:i:s', $request->created_to));
        }

        // order_status (pending, in_progress, processing, completed, partial, canceled, error, fail)
        if ($request->filled('order_status')) {
            $statuses = explode(',', $request->order_status);
            $query->whereIn('status', array_map(function ($s) {
                $s = trim($s);
                if (strtolower($s) === 'in_progress')
                    return 'In progress';
                return ucfirst($s);
            }, $statuses));
        }

        // mode (manual, auto)
        if ($request->filled('mode')) {
            if ($request->mode === 'manual') {
                $query->whereHas('service', function ($q) {
                    $q->whereNull('provider_id')->orWhereHas('provider', function ($pq) {
                        $pq->where('domain', 'manual');
                    });
                });
            } elseif ($request->mode === 'auto') {
                $query->whereHas('service', function ($q) {
                    $q->whereNotNull('provider_id')->whereHas('provider', function ($pq) {
                        $pq->where('domain', '!=', 'manual');
                    });
                });
            }
        }

        // service_ids
        if ($request->filled('service_ids')) {
            $ids = explode(',', $request->service_ids);
            $query->whereIn('service_id', $ids);
        }

        // user
        if ($request->filled('user')) {
            $user = User::where('username', $request->user)->first();
            if ($user) {
                $query->where('user_id', $user->id);
            } else {
                return response()->json(['status' => 'success', 'data' => []]);
            }
        }

        // link
        if ($request->filled('link')) {
            $query->where('link', $request->link);
        }

        // sort
        $sort = $request->input('sort', 'date-desc');
        $query->orderBy('created_at', $sort === 'date-asc' ? 'asc' : 'desc');

        // pagination
        $limit = $request->input('limit', 100);
        $limit = min($limit, 1000);
        $offset = $request->input('offset', 0);

        $orders = $query->offset($offset)->limit($limit)->get()->map(function ($order) {
            return [
                'id' => $order->id,
                'order_id' => $order->order_id,
                'api_order_id' => $order->api_order_id,
                'user' => $order->user->username ?? 'Unknown',
                'service_id' => $order->service_id,
                'service_name' => $order->service->name ?? 'Unknown',
                'link' => $order->link,
                'comments' => $order->comments,
                'quantity' => $order->quantity,
                'start_count' => $order->start_count,
                'remains' => $order->remains,
                'cancel_reason' => $order->cancel_note,
                'charge' => $order->charge,
                'status' => $order->status,
                'created_at' => $order->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $orders
        ]);
    }

    /** Kéo đơn hàng (Pull) - Chỉ kéo đơn tay */
    public function pullOrders(Request $request)
    {
        $query = Order::where('status', 'pending')->whereHas('service', function ($q) {
            $q->whereNull('provider_id')->orWhereHas('provider', function ($pq) {
                $pq->where('domain', 'manual');
            });
        });

        if ($request->has('service_ids')) {
            $ids = explode(',', $request->service_ids);
            $query->whereIn('service_id', $ids);
        }

        $limit = $request->input('limit', 10);
        $limit = min($limit, 50);

        $orders = $query->orderBy('id', 'asc')->limit($limit)->get()->map(function ($order) {
            return [
                'id' => $order->id,
                'user' => $order->user->username ?? 'Unknown',
                'service_id' => $order->service_id,
                'link' => $order->link,
                'comments' => $order->comments,
                'quantity' => $order->quantity,
                'start_count' => $order->start_count,
                'remains' => $order->remains,
                'cancel_reason' => $order->cancel_note,
                'charge' => $order->charge,
                'created_at' => $order->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $orders
        ]);
    }

    /** Cập nhật trạng thái đơn hàng */
    public function updateStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required',
            'status' => 'required|string|in:pending,processing,in_progress,completed,canceled,partial',
            'start_count' => 'nullable|integer',
            'remains' => 'nullable|integer',
            'cancel_reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 400);
        }

        $order = Order::where('order_id', $request->order_id)->first();
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found.'], 404);
        }

        // Nếu là Partial, bắt buộc phải có remains > 0 để hoàn tiền
        if (trim($request->status) === 'partial' && (!$request->has('remains') || (int)$request->remains <= 0)) {
            return response()->json(['status' => 'error', 'message' => 'The "remains" field is required and must be greater than 0 for Partial status to process refund.'], 400);
        }

        $oldStatus = $order->status;
        $newStatus = trim($request->status);
        if (strtolower($newStatus) === 'in_progress') {
            $order->status = 'In progress';
        } else {
            $order->status = ucfirst($newStatus);
        }

        if ($request->has('start_count')) {
            $order->start_count = $request->start_count;
        }
        if ($request->has('remains')) {
            $order->remains = $request->remains;
        }
        if ($request->has('cancel_reason')) {
            $order->cancel_note = $request->cancel_reason;
        }

        $order->save();

        // Xử lý hoàn tiền nếu trạng thái là Canceled hoặc Partial
        if ($order->status === 'Canceled' || $order->status === 'Partial') {
            $this->processAdminApiRefund($order);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Order status updated successfully.',
            'data' => [
                'id' => $order->id,
                'old_status' => $oldStatus,
                'new_status' => $order->status
            ]
        ]);
    }

    /** Hỗ trợ hoàn tiền cho Admin API */
    private function processAdminApiRefund(Order $order)
    {
        $originalCharge = (float) $order->charge;
        if ($originalCharge <= 0)
            return;

        // Kiểm tra đã hoàn tiền chưa
        $hasRefund = Cashflow::withoutGlobalScope('site')
            ->where('reference_id', $order->id)
            ->where('reference_type', 'Order')
            ->where('type', Cashflow::TYPE_REFUND)
            ->exists();
        if ($hasRefund)
            return;

        DB::transaction(function () use ($order, $originalCharge) {
            $user = User::withoutGlobalScope('site')->find($order->user_id);
            if (!$user)
                return;

            $refundAmount = 0;
            $note = "";

            if ($order->status === 'Canceled') {
                $refundAmount = $originalCharge;
                $note = "Hoàn tiền đơn hàng #{$order->order_id} (Hủy qua Admin API)";
            } elseif ($order->status === 'Partial') {
                if ($order->remains > 0 && $order->quantity > 0) {
                    $refundAmount = round($originalCharge * ($order->remains / $order->quantity), 2);
                    $note = "Hoàn tiền một phần đơn hàng #{$order->order_id} (Cập nhật qua Admin API) - Số lượng chưa lên: {$order->remains}";
                }
            }

            if ($refundAmount > 0) {
                $balanceBefore = $user->balance;
                $user->balance += $refundAmount;
                $user->save();

                Cashflow::createRecord(
                    $user,
                    Cashflow::TYPE_REFUND,
                    $refundAmount,
                    $note,
                    $order->id,
                    'Order',
                    $balanceBefore
                );
            }
        });
    }

    /** Sửa link đơn hàng */
    public function editLink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer',
            'link' => 'required|string|url',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 400);
        }

        $order = Order::find($request->id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found.'], 404);
        }

        $order->link = $request->link;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Order link updated successfully.'
        ]);
    }

    /** Thông tin thành viên */
    public function getUsers(Request $request)
    {
        $query = User::query();

        if ($request->has('username')) {
            $query->where('username', $request->username);
        }

        $limit = min($request->input('limit', 20), 50);

        $users = $query->orderBy('id', 'desc')->limit($limit)->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'balance' => $user->balance,
                'total_deposit' => $user->total_deposit,
                'role' => $user->role,
                'is_banned' => $user->is_banned,
                'created_at' => $user->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $users
        ]);
    }

    /** Cập nhật số dư thành viên */
    public function updateBalance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|exists:users,username',
            'action' => 'required|string|in:add,subtract',
            'amount' => 'required|numeric|min:0',
            'reason' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 400);
        }

        $user = User::where('username', $request->username)->first();
        $amount = (int) $request->amount;
        $oldBalance = $user->balance;

        DB::transaction(function () use ($user, $request, $amount, $oldBalance) {
            if ($request->action === 'add') {
                $user->increment('balance', $amount);
                $actionType = 'Cộng tiền qua Admin API';
            } else {
                $user->decrement('balance', $amount);
                $actionType = 'Trừ tiền qua Admin API';
            }

            // Ghi log biến động số dư
            Cashflow::createRecord(
                $user,
                Cashflow::TYPE_MANUAL,
                ($request->action === 'add' ? $amount : -$amount),
                $request->reason ?? $actionType,
                null,
                'AdminApi',
                $oldBalance
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'User balance updated successfully.',
            'data' => [
                'username' => $user->username,
                'old_balance' => $oldBalance,
                'new_balance' => $user->fresh()->balance
            ]
        ]);
    }

    /** Lịch sử nạp tiền */
    public function getPayments(Request $request)
    {
        $query = Deposit::query();

        if ($request->has('user')) {
            $user = User::where('username', $request->user)->first();
            if ($user) {
                $query->where('user_id', $user->id);
            } else {
                return response()->json(['status' => 'success', 'data' => []]);
            }
        }

        $limit = min($request->input('limit', 50), 100);

        $payments = $query->orderBy('id', 'desc')->limit($limit)->get()->map(function ($d) {
            return [
                'id' => $d->id,
                'user' => $d->user->username ?? 'Unknown',
                'amount' => $d->amount,
                'real_amount' => $d->real_amount,
                'method' => $d->payment_method,
                'status' => $d->status,
                'note' => $d->note,
                'created_at' => $d->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $payments
        ]);
    }

    /** Cộng tiền thủ công (Tạo lệnh nạp) */
    public function addPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|exists:users,username',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 400);
        }

        $user = User::where('username', $request->username)->first();
        $amount = (int) $request->amount;
        $oldBalance = $user->balance;

        DB::transaction(function () use ($user, $request, $amount, $oldBalance) {
            $deposit = Deposit::create([
                'user_id' => $user->id,
                'site_id' => $user->site_id,
                'amount' => $amount,
                'real_amount' => $amount,
                'payment_method' => $request->payment_method ?? 'ADMIN_API',
                'status' => 'completed',
                'note' => $request->note ?? 'Add balance via Admin API',
            ]);

            $user->increment('balance', $amount);
            $user->increment('total_deposit', $amount);

            \App\Models\Cashflow::createRecord(
                $user,
                \App\Models\Cashflow::TYPE_DEPOSIT,
                $amount,
                $request->note ?? 'Nạp tiền qua Admin API',
                $deposit->id,
                'Deposit',
                $oldBalance
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Payment added and user balance updated.'
        ]);
    }
}
