<?php

namespace App\Services;

use App\Models\BookingPayment;
use App\Models\EmployeeAdvance;
use App\Models\EmployeeSalary;
use App\Models\ExpensePayment;
use App\Models\HallBooking;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\MaterialRequestItem;
use App\Models\MealEntryItem;
use App\Models\Purchase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Owner's analytics: money in (hall/catering bookings), money out (purchases, paid expenses), food cost per plate,
 * wastage and losses, receivables, staff cost — for a period, compared with the period before, plus a 12-month trend.
 * Read-only, built from existing tables; monthly grouping is done in PHP so it runs on PostgreSQL and SQLite alike.
 */
class BusinessInsightsService
{
    private const SPEND_STATUSES_EXCLUDED = ['draft', 'cancelled', 'rejected'];

    /** @return array{from: CarbonImmutable, to: CarbonImmutable, label: string, key: string} */
    public function period(?string $key, ?string $from = null, ?string $to = null): array
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        [$f, $t, $label] = match ($key) {
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(), $now->subMonthNoOverflow()->format('F Y')],
            'quarter' => [$now->subDays(89)->startOfDay(), $now->endOfDay(), 'Last 90 days'],
            'year' => [$now->startOfYear(), $now->endOfDay(), 'This year ('.$now->year.')'],
            'custom' => [CarbonImmutable::parse($from ?: $now->startOfMonth(), 'Asia/Kolkata')->startOfDay(), CarbonImmutable::parse($to ?: $now, 'Asia/Kolkata')->endOfDay(), null],
            default => [$now->startOfMonth(), $now->endOfDay(), $now->format('F Y').' so far'],
        };
        if ($t->lt($f)) {
            [$f, $t] = [$t->startOfDay(), $f->endOfDay()];
        }

        return ['from' => $f, 'to' => $t, 'key' => $key ?: 'month', 'label' => $label ?? $f->format('d M').' – '.$t->format('d M Y')];
    }

    /** Headline numbers for a period. */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $d = [$from->toDateString(), $to->toDateString()];
        $ts = [$from->utc(), $to->utc()];

        $bookings = HallBooking::where('status', '!=', 'cancelled')->whereBetween('booking_date', $d)
            ->get(['id', 'booking_type', 'event_type', 'number_of_people', 'total_amount']);
        $food = $bookings->whereIn('booking_type', ['hall_food', 'food_only']);
        $revenue = (float) $bookings->sum('total_amount');
        $collected = (float) BookingPayment::whereBetween('paid_at', $d)->sum('amount');

        $meals = MealEntryItem::whereHas('entry', fn ($q) => $q->whereBetween('entry_date', $d))->get(['planned_count', 'actual_count']);
        $mealPlates = (int) $meals->sum(fn ($m) => $m->actual_count ?? $m->planned_count ?? 0);
        $hallPlates = (int) $food->sum('number_of_people');
        $plates = $mealPlates + $hallPlates;

        $purchases = (float) Purchase::whereBetween('purchase_date', $d)->whereNotIn('status', self::SPEND_STATUSES_EXCLUDED)->sum('grand_total');
        $expenses = (float) ExpensePayment::whereBetween('paid_at', $ts)->sum('amount');

        $issued = $this->txnValue(['material_issue', 'usage'], $ts) - $this->txnValue(['material_return'], $ts);
        $storeWaste = $this->txnValue(['wastage'], $ts);
        $kitchen = MaterialRequestItem::whereHas('request', fn ($q) => $q->whereBetween('reconciled_at', $ts))
            ->get(['wasted_base_quantity', 'unexplained_base_quantity', 'unit_cost']);
        $kitchenWaste = (float) $kitchen->sum(fn ($i) => (float) $i->wasted_base_quantity * (float) $i->unit_cost);
        $unexplained = (float) $kitchen->sum(fn ($i) => max(0, (float) $i->unexplained_base_quantity) * (float) $i->unit_cost);

        return [
            'revenue' => $revenue,
            'collected' => $collected,
            'events' => $bookings->count(),
            'guests' => (int) $bookings->sum('number_of_people'),
            'avg_event' => $bookings->count() ? $revenue / $bookings->count() : 0,
            'per_guest' => $bookings->sum('number_of_people') > 0 ? $revenue / $bookings->sum('number_of_people') : 0,
            'plates' => $plates, 'hall_plates' => $hallPlates, 'meal_plates' => $mealPlates,
            'purchases' => $purchases, 'expenses' => $expenses, 'spend' => $purchases + $expenses,
            'food_cost' => max(0, $issued),
            'cost_per_plate' => $plates > 0 ? max(0, $issued) / $plates : null,
            'store_waste' => $storeWaste, 'kitchen_waste' => $kitchenWaste, 'unexplained' => $unexplained,
            'waste_total' => $storeWaste + $kitchenWaste + $unexplained,
            'waste_pct' => $issued > 0 ? ($kitchenWaste + $unexplained) / $issued * 100 : null,
            'net' => $collected - ($purchases + $expenses),
        ];
    }

    /** Position "as of now" (not period based). */
    public function position(): array
    {
        $open = HallBooking::where('status', '!=', 'cancelled')->withSum('payments as paid', 'amount')->get(['id', 'customer_name', 'booking_date', 'total_amount', 'event_type']);
        $due = $open->map(fn ($b) => ['b' => $b, 'due' => round((float) $b->total_amount - (float) $b->paid, 2)])->filter(fn ($r) => $r['due'] > 0.5);
        $today = CarbonImmutable::now('Asia/Kolkata')->toDateString();
        $salaries = EmployeeSalary::where('effective_from', '<=', $today)->orderBy('effective_from')->get(['user_id', 'monthly_salary'])
            ->keyBy('user_id');   // later rows overwrite earlier ones → current salary per person

        return [
            'receivable' => (float) $due->sum('due'),
            'receivable_past' => (float) $due->filter(fn ($r) => $r['b']->booking_date->toDateString() < $today)->sum('due'),
            'top_due' => $due->sortByDesc('due')->take(5)->values(),
            'payroll' => (float) $salaries->sum('monthly_salary'),
            'staff' => $salaries->count(),
            'advances' => (float) EmployeeAdvance::where('outstanding_amount', '>', 0)->sum('outstanding_amount'),
            'stock_value' => (float) InventoryItem::active()->selectRaw('COALESCE(SUM(current_stock * average_cost), 0) AS v')->value('v'),
        ];
    }

    /** Last 12 months: revenue booked, collected, spend, plates. */
    public function trend(int $months = 12): Collection
    {
        $end = CarbonImmutable::now('Asia/Kolkata')->endOfMonth();
        $start = $end->subMonthsNoOverflow($months - 1)->startOfMonth();
        $d = [$start->toDateString(), $end->toDateString()];
        $key = fn ($date) => CarbonImmutable::parse($date)->format('Y-m');
        $sum = fn (Collection $rows, string $dateCol, string $amtCol) => $rows->groupBy(fn ($r) => $key($r->{$dateCol}))->map(fn ($g) => (float) $g->sum($amtCol));

        $rev = $sum(HallBooking::where('status', '!=', 'cancelled')->whereBetween('booking_date', $d)->get(['booking_date', 'total_amount']), 'booking_date', 'total_amount');
        $col = $sum(BookingPayment::whereBetween('paid_at', $d)->get(['paid_at', 'amount']), 'paid_at', 'amount');
        $pur = $sum(Purchase::whereBetween('purchase_date', $d)->whereNotIn('status', self::SPEND_STATUSES_EXCLUDED)->get(['purchase_date', 'grand_total']), 'purchase_date', 'grand_total');
        $exp = $sum(ExpensePayment::whereBetween('paid_at', [$start->utc(), $end->utc()])->get(['paid_at', 'amount']), 'paid_at', 'amount');
        $hall = $sum(HallBooking::where('status', '!=', 'cancelled')->whereIn('booking_type', ['hall_food', 'food_only'])->whereBetween('booking_date', $d)->get(['booking_date', 'number_of_people']), 'booking_date', 'number_of_people');
        $meal = MealEntryItem::with('entry:id,entry_date')->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', $d))->get(['meal_entry_id', 'planned_count', 'actual_count'])
            ->groupBy(fn ($m) => $key($m->entry->entry_date))->map(fn ($g) => (int) $g->sum(fn ($m) => $m->actual_count ?? $m->planned_count ?? 0));

        return collect(range(0, $months - 1))->map(function ($i) use ($start, $rev, $col, $pur, $exp, $hall, $meal) {
            $m = $start->addMonthsNoOverflow($i);
            $k = $m->format('Y-m');

            return ['key' => $k, 'label' => $m->format('M'), 'year' => $m->format('Y'), 'revenue' => $rev[$k] ?? 0, 'collected' => $col[$k] ?? 0,
                'spend' => ($pur[$k] ?? 0) + ($exp[$k] ?? 0), 'plates' => (int) (($hall[$k] ?? 0) + ($meal[$k] ?? 0))];
        });
    }

    /** Where the money comes from and goes, for a period. */
    public function breakdowns(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $d = [$from->toDateString(), $to->toDateString()];
        $ts = [$from->utc(), $to->utc()];

        $byEvent = HallBooking::where('status', '!=', 'cancelled')->whereBetween('booking_date', $d)->get(['event_type', 'total_amount', 'number_of_people'])
            ->groupBy(fn ($b) => $b->event_type ?: 'other')
            ->map(fn ($g, $k) => ['label' => ucwords(str_replace('_', ' ', $k)), 'amount' => (float) $g->sum('total_amount'), 'count' => $g->count(), 'guests' => (int) $g->sum('number_of_people')])
            ->sortByDesc('amount')->values();

        $suppliers = Purchase::with('vendor:id,name')->whereBetween('purchase_date', $d)->whereNotIn('status', self::SPEND_STATUSES_EXCLUDED)
            ->get(['vendor_id', 'supplier_name', 'grand_total'])
            ->groupBy(fn ($p) => $p->vendor?->name ?? ($p->supplier_name ?: 'Unknown'))
            ->map(fn ($g, $k) => ['label' => $k, 'amount' => (float) $g->sum('grand_total'), 'count' => $g->count()])
            ->sortByDesc('amount')->take(6)->values();

        $issues = InventoryTransaction::with('item:id,name,unit,inventory_category_id', 'item.category:id,name')
            ->whereIn('type', ['material_issue', 'usage'])->whereBetween('created_at', $ts)->get(['inventory_item_id', 'quantity', 'unit_cost']);
        $topItems = $issues->groupBy('inventory_item_id')
            ->map(fn ($g) => ['label' => $g->first()->item?->name ?? '—', 'unit' => $g->first()->item?->unit, 'qty' => (float) $g->sum(fn ($t) => abs((float) $t->quantity)), 'amount' => (float) $g->sum(fn ($t) => abs((float) $t->quantity) * (float) $t->unit_cost)])
            ->sortByDesc('amount')->take(6)->values();
        $byCategory = $issues->groupBy(fn ($t) => $t->item?->category?->name ?? 'Other')
            ->map(fn ($g, $k) => ['label' => $k, 'amount' => (float) $g->sum(fn ($t) => abs((float) $t->quantity) * (float) $t->unit_cost)])
            ->sortByDesc('amount')->take(6)->values();

        $waste = MaterialRequestItem::with('item:id,name,unit')->whereHas('request', fn ($q) => $q->whereBetween('reconciled_at', $ts))
            ->where(fn ($q) => $q->where('wasted_base_quantity', '>', 0)->orWhere('unexplained_base_quantity', '>', 0))
            ->get(['inventory_item_id', 'wasted_base_quantity', 'unexplained_base_quantity', 'unit_cost'])
            ->groupBy('inventory_item_id')
            ->map(fn ($g) => ['label' => $g->first()->item?->name ?? '—', 'unit' => $g->first()->item?->unit, 'qty' => (float) $g->sum(fn ($i) => (float) $i->wasted_base_quantity + max(0, (float) $i->unexplained_base_quantity)),
                'amount' => (float) $g->sum(fn ($i) => ((float) $i->wasted_base_quantity + max(0, (float) $i->unexplained_base_quantity)) * (float) $i->unit_cost)])
            ->sortByDesc('amount')->take(5)->values();

        $clients = MealEntryItem::with('entry.client:id,name')->whereHas('entry', fn ($q) => $q->whereBetween('entry_date', $d))->get(['meal_entry_id', 'meal_type', 'planned_count', 'actual_count']);
        $byClient = $clients->groupBy(fn ($m) => $m->entry?->client?->name ?? '—')
            ->map(fn ($g, $k) => ['label' => $k, 'plates' => (int) $g->sum(fn ($m) => $m->actual_count ?? $m->planned_count ?? 0)])
            ->sortByDesc('plates')->take(5)->values();
        $byMeal = $clients->groupBy('meal_type')->map(fn ($g, $k) => ['label' => ucwords(str_replace('_', ' ', $k)), 'plates' => (int) $g->sum(fn ($m) => $m->actual_count ?? $m->planned_count ?? 0)])->sortByDesc('plates')->values();

        return compact('byEvent', 'suppliers', 'topItems', 'byCategory', 'waste', 'byClient', 'byMeal');
    }

    private function txnValue(array $types, array $ts): float
    {
        return (float) InventoryTransaction::whereIn('type', $types)->whereBetween('created_at', $ts)->get(['quantity', 'unit_cost'])
            ->sum(fn ($t) => abs((float) $t->quantity) * (float) $t->unit_cost);
    }
}
