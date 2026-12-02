<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function redirect(Request $request)
    {
        $code = $request->get('code') ?? $request->get('username');

        if ($code) {
            $referrer = User::where('referral_code', $code)
                ->orWhere('username', $code)
                ->first();

            if ($referrer) {
                $referrer->increment('affiliate_clicks');
                session(['referral_code' => $referrer->referral_code]);
            }
        }

        return redirect()->route('register', ['code' => $code]);
    }
}
