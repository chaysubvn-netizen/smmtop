<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Client\DepositController as ClientDepositController;
use App\Models\DepositMilestone;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DepositMilestoneController extends Controller
{
    /** Danh sách mốc nạp tiền */
    public function index(Request $request)
    {
        DepositMilestone::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['is_active' => false]);

        $milestones = DepositMilestone::orderBy('min_amount')->get();

        return Inertia::render('Admin/DepositMilestones', [
            'milestones' => $milestones->map(fn (DepositMilestone $milestone) => [
                'id' => $milestone->id, 'min_amount' => (int) $milestone->min_amount,
                'bonus_percent' => (float) $milestone->bonus_percent, 'bonus_time' => (int) ($milestone->bonus_time ?? 0),
                'order' => (int) $milestone->order, 'is_active' => (bool) $milestone->is_active,
                'expires_at' => $milestone->expires_at?->toISOString(), 'is_expired' => $milestone->isExpired(),
                'duration_days' => $milestone->expires_at ? (int) $milestone->created_at->diffInDays($milestone->expires_at) : null,
            ])->values(),
            'stats' => [
                'total' => $milestones->count(), 'active' => $milestones->where('is_active', true)->count(),
                'permanent' => $milestones->whereNull('expires_at')->count(),
                'highest_bonus' => (float) ($milestones->max('bonus_percent') ?? 0),
            ],
            'config' => [
                'storeUrl' => route('admin.deposit-milestones.store'),
                'updateUrl' => route('admin.deposit-milestones.update', ['deposit_milestone' => '__ID__']),
                'deleteUrl' => route('admin.deposit-milestones.destroy', ['deposit_milestone' => '__ID__']),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'min_amount' => [
                'required',
                'integer',
                'min:0',
                Rule::unique('deposit_milestones', 'min_amount')->where(function ($query) {
                    return $query->where('site_id', Site::getCurrentSite()?->id);
                }),
            ],
            'bonus_percent' => 'required|numeric|min:0|max:100',
            'bonus_time' => 'nullable|integer|min:0',
            'duration_days' => 'nullable|integer|min:1',
        ], [
            'min_amount.required' => 'Vui lòng nhập số tiền nạp tối thiểu',
            'min_amount.integer' => 'Số tiền nạp tối thiểu phải là số nguyên',
            'min_amount.min' => 'Số tiền nạp tối thiểu phải lớn hơn hoặc bằng 0',
            'min_amount.unique' => 'Mốc nạp tiền này đã tồn tại',
            'bonus_percent.required' => 'Vui lòng nhập khuyến mãi',
            'bonus_percent.numeric' => 'Khuyến mãi phải là số',
            'bonus_percent.min' => 'Khuyến mãi phải lớn hơn hoặc bằng 0',
            'bonus_percent.max' => 'Khuyến mãi không được vượt quá 100%',
            'bonus_time.integer' => 'Thời gian thêm phải là số nguyên',
            'bonus_time.min' => 'Thời gian thêm phải lớn hơn hoặc bằng 0',
            'duration_days.integer' => 'Số ngày phải là số nguyên',
            'duration_days.min' => 'Số ngày phải lớn hơn hoặc bằng 1',
        ]);

        $maxOrder = DepositMilestone::max('order') ?? 0;
        $validated['order'] = $maxOrder + 1;
        $validated['is_active'] = $request->boolean('is_active');

        // Tính expires_at nếu có duration_days
        if ($request->filled('duration_days')) {
            $validated['expires_at'] = now()->addDays((int)$request->duration_days);
        }
        unset($validated['duration_days']);

        $milestone = DepositMilestone::create($validated);
        ClientDepositController::forgetDepositIndexCache('milestones', $milestone->site_id ?? null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm mốc nạp tiền thành công!',
                'redirect' => route('admin.deposit-milestones.index'),
            ]);
        }

        return redirect()->route('admin.deposit-milestones.index')->with('success', 'Thêm mốc nạp tiền thành công!');
    }

    /** Cập nhật mốc nạp tiền */
    public function update(Request $request, DepositMilestone $depositMilestone)
    {
        $validated = $request->validate([
            'min_amount' => [
                'required',
                'integer',
                'min:0',
                Rule::unique('deposit_milestones', 'min_amount')->where(function ($query) {
                    return $query->where('site_id', Site::getCurrentSite()?->id);
                })->ignore($depositMilestone->id),
            ],
            'bonus_percent' => 'required|numeric|min:0|max:100',
            'bonus_time' => 'nullable|integer|min:0',
            'duration_days' => 'nullable|integer|min:1',
        ], [
            'min_amount.required' => 'Vui lòng nhập số tiền nạp tối thiểu',
            'min_amount.integer' => 'Số tiền nạp tối thiểu phải là số nguyên',
            'min_amount.min' => 'Số tiền nạp tối thiểu phải lớn hơn hoặc bằng 0',
            'min_amount.unique' => 'Mốc nạp tiền này đã tồn tại',
            'bonus_percent.required' => 'Vui lòng nhập khuyến mãi',
            'bonus_percent.numeric' => 'Khuyến mãi phải là số',
            'bonus_percent.min' => 'Khuyến mãi phải lớn hơn hoặc bằng 0',
            'bonus_percent.max' => 'Khuyến mãi không được vượt quá 100%',
            'bonus_time.integer' => 'Thời gian thêm phải là số nguyên',
            'bonus_time.min' => 'Thời gian thêm phải lớn hơn hoặc bằng 0',
            'duration_days.integer' => 'Số ngày phải là số nguyên',
            'duration_days.min' => 'Số ngày phải lớn hơn hoặc bằng 1',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        if ($request->filled('duration_days')) {
            $baseDate = $depositMilestone->created_at ?? now();
            $validated['expires_at'] = $baseDate->copy()->addDays((int)$request->duration_days);
        } elseif ($request->has('duration_days') && $request->duration_days === '') {
            // Nếu xóa duration_days (để trống) thì xóa expires_at
            $validated['expires_at'] = null;
        }
        // Nếu không có duration_days trong request, giữ nguyên expires_at hiện tại

        // Xóa duration_days khỏi validated vì không phải là field trong database
        unset($validated['duration_days']);

        $depositMilestone->update($validated);
        ClientDepositController::forgetDepositIndexCache('milestones', $depositMilestone->site_id ?? null);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật mốc nạp tiền thành công!',
                'redirect' => route('admin.deposit-milestones.index'),
            ]);
        }

        return redirect()->route('admin.deposit-milestones.index')->with('success', 'Cập nhật mốc nạp tiền thành công!');
    }

    /** Xóa mốc nạp tiền */
    public function destroy(DepositMilestone $depositMilestone)
    {
        $siteId = $depositMilestone->site_id;
        $depositMilestone->delete();
        ClientDepositController::forgetDepositIndexCache('milestones', $siteId);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa mốc nạp tiền thành công!',
            ]);
        }

        return redirect()->route('admin.deposit-milestones.index')->with('success', 'Xóa mốc nạp tiền thành công!');
    }
}
