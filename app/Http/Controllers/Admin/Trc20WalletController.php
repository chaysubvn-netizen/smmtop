<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Trc20Wallet;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class Trc20WalletController extends Controller
{
    public function index()
    {
        $wallets = Trc20Wallet::latest()->get();
        return Inertia::render('Admin/Trc20Wallets', [
            'wallets' => $wallets
        ]);
    }

    public function create()
    {
        return Inertia::render('Admin/Trc20Wallets/Form');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'qr_code' => 'nullable|url|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        Trc20Wallet::create($data);

        return redirect()->route('admin.trc20-wallets.index')->with('success', 'Đã thêm ví TRC20 thành công.');
    }

    public function edit(Trc20Wallet $trc20Wallet)
    {
        return Inertia::render('Admin/Trc20Wallets/Form', [
            'wallet' => $trc20Wallet
        ]);
    }

    public function update(Request $request, Trc20Wallet $trc20Wallet)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'qr_code' => 'nullable|url|max:2048',
            'is_active' => 'nullable|boolean',
        ]);

        $trc20Wallet->update($data);

        return redirect()->route('admin.trc20-wallets.index')->with('success', 'Đã cập nhật ví TRC20 thành công.');
    }

    public function destroy(Trc20Wallet $trc20Wallet)
    {
        $trc20Wallet->delete();
        return redirect()->route('admin.trc20-wallets.index')->with('success', 'Đã xóa ví TRC20.');
    }
}
