<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Helpers\TelegramHelper;
use App\Helpers\ZaloHelper;
use App\Models\Site;
use App\Models\SupportDepartment;
use App\Models\SupportIssue;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $status = $request->get('status', 'all');
        $search = trim((string) $request->get('search', ''));
        $perPage = (int) $request->get('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;

        $query = Ticket::with(['department', 'issue', 'service', 'attachments'])
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('department', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $tickets = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $stats = [
            'total' => Ticket::where('user_id', $user->id)->count(),
            'open' => Ticket::where('user_id', $user->id)->where('status', 'open')->count(),
            'in_progress' => Ticket::where('user_id', $user->id)->where('status', 'in_progress')->count(),
            'resolved' => Ticket::where('user_id', $user->id)->where('status', 'resolved')->count(),
            'closed' => Ticket::where('user_id', $user->id)->where('status', 'closed')->count(),
        ];

        return view('client.tickets.index', compact('tickets', 'stats', 'status', 'perPage', 'search'));
    }

    public function create()
    {
        $departments = SupportDepartment::where('is_active', true)->orderBy('order')->get();
        return view('client.tickets.create', compact('departments'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'title' => 'required|string|max:255',
            'support_department_id' => 'required|exists:support_departments,id',
            'support_issue_id' => 'nullable|exists:support_issues,id',
            'priority' => 'required|in:low,normal,high,urgent',
            'content' => 'required|string',
            'attachments.*' => 'nullable|file|mimes:jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt|max:10240', // 10MB max per file
        ], [
            'name.required' => 'Vui lòng nhập họ và tên',
            'email.required' => 'Vui lòng nhập email',
            'email.email' => 'Email không hợp lệ',
            'title.required' => 'Vui lòng nhập tiêu đề',
            'support_department_id.required' => 'Vui lòng chọn bộ phận hỗ trợ',
            'support_department_id.exists' => 'Bộ phận hỗ trợ không tồn tại',
            'priority.required' => 'Vui lòng chọn mức độ cần hỗ trợ',
            'content.required' => 'Vui lòng nhập nội dung',
            'attachments.*.file' => 'File không hợp lệ',
            'attachments.*.mimes' => 'Định dạng file không được phép. Chỉ chấp nhận ảnh (jpg, png, gif) và tài liệu (pdf, doc, xls, txt)',
            'attachments.*.max' => 'Mỗi file tối đa 10MB',
        ]);

        // Create ticket
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'title' => $validated['title'],
            'support_department_id' => $validated['support_department_id'],
            'support_issue_id' => $validated['support_issue_id'] ?? null,
            'priority' => $validated['priority'],
            'content' => $validated['content'],
            'status' => 'open',
        ]);

        // Handle attachments - save to public/tickets/{ticket_id}/
        if ($request->hasFile('attachments')) {
            $uploadPath = public_path('tickets/' . $ticket->id);

            // Create directory if not exists
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Create .htaccess to prevent script execution
            $htaccessPath = $uploadPath . '/.htaccess';
            if (!file_exists($htaccessPath)) {
                $htaccessContent = "# Prevent execution of PHP and active HTML/SVG scripts\n" .
                    "<FilesMatch \"\\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|sh|cgi|html|htm|xhtml|svg|svgz|js|mjs)$\">\n" .
                    "    Require all denied\n" .
                    "</FilesMatch>\n" .
                    "<IfModule mod_headers.c>\n" .
                    "    Header set X-Content-Type-Options \"nosniff\"\n" .
                    "    Header set Content-Disposition \"attachment\"\n" .
                    "</IfModule>\n" .
                    "# Prevent directory listing\n" .
                    "Options -Indexes\n";
                @file_put_contents($htaccessPath, $htaccessContent);
            }

            foreach ($request->file('attachments') as $file) {
                try {
                    // Get file info BEFORE moving (file will be moved from temp location)
                    $originalName = $file->getClientOriginalName();
                    $extension = strtolower($file->getClientOriginalExtension());
                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'];
                    if (!in_array($extension, $allowedExtensions, true)) {
                        continue;
                    }
                    $fileSize = $file->getSize();
                    $mimeType = $file->getMimeType();

                    // Generate safe filename
                    $filename = pathinfo($originalName, PATHINFO_FILENAME);
                    $safeFilename = Str::slug($filename) . '_' . time() . '_' . Str::random(8) . '.' . $extension;
                    $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '', $safeFilename);

                    // Move file to public directory
                    $file->move($uploadPath, $safeFilename);

                    // Verify file was moved successfully
                    if (!file_exists($uploadPath . '/' . $safeFilename)) {
                        continue; // Skip if move failed
                    }

                    // Save relative path from public directory
                    $relativePath = 'tickets/' . $ticket->id . '/' . $safeFilename;

                    $ticket->attachments()->create([
                        'file_path' => $relativePath,
                        'file_name' => $originalName,
                        'file_size' => $fileSize,
                        'mime_type' => $mimeType,
                    ]);
                } catch (\Exception $e) {
                    // Skip file on error, continue with other files
                    continue;
                }
            }
        }

        // Send Telegram notification
        try {
            $site = Site::getCurrentSite();
            if ($site) {
                TelegramHelper::sendNewTicketNotification($ticket->fresh()->load('department'), $user->fresh(), $site);
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        // Send Zalo notification
        try {
            $site = Site::getCurrentSite();
            if ($site && $site->zalo_enabled) {
                ZaloHelper::sendNewTicketNotification($ticket->fresh()->load('department'), $user->fresh(), $site);
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tạo phiên chat thành công! Mã phiên: ' . $ticket->ticket_number,
                'redirect' => route('client.tickets.show', $ticket->id),
            ]);
        }

        return redirect()->route('client.tickets.show', $ticket->id)->with('success', 'Tạo phiên chat thành công! Mã phiên: ' . $ticket->ticket_number);
    }

    public function show(Ticket $ticket)
    {
        $user = Auth::user();

        // Check if user owns this ticket
        if ((int) $ticket->user_id !== (int) $user->id) {
            abort(403, 'Bạn không có quyền xem ticket này');
        }

        // Mark admin replies as read (client viewing admin messages)
        TicketReply::where('ticket_id', $ticket->id)
            ->where('is_admin', true)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Load ticket with replies (replies will have updated read_at for admin messages)
        $ticket->load(['department', 'issue', 'service', 'attachments', 'admin', 'replies.user']);

        // Refresh all replies to get latest read_at status
        $ticket->replies->each(function ($reply) {
            $reply->refresh();
        });

        return view('client.tickets.show', compact('ticket'));
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $user = Auth::user();

        // Check if user owns this ticket
        if ((int) $ticket->user_id !== (int) $user->id) {
            abort(403, 'Bạn không có quyền phản hồi ticket này');
        }

        $validated = $request->validate([
            'message' => 'required|string|min:1',
        ]);

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => $validated['message'],
            'is_admin' => false,
        ]);

        // Update ticket status
        if ($ticket->status === 'resolved') {
            $ticket->status = 'in_progress';
            $ticket->save();
        }

        // Send Telegram notification
        try {
            $site = Site::getCurrentSite();
            if ($site) {
                TelegramHelper::sendTicketUserReplyNotification($ticket->fresh()->load('department'), $reply->fresh(), $user->fresh(), $site);
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        // Send Zalo notification
        try {
            $site = Site::getCurrentSite();
            if ($site && $site->zalo_enabled) {
                ZaloHelper::sendTicketUserReplyNotification($ticket->fresh()->load('department'), $reply->fresh(), $user->fresh(), $site);
            }
        } catch (\Exception $e) {
            // Silent fail
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Gửi phản hồi thành công!',
                'reply' => $reply->load('user'),
            ]);
        }

        return back()->with('success', 'Gửi phản hồi thành công!');
    }

    public function getIssues(Request $request)
    {
        $departmentId = $request->get('department_id');

        if (!$departmentId) {
            return response()->json(['issues' => []]);
        }

        $issues = SupportIssue::where('support_department_id', $departmentId)
            ->where('is_active', true)
            ->orderBy('order')
            ->get(['id', 'name']);

        return response()->json(['issues' => $issues]);
    }

    public function getReplies(Request $request, Ticket $ticket)
    {
        $user = Auth::user();

        // Check if user owns this ticket
        if ((int) $ticket->user_id !== (int) $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $lastReplyId = $request->get('last_reply_id', 0);

        // Mark admin replies as read (client viewing admin messages)
        TicketReply::where('ticket_id', $ticket->id)
            ->where('is_admin', true)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Get new replies after last_reply_id (with updated read_at)
        $replies = TicketReply::with('user')
            ->where('ticket_id', $ticket->id)
            ->where('id', '>', $lastReplyId)
            ->orderBy('created_at', 'asc')
            ->get();

        // Also get ALL client replies to update read status (admin may have read them)
        $allClientReplies = TicketReply::where('ticket_id', $ticket->id)
            ->where('is_admin', false)
            ->get(['id', 'read_at']);

        // Also get updated ticket status
        $ticket->refresh();

        return response()->json([
            'status' => 'success',
            'replies' => $replies,
            'all_client_replies' => $allClientReplies, // Send all client replies with read_at status
            'ticket_status' => $ticket->status,
            'ticket_status_display' => $ticket->status_display_name,
        ]);
    }
}
