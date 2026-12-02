<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ZaloLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ZaloLogController extends Controller
{
    /** Danh sách log Zalo */
    public function index(Request $request)
    {
        $type = $request->input('type', 'all');
        $status = $request->input('status', 'all');
        $search = $request->input('search', '');
        $perPage = $request->input('per_page', 20);
        $sortBy = in_array($request->input('sort_by'), ['id', 'type', 'status', 'created_at'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order')), ['asc', 'desc'], true)
            ? strtolower((string) $request->input('sort_order'))
            : 'desc';

        $query = ZaloLog::query();
        if ($type !== 'all') {
            $query->where('type', $type);
        }
        if ($status !== 'all') {
            $query->where('status', $status === 'success' ? true : false);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('message', 'like', "%{$search}%")
                    ->orWhere('error_message', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
            });
        }
        $query->orderBy($sortBy, $sortOrder);
        $logs = $query->paginate($perPage)->withQueryString();

        $stats = [
            'total' => ZaloLog::count(),
            'success' => ZaloLog::where('status', true)->count(),
            'failed' => ZaloLog::where('status', false)->count(),
        ];

        $types = [
            'login' => 'Đăng nhập',
            'register' => 'Đăng ký',
            'deposit' => 'Nạp tiền',
            'order_api' => 'Đơn hàng API',
            'refund' => 'Hoàn tiền',
            'refill' => 'Bảo hành',
            'affiliate_withdraw' => 'Rút hoa hồng',
            'ticket_new' => 'Ticket mới',
            'ticket_user_reply' => 'User trả lời ticket',
        ];

        $logs->through(fn ($log) => [
            'id'=>(int)$log->id,'type'=>$log->type,'type_label'=>$types[$log->type]??$log->type,
            'message'=>$log->message,'status'=>(bool)$log->status,'error_message'=>$log->error_message,
            'variables'=>$log->variables,'response'=>$log->response,'created_at'=>$log->created_at->format('d/m/Y H:i:s'),
        ]);
        return Inertia::render('Admin/NotificationLogs', ['channel'=>'Zalo','logs'=>$logs,'stats'=>$stats,'types'=>$types,
            'filters'=>['type'=>$type,'status'=>$status,'search'=>$search,'per_page'=>(int)$perPage,'sort_by'=>$sortBy,'sort_order'=>$sortOrder],
            'config'=>['baseUrl'=>route('admin.zalo-logs.index')]]);
    }
}

