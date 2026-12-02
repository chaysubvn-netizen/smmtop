<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Client\DepositController as ClientDepositController;
use App\Models\DepositConfig;
use App\Models\Site;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DepositConfigController extends Controller
{
    /** Cấu hình nạp tiền */
    public function index()
    {
        $site = Site::getCurrentSite();
        $config = DepositConfig::getActive();
        $config ??= DepositConfig::first();
        if (!$config) {
            $config = DepositConfig::create([
                'invoice_content_template' => 'NAP{random} {date} {time}',
                'invoice_expire_minutes' => 30,
                'min_amount' => 10000,
                'max_amount' => 100000000,
                'is_active' => true,
                'site_id' => $site?->id,
            ]);
        }

        $paypalConfigured = filled($site?->paypal_client_id) && filled($site?->paypal_client_secret);
        
        return Inertia::render('Admin/DepositConfig', [
            'config' => [
                'invoice_content_template' => $config->invoice_content_template,
                'invoice_expire_minutes' => (int) $config->invoice_expire_minutes,
                'min_amount' => (int) $config->min_amount,
                'max_amount' => (int) $config->max_amount,
                'is_active' => (bool) $config->is_active,
            ],
            'paypal' => [
                'enabled' => (bool) ($site?->paypal_enabled ?? false),
                'client_id' => (string) ($site?->paypal_client_id ?? ''),
                'client_secret' => $paypalConfigured ? '••••••••••••' : '',
                'has_secret' => $paypalConfigured,
                'mode' => (string) ($site?->paypal_mode ?? 'sandbox'),
                'usd_vnd_rate' => (int) ($site?->paypal_usd_vnd_rate ?? 25000),
                'min_usd' => (float) ($site?->paypal_min_usd ?? 50),
            ],
            'cryptomus' => [
                'enabled' => (bool) ($site?->cryptomus_enabled ?? false),
                'merchant_id' => (string) ($site?->cryptomus_merchant_id ?? ''),
                'api_key' => $site?->cryptomus_api_key ? '••••••••••••' : '',
                'has_key' => filled($site?->cryptomus_api_key),
                'usd_vnd_rate' => (int) ($site?->cryptomus_usd_vnd_rate ?? 25000),
                'min_usd' => (float) ($site?->cryptomus_min_usd ?? 1),
            ],
            'updateUrl' => route('admin.deposit-configs.update'),
        ]);
    }

    /** Lưu cấu hình nạp tiền */
    public function update(Request $request)
    {
        $config = DepositConfig::getActive();
        $config ??= DepositConfig::first();
        if (!$config) {
            $config = DepositConfig::create([
                'invoice_content_template' => 'NAP{random} {date} {time}',
                'invoice_expire_minutes' => 30,
                'min_amount' => 10000,
                'max_amount' => 100000000,
                'is_active' => true,
            ]);
        }

        $request->validate([
            'invoice_content_template' => 'required|string|max:5000',
            'invoice_expire_minutes' => 'required|integer|min:1|max:1440',
            'min_amount' => 'required|integer|min:1000',
            'max_amount' => 'required|integer|min:1000|gt:min_amount',
            'is_active' => 'nullable|boolean',
            'paypal.enabled' => 'nullable|boolean',
            'paypal.client_id' => 'nullable|string|max:255',
            'paypal.client_secret' => 'nullable|string|max:500',
            'paypal.mode' => 'required|in:sandbox,live',
            'paypal.usd_vnd_rate' => 'required|integer|min:1|max:1000000000',
            'paypal.min_usd' => 'required|numeric|min:1|max:1000000000',
            'cryptomus.enabled' => 'nullable|boolean', 'cryptomus.merchant_id' => 'nullable|string|max:255', 'cryptomus.api_key' => 'nullable|string|max:1000', 'cryptomus.usd_vnd_rate' => 'required|integer|min:1', 'cryptomus.min_usd' => 'required|numeric|min:.01',
        ], [
            'invoice_content_template.required' => 'Vui lòng nhập template nội dung hóa đơn',
            'invoice_expire_minutes.required' => 'Vui lòng nhập thời gian hết hạn',
            'invoice_expire_minutes.min' => 'Thời gian hết hạn tối thiểu là 1 phút',
            'invoice_expire_minutes.max' => 'Thời gian hết hạn tối đa là 1440 phút (24 giờ)',
            'min_amount.required' => 'Vui lòng nhập số tiền tối thiểu',
            'min_amount.min' => 'Số tiền tối thiểu phải lớn hơn hoặc bằng 1,000₫',
            'max_amount.required' => 'Vui lòng nhập số tiền tối đa',
            'max_amount.min' => 'Số tiền tối đa phải lớn hơn hoặc bằng 1,000₫',
            'max_amount.gt' => 'Số tiền tối đa phải lớn hơn số tiền tối thiểu',
        ]);

        $config->update([
            'invoice_content_template' => $request->invoice_content_template,
            'invoice_expire_minutes' => $request->invoice_expire_minutes,
            'min_amount' => $request->min_amount,
            'max_amount' => $request->max_amount,
            'is_active' => $request->boolean('is_active'),
        ]);

        $site = Site::getCurrentSite();
        if ($site) {
            $paypal = $request->input('paypal', []);
            $secretInput = trim((string) ($paypal['client_secret'] ?? ''));
            $site->forceFill([
                'paypal_enabled' => (bool) ($paypal['enabled'] ?? false),
                'paypal_client_id' => trim((string) ($paypal['client_id'] ?? '')) ?: null,
                'paypal_mode' => $paypal['mode'],
                'paypal_usd_vnd_rate' => (int) $paypal['usd_vnd_rate'],
                'paypal_min_usd' => (float) $paypal['min_usd'],
            ]);
            $cryptomus = $request->input('cryptomus', []);
            $site->forceFill(['cryptomus_enabled' => (bool) ($cryptomus['enabled'] ?? false), 'cryptomus_merchant_id' => trim((string) ($cryptomus['merchant_id'] ?? '')) ?: null, 'cryptomus_usd_vnd_rate' => (int) ($cryptomus['usd_vnd_rate'] ?? 25000), 'cryptomus_min_usd' => (float) ($cryptomus['min_usd'] ?? 1)]);
            $key = trim((string) ($cryptomus['api_key'] ?? ''));
            if ($key !== '' && $key !== '••••••••••••') $site->cryptomus_api_key = Crypt::encryptString($key);
            if ($secretInput !== '' && $secretInput !== '••••••••••••') {
                $site->paypal_client_secret = Crypt::encryptString($secretInput);
            }
            $site->save();
        }

        ClientDepositController::forgetDepositIndexCache('config', $config->site_id ?? null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success', 'message' => 'Cập nhật cấu hình nạp tiền thành công!']);
        }

        return redirect()->route('admin.deposit-configs.index')
            ->with('success', 'Cập nhật cấu hình nạp tiền thành công!');
    }
}
