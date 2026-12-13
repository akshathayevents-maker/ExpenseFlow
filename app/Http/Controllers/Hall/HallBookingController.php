<?php

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\Hall;
use App\Models\HallBooking;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Services\Inventory\ConsumptionService;
use App\Services\Inventory\HallMenuService;
use App\Services\InvoiceCalculationService;
use App\Services\Recipes\RecipeLibraryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class HallBookingController extends Controller
{
    public function __construct(
        private readonly InvoiceCalculationService $invoiceCalc,
        private readonly HallMenuService $menus,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $today = now()->toDateString();

        $query = HallBooking::with(['hall', 'mealPlan', 'creator'])
            // Today first (0) → future ascending (1) → past descending (2)
            ->orderByRaw(
                'CASE WHEN DATE(booking_date) = ? THEN 0 WHEN DATE(booking_date) > ? THEN 1 ELSE 2 END',
                [$today, $today]
            )
            ->orderByRaw('CASE WHEN DATE(booking_date) >= ? THEN booking_date END ASC', [$today])
            ->orderByRaw('CASE WHEN DATE(booking_date) < ? THEN booking_date END DESC', [$today])
            ->orderBy('start_time');

        if ($request->filled('hall_id')) {
            $query->where('hall_id', $request->hall_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('booking_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('booking_date', '<=', $request->date_to);
        }
        if ($request->filled('booking_type')) {
            $query->where('booking_type', $request->booking_type);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('customer_name', 'like', "%{$s}%")->orWhere('customer_mobile', 'like', "%{$s}%"));
        }

        $bookings = $query->paginate(15)->withQueryString();

        // AJAX infinite-scroll: return rendered card HTML + pagination meta
        if ($request->expectsJson()) {
            $html = view('hall.bookings._booking_cards', [
                'bookings' => $bookings,
                'today' => $today,
            ])->render();

            return response()->json([
                'html' => $html,
                'hasMore' => $bookings->hasMorePages(),
                'nextPage' => $bookings->currentPage() + 1,
            ]);
        }

        $halls = Hall::active()->orderBy('name')->get();

        $pendingBookings = HallBooking::where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->withSum('payments', 'amount')
            ->get(['id', 'total_amount', 'payment_status']);
        $pendingCollect = $pendingBookings->sum(fn ($b) => max(0, $b->total_amount - ($b->payments_sum_amount ?? 0)));

        $stats = [
            'today' => HallBooking::whereDate('booking_date', today())->where('status', '!=', 'cancelled')->count(),
            'upcoming_guests' => HallBooking::whereDate('booking_date', '>=', today())->where('status', '!=', 'cancelled')->sum('number_of_people'),
            'pending_collect' => $pendingCollect,
            'month_revenue' => HallBooking::whereMonth('booking_date', now()->month)->whereYear('booking_date', now()->year)->where('status', '!=', 'cancelled')->sum('total_amount'),
        ];

        $isEmployee = auth()->user()->role === 'employee';

        return view('hall.bookings.index', compact('bookings', 'halls', 'stats', 'today', 'isEmployee'));
    }

    public function create(): View
    {
        $halls = Hall::active()->orderBy('name')->get();
        $mealPlans = MealPlan::active()->orderBy('name')->get();

        $menuBuilder = $this->menuBuilderData($mealPlans, null);

        return view('hall.bookings.create', compact('halls', 'mealPlans', 'menuBuilder'));
    }

    public function store(Request $request): RedirectResponse
    {
        $bookingType = $request->input('booking_type', 'hall_food');

        $data = $request->validate(array_merge([
            'booking_type' => ['required', 'in:hall_only,hall_food,food_only'],
            'hall_id' => in_array($bookingType, ['hall_only', 'hall_food'])
                                       ? ['required', 'exists:halls,id']
                                       : ['nullable', 'exists:halls,id'],
            'service_location' => $bookingType === 'food_only'
                                       ? ['required', 'string', 'max:255']
                                       : ['nullable', 'string', 'max:255'],
            'meal_plan_id' => ['nullable', 'exists:meal_plans,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_mobile' => ['required', 'digits:10'],
            'customer_alt_mobile' => ['nullable', 'digits:10'],
            'event_type' => ['required', 'string', 'max:50'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required', 'after:start_time'],
            'number_of_people' => ['required', 'integer', 'min:1'],
            'has_breakfast' => ['boolean'],
            'has_lunch' => ['boolean'],
            'has_dinner' => ['boolean'],
            'hall_cost' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'advance_amount' => ['required', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:pending,partial,paid'],
            'status' => ['required', 'in:confirmed,cancelled,completed'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'services' => ['nullable', 'array'],
            'services.*.service_name' => ['required_with:services.*', 'string', 'max:150'],
            'services.*.description' => ['nullable', 'string', 'max:500'],
            'services.*.amount' => ['required_with:services.*', 'numeric', 'min:0'],
            'uses_mixed_food' => ['nullable', 'boolean'],
            'food_splits' => ['nullable', 'array'],
            'food_splits.*.meal_plan_id' => ['required_with:food_splits.*', 'exists:meal_plans,id'],
            'food_splits.*.guest_count' => ['required_with:food_splits.*', 'integer', 'min:1'],
        ], self::MENU_RULES));

        if ($error = $this->foodSplitGuestMismatchError($request, $data)) {
            return back()->withInput()->withErrors(['food_splits' => $error]);
        }
        [$data, $menuRows] = $this->splitMenu($data, $request);

        // Hall conflict check — food_only bookings NEVER participate in hall conflict checks.
        // Multiple food-only orders on the same date/time are always allowed.
        if (in_array($data['booking_type'], ['hall_only', 'hall_food'])) {
            $conflict = HallBooking::needsHall()
                ->where('hall_id', $data['hall_id'])
                ->whereDate('booking_date', $data['booking_date'])
                ->where('status', '!=', 'cancelled')
                ->where(fn ($q) => $q
                    ->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                    ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                    ->orWhere(fn ($q2) => $q2->where('start_time', '<=', $data['start_time'])->where('end_time', '>=', $data['end_time']))
                )->exists();

            if ($conflict) {
                return back()->withInput()->withErrors(['booking_date' => 'This hall is already booked for an overlapping time slot on that date.']);
            }
        }

        DB::transaction(function () use ($data, $request, $menuRows) {
            $data['created_by'] = Auth::id();
            $data['has_breakfast'] = $request->boolean('has_breakfast');
            $data['has_lunch'] = $request->boolean('has_lunch');
            $data['has_dinner'] = $request->boolean('has_dinner');
            $data['hall_cost'] = (float) ($data['hall_cost'] ?? 0);
            $data['uses_mixed_food'] = $request->boolean('uses_mixed_food');

            $services = $data['services'] ?? [];
            $foodSplits = $data['food_splits'] ?? [];
            unset($data['services'], $data['food_splits']);

            $booking = HallBooking::create($data);

            // Save additional services
            foreach ($services as $service) {
                if (! empty(trim($service['service_name'] ?? ''))) {
                    $booking->additionalServices()->create([
                        'service_name' => trim($service['service_name']),
                        'description' => trim($service['description'] ?? '') ?: null,
                        'amount' => (float) ($service['amount'] ?? 0),
                    ]);
                }
            }

            $this->saveFoodSplits($booking, $data['uses_mixed_food'], $foodSplits);

            // Final menu chosen in the form (package dishes + this booking's changes) — the package itself is untouched.
            if ($menuRows !== null && $booking->includesFood() && $menuRows !== []) {
                $this->menus->saveMenu($booking, $menuRows, $request->user());
            }

            // Record advance payment if > 0
            if ((float) $data['advance_amount'] > 0) {
                BookingPayment::create([
                    'hall_booking_id' => $booking->id,
                    'recorded_by' => Auth::id(),
                    'amount' => $data['advance_amount'],
                    'payment_method' => $request->input('payment_method', 'cash'),
                    'payment_type' => 'advance',
                    'paid_at' => today(),
                    'notes' => 'Advance payment at booking',
                ]);
            }
        });

        return redirect()->route('hall.bookings.index')->with('success', 'Booking created successfully.');
    }

    public function show(Request $request, HallBooking $booking): View
    {
        $booking->load(['hall', 'mealPlan', 'creator', 'meals', 'payments.recorder', 'additionalServices', 'foodSplits',
            'menuItems', 'materialRequests.items.item', 'materialRequests.requester']);
        // Kitchen inventory control: materials used for this event and their cost.
        $materials = app(ConsumptionService::class)->summarize($booking->materialRequests);

        $back = $this->backLink($request, $booking);

        return view('hall.bookings.show', compact('booking', 'materials', 'back'));
    }

    /** Pages a booking can be opened from → label of the back button. */
    private const BACK_PAGES = [
        'hall.bookings.calendar' => 'Calendar',
        'hall.bookings.index' => 'Hall bookings',
        'hall.bookings.kitchen' => 'Kitchen schedule',
        'hall.dashboard' => 'Hall overview',
        'hall.reports.index' => 'Hall reports',
        'admin.dashboard' => 'Dashboard',
        'admin.analytics.index' => 'Analytics',
        'admin.event-requests.show' => 'Event request',
    ];

    /**
     * Where the back button goes: the page this booking was opened from (with its filters). Remembered per booking,
     * so editing, taking a payment or opening the invoice in between does not lose it. Only our own known pages are used.
     *
     * @return array{url: string, label: string}
     */
    private function backLink(Request $request, HallBooking $booking): array
    {
        $key = 'hall_booking_back.'.$booking->id;
        $referer = (string) $request->headers->get('referer');
        if ($referer !== '' && str_starts_with($referer, $request->getSchemeAndHttpHost().'/')) {
            try {
                $name = Route::getRoutes()->match(Request::create($referer))->getName();
            } catch (HttpExceptionInterface) {
                $name = null;
            }
            if (isset(self::BACK_PAGES[$name])) {
                $request->session()->put($key, ['url' => $referer, 'label' => self::BACK_PAGES[$name]]);
            }
        }

        return $request->session()->get($key) ?? ['url' => route('hall.bookings.index'), 'label' => 'Hall bookings'];
    }

    public function invoice(HallBooking $booking): View
    {
        $booking->load(['hall', 'mealPlan', 'creator', 'meals', 'payments.recorder', 'additionalServices', 'foodSplits']);
        $calc = $this->invoiceCalc->calculate($booking);

        return view('hall.bookings.invoice', [
            'booking' => $booking,
            'calc' => $calc,
            'editable' => true, // screen view shows the invoice-details config panel; the PDF never does
        ]);
    }

    /**
     * Saves the invoice number/date and tax rates the admin configured
     * before generating the invoice, then redirects back so the printable
     * view (and any later PDF download) reflects exactly what was saved.
     */
    public function updateInvoiceDetails(Request $request, HallBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'invoice_number' => [
                'required', 'string', 'max:50',
                'regex:/^[A-Za-z0-9\-\/_. ]+$/', // blocks HTML/script content, keeps it a plain document identifier
                'unique:hall_bookings,invoice_number,'.$booking->id,
            ],
            'invoice_date' => ['required', 'date'],
            'cgst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
            'sgst_rate' => ['required', 'numeric', 'min:0', 'max:28'],
        ], [
            'invoice_number.regex' => 'Invoice number may only contain letters, numbers, and - / _ . characters.',
            'invoice_number.unique' => 'That invoice number is already used by another booking.',
        ]);

        $booking->update($data);

        return redirect()->route('hall.bookings.invoice', $booking)
            ->with('status', 'Invoice details saved.');
    }

    public function downloadPdf(HallBooking $booking): Response
    {
        $booking->load(['hall', 'mealPlan', 'creator', 'meals', 'payments.recorder', 'additionalServices', 'foodSplits']);
        $calc = $this->invoiceCalc->calculate($booking);

        $pdf = Pdf::loadView('hall.bookings.invoice', [
            'booking' => $booking,
            'calc' => $calc,
            'editable' => false,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('margin_top', 12)
            ->setOption('margin_bottom', 12)
            ->setOption('margin_left', 12)
            ->setOption('margin_right', 12)
            ->setOption('defaultFont', 'dejavu sans')   // DejaVu Sans TTF — has U+20B9 rupee glyph
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);
        $filename = str_replace(['/', '\\'], '-', $booking->effective_invoice_number);

        return $pdf->download("{$filename}.pdf");
    }

    public function edit(HallBooking $booking): View
    {
        $halls = Hall::active()->orderBy('name')->get();
        $mealPlans = MealPlan::active()->orderBy('name')->get();
        $oldServices = old('services', $booking->additionalServices
            ->map(fn ($s) => [
                'service_name' => $s->service_name,
                'description' => $s->description,
                'amount' => $s->amount,
            ])->toArray());
        $oldFoodSplits = old('food_splits', $booking->foodSplits
            ->map(fn ($s) => [
                'meal_plan_id' => $s->meal_plan_id,
                'guest_count' => $s->guest_count,
            ])->toArray());

        $menuBuilder = $this->menuBuilderData($mealPlans, $booking);

        return view('hall.bookings.edit', compact('booking', 'halls', 'mealPlans', 'oldServices', 'oldFoodSplits', 'menuBuilder'));
    }

    public function update(Request $request, HallBooking $booking): RedirectResponse
    {
        $bookingType = $request->input('booking_type', $booking->booking_type ?? 'hall_food');

        $data = $request->validate([
            'booking_type' => ['required', 'in:hall_only,hall_food,food_only'],
            'hall_id' => in_array($bookingType, ['hall_only', 'hall_food'])
                                       ? ['required', 'exists:halls,id']
                                       : ['nullable', 'exists:halls,id'],
            'service_location' => $bookingType === 'food_only'
                                       ? ['required', 'string', 'max:255']
                                       : ['nullable', 'string', 'max:255'],
            'meal_plan_id' => ['nullable', 'exists:meal_plans,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_mobile' => ['required', 'digits:10'],
            'customer_alt_mobile' => ['nullable', 'digits:10'],
            'event_type' => ['required', 'string', 'max:50'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'number_of_people' => ['required', 'integer', 'min:1'],
            'has_breakfast' => ['boolean'],
            'has_lunch' => ['boolean'],
            'has_dinner' => ['boolean'],
            'hall_cost' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'advance_amount' => ['required', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:pending,partial,paid'],
            'status' => ['required', 'in:confirmed,cancelled,completed'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'services' => ['nullable', 'array'],
            'services.*.service_name' => ['required_with:services.*', 'string', 'max:150'],
            'services.*.description' => ['nullable', 'string', 'max:500'],
            'services.*.amount' => ['required_with:services.*', 'numeric', 'min:0'],
            'uses_mixed_food' => ['nullable', 'boolean'],
            'food_splits' => ['nullable', 'array'],
            'food_splits.*.meal_plan_id' => ['required_with:food_splits.*', 'exists:meal_plans,id'],
            'food_splits.*.guest_count' => ['required_with:food_splits.*', 'integer', 'min:1'],
        ] + self::MENU_RULES);

        if ($error = $this->foodSplitGuestMismatchError($request, $data)) {
            return back()->withInput()->withErrors(['food_splits' => $error]);
        }
        [$data, $menuRows] = $this->splitMenu($data, $request);

        if (in_array($data['booking_type'], ['hall_only', 'hall_food'])) {
            $conflict = HallBooking::needsHall()
                ->where('hall_id', $data['hall_id'])
                ->whereDate('booking_date', $data['booking_date'])
                ->where('status', '!=', 'cancelled')
                ->where('id', '!=', $booking->id)
                ->where(fn ($q) => $q
                    ->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                    ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                    ->orWhere(fn ($q2) => $q2->where('start_time', '<=', $data['start_time'])->where('end_time', '>=', $data['end_time']))
                )->exists();

            if ($conflict) {
                return back()->withInput()->withErrors(['booking_date' => 'This hall is already booked for an overlapping time slot on that date.']);
            }
        }

        $data['has_breakfast'] = $request->boolean('has_breakfast');
        $data['has_lunch'] = $request->boolean('has_lunch');
        $data['has_dinner'] = $request->boolean('has_dinner');
        $data['hall_cost'] = (float) ($data['hall_cost'] ?? 0);
        $data['uses_mixed_food'] = $request->boolean('uses_mixed_food');

        $services = $data['services'] ?? [];
        $foodSplits = $data['food_splits'] ?? [];
        unset($data['services'], $data['food_splits']);

        $stale = [];
        DB::transaction(function () use ($booking, $data, $services, $foodSplits, $menuRows, $request, &$stale) {
            $booking->update($data);
            if ($menuRows !== null && $booking->includesFood() && ! $this->menus->sameAsSaved($booking, $menuRows)) {
                $stale = $this->menus->saveMenu($booking, $menuRows, $request->user());
            }

            // Replace all additional services
            $booking->additionalServices()->delete();
            foreach ($services as $service) {
                if (! empty(trim($service['service_name'] ?? ''))) {
                    $booking->additionalServices()->create([
                        'service_name' => trim($service['service_name']),
                        'description' => trim($service['description'] ?? '') ?: null,
                        'amount' => (float) ($service['amount'] ?? 0),
                    ]);
                }
            }

            $this->saveFoodSplits($booking, $data['uses_mixed_food'], $foodSplits);
        });

        if ($stale) {
            $refs = implode(', ', array_map(fn ($r) => $r->reference(), $stale));

            return redirect()->route('hall.bookings.show', $booking)
                ->with('error', "Booking updated. Material request(s) {$refs} were made for the old menu — they were NOT changed; create a revision if quantities must change.");
        }

        return redirect()->route('hall.bookings.show', $booking)->with('success', 'Booking updated.');
    }

    /**
     * Data for the inline menu builder: each package's dishes and price, the dish catalogue
     * (for "+ Add extra" / "Replace"), and the booking's saved lines (edit) or old input.
     */
    private function menuBuilderData($mealPlans, ?HallBooking $booking): array
    {
        $plans = $mealPlans->mapWithKeys(fn ($p) => [$p->id => [
            'name' => $p->name, 'price' => (float) $p->price_per_person, 'category' => $p->category, 'dishes' => array_values($p->dishList()), 'meal_times' => array_values($p->meal_times ?? []),
        ]]);
        // a booking may use a plan that was deactivated since — keep it resolvable
        if ($booking?->mealPlan && ! $plans->has($booking->meal_plan_id)) {
            $p = $booking->mealPlan;
            $plans[$p->id] = ['name' => $p->name, 'price' => (float) $p->price_per_person, 'category' => $p->category, 'dishes' => array_values($p->dishList()), 'meal_times' => array_values($p->meal_times ?? [])];
        }
        $catalogue = \App\Models\MenuItem::where('is_active', true)->with('eventRequestItem:id,price_per_person,is_active')
            ->ordered()->get(['id', 'item_en', 'category_en', 'event_request_menu_item_id'])
            ->map(fn ($m) => ['name' => $m->item_en, 'cat' => $m->category_en, 'price' => $m->eventRequestItem?->is_active ? (float) $m->eventRequestItem->price_per_person : null])
            ->unique('name')->values();

        $saved = null;
        if (old('menu_present')) {
            $saved = array_values(old('menu', []));
        } elseif ($booking && ($booking->menuItems()->exists() || \App\Models\EventRequest::where('hall_booking_id', $booking->id)->exists())) {
            // saved final menu, or the customer's event-request picks — never silently replaced by plan dishes
            $saved = $this->menus->draftLines($booking);
        }

        return ['plans' => $plans, 'catalogue' => $catalogue, 'saved' => $saved];
    }

    /** Booking-specific menu lines posted by the inline menu builder (create + edit). */
    private const MENU_RULES = [
        'menu_present' => ['nullable', 'boolean'],
        'menu' => ['nullable', 'array', 'max:150'],
        'menu.*.name' => ['required', 'string', 'max:150'],
        'menu.*.meal_type' => ['nullable', 'string', 'max:20'],
        'menu.*.change_type' => ['required', 'in:plan,added,replaced,modified,removed'],
        'menu.*.replaces' => ['nullable', 'required_if:menu.*.change_type,replaced', 'string', 'max:150'],
        'menu.*.servings' => ['nullable', 'integer', 'min:1', 'max:100000'],
        'menu.*.charge_type' => ['nullable', 'in:included,per_person,fixed'],
        'menu.*.charge_amount' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        'menu.*.notes' => ['nullable', 'string', 'max:300'],
    ];

    /**
     * Pull the menu rows out of the booking data and apply Food-Only rules server-side:
     * a food-only order never holds a hall or hall rent, whatever the browser sent.
     * Returns [bookingData, menuRows|null] — null when the form had no menu builder (keep the saved menu).
     */
    private function splitMenu(array $data, Request $request): array
    {
        $rows = $request->boolean('menu_present') ? array_values($data['menu'] ?? []) : null;
        unset($data['menu'], $data['menu_present']);
        if ($data['booking_type'] === 'food_only') {
            $data['hall_id'] = null;
            $data['hall_cost'] = 0;
        }

        return [$data, $rows];
    }

    public function destroy(HallBooking $booking): RedirectResponse
    {
        if ($booking->materialRequests()->exists()) {
            return back()->with('error', 'This booking has material requests (stock history). Cancel it instead of deleting.');
        }
        $booking->delete();

        return redirect()->route('hall.bookings.index')->with('success', 'Booking deleted.');
    }

    /**
     * When mixed food is enabled, the split guest counts must add up to the
     * booking's total guest count. Returns an error message, or null when
     * valid / not applicable — single check shared by store() and update()
     * so the rule can never drift between create and edit.
     */
    private function foodSplitGuestMismatchError(Request $request, array $data): ?string
    {
        if (! $request->boolean('uses_mixed_food')) {
            return null;
        }

        $splits = $data['food_splits'] ?? [];
        $splitGuestTotal = array_sum(array_column($splits, 'guest_count'));
        $bookingGuestTotal = (int) ($data['number_of_people'] ?? 0);

        if (empty($splits) || $splitGuestTotal !== $bookingGuestTotal) {
            return 'Food plan guest counts must equal the total number of guests.';
        }

        return null;
    }

    /**
     * Replaces a booking's food-split rows. Prices are always recomputed
     * server-side from the authoritative MealPlan record — never trusted
     * from client input — exactly like the rest of this controller treats
     * money. Turning mixed food off simply clears any existing rows, which
     * is the "mixed → normal" conversion case.
     *
     * @param  array<int, array{meal_plan_id: int, guest_count: int}>  $splits
     */
    private function saveFoodSplits(HallBooking $booking, bool $usesMixedFood, array $splits): void
    {
        $booking->foodSplits()->delete();

        if (! $usesMixedFood) {
            return;
        }

        $mealPlans = MealPlan::whereIn('id', array_column($splits, 'meal_plan_id'))->get()->keyBy('id');

        foreach (array_values($splits) as $index => $split) {
            $plan = $mealPlans->get($split['meal_plan_id']);
            if (! $plan) {
                continue;
            }

            $guestCount = (int) $split['guest_count'];
            $price = (float) $plan->price_per_person;

            $booking->foodSplits()->create([
                'meal_plan_id' => $plan->id,
                'meal_plan_name' => $plan->name,
                'guest_count' => $guestCount,
                'price_per_guest' => $price,
                'amount' => round($price * $guestCount, 2),
                'sort_order' => $index,
            ]);
        }
    }

    public function markReviewRequested(HallBooking $booking): RedirectResponse
    {
        if (! $booking->isFollowUpEligible()) {
            return back()->with('error', 'Follow-up only available for completed events.');
        }

        $booking->update(['review_requested_at' => now()]);

        return back()->with('followup_success', 'Follow-up marked. WhatsApp/review link opened.');
    }

    public function calendar(): View
    {
        $halls = Hall::active()->orderBy('name')->get();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $monthBookings = HallBooking::with(['hall', 'payments'])
            ->whereBetween('booking_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->get();

        $occupiedDates = $monthBookings->pluck('booking_date')
            ->map(fn ($date) => $date->toDateString())
            ->unique()
            ->count();

        $summary = [
            'total_bookings' => $monthBookings->count(),
            'upcoming_events' => $monthBookings->where('booking_date', '>=', today())->count(),
            'revenue' => $monthBookings->sum('total_amount'),
            'occupancy' => $monthEnd->day > 0 ? round(($occupiedDates / $monthEnd->day) * 100) : 0,
            'pending_payments' => $monthBookings->where('payment_status', '!=', 'paid')->count(),
            'catering_load' => $monthBookings->sum('number_of_people'),
            'today_count' => 0, // filled after todayBookings query below
            'today_revenue' => 0,
        ];

        // Today's bookings for Share Brief feature + today's ops strip
        $todayBookings = HallBooking::with(['hall', 'mealPlan', 'payments'])
            ->whereDate('booking_date', today())
            ->where('status', '!=', 'cancelled')
            ->orderBy('start_time')
            ->get();

        $summary['today_count'] = $todayBookings->count();
        $summary['today_revenue'] = $todayBookings->sum('total_amount');

        if (Auth::user()->role === 'employee') {
            $summary['revenue'] = null;
            $summary['today_revenue'] = null;
        }

        $now = now();
        // Prefer: currently active > next upcoming > null
        $nextBooking = $todayBookings->first(
            fn ($b) => Carbon::parse($b->end_time)->isAfter($now)
        );

        return view('hall.bookings.calendar', compact('halls', 'summary', 'todayBookings', 'nextBooking'));
    }

    public function calendarEvents(Request $request): JsonResponse
    {
        $query = HallBooking::with('hall')
            ->where('status', '!=', 'cancelled');

        if ($request->filled('start')) {
            $query->whereDate('booking_date', '>=', $request->start);
        }
        if ($request->filled('end')) {
            $query->whereDate('booking_date', '<=', $request->end);
        }
        if ($request->filled('hall_id')) {
            $query->where('hall_id', $request->hall_id);
        }

        $isEmployee = Auth::user()->role === 'employee';

        $typeIcons = ['hall_only' => '🏛', 'hall_food' => '🏛', 'food_only' => '🍽'];

        $events = $query->with(['hall', 'mealPlan', 'payments'])->get()->map(function ($b) use ($isEmployee, $typeIcons) {
            $icon = $typeIcons[$b->booking_type] ?? '🏛';
            $location = $b->location_label; // uses model accessor: hall name or service_location

            $props = [
                'booking_type' => $b->booking_type,
                'customer' => $b->customer_name,
                'hall' => $b->requiresHall() ? ($b->hall?->name ?? '—') : null,
                'location' => $location,
                'service_location' => $b->service_location,
                'event_type' => HallBooking::eventTypes()[$b->event_type] ?? str($b->event_type)->headline()->toString(),
                'people' => $b->number_of_people,
                'status' => $b->status,
                'status_label' => HallBooking::statuses()[$b->status] ?? str($b->status)->headline()->toString(),
                'payment_status' => $b->payment_status,
                'payment_status_label' => HallBooking::paymentStatuses()[$b->payment_status] ?? str($b->payment_status)->headline()->toString(),
                'meal_plan' => $b->mealPlan?->name,
                'meals' => collect([
                    'Breakfast' => $b->has_breakfast,
                    'Lunch' => $b->has_lunch,
                    'Dinner' => $b->has_dinner,
                ])->filter()->keys()->values(),
                'start_time' => Carbon::parse($b->start_time)->format('h:i A'),
                'end_time' => Carbon::parse($b->end_time)->format('h:i A'),
                'date' => $b->booking_date->format('d M Y'),
                'url' => route('hall.bookings.show', $b),
                'whatsapp_url' => 'https://wa.me/91'.preg_replace('/\D/', '', $b->customer_mobile),
            ];

            if ($isEmployee) {
                unset($props['url']);
            } else {
                $props['amount'] = $b->total_amount;
                $props['paid'] = $b->total_paid;
                $props['balance'] = max(0, $b->balance_amount);
                $props['payment_url'] = route('hall.bookings.show', $b).'#record-payment';
            }

            return [
                'id' => $b->id,
                'title' => $b->customer_name,
                'start' => $b->booking_date->toDateString().'T'.$b->start_time,
                'end' => $b->booking_date->toDateString().'T'.$b->end_time,
                'classNames' => [
                    'ef-cal-event',
                    'is-'.$b->status,
                    'pay-'.$b->payment_status,
                    'type-'.$b->booking_type,
                ],
                'extendedProps' => $props,
            ];
        });

        return response()->json($events);
    }

    public function checkAvailability(Request $request): JsonResponse
    {
        // food_only bookings never occupy a hall — always available, no check needed.
        if ($request->input('booking_type') === 'food_only') {
            return response()->json(['available' => true, 'conflicts' => []]);
        }

        $request->validate([
            'hall_id' => ['required', 'exists:halls,id'],
            'booking_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'exclude_id' => ['nullable', 'integer'],
        ]);

        // Only hall_only and hall_food bookings participate in conflict checks.
        $query = HallBooking::needsHall()
            ->where('hall_id', $request->hall_id)
            ->whereDate('booking_date', $request->booking_date)
            ->where('status', '!=', 'cancelled')
            ->where(fn ($q) => $q
                ->whereBetween('start_time', [$request->start_time, $request->end_time])
                ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                ->orWhere(fn ($q2) => $q2->where('start_time', '<=', $request->start_time)->where('end_time', '>=', $request->end_time))
            );

        if ($request->filled('exclude_id')) {
            $query->where('id', '!=', $request->exclude_id);
        }

        $conflicts = $query->get()->map(fn ($b) => [
            'customer' => $b->customer_name,
            'start' => $b->start_time,
            'end' => $b->end_time,
        ]);

        return response()->json([
            'available' => $conflicts->isEmpty(),
            'conflicts' => $conflicts,
        ]);
    }

    public function addPayment(Request $request, HallBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,upi,card,bank_transfer'],
            'payment_type' => ['required', 'in:advance,balance,full'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data['hall_booking_id'] = $booking->id;
        $data['recorded_by'] = Auth::id();

        BookingPayment::create($data);

        // Recalculate payment status
        $totalPaid = $booking->payments()->sum('amount');
        $status = 'pending';
        if ($totalPaid >= $booking->total_amount) {
            $status = 'paid';
        } elseif ($totalPaid > 0) {
            $status = 'partial';
        }

        $updates = ['payment_status' => $status];
        if ($status === 'paid' && $booking->status === 'confirmed') {
            $updates['status'] = 'completed';
        } elseif ($totalPaid > 0 && $booking->status === 'pending') {
            $updates['status'] = 'confirmed';
        }
        $booking->update($updates);

        $msg = match (true) {
            $status === 'paid' => 'Payment complete — booking marked as Completed.',
            isset($updates['status']) => 'Payment recorded — booking confirmed.',
            default => 'Payment recorded.',
        };

        return back()->with('success', $msg);
    }

    public function kitchen(): View
    {
        $date = (string) request('date', today()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! strtotime($date)) {
            $date = today()->toDateString();
        }
        $cateringFilter = in_array(request('catering_type'), ['hall', 'external', 'corporate'], true) ? request('catering_type') : 'all';

        $query = HallBooking::with(['hall', 'mealPlan', 'meals', 'menuItems'])
            ->whereDate('booking_date', $date)
            ->where('status', '!=', 'cancelled')
            ->orderBy('start_time');

        // Kitchen only needs bookings that have food — hall_only contributes no meals.
        // All hall_food and food_only bookings feed into kitchen production planning.
        if ($cateringFilter === 'hall') {
            $query->hallFood();
        } elseif ($cateringFilter === 'external') {
            $query->foodOnly();
        } else {
            $query->hasFood(); // both hall_food and food_only
        }

        $bookings = $cateringFilter === 'corporate' ? collect() : $query->get();

        // Corporate / daily meal-register entries for the same day also need the kitchen (planned head counts per meal).
        $mealEntries = in_array($cateringFilter, ['all', 'corporate'], true)
            ? \App\Models\MealEntry::with(['client:id,name', 'items'])->whereDate('entry_date', $date)->orderBy('id')->get()
                ->filter(fn ($e) => $e->items->sum('planned_count') > 0 || $e->items->sum('actual_count') > 0)->values()
            : collect();

        // Dish lines per booking (final menu → event request → meal plan), grouped by meal,
        // each linked to the recipe of the same name when one exists.
        $menuSvc = app(HallMenuService::class);
        $recipes = Recipe::query()->get(['id', 'name', 'is_active'])
            ->keyBy(fn ($r) => RecipeLibraryService::nameKey($r->name));
        $kitchenItems = [];
        $kitchenCustom = [];
        foreach ($bookings as $b) {
            $groups = [];
            foreach ($menuSvc->draftLines($b) as $line) {
                if (! empty($line['is_removed'])) {
                    continue;
                }
                $groups[$line['meal_type'] ?: 'menu'][] = $line + ['recipe' => $recipes->get(RecipeLibraryService::nameKey($line['name']))];
            }
            $kitchenItems[$b->id] = $groups;
            $kitchenCustom[$b->id] = $b->menuItems->isNotEmpty()
                ? $menuSvc->customizations($b->menuItems->sortBy('sort_order')->all(), (int) $b->number_of_people) : [];
        }

        // Corporate clients are fed every day: list active clients with no register entry for this date.
        $corpMissing = in_array($cateringFilter, ['all', 'corporate'], true)
            ? \App\Models\MealClient::active()->whereNotIn('id', $mealEntries->pluck('meal_client_id')->filter()->all())->orderBy('name')->pluck('name')
            : collect();

        // Empty day → point the kitchen at the next day that has food bookings.
        $nextCook = null;
        if ($bookings->isEmpty()) {
            $nextCook = HallBooking::hasFood()->where('status', '!=', 'cancelled')
                ->whereDate('booking_date', '>', $date)
                ->selectRaw('booking_date, count(*) as orders, sum(number_of_people) as guests')
                ->groupBy('booking_date')->orderBy('booking_date')->first();
        }

        return view('hall.bookings.kitchen', compact('bookings', 'date', 'cateringFilter', 'kitchenItems', 'kitchenCustom', 'mealEntries', 'nextCook', 'corpMissing'));
    }
}
