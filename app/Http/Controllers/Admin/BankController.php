<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Client\DepositController as ClientDepositController;
use App\Helpers\FileUploadHelper;
use App\Models\Bank;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BankController extends Controller
{
    /** Danh sách ngân hàng */
    public function index()
    {
        $banks = Bank::orderBy('created_at', 'desc')->get();
        $acbConfig = Bank::where('code', 'ACB')->where('api_provider', 'acb_direct')->first();
        $iconNames = ['VCB' => 'vietcombank', 'BIDV' => 'bidv', 'OCB' => 'ocb', 'MB' => 'mbbank', 'MBBANK' => 'mbbank', 'TCB' => 'techcombank', 'ACB' => 'acb', 'VPB' => 'vpbank', 'TPB' => 'tpbank', 'TPBANK' => 'tpbank', 'EIB' => 'eximbank', 'MSB' => 'msbank', 'VTLMONEY' => 'viettelmoney', 'SEAB' => 'seabank', 'THESIEURE' => 'thesieure', 'ZALOPAY' => 'zalopay'];
        $options = collect(Bank::getSupportedCodesForCoderent())->map(fn ($label, $code) => [
            'value' => Bank::API_PROVIDER_CODERENT.'|'.$code, 'label' => $label.' — SPAY5S', 'code' => $code,
            'icon' => asset('frontend/package/banks/'.($iconNames[$code] ?? strtolower($code)).'.png'),
        ])->values()->push(['value' => 'acb_direct|ACB', 'label' => 'ACB — Direct API', 'code' => 'ACB', 'icon' => asset('frontend/package/banks/acb.png')])
        ->push(['value' => 'trc20|TRC20', 'label' => 'USDT (TRC20) — TronGrid', 'code' => 'TRC20', 'icon' => asset('frontend/package/banks/usdt.png')]);
        $acbToken = json_decode($acbConfig?->api_token, true) ?: [];

        return Inertia::render('Admin/Banks', [
            'banks' => $banks->map(fn (Bank $bank) => [
                'id' => $bank->id, 'name' => $bank->name, 'code' => $bank->code, 'api_provider' => $bank->api_provider,
                'account_number' => $bank->account_number, 'account_name' => $bank->account_name,
                'icon' => $bank->icon ? asset(ltrim($bank->icon, '/')) : null, 'is_active' => (bool) $bank->is_active,
            ])->values(),
            'bankOptions' => $options,
            'acbConfig' => ['username' => $acbToken['username'] ?? '', 'account_number' => $acbConfig?->account_number ?? '', 'configured' => (bool) $acbConfig],
            'stats' => ['total' => $banks->count(), 'active' => $banks->where('is_active', true)->count(), 'inactive' => $banks->where('is_active', false)->count(), 'providers' => $banks->pluck('api_provider')->filter()->unique()->count()],
            'config' => ['storeUrl' => route('admin.banks.store'), 'updateUrl' => route('admin.banks.update', ['bank' => '__ID__']), 'deleteUrl' => route('admin.banks.destroy', ['bank' => '__ID__']), 'saveAcbUrl' => route('admin.banks.save-acb')],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $coderent = Bank::getSupportedCodesForCoderent();
        $options = [];
        foreach ($coderent as $code => $label) {
            $options[] = ['value' => Bank::API_PROVIDER_CODERENT . '|' . $code, 'label' => $label . ' — SPAY5S', 'code' => $code];
        }
        $options[] = ['value' => 'acb_direct|ACB', 'label' => 'ACB — Direct API', 'code' => 'ACB'];
        $options[] = ['value' => 'trc20|TRC20', 'label' => 'USDT (TRC20) — TronGrid', 'code' => 'TRC20'];
        $bankCodeConfig = [
            'options' => $options,
            'name' => 'bank_option',
            'placeholder' => 'Chọn ngân hàng (SPAY5S, ACB Direct, TRC20)',
            'searchPlaceholder' => 'Tìm ngân hàng...',
            'selected' => old('bank_option'),
        ];
        $banksIconPath = 'frontend/package/banks';
        $banksBaseUrl = rtrim(asset($banksIconPath), '/');
        $codeToFilename = [
            'VCB' => 'vietcombank',
            'BIDV' => 'bidv',
            'OCB' => 'ocb',
            'MB' => 'mbbank',
            'MBBANK' => 'mbbank',
            'TCB' => 'techcombank',
            'ACB' => 'acb',
            'VPB' => 'vpbank',
            'TPB' => 'tpbank',
            'TPBANK' => 'tpbank',
            'EIB' => 'eximbank',
            'MSB' => 'msbank',
            'VTLMONEY' => 'viettelmoney',
            'SEAB' => 'seabank',
            'THESIEURE' => 'thesieure',
            'ZALOPAY' => 'zalopay',
        ];
        $bankIconUrls = [];
        foreach ($coderent as $code => $label) {
            $name = $codeToFilename[$code] ?? strtolower($code);
            $bankIconUrls[$code] = $banksBaseUrl . '/' . $name . '.png';
        }
        $adminBanksFormConfig = ['redirectUrl' => route('admin.banks.index')];
        $adminPageAssets = ['css' => ['admin-orders', 'admin-alpine-select', 'admin-banks-form'], 'js' => ['admin-alpine-select', 'admin-banks-form']];
        return view('admin.banks.create', compact('bankCodeConfig', 'bankIconUrls', 'adminBanksFormConfig', 'adminPageAssets'));
    }

    /** Lưu ngân hàng mới */
    public function store(Request $request)
    {
        $bankOption = $request->input('bank_option');
        $provider = null;
        $code = null;
        if (is_string($bankOption) && str_contains($bankOption, '|')) {
            [$provider, $code] = explode('|', $bankOption, 2);
        }
        $validProvider = in_array($provider, [Bank::API_PROVIDER_CODERENT, 'acb_direct'], true);
        $validCode = $validProvider && (
            ($provider === Bank::API_PROVIDER_CODERENT && array_key_exists($code, Bank::getSupportedCodesForCoderent()))
            || ($provider === 'acb_direct' && $code === 'ACB')
        );
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'bank_option' => 'required|string',
                'account_number' => 'required|string|max:255',
                'account_name' => 'required|string|max:255',
                'api_token' => $provider === 'acb_direct' ? 'nullable|string|max:5000' : 'required|string|max:5000',
                'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'is_active' => 'nullable|boolean',
            ]);
            if (!$validProvider || !$validCode) {
                throw ValidationException::withMessages(['bank_option' => ['Vui lòng chọn ngân hàng hợp lệ.']]);
            }
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
            }
            throw $e;
        }

        $data = $request->only(['name', 'account_number', 'account_name', 'api_token', 'is_active']);
        $data['code'] = $code;
        $data['api_provider'] = $provider;

        // Upload icon vào public/uploads (đường dẫn tuyệt đối)
        if ($request->hasFile('icon')) {
            $uploadPath = public_path('uploads/banks/icons');
            $icon = $request->file('icon');
            $validation = FileUploadHelper::validateAndSanitize($icon, 'image', 2048);
            if (!$validation['valid']) {
                return back()->with('error', 'Icon: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($icon, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                $data['icon'] = '/uploads/banks/icons/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file icon.')->withInput();
            }
        }

        $data['is_active'] = $request->has('is_active') ? true : false;

        $bank = Bank::create($data);
        ClientDepositController::forgetDepositIndexCache('banks', $bank->site_id ?? null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm ngân hàng thành công!'
            ]);
        }

        return redirect()->route('admin.banks.index')
            ->with('success', 'Thêm ngân hàng thành công!');
    }

    /** Chi tiết ngân hàng */
    public function show(string $id)
    {
        $bank = Bank::findOrFail($id);
        return view('admin.banks.show', compact('bank'));
    }

    /** Form sửa ngân hàng */
    public function edit(string $id)
    {
        $bank = Bank::findOrFail($id);
        $coderent = Bank::getSupportedCodesForCoderent();
        $options = [];
        foreach ($coderent as $code => $label) {
            $options[] = ['value' => Bank::API_PROVIDER_CODERENT . '|' . $code, 'label' => $label . ' — SPAY5S', 'code' => $code];
        }
        $options[] = ['value' => 'acb_direct|ACB', 'label' => 'ACB — Direct API', 'code' => 'ACB'];
        $options[] = ['value' => 'trc20|TRC20', 'label' => 'USDT (TRC20) — TronGrid', 'code' => 'TRC20'];
        $bankCodeConfig = [
            'options' => $options,
            'name' => 'bank_option',
            'placeholder' => 'Chọn ngân hàng (SPAY5S, ACB Direct, TRC20)',
            'searchPlaceholder' => 'Tìm ngân hàng...',
            'selected' => old('bank_option', ($bank->api_provider ?? Bank::API_PROVIDER_CODERENT) . '|' . $bank->code),
        ];
        $banksIconPath = 'frontend/package/banks';
        $banksBaseUrl = rtrim(asset($banksIconPath), '/');
        $codeToFilename = [
            'VCB' => 'vietcombank',
            'BIDV' => 'bidv',
            'OCB' => 'ocb',
            'MB' => 'mbbank',
            'MBBANK' => 'mbbank',
            'TCB' => 'techcombank',
            'ACB' => 'acb',
            'VPB' => 'vpbank',
            'TPB' => 'tpbank',
            'TPBANK' => 'tpbank',
            'EIB' => 'eximbank',
            'MSB' => 'msbank',
            'VTLMONEY' => 'viettelmoney',
            'SEAB' => 'seabank',
            'THESIEURE' => 'thesieure',
            'ZALOPAY' => 'zalopay',
        ];
        $bankIconUrls = [];
        foreach ($coderent as $code => $label) {
            $name = $codeToFilename[$code] ?? strtolower($code);
            $bankIconUrls[$code] = $banksBaseUrl . '/' . $name . '.png';
        }
        $adminBanksFormConfig = ['redirectUrl' => route('admin.banks.index')];
        $adminPageAssets = ['css' => ['admin-orders', 'admin-alpine-select', 'admin-banks-form'], 'js' => ['admin-alpine-select', 'admin-banks-form']];
        return view('admin.banks.edit', compact('bank', 'bankCodeConfig', 'bankIconUrls', 'adminBanksFormConfig', 'adminPageAssets'));
    }

    /** Cập nhật ngân hàng */
    public function update(Request $request, string $id)
    {
        $bank = Bank::findOrFail($id);
        $bankOption = $request->input('bank_option');
        $provider = null;
        $code = null;
        if (is_string($bankOption) && str_contains($bankOption, '|')) {
            [$provider, $code] = explode('|', $bankOption, 2);
        }
        $validProvider = in_array($provider, [Bank::API_PROVIDER_CODERENT, 'acb_direct', 'trc20'], true);
        $validCode = $validProvider && (
            ($provider === Bank::API_PROVIDER_CODERENT && array_key_exists($code, Bank::getSupportedCodesForCoderent()))
            || ($provider === 'acb_direct' && $code === 'ACB')
            || ($provider === 'trc20' && $code === 'TRC20')
        );
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'bank_option' => 'required|string',
                'account_number' => 'required|string|max:255',
                'account_name' => 'required|string|max:255',
                'api_token' => 'nullable|string|max:5000',
                'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'is_active' => 'nullable|boolean',
            ]);
            if (!$validProvider || !$validCode) {
                throw ValidationException::withMessages(['bank_option' => ['Vui lòng chọn ngân hàng hợp lệ.']]);
            }
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
            }
            throw $e;
        }

        $data = $request->only(['name', 'account_number', 'account_name', 'is_active']);
        if ($request->filled('api_token')) {
            $data['api_token'] = $request->input('api_token');
        }
        $data['code'] = $code;
        $data['api_provider'] = $provider;

        if ($request->hasFile('icon')) {
            $uploadPath = public_path('uploads/banks/icons');
            if ($bank->icon && file_exists(public_path($bank->icon))) {
                @unlink(public_path($bank->icon));
            }

            $icon = $request->file('icon');
            $validation = FileUploadHelper::validateAndSanitize($icon, 'image', 2048);
            if (!$validation['valid']) {
                return back()->with('error', 'Icon: ' . $validation['error'])->withInput();
            }
            $fullPath = FileUploadHelper::moveToSafeLocation($icon, $validation['sanitized_name'], $uploadPath);
            if ($fullPath) {
                $data['icon'] = '/uploads/banks/icons/' . $validation['sanitized_name'];
            } else {
                return back()->with('error', 'Không thể lưu file icon.')->withInput();
            }
        }

        $data['is_active'] = $request->has('is_active') ? true : false;

        $bank->update($data);
        ClientDepositController::forgetDepositIndexCache('banks', $bank->site_id ?? null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật ngân hàng thành công!'
            ]);
        }

        return redirect()->route('admin.banks.index')
            ->with('success', 'Cập nhật ngân hàng thành công!');
    }

    /** Xóa ngân hàng */
    public function destroy(string $id)
    {
        $bank = Bank::findOrFail($id);
        if ($bank->icon && file_exists(public_path($bank->icon))) {
            @unlink(public_path($bank->icon));
        }

        $siteId = $bank->site_id;
        $bank->delete();
        ClientDepositController::forgetDepositIndexCache('banks', $siteId);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json(['status' => 'success', 'message' => 'Xóa ngân hàng thành công!']);
        }

        return redirect()->route('admin.banks.index')
            ->with('success', 'Xóa ngân hàng thành công!');
    }

    /** Lưu thông tin ACB Direct API */
    public function saveAcb(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'account_number' => 'required|string',
        ]);

        $bank = Bank::where('code', 'ACB')->where('api_provider', 'acb_direct')->first();
        if (!$bank) {
            $bank = new Bank();
            $bank->code = 'ACB';
            $bank->api_provider = 'acb_direct';
            $bank->name = 'ACB Direct API';
            $bank->account_name = 'ACB Direct';
            $bank->is_active = true;
        }

        $bank->account_number = $request->account_number;

        $data = json_decode($bank->api_token, true) ?: [];
        $data['username'] = $request->username;
        $data['password'] = $request->password;

        $bank->api_token = json_encode($data);

        // Đăng nhập thử để lấy token và verify luôn thông tin
        $acb = new \App\Class\Acb();
        $res = $acb->login_acb($request->username, $request->password);

        if (isset($res['accessToken'])) {
            $data['accessToken'] = $res['accessToken'];
            $bank->api_token = json_encode($data);
            $bank->save();
            ClientDepositController::forgetDepositIndexCache('banks', $bank->site_id ?? null);
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'success', 'message' => 'Đăng nhập ACB thành công!']);
            }
            return back()->with('success', 'Đăng nhập ACB thành công!');
        } else {
            $bank->save();
            ClientDepositController::forgetDepositIndexCache('banks', $bank->site_id ?? null);
            $message = 'Đã lưu cấu hình, nhưng ACB trả về lỗi đăng nhập: '.($res['description'] ?? json_encode($res));
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'warning', 'message' => $message], 422);
            }
            return back()->with('warning', $message);
        }
    }
}
