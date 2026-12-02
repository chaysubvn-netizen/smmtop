<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CardSource;
use App\Models\CardFee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class CardSourceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $sources = CardSource::withCount('fees')->orderBy('created_at', 'desc')->get();

        return Inertia::render('Admin/CardSources', [
            'sources' => $sources->map(fn (CardSource $source) => [
                'id' => $source->id, 'name' => $source->name, 'binance_id' => $source->binance_id,
                'account_name' => $source->account_name, 'qr_code_url' => $source->qr_code_url,
                'is_active' => (bool) $source->is_active, 'fees_count' => (int) $source->fees_count,
                'has_api_token' => filled($source->api_token), 'has_partner_key' => filled($source->partner_key),
            ])->values(),
            'stats' => ['total' => $sources->count(), 'active' => $sources->where('is_active', true)->count(), 'inactive' => $sources->where('is_active', false)->count(), 'configured' => $sources->filter(fn ($source) => filled($source->api_token) && filled($source->partner_key))->count()],
            'config' => ['storeUrl' => route('admin.card-sources.store'), 'updateUrl' => route('admin.card-sources.update', ['card_source' => '__ID__']), 'deleteUrl' => route('admin.card-sources.destroy', ['card_source' => '__ID__']), 'historyUrl' => route('admin.deposits.cards')],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'binance_id' => 'nullable|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'api_token' => 'nullable|string|max:255',
            'partner_key' => 'nullable|string|max:255',
            'qr_code_url' => 'nullable|url|max:512',
        ]);

        $data = $request->only(['name', 'binance_id', 'account_name', 'api_token', 'partner_key', 'qr_code_url']);
        $data['is_active'] = $request->boolean('is_active');

        CardSource::create($data);

        if ($request->expectsJson() || $request->ajax()) return response()->json(['status' => 'success', 'message' => 'Thêm nguồn Binance thành công!']);
        return back()->with('success', 'Thêm nguồn Binance thành công!');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $source = CardSource::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'binance_id' => 'nullable|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'api_token' => 'nullable|string|max:255',
            'partner_key' => 'nullable|string|max:255',
            'qr_code_url' => 'nullable|url|max:512',
        ]);

        $data = $request->only(['name', 'binance_id', 'account_name', 'qr_code_url']);
        if ($request->filled('api_token')) { $data['api_token'] = $request->api_token; }
        if ($request->filled('partner_key')) { $data['partner_key'] = $request->partner_key; }
        $data['is_active'] = $request->boolean('is_active');

        $source->update($data);

        if ($request->expectsJson() || $request->ajax()) return response()->json(['status' => 'success', 'message' => 'Cập nhật nguồn Binance thành công!']);
        return back()->with('success', 'Cập nhật nguồn Binance thành công!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $source = CardSource::findOrFail($id);
        $source->delete();

        if (request()->expectsJson() || request()->ajax()) return response()->json(['status' => 'success', 'message' => 'Xóa nguồn thẻ thành công!']);

        return back()->with('success', 'Xóa nguồn thẻ thành công!');
    }

}
