<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\SupportDepartment;
use App\Models\SupportIssue;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $priority = $request->get('priority', 'all');
        $departmentId = $request->get('department_id');
        $search = $request->get('search');
        $perPage = $request->get('per_page', 20);

        $query = Ticket::with(['user', 'admin', 'department', 'issue', 'service', 'attachments']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($priority !== 'all') {
            $query->where('priority', $priority);
        }

        if ($departmentId) {
            $query->where('support_department_id', $departmentId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $tickets = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        $departments = SupportDepartment::where('is_active', true)->orderBy('order')->get();
        $stats = [
            'total' => Ticket::count(),
            'open' => Ticket::where('status', 'open')->count(),
            'in_progress' => Ticket::where('status', 'in_progress')->count(),
            'resolved' => Ticket::where('status', 'resolved')->count(),
            'closed' => Ticket::where('status', 'closed')->count(),
        ];

        $tickets->through(fn (Ticket $ticket) => [
            'id'=>$ticket->id,'ticket_number'=>$ticket->ticket_number,'title'=>$ticket->title,'name'=>$ticket->name,'email'=>$ticket->email,
            'user'=>$ticket->user?['id'=>$ticket->user->id,'username'=>$ticket->user->username,'email'=>$ticket->user->email]:null,
            'department'=>$ticket->department?->name,'issue'=>$ticket->issue?->name,'priority'=>$ticket->priority,'status'=>$ticket->status,
            'admin'=>$ticket->admin?->name?:$ticket->admin?->username,'created_at'=>$ticket->created_at->format('d/m/Y H:i'),'show_url'=>route('admin.tickets.show',$ticket),
        ]);
        return Inertia::render('Admin/Tickets', ['tickets'=>$tickets,'departments'=>$departments->map->only(['id','name']),'stats'=>$stats,
            'filters'=>['status'=>$status,'priority'=>$priority,'department_id'=>$departmentId?(int)$departmentId:null,'search'=>$search?:'','per_page'=>(int)$perPage],
            'config'=>['baseUrl'=>route('admin.tickets.index')]]);
    }

    public function show(Ticket $ticket)
    {
        // Mark client replies as read (admin viewing client messages)
        TicketReply::where('ticket_id', $ticket->id)
            ->where('is_admin', false)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Load ticket with replies (replies will have updated read_at for client messages)
        $ticket->load(['user', 'admin', 'department', 'issue', 'service', 'attachments', 'replies.user']);
        
        // Refresh all replies to get latest read_at status
        $ticket->replies->each(function($reply) {
            $reply->refresh();
        });
        
        $admins = User::where('role', 'admin')->get(['id', 'name', 'username']);
        return Inertia::render('Admin/TicketShow', [
            'ticket'=>['id'=>$ticket->id,'ticket_number'=>$ticket->ticket_number,'title'=>$ticket->title,'content'=>$ticket->content,'name'=>$ticket->name,'email'=>$ticket->email,'phone'=>$ticket->phone,
                'status'=>$ticket->status,'priority'=>$ticket->priority,'admin_id'=>$ticket->admin_id,'department'=>$ticket->department?->name,'issue'=>$ticket->issue?->name,'service'=>$ticket->service?->name,
                'created_at'=>$ticket->created_at->format('d/m/Y H:i'),'resolved_at'=>$ticket->resolved_at?->format('d/m/Y H:i'),'user'=>$ticket->user?['id'=>$ticket->user->id,'username'=>$ticket->user->username,'email'=>$ticket->user->email]:null,
                'attachments'=>$ticket->attachments->map(fn($f)=>['id'=>$f->id,'name'=>$f->file_name,'size'=>$f->file_size_human,'url'=>asset($f->file_path)]),
                'replies'=>$ticket->replies->map(fn($r)=>['id'=>$r->id,'message'=>$r->message,'is_admin'=>(bool)$r->is_admin,'read_at'=>$r->read_at?->toIso8601String(),'created_at'=>$r->created_at->format('d/m/Y H:i'),'user'=>$r->user?['name'=>$r->user->name,'username'=>$r->user->username]:null])],
            'admins'=>$admins,'config'=>['indexUrl'=>route('admin.tickets.index'),'updateUrl'=>route('admin.tickets.update-status',$ticket),'replyUrl'=>route('admin.tickets.reply',$ticket),'repliesUrl'=>route('admin.tickets.get-replies',$ticket),'deleteUrl'=>route('admin.tickets.destroy',$ticket),'quickRepliesUrl'=>route('admin.quick-replies.index')],
        ]);
    }

    public function updateStatus(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved,closed',
            'admin_id' => 'nullable|exists:users,id',
            'priority' => 'nullable|in:low,normal,high,urgent',
        ]);

        if (isset($validated['admin_id'])) {
            $ticket->admin_id = $validated['admin_id'];
        }

        if (isset($validated['priority'])) {
            $ticket->priority = $validated['priority'];
        }

        $ticket->status = $validated['status'];

        if ($validated['status'] === 'resolved' && !$ticket->resolved_at) {
            $ticket->resolved_at = now();
        }

        $ticket->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Cập nhật trạng thái ticket thành công!',
            ]);
        }

        return back()->with('success', 'Cập nhật trạng thái ticket thành công!');
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $validated = $request->validate([
            'message' => 'required|string|min:1',
        ]);

        $admin = Auth::user();

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'message' => $validated['message'],
            'is_admin' => true,
        ]);

        // Update ticket status
        if ($ticket->status === 'open') {
            $ticket->status = 'in_progress';
            $ticket->admin_id = $admin->id;
            $ticket->save();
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

    public function getReplies(Request $request, Ticket $ticket)
    {
        $lastReplyId = $request->get('last_reply_id', 0);
        
        // Mark client replies as read (admin viewing client messages)
        TicketReply::where('ticket_id', $ticket->id)
            ->where('is_admin', false)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        // Get new replies after last_reply_id (with updated read_at)
        $replies = TicketReply::with('user')
            ->where('ticket_id', $ticket->id)
            ->where('id', '>', $lastReplyId)
            ->orderBy('created_at', 'asc')
            ->get();

        // Also get ALL admin replies to update read status (client may have read them)
        $allAdminReplies = TicketReply::where('ticket_id', $ticket->id)
            ->where('is_admin', true)
            ->get(['id', 'read_at']);

        // Also get updated ticket status
        $ticket->refresh();

        return response()->json([
            'status' => 'success',
            'replies' => $replies,
            'all_admin_replies' => $allAdminReplies, // Send all admin replies with read_at status
            'ticket_status' => $ticket->status,
            'ticket_status_display' => $ticket->status_display_name,
            'ticket_priority' => $ticket->priority,
            'ticket_priority_display' => $ticket->priority_display_name,
        ]);
    }

    public function destroy(Ticket $ticket)
    {
        try {
            // Delete attachments files from public directory
            $attachmentsPath = public_path('tickets/' . $ticket->id);
            if (file_exists($attachmentsPath) && is_dir($attachmentsPath)) {
                File::deleteDirectory($attachmentsPath);
            }

            // Delete ticket (cascade will delete attachments and replies from database)
            $ticketNumber = $ticket->ticket_number;
            $ticket->delete();

            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Xóa ticket #' . $ticketNumber . ' thành công!',
                ]);
            }

            return redirect()->route('admin.tickets.index')->with('success', 'Xóa ticket #' . $ticketNumber . ' thành công!');
        } catch (\Exception $e) {
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Không thể xóa ticket: ' . $e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Không thể xóa ticket: ' . $e->getMessage());
        }
    }
}
