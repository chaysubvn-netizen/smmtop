<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refill;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RefillController extends Controller
{
    /** Danh sách yêu cầu refill */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $status = $request->get('status', 'all');
        $perPage = $request->get('per_page', 20);
        
        $query = Refill::with(['user', 'order.service.category.platform', 'order.provider']);
        
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('refill_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('order', function ($orderQuery) use ($search) {
                        $orderQuery->where('order_id', 'like', "%{$search}%");
                    });
            });
        }
        
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        
        $refills = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();
        
        // Thống kê
        $stats = [
            'total' => Refill::count(),
            'pending' => Refill::where('status', Refill::STATUS_PENDING)->count(),
            'in_progress' => Refill::where('status', Refill::STATUS_IN_PROGRESS)->count(),
            'completed' => Refill::where('status', Refill::STATUS_COMPLETED)->count(),
            'rejected' => Refill::where('status', Refill::STATUS_REJECTED)->count(),
        ];
        
        $refills->getCollection()->transform(function (Refill $refill) {
            $service = $refill->order?->service;
            $platform = $service?->category?->platform;

            return [
                'id' => $refill->id,
                'refill_id' => $refill->refill_id,
                'status' => $refill->status,
                'status_label' => $refill->status_display_name,
                'status_badge' => $refill->status_badge_color,
                'created_at' => $refill->created_at?->toISOString(),
                'updated_at' => $refill->updated_at?->toISOString(),
                'user' => $refill->user?->only(['id', 'username', 'name', 'email']),
                'order' => $refill->order ? [
                    'id' => $refill->order->id,
                    'order_id' => $refill->order->order_id,
                    'service' => $service?->only(['id', 'service_id', 'name']),
                ] : null,
                'platform' => $platform ? [
                    'name' => $platform->name,
                    'icon' => $platform->icon ? asset($platform->icon) : null,
                ] : null,
                'provider' => $refill->order?->provider?->name,
            ];
        });

        return Inertia::render('Admin/Refills', [
            'refills' => $refills,
            'stats' => $stats,
            'filters' => ['search' => $search ?? '', 'status' => $status, 'per_page' => (int) $perPage],
        ]);
    }
}
