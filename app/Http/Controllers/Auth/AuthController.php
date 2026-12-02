<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use App\Models\User;
use App\Services\TelegramSecurityService;
use Inertia\Inertia;
use App\Models\Site;
use App\Models\BlockedIp;
use App\Helpers\ActivityLogger;
use App\Helpers\MailHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\SecurityHelper;
use App\Helpers\ZaloHelper;
use App\Jobs\SendLoginNotificationJob;
use App\Jobs\SendRegisterNotificationJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
// Removed SendLoginNotificationJob as notifications are now immediate

use App\View\Auth\AuthLoginViewDataBuilder;
use App\View\Auth\AuthRegisterViewDataBuilder;
use App\View\Auth\AuthForgotPasswordViewDataBuilder;
use App\View\Auth\AuthResetPasswordViewDataBuilder;

class AuthController extends Controller
{
    /**
     * Hiá»ƒn thá»‹ form Ä‘Äƒng nháº­p
     */
    public function showLoginForm(Request $request)
    {
        $site = Site::getCurrentSite();
        if (Auth::check()) {
            return redirect()->route($this->getRedirectRoute($site ?? null));
        }

        $data = (new AuthLoginViewDataBuilder())->build($site, $request);

        return Inertia::render('Auth/Login', $data);
    }

    /**
     * Xử lý đăng nhập
     */
    public function login(Request $request)
    {
        // Check if IP is blocked
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);

        if ($blocked) {
            $reason = $blocked->reason ?? 'Đăng nhập thất bại quá nhiều lần';
            return response()->json([
                'status' => 'error',
                'title' => 'IP bá»‹ cháº·n',
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: {$reason}",
            ], 403);
        }

        // Get site settings for reCAPTCHA
        $site = Site::getCurrentSite();

