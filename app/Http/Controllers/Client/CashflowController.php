<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Cashflow;
use App\Models\Currency;
use Illuminate\Http\Request;

class CashflowController extends Controller
{
    /**
     * Display cashflow history
     */
    public function index(Request $request)
    {
        $query = Cashflow::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc');

        // Filter by type
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        // Filter by search
        if ($request->filled('search')) {
            $search = trim((string) $request->get('search'));
            $cleanId = ltrim($search, '#');
            $query->where(function ($q) use ($search, $cleanId) {
                $q->where('description', 'like', "%{$search}%");
                if (is_numeric($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }
            });
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = $request->get('per_page', 20);
        $cashflows = $query->paginate($perPage)->withQueryString();

        // Get selected currency
        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }
        if (!$selectedCurrency || !$selectedCurrency->is_active) {
            $selectedCurrency = Currency::getDefault();
        }

        // Convert cashflow amounts to selected currency
        $cashflows->getCollection()->transform(function ($cashflow) use ($selectedCurrency) {
            if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
                $cashflow->amount_display = $selectedCurrency->convertFromVnd($cashflow->amount);
                $cashflow->balance_before_display = $selectedCurrency->convertFromVnd($cashflow->balance_before);
                $cashflow->balance_after_display = $selectedCurrency->convertFromVnd($cashflow->balance_after);
                
                $sign = $cashflow->amount >= 0 ? '+' : '';
                $cashflow->formatted_amount_display = $sign . $selectedCurrency->format($cashflow->amount_display, $selectedCurrency->decimal_places < 2 ? 2 : $selectedCurrency->decimal_places);
            } else {
                $cashflow->amount_display = $cashflow->amount;
                $cashflow->balance_before_display = $cashflow->balance_before;
                $cashflow->balance_after_display = $cashflow->balance_after;
                $cashflow->formatted_amount_display = $cashflow->formatted_amount;
            }
            $cashflow->type_text = $cashflow->type_text;
            $cashflow->created_date = $cashflow->created_at->format('d/m/Y');
            $cashflow->created_time = $cashflow->created_at->format('H:i:s');
            $decimals = $selectedCurrency && $selectedCurrency->code !== 'VND'
                ? max(2, $selectedCurrency->decimal_places ?? 2) : 0;
            $cashflow->balance_before_label = $selectedCurrency && $selectedCurrency->code !== 'VND'
                ? $selectedCurrency->format($cashflow->balance_before_display, $decimals)
                : number_format($cashflow->balance_before_display, 0, ',', '.') . '₫';
            $cashflow->balance_after_label = $selectedCurrency && $selectedCurrency->code !== 'VND'
                ? $selectedCurrency->format($cashflow->balance_after_display, $decimals)
                : number_format($cashflow->balance_after_display, 0, ',', '.') . '₫';
            return $cashflow;
        });

        // Calculate summary
        $user = auth()->user();
        $summary = [
            'current_balance' => $user->balance ?? 0,
            'total_deposit' => $user->total_deposit ?? 0, // Lấy từ user->total_deposit (chính xác hơn)
            'total_refund' => Cashflow::where('user_id', auth()->id())
                ->whereIn('type', [Cashflow::TYPE_REFUND, Cashflow::TYPE_PRODUCT_REFUND])
                ->sum('amount') ?? 0,
            'total_order' => abs(Cashflow::where('user_id', auth()->id())
                ->whereIn('type', [Cashflow::TYPE_ORDER, Cashflow::TYPE_PRODUCT_ORDER])
                ->sum('amount')) ?? 0,
        ];

        // Get selected currency
        $selectedCurrencyId = session('selected_currency_id');
        $selectedCurrency = null;
        if ($selectedCurrencyId) {
            $selectedCurrency = Currency::find($selectedCurrencyId);
        }
        if (!$selectedCurrency || !$selectedCurrency->is_active) {
            $selectedCurrency = Currency::getDefault();
        }

        // Convert summary amounts to selected currency
        if ($selectedCurrency && $selectedCurrency->code !== 'VND') {
            $summary['current_balance_display'] = $selectedCurrency->convertFromVnd($summary['current_balance']);
            $summary['total_deposit_display'] = $selectedCurrency->convertFromVnd($summary['total_deposit']);
            $summary['total_refund_display'] = $selectedCurrency->convertFromVnd($summary['total_refund']);
            $summary['total_order_display'] = $selectedCurrency->convertFromVnd($summary['total_order']);
        } else {
            $summary['current_balance_display'] = $summary['current_balance'];
            $summary['total_deposit_display'] = $summary['total_deposit'];
            $summary['total_refund_display'] = $summary['total_refund'];
            $summary['total_order_display'] = $summary['total_order'];
        }

        return view('client.cashflow.index', compact('cashflows', 'summary', 'selectedCurrency'));
    }
}
