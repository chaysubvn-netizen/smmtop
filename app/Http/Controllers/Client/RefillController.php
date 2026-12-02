<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Refill;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RefillController extends Controller
{
    /**
     * Display refills list
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $selectedCurrency = Currency::getSelectedCurrency() ?? Currency::getDefault();

        $status = $request->get('status', 'all');
        $perPage = $request->get('per_page', 20);

        // View-only data (keep blade render-only)
        $filterBase = $request->except('page');
        $perPageOptions = [10 => '10', 25 => '25', 50 => '50', 100 => '100'];
        $perPageKey = (int) $perPage;
        $perPageLabel = $perPageOptions[$perPageKey] ?? (string) $perPage;

        $query = Refill::with(['order.service.category.platform', 'order.provider'])
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $refills = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // Statistics
        $stats = [
            'total' => Refill::where('user_id', $user->id)->count(),
            'pending' => Refill::where('user_id', $user->id)->where('status', Refill::STATUS_PENDING)->count(),
            'in_progress' => Refill::where('user_id', $user->id)->where('status', Refill::STATUS_IN_PROGRESS)->count(),
            'completed' => Refill::where('user_id', $user->id)->where('status', Refill::STATUS_COMPLETED)->count(),
            'rejected' => Refill::where('user_id', $user->id)->where('status', Refill::STATUS_REJECTED)->count(),
        ];

        $refillStatusGifIcons = [
            'all' => 'frontend/package/all.gif',
            Refill::STATUS_PENDING => 'frontend/package/pending.gif',
            Refill::STATUS_IN_PROGRESS => 'frontend/package/loading.gif',
            Refill::STATUS_COMPLETED => 'frontend/package/complete.gif',
            Refill::STATUS_REJECTED => 'frontend/package/canceled.gif',
        ];

        // Status button config (reduce blade logic)
        $refillStatusButtons = [
            ['key' => 'all', 'value' => '', 'label' => 'Tất cả', 'count' => $stats['total'] ?? 0, 'btn' => 'light-dark', 'gif' => $refillStatusGifIcons['all']],
            ['key' => Refill::STATUS_PENDING, 'value' => Refill::STATUS_PENDING, 'label' => 'Đang chờ', 'count' => $stats['pending'] ?? 0, 'btn' => 'light-warning', 'gif' => $refillStatusGifIcons[Refill::STATUS_PENDING]],
            ['key' => Refill::STATUS_IN_PROGRESS, 'value' => Refill::STATUS_IN_PROGRESS, 'label' => 'Đang xử lý', 'count' => $stats['in_progress'] ?? 0, 'btn' => 'light-info', 'gif' => $refillStatusGifIcons[Refill::STATUS_IN_PROGRESS]],
            ['key' => Refill::STATUS_COMPLETED, 'value' => Refill::STATUS_COMPLETED, 'label' => 'Hoàn thành', 'count' => $stats['completed'] ?? 0, 'btn' => 'light-success', 'gif' => $refillStatusGifIcons[Refill::STATUS_COMPLETED]],
            ['key' => Refill::STATUS_REJECTED, 'value' => Refill::STATUS_REJECTED, 'label' => 'Từ chối', 'count' => $stats['rejected'] ?? 0, 'btn' => 'light-danger', 'gif' => $refillStatusGifIcons[Refill::STATUS_REJECTED]],
        ];

        // Transform refills for display (avoid @php blocks)
        $refills->getCollection()->transform(function ($refill) {
            $refill->status_badge = $refill->status_badge_color;
            $refill->status_label = $refill->status_display_name;
            $refill->platform = $refill->order->service->category->platform ?? null;
            return $refill;
        });

        return view('client.refills.index', compact(
            'refills',
            'stats',
            'status',
            'perPage',
            'selectedCurrency',
            'filterBase',
            'perPageOptions',
            'perPageLabel',
            'refillStatusButtons'
        ));
    }
}
