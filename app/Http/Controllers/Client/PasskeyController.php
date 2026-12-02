<?php

namespace App\Http\Controllers\Client;

use App\Helpers\ActivityLogger;
use App\Http\Controllers\Controller;
use App\Models\Passkey;
use App\Models\Site;
use App\Models\User;
use App\Services\TelegramSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use lbuchs\WebAuthn\Binary\ByteBuffer;
use lbuchs\WebAuthn\WebAuthn;
use Throwable;

class PasskeyController extends Controller
{
    private function relyingPartyId(Request $request): string
    {
        $originHost = parse_url((string) $request->headers->get('Origin'), PHP_URL_HOST);
        $rpId = is_string($originHost) && $originHost !== ''
            ? strtolower(rtrim($originHost, '.'))
            : strtolower(rtrim($request->getHost(), '.'));
        return $rpId;
    }

    private function webauthn(Request $request, ?string $rpId = null): WebAuthn
    {
        $rpId ??= $this->relyingPartyId($request);
        $site = Site::getCurrentSite();
        return new WebAuthn($site?->site_name ?: config('app.name'), $rpId, ['none'], true);
    }

    private function challengeKey(Request $request, string $purpose): string
    {
        return "webauthn.{$purpose}." . hash('sha256', $request->getHost());
    }

    private static function userHandle(User $user): string
    {
        return hash('sha256', 'passkey-user:' . $user->getAuthIdentifier(), true);
    }

