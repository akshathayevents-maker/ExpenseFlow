<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Role-based "Store" home: kitchen staff, storekeeper and admin each see their own tasks. */
class InventoryHomeController extends Controller
{
    /** Above this many active items the Stock page filters/pages on the server instead of in the browser. */
    public const STOCK_INSTANT_MAX = 400;

    /**
     * Store home — an operational inbox. Counts are always live (no caching: they drive approvals and
     * stock decisions). Status counts are one grouped query per table; the stock picture is one
     * aggregate query; lists are small (≤ 6 rows) and eager-loaded.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now('Asia/Kolkata')->toDateString();
        $tomorrow = now('Asia/Kolkata')->addDay()->toDateString();
        $isAdmin = $user->isAdmin();
        $isStorekeeper = $user->isStorekeeper();
        $storeSide = $isAdmin || $user->isManager() || $isStorekeeper;
        $withLinks = ['requester:id,name', 'mealEntry.client', 'hallBooking'];

        // my own requests: waiting / issued (usage to record) in one query
        $mine = MaterialRequest::where('requested_by', $user->id)
            ->selectRaw("SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) AS waiting, SUM(CASE WHEN status = 'issued' THEN 1 ELSE 0 END) AS usage_due")
            ->first();
        $kitchen = [
            'waiting' => (int) $mine?->waiting,
            'usage' => (int) $mine?->usage_due,
            'recent' => MaterialRequest::with('mealEntry.client', 'hallBooking')->where('requested_by', $user->id)->latest('id')->take(5)->get(),
        ];

        $req = $pur = [];
        $admin = $store = $snapshot = null;
        $critical = $arriving = $activity = $upcoming = collect();
        $incomingFor = collect();

        if ($storeSide) {
            $req = MaterialRequest::selectRaw('status, COUNT(*) AS c')->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c);
            $pur = Purchase::selectRaw('status, COUNT(*) AS c')->whereIn('status', ['submitted', 'approved', 'partially_received'])
                ->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c);

            // one pass over inventory_items: in / low / out / tracked-critical / value
            $agg = InventoryItem::active()->selectRaw('
                COUNT(*) AS total,
                SUM(CASE WHEN current_stock > 0 THEN 1 ELSE 0 END) AS in_stock,
                SUM(CASE WHEN current_stock > 0 AND current_stock <= minimum_stock THEN 1 ELSE 0 END) AS low,
                SUM(CASE WHEN current_stock <= 0 THEN 1 ELSE 0 END) AS out_all,
                SUM(CASE WHEN current_stock <= 0 AND minimum_stock > 0 THEN 1 ELSE 0 END) AS out_tracked,
                SUM(CASE WHEN minimum_stock > 0 THEN 1 ELSE 0 END) AS tracked,
                SUM(CASE WHEN current_stock > 0 THEN current_stock * COALESCE(average_cost, 0) ELSE 0 END) AS value')->first();
            $snapshot = [
                'total' => (int) $agg->total,
                'in' => (int) $agg->in_stock,
                'low' => (int) $agg->low,
                'out' => (int) $agg->out_all,
                'outTracked' => (int) $agg->out_tracked,
                'tracked' => (int) $agg->tracked,   // items with a minimum level; none = low stock cannot be shown
                'incoming' => PurchaseItem::whereHas('purchase', fn ($q) => $q->whereIn('status', ['approved', 'partially_received']))
                    ->whereRaw('base_quantity - received_base_quantity - closed_base_quantity > 0')->distinct()->count('inventory_item_id'),
                'value' => $isAdmin || $user->isManager() ? (float) $agg->value : null,
            ];

            // most critical items that have a reorder level: out first, then lowest % of minimum
            $critical = InventoryItem::active()->where('minimum_stock', '>', 0)->whereColumn('current_stock', '<=', 'minimum_stock')
                ->orderByRaw('CASE WHEN current_stock <= 0 THEN 0 ELSE 1 END')->orderByRaw('current_stock / minimum_stock')->orderBy('name')
                ->take(6)->get(['id', 'name', 'name_ta', 'unit', 'current_stock', 'minimum_stock']);
            if ($critical->isNotEmpty()) {
                $incomingFor = PurchaseItem::whereIn('inventory_item_id', $critical->pluck('id'))
                    ->whereHas('purchase', fn ($q) => $q->whereIn('status', ['approved', 'partially_received']))
                    ->selectRaw('inventory_item_id, SUM(base_quantity - received_base_quantity - closed_base_quantity) AS q')
                    ->groupBy('inventory_item_id')->pluck('q', 'inventory_item_id')->map(fn ($q) => (float) $q);
            }

            $upcoming = MaterialRequest::with($withLinks)->whereIn('status', ['submitted', 'approved', 'issued'])
                ->whereBetween('required_date', [$today, $tomorrow])
                ->orderBy('required_date')->orderBy('required_time')->take(6)->get();

            // only people who may open a purchase see the arriving list (PurchasePolicy::view)
            if ($isAdmin || $isStorekeeper) {
                $arriving = Purchase::with('vendor:id,name')->withCount('items')->whereIn('status', ['approved', 'partially_received'])
                    ->orderBy('purchase_date')->take(5)->get();
            }

            $activity = InventoryTransaction::with('item:id,name,unit', 'creator:id,name')->latest('id')->take(8)
                ->get(['id', 'inventory_item_id', 'type', 'quantity', 'balance_before', 'balance_after', 'reference_label', 'created_by', 'created_at']);
        }

        if ($isAdmin) {
            $admin = [
                'purchases' => $pur['submitted'] ?? 0,
                'materials' => $req['submitted'] ?? 0,
                'plans' => \App\Models\PurchasePlan::where('status', 'submitted')->count(),
                'alerts' => $snapshot['low'] + $snapshot['outTracked'],   // only items with a reorder level
                'review' => MaterialRequest::where('reconciliation_status', 'pending_review')->count(),
                'unreconciled' => MaterialRequest::where('status', 'issued')->whereDate('required_date', '<', $today)->count(),
                'queue' => MaterialRequest::with($withLinks)->where('status', 'submitted')
                    ->orderBy('required_date')->orderBy('required_time')->take(6)->get(),
            ];
        }
        if ($isStorekeeper) {
            $store = [
                'handover' => $req['approved'] ?? 0,
                'out' => $req['issued'] ?? 0,
                'receive' => ($pur['approved'] ?? 0) + ($pur['partially_received'] ?? 0),
                'queue' => MaterialRequest::with($withLinks)->where('status', 'approved')
                    ->orderBy('required_date')->orderBy('required_time')->take(6)->get(),
            ];
        }

        return view('inventory.home', compact('kitchen', 'store', 'admin', 'snapshot', 'upcoming', 'critical', 'incomingFor', 'arriving', 'activity')
            + ['openRequests' => (int) collect($req)->only(['submitted', 'approved', 'issued'])->sum()]);
    }

    /** Stock page filters: the tiles, plus the "Needs attention" shortcuts. */
    private const STOCK_FILTERS = ['in', 'low', 'out', 'incoming', 'short', 'ranout', 'handover'];

