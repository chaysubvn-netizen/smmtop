<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TermsAcceptanceController extends Controller
{
    /** Danh sách user đã chấp nhận điều khoản */
    public function index(Request $request)
    {
        $query = User::whereNotNull('terms_accepted_at')
            ->with(['termsAcceptances' => function($q) {
                $q->orderBy('accepted_at', 'desc');
            }])
            ->withCount('termsAcceptances')
            ->orderBy('terms_accepted_at', 'desc');

        // Tìm kiếm
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();
        $userIds = $users->pluck('id');
        $lastActivities = ActivityLog::whereIn('user_id', $userIds)
            ->selectRaw('user_id, MAX(created_at) as last_activity_at')
            ->groupBy('user_id')
            ->get()
            ->mapWithKeys(function($item) {
                return [$item->user_id => $item];
            });

        $users->through(fn (User $user) => [
            'id'=>$user->id,'name'=>$user->name,'username'=>$user->username,'email'=>$user->email,'phone'=>$user->phone,
            'accepted_at'=>$user->terms_accepted_at?->format('d/m/Y H:i:s'),'acceptances_count'=>$user->terms_acceptances_count,
            'last_activity_at'=>optional($lastActivities->get($user->id))->last_activity_at,
            'acceptances'=>$user->termsAcceptances->map(fn($a)=>['id'=>$a->id,'ip_address'=>$a->ip_address,'device_type'=>$a->device_type,'browser'=>$a->browser,'os'=>$a->os,'accepted_at'=>$a->accepted_at?->format('d/m/Y H:i:s')]),
        ]);
        return Inertia::render('Admin/TermsAcceptances', ['users'=>$users,'filters'=>['search'=>(string)$request->get('search','')],'config'=>['baseUrl'=>route('admin.terms-acceptances.index')]]);
    }
}
