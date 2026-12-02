<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\FileUploadHelper;
use App\Helpers\HtmlSanitizer;
use App\Helpers\ZaloHelper;
use App\Models\Site;
use App\Models\TelegramTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SystemSettingsController extends Controller
{
    public function updatePage(Request $request)
    {
        $site = $request->attributes->get('site') ?? Site::getCurrentSite();
        abort_unless($site && $site->main_site, 403);

        return Inertia::render('Admin/SystemUpdate', [
            'currentVersion' => config('updater.version', '1.0.0'),
            'checkUrl' => route('admin.system-settings.check-update'),
            'runUrl' => route('admin.system-settings.run-update'),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'history' => app(\App\Services\UpdateService::class)->getUpdateHistory(),
        ]);
    }

    public function updateHistory(\App\Services\UpdateService $service)
    {
        return response()->json(['status' => 'success', 'history' => $service->getUpdateHistory()]);
    }

    public function restoreUpdate(Request $request, int $index, \App\Services\UpdateService $service)
    {
        try { $service->restoreUpdate($index); return response()->json(['status' => 'success', 'message' => 'Đã khôi phục phiên bản.']); }
        catch (\Throwable $e) { report($e); return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422); }
    }

    public function deleteUpdateHistory(Request $request, \App\Services\UpdateService $service, ?int $index = null)
    {
        $service->deleteUpdateHistory($index); return response()->json(['status' => 'success', 'message' => 'Đã xóa lịch sử cập nhật.']);
    }
    /** Trang cấu hình hệ thống */
    public function index(Request $request)
    {
        $site = $request->attributes->get('site');
        if (!$site) {
            $site = Site::getCurrentSite();
        }

        if (!$site) {
            return redirect()->route('admin.dashboard')->with('error', 'Không tìm thấy cấu hình website.');
        }

        $safeFields = [
            'site_name', 'site_description', 'site_keywords', 'site_author', 'seo_title',
            'logo', 'banner', 'favicon', 'og_title', 'og_description', 'og_image',
            'twitter_card', 'twitter_title', 'twitter_description', 'twitter_image',
            'admin_name', 'admin_email', 'admin_phone', 'admin_facebook', 'admin_zalo', 'admin_telegram', 'telegram_announcement_channel', 'telegram_announcement_embed_url', 'telegram_announcement_enabled',
            'recaptcha_enabled', 'recaptcha_site_key', 'smtp_enabled', 'smtp_host', 'smtp_port',
            'smtp_username', 'smtp_encryption', 'smtp_from_address', 'smtp_from_name', 'resend_enabled',
            'google_login_enabled', 'google_client_id', 'zalo_login_enabled', 'zalo_app_id',
            'custom_script_header', 'custom_script_body', 'custom_script_footer', 'telegram_chat_id',
            'telegram_enabled', 'zalo_chat_id', 'zalo_webhook_url', 'zalo_enabled',
            'openai_enabled', 'openai_model',
            'child_panel_enabled', 'child_panel_monthly_price', 'child_panel_nameserver1',
            'child_panel_nameserver2', 'support_popup_enabled', 'usd_exchange_rate',
            'alert_notification', 'modal_notification', 'alert_notification_enabled',
            'modal_notification_enabled', 'max_login_attempts_ip', 'max_login_attempts_account',
            'max_api_key_attempts_ip', 'max_2fa_attempts_ip', 'max_otp_attempts_ip',
            'max_deposit_attempts_ip', 'max_password_reset_attempts_ip',
            'max_api_whitelist_attempts_ip', 'max_admin_panel_attempts_ip',
            'max_register_accounts_per_ip', 'admin_single_ip', 'admin_single_device',
            'client_single_device', 'terms_of_service', 'custom_auth_template',
            'maintenance_enabled', 'max_maintenance_login_attempts_ip',
            'payment_pin_required', 'email_verification_required', 'terms_acceptance_required',
            'landing_page_theme', 'enable_landing_page', 'mobile_footer_enabled',
            'landing_hero_badge', 'landing_hero_title', 'landing_hero_subtitle',
        ];

        $templateMeta = [
            'register' => ['description' => 'Đăng ký tài khoản mới', 'variables' => '{domain}, {username}, {email}, {ip}, {time}, {device}'],
            'login' => ['description' => 'Đăng nhập', 'variables' => '{domain}, {username}, {email}, {ip}, {time}, {device}'],
            'deposit' => ['description' => 'Nạp tiền', 'variables' => '{domain}, {username}, {trans_id}, {method}, {amount}, {time}'],
            'order_api' => ['description' => 'Đơn hàng mới', 'variables' => '{domain}, {username}, {trans_id}, {supplier}, {service}, {link}, {comment}, {quantity}, {pay}, {old_balance}, {new_balance}, {ip}, {time}'],
            'refund' => ['description' => 'Hoàn tiền', 'variables' => '{domain}, {username}, {trans_id}, {service}, {amount}, {time}'],
            'refill' => ['description' => 'Bảo hành đơn hàng', 'variables' => '{domain}, {username}, {trans_id}, {service}, {quantity}, {time}'],
            'affiliate_withdraw' => ['description' => 'Rút số dư hoa hồng', 'variables' => '{domain}, {username}, {bank}, {account_number}, {account_name}, {amount}, {ip}, {time}'],
            'ticket_new' => ['description' => 'Ticket mới', 'variables' => '{domain}, {username}, {subject}, {content}, {status}, {category}, {ip}, {time}, {device}'],
            'ticket_user_reply' => ['description' => 'Khách trả lời ticket', 'variables' => '{domain}, {username}, {subject}, {message}, {category}, {ip}, {time}, {device}'],
        ];
        $storedTemplates = TelegramTemplate::whereIn('type', array_keys($templateMeta))->get()->keyBy('type');
        $telegramTemplates = collect($templateMeta)->map(function ($meta, $type) use ($storedTemplates) {
            $template = $storedTemplates->get($type);
            return array_merge($meta, ['type' => $type, 'template' => $template?->template ?? '', 'enabled' => (bool) ($template?->enabled ?? false)]);
        })->values();
        return Inertia::render('Admin/SystemSettings', [
            'settings' => array_merge($site->only($safeFields), [
                'has_recaptcha_secret_key' => filled($site->recaptcha_secret_key),
                'has_smtp_password' => filled($site->smtp_password),
                'has_resend_api_key' => filled($site->resend_api_key),
                'has_resend_webhook_secret' => filled($site->resend_webhook_secret),
                'has_google_client_secret' => filled($site->google_client_secret),
                'has_zalo_secret_key' => filled($site->zalo_secret_key),
                'has_telegram_bot_token' => filled($site->telegram_bot_token),
                'has_zalo_bot_token' => filled($site->zalo_bot_token),
                'has_zalo_webhook_secret_token' => filled($site->zalo_webhook_secret_token),
                'has_cron_job_secret' => filled($site->cron_job_secret),
                'has_openai_api_key' => filled($site->openai_api_key),
            ]),
            'telegramTemplates' => $telegramTemplates,
            'isMainSite' => (bool) $site->main_site,
            'currentVersion' => config('updater.version', '1.0'),
            'config' => [
                'updateUrl' => route('admin.system-settings.update'),
                'checkUpdateUrl' => route('admin.system-settings.check-update'),
                'runUpdateUrl' => route('admin.system-settings.run-update'),
                'previewUrl' => route('admin.system-settings.preview-auth'),
                'googleCallbackUrl' => route('google.callback'),
                'zaloCallbackUrl' => route('zalo.callback'),
                'cronUrl' => url('/CronJobs/Status'),
            ],
        ]);
    }

    /** Lưu cấu hình hệ thống */
    public function update(Request $request)
    {
        $site = $request->attributes->get('site');
        if (!$site) {
            $site = Site::getCurrentSite();
        }

        if (!$site) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không tìm thấy cấu hình website.'
                ], 404);
            }
            return back()->with('error', 'Không tìm thấy cấu hình website.');
        }

        // Kiểm tra file upload errors trước validation
        // (PHP có thể reject file lớn trước khi Laravel validate)
        foreach (['logo', 'banner', 'favicon', 'og_image', 'twitter_image'] as $fileField) {
            if ($request->hasFile($fileField)) {
                $file = $request->file($fileField);
                if (!$file->isValid()) {
                    $errorCode = $file->getError();
                    $errorMsg = match ($errorCode) {
                        UPLOAD_ERR_INI_SIZE => "File {$fileField} quá lớn (vượt quá giới hạn " . ini_get('upload_max_filesize') . " của server).",
                        UPLOAD_ERR_FORM_SIZE => "File {$fileField} quá lớn (vượt quá giới hạn form).",
                        UPLOAD_ERR_PARTIAL => "File {$fileField} chỉ được upload một phần.",
                        UPLOAD_ERR_NO_TMP_DIR => "Server thiếu thư mục tạm. Liên hệ quản trị viên.",
                        UPLOAD_ERR_CANT_WRITE => "Server không thể ghi file. Liên hệ quản trị viên.",
                        default => "File {$fileField} upload thất bại (mã lỗi: {$errorCode}).",
                    };
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json(['status' => 'error', 'message' => $errorMsg], 422);
                    }
                    return back()->with('error', $errorMsg)->withInput();
                }
            }
        }

        $request->validate([
            'site_name' => 'nullable|string|max:255',
            'site_description' => 'nullable|string|max:500',
            'site_keywords' => 'nullable|string|max:255',
            'site_author' => 'nullable|string|max:255',
            'seo_title' => 'nullable|string|max:255',
            'custom_script_header' => 'nullable|string',
            'custom_script_body' => 'nullable|string',
            'custom_script_footer' => 'nullable|string',
            'logo' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp,ico|max:20480',
            'banner' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp|max:20480',
            'favicon' => 'nullable|file|mimes:ico,png,jpg,webp,svg|max:20480',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:500',
            'og_image' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp|max:20480',
            'twitter_card' => 'nullable|string|in:summary,summary_large_image',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string|max:500',
            'twitter_image' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp|max:20480',
            'admin_name' => 'nullable|string|max:255',
            'admin_email' => 'nullable|email|max:255',
            'admin_phone' => 'nullable|string|max:20',
            'admin_facebook' => 'nullable|string|max:255',
            'admin_zalo' => 'nullable|string|max:20',
            'admin_telegram' => 'nullable|string|max:255',
            'telegram_announcement_channel' => 'nullable|string|max:255',
            'telegram_announcement_embed_url' => 'nullable|url|max:500',
            'recaptcha_enabled' => 'nullable',
            'recaptcha_site_key' => 'nullable|string|max:255',
            'recaptcha_secret_key' => 'nullable|string|max:255',
            'smtp_enabled' => 'nullable',
            'smtp_host' => 'nullable|string|max:255',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_username' => 'nullable|string|max:255',
            'smtp_password' => 'nullable|string|max:255',
            'smtp_encryption' => 'nullable|string|in:tls,ssl',
            'smtp_from_address' => 'nullable|email|max:255',
            'smtp_from_name' => 'nullable|string|max:255',
            'resend_enabled' => 'nullable',
            'resend_api_key' => 'nullable|string|max:255',
            'resend_webhook_secret' => 'nullable|string|max:255',
            'google_login_enabled' => 'nullable',
            'google_client_id' => 'nullable|string|max:255',
            'google_client_secret' => 'nullable|string|max:255',
            'zalo_login_enabled' => 'nullable',
            'zalo_app_id' => 'nullable|string|max:255',
            'zalo_secret_key' => 'nullable|string|max:255',
            // Telegram
            'telegram_bot_token' => 'nullable|string|max:500',
            'telegram_chat_id' => 'nullable|string|max:255',
            'telegram_enabled' => 'nullable',
            'openai_enabled' => 'nullable',
            'openai_api_key' => 'nullable|string|max:500',
            'openai_model' => 'nullable|string|max:100|regex:/^[a-zA-Z0-9._-]+$/',
            'zalo_bot_token' => 'nullable|string|max:500',
            'zalo_chat_id' => 'nullable|string|max:255',
            'zalo_webhook_url' => 'nullable|string|max:500',
            'zalo_webhook_secret_token' => 'nullable|string|max:256',
            'zalo_enabled' => 'nullable',
            // Widget
            'support_popup_enabled' => 'nullable',
            // Child Panel
            'child_panel_enabled' => 'nullable',
            'child_panel_monthly_price' => 'nullable|integer|min:0',
            'child_panel_nameserver1' => 'nullable|string|max:255',
            'child_panel_nameserver2' => 'nullable|string|max:255',
            // Tỷ giá USD
            'usd_exchange_rate' => 'nullable|numeric|min:0.0001',
            // Bảo mật
            'max_login_attempts_ip' => 'nullable|integer|min:1',
            'max_login_attempts_account' => 'nullable|integer|min:1',
            'max_api_key_attempts_ip' => 'nullable|integer|min:1',
            'max_2fa_attempts_ip' => 'nullable|integer|min:1',
            'max_otp_attempts_ip' => 'nullable|integer|min:1',
            'max_deposit_attempts_ip' => 'nullable|integer|min:1',
            'max_password_reset_attempts_ip' => 'nullable|integer|min:1',
            'max_api_whitelist_attempts_ip' => 'nullable|integer|min:1',
            'max_admin_panel_attempts_ip' => 'nullable|integer|min:1',
            'max_register_accounts_per_ip' => 'nullable|integer|min:1',
            'cron_job_secret' => 'nullable|string|max:255',
            'admin_single_ip' => 'nullable',
            'admin_single_device' => 'nullable',
            'client_single_device' => 'nullable',
            'terms_of_service' => 'nullable|string',
            'custom_auth_template' => 'nullable|string|in:default,custom1',
            'maintenance_enabled' => 'nullable',
            'max_maintenance_login_attempts_ip' => 'nullable|integer|min:1',
            'payment_pin_required' => 'nullable',
            'email_verification_required' => 'nullable',
            'terms_acceptance_required' => 'nullable',
            'landing_page_theme' => 'nullable|string|in:landing1,landing2,landing3,landing4,landing5,landing6,landing7,landing8',
            'enable_landing_page' => 'nullable',
            'mobile_footer_enabled' => 'nullable',
            'landing_hero_badge' => 'nullable|string|max:500',
            'landing_hero_title' => 'nullable|string|max:500',
            'landing_hero_subtitle' => 'nullable|string',
        ], [
            'logo.mimes' => 'Logo phải là file ảnh (jpeg, png, jpg, gif, svg, webp, ico)',
            'logo.max' => 'Logo không được vượt quá 20MB',
            'banner.mimes' => 'Banner phải là file ảnh (jpeg, png, jpg, gif, svg, webp)',
            'banner.max' => 'Banner không được vượt quá 20MB',
            'favicon.mimes' => 'Favicon phải là file ảnh (ico, png, jpg, webp, svg)',
            'favicon.max' => 'Favicon không được vượt quá 20MB',
        ]);

        $data = $request->only([
            'site_name',
            'site_description',
            'site_keywords',
            'site_author',
            'seo_title',
            'og_title',
            'og_description',
            'twitter_card',
            'twitter_title',
            'twitter_description',
            'admin_name',
            'admin_email',
            'admin_phone',
            'admin_facebook',
            'admin_zalo',
            'admin_telegram',
            'telegram_announcement_channel',
            'telegram_announcement_embed_url',
            'telegram_announcement_enabled',
            'recaptcha_site_key',
            'recaptcha_secret_key',
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'smtp_encryption',
            'smtp_from_address',
            'smtp_from_name',
            'resend_api_key',
            'resend_webhook_secret',
            'google_client_id',
            'google_client_secret',
            'zalo_app_id',
            'zalo_secret_key',
            'custom_script_header',
            'custom_script_body',
            'custom_script_footer',
            'telegram_bot_token',
            'telegram_chat_id',
            'openai_enabled',
            'openai_api_key',
            'openai_model',
            'child_panel_monthly_price',
            'child_panel_nameserver1',
            'child_panel_nameserver2',
            'usd_exchange_rate',
            'alert_notification',
            'modal_notification',
            'alert_notification_enabled',
            'modal_notification_enabled',
            'max_login_attempts_ip',
            'max_login_attempts_account',
            'max_api_key_attempts_ip',
            'max_2fa_attempts_ip',
            'max_otp_attempts_ip',
            'max_deposit_attempts_ip',
            'max_password_reset_attempts_ip',
            'max_api_whitelist_attempts_ip',
            'max_admin_panel_attempts_ip',
            'max_register_accounts_per_ip',
            'cron_job_secret',
            'admin_single_ip',
            'admin_single_device',
            'client_single_device',
            'terms_of_service',
            'custom_auth_template',
            'maintenance_enabled',
            'max_maintenance_login_attempts_ip',
            'payment_pin_required',
            'email_verification_required',
            'terms_acceptance_required',
            'landing_page_theme',
            'enable_landing_page',
            'mobile_footer_enabled',
            'landing_hero_badge',
            'landing_hero_title',
            'landing_hero_subtitle',
        ]);

        foreach (['landing_hero_badge', 'landing_hero_title', 'landing_hero_subtitle'] as $heroField) {
            if (isset($data[$heroField]) && is_string($data[$heroField])) {
                $clean = trim(strip_tags($data[$heroField]));
                $data[$heroField] = $clean !== '' ? $clean : null;
            }
        }

        foreach ([
            'recaptcha_secret_key', 'smtp_password', 'resend_api_key', 'resend_webhook_secret',
            'google_client_secret', 'zalo_secret_key', 'telegram_bot_token', 'zalo_bot_token',
            'zalo_webhook_secret_token', 'cron_job_secret',
            'openai_api_key',
        ] as $secretField) {
            if (!$request->filled($secretField)) {
                unset($data[$secretField]);
            }
        }
        // Upload file vào public/uploads (đường dẫn tuyệt đối)
        $uploadPath = public_path('uploads');
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Xóa file cũ
        if ($request->hasFile('logo')) {
            $logo = $request->file('logo');
            $validation = FileUploadHelper::validateAndSanitize($logo, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'Logo: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($logo, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                FileUploadHelper::deleteFile($site->logo);
                $data['logo'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file logo.')->withInput();
            }
        }

        if ($request->hasFile('banner')) {
            $banner = $request->file('banner');
            $validation = FileUploadHelper::validateAndSanitize($banner, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'Banner: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($banner, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                FileUploadHelper::deleteFile($site->banner);
                $data['banner'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file banner.')->withInput();
            }
        }

        if ($request->hasFile('favicon')) {
            $favicon = $request->file('favicon');
            $validation = FileUploadHelper::validateAndSanitize($favicon, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'Favicon: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($favicon, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                FileUploadHelper::deleteFile($site->favicon);
                $data['favicon'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file favicon.')->withInput();
            }
        }

        if ($request->hasFile('og_image')) {
            $ogImage = $request->file('og_image');
            $validation = FileUploadHelper::validateAndSanitize($ogImage, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'OG Image: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($ogImage, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                FileUploadHelper::deleteFile($site->og_image);
                $data['og_image'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file OG image.')->withInput();
            }
        }


        if ($request->hasFile('twitter_image')) {
            $twitterImage = $request->file('twitter_image');
            $validation = FileUploadHelper::validateAndSanitize($twitterImage, 'image', 20480);
            if (!$validation['valid']) {
                return back()->with('error', 'Twitter Image: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($twitterImage, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                FileUploadHelper::deleteFile($site->twitter_image);
                $data['twitter_image'] = '/uploads/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file Twitter image.')->withInput();
            }
        }

        // Chuyển giá trị boolean từ request
        $data['recaptcha_enabled'] = $request->boolean('recaptcha_enabled');
        $data['smtp_enabled'] = $request->boolean('smtp_enabled');
        $data['resend_enabled'] = $request->boolean('resend_enabled');
        $data['google_login_enabled'] = $request->boolean('google_login_enabled');
        $data['zalo_login_enabled'] = $request->boolean('zalo_login_enabled');
        $data['telegram_enabled'] = $request->boolean('telegram_enabled');
        $data['openai_enabled'] = $request->boolean('openai_enabled');
        $data['zalo_enabled'] = $request->boolean('zalo_enabled');
        $data['support_popup_enabled'] = $request->boolean('support_popup_enabled');
        $data['telegram_announcement_enabled'] = $request->boolean('telegram_announcement_enabled');

        // Chỉ cập nhật child_panel_enabled nếu có trong request
        if ($request->has('child_panel_enabled')) {
            $data['child_panel_enabled'] = $request->boolean('child_panel_enabled');
        }

        $data['alert_notification_enabled'] = $request->boolean('alert_notification_enabled');
        $data['modal_notification_enabled'] = $request->boolean('modal_notification_enabled');

        // Các giá trị boolean cho bảo mật
        $data['admin_single_ip'] = $request->boolean('admin_single_ip');
        $data['admin_single_device'] = $request->boolean('admin_single_device');
        $data['client_single_device'] = $request->boolean('client_single_device');
        $data['maintenance_enabled'] = $request->boolean('maintenance_enabled');
        $data['payment_pin_required'] = $request->boolean('payment_pin_required');
        $data['email_verification_required'] = $request->boolean('email_verification_required');
        $data['terms_acceptance_required'] = $request->boolean('terms_acceptance_required');
        $data['enable_landing_page'] = $request->boolean('enable_landing_page');
        $data['mobile_footer_enabled'] = $request->boolean('mobile_footer_enabled');

        // Làm sạch HTML để chống XSS
        if (isset($data['alert_notification'])) {
            $data['alert_notification'] = HtmlSanitizer::sanitizeForDisplay($data['alert_notification']);
        }
        if (isset($data['modal_notification'])) {
            $data['modal_notification'] = HtmlSanitizer::sanitizeForDisplay($data['modal_notification']);
        }

        // Làm sạch script tùy chỉnh (giữ script, bỏ nội dung nguy hiểm)
        if (isset($data['custom_script_header'])) {
            $data['custom_script_header'] = HtmlSanitizer::sanitizeCustomScript($data['custom_script_header']);
        }
        if (isset($data['custom_script_body'])) {
            $data['custom_script_body'] = HtmlSanitizer::sanitizeCustomScript($data['custom_script_body']);
        }
        if (isset($data['custom_script_footer'])) {
            $data['custom_script_footer'] = HtmlSanitizer::sanitizeCustomScript($data['custom_script_footer']);
        }

        // Cập nhật template Telegram
        if ($request->filled('telegram_bot_token')) {
            $data['telegram_bot_token'] = $request->input('telegram_bot_token');
        }
        if ($request->has('telegram_chat_id')) {
            $data['telegram_chat_id'] = $request->input('telegram_chat_id');
        }

        // Cài đặt Zalo Bot
        if ($request->filled('zalo_bot_token')) {
            $data['zalo_bot_token'] = $request->input('zalo_bot_token');
        }
        if ($request->has('zalo_chat_id')) {
            $data['zalo_chat_id'] = $request->input('zalo_chat_id');
        }
        if ($request->has('zalo_webhook_url')) {
            $data['zalo_webhook_url'] = $request->input('zalo_webhook_url');
        }
        if ($request->filled('zalo_webhook_secret_token')) {
            $data['zalo_webhook_secret_token'] = $request->input('zalo_webhook_secret_token');
        }

        // Đặt webhook Zalo nếu có token và URL
        if ($request->filled('zalo_bot_token') && $request->filled('zalo_webhook_url') && $request->filled('zalo_webhook_secret_token')) {
            $botToken = $request->input('zalo_bot_token');
            $webhookUrl = $request->input('zalo_webhook_url');
            $secretToken = $request->input('zalo_webhook_secret_token');

            if (!empty($botToken) && !empty($webhookUrl) && !empty($secretToken)) {
                try {
                    ZaloHelper::setWebhook($botToken, $webhookUrl, $secretToken);
                } catch (\Exception $e) {
                    // Bỏ qua lỗi
                }
            }
        }

        // Tự sinh URL webhook nếu chưa có nhưng đã có bot token
        if ($request->filled('zalo_bot_token') && !$request->filled('zalo_webhook_url')) {
            $botToken = $request->input('zalo_bot_token');
            if (!empty($botToken)) {
                $webhookUrl = url('/webhook/zalo');
                $data['zalo_webhook_url'] = $webhookUrl;
            }
        }

        // Kiểm tra đang bật chế độ bảo trì
        $wasMaintenanceEnabled = $site->maintenance_enabled ?? false;
        $isMaintenanceBeingEnabled = isset($data['maintenance_enabled']) && $data['maintenance_enabled'] && !$wasMaintenanceEnabled;

        $site->update($data);

        // Nếu bật bảo trì thì đăng xuất user hiện tại ngay
        // User khác sẽ bị chặn bởi middleware ở request tiếp theo
        if ($isMaintenanceBeingEnabled && $request->user()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Xóa toàn bộ session trong DB để đăng xuất mọi user
            if (config('session.driver') === 'database') {
                try {
                    DB::table('sessions')->truncate();
                } catch (\Exception $e) {
                    // Bỏ qua lỗi
                }
            }
        }

        // Cập nhật template Telegram
        if ($request->has('telegram_template')) {
            $templates = $request->input('telegram_template');
            $enabledTemplates = $request->input('telegram_template_enabled', []);

            foreach ($templates as $type => $template) {
                TelegramTemplate::updateOrCreate(
                    ['type' => $type],
                    [
                        'template' => $template,
                        'enabled' => isset($enabledTemplates[$type]) && $enabledTemplates[$type] == '1',
                    ]
                );
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật cài đặt hệ thống thành công!'
            ]);
        }

        return back()->with('success', 'Cập nhật cài đặt hệ thống thành công!');
    }


    /**
     * Preview auth template (bypass security headers for iframe)
     */
    public function previewAuthTemplate(Request $request)
    {
        $type = $request->get('type', 'login'); // login, register, forgot
        $template = $request->get('template', 'default'); // default, custom1

        // Lấy site
        $site = $request->attributes->get('site') ?? Site::getCurrentSite();

        if (!$site) {
            abort(404, 'Site not found');
        }

        // Clone site và set template cho preview (không sửa bản gốc)
        $previewSite = clone $site;
        if ($type === 'landing') {
            $previewSite->landing_page_theme = $template;
        } else {
            $previewSite->custom_auth_template = $template;
        }

        // Render view theo type và template
        if ($type === 'landing') {
            $validLandingThemes = ['landing1', 'landing2', 'landing3', 'landing4', 'landing5', 'landing6', 'landing7', 'landing8'];
            $landingTheme = in_array($template, $validLandingThemes)
                ? $template
                : ($previewSite->landing_page_theme ?? 'landing1');

            $stats = [
                'orders' => max(109168, \App\Models\Order::count()),
                'users' => max(4339, \App\Models\User::count()),
                'partners' => max(168, \App\Models\ChildPanel::count()),
            ];

            $landingProps = [
                'host' => $request->getHost(),
                'stats' => $stats,
                'site' => [
                    'site_name' => $previewSite->site_name ?? $previewSite->title ?? config('app.name'),
                    'title' => $previewSite->site_name ?? $previewSite->title ?? config('app.name'),
                    'logo' => $previewSite->logo ? asset($previewSite->logo) : null,
                    'favicon' => $previewSite->favicon ? asset($previewSite->favicon) : null,
                    'landing_hero_badge' => $previewSite->landing_hero_badge ?? null,
                    'landing_hero_title' => $previewSite->landing_hero_title ?? null,
                    'landing_hero_subtitle' => $previewSite->landing_hero_subtitle ?? null,
                ],
                'isPreview' => true,
            ];

            $component = match ($landingTheme) {
                'landing2', 'landing6' => 'Landing/Landing2',
                'landing3', 'landing7' => 'Landing/Landing3',
                'landing4', 'landing5', 'landing8' => 'Landing/Landing4',
                default => 'Landing/Landing1',
            };

            $response = Inertia::render($component, $landingProps)->toResponse($request);
            $response->headers->remove('X-Frame-Options');
            $response->headers->remove('Content-Security-Policy');
            $response->headers->set('Content-Security-Policy', "default-src 'self' 'unsafe-inline' 'unsafe-eval' data: blob: http: https:; frame-ancestors *; frame-src *;");
            return $response;
        }

        // View auth
        if ($template === 'custom1') {
            if ($type === 'register') {
                $view = 'auth.register1';
            } elseif ($type === 'forgot') {
                $view = 'auth.forgot-password1';
            } else {
                $view = 'auth.login1';
            }
        } else {
            // Template mặc định
            if ($type === 'register') {
                $view = 'auth.register';
            } elseif ($type === 'forgot') {
                $view = 'auth.forgot-password';
            } else {
                $view = 'auth.login';
            }
        }

        // Thêm tham số preview để tắt một số tính năng gây lỗi trong iframe
        if (!view()->exists($view)) {
            $view = $type === 'landing' ? 'landing.landing1' : match ($type) {
                'register' => 'auth.register',
                'forgot' => 'auth.forgot-password',
                default => 'auth.login',
            };
        }

        $response = response()->view($view, [
            'site' => $previewSite,
            'isPreview' => true // Đánh dấu đây là xem trước
        ]);

        // Bỏ header bảo mật chặn iframe
        $response->headers->remove('X-Frame-Options');
        $response->headers->remove('Content-Security-Policy');
        $response->headers->remove('X-Content-Type-Options');

        // CSP cho preview (cho phép nhúng iframe)
        $response->headers->set('Content-Security-Policy', "default-src 'self' 'unsafe-inline' 'unsafe-eval' data: blob: http: https:; frame-ancestors *; frame-src *;");

        return $response;
    }

    /**
     * Kiểm tra cập nhật hệ thống
     */
    public function apiCheckUpdate(Request $request, \App\Services\UpdateService $updateService)
    {
        $site = $request->attributes->get('site') ?? clone Site::getCurrentSite();
        if (!$site || !$site->main_site) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bạn không có quyền thực hiện chức năng này.'
            ], 403);
        }

        $data = $updateService->checkUpdate();
        $currentVersion = config('updater.version', '1.0');

        if ($data) {
            $hasUpdate = version_compare((string)$data['version'], (string)$currentVersion) > 0;
            return response()->json([
                'status' => 'success',
                'has_update' => $hasUpdate,
                'data' => $data,
                'current_version' => $currentVersion
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Không thể kết nối đến máy chủ cập nhật.'
        ]);
    }

    /**
     * Chạy cập nhật hệ thống
     */
    public function runUpdate(Request $request, \App\Services\UpdateService $updateService)
    {
        $site = $request->attributes->get('site') ?? clone Site::getCurrentSite();
        if (!$site || !$site->main_site) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bạn không có quyền thực hiện chức năng này.'
            ], 403);
        }

        $downloadUrl = $request->input('url');
        $newVersion = $request->input('version');

        if (!filter_var($downloadUrl, FILTER_VALIDATE_URL)
            || !in_array(parse_url($downloadUrl, PHP_URL_SCHEME), ['http', 'https'], true)
            || !preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][0-9A-Za-z.-]+)?$/', (string) $newVersion)) {
            return response()->json([
                'status' => 'error',
                'message' => 'URL hoặc phiên bản cập nhật không hợp lệ.'
            ], 422);
        }

        // Chạy cập nhật
        $result = $updateService->update($downloadUrl, $newVersion);

        return response()->json($result);
    }
}
