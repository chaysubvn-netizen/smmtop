<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Order;

class ApiToolController extends Controller
{
    public function index()
    {
        $site = \App\Models\Site::getCurrentSite();
        return Inertia::render('Admin/ApiTool', compact('site'));
    }

    public function updateKey(Request $request)
    {
        $site = \App\Models\Site::getCurrentSite();
        if (!$site) {
            return back()->with('error', 'Không tìm thấy cấu hình website.');
        }

        $newKey = $request->input('admin_api_key');
        if ($request->has('regenerate')) {
            $newKey = strtolower(\Illuminate\Support\Str::random(32));
        }

        $site->update([
            'admin_api_key' => $newKey
        ]);

        return back()->with('success', 'Cập nhật Admin API Key thành công!');
    }

    public function manualOrders(Request $request)
    {
        $query = Order::with('service')->whereHas('provider', fn ($q) => $q->where('domain', 'manual'))->latest();
        if ($request->filled('order')) $query->whereKey($request->integer('order'));
        return response()->json($query->limit(min($request->integer('limit', 100), 500))->get());
    }

    public function manualUpdate(Request $request)
    {
        $data = $request->validate(['order'=>'required|integer','status'=>'nullable|string|max:30','start_count'=>'nullable|integer|min:0','remains'=>'nullable|integer|min:0','charge'=>'nullable|numeric|min:0','cancel_note'=>'nullable|string|max:1000']);
        $order = Order::whereKey($data['order'])->whereHas('provider', fn ($q) => $q->where('domain', 'manual'))->firstOrFail();
        $order->fill(array_intersect_key($data, array_flip(['status','start_count','remains','charge','cancel_note'])))->save();
        return response()->json(['status'=>'success','order'=>$order->id,'message'=>'Cập nhật đơn tay thành công']);
    }
}
