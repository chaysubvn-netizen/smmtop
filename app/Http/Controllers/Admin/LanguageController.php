<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class LanguageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $languages = Language::orderBy('order')->orderBy('created_at')->get();
        
        $stats = [
            'total' => Language::count(),
            'active' => Language::where('is_active', true)->count(),
        ];

        return Inertia::render('Admin/Languages', [
            'languages'=>$languages->map(fn(Language $l)=>['id'=>$l->id,'name'=>$l->name,'iso_code'=>$l->iso_code,'is_active'=>(bool)$l->is_active,'is_default'=>(bool)$l->is_default,'order'=>(int)$l->order]),
            'stats'=>$stats,
            'config'=>['storeUrl'=>route('admin.languages.store'),'updateUrl'=>route('admin.languages.update',['language'=>'__ID__']),'deleteUrl'=>route('admin.languages.destroy',['language'=>'__ID__']),'orderUrl'=>route('admin.languages.update-order'),'toggleUrl'=>route('admin.languages.toggle-status',['language'=>'__ID__'])],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return redirect()->route('admin.languages.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'iso_code' => 'required|string|max:10|unique:languages,iso_code',
        ], [
            'name.required' => 'Vui lòng nhập tên ngôn ngữ',
            'iso_code.required' => 'Vui lòng nhập mã ISO',
            'iso_code.unique' => 'Mã ISO đã tồn tại',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_default'] = $request->boolean('is_default')
            || !Language::where('is_default', true)->exists();

        // Get max order
        $maxOrder = Language::max('order') ?? 0;
        $validated['order'] = $maxOrder + 1;

        $language = Language::create($validated);

        // Auto translate existing translations to new language
        if ($validated['iso_code'] !== 'vi') {
            try {
                $translationService = new TranslationService();
                $translated = $translationService->translateToNewLanguage($validated['iso_code'], 'vi');
            } catch (\Exception $e) {
                // Auto translation failed silently
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Thêm ngôn ngữ thành công! ' . ($translated ?? 0) . ' bản dịch đã được tạo tự động.',
                'redirect' => route('admin.languages.index'),
            ]);
        }

        return redirect()->route('admin.languages.index')->with('success', 'Thêm ngôn ngữ thành công! ' . ($translated ?? 0) . ' bản dịch đã được tạo tự động.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Language $language)
    {
        return redirect()->route('admin.languages.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Language $language)
    {
        $adminPageAssets = ['css' => ['admin-languages'], 'js' => ['admin-languages-edit']];
        return redirect()->route('admin.languages.index');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Language $language)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'iso_code' => 'required|string|max:10|unique:languages,iso_code,' . $language->id,
        ], [
            'name.required' => 'Vui lòng nhập tên ngôn ngữ',
            'iso_code.required' => 'Vui lòng nhập mã ISO',
            'iso_code.unique' => 'Mã ISO đã tồn tại',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_default'] = $request->boolean('is_default');

        if ($language->is_default && !$validated['is_default']) {
            return back()->with('error', 'Please select another default language first.');
        }

        $language->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật ngôn ngữ thành công!',
                'redirect' => route('admin.languages.index'),
            ]);
        }

        return redirect()->route('admin.languages.index')->with('success', 'Cập nhật ngôn ngữ thành công!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Language $language)
    {
        // Check if this is default language
        if ($language->is_default) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể xóa ngôn ngữ mặc định!',
                ], 400);
            }
            return back()->with('error', 'Please select another default language first.');
        }


        $language->delete();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Xóa ngôn ngữ thành công!',
            ]);
        }

        return redirect()->route('admin.languages.index')->with('success', 'Xóa ngôn ngữ thành công!');
    }

    /**
     * Update order of languages
     */
    public function updateOrder(Request $request)
    {
        $orders = $request->input('orders', []);
        
        foreach ($orders as $order => $id) {
            Language::where('id', $id)->update(['order' => $order + 1]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật thứ tự thành công!',
        ]);
    }

    /**
     * Toggle active status
     */
    public function toggleStatus(Language $language)
    {
        $language->is_active = !$language->is_active;
        $language->save();

        return response()->json([
            'status' => 'success',
            'message' => $language->is_active ? 'Kích hoạt ngôn ngữ thành công!' : 'Ẩn ngôn ngữ thành công!',
            'is_active' => $language->is_active,
        ]);
    }
}
