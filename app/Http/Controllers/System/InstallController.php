<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Helpers\ActivityLogger;
use App\Models\Category;
use App\Models\ChildPanel;
use App\Models\Currency;
use App\Models\Language;
use App\Models\LevelPriceDefault;
use App\Models\Platform;
use App\Models\Provider;
use App\Models\Service;
use App\Models\Site;
use App\Models\TelegramTemplate;
use App\Models\User;
use App\Models\UserLevel;
use App\Support\DomainResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class InstallController extends Controller
{
    /**
     * Show install page
     */
    public function index()
    {
        Inertia::setRootView('install-app');
        $mainSiteDomain = DomainResolver::mainDomain();

        if (empty($mainSiteDomain)) {
            return Inertia::render('Install', [
                'error' => 'MAIN_SITE chưa được cấu hình trong .env.',
                'isChild' => false,
                'currentDomain' => request()->getHost(),
                'installUrl' => route('install.store'),
            ]);
        }

        $host = $_SERVER['HTTP_HOST'] ?? request()->getHost();
        $currentDomain = DomainResolver::siteDomain($host);

        if (config('app.env') === 'local' && in_array($currentDomain, ['localhost', '127.0.0.1']) && in_array($mainSiteDomain, ['localhost', '127.0.0.1'])) {
            $currentDomain = $mainSiteDomain;
        }

        $isChildInstall = ($currentDomain !== $mainSiteDomain);

        try {
            if (!$isChildInstall && Site::withoutGlobalScopes()->where('main_site', true)->exists()) {
                return redirect()->route('login');
            }
            $site = Site::withoutGlobalScopes()->where('domain', $currentDomain)->first();
            if ($site) {
                // Nếu là main site, hoặc là child site đã được đăng ký hoàn tất (có created_site_id trong child_panels)
                $isInstalledChild = false;
                if (!$site->main_site) {
                    $isInstalledChild = ChildPanel::withoutGlobalScope('site')
                        ->where('domain', $currentDomain)
                        ->whereNotNull('created_site_id')
                        ->exists();
                }

                if ($site->main_site || $isInstalledChild) {
                    return redirect()->route('login');
                }
            }
        } catch (\Exception $e) {
        }

        return Inertia::render('Install', [
            'mainSiteDomain' => $mainSiteDomain,
            'currentDomain' => $currentDomain,
            'isChild' => $isChildInstall,
            'installUrl' => route('install.store'),
        ]);
    }

    /**
     * Process installation
     */
    public function install(Request $request)
    {
        $mainSiteDomain = DomainResolver::mainDomain();
        if (empty($mainSiteDomain)) {
            return $this->errorResponse($request, 'MAIN_SITE chưa được cấu hình trong .env.');
        }

        $host = $_SERVER['HTTP_HOST'] ?? $request->getHost();
        $currentDomain = DomainResolver::siteDomain($host);

        if (config('app.env') === 'local' && in_array($currentDomain, ['localhost', '127.0.0.1']) && in_array($mainSiteDomain, ['localhost', '127.0.0.1'])) {
            $currentDomain = $mainSiteDomain;
        }
        $isChildInstall = ($currentDomain !== $mainSiteDomain);

        try {
            if (!$isChildInstall && Site::withoutGlobalScopes()->where('main_site', true)->exists()) {
                return $this->errorResponse($request, 'Website mẹ đã được cài đặt.', 403, route('login'));
            }
            if (Site::withoutGlobalScopes()->where('domain', $currentDomain)->exists()) {
                return $this->errorResponse($request, 'Domain này đã được cài đặt.', 403, route('login'));
            }
        } catch (\Exception $e) {
            return $this->errorResponse($request, 'Không thể kiểm tra trạng thái cài đặt.', 500);
        }

        if ($isChildInstall && !Site::where('main_site', true)->exists()) {
            return $this->errorResponse($request, 'Website mẹ (' . $mainSiteDomain . ') chưa được cài đặt.');
        }

        $rules = [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|regex:/^[a-zA-Z0-9_]+$/',
            'email' => 'required|string|email|max:255',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/',
        ];

        if ($isChildInstall) {
            $rules['activation_key'] = 'required|string';
        }

        $request->validate($rules, [
            'username.regex' => 'Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới.',
            'password.regex' => 'Mật khẩu phải bao gồm chữ in hoa, chữ thường, số và ký tự đặc biệt.',
            'activation_key.required' => 'Mã kích hoạt là bắt buộc đối với Website Con.',
        ]);

        if ($isChildInstall) {
            $verify = $this->verifyChildPanel($currentDomain, $request->activation_key);
            if ($verify !== true) {
                return $this->errorResponse($request, $verify);
            }
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $site = Site::create([
                'main_site' => !$isChildInstall,
                'mother_api_key' => $isChildInstall ? $request->activation_key : null,
                'domain' => $currentDomain,
                'is_active' => true,
                'site_name' => strtoupper($currentDomain),
                'admin_email' => $request->email,
                'admin_phone' => $request->phone,
            ]);

            $user = User::create([
                'site_id' => $site->id,
                'name' => $request->name,
                'username' => $request->username,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'admin',
                'level' => 'dong',
                'balance' => 0,
                'total_deposit' => 0,
                'email_verified_at' => now(),
            ]);

            ActivityLogger::logRegister($user->id, $request);

            $this->initializeSystemData();
            $this->initializeUserLevels();
            $this->createTelegramTemplates();

            // Nếu là site con, link với ChildPanel record trên site mẹ và đồng bộ dịch vụ
            if ($isChildInstall) {
                // Tìm ChildPanel tương ứng trên site mẹ và cập nhật created_site_id
                // để cron SyncChildPanel có thể nhận ra site con này
                $childPanel = ChildPanel::withoutGlobalScope('site')
                    ->where('domain', $currentDomain)
                    ->first();

                if ($childPanel && !$childPanel->created_site_id) {
                    $childPanel->created_site_id = $site->id;
                    $childPanel->save();
                }

                // Gán parent_site_id: site cha là site được linked với ChildPanel (ChildPanel.site_id)
                // Nếu ChildPanel.site_id = main site → đây là child site (parent = main)
                // Nếu ChildPanel.site_id = child site → đây là grandchild (parent = child site)
                if ($childPanel && $childPanel->site_id) {
                    $site->parent_site_id = $childPanel->site_id;
                    $site->save();
                } else {
                    // Fallback: parent = main site
                    $mainSiteRecord = Site::where('main_site', true)->first();
                    if ($mainSiteRecord) {
                        $site->parent_site_id = $mainSiteRecord->id;
                        $site->save();
                    }
                }

                $this->syncServicesFromMotherSite($site);
            }

            \Illuminate\Support\Facades\DB::commit();

            return $this->successResponse($request, 'Cài đặt website thành công! Vui lòng đăng nhập.', route('login'));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return $this->errorResponse($request, 'Có lỗi xảy ra: ' . $e->getMessage());
        }
    }

    private function verifyChildPanel($domain, $key)
    {
        $childPanel = ChildPanel::withoutGlobalScope('site')->where('domain', $domain)->first();
        if (!$childPanel) {
            return 'Tên miền này chưa được đăng ký Child Panel trên hệ thống mẹ.';
        }

        $owner = User::withoutGlobalScope('site')->find($childPanel->user_id);
        if (!$owner || empty($owner->api_key) || !hash_equals((string) $owner->api_key, (string) $key)) {
            return 'Mã kích hoạt (API Key) không chính xác cho Website Con của bạn.';
        }

        return true;
    }

    private function initializeSystemData()
    {
        Language::whereNotIn('iso_code', ['vi', 'en'])->update(['is_default' => false]);
        Language::updateOrCreate(['iso_code' => 'vi'], [
            'name' => 'Vietnamese',
            'flag_path' => null,
            'is_active' => true,
            'is_default' => false,
            'order' => 1,
        ]);
        Language::updateOrCreate(['iso_code' => 'en'], [
            'name' => 'English',
            'flag_path' => null,
            'is_active' => true,
            'is_default' => true,
            'order' => 0,
        ]);
        session()->forget('locale');
        session(['locale' => 'en']);

        Currency::firstOrCreate(['code' => 'VND'], [
            'name' => 'Đồng',
            'code' => 'VND',
            'symbol_left' => '',
            'symbol_right' => '₫',
            'rate_to_vnd' => 1,
            'decimal_places' => 0,
            'thousand_separator' => ',',
            'is_default' => true,
            'is_active' => true,
        ]);
    }

    private function initializeUserLevels()
    {
        $defaultLevels = [
            ['name' => 'dong', 'display_name' => 'Đồng', 'order' => 1, 'min_deposit' => 0, 'description' => 'Cấp bậc Đồng'],
            ['name' => 'bac', 'display_name' => 'Bạc', 'order' => 2, 'min_deposit' => 100000, 'description' => 'Cấp bậc Bạc'],
            ['name' => 'vang', 'display_name' => 'Vàng', 'order' => 3, 'min_deposit' => 500000, 'description' => 'Cấp bậc Vàng'],
            ['name' => 'bach_kim', 'display_name' => 'Bạch Kim', 'order' => 4, 'min_deposit' => 2000000, 'description' => 'Cấp bậc Bạch Kim'],
        ];

        foreach ($defaultLevels as $ld) {
            $level = UserLevel::updateOrCreate(['name' => $ld['name']], array_merge($ld, ['is_active' => true]));
            LevelPriceDefault::firstOrCreate(['level' => $level->name], [
                'level' => $level->name,
                'price_increase_percent' => 0,
                'is_active' => true,
            ]);
        }
    }

    private function errorResponse($request, $message, $code = 400, $redirect = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'error', 'message' => $message], $code);
        }
        return back()->with('error', $message);
    }

    private function successResponse($request, $message, $redirect)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success', 'message' => $message, 'redirect' => $redirect]);
        }
        return redirect($redirect)->with('success', $message);
    }

    /**
     * Tạo các template Telegram mặc định
     */
    private function createTelegramTemplates()
    {
        $templates = [
            [
                'type' => 'register',
                'template' => "👤 **Thông báo đăng ký tài khoản mới**\n\n🆕 **Người dùng mới:** {username}\n📧 **Email:** {email}\n🌐 **Tên miền:** {domain}\n💻 **Địa chỉ IP:** {ip}\n🕒 **Thời gian:** {time}\n📱 **Thiết bị:** {device}\n\nChào mừng thành viên mới đến với hệ thống! 🎉",
                'enabled' => true,
            ],
            [
                'type' => 'login',
                'template' => "🔐 **Thông báo đăng nhập**\n\n👤 **Người dùng:** {username}\n📧 **Email:** {email}\n🌐 **Tên miền:** {domain}\n💻 **Địa chỉ IP:** {ip}\n🕒 **Thời gian:** {time}\n📱 **Thiết bị:** {device}\n\nNgười dùng đã đăng nhập vào hệ thống.",
                'enabled' => true,
            ],
            [
                'type' => 'deposit',
                'template' => "📢 **THÔNG BÁO GIAO DỊCH NẠP TIỀN MỚI**\n\n🕒 **Thời gian:** {time}\n👤 **Người dùng:** {username}\n💳 **Phương thức thanh toán:** {method}\n💰 **Số tiền nạp:** {amount}\n🔗 **Mã giao dịch:** {trans_id}\n🌐 **Tên miền:** {domain}\n\nCảm ơn bạn đã sử dụng dịch vụ của chúng tôi! Nếu có bất kỳ câu hỏi nào, vui lòng liên hệ với bộ phận hỗ trợ.",
                'enabled' => true,
            ],
            [
                'type' => 'order_api',
                'template' => "📦 **Đơn hàng mới từ API** 📦\n\n🆔 **Mã giao dịch:** `{trans_id}`\n👤 **Người dùng:** `{username}`\n🌐 **Tên miền:** `{domain}`\n🛠️ **Dịch vụ:** `{service}`\n🏢 **Nhà cung cấp:** `{supplier}`\n🔗 **Liên kết:** `{link}`\n💬 **Ghi chú:** `{comment}`\n🔢 **Số lượng:** `{quantity}`\n💵 **Thanh toán:** `{pay}`\n🌍 **Địa chỉ IP:** `{ip}`\n⏰ **Thời gian:** `{time}`",
                'enabled' => true,
            ],
            [
                'type' => 'refund',
                'template' => "💸 **Thông báo hoàn tiền**\n\n👤 **Người dùng:** {username}\n🧾 **Mã đơn hàng:** {trans_id}\n🛠️ **Dịch vụ:** {service}\n💰 **Số tiền hoàn:** {amount}\n🌐 **Tên miền:** {domain}\n🕒 **Thời gian:** {time}\n\nĐơn hàng đã được hoàn tiền thành công!",
                'enabled' => true,
            ],
            [
                'type' => 'refill',
                'template' => "🔄 **Thông báo bảo hành đơn hàng**\n\n👤 **Người dùng:** {username}\n🧾 **Mã đơn hàng:** {trans_id}\n🛠️ **Dịch vụ:** {service}\n🔄 **Số lần bảo hành:** {quantity}\n🌐 **Tên miền:** {domain}\n🕒 **Thời gian:** {time}\n\nĐơn hàng đã được bảo hành thành công!",
                'enabled' => true,
            ],
            [
                'type' => 'affiliate_withdraw',
                'template' => "🎉 **Yêu cầu rút hoa hồng mới** 🎉\n\n🔹 **Tài khoản:** {username}\n🔹 **Số tiền rút:** {amount} VND\n🔹 **Ngân hàng:** {bank}\n🔹 **Số tài khoản:** {account_number}\n🔹 **Tên tài khoản:** {account_name}\n🔹 **Thời gian yêu cầu:** {time}\n🔹 **Địa chỉ IP:** {ip}\n\nVui lòng xử lý yêu cầu này trong thời gian sớm nhất! 🚀\n\n🌐 **Tên miền:** {domain}",
                'enabled' => true,
            ],
            [
                'type' => 'ticket_new',
                'template' => "📢 **Thông báo Ticket Mới** 📢\n\n🔹 **Tên miền:** `{domain}`\n🔹 **Người gửi:** `{username}`\n🔹 **Chủ đề:** `{subject}`\n🔹 **Nội dung:** `{content}`\n🔹 **Trạng thái:** `{status}`\n🔹 **Danh mục:** `{category}`\n🔹 **Địa chỉ IP:** `{ip}`\n🔹 **Thời gian tạo:** `{time}`\n🔹 **Thiết bị:** `{device}`\n\n💼 Cảm ơn bạn đã hỗ trợ! Hãy xử lý ticket này sớm nhất có thể.",
                'enabled' => true,
            ],
            [
                'type' => 'ticket_user_reply',
                'template' => "📩 **Người dùng đã phản hồi ticket của họ!**\n\n👤 **Từ:** {username}\n📝 **Chủ đề:** {subject}\n💬 **Nội dung:** {message}\n📂 **Danh mục:** {category}\n🌐 **Địa chỉ IP:** {ip}\n🕒 **Thời gian:** {time}\n📱 **Thiết bị:** {device}\n\nVui lòng kiểm tra và xử lý kịp thời! ✨",
                'enabled' => true,
            ],
        ];

        foreach ($templates as $template) {
            TelegramTemplate::updateOrCreate(
                ['type' => $template['type']],
                $template
            );
        }
    }

    /**
     * Đồng bộ dịch vụ từ site mẹ
     */
    private function syncServicesFromMotherSite($site)
    {
        $mainSiteDomain = DomainResolver::mainDomain();
        $apiKey = $site->mother_api_key;

        if (!$mainSiteDomain || !$apiKey)
            return;

        // Chuẩn hóa URL API
        $apiUrl = $mainSiteDomain;
        if (!str_starts_with($apiUrl, 'http')) {
            $apiUrl = 'https://' . $apiUrl;
        }
        $apiUrl = rtrim($apiUrl, '/') . '/api/v2';

        try {
            // 1. Tạo Provider là Site Mẹ
            $provider = Provider::updateOrCreate([
                'domain' => $mainSiteDomain
            ], [
                'name' => 'Hệ thống mẹ (' . $mainSiteDomain . ')',
                'api_key' => $apiKey,
                'currency' => 'VND', // Site mẹ dùng VND
                'exchange_rate' => 1,
                'is_active' => true,
            ]);

            // 2. Gọi API lấy danh sách dịch vụ
            $response = Http::get($apiUrl, [
                'key' => $apiKey,
                'action' => 'services'
            ]);

            if ($response->successful()) {
                $services = $response->json();
                if (is_array($services)) {
                    foreach ($services as $s) {
                        // Tìm hoặc tạo Platform
                        $platform = Platform::firstOrCreate([
                            'name' => $s['platform'] ?? 'Other'
                        ], [
                            'is_active' => true,
                            'order' => 0
                        ]);

                        // Tìm hoặc tạo Category
                        $category = Category::firstOrCreate([
                            'name' => $s['category'] ?? 'General',
                            'platform_id' => $platform->id
                        ], [
                            'is_active' => true,
                            'order' => 0
                        ]);

                        // Chuyển đổi rate từ USD sang VND (vì API Site Mẹ trả về USD)
                        $usdRate = $site->usd_exchange_rate ?: 25000;
                        $rateVnd = round($s['rate'] * $usdRate);

                        // Tạo Service
                        Service::updateOrCreate([
                            'site_id' => $site->id,
                            'service_id' => $s['service'], // ID dịch vụ trên site mẹ
                            'provider_id' => $provider->id
                        ], [
                            'category_id' => $category->id,
                            'name' => $s['name'],
                            'desc' => $s['desc'] ?? '',
                            'type' => $s['type'] ?? 'Default',
                            'rate' => $rateVnd,
                            'min' => $s['min'] ?? 10,
                            'max' => $s['max'] ?? 1000000,
                            'refill' => $s['refill'] ?? false,
                            'cancel' => $s['cancel'] ?? false,
                            'dripfeed' => $s['dripfeed'] ?? false,
                            'is_active' => true,
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Lỗi đồng bộ dịch vụ site con: ' . $e->getMessage());
        }
    }
}
