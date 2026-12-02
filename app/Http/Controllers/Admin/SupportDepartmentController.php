<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportDepartment;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SupportDepartmentController extends Controller
{
    public function index()
    {
        $departments = SupportDepartment::orderBy('order')->orderBy('created_at', 'desc')->get();
        return Inertia::render('Admin/SupportDepartments', [
            'departments' => $departments->map(fn ($item) => [
                'id' => $item->id, 'name' => $item->name, 'description' => $item->description,
                'order' => (int) $item->order, 'is_active' => (bool) $item->is_active,
            ])->values(),
            'config' => [
                'storeUrl' => route('admin.support-departments.store'),
                'updateUrl' => route('admin.support-departments.update', ['support_department' => '__ID__']),
                'deleteUrl' => route('admin.support-departments.destroy', ['support_department' => '__ID__']),
            ],
        ]);
    }

    public function create()
    {
        return redirect()->route('admin.support-departments.index');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên bộ phận',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['order'] = $request->input('order', 0);

        SupportDepartment::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm bộ phận hỗ trợ thành công!',
                'redirect' => route('admin.support-departments.index'),
            ]);
        }

        return redirect()->route('admin.support-departments.index')->with('success', 'Thêm bộ phận hỗ trợ thành công!');
    }

    public function edit(SupportDepartment $supportDepartment)
    {
        return redirect()->route('admin.support-departments.index');
    }

    public function update(Request $request, SupportDepartment $supportDepartment)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên bộ phận',
            'order.integer' => 'Thứ tự phải là số nguyên',
            'order.min' => 'Thứ tự phải lớn hơn hoặc bằng 0',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['order'] = $request->input('order', 0);

        $supportDepartment->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật bộ phận hỗ trợ thành công!',
                'redirect' => route('admin.support-departments.index'),
            ]);
        }

        return redirect()->route('admin.support-departments.index')->with('success', 'Cập nhật bộ phận hỗ trợ thành công!');
    }

    public function destroy(SupportDepartment $supportDepartment)
    {
        // Check if department has tickets
        if ($supportDepartment->tickets()->count() > 0) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể xóa bộ phận này vì đã có ticket liên quan!',
                ], 400);
            }
            return back()->with('error', 'Không thể xóa bộ phận này vì đã có ticket liên quan!');
        }

        $supportDepartment->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa bộ phận hỗ trợ thành công!',
            ]);
        }

        return redirect()->route('admin.support-departments.index')->with('success', 'Xóa bộ phận hỗ trợ thành công!');
    }
}
