<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Helpers\ActivityLogger;
use App\Helpers\FileUploadHelper;
use App\Models\Site;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\TelegramSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /**
     * Hiá»ƒn thá»‹ trang profile
     */
    public function index()
    {
        $user = Auth::user();
        $activities = $user->activityLogs()->orderBy('created_at', 'desc')->take(5)->get();
        $site = Site::getCurrentSite();
        $paymentPinRequired = $site ? ($site->payment_pin_required ?? true) : true;
        $hasPaymentPin = $user->hasPaymentPin();
        $passkeys = $user->passkeys()->latest()->get(['id', 'name', 'created_at']);
        return view('client.account.index', compact('user', 'activities', 'paymentPinRequired', 'hasPaymentPin', 'passkeys'));
    }

    /**
     * Cập nhật thông tin tài khoản
     */
    public function updateInfo(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'required|string|regex:/^[0-9]{10,11}$/',
            'birthday' => 'nullable|date|before:today|after:1900-01-01',
        ], [
            'name.required' => 'Vui lòng nhập họ và tên',
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'email.unique' => 'Email đã được sử dụng',
            'phone.required' => 'Vui lòng nhập số điện thoại',
            'phone.regex' => 'Số điện thoại phải có 10-11 chữ số',
            'birthday.date' => 'Ngày sinh nhật không hợp lệ',
            'birthday.before' => 'Ngày sinh nhật phải trước ngày hôm nay',
            'birthday.after' => 'Ngày sinh nhật không hợp lệ',
        ]);

        // Lưu thông tin thay đổi
        $changes = [];
        if ($user->name !== $validated['name']) {
            $changes['name'] = ['old' => $user->name, 'new' => $validated['name']];
        }
        if ($user->email !== $validated['email']) {
            $changes['email'] = ['old' => $user->email, 'new' => $validated['email']];
        }
        if ($user->phone !== $validated['phone']) {
            $changes['phone'] = ['old' => $user->phone, 'new' => $validated['phone']];
        }
        if (isset($validated['birthday']) && $user->birthday !== $validated['birthday']) {
            $changes['birthday'] = [
                'old' => $user->birthday ? \Carbon\Carbon::parse($user->birthday)->format('d/m/Y') : 'ChÆ°a cáº­p nháº­t',
                'new' => $validated['birthday'] ? \Carbon\Carbon::parse($validated['birthday'])->format('d/m/Y') : 'ChÆ°a cáº­p nháº­t'
            ];
        }

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ];

        if (isset($validated['birthday'])) {
            $updateData['birthday'] = $validated['birthday'];
        }

        $user->update($updateData);

        // Ghi log hoáº¡t Ä‘á»™ng
        ActivityLogger::logUpdateInfo($user->id, $changes, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Cập nhật thông tin thành công!',
        ]);
    }

    /**
     * Cáº­p nháº­t áº£nh Ä‘áº¡i diá»‡n
     */
    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ], [
            'avatar.required' => 'Vui lòng chọn một tệp ảnh',
            'avatar.image' => 'Tệp phải là định dạng hình ảnh',
            'avatar.mimes' => 'Định dạng ảnh không hỗ trợ (jpeg, png, jpg, gif, webp)',
            'avatar.max' => 'Dung lượng ảnh tối đa 2MB',
        ]);

        $user = Auth::user();

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $validation = FileUploadHelper::validateAndSanitize($file, 'image', 2048);
            if (!$validation['valid'] || str_ends_with(strtolower((string) $validation['sanitized_name']), '.svg')) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Thất bại',
                    'message' => $validation['error'] ?? 'Định dạng tệp ảnh không an toàn.',
                ], 422);
            }
            $uploadPath = public_path('uploads/avatars');
            $fileName = $validation['sanitized_name'];
            FileUploadHelper::moveToSafeLocation($file, $fileName, $uploadPath);

            // Xóa ảnh cũ nếu có và là file upload
            if ($user->avatar) {
                FileUploadHelper::deleteFile($user->avatar);
            }

            $user->avatar = '/uploads/avatars/' . $fileName;
            $user->save();

            return response()->json([
                'status' => 'success',
                'title' => 'Thành công',
                'message' => 'Cập nhật ảnh đại diện thành công!',
                'avatar' => asset($user->avatar)
            ]);
        }

        return response()->json([
            'status' => 'error',
            'title' => 'Thất Bại',
            'message' => 'Không tìm thấy tệp ảnh.'
        ], 400);
    }


    /**
     * Äá»•i máº­t kháº©u
     */
    public function changePassword(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        // Chính sách mật khẩu mạnh hơn cho admin
        $passwordRules = $isAdmin
            ? ['required', 'string', new StrongPassword()]
            : [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]+$/',
            ];

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => $passwordRules,
            'confirm_password' => 'required|string|same:new_password',
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới',
            'new_password.min' => $isAdmin ? 'Mật khẩu phải có ít nhất 12 ký tự' : 'Mật khẩu phải có ít nhất 8 ký tự',
            'new_password.regex' => 'Mật khẩu phải bao gồm chữ in hoa, chữ thường, số và ký tự đặc biệt (@$!%*?&#)',
            'confirm_password.required' => 'Vui lòng xác nhận mật khẩu',
            'confirm_password.same' => 'Mật khẩu xác nhận không khớp',
        ]);

        // Kiá»ƒm tra máº­t kháº©u hiá»‡n táº¡i
        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'title' => 'Thất Bại',
                'message' => 'Mật khẩu hiện tại không chính xác!',
            ], 422);
        }

        // Cáº­p nháº­t máº­t kháº©u má»›i
        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        // Ghi log hoáº¡t Ä‘á»™ng
        ActivityLogger::logChangePassword($user->id, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Đổi mật khẩu thành công!',
        ]);
    }

    /**
     * Táº¡o QR code cho Google Authenticator
     */
    public function generate2FA()
    {
        $user = Auth::user();
        $google2fa = app('pragmarx.google2fa');

        // Tạo secret mới nếu chưa có
        if (!$user->two_factor_secret) {
            $secret = $google2fa->generateSecretKey(32);
            $user->update(['two_factor_secret' => $secret]);
        } else {
            $secret = $user->two_factor_secret;
        }

        // Táº¡o QR code URL (inline SVG)
        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name', 'Laravel'),
            $user->email,
            $secret
        );

        // Ghi log hoáº¡t Ä‘á»™ng
        ActivityLogger::logGenerate2FA($user->id, request());

        return response()->json([
            'status' => 'success',
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl,
        ]);
    }

    /**
     * Kích hoạt 2FA
     */
    public function enable2FA(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate(['twofactor_method'=>'required|in:googleAuthenticator,telegram','authentication_code'=>'required|digits:6']);
        if ($data['twofactor_method'] === 'telegram') {
            if (blank($user->telegram_chat_id)) return response()->json(['message'=>'Tài khoản chưa liên kết Telegram.'],422);
            $hash=$request->session()->get('telegram_setup_otp_hash');
            $expires=(int)$request->session()->get('telegram_setup_otp_expires_at',0);
            $valid=$hash && $expires >= now()->timestamp && Hash::check($data['authentication_code'],$hash);
        } else {
            if (!$user->two_factor_secret) return response()->json(['message'=>'Vui lòng tạo khóa Authenticator trước.'],422);
            $valid=app('pragmarx.google2fa')->verifyKey($user->two_factor_secret,$data['authentication_code'],2);
        }
        if (!$valid) return response()->json(['message'=>'Mã xác thực không chính xác hoặc đã hết hạn.'],422);
        $user->update(['two_factor_enabled'=>true,'two_factor_method'=>$data['twofactor_method']==='telegram'?'telegram':'authenticator']);
        $request->session()->forget(['telegram_setup_otp_hash','telegram_setup_otp_expires_at']);
        ActivityLogger::logEnable2FA($user->id,$request);
        return response()->json(['status'=>'success','message'=>'Kích hoạt xác thực 2 yếu tố thành công!']);
    }
    /**
     * Táº¯t 2FA
     */
    public function disable2FA(Request $request)
    {
        $user=Auth::user();
        $data=$request->validate(['authentication_code'=>'required|digits:6']);
        if ($user->two_factor_method === 'telegram') {
            $hash=$request->session()->get('telegram_setup_otp_hash');
            $expires=(int)$request->session()->get('telegram_setup_otp_expires_at',0);
            $valid=$hash && $expires >= now()->timestamp && Hash::check($data['authentication_code'],$hash);
        } else {
            $valid=$user->two_factor_secret && app('pragmarx.google2fa')->verifyKey($user->two_factor_secret,$data['authentication_code'],2);
        }
        if (!$valid) return response()->json(['message'=>'Mã xác thực không chính xác hoặc đã hết hạn.'],422);
        $user->update(['two_factor_enabled'=>false]);
        $request->session()->forget(['telegram_setup_otp_hash','telegram_setup_otp_expires_at']);
        ActivityLogger::logDisable2FA($user->id,$request);
        return response()->json(['status'=>'success','message'=>'Đã tắt xác thực 2 yếu tố.']);
    }
    public function createTelegramLink(TelegramSecurityService $telegram)
    {
        try {
            $link = $telegram->createLink(Auth::user(), Site::getCurrentSite());
            return response()->json(['status'=>'success'] + $link);
        } catch (\Throwable $e) {
            return response()->json(['message'=>$e->getMessage()], 422);
        }
    }

    public function telegramStatus()
    {
        $user = Auth::user()->fresh();
        return response()->json(['linked'=>filled($user->telegram_chat_id),'username'=>$user->telegram_username,'two_factor_method'=>$user->two_factor_method]);
    }

    public function unlinkTelegram()
    {
        $user = Auth::user();
        if ($user->two_factor_enabled && $user->two_factor_method === 'telegram') return response()->json(['message'=>'Hãy tắt 2FA Telegram trước khi hủy liên kết.'], 422);
        $user->forceFill(['telegram_chat_id'=>null,'telegram_username'=>null,'telegram_link_token'=>null,'telegram_link_expires_at'=>null])->save();
        return response()->json(['status'=>'success','message'=>'Đã hủy liên kết Telegram.']);
    }

    public function sendTelegramOtp(Request $request, TelegramSecurityService $telegram)
    {
        try {
            $code = $telegram->sendOtp(Auth::user(), Site::getCurrentSite(), 'kích hoạt 2FA');
            $request->session()->put('telegram_setup_otp_hash', Hash::make($code));
            $request->session()->put('telegram_setup_otp_expires_at', now()->addMinutes(5)->timestamp);
            return response()->json(['status'=>'success','message'=>'Đã gửi mã xác thực đến Telegram.']);
        } catch (\Throwable $e) { return response()->json(['message'=>$e->getMessage()], 422); }
    }
    /**
     * Lấy danh sách hoạt động
     */
    public function getActivities(Request $request)
    {
        $user = Auth::user();
        $perPage = $request->get('per_page', 20);

        $activities = $user->activityLogs()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $activities,
        ]);
    }

    /**
     * Táº¡o láº¡i API Key
     */
    public function regenerateApiKey()
    {
        $user = Auth::user();

        // Táº¡o API key má»›i
        $newApiKey = Str::random(32);

        $user->update([
            'api_key' => $newApiKey,
        ]);

        // Ghi log hoáº¡t Ä‘á»™ng
        ActivityLogger::log('regenerate_api_key', 'Tạo lại API Key', [], $user->id, request());

        return response()->json([
            'success' => true,
            'message' => 'API Key mới đã được tạo thành công!',
            'api_key' => $newApiKey,
        ]);
    }

    /**
     * Cập nhật ngày sinh nhật
     */
    public function updateBirthday(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'birthday' => 'required|date|before:today|after:1900-01-01',
        ], [
            'birthday.required' => 'Vui lòng nhập ngày sinh nhật',
            'birthday.date' => 'Ngày sinh nhật không hợp lệ',
            'birthday.before' => 'Ngày sinh nhật phải trước ngày hôm nay',
            'birthday.after' => 'Ngày sinh nhật không hợp lệ',
        ]);

        $user->update([
            'birthday' => $validated['birthday'],
        ]);

        // Ghi log hoáº¡t Ä‘á»™ng
        ActivityLogger::log('update_birthday', 'Cập nhật ngày sinh nhật', ['birthday' => $validated['birthday']], $user->id, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Cập nhật ngày sinh nhật thành công!',
        ]);
    }

    /**
     * Đặt hoặc đổi mã PIN thanh toán
     */
    public function setPaymentPin(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_pin' => $user->hasPaymentPin() ? 'required|string|size:6' : 'nullable',
            'new_pin' => 'required|string|size:6|regex:/^[0-9]{6}$/',
            'confirm_pin' => 'required|string|size:6|same:new_pin',
        ], [
            'current_pin.required' => 'Vui lòng nhập mã PIN hiện tại',
            'current_pin.size' => 'Mã PIN phải có 6 chữ số',
            'new_pin.required' => 'Vui lòng nhập mã PIN mới',
            'new_pin.size' => 'Mã PIN phải có 6 chữ số',
            'new_pin.regex' => 'Mã PIN chỉ được chứa số từ 0-9',
            'confirm_pin.required' => 'Vui lòng xác nhận mã PIN',
            'confirm_pin.size' => 'Mã PIN xác nhận phải có 6 chữ số',
            'confirm_pin.same' => 'Mã PIN xác nhận không khớp',
        ]);

        // Nếu đã có PIN, yêu cầu nhập PIN hiện tại
        if ($user->hasPaymentPin()) {
            if (!$user->verifyPaymentPin($validated['current_pin'])) {
                return response()->json([
                    'status' => 'error',
                    'title' => 'Thất Bại',
                    'message' => 'Mã PIN hiện tại không chính xác!',
                ], 422);
            }
        }

        // Äáº·t PIN má»›i
        $user->setPaymentPin($validated['new_pin']);

        // Ghi log hoáº¡t Ä‘á»™ng
        ActivityLogger::log('set_payment_pin', $user->hasPaymentPin() ? 'Đổi mã PIN thanh toán' : 'Đặt mã PIN thanh toán', [], $user->id, $request);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => $user->hasPaymentPin() ? 'Đổi mã PIN thanh toán thành công!' : 'Đặt mã PIN thanh toán thành công!',
        ]);
    }
}




