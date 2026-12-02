<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityLogController extends Controller
{
    /** Danh sách nhật ký hoạt động */
    public function index(Request $request)
    {
        $userId = $request->input('user_id');
        $activityType = $request->input('activity_type', 'all');
        $search = $request->input('search', '');
        $perPage = $request->input('per_page', 20);
        $sortBy = in_array($request->input('sort_by'), ['id', 'user_id', 'activity_type', 'ip_address', 'created_at'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order')), ['asc', 'desc'], true)
            ? strtolower((string) $request->input('sort_order'))
            : 'desc';

        $query = ActivityLog::with('user');
        if ($userId) {
            $query->where('user_id', $userId);
        }
        if ($activityType !== 'all') {
            $query->where('activity_type', $activityType);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('activity_type', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }
        $query->orderBy($sortBy, $sortOrder);
        $logs = $query->paginate($perPage)->withQueryString();

        $stats = [
            'total' => ActivityLog::count(),
            'login' => ActivityLog::where('activity_type', 'login')->count(),
            'register' => ActivityLog::where('activity_type', 'register')->count(),
        ];

        $activityTypes = [
            'login' => 'Đăng nhập',
            'logout' => 'Đăng xuất',
            'register' => 'Đăng ký tài khoản',
            'update_info' => 'Cập nhật thông tin',
            'change_password' => 'Đổi mật khẩu',
            'enable_2fa' => 'Bật xác thực 2 yếu tố',
            'disable_2fa' => 'Tắt xác thực 2 yếu tố',
            'generate_2fa' => 'Tạo mã QR 2FA',
        ];

        $logs->through(fn (ActivityLog $log) => [
            'id'=>$log->id,'activity_type'=>$log->activity_type,'type_label'=>$log->activity_type_label,
            'description'=>$log->description,'ip_address'=>$log->ip_address,'device'=>$log->device_label,
            'url'=>$log->url,'metadata'=>$log->metadata,'created_at'=>$log->created_at->format('d/m/Y H:i:s'),
            'user'=>$log->user?['id'=>$log->user->id,'username'=>$log->user->username,'name'=>$log->user->name,'email'=>$log->user->email]:null,
        ]);
        return Inertia::render('Admin/ActivityLogs', ['logs'=>$logs,'stats'=>$stats,'types'=>$activityTypes,
            'filters'=>['user_id'=>$userId,'activity_type'=>$activityType,'search'=>$search,'per_page'=>(int)$perPage,'sort_by'=>$sortBy,'sort_order'=>$sortOrder],
            'config'=>['baseUrl'=>route('admin.activity-logs.index')]]);
    }
}
