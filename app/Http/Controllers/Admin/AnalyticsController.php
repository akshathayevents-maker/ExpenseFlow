<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Services\BusinessInsightsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    /** Owner's analytics: money in / out, cost per plate, wastage, receivables, trend — see BusinessInsightsService. */
    public function index(Request $request, BusinessInsightsService $insights): View
    {
        $f = $request->validate([
            'period' => ['nullable', 'in:month,last_month,quarter,year,custom'],
            'from' => ['nullable', 'date', 'required_if:period,custom'],
            'to' => ['nullable', 'date'],
        ]);
        $p = $insights->period($f['period'] ?? null, $f['from'] ?? null, $f['to'] ?? null);
        $days = $p['from']->diffInDays($p['to']) + 1;
        $prevTo = $p['from']->subDay()->endOfDay();
        $prevFrom = $prevTo->subDays($days - 1)->startOfDay();

        return view('admin.analytics.index', [
            'p' => $p,
            'now' => $insights->summary($p['from'], $p['to']),
            'prev' => $insights->summary($prevFrom, $prevTo),
            'prevLabel' => $prevFrom->format('d M Y').' – '.$prevTo->format('d M Y'),
            'position' => $insights->position(),
            'trend' => $insights->trend(),
            'b' => $insights->breakdowns($p['from'], $p['to']),
        ]);
    }

    public function inventory(Request $request): View
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());
        $dateRange = [$from, $to.' 23:59:59'];

        $topUsed = InventoryItem::with('category')
            ->withSum(['transactions as used_qty' => fn ($q) => $q->where('type', 'usage')
                ->whereBetween('inventory_transactions.created_at', $dateRange),
            ], 'quantity')
            ->whereHas('transactions', fn ($q) => $q->where('type', 'usage')
                ->whereBetween('inventory_transactions.created_at', $dateRange)
                ->where('quantity', '>', 0)
            )
            ->orderByDesc('used_qty')
            ->limit(10)
            ->get();

        $topWasted = InventoryItem::with('category')
            ->withSum(['transactions as wasted_qty' => fn ($q) => $q->where('type', 'wastage')
                ->whereBetween('inventory_transactions.created_at', $dateRange),
            ], 'quantity')
            ->whereHas('transactions', fn ($q) => $q->where('type', 'wastage')
                ->whereBetween('inventory_transactions.created_at', $dateRange)
                ->where('quantity', '>', 0)
            )
            ->orderByDesc('wasted_qty')
            ->limit(10)
            ->get();

        $totalInventoryValue = InventoryItem::active()
            ->selectRaw('SUM(current_stock * COALESCE(average_cost, 0)) as total_value')
            ->value('total_value') ?? 0;

        $totalWastageCost = InventoryTransaction::where('inventory_transactions.type', 'wastage')
            ->whereBetween('inventory_transactions.created_at', $dateRange)
            ->join('inventory_items', 'inventory_items.id', '=', 'inventory_transactions.inventory_item_id')
            ->selectRaw('SUM(inventory_transactions.quantity * COALESCE(inventory_items.average_cost, 0)) as total')
            ->value('total') ?? 0;

        return view('admin.analytics.inventory', compact(
            'from', 'to', 'topUsed', 'topWasted', 'totalInventoryValue', 'totalWastageCost'
        ));
    }
}
