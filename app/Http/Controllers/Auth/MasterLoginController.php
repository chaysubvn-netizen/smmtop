<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MasterLoginController extends Controller
{
    public function login(Request $request)
    {
        $token = $request->query('token');

        if (!$token) {
            abort(403, 'Mã xác thực không hợp lệ.');
        }

        $site = Site::getCurrentSite();

        if (!$site || $site->main_site) {
            abort(403, 'Không xác định được website hoặc thao tác không được phép trên website chính.');
        }

        if (
            !is_string($site->master_login_token) ||
            $site->master_login_token === '' ||
            !hash_equals($site->master_login_token, (string) $token) ||
            !$site->master_login_token_expires ||
            $site->master_login_token_expires->isPast()
        ) {
            abort(403, 'Mã xác thực không đúng hoặc đã hết hạn.');
        }

        // Find the first admin user for this site
        $admin = User::withoutGlobalScope('site')
            ->where('site_id', $site->id)
            ->where('role', 'admin')
            ->first();

        if (!$admin || $admin->is_banned) {
            abort(403, 'Không tìm thấy tài khoản quản trị viên hợp lệ cho website này.');
        }

        // Clear token
        $site->master_login_token = null;
        $site->master_login_token_expires = null;
        $site->save();

        // Login as admin
        Auth::login($admin);
        $request->session()->regenerate();
        $request->session()->put('admin_site_id', $site->id);

        return redirect()->route('admin.dashboard')->with('success', 'Đã đăng nhập bằng quyền Master Admin.');
    }
}
