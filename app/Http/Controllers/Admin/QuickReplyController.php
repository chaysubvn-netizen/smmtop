<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuickReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class QuickReplyController extends Controller
{
    /** Danh sách quick reply */
    public function index()
    {
        $quickReplies = QuickReply::orderBy('command', 'asc')->get();

        return response()->json([
            'status' => 'success',
            'quick_replies' => $quickReplies
        ]);
    }

    /** Thêm quick reply */
    public function store(Request $request)
    {
        $request->validate([
            'command' => 'required|string|max:255|unique:quick_replies,command',
            'content' => 'required|string',
        ]);

        $adminId = Auth::id();
        $quickReply = QuickReply::create([
            'command' => $request->input('command'),
            'content' => $request->input('content'),
            'admin_id' => $adminId,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã tạo câu trả lời nhanh thành công',
            'quick_reply' => $quickReply
        ]);
    }

    /** Cập nhật quick reply */
    public function update(Request $request, $id)
    {
        $quickReply = QuickReply::findOrFail($id);

        $request->validate([
            'command' => 'required|string|max:255|unique:quick_replies,command,' . $id,
            'content' => 'required|string',
        ]);

        $quickReply->update([
            'command' => $request->input('command'),
            'content' => $request->input('content'),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Đã cập nhật câu trả lời nhanh thành công',
            'quick_reply' => $quickReply
        ]);
    }

    /** Xóa quick reply */
    public function destroy($id)
    {
        $quickReply = QuickReply::findOrFail($id);
        $quickReply->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa câu trả lời nhanh thành công'
        ]);
    }
}
