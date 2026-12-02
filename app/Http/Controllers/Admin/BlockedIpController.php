<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedIp;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlockedIpController extends Controller
{
    /** Danh sách IP bị chặn */
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $sortBy = in_array($request->input('sort_by'), ['id', 'ip_address', 'attempts', 'banned_at', 'expires_at', 'created_at'], true)
            ? $request->input('sort_by')
            : 'created_at';
        $sortOrder = in_array(strtolower((string) $request->input('sort_order')), ['asc', 'desc'], true)
            ? strtolower((string) $request->input('sort_order'))
            : 'desc';
        $search = $request->input('search', '');

        $query = BlockedIp::query();
        if ($search) {
            $query->where('ip_address', 'like', '%' . $search . '%')
                ->orWhere('reason', 'like', '%' . $search . '%');
        }
        if ($sortBy === 'banned_at' || $sortBy === 'created_at') {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('created_at', $sortOrder);
        }

        $blockedIps = $query->paginate($perPage);

        $blockedIps->through(fn(BlockedIp $ip)=>['id'=>$ip->id,'ip_address'=>$ip->ip_address,'attempts'=>(int)$ip->attempts,'is_banned'=>(bool)$ip->is_banned,'reason'=>$ip->reason,'location'=>$ip->location,'device_info'=>$ip->device_info,'banned_at'=>$ip->banned_at?->format('d/m/Y H:i:s'),'expires_at'=>$ip->expires_at?->format('d/m/Y H:i:s'),'delete_url'=>route('admin.blocked-ips.destroy',$ip),'unblock_url'=>route('admin.blocked-ips.unblock',$ip)]);
        return Inertia::render('Admin/BlockedIps',['blockedIps'=>$blockedIps,'filters'=>['per_page'=>(int)$perPage,'sort_by'=>$sortBy,'sort_order'=>$sortOrder,'search'=>$search],'config'=>['baseUrl'=>route('admin.blocked-ips.index'),'storeUrl'=>route('admin.blocked-ips.store')]]);
    }

    /** Chặn IP */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ip_addresses' => 'required|string',
            'reason' => 'nullable|string|max:500',
        ], [
            'ip_addresses.required' => 'Vui lòng nhập địa chỉ IP cần Block',
        ]);

        // Tách theo xuống dòng, bỏ dòng trống
        $ipAddresses = array_filter(
            array_map('trim', explode("\n", $validated['ip_addresses'])),
            function($ip) {
                return !empty($ip);
            }
        );

        $successCount = 0;
        $errors = [];

        foreach ($ipAddresses as $ipAddress) {
            if (!filter_var($ipAddress, FILTER_VALIDATE_IP)) {
                $errors[] = "Địa chỉ IP không hợp lệ: {$ipAddress}";
                continue;
            }

            try {
                BlockedIp::blockIp($ipAddress, $validated['reason'] ?? 'Đăng nhập thất bại quá nhiều lần');
                $successCount++;
            } catch (\Exception $e) {
                $errors[] = "Lỗi khi block IP {$ipAddress}: " . $e->getMessage();
            }
        }

        if ($successCount > 0) {
            $message = "Đã block thành công {$successCount} địa chỉ IP";
            if (!empty($errors)) {
                $message .= ". Lỗi: " . implode(', ', $errors);
            }
            return response()->json([
                'status' => 'success',
                'message' => $message
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => !empty($errors) ? implode(', ', $errors) : 'Không thể block IP'
            ], 400);
        }
    }

    /** Xóa IP khỏi danh sách chặn */
    public function destroy(BlockedIp $blockedIp)
    {
        $ipAddress = $blockedIp->ip_address;
        $blockedIp->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Đã xóa địa chỉ IP {$ipAddress} khỏi danh sách block"
        ]);
    }

    /** Bỏ chặn IP */
    public function unblock(BlockedIp $blockedIp)
    {
        BlockedIp::unblockIp($blockedIp->ip_address);

        return response()->json([
            'status' => 'success',
            'message' => "Đã bỏ chặn địa chỉ IP {$blockedIp->ip_address}"
        ]);
    }
}
