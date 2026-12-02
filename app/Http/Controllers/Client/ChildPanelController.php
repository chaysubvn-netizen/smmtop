<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use App\Models\ChildPanel;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Library\CloudflareCustom;
use App\Library\CpanelCustom;

class ChildPanelController extends Controller
{
    public function index(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site || !$site->child_panel_enabled) {
            $panels = collect();
            return view('client.child-panel.index', compact('panels', 'site'))
                ->with('error', 'Tính năng Child Panel chưa được kích hoạt trên website này.');
        }

        $user = Auth::user();
        $search = $request->input('search');
        $status = $request->input('status', 'all');
        $perPage = $request->input('per_page', 10);

        $query = ChildPanel::where('user_id', $user->id);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('domain', 'like', "%{$search}%")
                    ->orWhere('admin_username', 'like', "%{$search}%");
            });
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $panels = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $mainSite = $site->getEffectiveMainSite();
        return view('client.child-panel.index', compact('panels', 'site', 'mainSite', 'search', 'status', 'perPage'));
    }

    public function renew($id)
    {
        $user = Auth::user();
        $panel = ChildPanel::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $site = Site::getCurrentSite();

        if (!$site || !$site->child_panel_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tính năng Child Panel chưa được kích hoạt.',
            ], 400);
        }

        if ($panel->status === ChildPanel::STATUS_CANCELLED) {
            return response()->json([
                'status' => 'error',
                'message' => 'Child Panel đã bị hủy, không thể gia hạn.',
            ], 400);
        }

        $mainSite = $site->getEffectiveMainSite();
        $monthlyPrice = $mainSite->child_panel_monthly_price ?? 100000;

        // Use database transaction with row locking to prevent race condition
        return DB::transaction(function () use ($user, $panel, $monthlyPrice) {
            // Lock user row for update to prevent concurrent balance modifications
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

            if (!$lockedUser) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không tìm thấy thông tin người dùng.'
                ], 404);
            }

            // Check balance again after locking (to prevent race condition)
            if ($lockedUser->balance < $monthlyPrice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số dư không đủ. Vui lòng nạp thêm tiền.',
                ], 400);
            }

            // Deduct balance
            $oldBalance = $lockedUser->balance;
            $lockedUser->balance -= $monthlyPrice;
            $lockedUser->save();

            // Extend expiration date
            $currentExpiresAt = $panel->expires_at ?? Carbon::now();
            if ($currentExpiresAt->isPast()) {
                // If expired, start from now
                $panel->expires_at = Carbon::now()->addMonth();
            }
            else {
                // If not expired, extend from current expiration date
                $panel->expires_at = $currentExpiresAt->copy()->addMonth();
            }

            // Update status to active if expired
            if ($panel->status === ChildPanel::STATUS_EXPIRED) {
                $panel->status = ChildPanel::STATUS_ACTIVE;

                // Also reactivate the associated site
                if ($panel->created_site_id) {
                    $s = Site::find($panel->created_site_id);
                    if ($s) {
                        $s->is_active = true;
                        $s->save();
                    }
                }
            }

            $panel->save();

            // Record cashflow
            Cashflow::createRecord(
                $lockedUser,
                Cashflow::TYPE_ORDER,
                -$monthlyPrice,
                "Gia hạn Child Panel: {$panel->domain}",
                $panel->id,
                'ChildPanel',
                $oldBalance
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Gia hạn Child Panel thành công! Số dư của bạn đã được trừ ' . number_format($monthlyPrice, 0, ',', '.') . '₫',
                'panel' => $panel->fresh(),
                'balance' => $lockedUser->balance,
                'expires_at' => $panel->expires_at->format('d/m/Y H:i'),
                'days_remaining' => $panel->days_remaining,
            ]);
        });
    }

    public function create()
    {
        $site = Site::getCurrentSite();

        if (!$site || !$site->child_panel_enabled) {
            return redirect()->route('client.child-panel.index')
                ->with('error', 'Tính năng Child Panel chưa được kích hoạt.');
        }

        $mainSite = $site->getEffectiveMainSite();
        return view('client.child-panel.create', compact('site', 'mainSite'));
    }

    public function checkDomain(Request $request)
    {
        $site = Site::getCurrentSite();
        if (!$site || !$site->child_panel_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tính năng Child Panel chưa được kích hoạt.',
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'domain' => 'required|string|max:255|regex:/^[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9]?\.[a-zA-Z]{2,}$/',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Domain không hợp lệ. Vui lòng nhập domain đúng định dạng (ví dụ: example.com)',
            ], 400);
        }

        $domain = strtolower(trim($request->domain));

        // Check if domain already exists
        $existing = ChildPanel::where('domain', $domain)->first();
        if ($existing) {
            return response()->json([
                'status' => 'error',
                'message' => 'Domain này đã được sử dụng.',
            ], 400);
        }

        // Check for free domains
        $freeDomains = ['tk', 'ml', 'ga', 'cf', 'gq', 'xyz', 'top', 'site', 'website'];
        $domainParts = explode('.', $domain);
        $tld = end($domainParts);

        if (in_array(strtolower($tld), $freeDomains)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Domain miễn phí không được hỗ trợ.',
            ], 400);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Domain hợp lệ và có thể sử dụng.',
            'domain' => $domain,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $site = Site::getCurrentSite();

        if (!$site || !$site->child_panel_enabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tính năng Child Panel chưa được kích hoạt.',
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'domain' => 'required|string|max:255|regex:/^[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9]?\.[a-zA-Z]{2,}$/|unique:child_panels,domain',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dữ liệu không hợp lệ.',
                'errors' => $validator->errors(),
            ], 400);
        }

        $mainSite = $site->getEffectiveMainSite();
        $monthlyPrice = $mainSite->child_panel_monthly_price ?? 100000;

        // Use database transaction with row locking to prevent race condition
        return DB::transaction(function () use ($user, $request, $site, $monthlyPrice) {
            // Lock user row for update to prevent concurrent balance modifications
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();

            if (!$lockedUser) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không tìm thấy thông tin người dùng.'
                ], 404);
            }

            // Check balance again after locking (to prevent race condition)
            if ($lockedUser->balance < $monthlyPrice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Số dư không đủ. Vui lòng nạp thêm tiền.',
                ], 400);
            }

            // Check if domain already exists (double check in transaction)
            $existing = ChildPanel::where('domain', $request->domain)->first();
            if ($existing) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Domain này đã được sử dụng.',
                ], 400);
            }

            // Prevent adding the main site domain or any existing site domain
            $domainInput = strtolower(trim($request->domain));
            $domainInput = preg_replace('/^www\./', '', $domainInput);

            $existingSite = Site::where('domain', $domainInput)
                ->orWhere('domain', 'www.' . $domainInput)
                ->exists();

            if ($existingSite) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Domain này đã tồn tại trong hệ thống (Main Site hoặc Site khác). Vui lòng chọn domain khác.',
                ], 400);
            }

            // Deduct balance
            $balanceBefore = $lockedUser->balance;
            $lockedUser->balance -= $monthlyPrice;
            $lockedUser->save();

            // Create child panel record first (Pending)
            // Gán site_id = current site để phân biệt panel con của main hay panel con của child
            $panel = ChildPanel::create([
                'site_id' => $site->id,
                'user_id' => $lockedUser->id,
                'domain' => $domainInput,
                'admin_username' => '',
                'admin_password' => '',
                'admin_email' => '',
                'admin_phone' => null,
                'status' => ChildPanel::STATUS_PENDING,
                'expires_at' => Carbon::now()->addMonth(),
                'monthly_price' => $monthlyPrice,
                'nameserver1' => null,
                'nameserver2' => null,
            ]);

            // 1. Automation: Add domain to Cloudflare
            $cloudflare = new CloudflareCustom();
            $cfResult = $cloudflare->addDomain($panel->domain);

            if ($cfResult['status'] === 'success') {
                $panel->nameserver1 = $cfResult['data']['nameserver1'] ?? $panel->nameserver1;
                $panel->nameserver2 = $cfResult['data']['nameserver2'] ?? $panel->nameserver2;

                if (!$panel->nameserver1 && isset($cfResult['data']['zone_id'])) {
                    $cfDetail = $cloudflare->infoDomain($cfResult['data']['zone_id']);
                    if (isset($cfDetail['success']) && $cfDetail['success'] && isset($cfDetail['result']['name_servers'])) {
                        $panel->nameserver1 = $cfDetail['result']['name_servers'][0] ?? null;
                        $panel->nameserver2 = $cfDetail['result']['name_servers'][1] ?? null;

                        if (isset($cfDetail['result']['status'])) {
                            $panel->cloudflare_status = $cfDetail['result']['status'];
                        }
                    }
                }
                $panel->save();
            }
            else {
                // If cloudflare fails, and it's not "already exists" error, we might want to know
                if (isset($cfResult['code']) && $cfResult['code'] == 1061) { // 1061 is "zone already exists"
                    // Try to fetch existing nameservers to show the user
                    $cfInfo = $cloudflare->findDomain($panel->domain);
                    if ($cfInfo) {
                        $zoneId = $cfInfo['id'] ?? ($cfInfo['zone_id'] ?? null);
                        if ($zoneId) {
                            $cfDetail = $cloudflare->infoDomain($zoneId);
                            if (isset($cfDetail['success']) && $cfDetail['success'] && isset($cfDetail['result']['name_servers'])) {
                                $panel->nameserver1 = $cfDetail['result']['name_servers'][0] ?? null;
                                $panel->nameserver2 = $cfDetail['result']['name_servers'][1] ?? null;
                            }
                        }

                        // Fallback to name_servers in findDomain if infoDomain failed or didn't provide NS
                        if (!$panel->nameserver1 && isset($cfInfo['name_servers'])) {
                            $panel->nameserver1 = $cfInfo['name_servers'][0] ?? null;
                            $panel->nameserver2 = $cfInfo['name_servers'][1] ?? null;
                        }

                        // Also fetch and save the initial status if found
                        if (isset($cfInfo['status'])) {
                            $panel->cloudflare_status = $cfInfo['status'];
                        }

                        $panel->save();
                    }
                }
                else {
                    throw new \Exception("Lỗi Cloudflare: " . $cfResult['message']);
                }
            }
            // 2. Automation: Add domain to cPanel
            $cpanel = new CpanelCustom();
            $cpResult = $cpanel->createDomain($panel->domain);

            // cPanel API v2 response is usually in 'cpanelresult'
            $cpData = $cpResult['cpanelresult'] ?? $cpResult;
            $cpSuccess = false;
            $cpError = "Không thể kết nối đến cPanel.";

            if (isset($cpData['data'][0]['result'])) {
                $cpSuccess = (int)$cpData['data'][0]['result'] === 1;
                $cpError = $cpData['data'][0]['reason'] ?? 'Lỗi không xác định từ cPanel.';
            }
            elseif (isset($cpData['result']['status'])) {
                $cpSuccess = (int)$cpData['result']['status'] === 1;
                $cpError = $cpData['result']['error'] ?? 'Lỗi không xác định từ cPanel.';
            }

            if (!$cpSuccess) {
                // Ignore "already exists" errors
                if (strpos(strtolower($cpError), 'already exists') === false && strpos(strtolower($cpError), 'đã tồn tại') === false) {
                    throw new \Exception("Lỗi cPanel: " . $cpError);
                }
            }

            // Domain đã được thêm vào Cloudflare và cPanel thành công.
            // Giữ status PENDING cho đến khi chủ panel hoàn tất cài đặt website qua trang /install.
            $panel->save();

            // Record cashflow
            Cashflow::createRecord(
                $lockedUser,
                Cashflow::TYPE_ORDER,
                -$monthlyPrice,
                "Tạo Child Panel: {$panel->domain}",
                $panel->id,
                'ChildPanel',
                $balanceBefore
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Child Panel đã được tạo thành công! Vui lòng trỏ DNS về Nameserver và cài đặt website tại https://' . $panel->domain . '/install bằng cách dùng API Key của bạn làm Mã kích hoạt.',
                'panel' => $panel,
                'balance' => $lockedUser->balance,
                'install_url' => 'https://' . $panel->domain . '/install',
            ]);
        });
    }
    public function syncStatus($id)
    {
        try {
            $user = Auth::user();
            $panel = ChildPanel::where('id', $id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $cloudflare = new CloudflareCustom();

            // Ensure we have Cloudflare config
            if (!$cloudflare->token && !$cloudflare->global_key) {
                Log::error("SYNC_ERROR: Missing Cloudflare credentials for domain {$panel->domain}");
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cấu hình Cloudflare chưa hoàn thiện. Vui lòng liên hệ quản trị viên.',
                ], 500);
            }

            // 1. Find domain info (to get Zone ID)
            $cfInfo = $cloudflare->findDomain($panel->domain);

            if (empty($cfInfo) || !isset($cfInfo['id'])) {
                Log::error("SYNC_ERROR: Domain {$panel->domain} not found on Cloudflare account.");
                return response()->json([
                    'status' => 'error',
                    'message' => "Không tìm thấy domain {$panel->domain} trên tài khoản Cloudflare. Vui lòng kiểm tra lại cấu hình Cloudflare.",
                ], 404);
            }

            $zoneId = $cfInfo['id'];

            // 2. Fetch detailed info
            $cfDetail = $cloudflare->infoDomain($zoneId);

            if (isset($cfDetail['success']) && $cfDetail['success']) {
                $result = $cfDetail['result'];

                // Try to get Nameservers from multiple places in the response
                $ns1 = null;
                $ns2 = null;

                if (isset($result['name_servers']) && !empty($result['name_servers'])) {
                    $ns1 = $result['name_servers'][0] ?? null;
                    $ns2 = $result['name_servers'][1] ?? null;
                }

                // If still missing, check in findDomain response
                if (!$ns1 && isset($cfInfo['name_servers']) && !empty($cfInfo['name_servers'])) {
                    $ns1 = $cfInfo['name_servers'][0] ?? null;
                    $ns2 = $cfInfo['name_servers'][1] ?? null;
                }

                if ($ns1) {
                    $panel->nameserver1 = $ns1;
                    $panel->nameserver2 = $ns2;
                }

                // Update Cloudflare status
                $panel->cloudflare_status = $result['status'] ?? 'unknown';

                // If Cloudflare is active, update internal status
                if ($panel->status === ChildPanel::STATUS_PENDING && $panel->cloudflare_status === 'active') {
                    $panel->status = ChildPanel::STATUS_ACTIVE;
                }

                $panel->save();

                // Normalize Nameservers (trim and check if empty)
                $panel->nameserver1 = trim($panel->nameserver1 ?: '');
                $panel->nameserver2 = trim($panel->nameserver2 ?: '');

                if (empty($panel->nameserver1))
                    $panel->nameserver1 = null;
                if (empty($panel->nameserver2))
                    $panel->nameserver2 = null;

                return response()->json([
                    'status' => 'success',
                    'message' => 'Đã cập nhật thông tin thành công từ Cloudflare.',
                    'data' => [
                        'ns1' => $panel->nameserver1 ?: 'Đang cập nhật...',
                        'ns2' => $panel->nameserver2 ?: 'Đang cập nhật...',
                        'cf_status' => $panel->cloudflare_status,
                        'internal_status' => $panel->status_display_name,
                    ]
                ]);
            }

            Log::error("SYNC_ERROR: infoDomain API failed for domain {$panel->domain}");
            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối đến Cloudflare để lấy thông tin chi tiết.',
            ], 500);

        }
        catch (\Exception $e) {
            Log::error("SYNC_CRITICAL: Exception during sync: " . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi hệ thống: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getNS($id)
    {
        try {
            $user = Auth::user();
            $panel = ChildPanel::where('id', $id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $cloudflare = new CloudflareCustom();

            // 1. Find domain info
            $cfInfo = $cloudflare->findDomain($panel->domain);

            if (empty($cfInfo) || !isset($cfInfo['id'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Không tìm thấy domain {$panel->domain} trên Cloudflare.",
                ], 404);
            }

            $zoneId = $cfInfo['id'];

            // 2. Fetch detailed info
            $cfDetail = $cloudflare->infoDomain($zoneId);

            if (isset($cfDetail['success']) && $cfDetail['success']) {
                $result = $cfDetail['result'];

                $ns1 = null;
                $ns2 = null;

                if (isset($result['name_servers']) && !empty($result['name_servers'])) {
                    $ns1 = $result['name_servers'][0] ?? null;
                    $ns2 = $result['name_servers'][1] ?? null;
                }

                if (!$ns1 && isset($cfInfo['name_servers']) && !empty($cfInfo['name_servers'])) {
                    $ns1 = $cfInfo['name_servers'][0] ?? null;
                    $ns2 = $cfInfo['name_servers'][1] ?? null;
                }

                if ($ns1) {
                    $panel->nameserver1 = $ns1;
                    $panel->nameserver2 = $ns2;
                    $panel->cloudflare_status = $result['status'] ?? 'unknown';

                    // If Cloudflare is active, update internal status to active as well
                    if ($panel->status === ChildPanel::STATUS_PENDING && $panel->cloudflare_status === 'active') {
                        $panel->status = ChildPanel::STATUS_ACTIVE;
                    }

                    $panel->save();
                }

                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'ns1' => $panel->nameserver1 ?: 'Đang cập nhật...',
                        'ns2' => $panel->nameserver2 ?: 'Đang cập nhật...',
                        'cf_status' => $panel->cloudflare_status,
                        'domain' => $panel->domain
                    ]
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi từ Cloudflare API.',
            ], 500);

        }
        catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lỗi hệ thống: ' . $e->getMessage(),
            ], 500);
        }
    }
}
