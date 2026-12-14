<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\HallBooking;
use App\Models\InventoryItem;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\MealEntry;
use App\Models\MealEntryItem;
use App\Models\PurchaseItem;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Inventory\HallOrderPrefillService;
use App\Services\Inventory\MaterialRequestService;
use App\Services\Inventory\RecipeStandardService;
use App\Services\Inventory\UnitConversionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class MaterialRequestController extends Controller
{
    public function __construct(
        private MaterialRequestService $service,
        private UnitConversionService $units,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', MaterialRequest::class);
        $user = $request->user();
        $tabs = ['mine' => 'My requests'];
        if ($user->isAdmin()) {
            $tabs['approve'] = 'To approve';
            $tabs['review'] = 'Usage review';
        }
        if ($user->isStorekeeper()) {
            if (MaterialRequest::where('status', 'approved')->exists()) {   // only older requests approved before auto-issue
                $tabs['handover'] = 'Ready for handover';
            }
            $tabs['out'] = 'Out / returns';
        }
        if ($user->isAdmin() || $user->isManager() || $user->isStorekeeper()) {
            $tabs['all'] = 'All';
        }
        $tab = array_key_exists($request->input('tab'), $tabs) ? $request->input('tab') : array_key_first($tabs);
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'department' => ['nullable', 'in:'.implode(',', array_keys(MaterialRequest::DEPARTMENTS))],
            'status' => ['nullable', 'in:'.implode(',', array_keys(MaterialRequest::STATUSES))],
        ]);
        $search = trim((string) ($f['q'] ?? ''));

        $q = MaterialRequest::with(['requester:id,name', 'mealEntry.client', 'hallBooking'])->withCount('items')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.mb_strtolower($search).'%';
                $id = preg_match('/^(?:mr-?)?0*(\d+)$/i', $search, $m) ? (int) $m[1] : null;
                $q->where(fn ($w) => $w->whereRaw('LOWER(preparation_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(purpose) LIKE ?', [$like])
                    ->orWhereHas('requester', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$like]))
                    ->when($id, fn ($w) => $w->orWhere('id', $id)));
            })
            ->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('required_date', '>=', $d))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('required_date', '<=', $d))
            ->when($f['department'] ?? null, fn ($q, $d) => $q->where('department', $d))
            ->when(($f['status'] ?? null) && $tab === 'all', fn ($q) => $q->where('status', $f['status']));
        match ($tab) {
            'approve' => $q->where('status', 'submitted')->orderBy('required_date'),
            'review' => $q->where('reconciliation_status', 'pending_review')->latest('reconciled_at'),
            'handover' => $q->where('status', 'approved')->orderBy('required_date')->orderBy('required_time'),
            'out' => $q->where('status', 'issued')->orderBy('required_date'),
            'all' => $q->latest('required_date')->latest('id'),
            default => $q->where('requested_by', $user->id)->latest('id'),
        };
        $requests = $q->paginate(25)->withQueryString();

        // queue counts: one grouped status query + review + mine (counts ignore search so tabs stay stable)
        $byStatus = MaterialRequest::selectRaw('status, COUNT(*) AS c')->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c);
        $counts = [
            'mine' => MaterialRequest::where('requested_by', $user->id)->whereIn('status', ['draft', 'submitted', 'approved', 'issued'])->count(),
            'approve' => $user->isAdmin() ? ($byStatus['submitted'] ?? 0) : 0,
            'review' => $user->isAdmin() ? MaterialRequest::where('reconciliation_status', 'pending_review')->count() : 0,
            'handover' => $user->isStorekeeper() ? ($byStatus['approved'] ?? 0) : 0,
            'out' => $user->isStorekeeper() ? ($byStatus['issued'] ?? 0) : 0,
            'all' => $byStatus->sum(),
        ];

        // rail: next open requests by date (store-side only) — what the kitchen needs soon
        $upcoming = ($user->isAdmin() || $user->isManager() || $user->isStorekeeper())
            ? MaterialRequest::with('mealEntry.client', 'hallBooking')->whereIn('status', ['submitted', 'approved', 'issued'])
                // still-open late requests first (they are the most urgent), then everything from today on
                ->where(fn ($w) => $w->whereDate('required_date', '>=', now('Asia/Kolkata')->toDateString())->orWhereIn('status', ['submitted', 'approved']))
                ->orderBy('required_date')->orderBy('required_time')->take(5)->get()
            : collect();
        $overdue = $user->isAdmin() || $user->isManager() || $user->isStorekeeper()
            ? MaterialRequest::whereIn('status', ['submitted', 'approved'])->whereDate('required_date', '<', now('Asia/Kolkata')->toDateString())->count() : 0;
        $filters = array_filter(['q' => $search, 'from' => $f['from'] ?? null, 'to' => $f['to'] ?? null, 'department' => $f['department'] ?? null, 'status' => $tab === 'all' ? ($f['status'] ?? null) : null]);

        return view('inventory.material-requests.index', compact('requests', 'tabs', 'tab', 'counts', 'upcoming', 'overdue', 'filters', 'search'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', MaterialRequest::class);
        $prefill = ['source' => 'other', 'required_date' => now('Asia/Kolkata')->addDay()->toDateString(), 'department' => 'kitchen'];

        if ($request->filled('meal_entry_id')) {
            $entry = MealEntry::with('items', 'client')->findOrFail($request->integer('meal_entry_id'));
            $line = $request->filled('meal_type') ? $entry->items->firstWhere('meal_type', $request->input('meal_type'))
                : $entry->items->first(fn ($i) => ($i->planned_count ?? $i->actual_count) > 0);
            $type = $line?->meal_type ?? $request->input('meal_type');
            $prefill = array_merge($prefill, [
                'source' => 'meal', 'meal_entry_id' => $entry->id, 'meal_type' => $type,
                'required_date' => $entry->entry_date->toDateString(),
                'guest_count' => $line?->planned_count ?? $line?->actual_count,
            ]);
        }
        if ($request->filled('hall_booking_id')) {
            $b = HallBooking::findOrFail($request->integer('hall_booking_id'));
            $prefill = array_merge($prefill, [
                'source' => 'hall', 'hall_booking_id' => $b->id, 'department' => 'hall',
                'required_date' => $b->booking_date->toDateString(), 'guest_count' => $b->number_of_people,
            ]);
            $hall = app(HallOrderPrefillService::class)->forBooking($b);
            $prefill['required_time'] = $hall['required_time'];
            if ($hall['preparations']) {
                $prefill['preparations'] = $hall['preparations'];
            }
            $prefill['lines'] = array_map(fn ($l) => $l + ['note' => 'From recipe: '.implode(', ', $l['from'])], $hall['lines']);
        }

        return view('inventory.material-requests.form', $this->formData(null, $prefill, $request->user()));
    }

    /**
     * Materials for a preparation typed in step 2, scaled to the people count (JSON, nothing saved).
     * Takes the recipe picked from the list, or the typed name when it matches none: then either the one recipe
     * spelled that way, or "choices" for the user to pick from.
     */
    public function recipeLines(Request $request, HallOrderPrefillService $prefill): JsonResponse
    {
        $this->authorize('create', MaterialRequest::class);
        $d = $request->validate([
            'recipe_id' => ['required_without:name', 'integer'],
            'name' => ['required_without:recipe_id', 'string', 'max:150'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $found = isset($d['recipe_id'])
            ? ['recipe' => Recipe::whereNull('superseded_at')->find((int) $d['recipe_id']), 'choices' => []]
            : $prefill->findByTypedName($d['name']);
        if (! $recipe = $found['recipe']) {
            return response()->json(['recipe' => null, 'lines' => [], 'unlinked' => [], 'choices' => $found['choices']]);
        }

        return response()->json([
            'recipe' => $recipe->name,
            'checked' => $recipe->isVerified(),   // kitchen has confirmed the quantities
            'choices' => [],
        ] + $prefill->materialsFor($recipe, (int) $d['guest_count']));
    }

    /** Pre-fill for a hall order: date, time, preparations from the final menu, materials from matching recipes. */
    public function hallPrefill(HallBooking $booking, HallOrderPrefillService $prefill): JsonResponse
    {
        $this->authorize('create', MaterialRequest::class);
        abort_if($booking->status === 'cancelled', 404);

        return response()->json($prefill->forBooking($booking));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', MaterialRequest::class);
        try {
            $mr = $this->service->save($this->validated($request), $request->user(), null, $request->input('action') === 'submit');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.material-requests.show', $mr)
            ->with('success', $mr->status === 'submitted' ? 'Request sent for approval.' : 'Draft saved.');
    }

    public function show(MaterialRequest $materialRequest): View
    {
        $this->authorize('view', $materialRequest);
        $mr = $materialRequest->load([
            'items.item', 'requester', 'approver', 'handedOverBy', 'collector', 'canceller', 'reconciler', 'reviewer',
            'mealEntry.client', 'hallBooking', 'revisionOf', 'revisions',
        ]);

        // what was already issued for the same meal / hall order (other requests)
        $previous = collect();
        if ($mr->meal_entry_id || $mr->hall_booking_id) {
            $previous = MaterialRequestItem::query()
                ->whereHas('request', fn ($q) => $q->where('id', '!=', $mr->id)
                    ->whereIn('status', ['approved', 'issued', 'reconciled'])
                    ->when($mr->meal_entry_id, fn ($w) => $w->where('meal_entry_id', $mr->meal_entry_id)->where('meal_type', $mr->meal_type))
                    ->when($mr->hall_booking_id, fn ($w) => $w->where('hall_booking_id', $mr->hall_booking_id)))
                ->selectRaw('inventory_item_id, SUM(COALESCE(issued_base_quantity, approved_base_quantity)) as qty')
                ->groupBy('inventory_item_id')->pluck('qty', 'inventory_item_id');
        }
        $staff = $mr->status === 'approved'
            ? User::where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        // stock still to arrive on approved purchases (shown next to shortages)
        $incoming = in_array($mr->status, ['draft', 'submitted'], true)
            ? PurchaseItem::whereIn('inventory_item_id', $mr->items->pluck('inventory_item_id'))
                ->whereHas('purchase', fn ($q) => $q->whereIn('status', ['approved', 'partially_received']))
                ->selectRaw('inventory_item_id, SUM(base_quantity - received_base_quantity - closed_base_quantity) as q')
                ->groupBy('inventory_item_id')->pluck('q', 'inventory_item_id')
            : collect();

        // expected quantities (recipe standard × people, or the usual amount) — shown at approval and usage
        $expected = in_array($mr->status, ['submitted', 'issued'], true) ? app(RecipeStandardService::class)->expectedFor($mr) : [];

        return view('inventory.material-requests.show', compact('mr', 'previous', 'staff', 'incoming', 'expected'));
    }

    public function edit(MaterialRequest $materialRequest): View
    {
        $this->authorize('update', $materialRequest);
        $mr = $materialRequest->load('items');

        return view('inventory.material-requests.form', $this->formData($mr, $mr->only([
            'source', 'meal_entry_id', 'meal_type', 'hall_booking_id', 'department', 'required_time',
            'preparation_name', 'guest_count', 'purpose', 'notes',
        ]) + ['required_date' => $mr->required_date->toDateString(), 'preparations' => $mr->preparationList()], request()->user()));
    }

    public function update(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('update', $materialRequest);
        try {
            $mr = $this->service->save($this->validated($request), $request->user(), $materialRequest, $request->input('action') === 'submit');
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.material-requests.show', $mr)->with('success', 'Request updated.');
    }

    public function submit(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('submit', $materialRequest);

        return $this->run(fn () => $this->service->submit($materialRequest, $request->user()), $materialRequest, 'Sent for approval.');
    }

    public function approve(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('approve', $materialRequest);
        $data = $request->validate([
            'lines' => ['nullable', 'array'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.remark' => ['nullable', 'string', 'max:300'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        // Approval also records the handover: the person who submitted the request is responsible for the
        // materials (collected_by = requester). Returns / usage are reported against them as before.
        return $this->run(fn () => DB::transaction(function () use ($materialRequest, $request, $data) {
            $mr = $this->service->approve($materialRequest, $request->user(), $data['lines'] ?? [], $data['remarks'] ?? null);
            if ($mr->fresh()->status === 'approved' && $mr->requested_by) {
                $mr = $this->service->handover($mr->fresh(), $request->user(), $mr->requested_by, null, [], 'Issued on approval to the requester');
            }

            return $mr;
        }), $materialRequest, 'Approved and issued. Stock deducted; the requester is responsible for these materials.');
    }

    public function reject(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('reject', $materialRequest);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);

        return $this->run(fn () => $this->service->reject($materialRequest, $request->user(), $data['reason']), $materialRequest, 'Request rejected.');
    }

    public function handover(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('handover', $materialRequest);
        $data = $request->validate([
            'collected_by' => ['nullable', 'integer', 'exists:users,id'],
            'collected_by_name' => ['nullable', 'string', 'max:120'],
            'issued' => ['nullable', 'array'],
            'issued.*' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->run(fn () => $this->service->handover($materialRequest, $request->user(), $data['collected_by'] ?? null,
            $data['collected_by_name'] ?? null, $data['issued'] ?? [], $data['notes'] ?? null), $materialRequest, 'Handover recorded.');
    }

    public function cancel(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('cancel', $materialRequest);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);

        return $this->run(fn () => $this->service->cancel($materialRequest, $request->user(), $data['reason']), $materialRequest, 'Request cancelled.');
    }

    public function returns(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('recordReturn', $materialRequest);
        $data = $request->validate([
            'returns' => ['required', 'array'],
            'returns.*' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        return $this->run(fn () => $this->service->recordReturn($materialRequest, $request->user(), $data['returns'], $data['note'] ?? null),
            $materialRequest, 'Return recorded and stock updated.');
    }

    public function reconcile(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('reconcile', $materialRequest);
        $data = $request->validate([
            'lines' => ['required', 'array'],
            'lines.*.consumed' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.wasted' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.wastage_reason' => ['nullable', 'string', 'max:300'],
            'lines.*.variance_reason' => ['nullable', 'string', 'max:300'],
        ]);

        return $this->run(fn () => $this->service->reconcile($materialRequest, $request->user(), $data['lines']), $materialRequest, 'Usage recorded.');
    }

    public function review(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('review', $materialRequest);
        $data = $request->validate(['remarks' => ['required', 'string', 'min:3', 'max:500']]);

        return $this->run(fn () => $this->service->reviewReconciliation($materialRequest, $request->user(), $data['remarks']), $materialRequest, 'Review recorded.');
    }

    public function revise(Request $request, MaterialRequest $materialRequest): RedirectResponse
    {
        $this->authorize('revise', $materialRequest);
        try {
            $new = $this->service->revise($materialRequest->load('items'), $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.material-requests.edit', $new)
            ->with('success', "Revision {$new->reference()} started. The original stays unchanged.");
    }

    // ── helpers ────────────────────────────────────────────────────────────

    private function run(callable $fn, MaterialRequest $mr, string $ok): RedirectResponse
    {
        try {
            $fn();
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.material-requests.show', $mr)->with('success', $ok);
    }

    private function validated(Request $request): array
    {
        $max = (int) config('inventory.max_lines', 100);

        $data = $request->validate([
            'source' => ['required', 'in:meal,hall,other'],
            'meal_entry_id' => ['nullable', 'required_if:source,meal', 'integer'],
            'meal_type' => ['nullable', 'required_if:source,meal', Rule::in(array_keys(MealEntryItem::mealTypes() + ['reception' => 1, 'high_tea' => 1, 'snacks' => 1]))],
            'hall_booking_id' => ['nullable', 'required_if:source,hall', 'integer'],
            'department' => ['required', Rule::in(array_keys(MaterialRequest::DEPARTMENTS))],
            'required_date' => ['required', 'date', 'after_or_equal:'.now('Asia/Kolkata')->subDays(7)->toDateString()],
            'required_time' => ['nullable', 'date_format:H:i'],
            'preparation_name' => ['nullable', 'string', 'max:150'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'preparations' => ['nullable', 'array', 'max:30'],
            'preparations.*.name' => ['nullable', 'string', 'max:150'],
            'preparations.*.people' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'purpose' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'client_token' => ['nullable', 'uuid'],
            'recipe_id' => ['nullable', 'integer', 'exists:recipes,id'],
            'action' => ['nullable', 'in:draft,submit'],
            'lines' => ['required', 'array', 'min:1', "max:{$max}"],
            'lines.*.inventory_item_id' => ['nullable', 'integer'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
        ], [
            'meal_entry_id.required_if' => 'Choose the meal.', 'hall_booking_id.required_if' => 'Choose the hall order.',
            'preparations.*.people.min' => 'Number of people must be at least 1.',
            'preparations.*.people.integer' => 'Number of people must be a whole number.',
        ]);

        return $this->withPreparationSummary($data);
    }

    /**
     * Several preparations, each with its own head count. The single preparation_name / guest_count
     * columns keep a summary (names joined, largest head count) for labels, reports and recipe suggestions.
     */
    private function withPreparationSummary(array $data): array
    {
        if (! array_key_exists('preparations', $data)) {
            return $data; // older clients post the single fields only
        }
        $rows = collect($data['preparations'] ?? [])
            ->map(fn ($r) => ['name' => trim((string) ($r['name'] ?? '')) ?: null, 'people' => isset($r['people']) && $r['people'] !== '' ? (int) $r['people'] : null])
            ->filter(fn ($r) => $r['name'] !== null || $r['people'] !== null)
            ->values();

        $data['preparations'] = $rows->isEmpty() ? null : $rows->all();
        $data['preparation_name'] = $rows->isEmpty() ? null : (mb_substr($rows->pluck('name')->filter()->implode(', '), 0, 150) ?: null);
        $data['guest_count'] = $rows->pluck('people')->filter()->max();

        return $data;
    }

    private function formData(?MaterialRequest $mr, array $prefill, User $user): array
    {
        $lines = old('lines') ?: ($mr ? $mr->items->map(fn ($i) => [
            'inventory_item_id' => $i->inventory_item_id, 'quantity' => $i->requested_quantity, 'unit' => $i->requested_unit,
        ])->all() : ($prefill['lines'] ?? []));

        // Suggested quantities from a standard recipe version (never applied silently: shown, editable).
        $suggestion = null;
        $guests = (int) (request('guest_count') ?: ($prefill['guest_count'] ?? 0));
        if (! $mr && $guests > 0 && request()->filled('recipe_id')) {
            $suggestion = app(RecipeStandardService::class)->suggest((int) request('recipe_id'), $guests);
            if ($suggestion) {
                $prefill['guest_count'] = $guests;
                $prefill['recipe_id'] = $suggestion['recipe_id'];
                $prefill['preparation_name'] = $prefill['preparation_name'] ?? $suggestion['recipe'];
                if (! old('lines')) {
                    $lines = $suggestion['lines'];
                }
            }
        }

        $today = now('Asia/Kolkata')->toDateString();

        return [
            'mr' => $mr,
            'prefill' => $prefill,
            'lines' => array_values($lines),
            'catalog' => $this->catalog(),
            'quickItems' => $this->quickItems($user),
            'mealEntries' => MealEntry::with('client', 'items')->whereBetween('entry_date', [now('Asia/Kolkata')->subDays(2)->toDateString(), now('Asia/Kolkata')->addDays(7)->toDateString()])
                ->orderBy('entry_date')->get(),
            'bookings' => HallBooking::where('status', '!=', 'cancelled')->whereIn('booking_type', ['hall_food', 'food_only'])
                ->whereBetween('booking_date', [now('Asia/Kolkata')->subDays(2)->toDateString(), now('Asia/Kolkata')->addDays(30)->toDateString()])
                ->orderBy('booking_date')->get(['id', 'customer_name', 'event_type', 'booking_date', 'number_of_people']),
            'mealTypes' => MealEntryItem::mealTypes(),
            'recipes' => Recipe::whereNull('superseded_at')->whereHas('ingredients', fn ($q) => $q->whereNotNull('quantity_per_guest'))->orderBy('name')->get(['id', 'name', 'version']),
            // every current recipe for the preparation autosuggest; fills materials from its standard or batch quantities
            'recipeNames' => Recipe::whereNull('superseded_at')->where('verification_status', '!=', 'archived')->orderBy('name')->get(['id', 'name', 'name_ta']),
            'suggestion' => $suggestion,
            'token' => (string) Str::uuid(),
            'today' => $today,
        ];
    }

    private function catalog(): array
    {
        return InventoryItem::with('unitConversions')->where('status', 'active')->orderBy('name')->get()
            ->map(fn ($i) => [
                'id' => $i->id, 'name' => $i->name, 'name_ta' => $i->name_ta, 'unit' => $i->unit, 'units' => $this->units->unitsFor($i),
                'stock' => round((float) $i->current_stock, 3),
            ])->all();
    }

    /** Recently and frequently requested items for this user (last 60 days). */
    private function quickItems(User $user): array
    {
        $rows = MaterialRequestItem::query()
            ->whereHas('request', fn ($q) => $q->where('requested_by', $user->id)->where('created_at', '>=', now()->subDays(60)))
            ->selectRaw('inventory_item_id, COUNT(*) as uses, MAX(id) as last_id')
            ->groupBy('inventory_item_id')->get();
        $names = InventoryItem::whereIn('id', $rows->pluck('inventory_item_id'))->pluck('name', 'id');

        return [
            'recent' => $rows->sortByDesc('last_id')->take(8)->map(fn ($r) => ['id' => $r->inventory_item_id, 'name' => $names[$r->inventory_item_id] ?? '?'])->values()->all(),
            'frequent' => $rows->sortByDesc('uses')->take(8)->map(fn ($r) => ['id' => $r->inventory_item_id, 'name' => $names[$r->inventory_item_id] ?? '?'])->values()->all(),
        ];
    }
}
