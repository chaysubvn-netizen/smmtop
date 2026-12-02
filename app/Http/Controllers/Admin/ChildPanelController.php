<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Library\CloudflareCustom;
use App\Library\CpanelCustom;
use App\Models\ChildPanel;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\Site;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ChildPanelController extends Controller
{
    /** Danh sách site con */
    public function index(Request $request)
    {
        $search   = $request->input('search');
        $status   = $request->input('status', 'all');
        $perPage  = $request->input('per_page', 10);
        $level    = $request->input('level', 'all');

        $site     = Site::getCurrentSite();
        $isMainSite = $site && $site->main_site;

        // Current site acts as the root for its own sub-panels
        $viewingSiteId = $site->id;
        
        // 1. Get hierarchy IDs relative to current site
        $level1SiteIds = Site::where('parent_site_id', $viewingSiteId)->pluck('id');
        $level2SiteIds = $level1SiteIds->isNotEmpty()
            ? Site::whereIn('parent_site_id', $level1SiteIds)->pluck('id')
            : collect();
        $deeperSiteIds = $level2SiteIds->isNotEmpty()
            ? Site::whereIn('parent_site_id', $level2SiteIds)->pluck('id')
            : collect();
            
        $allDescendantSiteIds = $level1SiteIds->merge($level2SiteIds)->merge($deeperSiteIds)->unique();
        $allRelevantSiteIds = collect([$viewingSiteId])->merge($allDescendantSiteIds);

        // 2. Build List Query
        // Main site admin sees ALL panels in DB; child-site admin sees their subtree
        $query = $isMainSite
            ? ChildPanel::withoutGlobalScope('site')->with(['user', 'createdSite', 'parentSite'])
            : ChildPanel::withoutGlobalScope('site')
                ->whereIn('child_panels.site_id', $allRelevantSiteIds)
                ->with(['user', 'createdSite', 'parentSite']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('child_panels.domain', 'like', "%{$search}%")
                    ->orWhere('child_panels.admin_email', 'like', "%{$search}%")
                    ->orWhere('child_panels.admin_username', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('username', 'like', "%{$search}%")
                           ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== 'all') {
            $query->where('child_panels.status', $status);
        }

        // Level filter — relative to viewing site
        if ($level !== 'all') {
            if ($level === 'child') {
                // Level 1: purchased directly from current site
                $query->where('child_panels.site_id', $viewingSiteId);
            } elseif ($level === 'grandchild') {
                // Level 2: purchased from a Level-1 site (relative to current)
                $query->whereIn('child_panels.site_id', $level1SiteIds);
            } elseif ($level === 'deeper') {
                // Level 3+: purchased from a Level-2+ site (relative to current)
                $query->whereIn('child_panels.site_id', $level2SiteIds->merge($deeperSiteIds));
            }
        }

        $panels = $query->orderBy('child_panels.created_at', 'desc')
                        ->paginate($perPage)
                        ->withQueryString();

        foreach ($panels as $panel) {
            if ($panel->created_site_id) {
                $panel->total_orders   = Order::withoutGlobalScope('site')->where('site_id', $panel->created_site_id)->count();
                $panel->total_spent    = Order::withoutGlobalScope('site')->where('site_id', $panel->created_site_id)->sum('charge');
                $panel->total_deposits = Deposit::withoutGlobalScope('site')->where('site_id', $panel->created_site_id)->where('status', Deposit::STATUS_COMPLETED)->sum('received_amount');
                $panel->total_users    = User::withoutGlobalScope('site')->where('site_id', $panel->created_site_id)->count();
            } else {
                $panel->total_orders = $panel->total_spent = $panel->total_deposits = $panel->total_users = 0;
            }
        }

        // 3. Stats — scoped to viewing site hierarchy
        $statsBase = fn() => ChildPanel::withoutGlobalScope('site')->whereIn('site_id', $allRelevantSiteIds);
        
        $stats = [
            'total'         => $statsBase()->count(),
            'active'        => $statsBase()->where('status', ChildPanel::STATUS_ACTIVE)->count(),
            'pending'       => $statsBase()->where('status', ChildPanel::STATUS_PENDING)->count(),
            'expired'       => $statsBase()->where('status', ChildPanel::STATUS_EXPIRED)->count(),
            'total_revenue' => $statsBase()->where('site_id', $viewingSiteId)->sum('monthly_price'), // Revenue belongs to seller
            // Level 1: purchased from THIS site
            'direct_child'  => $statsBase()->where('site_id', $viewingSiteId)->count(),
            // Level 2+: purchased from any of this site's children
            'grandchild'    => $allDescendantSiteIds->isNotEmpty()
                ? $statsBase()->whereIn('site_id', $allDescendantSiteIds)->count()
                : 0,
        ];

        $mainSite = $site->getEffectiveMainSite();
        $panels->through(fn(ChildPanel $panel)=>[
            'id'=>$panel->id,'domain'=>$panel->domain,'admin_username'=>$panel->admin_username,'admin_email'=>$panel->admin_email,
            'status'=>$panel->status,'monthly_price'=>(int)$panel->monthly_price,'created_at'=>$panel->created_at->format('d/m/Y H:i'),
            'expires_at'=>$panel->expires_at?->format('d/m/Y H:i'),'days_remaining'=>$panel->days_remaining??0,
            'owner'=>$panel->user?['id'=>$panel->user->id,'username'=>$panel->user->username,'email'=>$panel->user->email]:null,
            'parent_site'=>$panel->parentSite?->domain,'created_site'=>$panel->createdSite?->domain,
            'total_orders'=>(int)$panel->total_orders,'total_spent'=>(float)$panel->total_spent,'total_deposits'=>(float)$panel->total_deposits,'total_users'=>(int)$panel->total_users,
            'status_url'=>route('admin.child-panel.update-status',$panel->id),'stats_url'=>route('admin.child-panel.statistics',$panel->id),
            'login_url'=>route('admin.child-panel.login',$panel->id),'delete_url'=>route('admin.child-panel.destroy',$panel->id),
        ]);
        return Inertia::render('Admin/ChildPanels',[
            'panels'=>$panels,'stats'=>$stats,'isMainSite'=>(bool)$isMainSite,
            'filters'=>['search'=>$search?:'','status'=>$status,'per_page'=>(int)$perPage,'level'=>$level],
            'settings'=>['child_panel_enabled'=>(bool)$site->child_panel_enabled,'child_panel_monthly_price'=>(int)$site->child_panel_monthly_price,
                'cloudflare_email'=>$site->cloudflare_email,'cloudflare_ip_host'=>$site->cloudflare_ip_host,'hosting_panel_type'=>$site->hosting_panel_type?:'cpanel',
                'cpanel_host'=>$site->cpanel_host,'cpanel_user'=>$site->cpanel_user,
                'has_cloudflare_global_key'=>filled($site->cloudflare_global_key),'has_cloudflare_token'=>filled($site->cloudflare_token),
                'has_cloudflare_account_id'=>filled($site->cloudflare_account_id),'has_cpanel_pass'=>filled($site->cpanel_pass)],
            'config'=>['baseUrl'=>route('admin.child-panel.index'),'settingsUrl'=>route('admin.child-panel.update-settings')],
        ]);
    }

    public function updateSettings(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy cấu hình website.',
            ], 404);
        }

        $rules = [
            'child_panel_enabled' => 'nullable',
        ];

        // Chỉ site mẹ mới cập nhật được cấu hình hạ tầng và giá
        if ($site->main_site) {
            $rules = array_merge($rules, [
                'child_panel_monthly_price' => 'nullable|integer|min:0',
                'cloudflare_email' => 'nullable|string|max:255',
                'cloudflare_global_key' => 'nullable|string|max:255',
                'cloudflare_account_id' => 'nullable|string|max:255',
                'cloudflare_token' => 'nullable|string|max:255',
                'cloudflare_ip_host' => 'nullable|string|max:255',                // CPanel / aaPanel
                'hosting_panel_type' => 'nullable|string|in:cpanel,aapanel',
                'cpanel_host' => 'nullable|string|max:255',
                'cpanel_user' => 'nullable|string|max:255',
                'cpanel_pass' => 'nullable|string|max:255',
            ]);
        }

        $request->validate($rules);

        $site->child_panel_enabled = $request->input('child_panel_enabled') == '1' || $request->has('child_panel_enabled') && $request->input('child_panel_enabled') === 'on';

        if ($site->main_site) {
            $site->child_panel_monthly_price = $request->input('child_panel_monthly_price', 100000);
            // Cài đặt tự động (Cloudflare, cPanel)
            $site->cloudflare_email = $request->input('cloudflare_email');
            if ($request->filled('cloudflare_global_key')) { $site->cloudflare_global_key = $request->input('cloudflare_global_key'); }
            if ($request->filled('cloudflare_account_id')) { $site->cloudflare_account_id = $request->input('cloudflare_account_id'); }
            if ($request->filled('cloudflare_token')) { $site->cloudflare_token = $request->input('cloudflare_token'); }
            $site->cloudflare_ip_host = $request->input('cloudflare_ip_host');
            
            $site->hosting_panel_type = $request->input('hosting_panel_type', 'cpanel');
            $site->cpanel_host = $request->input('cpanel_host');
            $site->cpanel_user = $request->input('cpanel_user');
            if ($request->filled('cpanel_pass')) { $site->cpanel_pass = $request->input('cpanel_pass'); }
        }

        $site->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Cấu hình Child Panel đã được cập nhật thành công!',
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $panel = ChildPanel::findOrFail($id);

        $request->validate([
            'status' => 'required|in:pending,active,expired,cancelled',
        ]);

        $panel->status = $request->status;

        if ($request->status === ChildPanel::STATUS_ACTIVE) {
            if (!$panel->expires_at) {
                $panel->expires_at = Carbon::now()->addMonth();
            }

            // Kích hoạt site con tương ứng
            if ($panel->created_site_id) {
                $site = Site::find($panel->created_site_id);
                if ($site) {
                    $site->is_active = true;
                    $site->save();
                }
            }
        }
        elseif (in_array($request->status, [ChildPanel::STATUS_EXPIRED, ChildPanel::STATUS_CANCELLED])) {
            // Tắt site con tương ứng
            if ($panel->created_site_id) {
                $site = Site::find($panel->created_site_id);
                if ($site) {
                    $site->is_active = false;
                    $site->save();
                }
            }
        }

        $panel->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Trạng thái Child Panel đã được cập nhật thành công!',
        ]);
    }

    public function destroy($id)
    {
        $panel = ChildPanel::findOrFail($id);
        $errors = [];

        // 1. Xóa trên Cloudflare
        try {
            $cloudflare = new CloudflareCustom();
            $cfInfo = $cloudflare->findDomain($panel->domain);
            if (!empty($cfInfo) && isset($cfInfo['id'])) {
                $cfResult = $cloudflare->deleteDomain($cfInfo['id']);
                if (($cfResult['status'] ?? '') !== 'success') {
                    $errors[] = 'Cloudflare: ' . ($cfResult['message'] ?? 'Lỗi không xác định');
                }
            }
        }
        catch (\Exception $e) {
            $errors[] = 'Cloudflare: ' . $e->getMessage();
        }

        // 2. Xóa trên cPanel
        try {
            $cpanel = new CpanelCustom();
            $cpResult = $cpanel->deleteDomain($panel->domain);
            $cpData = $cpResult['cpanelresult'] ?? $cpResult;
            $cpSuccess = false;
            if (isset($cpData['data'][0]['result'])) {
                $cpSuccess = (int)$cpData['data'][0]['result'] === 1;
            }
            elseif (isset($cpData['result']['status'])) {
                $cpSuccess = (int)$cpData['result']['status'] === 1;
            }
            if (!$cpSuccess) {
                $errors[] = 'cPanel: ' . ($cpData['data'][0]['reason'] ?? $cpData['result']['error'] ?? 'Lỗi không xác định');
            }
        }
        catch (\Exception $e) {
            $errors[] = 'cPanel: ' . $e->getMessage();
        }

        // 3. Xóa bản ghi Site và user thuộc site
        if ($panel->created_site_id) {
            User::withoutGlobalScope('site')
                ->where('site_id', $panel->created_site_id)
                ->delete();

            $site = Site::find($panel->created_site_id);
            if ($site) {
                $site->delete();
            }
        }

        // 4. Xóa bản ghi child panel
        $panel->delete();

        $message = 'Child Panel đã được xóa thành công!';
        if (!empty($errors)) {
            $message .= ' Cảnh báo: ' . implode('; ', $errors);
        }

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'warnings' => $errors,
        ]);
    }

    public function statistics($id)
    {
        $panel = ChildPanel::with(['user', 'createdSite'])->findOrFail($id);

        $stats = [
            'domain' => $panel->domain,
            'status' => $panel->status_display_name,
            'status_color' => $panel->status_badge_color,
            'owner' => $panel->user ? $panel->user->username : 'N/A',
            'admin_username' => $panel->admin_username,
            'admin_email' => $panel->admin_email,
            'created_at' => $panel->created_at->format('d/m/Y H:i'),
            'expires_at' => $panel->expires_at ? $panel->expires_at->format('d/m/Y H:i') : 'N/A',
            'days_remaining' => $panel->days_remaining ?? 0,
            'monthly_price' => $panel->monthly_price ?? 0,
            'cloudflare_status' => $panel->cloudflare_status ?? 'unknown',
            'nameserver1' => $panel->nameserver1,
            'nameserver2' => $panel->nameserver2,
        ];

        if ($panel->created_site_id) {
            $siteId = $panel->created_site_id;

            // Thống kê đơn hàng
            $totalOrders = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)->count();
            $completedOrders = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)->where('status', 'completed')->count();
            $pendingOrders = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)->whereIn('status', ['pending', 'processing', 'in_progress'])->count();
            $cancelledOrders = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)->whereIn('status', ['cancelled', 'refunded'])->count();

            // Thống kê tài chính
            $totalSpent = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)->sum('charge');
            $totalDeposits = Deposit::withoutGlobalScope('site')
                ->where('site_id', $siteId)
                ->where('status', Deposit::STATUS_COMPLETED)
                ->sum('received_amount');
            $pendingDeposits = Deposit::withoutGlobalScope('site')
                ->where('site_id', $siteId)
                ->where('status', Deposit::STATUS_PENDING)
                ->sum('amount');

            // Thống kê user
            $totalUsers = User::withoutGlobalScope('site')
                ->where('site_id', $siteId)->count();
            $adminUsers = User::withoutGlobalScope('site')
                ->where('site_id', $siteId)->where('role', 'admin')->count();
            $clientUsers = User::withoutGlobalScope('site')
                ->where('site_id', $siteId)->where('role', '!=', 'admin')->count();
            $totalBalance = User::withoutGlobalScope('site')
                ->where('site_id', $siteId)->sum('balance');

            // Đơn hàng gần đây (7 ngày)
            $recentOrders = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)
                ->where('created_at', '>=', now()->subDays(7))
                ->count();
            $recentRevenue = Order::withoutGlobalScope('site')
                ->where('site_id', $siteId)
                ->where('created_at', '>=', now()->subDays(7))
                ->sum('charge');

            $stats['orders'] = [
                'total' => $totalOrders,
                'completed' => $completedOrders,
                'pending' => $pendingOrders,
                'cancelled' => $cancelledOrders,
                'recent_7d' => $recentOrders,
            ];

            $stats['finance'] = [
                'total_spent' => $totalSpent,
                'total_deposits' => $totalDeposits,
                'pending_deposits' => $pendingDeposits,
                'total_balance' => $totalBalance,
                'recent_revenue_7d' => $recentRevenue,
                'profit_estimate' => $totalDeposits - $totalSpent,
            ];

            $stats['users'] = [
                'total' => $totalUsers,
                'admins' => $adminUsers,
                'clients' => $clientUsers,
            ];
        }
        else {
            $stats['orders'] = ['total' => 0, 'completed' => 0, 'pending' => 0, 'cancelled' => 0, 'recent_7d' => 0];
            $stats['finance'] = ['total_spent' => 0, 'total_deposits' => 0, 'pending_deposits' => 0, 'total_balance' => 0, 'recent_revenue_7d' => 0, 'profit_estimate' => 0];
            $stats['users'] = ['total' => 0, 'admins' => 0, 'clients' => 0];
        }

        return response()->json([
            'status' => 'success',
            'data' => $stats,
        ]);
    }

    public function loginAsAdmin($id)
    {
        $panel = ChildPanel::findOrFail($id);
        $site = $panel->createdSite;

        if (!$site) {
            return back()->with('error', 'Không tìm thấy thông tin Website cho Child Panel này.');
        }

        // Tạo token
        $token = Str::random(64);
        $site->master_login_token = $token;
        $site->master_login_token_expires = now()->addMinutes(5);
        $site->save();

        // Chuyển đến link đăng nhập site con
        $protocol = request()->secure() ? 'https://' : 'http://';
        $loginUrl = $protocol . $site->domain . '/auth/master-login?token=' . $token;

        return redirect($loginUrl);
    }
}