    private static function decode(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if ($decoded === false) throw new \InvalidArgumentException('Dữ liệu Passkey không hợp lệ.');
        return $decoded;
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public function options(Request $request)
    {
        $request->validate(['name' => 'nullable|string|max:100']);
        $user = $request->user();
        $rpId = $this->relyingPartyId($request);
        $wa = $this->webauthn($request, $rpId);
        $exclude = $user->passkeys()->get()->map(fn ($key) => new ByteBuffer(self::decode($key->credential_id)))->all();
        $args = $wa->getCreateArgs(self::userHandle($user), $user->username ?: $user->email, $user->name ?: $user->username, 120, 'required', 'required', false, $exclude);
        $request->session()->put($this->challengeKey($request, 'register'), $wa->getChallenge()->getBinaryString());
        $request->session()->put($this->challengeKey($request, 'register-rpid'), $rpId);
        $request->session()->put($this->challengeKey($request, 'register-name'), trim($request->input('name', '')) ?: 'Passkey');
        return response()->json($args);
    }

    public function store(Request $request)
    {
        $request->validate(['clientDataJSON' => 'required|string', 'attestationObject' => 'required|string']);
        $key = $this->challengeKey($request, 'register');
        $challenge = $request->session()->pull($key);
        if (!$challenge) return response()->json(['message' => 'Phiên đăng ký đã hết hạn. Vui lòng thử lại.'], 422);

        try {
            $rpId = $request->session()->pull($this->challengeKey($request, 'register-rpid'));
            if (!$rpId) return response()->json(['message' => 'Phiên đăng ký đã hết hạn. Vui lòng thử lại.'], 422);
            $wa = $this->webauthn($request, $rpId);
            $data = $wa->processCreate(self::decode($request->clientDataJSON), self::decode($request->attestationObject), $challenge, true, true, false);
            $credentialId = $data->credentialId;
            $credentialHash = hash('sha256', $credentialId);
            if (Passkey::where('credential_hash', $credentialHash)->exists()) {
                return response()->json(['message' => 'Khóa truy cập này đã được thêm.'], 422);
            }
            $request->user()->passkeys()->create([
                'credential_hash' => $credentialHash,
                'credential_id' => self::encode($credentialId),
                'public_key' => $data->credentialPublicKey,
                'sign_count' => $data->signatureCounter ?? 0,
                'name' => $request->session()->pull($this->challengeKey($request, 'register-name'), 'Passkey'),
            ]);
            return response()->json(['message' => 'Đã thêm khóa truy cập.']);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Không thể xác minh khóa truy cập. Hãy thử lại trên kết nối HTTPS.'], 422);
        }
    }

    public function destroy(Request $request, Passkey $passkey)
    {
        abort_unless($passkey->user_id === $request->user()->id, 404);
        $passkey->delete();
        return response()->json(['message' => 'Đã xóa khóa truy cập.']);
    }

    public function index(Request $request)
    {
        return response()->json(['passkeys' => $request->user()->passkeys()->latest()->get(['id', 'name', 'created_at'])]);
    }

    public function loginOptions(Request $request)
    {
        $rpId = $this->relyingPartyId($request);
        $wa = $this->webauthn($request, $rpId);
        $args = $wa->getGetArgs([], 120, false, false, false, true, true, 'required');
        $request->session()->put($this->challengeKey($request, 'login'), $wa->getChallenge()->getBinaryString());
        $request->session()->put($this->challengeKey($request, 'login-rpid'), $rpId);
        return response()->json($args);
    }

    public function login(Request $request)
    {
        $request->validate(['id' => 'required|string', 'clientDataJSON' => 'required|string', 'authenticatorData' => 'required|string', 'signature' => 'required|string', 'userHandle' => 'nullable|string']);
        $challengeKey = $this->challengeKey($request, 'login');
        $challenge = $request->session()->pull($challengeKey);
        if (!$challenge) return response()->json(['message' => 'Phiên đăng nhập đã hết hạn. Vui lòng thử lại.'], 422);
        $rpId = $request->session()->pull($this->challengeKey($request, 'login-rpid'));
        if (!$rpId) return response()->json(['message' => 'Phiên đăng nhập đã hết hạn. Vui lòng thử lại.'], 422);

        try {
            $credentialId = self::decode($request->id);
            $passkey = Passkey::where('credential_hash', hash('sha256', $credentialId))->firstOrFail();
            $site = Site::getCurrentSite();
            $user = User::findOrFail($passkey->user_id);
            if ($site && (int) $user->site_id !== (int) $site->id) {
                return response()->json(['message' => 'Khóa truy cập không thuộc website này.'], 403);
            }
            if ($request->filled('userHandle') && !hash_equals(self::userHandle($user), self::decode($request->userHandle))) {
                return response()->json(['message' => 'Khóa truy cập không khớp với tài khoản.'], 422);
            }
            if ($user->is_banned) return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);

            $wa = $this->webauthn($request, $rpId);
            $wa->processGet(self::decode($request->clientDataJSON), self::decode($request->authenticatorData), self::decode($request->signature), $passkey->public_key, $challenge, $passkey->sign_count, true, true);
            $passkey->update(['sign_count' => max($passkey->sign_count, (int) $wa->getSignatureCounter())]);

            if ($user->two_factor_enabled && (($user->two_factor_method === 'telegram' && filled($user->telegram_chat_id)) || ($user->two_factor_method !== 'telegram' && filled($user->two_factor_secret)))) {
                $request->session()->put('login_2fa_user_id', $user->id);
                $request->session()->put('login_2fa_remember', false);
                if ($user->two_factor_method === 'telegram') {
                    $code = app(TelegramSecurityService::class)->sendOtp($user, Site::getCurrentSite(), 'đăng nhập');
                    $request->session()->put('login_telegram_otp_hash', bcrypt($code));
                    $request->session()->put('login_telegram_otp_expires_at', now()->addMinutes(5)->timestamp);
                }
                return response()->json(['status' => '2fa_required', 'method' => $user->two_factor_method, 'message' => 'Vui lòng hoàn tất xác thực hai yếu tố.']);
            }

            Auth::login($user);
            $request->session()->regenerate();
            ActivityLogger::logLogin($user->id, $request, false);
            return response()->json(['redirect' => '/client/order']);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Không thể xác minh khóa truy cập.'], 422);
        }
    }
}