        // Validate reCAPTCHA if enabled
        if ($site && $site->recaptcha_enabled && $site->recaptcha_site_key && $site->recaptcha_secret_key) {
            $request->validate([
                'g-recaptcha-response' => 'required',
            ], [
                'g-recaptcha-response.required' => 'Vui lòng xác thực reCAPTCHA',
            ]);

            // Verify reCAPTCHA
            $recaptchaResponse = $request->input('g-recaptcha-response');
            $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
            $secretKey = $site->recaptcha_secret_key;

            $response = Http::withoutVerifying()->get($verifyUrl, [
                'secret' => $secretKey,
                'response' => $recaptchaResponse,
            ])->body();
            $responseData = json_decode($response);

            if (!$responseData || !$responseData->success) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Xác thực thất bại',
                    'message' => 'reCAPTCHA không hợp lệ. Vui lòng thử lại.',
                ], 422);
            }
        }

        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập',
            'password.required' => 'Vui lòng nhập mật khẩu',
        ]);

        // Tìm user bằng username
        $user = User::where('username', $request->username)->first();

        // Kiểm tra user và password
        if ($user && Hash::check($request->password, $user->password)) {
            // Kiểm tra user có bị ban không
            if ($user->is_banned) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Tài khoản bị cấm',
                    'message' => 'Bạn đã bị cấm khỏi hệ thống. Vui lòng liên hệ admin để được hỗ trợ.',
                ], 403);
            }
            // Kiểm tra nếu user có bật 2FA
            if ($user->two_factor_enabled && (($user->two_factor_method === 'telegram' && filled($user->telegram_chat_id)) || ($user->two_factor_method !== 'telegram' && $user->two_factor_secret))) {
                // Yêu cầu nhập mã 2FA
                // Lưu user ID vào session để xác minh sau
                $request->session()->put('login_2fa_user_id', $user->id);
                $request->session()->put('login_2fa_remember', $request->filled('remember'));
                if ($user->two_factor_method === 'telegram') {
                    try {
                        $code=app(TelegramSecurityService::class)->sendOtp($user,$site,'đăng nhập');
                        $request->session()->put('login_telegram_otp_hash',Hash::make($code));
                        $request->session()->put('login_telegram_otp_expires_at',now()->addMinutes(5)->timestamp);
                    } catch (\Throwable $e) { return response()->json(['message'=>'Không thể gửi mã Telegram: '.$e->getMessage()],422); }
                }

                return response()->json([
                    'status' => '2fa_required',
                    'method' => $user->two_factor_method,
                    'title' => 'Xác thực 2 yếu tố',
                    'message' => 'Vui lòng nhập mã xác thực từ Google Authenticator',
                ]);
            }

            // Reset failed login attempts on successful login
            SecurityHelper::resetAttempts($request, 'login', $user->id);
            SecurityHelper::resetAccountAttempts($user->id);

            // Đăng nhập bình thường nếu không có 2FA
            Auth::login($user, $request->filled('remember'));
            $request->session()->regenerate();

            // Log activity
            ActivityLogger::logLogin($user->id, $request, false);

            // Queue notifications; cron endpoint will process them.
            // Send notifications immediately (skipping cron queue)
            $this->sendLoginNotificationsImmediately($user, $site, $request);

            return response()->json([
                'status' => 'success',
                'title' => 'Thành công',
                'message' => 'Đăng nhập thành công!',
                'redirect' => route($this->getRedirectRoute($site ?? null)),
            ]);
        }

        // Track failed login attempts using SecurityHelper
        $userId = $user ? $user->id : null;
        $result = SecurityHelper::checkAndRecordAttempt($request, 'login', $userId);

        // Also check account attempts if user exists
        if ($user) {
            $accountResult = SecurityHelper::checkAccountAttempts($user->id, $site);
            if ($accountResult['blocked']) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Tài khoản bị khóa',
                    'message' => $accountResult['message'],
                ], 403);
            }
        }

        // If IP is blocked, return error
        if ($result['blocked']) {
            return response()->json([
                'status' => 'error',
                'title' => 'IP bá»‹ cháº·n',
                'message' => $result['message'],
            ], 403);
        }

        return response()->json([
            'status' => 'error',
            'title' => 'ÄÄƒng nháº­p tháº¥t báº¡i',
            'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác!' . ($result['remaining'] > 0 ? " (Còn {$result['remaining']} lần thử)" : ''),
        ], 422);
    }

    /**
     * Xử lý đăng nhập từ trang bảo trì (chỉ admin)
     */
    public function maintenanceLogin(Request $request)
    {
        // Check if IP is blocked
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);

        if ($blocked) {
            $reason = $blocked->reason ?? 'Đăng nhập thất bại quá nhiều lần';
            return response()->json([
                'status' => 'error',
                'title' => 'IP bá»‹ cháº·n',
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: {$reason}",
            ], 403);
        }

        // Get site settings
        $site = Site::getCurrentSite();

        // Validate input
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập',
            'password.required' => 'Vui lòng nhập mật khẩu',
        ]);

        // Find user by username
        $user = User::where('username', $request->username)->first();

        // Check user and password
        if ($user && Hash::check($request->password, $user->password)) {
            // Only allow admin to login during maintenance
            if ($user->role !== 'admin') {
                // Track failed maintenance login attempts (non-admin trying to login)
                $result = SecurityHelper::checkAndRecordAttempt($request, 'maintenance_login', $user->id);
                if ($result['blocked']) {
                    return response()->json([
                        'status' => 'error',
                        'title' => 'IP bá»‹ cháº·n',
                        'message' => $result['message'],
                    ], 403);
                }
                return response()->json([
                    'status' => 'error',
                    'title' => 'Không có quyền',
                    'message' => 'Chỉ quản trị viên mới có thể đăng nhập trong chế độ bảo trì.',
                ], 403);
            }

            // Check if user is banned
            if ($user->is_banned) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Tài khoản bị cấm',
                    'message' => 'Tài khoản của bạn đã bị cấm. Vui lòng liên hệ admin để được hỗ trợ.',
                ], 403);
            }

            // Check if user has 2FA enabled
            if ($user->two_factor_enabled && $user->two_factor_secret) {
                // Yêu cầu nhập mã 2FA
                // Lưu user ID vào session để xác minh sau
                $request->session()->put('maintenance_2fa_user_id', $user->id);
                $request->session()->put('maintenance_2fa_remember', $request->filled('remember'));

                return response()->json([
                    'status' => '2fa_required',
                    'title' => 'Xác thực 2 yếu tố',
                    'message' => 'Vui lòng nhập mã xác thực từ Google Authenticator',
                ]);
            }

            // Reset failed login attempts on successful login
            SecurityHelper::resetAttempts($request, 'maintenance_login', $user->id);

            // Login the admin user
            Auth::login($user, $request->filled('remember'));
            $request->session()->regenerate();

            // Log activity
            ActivityLogger::logLogin($user->id, $request, false);

            // Queue notifications; cron endpoint will process them.
            // Send notifications immediately
            $this->sendLoginNotificationsImmediately($user, $site, $request);

            return response()->json([
                'status' => 'success',
                'title' => 'Thành công',
                'message' => 'Đăng nhập thành công!',
                'redirect' => route('admin.dashboard'),
            ]);
        }

        // Track failed maintenance login attempts
        $userId = $user ? $user->id : null;
        $result = SecurityHelper::checkAndRecordAttempt($request, 'maintenance_login', $userId);

        // If IP is blocked, return error
        if ($result['blocked']) {
            return response()->json([
                'status' => 'error',
                'title' => 'IP bá»‹ cháº·n',
                'message' => $result['message'],
            ], 403);
        }

        return response()->json([
            'status' => 'error',
            'title' => 'ÄÄƒng nháº­p tháº¥t báº¡i',
            'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác!' . ($result['remaining'] > 0 ? " (Còn {$result['remaining']} lần thử)" : ''),
        ], 422);
    }

    /**
     * Xác minh mã 2FA cho maintenance login
     */
    public function verify2FAMaintenance(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ], [
            'code.required' => 'Vui lòng nhập mã xác thực',
            'code.size' => 'Mã xác thực phải có 6 chữ số',
        ]);

        // Láº¥y user ID tá»« session (maintenance specific)
        $userId = $request->session()->get('maintenance_2fa_user_id');
        $remember = $request->session()->get('maintenance_2fa_remember', false);

        if (!$userId) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
            ], 422);
        }

        $user = User::find($userId);

        if (!$user || !$user->two_factor_enabled || !$user->two_factor_secret) {
            // Xóa session nếu user không hợp lệ
            $request->session()->forget(['maintenance_2fa_user_id', 'maintenance_2fa_remember']);

            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Tài khoản không hợp lệ hoặc chưa bật 2FA.',
            ], 422);
        }

        // Only allow admin to verify 2FA during maintenance
        if ($user->role !== 'admin') {
            $request->session()->forget(['maintenance_2fa_user_id', 'maintenance_2fa_remember']);

            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Chỉ quản trị viên mới có thể đăng nhập trong chế độ bảo trì.',
            ], 403);
        }

        // Check if IP is blocked
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'IP bá»‹ cháº·n',
                    'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật'),
                ], 403);
            }
            return response()->view('errors.403', [
                'errorMessage' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật'),
                'errorTitle' => 'IP bá»‹ cháº·n',
                'isIpBlocked' => true,
            ], 403);
        }

        // Xác minh mã 2FA
        $google2fa = app('pragmarx.google2fa');
        $valid = $google2fa->verifyKey($user->two_factor_secret, $request->code, 2);

        if (!$valid) {
            // Track failed 2FA/OTP attempts
            $result = SecurityHelper::checkAndRecordAttempt($request, 'otp', $user->id);
            if ($result['blocked']) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status' => 'error',
                        'title' => 'IP bá»‹ cháº·n',
                        'message' => $result['message'],
                    ], 403);
                }
                return response()->view('errors.403', [
                    'errorMessage' => $result['message'],
                    'errorTitle' => 'IP bá»‹ cháº·n',
                    'isIpBlocked' => true,
                ], 403);
            }

            return response()->json([
                'status' => 'error',
                'title' => 'Xác thực thất bại',
                'message' => 'Mã xác thực không chính xác. Vui lòng thử lại.' . ($result['remaining'] > 0 ? " (Còn {$result['remaining']} lần thử)" : ''),
            ], 422);
        }

        // Reset failed attempts on successful 2FA/OTP
        SecurityHelper::resetAttempts($request, 'otp', $user->id);

        // Xóa session 2FA
        $request->session()->forget(['maintenance_2fa_user_id', 'maintenance_2fa_remember']);

        // ÄÄƒng nháº­p user
        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Log activity vá»›i 2FA
        ActivityLogger::logLogin($user->id, $request, true);

        // Get site settings
        $site = Site::getCurrentSite();

        // Queue notifications; cron endpoint will process them.
        $this->sendLoginNotificationsImmediately($user, $site, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Đăng nhập thành công!',
            'redirect' => route('admin.dashboard'),
        ]);
    }

    /**
     * Hiển thị form đăng ký
     */
    public function showRegisterForm(Request $request)
    {
        $site = Site::getCurrentSite();
        if (Auth::check()) {
            return redirect()->route($this->getRedirectRoute($site ?? null));
        }

        $referralCode = $request->get('code') ?? $request->get('ref');
        $referrer = null;
        if ($referralCode) {
            $referrer = User::where('referral_code', $referralCode)
                ->orWhere('username', $referralCode)
                ->first();
        }

        $data = (new AuthRegisterViewDataBuilder())->build($site, $request, $referralCode, $referrer);
        return Inertia::render('Auth/Register', $data);
    }

    /**
     * Xử lý đăng ký
     */
    public function register(Request $request)
    {
        // Get site settings for reCAPTCHA
        $site = Site::getCurrentSite();

        // Validate reCAPTCHA if enabled
        if ($site && $site->recaptcha_enabled && $site->recaptcha_site_key && $site->recaptcha_secret_key) {
            $request->validate([
                'g-recaptcha-response' => 'required',
            ], [
                'g-recaptcha-response.required' => 'Vui lòng xác thực reCAPTCHA',
            ]);

            // Verify reCAPTCHA
            $recaptchaResponse = $request->input('g-recaptcha-response');
            $verifyUrl = 'https://www.google.com/recaptcha/api/siteverify';
            $secretKey = $site->recaptcha_secret_key;

            $response = Http::withoutVerifying()->get($verifyUrl, [
                'secret' => $secretKey,
                'response' => $recaptchaResponse,
            ])->body();
            $responseData = json_decode($response);

            if (!$responseData || !$responseData->success) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Xác thực thất bại',
                    'message' => 'reCAPTCHA không hợp lệ. Vui lòng thử lại.',
                ], 422);
            }
        }

        // Check IP registration limit
        $ipAddress = BlockedIp::getClientIp($request);
        if ($site && $site->max_register_accounts_per_ip) {
            // Use cache to track registration count per IP (24 hours)
            $cacheKey = 'register_count_ip_' . $ipAddress;
            $registerCount = Cache::get($cacheKey, 0);

            if ($registerCount >= $site->max_register_accounts_per_ip) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Đăng ký thất bại',
                    'message' => "Bạn đã đăng ký quá nhiều tài khoản từ địa chỉ IP này. Giới hạn: {$site->max_register_accounts_per_ip} tài khoản/IP trong 24 giờ.",
                ], 429);
            }
        }

        // Validation cháº·t cháº½
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'unique:users,username',
                'regex:/^[a-zA-Z0-9_]+$/', // Chỉ cho phép chữ cái, số và dấu gạch dưới
            ],
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'required|string|regex:/^[0-9]{10,11}$/', // Sá»‘ Ä‘iá»‡n thoáº¡i 10-11 chá»¯ sá»‘
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]+$/', // Phải có chữ thường, chữ hoa, số và ký tự đặc biệt
            ],
            'referral_code' => 'nullable|string|exists:users,referral_code',
        ], [
            'name.required' => 'Vui lòng nhập họ và tên',
            'username.required' => 'Vui lòng nhập tên đăng nhập',
            'username.min' => 'Tên đăng nhập phải có ít nhất 3 ký tự',
            'username.max' => 'Tên đăng nhập không được vượt quá 50 ký tự',
            'username.unique' => 'Tên đăng nhập đã được sử dụng',
            'username.regex' => 'Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới (_), không được có khoảng trống hoặc ký tự đặc biệt',
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'email.unique' => 'Email đã được sử dụng',
            'phone.required' => 'Vui lòng nhập số điện thoại',
            'phone.regex' => 'Số điện thoại phải có 10-11 chữ số',
            'password.required' => 'Vui lòng nhập mật khẩu',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự',
            'password.regex' => 'Mật khẩu phải bao gồm chữ in hoa, chữ thường, số và ký tự đặc biệt (@$!%*?&#)',
        ]);

        // Handle referral code
        $referredBy = null;
        if (!empty($validated['referral_code'])) {
            $referredBy = User::where('referral_code', $validated['referral_code'])->first();
        }

        // Check if email verification is required
        $emailVerificationRequired = $site && ($site->email_verification_required ?? true);

        // Táº¡o user má»›i
        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => $emailVerificationRequired ? null : now(), // Tự động verify nếu không yêu cầu
            'level' => 'dong', // Mặc định là rank đồng
            'role' => 'user',
            'balance' => 0,
            'total_deposit' => 0,
            'referred_by_id' => $referredBy ? $referredBy->id : null,
        ]);

        // Generate referral code for new user
        $user->generateReferralCode();

        // Send email verification if SMTP is enabled and email verification is required
        if ($emailVerificationRequired && $site && $site->smtp_enabled) {
            try {
                MailHelper::sendVerificationEmail($user);
            } catch (\Exception $e) {
                // Silent fail - don't block registration if email fails
            }
        }

        // Increment registration count for IP
        if ($site && $site->max_register_accounts_per_ip) {
            $cacheKey = 'register_count_ip_' . $ipAddress;
            $registerCount = Cache::get($cacheKey, 0);
            Cache::put($cacheKey, $registerCount + 1, now()->addHours(24));
        }

        // Tự động đăng nhập sau khi đăng ký
        Auth::login($user);

        // Log activity
        ActivityLogger::logRegister($user->id, $request);

        // Queue notifications
        $this->dispatchRegisterNotifications($user, $site, $request);

        // Check if email verification was sent
        $emailSent = ($emailVerificationRequired && $site && $site->smtp_enabled);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => $emailSent
                ? 'Đăng ký thành công! Vui lòng kiểm tra email để xác minh tài khoản.'
                : 'Đăng ký thành công!',
            'redirect' => route($this->getRedirectRoute($site ?? null)),
            'email_verification_sent' => $emailSent,
        ]);
    }

    /**
     * Xác minh mã 2FA khi đăng nhập
     */
    public function verify2FA(Request $request)
    {
        $request->validate([
            'code' => 'required|string|size:6',
        ], [
            'code.required' => 'Vui lòng nhập mã xác thực',
            'code.size' => 'Mã xác thực phải có 6 chữ số',
        ]);

        // Láº¥y user ID tá»« session
        $userId = $request->session()->get('login_2fa_user_id');
        $remember = $request->session()->get('login_2fa_remember', false);

        if (!$userId) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
            ], 422);
        }

        $user = User::find($userId);

        if (!$user || !$user->two_factor_enabled || ($user->two_factor_method === 'telegram' ? blank($user->telegram_chat_id) : blank($user->two_factor_secret))) {
            // Xóa session nếu user không hợp lệ
            $request->session()->forget(['login_2fa_user_id','login_2fa_remember','login_telegram_otp_hash','login_telegram_otp_expires_at']);

            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Tài khoản không hợp lệ hoặc chưa bật 2FA.',
            ], 422);
        }

        // Check if IP is blocked
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            // For AJAX requests, return JSON. For normal requests, CheckBlockedIp middleware will handle it
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'IP bá»‹ cháº·n',
                    'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật'),
                ], 403);
            }
            // If not AJAX, return 403 view (though CheckBlockedIp middleware should catch this first)
            return response()->view('errors.403', [
                'errorMessage' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật'),
                'errorTitle' => 'IP bá»‹ cháº·n',
                'isIpBlocked' => true,
            ], 403);
        }

        // Xác minh mã 2FA
        $valid = $user->two_factor_method === 'telegram'
            ? ($request->session()->get('login_telegram_otp_expires_at',0) >= now()->timestamp
                && Hash::check($request->code,(string)$request->session()->get('login_telegram_otp_hash')))
            : app('pragmarx.google2fa')->verifyKey($user->two_factor_secret,$request->code,2); // Window = 2 (cho phép lệch 2 time step)

        if (!$valid) {
            // Track failed 2FA/OTP attempts (sá»­ dá»¥ng setting max_otp_attempts_ip)
            $result = SecurityHelper::checkAndRecordAttempt($request, 'otp', $user->id);
            if ($result['blocked']) {
                // For AJAX requests, return JSON
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status' => 'error',
                        'title' => 'IP bá»‹ cháº·n',
                        'message' => $result['message'],
                    ], 403);
                }
                // If not AJAX, return 403 view
                return response()->view('errors.403', [
                    'errorMessage' => $result['message'],
                    'errorTitle' => 'IP bá»‹ cháº·n',
                    'isIpBlocked' => true,
                ], 403);
            }

            return response()->json([
                'status' => 'error',
                'title' => 'Xác thực thất bại',
                'message' => 'Mã xác thực không chính xác. Vui lòng thử lại.' . ($result['remaining'] > 0 ? " (Còn {$result['remaining']} lần thử)" : ''),
            ], 422);
        }

        // Reset failed attempts on successful 2FA/OTP
        SecurityHelper::resetAttempts($request, 'otp', $user->id);

        // Xóa session 2FA
        $request->session()->forget(['login_2fa_user_id','login_2fa_remember','login_telegram_otp_hash','login_telegram_otp_expires_at']);

        // ÄÄƒng nháº­p user
        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Log activity vá»›i 2FA
        ActivityLogger::logLogin($user->id, $request, true);

        // Queue notifications; cron endpoint will process them.
        $site = Site::getCurrentSite();
        $this->sendLoginNotificationsImmediately($user, $site, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Đăng nhập thành công!',
            'redirect' => route($this->getRedirectRoute($site ?? null)),
        ]);
    }

    /**
     * Hiển thị form quên mật khẩu
     */
    public function showForgotPasswordForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route($this->getRedirectRoute($site ?? null));
        }

        $site = Site::getCurrentSite();
        $data = (new AuthForgotPasswordViewDataBuilder())->build($site, $request);
        return view('auth.forgot-password', $data);
    }

    /**
     * Xử lý quên mật khẩu
     */
    public function forgotPassword(Request $request)
    {
        // Check if IP is blocked
        $ipAddress = BlockedIp::getClientIp($request);
        $blocked = BlockedIp::isBlocked($ipAddress);
        if ($blocked) {
            return response()->json([
                'status' => 'error',
                'title' => 'IP bá»‹ cháº·n',
                'message' => "Địa chỉ IP của bạn đã bị chặn. Lý do: " . ($blocked->reason ?? 'Vi phạm bảo mật'),
            ], 403);
        }

        $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'email.exists' => 'Email không tồn tại trong hệ thống',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            // Track failed password reset attempts
            $result = SecurityHelper::checkAndRecordAttempt($request, 'password_reset');
            if ($result['blocked']) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'IP bá»‹ cháº·n',
                    'message' => $result['message'],
                ], 403);
            }

            return response()->json([
                'status' => 'error',
                'title' => 'Tháº¥t báº¡i',
                'message' => 'Email không tồn tại trong hệ thống',
            ], 422);
        }

        // Track password reset attempt
        $result = SecurityHelper::checkAndRecordAttempt($request, 'password_reset');
        if ($result['blocked']) {
            return response()->json([
                'status' => 'error',
                'title' => 'IP bá»‹ cháº·n',
                'message' => $result['message'],
            ], 403);
        }

        // Generate password reset token
        $token = Str::random(64);
        $site = Site::getCurrentSite();
        $siteScopePrefix = ($site?->id ?? (int) $user->site_id) . ':';

        // Store token in database (scoped to current site_id to prevent cross-site reset attacks)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($siteScopePrefix . $token),
                'created_at' => now(),
            ]
        );

        // Send password reset email
        if ($site && $site->smtp_enabled) {
            try {
                // MailHelper sáº½ tá»± táº¡o resetUrl
                MailHelper::sendPasswordReset($user, $token, $request);
            } catch (\Exception $e) {
                // Error sending password reset email
                return response()->json([
                    'status' => 'error',
                    'title' => 'Tháº¥t báº¡i',
                    'message' => 'Không thể gửi email. Vui lòng thử lại sau.',
                ], 500);
            }
        } else {
            return response()->json([
                'status' => 'error',
                'title' => 'Tháº¥t báº¡i',
                'message' => 'Chức năng gửi email chưa được cấu hình. Vui lòng liên hệ quản trị viên.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Chúng tôi đã gửi link đặt lại mật khẩu đến email của bạn. Vui lòng kiểm tra hộp thư.',
        ]);
    }

    /**
     * Hiá»ƒn thá»‹ form Ä‘áº·t láº¡i máº­t kháº©u
     */
    public function showResetPasswordForm(Request $request, $token)
    {
        $email = $request->query('email');

        if (Auth::check()) {
            return redirect()->route($this->getRedirectRoute($site ?? null));
        }

        $site = Site::getCurrentSite();
        $data = (new AuthResetPasswordViewDataBuilder())->build($site, $request, $token, $email);
        return view('auth.reset-password', $data);
    }

    /**
     * Xử lý đặt lại mật khẩu
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email|exists:users,email',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]+$/',
            ],
        ], [
            'token.required' => 'Token không hợp lệ',
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'email.exists' => 'Email không tồn tại trong hệ thống',
            'password.required' => 'Vui lòng nhập mật khẩu mới',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp',
            'password.regex' => 'Mật khẩu phải bao gồm chữ in hoa, chữ thường, số và ký tự đặc biệt (@$!%*?&#)',
        ]);

        // Check if token exists and is valid
        $passwordReset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$passwordReset) {
            return response()->json([
                'status' => 'error',
                'title' => 'Token không hợp lệ',
                'message' => 'Token đặt lại mật khẩu không tồn tại hoặc đã hết hạn.',
            ], 422);
        }

        // Check if token is valid (within 60 minutes)
        if (now()->diffInMinutes($passwordReset->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return response()->json([
                'status' => 'error',
                'title' => 'Token háº¿t háº¡n',
                'message' => 'Token đặt lại mật khẩu đã hết hạn. Vui lòng yêu cầu lại.',
            ], 422);
        }

        // Update user password (must belong to current site)
        $site = Site::getCurrentSite();
        $user = User::where('email', $request->email)->first();
        if (!$user || ($site && (int) $user->site_id !== (int) $site->id)) {
            return response()->json([
                'status' => 'error',
                'title' => 'Thất bại',
                'message' => 'Không tìm thấy người dùng hợp lệ trên website này.',
            ], 422);
        }

        // Verify token (scoped by site_id)
        $siteScopePrefix = ($site?->id ?? (int) $user->site_id) . ':';
        if (!Hash::check($siteScopePrefix . $request->token, $passwordReset->token)) {
            return response()->json([
                'status' => 'error',
                'title' => 'Token không hợp lệ',
                'message' => 'Token đặt lại mật khẩu không chính xác hoặc không thuộc website này.',
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // Delete password reset token
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        // Log activity
        ActivityLogger::logPasswordReset($user->id, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập với mật khẩu mới.',
            'redirect' => route('login'),
        ]);
    }

    /**
     * Xử lý callback từ Google OAuth
     */
    public function googleCallback(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site || !$site->google_login_enabled || !$site->google_client_id || !$site->google_client_secret) {
            return redirect()->route('login')->with('error', 'Đăng nhập bằng Google chưa được cấu hình.');
        }

        $code = $request->get('code');
        $error = $request->get('error');

        if ($error) {
            return redirect()->route('login')->with('error', 'ÄÄƒng nháº­p báº±ng Google tháº¥t báº¡i: ' . $error);
        }

        if (!$code) {
            return redirect()->route('login')->with('error', 'Không nhận được mã xác thực từ Google.');
        }

        // Exchange code for token
        $tokenUrl = 'https://oauth2.googleapis.com/token';
        $params = [
            'code' => $code,
            'client_id' => $site->google_client_id,
            'client_secret' => $site->google_client_secret,
            'redirect_uri' => route('google.callback'),
            'grant_type' => 'authorization_code',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $tokenUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);

        $tokenData = json_decode($response, true);

        if (!isset($tokenData['id_token'])) {
            return redirect()->route('login')->with('error', 'Không thể lấy thông tin từ Google.');
        }

        // Verify Google token
        $verifyResponse = Http::withoutVerifying()->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $tokenData['id_token'],
        ])->body();

        if (!$verifyResponse) {
            return redirect()->route('login')->with('error', 'Không thể xác thực token Google.');
        }

        $payload = json_decode($verifyResponse, true);

        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$payload || !isset($payload['email']) || !$emailVerified || trim($payload['aud']) !== trim($site->google_client_id)) {
            return redirect()->route('login')->with('error', 'Token Google không hợp lệ, email chưa xác minh hoặc sai cấu hình Client ID.');
        }

        $googleId = $payload['sub'];
        $email = $payload['email'];
        $name = $payload['name'] ?? 'User';
        $picture = $payload['picture'] ?? null;

        // Find or create user
        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->is_banned || ($site && (int) $user->site_id !== (int) $site->id)) {
                return redirect()->route('login')->with('error', 'Tài khoản của bạn đã bị khóa hoặc không hợp lệ.');
            }
            if ($user->role === 'admin' || $user->two_factor_enabled) {
                return redirect()->route('login')->with('error', 'Tài khoản Quản trị viên hoặc đang bật 2FA vui lòng đăng nhập bằng mật khẩu và mã xác thực.');
            }
        } else {
            // Create new user
            $username = Str::slug(explode('@', $email)[0]);
            $username = $username . '_' . Str::random(4); // Add random suffix to avoid conflicts

            // Make sure username is unique
            while (User::where('username', $username)->exists()) {
                $username = $username . '_' . Str::random(4);
            }

            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(Str::random(32)), // Random password for Google users
                'email_verified_at' => now(),
                'level' => 'dong', // Mặc định là rank đồng
                'role' => 'user',
                'balance' => 0,
                'total_deposit' => 0,
            ]);

            // Log activity
            ActivityLogger::logRegister($user->id, $request);

            // Queue notifications
            $this->dispatchRegisterNotifications($user, $site, $request);
        }

        // Login user
        Auth::login($user);
        $request->session()->regenerate();

        // Log activity
        ActivityLogger::logLogin($user->id, $request, false);

        // Queue notifications; cron endpoint will process them.
        $this->sendLoginNotificationsImmediately($user, $site, $request);

        return redirect()->route($this->getRedirectRoute($site ?? null))->with('success', 'Đăng nhập thành công!');
    }

    /**
     * Xử lý đăng nhập bằng Google (JavaScript callback)
     */
    public function googleLogin(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site || !$site->google_login_enabled || !$site->google_client_id || !$site->google_client_secret) {
            return response()->json([
                'status' => 'error',
                'title' => 'Tháº¥t báº¡i',
                'message' => 'Đăng nhập bằng Google chưa được cấu hình.',
            ], 422);
        }

        $request->validate([
            'credential' => 'required|string',
        ], [
            'credential.required' => 'Thông tin xác thực không hợp lệ',
        ]);

        // Verify Google token using Google API
        $response = Http::withoutVerifying()->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $request->credential,
        ])->body();

        if (!$response) {
            return response()->json([
                'status' => 'error',
                'title' => 'Xác thực thất bại',
                'message' => 'Không thể xác thực token Google.',
            ], 422);
        }

        $payload = json_decode($response, true);

        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$payload || !isset($payload['email']) || !$emailVerified || trim($payload['aud']) !== trim($site->google_client_id)) {
            return response()->json([
                'status' => 'error',
                'title' => 'Xác thực thất bại',
                'message' => 'Token Google không hợp lệ, email chưa xác minh hoặc cấu hình Client ID không khớp.',
            ], 422);
        }

        $googleId = $payload['sub'];
        $email = $payload['email'];
        $name = $payload['name'] ?? 'User';
        $picture = $payload['picture'] ?? null;

        // Find or create user
        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->is_banned || ($site && (int) $user->site_id !== (int) $site->id)) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Tài khoản bị khóa',
                    'message' => 'Tài khoản của bạn đã bị khóa hoặc không hợp lệ.',
                ], 403);
            }
            if ($user->role === 'admin') {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Yêu cầu xác thực',
                    'message' => 'Tài khoản Quản trị viên vui lòng đăng nhập bằng mật khẩu và 2FA.',
                ], 403);
            }
            if ($user->two_factor_enabled && (($user->two_factor_method === 'telegram' && filled($user->telegram_chat_id)) || ($user->two_factor_method !== 'telegram' && $user->two_factor_secret))) {
                $request->session()->put('login_2fa_user_id', $user->id);
                $request->session()->put('login_2fa_remember', false);
                if ($user->two_factor_method === 'telegram') {
                    try {
                        $code = app(TelegramSecurityService::class)->sendOtp($user, $site, 'đăng nhập');
                        $request->session()->put('login_telegram_otp_hash', Hash::make($code));
                        $request->session()->put('login_telegram_otp_expires_at', now()->addMinutes(5)->timestamp);
                    } catch (\Throwable $e) {
                        return response()->json(['message' => 'Không thể gửi mã Telegram: ' . $e->getMessage()], 422);
                    }
                }
                return response()->json([
                    'status' => '2fa_required',
                    'method' => $user->two_factor_method,
                    'title' => 'Xác thực 2 yếu tố',
                    'message' => 'Vui lòng nhập mã xác thực 2 yếu tố.',
                ]);
            }
        } else {
            // Create new user
            $username = Str::slug(explode('@', $email)[0]);
            $username = $username . '_' . Str::random(4); // Add random suffix to avoid conflicts

            // Make sure username is unique
            while (User::where('username', $username)->exists()) {
                $username = $username . '_' . Str::random(4);
            }

            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(Str::random(32)), // Random password for Google users
                'email_verified_at' => now(),
                'level' => 'dong', // Mặc định là rank đồng
                'role' => 'user',
                'balance' => 0,
                'total_deposit' => 0,
            ]);

            // Log activity
            ActivityLogger::logRegister($user->id, $request);

            // Queue notifications
            $this->dispatchRegisterNotifications($user, $site, $request);
        }

        // Login user
        Auth::login($user);
        $request->session()->regenerate();

        // Log activity
        ActivityLogger::logLogin($user->id, $request, false);

        // Queue notifications; cron endpoint will process them.
        $this->sendLoginNotificationsImmediately($user, $site, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Đăng nhập thành công!',
            'redirect' => route($this->getRedirectRoute($site ?? null)),
        ]);
    }

    /**
     * Chuyển hướng đến Zalo OAuth (Bước 1-3: Tạo PKCE và redirect)
     */
    public function zaloRedirect(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site || !$site->zalo_login_enabled || !$site->zalo_app_id || !$site->zalo_secret_key) {
            return redirect()->route('login')->with('error', 'Đăng nhập bằng Zalo chưa được cấu hình.');
        }

        // Bước 2: Tạo code verifier và code challenge (PKCE)
        // Code verifier: 43 ký tự, đủ chữ hoa, chữ thường, số
        $codeVerifier = $this->generateCodeVerifier();

        // Code challenge: Base64(SHA256(code_verifier)) without padding
        $codeChallenge = $this->generateCodeChallenge($codeVerifier);

        // State Ä‘á»ƒ chá»‘ng CSRF
        $state = Str::random(32);

        // Lưu code_verifier và state vào session để dùng ở callback
        $request->session()->put('zalo_code_verifier', $codeVerifier);
        $request->session()->put('zalo_state', $state);

        // BÆ°á»›c 3: Redirect Ä‘áº¿n Zalo authorization endpoint
        $redirectUri = route('zalo.callback');
        $authUrl = sprintf(
            'https://oauth.zaloapp.com/v4/permission?app_id=%s&redirect_uri=%s&code_challenge=%s&state=%s',
            urlencode($site->zalo_app_id),
            urlencode($redirectUri),
            urlencode($codeChallenge),
            urlencode($state)
        );

        return redirect($authUrl);
    }

    /**
     * Xử lý callback từ Zalo OAuth (Bước 4: Exchange code for token và lấy user info)
     */
    public function zaloCallback(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site || !$site->zalo_login_enabled || !$site->zalo_app_id || !$site->zalo_secret_key) {
            return redirect()->route('login')->with('error', 'Đăng nhập bằng Zalo chưa được cấu hình.');
        }

        $code = $request->get('code');
        $state = $request->get('state');
        $error = $request->get('error');

        // Kiá»ƒm tra error
        if ($error) {
            return redirect()->route('login')->with('error', 'ÄÄƒng nháº­p báº±ng Zalo tháº¥t báº¡i: ' . $error);
        }

        // Kiá»ƒm tra state Ä‘á»ƒ chá»‘ng CSRF
        $sessionState = $request->session()->get('zalo_state');
        if (!$state || $state !== $sessionState) {
            $request->session()->forget(['zalo_code_verifier', 'zalo_state']);
            return redirect()->route('login')->with('error', 'State không hợp lệ. Vui lòng thử lại.');
        }

        if (!$code) {
            $request->session()->forget(['zalo_code_verifier', 'zalo_state']);
            return redirect()->route('login')->with('error', 'Không nhận được mã xác thực từ Zalo.');
        }

        // Láº¥y code_verifier tá»« session
        $codeVerifier = $request->session()->get('zalo_code_verifier');
        if (!$codeVerifier) {
            return redirect()->route('login')->with('error', 'Phiên đăng nhập đã hết hạn. Vui lòng thử lại.');
        }

        // BÆ°á»›c 4: Exchange authorization code for access token
        $tokenUrl = 'https://oauth.zaloapp.com/v4/access_token';
        $redirectUri = route('zalo.callback');

        $params = [
            'code' => $code,
            'app_id' => $site->zalo_app_id,
            'grant_type' => 'authorization_code',
            'code_verifier' => $codeVerifier,
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $tokenUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
            'secret_key: ' . $site->zalo_secret_key,
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($httpCode !== 200) {
            $errorResponse = json_decode($response, true);
            $errorMsg = 'Không thể lấy access token từ Zalo. HTTP Code: ' . $httpCode;
            if (isset($errorResponse['error_description'])) {
                $errorMsg .= ' - ' . $errorResponse['error_description'];
            } elseif ($response) {
                $errorMsg .= ' - Response: ' . substr($response, 0, 200);
            }
            $request->session()->forget(['zalo_code_verifier', 'zalo_state']);
            return redirect()->route('login')->with('error', $errorMsg);
        }

        $tokenData = json_decode($response, true);

        if (!isset($tokenData['access_token'])) {
            $errorMsg = 'Không nhận được access token từ Zalo.';
            if (isset($tokenData['error'])) {
                $errorMsg .= ' Lá»—i: ' . ($tokenData['error_description'] ?? json_encode($tokenData['error']));
            }
            $request->session()->forget(['zalo_code_verifier', 'zalo_state']);
            return redirect()->route('login')->with('error', $errorMsg);
        }

        $accessToken = $tokenData['access_token'];
        $refreshToken = $tokenData['refresh_token'] ?? null;

        // Lấy thông tin user từ Zalo API
        $userInfo = $this->getZaloUserInfo($accessToken, $site->zalo_app_id);

        if (!$userInfo || !isset($userInfo['id'])) {
            $errorMsg = 'Không thể lấy thông tin người dùng từ Zalo.';
            if (isset($userInfo['error'])) {
                $errorMsg .= ' Lá»—i: ' . ($userInfo['error']['message'] ?? json_encode($userInfo['error']));
            }
            $request->session()->forget(['zalo_code_verifier', 'zalo_state']);
            return redirect()->route('login')->with('error', $errorMsg);
        }

        $zaloId = $userInfo['id'] ?? null;
        $name = $userInfo['name'] ?? 'User Zalo';
        $phone = $userInfo['phone'] ?? null;

        // Zalo không trả về email trong user info API cơ bản
        // Nếu cần email, phải yêu cầu quyền email trong scope (cần cấu hình thêm)
        $email = $userInfo['email'] ?? null;

        // Nếu không có zaloId thì không thể tạo user
        if (!$zaloId) {
            $request->session()->forget(['zalo_code_verifier', 'zalo_state']);
            return redirect()->route('login')->with('error', 'Không nhận được ID người dùng từ Zalo.');
        }

        // Xóa session PKCE
        $request->session()->forget(['zalo_code_verifier', 'zalo_state']);

        // Find or create user
        // Tìm user theo zalo_id trước (ưu tiên nhất)
        $user = null;
        if ($zaloId) {
            $user = User::where('zalo_id', $zaloId)->first();
        }

        // Nếu không tìm thấy theo zalo_id, tìm theo phone (KHÔNG tự động ghép cho tài khoản admin hoặc đã bật 2FA)
        if (!$user && $phone) {
            $candidate = User::where('phone', $phone)->first();
            if ($candidate && $candidate->role !== 'admin' && !$candidate->two_factor_enabled && !$candidate->zalo_id) {
                $user = $candidate;
                $user->zalo_id = $zaloId;
                $user->save();
            }
        }

        // Nếu vẫn không tìm thấy, tìm theo email (nếu email có pattern @zalo.local, không ghép cho admin)
        if (!$user && $email && str_contains($email, '@zalo.local')) {
            $candidate = User::where('email', $email)->first();
            if ($candidate && $candidate->role !== 'admin' && !$candidate->two_factor_enabled && !$candidate->zalo_id) {
                $user = $candidate;
                $user->zalo_id = $zaloId;
                $user->save();
            }
        }

        if ($user) {
            if ($user->is_banned || ($site && (int) $user->site_id !== (int) $site->id)) {
                return redirect()->route('login')->with('error', 'Tài khoản của bạn đã bị khóa hoặc không hợp lệ.');
            }
            if ($user->role === 'admin' || $user->two_factor_enabled) {
                return redirect()->route('login')->with('error', 'Tài khoản Quản trị viên hoặc đang bật 2FA vui lòng đăng nhập bằng mật khẩu và mã xác thực.');
            }
        }

        // Nếu không tìm thấy, tạo user mới
        if (!$user) {
            // Tạo username từ tên họ và tên
            $username = $this->generateUsernameFromName($name, $zaloId);

            // Äáº£m báº£o username unique
            $originalUsername = $username;
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                $username = $originalUsername . $counter;
                // Giới hạn độ dài username tối đa 50 ký tự
                if (strlen($username) > 47) {
                    $username = substr($originalUsername, 0, 47 - strlen((string) $counter)) . $counter;
                }
                $counter++;
                // Giá»›i háº¡n sá»‘ láº§n thá»­
                if ($counter > 999) {
                    // Nếu quá nhiều trùng, dùng zalo_id rút gọn
                    $username = 'zalo' . substr($zaloId, -8);
                    break;
                }
            }

            // Táº¡o email ngáº¯n gá»n tá»« username
            if (!$email) {
                // Rút ngắn zaloId nếu cần (chỉ lấy 8 số cuối)
                $shortZaloId = substr($zaloId, -8);
                $email = $username . '@zalo.local';
                // Giới hạn độ dài email tối đa 100 ký tự
                if (strlen($email) > 100) {
                    $maxUsernameLength = 100 - 11; // 11 = '@zalo.local'
                    $email = substr($username, 0, $maxUsernameLength) . '@zalo.local';
                }
            }

            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'phone' => $phone,
                'zalo_id' => $zaloId, // Lưu zalo_id để tìm lại lần sau
                'password' => Hash::make(Str::random(32)), // Random password for Zalo users
                'email_verified_at' => $phone ? now() : null, // Verify nếu có phone
                'level' => 'dong', // Mặc định là rank đồng
                'role' => 'user',
                'balance' => 0,
                'total_deposit' => 0,
            ]);

            // Log activity
            ActivityLogger::logRegister($user->id, $request);

            // Queue notifications
            $this->dispatchRegisterNotifications($user, $site, $request);
        }

        // Login user
        Auth::login($user);
        $request->session()->regenerate();

        // Log activity
        ActivityLogger::logLogin($user->id, $request, false);

        // Queue notifications; cron endpoint will process them.
        $this->sendLoginNotificationsImmediately($user, $site, $request);

        return redirect()->route($this->getRedirectRoute($site ?? null))->with('success', 'Đăng nhập thành công!');
    }

    /**
     * Dispatch login notifications to background queue.
     */
    private function sendLoginNotificationsImmediately(User $user, ?Site $site, Request $request): void
    {
        if (!$site) {
            $site = Site::getCurrentSite();
        }

        if (!$site) {
            return;
        }

        $requestData = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'host' => $request->getHost(),
        ];

        SendLoginNotificationJob::dispatch($user, $site, $requestData)
            ->onQueue('login-notifications');
    }

    /**
     * Dispatch register notifications to background queue.
     */
    private function dispatchRegisterNotifications(User $user, ?Site $site, Request $request): void
    {
        if (!$site) {
            $site = Site::getCurrentSite();
        }

        if (!$site) {
            return;
        }

        $requestData = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'host' => $request->getHost(),
        ];

        SendRegisterNotificationJob::dispatch($user, $site, $requestData)
            ->onQueue('login-notifications'); // Reuse same queue name for efficiency
    }

    /**
     * Tạo code verifier cho PKCE (43 ký tự, đủ chữ hoa, chữ thường, số)
     */
    private function generateCodeVerifier()
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
        $codeVerifier = '';
        for ($i = 0; $i < 43; $i++) {
            $codeVerifier .= $characters[random_int(0, strlen($characters) - 1)];
        }
        return $codeVerifier;
    }

    /**
     * Táº¡o code challenge tá»« code verifier (Base64(SHA256(code_verifier)) without padding)
     */
    private function generateCodeChallenge($codeVerifier)
    {
        $hash = hash('sha256', $codeVerifier, true);
        $base64 = base64_encode($hash);
        // Remove padding (= or ==)
        return rtrim(strtr($base64, '+/', '-_'), '=');
    }

    /**
     * Tạo username từ tên họ và tên
     */
    private function generateUsernameFromName($name, $zaloId)
    {
        if (empty($name) || $name === 'User Zalo') {
            // Nếu không có tên, dùng zalo_id rút gọn (8 số cuối)
            return 'zalo' . substr($zaloId, -8);
        }

        // Loại bỏ dấu tiếng Việt và chuyển thành không dấu
        $name = $this->removeVietnameseAccents($name);

        // Chuyển thành chữ thường
        $name = strtolower(trim($name));

        // Tách tên thành các từ
        $words = preg_split('/\s+/', $name);

        // Loại bỏ các từ rỗng
        $words = array_filter($words, function ($word) {
            return !empty(trim($word));
        });

        $words = array_values($words);

        if (empty($words)) {
            // Nếu không có từ nào hợp lệ, dùng zalo_id rút gọn
            return 'zalo' . substr($zaloId, -8);
        }

        // Lấy họ (từ đầu) và tên (từ cuối)
        $firstName = end($words); // Tên (từ cuối)
        $lastName = $words[0]; // Há» (tá»« Ä‘áº§u)

        // Nếu chỉ có 1 từ, dùng từ đó
        if (count($words) === 1) {
            $username = $firstName;
        } else {
            // Tạo username từ họ và tên
            // Format: tên + chữ cái đầu của họ (ví dụ: nguyen + v -> nguyenv)
            $username = $firstName;

            // Nếu có từ giữa (tên đệm), lấy chữ cái đầu
            if (count($words) > 2) {
                $middleInitials = '';
                for ($i = 1; $i < count($words) - 1; $i++) {
                    if (!empty($words[$i])) {
                        $middleInitials .= substr($words[$i], 0, 1);
                    }
                }
                $username = $firstName . $middleInitials;
            }

            // Thêm chữ cái đầu của họ
            $username .= substr($lastName, 0, 1);
        }

        // Chỉ giữ lại chữ cái, số và dấu gạch dưới
        $username = preg_replace('/[^a-z0-9_]/', '', $username);

        // Giới hạn độ dài tối đa 20 ký tự (để còn chỗ cho số nếu trùng)
        if (strlen($username) > 20) {
            $username = substr($username, 0, 20);
        }

        // Đảm bảo username có ít nhất 3 ký tự
        if (strlen($username) < 3) {
            // Nếu quá ngắn, thêm zalo_id rút gọn
            $shortId = substr($zaloId, -6);
            $username = $username . $shortId;
        }

        return $username;
    }

    /**
     * Loáº¡i bá» dáº¥u tiáº¿ng Viá»‡t
     */
    private function removeVietnameseAccents($str)
    {
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", 'a', $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", 'e', $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", 'i', $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", 'o', $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", 'u', $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", 'y', $str);
        $str = preg_replace("/(Ä‘)/", 'd', $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", 'A', $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", 'E', $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", 'I', $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", 'O', $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", 'U', $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", 'Y', $str);
        $str = preg_replace("/(Ä)/", 'D', $str);
        return $str;
    }

    /**
     * Lấy thông tin user từ Zalo API
     */
    private function getZaloUserInfo($accessToken, $appId)
    {
        // Zalo User Info API endpoint V4
        // Sá»­ dá»¥ng access_token nhÆ° query parameter
        $userInfoUrl = 'https://graph.zalo.me/v2.0/me?access_token=' . urlencode($accessToken) . '&fields=id,name,birthday,gender,picture';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $userInfoUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        // Xử lý error
        if ($curlError) {
            return ['error' => ['message' => 'CURL Error: ' . $curlError]];
        }

        if ($httpCode !== 200) {
            return ['error' => ['message' => 'HTTP ' . $httpCode, 'response' => $response]];
        }

        $userInfo = json_decode($response, true);

        // Kiá»ƒm tra error tá»« response
        if (isset($userInfo['error'])) {
            return $userInfo;
        }

        // Kiểm tra có dữ liệu user không
        if (!isset($userInfo['id'])) {
            return ['error' => ['message' => 'No user ID in response']];
        }

        return $userInfo;
    }

    /**
     * Xác minh email
     */
    public function verifyEmail(Request $request, $id, $hash)
    {
        // Verify signed URL
        if (!URL::hasValidSignature($request)) {
            abort(403, 'Link xác minh không hợp lệ hoặc đã hết hạn.');
        }

        $user = User::findOrFail($id);

        // Verify hash matches email
        if (!hash_equals((string) $hash, sha1($user->email))) {
            abort(403, 'Link xác minh không hợp lệ.');
        }

        // Check if already verified
        if ($user->hasVerifiedEmail()) {
            if (Auth::check() && Auth::id() == $user->id) {
                return redirect()->route($this->getRedirectRoute($site ?? null))->with('verified', true);
            }
            return redirect()->route('login')->with('verified', true);
        }

        // Verify the email
        if ($user->markEmailAsVerified()) {
            if (Auth::check() && Auth::id() == $user->id) {
                return redirect()->route($this->getRedirectRoute($site ?? null))->with('verified', true);
            }
            return redirect()->route('login')->with('verified', true);
        }

        return redirect()->route('login')->with('error', 'Không thể xác minh email. Vui lòng thử lại.');
    }

    /**
     * Gửi lại email xác minh
     */
    public function resendVerificationEmail(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Vui lòng đăng nhập để gửi email xác minh.',
            ], 401);
        }

        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Email đã được xác minh rồi.',
            ], 422);
        }

        $site = Site::getCurrentSite();
        if (!$site || (!$site->smtp_enabled && !$site->resend_enabled)) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Email chưa được cấu hình. Vui lòng liên hệ quản trị viên.',
            ], 422);
        }

        try {
            MailHelper::sendVerificationEmail($user);

            return response()->json([
                'status' => 'success',
                'title' => 'Thành công',
                'message' => 'Email xác minh đã được gửi đến ' . $user->email,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lá»—i',
                'message' => 'Không thể gửi email xác minh. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    /**
     * Xử lý đăng xuất
     */
    public function logout(Request $request)
    {
        // Log activity trÆ°á»›c khi logout
        if (Auth::check()) {
            ActivityLogger::logLogout(Auth::id(), $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
    /**
     * Lấy route chuyển hướng dựa trên giao diện v1/v2
     */
    private function getRedirectRoute($site = null)
    {
        if (!$site) {
            $site = Site::getCurrentSite();
        }

        // Nếu là giao diện mới (custom1) thì vào trang đặt hàng
        if ($site && ($site->custom_auth_template ?? 'default') === 'custom1') {
            return 'client.order';
        }

        // Mặc định (V1) vào trang thống kê
        return 'client.statistics';
    }

}

