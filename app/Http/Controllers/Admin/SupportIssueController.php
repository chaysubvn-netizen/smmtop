<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportIssue;
use App\Models\SupportDepartment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SupportIssueController extends Controller
{
    public function index()
    {
        $issues = SupportIssue::with('department')
            ->whereHas('department')
            ->orderBy('support_department_id')
            ->orderBy('order')
            ->orderBy('created_at', 'desc')
            ->get();
        $departments = SupportDepartment::orderBy('order')->get(['id', 'name', 'is_active']);
        return Inertia::render('Admin/SupportIssues', [
            'issues' => $issues->map(fn ($item) => [
                'id' => $item->id, 'support_department_id' => $item->support_department_id,
                'department_name' => $item->department?->name, 'name' => $item->name,
                'description' => $item->description, 'order' => (int) $item->order,
                'is_active' => (bool) $item->is_active,
            ])->values(),
            'departments' => $departments,
            'config' => [
                'storeUrl' => route('admin.support-issues.store'),
                'updateUrl' => route('admin.support-issues.update', ['support_issue' => '__ID__']),
                'deleteUrl' => route('admin.support-issues.destroy', ['support_issue' => '__ID__']),
            ],
        ]);
    }

    public function create()
    {
        $departments = SupportDepartment::where('is_active', true)->orderBy('order')->get();
        return redirect()->route('admin.support-issues.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'support_department_id' => 'required|exists:support_departments,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
        ], [
            'support_department_id.required' => 'Vui lòng chọn bộ phận hỗ trợ',
            'support_department_id.exists' => 'Bộ phận hỗ trợ không tồn tại',
            'name.required' => 'Vui lòng nhập tên vấn đề',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['order'] = $request->input('order', 0);

        SupportIssue::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm vấn đề hỗ trợ thành công!',
                'redirect' => route('admin.support-issues.index'),
            ]);
        }

        return redirect()->route('admin.support-issues.index')->with('success', 'Thêm vấn đề hỗ trợ thành công!');
    }

    public function edit(SupportIssue $supportIssue)
    {
        $departments = SupportDepartment::where('is_active', true)->orderBy('order')->get();
        return redirect()->route('admin.support-issues.index');
    }

    public function update(Request $request, SupportIssue $supportIssue)
    {
        $validated = $request->validate([
            'support_department_id' => 'required|exists:support_departments,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
        ], [
            'support_department_id.required' => 'Vui lòng chọn bộ phận hỗ trợ',
            'support_department_id.exists' => 'Bộ phận hỗ trợ không tồn tại',
            'name.required' => 'Vui lòng nhập tên vấn đề',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['order'] = $request->input('order', 0);

        $supportIssue->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật vấn đề hỗ trợ thành công!',
                'redirect' => route('admin.support-issues.index'),
            ]);
        }

        return redirect()->route('admin.support-issues.index')->with('success', 'Cập nhật vấn đề hỗ trợ thành công!');
    }

    public function destroy(SupportIssue $supportIssue)
    {
        if ($supportIssue->tickets()->count() > 0) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể xóa vấn đề này vì đã có ticket liên quan!',
                ], 400);
            }
            return back()->with('error', 'Không thể xóa vấn đề này vì đã có ticket liên quan!');
        }

        $supportIssue->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa vấn đề hỗ trợ thành công!',
            ]);
        }

        return redirect()->route('admin.support-issues.index')->with('success', 'Xóa vấn đề hỗ trợ thành công!');
    }
}