    /** Central store picture: physical, awaiting handover, available, incoming, pending. */
    public function stock(Request $request): View
    {
        abort_unless($request->user()->isAdmin() || $request->user()->isManager() || $request->user()->isStorekeeper(), 403);

        $awaiting = MaterialRequestItem::whereHas('request', fn ($q) => $q->where('status', 'approved'))
            ->where('line_status', '!=', 'rejected')
            ->selectRaw('inventory_item_id, SUM(approved_base_quantity) as q')->groupBy('inventory_item_id')->pluck('q', 'inventory_item_id');
        $pending = MaterialRequestItem::whereHas('request', fn ($q) => $q->where('status', 'submitted'))
            ->selectRaw('inventory_item_id, SUM(requested_base_quantity) as q')->groupBy('inventory_item_id')->pluck('q', 'inventory_item_id');
        $incoming = PurchaseItem::whereHas('purchase', fn ($q) => $q->whereIn('status', ['approved', 'partially_received']))
            ->selectRaw('inventory_item_id, SUM(base_quantity - received_base_quantity - closed_base_quantity) as q')->groupBy('inventory_item_id')->pluck('q', 'inventory_item_id');

        $search = trim((string) $request->input('q'));
        // last posting per item: tells "ran out" from "never stocked", and shows stock that is not moving
        $moved = InventoryTransaction::selectRaw('inventory_item_id, MAX(created_at) as d')->groupBy('inventory_item_id')->pluck('d', 'inventory_item_id');
        $isAdmin = $request->user()->isAdmin();

        $show = in_array($request->input('show'), self::STOCK_FILTERS, true) ? $request->input('show') : '';
        $cat = $request->integer('cat') ?: null;

        // Every active item is rendered; filters are applied as `hidden` so the page can re-filter instantly
        // in the browser while links such as ?show=low keep working without JavaScript.
        $items = InventoryItem::with('category')->active()->orderBy('name')->get()
            ->map(function ($i) use ($awaiting, $pending, $incoming, $moved) {
                $i->awaiting = (float) ($awaiting[$i->id] ?? 0);
                $i->physical = round($i->current_stock + $i->awaiting, 3);
                $i->pending = (float) ($pending[$i->id] ?? 0);
                $i->incoming = (float) ($incoming[$i->id] ?? 0);
                $i->state = $i->isOutOfStock() ? 'out' : ($i->current_stock <= $i->minimum_stock ? 'low' : 'ok');
                $i->haystack = mb_strtolower(trim($i->name.' '.$i->name_ta.' '.$i->sku.' '.$i->category?->name));

                $i->last_moved = isset($moved[$i->id]) ? \Illuminate\Support\Carbon::parse($moved[$i->id])->timezone('Asia/Kolkata') : null;
                $i->value = $i->current_stock > 0 ? $i->current_stock * (float) ($i->average_cost ?? 0) : 0.0;
                // every filter this item belongs to; the page re-filters on the same list in the browser
                $i->flags = array_keys(array_filter([
                    'in' => $i->current_stock > 0,
                    'low' => $i->state !== 'ok',
                    'out' => $i->state === 'out',
                    'incoming' => $i->incoming > 0,
                    'short' => $i->pending > $i->current_stock,
                    'ranout' => $i->state === 'out' && $i->last_moved !== null,
                    'handover' => $i->awaiting > 0,
                ]));
                $i->active = $i->current_stock > 0 || $i->incoming > 0 || $i->pending > 0 || $i->awaiting > 0 || $i->last_moved !== null;

                return $i;
            })
            // items with stock or movement first, then alphabetical — the long tail of never-stocked items goes last
            ->sortBy([fn ($a, $b) => $b->active <=> $a->active, fn ($a, $b) => strcasecmp($a->name, $b->name)])->values();

        $match = fn ($i) => ($search === '' || str_contains($i->haystack, mb_strtolower($search)))
            && (! $cat || $i->inventory_category_id === $cat)
            && ($show === '' || in_array($show, $i->flags, true));
        $shown = $items->filter($match)->pluck('id')->flip();

        $flagCounts = $items->flatMap(fn ($i) => $i->flags)->countBy();
        $counts = ['all' => $items->count(), 'nomin' => $items->where('minimum_stock', '<=', 0)->count()];
        foreach (self::STOCK_FILTERS as $f) {
            $counts[$f] = (int) ($flagCounts[$f] ?? 0);
        }
        $categories = $items->pluck('category')->filter()->unique('id')->sortBy('name')->values();

        // stock by category: stocked share for everyone, rupee value for admin only (cost is hidden from others)
        $byCategory = $items->whereNotNull('category')->groupBy('inventory_category_id')->map(fn ($g) => (object) [
            'id' => $g->first()->inventory_category_id,
            'name' => $g->first()->category->name,
            'total' => $g->count(),
            'in' => $g->where('current_stock', '>', 0)->count(),
            'value' => $isAdmin ? $g->sum('value') : null,
        ])->sortBy([fn ($a, $b) => $b->value <=> $a->value, fn ($a, $b) => $b->in <=> $a->in, fn ($a, $b) => strcasecmp($a->name, $b->name)])->values();

        $activity = InventoryTransaction::with('item:id,name,unit')->latest('id')->take(6)
            ->get(['id', 'inventory_item_id', 'type', 'balance_before', 'balance_after', 'created_at']);

        // Large catalogues: filter and page on the server (60 rows) instead of sending every item to the phone.
        // Small catalogues keep the all-rows page with instant in-browser filtering.
        $paged = null;
        if ($items->count() > self::STOCK_INSTANT_MAX) {
            $matched = $items->filter($match)->values();
            $page = max(1, $request->integer('page', 1));
            $paged = new \Illuminate\Pagination\LengthAwarePaginator($matched->forPage($page, 60)->values(), $matched->count(), 60, $page,
                ['path' => $request->url(), 'query' => $request->except('page')]);
        }

        return view('inventory.stock', compact('items', 'shown', 'search', 'show', 'cat', 'counts', 'categories', 'paged', 'byCategory', 'activity', 'isAdmin'));
    }
}
