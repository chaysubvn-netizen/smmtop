<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\Site;
use App\Models\TermsAcceptance;
use App\Helpers\DeviceHelper;
use Illuminate\Support\Facades\Auth;

class TermsController extends Controller
{
    /**
     * Display terms of service page
     */
    public function index(Request $request)
    {
        $site = Site::getCurrentSite();

        if (!$site) {
            abort(404, 'Website không tồn tại');
        }

        $user = Auth::user();
        $mustAccept = $request->session()->get('must_accept', false);
        $hasAccepted = $user ? $user->hasAcceptedTerms() : false;

        // Use client layout view instead of landing view
        return view('client.terms.index', compact('site', 'mustAccept', 'hasAccepted', 'user'));
    }

    /**
     * Accept terms
     */
    public function accept(Request $request)
    {
        $request->validate([
            'accepted' => 'required|accepted',
        ], [
            'accepted.required' => 'Bạn phải đồng ý với điều khoản để tiếp tục sử dụng dịch vụ.',
            'accepted.accepted' => 'Bạn phải đồng ý với điều khoản để tiếp tục sử dụng dịch vụ.',
        ]);

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'title' => 'Lỗi',
                'message' => 'Vui lòng đăng nhập để tiếp tục.',
            ], 401);
        }

        // Get device info
        $deviceInfo = DeviceHelper::getDeviceInfo($request);

        // Mark terms as accepted
        $user->terms_accepted_at = now();
        $user->save();

        // Save acceptance record with device info
        TermsAcceptance::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device_type' => $deviceInfo['device_type'],
            'browser' => $deviceInfo['browser'],
            'os' => $deviceInfo['os'],
            'accepted_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'title' => 'Thành công',
            'message' => 'Bạn đã đồng ý với điều khoản sử dụng. Bây giờ bạn có thể sử dụng dịch vụ.',
            'redirect' => route('client.statistics'),
        ]);
    }
}
