<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class MenuController extends Controller
{
    /** Danh sách menu */
    public function index(Request $request)
    {
        $query = Menu::query();
        if ($request->has('name') && $request->name) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        $menus = $query->where('parent_id', 0)->orderBy('position', 'asc')->orderBy('order', 'asc')->get();

        $menusByPosition = [
            1 => $menus->where('position', 1)->values(),
            2 => $menus->where('position', 2)->values(),
            3 => $menus->where('position', 3)->values(),
            4 => $menus->where('position', 4)->values(),
        ];
        
        $serialized = collect($menusByPosition)->map(fn ($items) => $items->map(fn (Menu $menu) => [
            'id' => $menu->id, 'name' => $menu->name, 'href' => $menu->href,
            'icon' => $menu->icon ? asset($menu->icon) : null, 'position' => (int) $menu->position,
            'order' => (int) $menu->order, 'status' => (bool) $menu->status,
            'target' => $menu->target ?: '_self', 'content' => $menu->content,
        ])->values());
        return Inertia::render('Admin/Menus', [
            'menusByPosition' => $serialized,
            'filters' => ['name' => (string) $request->get('name', '')],
            'config' => [
                'baseUrl' => route('admin.menus.index'), 'storeUrl' => route('admin.menus.store'),
                'updateUrl' => route('admin.menus.update', ['menu' => '__ID__']),
                'deleteUrl' => route('admin.menus.destroy', ['menu' => '__ID__']),
                'orderUrl' => route('admin.menus.update-order'),
            ],
        ]);
    }

    /** Thêm menu */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'href' => 'nullable|string|max:500',
            'icon' => 'required|image|mimes:png,jpg,jpeg,gif,webp|max:2048',
            'position' => 'required|in:1,2,3,4',
            'status' => 'required|in:0,1',
            'target' => 'nullable|in:_self,_blank',
            'content' => 'nullable|string',
        ]);

        $maxOrder = Menu::where('position', $validated['position'])->where('parent_id', 0)->max('order') ?? 0;

        if ($request->hasFile('icon')) {
            $icon = $request->file('icon');
            $ext = strtolower($icon->getClientOriginalExtension());
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                return response()->json(['status' => 'error', 'message' => 'Định dạng icon không hợp lệ!'], 422);
            }
            $iconName = 'menu_' . time() . '_' . uniqid() . '.' . $ext;
            $uploadPath = public_path('uploads/menus');
            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }
            $icon->move($uploadPath, $iconName);
            $validated['icon'] = 'uploads/menus/' . $iconName;
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Vui lòng chọn icon cho menu!'
            ], 422);
        }

        $menu = Menu::create([
            'name' => $validated['name'],
            'href' => $validated['href'] ?? null,
            'icon' => $validated['icon'],
            'position' => $validated['position'],
            'order' => $maxOrder + 1,
            'status' => $validated['status'] == '1',
            'target' => $request->input('target', '_self'),
            'content' => $validated['content'] ?? null,
            'parent_id' => 0,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tạo menu thành công!',
                'redirect' => route('admin.menus.index')
            ]);
        }

        return redirect()->route('admin.menus.index')->with('success', 'Tạo menu thành công!');
    }

    /** Cập nhật menu */
    public function update(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'href' => 'nullable|string|max:500',
            'icon' => 'nullable|image|mimes:png,jpg,jpeg,gif,webp|max:2048',
            'position' => 'required|in:1,2,3,4',
            'status' => 'required|in:0,1',
            'target' => 'nullable|in:_self,_blank',
            'content' => 'nullable|string',
        ], [], [
            'name' => 'tên menu',
            'href' => 'liên kết',
            'icon' => 'icon',
            'position' => 'vị trí',
            'status' => 'trạng thái',
        ]);

        if ($request->hasFile('icon')) {
            if ($menu->icon && File::exists(public_path($menu->icon))) {
                File::delete(public_path($menu->icon));
            }
            $icon = $request->file('icon');
            $ext = strtolower($icon->getClientOriginalExtension());
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                return response()->json(['status' => 'error', 'message' => 'Định dạng icon không hợp lệ!'], 422);
            }
            $iconName = 'menu_' . time() . '_' . uniqid() . '.' . $ext;
            $uploadPath = public_path('uploads/menus');
            if (!File::exists($uploadPath)) {
                File::makeDirectory($uploadPath, 0755, true);
            }
            $icon->move($uploadPath, $iconName);
            $validated['icon'] = 'uploads/menus/' . $iconName;
        } else {
            $validated['icon'] = $menu->icon;
        }

        $updateData = [
            'name' => $validated['name'],
            'href' => $validated['href'] ?? null,
            'position' => $validated['position'],
            'status' => $validated['status'] == '1',
            'target' => $request->input('target', '_self'),
            'content' => $validated['content'] ?? null,
            'icon' => $validated['icon'] ?? $menu->icon,
        ];
        
        $menu->update($updateData);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật menu thành công!'
            ]);
        }

        return redirect()->route('admin.menus.index')->with('success', 'Cập nhật menu thành công!');
    }

    /** Xóa menu */
    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);
        if ($menu->icon && File::exists(public_path($menu->icon))) {
            File::delete(public_path($menu->icon));
        }
        
        $menu->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa menu thành công!'
            ]);
        }

        return redirect()->route('admin.menus.index')->with('success', 'Xóa menu thành công!');
    }

    /** Cập nhật thứ tự menu */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'menus' => 'required|array',
            'menus.*.id' => 'required|exists:menus,id',
            'menus.*.order' => 'required|integer',
        ]);

        foreach ($request->menus as $menuData) {
            Menu::where('id', $menuData['id'])->update(['order' => $menuData['order']]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật thứ tự menu thành công!'
        ]);
    }
}
