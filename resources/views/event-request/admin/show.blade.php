@php
    $er = $eventRequest;
    $publicUrl = $token ? route('event-request.public.show', $token->token) : null;
    $canDecide = auth()->user()->can('decide', $er);
    $withCustomer = in_array($er->status, \App\Models\EventRequest::editableStatuses(), true);
    $confirmed = in_array($er->status, ['approved', 'scheduled'], true);
    $tone = match ($er->status) {
        'submitted' => 'new', 'under_review', 'resubmitted' => 'warn', 'need_changes' => 'orange',
        'approved', 'scheduled' => 'ok', 'rejected' => 'bad', default => 'muted',
    };
    $ist = fn ($d, $f = 'd M, h:i A') => $d?->copy()->timezone('Asia/Kolkata')->format($f);

    // event date in plain words
    $today = now('Asia/Kolkata')->startOfDay();
    $days = $er->event_date ? (int) round($today->diffInDays(\Illuminate\Support\Carbon::parse($er->event_date->toDateString(), 'Asia/Kolkata'), false)) : null;
    $when = match (true) {
        $days === null => 'Not set yet',
        $days === 0 => 'Today',
        $days === 1 => 'Tomorrow',
        $days > 1 => "In {$days} days",
        default => abs($days).' '.Str::plural('day', abs($days)).' ago',
    };
    $isPast = $days !== null && $days < 0;

    // WhatsApp straight to the customer when we have a 10-digit mobile
    $mobile = preg_replace('/\D/', '', (string) $er->client_mobile);
    $waHref = $publicUrl ? 'https://wa.me/'.(strlen($mobile) === 10 ? '91'.$mobile : '').'?text='
        .rawurlencode('Hi'.($er->client_name ? ' '.$er->client_name : '').", here's your event request link: ".$publicUrl) : null;

    // progress: created → customer fills it → your review → confirmed
    $at = match (true) { $withCustomer => 1, $confirmed => 4, default => 2 };
    $steps = [
        ['Created', $ist($er->created_at)],
        ['Customer fills menu', $er->submitted_at ? 'Sent '.$ist($er->submitted_at) : 'Waiting for customer'],
        [$er->status === 'rejected' ? 'Rejected' : 'Your review', $er->status === 'rejected' ? $ist($er->rejected_at) : ($canDecide ? 'Waiting for you' : null)],
        ['On the calendar', $confirmed ? $ist($er->approved_at) : null],
    ];

    [$nextIcon, $nextTitle, $nextText] = match (true) {
        $er->status === 'draft' && ! $publicUrl => ['bi-link-45deg', 'The customer link is off', 'Create a new link, then send it to the customer.'],
        $er->status === 'draft' => ['bi-send', 'Send the link to the customer', 'They choose the dishes, fill in the event details and submit. It then comes back here for your review.'],
        $er->status === 'need_changes' => ['bi-pencil-square', 'Waiting for the customer to make changes', $publicUrl ? 'They can edit and send it again using the same link.' : 'The customer link is off. Create a new link so they can edit.'],
        $canDecide => ['bi-clipboard-check', 'Check the menu and price, then decide', ($er->submitted_at ? 'Customer sent this '.$er->submitted_at->diffForHumans().'. ' : '').'Approving adds it to the booking calendar.'],
        $confirmed => ['bi-calendar-check', 'Confirmed and on the calendar', 'It is now a hall booking. If the date, guests or price change, update the booking too — saving here does not change it.'],
        $er->status === 'rejected' => ['bi-x-circle', 'This request was rejected', 'No booking was made.'],
        default => ['bi-info-circle', $er->statusLabel(), ''],
    };

    $menuData = $categories->map(fn ($category) => [
        'id' => $category->id,
        'name' => $category->name,
        'items' => $category->activeItems->map(fn ($item) => [
            'id' => $item->id,
            'name' => $item->name,
            'is_veg' => (bool) $item->is_veg,
            'price' => (float) $item->price_per_person,
            'is_popular' => (bool) $item->is_popular,
        ])->values(),
    ])->values();
    $jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
@endphp
<x-admin-layout title="Event Request · {{ $er->referenceNumber() }}">
@push('styles')
<style>
/* Event request detail — same language as the Event requests list: dark hero, progress, next step, menu + details, side rail. */
.erq{display:flex;flex-direction:column;gap:14px;width:100%}
.erq[data-tone=new]{--tone:#3b6ea5}
.erq[data-tone=warn]{--tone:#d89a3d}.erq[data-tone=orange]{--tone:#d66e28}.erq[data-tone=ok]{--tone:var(--ef-emerald)}
.erq[data-tone=bad]{--tone:var(--ef-danger)}.erq[data-tone=muted]{--tone:#8d8a80}
.erq-back{display:inline-flex;align-items:center;gap:6px;min-height:32px;font-size:.82rem;font-weight:700;color:var(--ef-muted);text-decoration:none;align-self:flex-start}
.erq-back:hover{color:var(--ef-ink)}

/* hero */
.erq-hero{border-radius:22px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-gold) 26%,var(--ef-ink)));overflow:hidden}
.erq-hero-t{display:flex;flex-wrap:wrap;align-items:flex-start;gap:14px 24px;padding:20px 22px 16px}
.erq-who{flex:1 1 300px;min-width:0}
.erq-ref{display:flex;align-items:center;flex-wrap:wrap;gap:8px;font-size:.74rem;font-weight:800;letter-spacing:.06em;color:var(--ef-gold-hi)}
.erq-st{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;background:rgba(255,255,255,.12);color:#fff;letter-spacing:0}
.erq-st::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--tone)}
.erq-who h1{margin:6px 0 4px;font-size:1.6rem;font-weight:850;letter-spacing:-.02em;color:#fff;overflow-wrap:anywhere}
.erq-contact{display:flex;flex-wrap:wrap;gap:4px 16px;font-size:.86rem}
.erq-contact a,.erq-contact span{display:inline-flex;align-items:center;gap:6px;min-height:28px;color:rgba(255,255,255,.82);text-decoration:none;overflow-wrap:anywhere}
.erq-contact a:hover{color:#fff;text-decoration:underline}
.erq-contact .bi{color:var(--ef-gold-hi)}
.erq-money{text-align:right}
.erq-money small{display:block;font-size:.74rem;color:rgba(255,255,255,.68)}
.erq-money strong{display:block;font-size:2.1rem;font-weight:850;line-height:1.1;font-variant-numeric:tabular-nums}
.erq-facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border-top:1px solid rgba(255,255,255,.13);background:rgba(0,0,0,.14)}
.erq-facts>div{padding:12px 22px;min-width:0;border-left:1px solid rgba(255,255,255,.1)}
.erq-facts>div:first-child{border-left:0}
.erq-facts small{display:flex;align-items:center;gap:6px;font-size:.72rem;color:rgba(255,255,255,.65)}
.erq-facts strong{display:block;font-size:1.02rem;font-weight:800}
.erq-facts span{font-size:.76rem;color:rgba(255,255,255,.68)}
.erq-facts .--none{color:rgba(255,255,255,.55);font-weight:600}
@media (max-width:767.98px){
  .erq-hero{border-radius:18px}.erq-hero-t{padding:16px}.erq-who h1{font-size:1.3rem}.erq-money{text-align:left}.erq-money strong{font-size:1.7rem}
  .erq-facts{grid-template-columns:repeat(2,minmax(0,1fr))}.erq-facts>div{padding:10px 16px}.erq-facts>div:nth-child(odd){border-left:0}.erq-facts>div:nth-child(n+3){border-top:1px solid rgba(255,255,255,.1)}
}

/* cards + buttons */
.erq-card{border:1px solid var(--ef-border);border-top:3px solid var(--acc,var(--ef-gold));border-radius:14px;background:var(--ef-surface);box-shadow:0 1px 2px rgba(19,17,16,.04);min-width:0;scroll-margin-top:80px}
.erq-card-h{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:12px 16px;border-bottom:1px solid var(--ef-border)}
.erq-card-h h2{display:flex;align-items:center;gap:8px;margin:0;font-size:1rem;font-weight:800;color:var(--ef-ink)}
.erq-card-h h2 .bi{color:var(--acc,var(--ef-gold))}
.erq-card-h .--r{margin-left:auto}
.erq-card-b{padding:14px 16px}
.erq-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:8px 15px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.86rem;text-decoration:none;white-space:nowrap;cursor:pointer}
.erq-btn:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.erq-btn.--dark{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.erq-btn.--ok{background:var(--ef-emerald);border-color:var(--ef-emerald);color:#fff}
.erq-btn.--wa{background:#1b7f4b;border-color:#1b7f4b;color:#fff}
.erq-btn.--dark:hover,.erq-btn.--ok:hover,.erq-btn.--wa:hover{color:#fff;filter:brightness(1.1)}
.erq-btn.--bad{color:var(--ef-danger)}
.erq-btn.--bad:hover{border-color:var(--ef-danger);color:var(--ef-danger)}
.erq-btn.--sm{min-height:38px;padding:5px 12px;font-size:.8rem}
.erq-btn:focus-visible,.erq-f:focus-visible,.erq-row:focus-visible{outline:2px solid var(--ef-emerald);outline-offset:1px}

/* progress + next step */
.erq-next{--acc:var(--tone);overflow:hidden}
.erq-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));margin:0;padding:16px 16px 12px;list-style:none;border-bottom:1px solid var(--ef-border)}
.erq-steps li{position:relative;text-align:center;font-size:.82rem;font-weight:750;color:var(--ef-muted);padding:0 4px}
.erq-steps li::before{content:"";position:absolute;top:13px;right:50%;width:100%;height:2px;background:var(--ef-border)}
.erq-steps li:first-child::before{display:none}
.erq-steps li.--done::before,.erq-steps li.--now::before{background:var(--ef-emerald)}
.erq-steps i{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;width:28px;height:28px;margin:0 auto 6px;border-radius:50%;background:var(--ef-surface);border:2px solid var(--ef-border);font-style:normal;font-size:.8rem;font-weight:800}
.erq-steps .--done i{background:var(--ef-emerald);border-color:var(--ef-emerald);color:#fff}
.erq-steps .--now i{border-color:var(--tone);color:var(--ef-ink);box-shadow:0 0 0 4px color-mix(in srgb,var(--tone) 20%,transparent)}
.erq-steps .--now,.erq-steps .--done{color:var(--ef-ink)}
.erq-steps small{display:block;font-size:.72rem;font-weight:500;color:var(--ef-muted)}
.erq-do{display:flex;flex-wrap:wrap;align-items:center;gap:12px 16px;padding:14px 16px;background:color-mix(in srgb,var(--tone) 7%,transparent)}
.erq-do-i{flex:0 0 auto;width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;background:color-mix(in srgb,var(--tone) 16%,var(--ef-surface));color:color-mix(in srgb,var(--tone) 75%,#000)}
.erq-do-b{flex:1 1 260px;min-width:0}
.erq-do-b strong{display:block;font-size:1rem;font-weight:800;color:var(--ef-ink)}
.erq-do-b p{margin:1px 0 0;font-size:.84rem;color:var(--ef-muted)}
.erq-do-b blockquote{margin:8px 0 0;padding:8px 12px;border-left:3px solid var(--tone);border-radius:0 8px 8px 0;background:var(--ef-surface);font-size:.86rem;color:var(--ef-ink);overflow-wrap:anywhere}
.erq-do-b .--warn{color:#9a6413;font-weight:700}
.erq-do-a{display:flex;flex-wrap:wrap;gap:8px}
@media (max-width:575.98px){.erq-steps{padding:14px 6px 10px}.erq-steps li{font-size:.72rem}.erq-steps small{font-size:.66rem}.erq-do-a{width:100%}.erq-do-a>*{flex:1 1 auto}.erq-do-a form .erq-btn{width:100%}}

/* layout */
.erq-body{display:grid;grid-template-columns:minmax(0,1fr);gap:14px;align-items:start}
.erq-main{display:flex;flex-direction:column;gap:14px;min-width:0}
.erq-side{display:flex;flex-direction:column;gap:14px;min-width:0}
@media (min-width:1200px){
  .erq-body{grid-template-columns:minmax(0,1fr) 340px}
  .erq-side{position:sticky;top:76px;max-height:calc(100vh - 88px);overflow-y:auto;scrollbar-width:thin}
}
@media (min-width:1900px){.erq-body{grid-template-columns:minmax(0,1fr) 380px}}

/* menu */
.erq-seg{display:inline-flex;padding:3px;border-radius:10px;background:var(--ef-bg-subtle);border:1px solid var(--ef-border)}
.erq-seg button{min-height:34px;padding:0 14px;border:0;border-radius:8px;background:none;color:var(--ef-muted);font-weight:700;font-size:.82rem;cursor:pointer}
.erq-seg button.active{background:var(--ef-ink);color:#fff}
.erq-tools{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px 16px;border-bottom:1px solid var(--ef-border)}
.erq-tools input{flex:1 1 200px;min-width:0;min-height:40px;padding:6px 12px;border-radius:10px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-size:16px}
.erq-fs{display:flex;gap:6px;flex-wrap:wrap}
.erq-f{min-height:36px;padding:0 12px;border-radius:999px;border:1px solid var(--ef-border);background:var(--ef-surface);color:var(--ef-ink);font-weight:700;font-size:.78rem;cursor:pointer}
.erq-f:hover{border-color:var(--ef-gold)}
.erq-f.active{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}
.erq-chg{display:flex;flex-wrap:wrap;gap:6px 16px;padding:8px 16px;font-size:.8rem;font-weight:700;background:rgba(59,110,165,.07);border-bottom:1px solid var(--ef-border);color:var(--ef-ink)}
.erq-chg[hidden],.erq-tools[hidden]{display:none}
.erq-chg .--a{color:#2c5784}.erq-chg .--d{color:var(--ef-danger)}
.erq-cats{padding:14px 16px;columns:290px;column-gap:14px}
.erq-cat{break-inside:avoid;margin-bottom:14px;border:1px solid var(--ef-border);border-radius:12px;overflow:hidden}
.erq-cat-h{display:flex;align-items:center;width:100%;gap:8px;min-height:40px;padding:6px 12px;border:0;background:var(--ef-bg-subtle);color:var(--ef-ink);font-weight:800;font-size:.84rem;text-align:left;cursor:pointer}
.erq-cat-h small{margin-left:auto;font-weight:700;font-size:.72rem;color:var(--ef-muted)}
.erq-cat-h .bi{font-size:.7rem;color:var(--ef-muted);transition:transform .15s}
.erq-cat.collapsed .erq-cat-h .bi{transform:rotate(-90deg)}
.erq-cat.collapsed .erq-cat-b{display:none}
.erq-row{display:flex;align-items:center;gap:9px;min-height:44px;padding:7px 12px;border-top:1px solid var(--ef-border);cursor:pointer;font-size:.87rem;color:var(--ef-ink)}
.erq-row:hover{background:var(--ef-bg-subtle)}
.erq-row:focus-visible{outline-offset:-2px}
.erq-tick{flex:0 0 auto;width:20px;height:20px;border-radius:6px;border:2px solid var(--ef-border-strong,#c8c4bb);display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:900;line-height:1;color:#fff}
.erq-n{flex:1;min-width:0;overflow-wrap:anywhere;line-height:1.25}
.erq-n small{display:block;font-size:.7rem;font-weight:700}
.erq-p{flex:0 0 auto;font-weight:700;font-variant-numeric:tabular-nums;color:var(--ef-muted)}
.erq-row.client .erq-tick{background:var(--ef-emerald);border-color:var(--ef-emerald)}
.erq-row.client .erq-n,.erq-row.added .erq-n{font-weight:700}
.erq-row.added{background:rgba(59,110,165,.07)}
.erq-row.added .erq-tick{background:#2c5784;border-color:#2c5784}.erq-row.added small{color:#2c5784}
.erq-row.removed{background:rgba(192,57,43,.05)}
.erq-row.removed .erq-tick{border-color:var(--ef-danger);color:var(--ef-danger)}
.erq-row.removed .erq-n span{text-decoration:line-through;color:var(--ef-muted)}.erq-row.removed small{color:var(--ef-danger)}
.erq-veg{flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;width:14px;height:14px;border:1.5px solid #1b7f4b;border-radius:3px}
.erq-veg::before{content:"";width:6px;height:6px;border-radius:50%;background:#1b7f4b}
.erq-veg.--non{border-color:#a5342a}.erq-veg.--non::before{background:#a5342a}
.erq-empty{column-span:all;text-align:center;padding:26px 12px;color:var(--ef-muted);font-size:.9rem}
.erq-empty .bi{display:block;font-size:2rem;color:var(--ef-gold);margin-bottom:4px}
.erq-empty strong{display:block;color:var(--ef-ink);font-size:1rem}
.erq-empty .erq-btn{margin-top:12px}.erq-empty .erq-btn .bi{display:inline;font-size:1rem;margin:0;color:inherit}

/* details form */
.erq-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 14px}
@media (min-width:768px){.erq-fields{grid-template-columns:repeat(4,minmax(0,1fr))}}
.erq-fields .--w2{grid-column:span 2}.erq-fields .--all{grid-column:1/-1}
.erq-fields label{display:block;margin-bottom:4px;font-size:.76rem;font-weight:700;color:var(--ef-muted)}
.erq-fields label em{color:var(--ef-danger);font-style:normal}
.erq-fields input,.erq-fields select,.erq-fields textarea{width:100%;min-width:0;min-height:44px;padding:8px 12px;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-surface);color:var(--ef-ink);font-size:16px}
.erq-fields :is(input,select,textarea):focus{outline:none;border-color:var(--ef-gold);box-shadow:0 0 0 3px var(--ef-gold-soft)}
.erq-fields .--err{border-color:var(--ef-danger)}
.erq-fields .erq-e{font-size:.76rem;color:var(--ef-danger);margin-top:3px}

/* save bar */
.erq-save{position:sticky;bottom:0;z-index:20;display:flex;align-items:center;gap:12px;padding:10px 16px calc(10px + env(safe-area-inset-bottom,0px));border:1px solid var(--ef-border);border-radius:14px 14px 0 0;background:var(--ef-surface);box-shadow:0 -6px 18px rgba(0,0,0,.06)}
.erq-save div{min-width:0;margin-right:auto;font-size:.8rem;color:var(--ef-muted)}
.erq-save div strong{display:block;font-size:1.1rem;font-weight:850;color:var(--ef-ink);font-variant-numeric:tabular-nums}
.erq-dirty{font-size:.78rem;font-weight:800;color:#9a6413}
.erq-dirty[hidden]{display:none}

/* rail */
.erq-kv{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:7px 0;font-size:.88rem;color:var(--ef-muted);border-top:1px solid var(--ef-border)}
.erq-kv:first-child{border-top:0;padding-top:0}
.erq-kv strong{color:var(--ef-ink);font-variant-numeric:tabular-nums}
.erq-kv span.--v{display:inline-flex;align-items:center;gap:6px}
.erq-tot{display:flex;justify-content:space-between;align-items:baseline;margin-top:8px;padding:12px 14px;border-radius:12px;background:var(--ef-ink);color:#fff;font-size:.86rem}
.erq-tot strong{font-size:1.35rem;font-weight:850;font-variant-numeric:tabular-nums}
.erq-was{margin:6px 2px 0;font-size:.78rem;color:#9a6413;font-weight:700}
.erq-was[hidden]{display:none}
.erq-dec{display:none}
@media (min-width:1200px){.erq-dec{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}.erq-dec .--ok{grid-column:1/-1}}
.erq-link{width:100%;min-height:40px;padding:6px 10px;border:1px solid var(--ef-border);border-radius:10px;background:var(--ef-bg-subtle);color:var(--ef-ink);font-family:ui-monospace,monospace;font-size:.78rem}
.erq-la{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px}
.erq-la form,.erq-la .erq-btn{width:100%}
.erq-tl{list-style:none;margin:0;padding:0}
.erq-tl li{position:relative;padding:0 0 14px 22px;font-size:.84rem}
.erq-tl li:last-child{padding-bottom:0}
.erq-tl li::before{content:"";position:absolute;left:2px;top:5px;width:10px;height:10px;border-radius:50%;background:var(--ef-gold)}
.erq-tl li:not(:last-child)::after{content:"";position:absolute;left:6px;top:18px;bottom:-2px;width:2px;background:var(--ef-border)}
.erq-tl strong{display:block;color:var(--ef-ink)}
.erq-tl small{color:var(--ef-muted)}
.erq-tl p{margin:5px 0 0;padding:7px 10px;border-radius:8px;background:var(--ef-bg-subtle);color:var(--ef-ink);overflow-wrap:anywhere}
.erq-msg{padding:10px 14px;border-radius:10px;font-size:.88rem;font-weight:650;background:rgba(15,123,95,.1);color:#0A5240}
.erq-msg.--bad{background:rgba(192,57,43,.08);color:#9B2C2C}
</style>
@endpush

<div class="erq" data-tone="{{ $tone }}">
    <a href="{{ route('admin.event-requests.index') }}" class="erq-back"><i class="bi bi-arrow-left"></i> All event requests</a>

    @if(session('status'))<div class="erq-msg" role="status"><i class="bi bi-check-circle"></i> {{ session('status') }}</div>@endif
    @if($errors->any())<div class="erq-msg --bad" role="alert"><i class="bi bi-exclamation-circle"></i> Not saved. {{ $errors->first() }}</div>@endif

    <header class="erq-hero">
        <div class="erq-hero-t">
            <div class="erq-who">
                <div class="erq-ref">{{ $er->referenceNumber() }} <span class="erq-st">{{ $er->statusLabel() }}</span></div>
                <h1>{{ $er->event_name ?: $er->client_name ?: 'Untitled request' }}</h1>
                <div class="erq-contact">
                    @if($er->event_name && $er->client_name)<span><i class="bi bi-person"></i>{{ $er->client_name }}</span>@endif
                    @if($er->client_mobile)<a href="tel:{{ $mobile }}"><i class="bi bi-telephone"></i>{{ $er->client_mobile }}</a>@endif
                    @if($er->client_email)<a href="mailto:{{ $er->client_email }}"><i class="bi bi-envelope"></i>{{ $er->client_email }}</a>@endif
                </div>
            </div>
            @if($er->estimated_total > 0)
                <div class="erq-money"><small>Estimated total</small><strong>₹{{ number_format($er->estimated_total, 0) }}</strong><small>₹{{ number_format($er->per_person_cost, 0) }} per person</small></div>
            @endif
        </div>
        <div class="erq-facts">
            <div><small><i class="bi bi-calendar-event"></i> Event date</small>
                <strong class="{{ $er->event_date ? '' : '--none' }}">{{ $er->event_date?->format('D, d M Y') ?? 'Not set yet' }}</strong>@if($er->event_date)<span>{{ $when }}</span>@endif</div>
            <div><small><i class="bi bi-people"></i> Guests</small><strong class="{{ $er->guest_count ? '' : '--none' }}">{{ $er->guest_count ? number_format($er->guest_count) : 'Not set yet' }}</strong></div>
            <div><small><i class="bi bi-clock"></i> Meal</small><strong class="{{ $er->meal_type ? '' : '--none' }}">{{ $er->mealTypeLabel() ?: 'Not set yet' }}</strong></div>
            <div><small><i class="bi bi-egg-fried"></i> Menu</small><strong class="{{ $er->menu_type ? '' : '--none' }}">{{ $er->menu_type === 'both' ? 'Veg & non-veg' : ($er->menuTypeLabel() ?: 'Not set yet') }}</strong><span>{{ $er->items->count() }} {{ Str::plural('dish', $er->items->count()) }} chosen</span></div>
        </div>
    </header>

    <section class="erq-card erq-next" aria-label="Progress and next step">
        <ol class="erq-steps">
            @foreach($steps as $n => [$label, $note])
                <li class="{{ $n < $at ? '--done' : ($n === $at ? '--now' : '') }}" @if($n === $at) aria-current="step" @endif><i>{{ $n < $at ? '✓' : $n + 1 }}</i>{{ $label }}@if($note)<small>{{ $note }}</small>@endif</li>
            @endforeach
        </ol>
        <div class="erq-do" id="decisionSection">
            <span class="erq-do-i"><i class="bi {{ $nextIcon }}"></i></span>
            <div class="erq-do-b">
                <strong>{{ $nextTitle }}</strong>
                @if($nextText)<p>{{ $nextText }}</p>@endif
                @if($canDecide && $isPast)<p class="--warn"><i class="bi bi-exclamation-triangle"></i> The event date has already passed. Check it before approving.</p>@endif
                @if($er->admin_comment && in_array($er->status, ['need_changes', 'rejected'], true))<blockquote>{{ $er->admin_comment }}</blockquote>@endif
            </div>
            <div class="erq-do-a">
                @if($canDecide)
                    <button type="button" class="erq-btn --ok" data-ask="approveForm" data-ask-title="Approve this request?" data-ask-text="It will be added to the booking calendar." data-ask-ok="Approve"><i class="bi bi-check-lg"></i> Approve</button>
                    <button type="button" class="erq-btn" data-bs-toggle="modal" data-bs-target="#needChangesModal"><i class="bi bi-pencil-square"></i> Ask for changes</button>
                    <button type="button" class="erq-btn --bad" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-lg"></i> Reject</button>
                @elseif($withCustomer && $publicUrl)
                    <a class="erq-btn --wa" href="{{ $waHref }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Send on WhatsApp</a>
                    <button type="button" class="erq-btn" data-copy="{{ $publicUrl }}"><i class="bi bi-copy"></i> <span>Copy link</span></button>
                @elseif($withCustomer)
                    <button type="submit" form="regenForm" class="erq-btn --dark"><i class="bi bi-link-45deg"></i> Create new link</button>
                @elseif($er->hallBooking)
                    <a class="erq-btn --dark" href="{{ route('hall.bookings.show', $er->hallBooking) }}"><i class="bi bi-calendar-check"></i> View booking</a>
                @endif
            </div>
        </div>
    </section>

    {{-- The menu is drawn in the browser so switching views and filters never reloads the page. --}}
    <script type="application/json" id="erqMenuData">{!! json_encode($menuData, $jsonFlags) !!}</script>
    <script type="application/json" id="erqSelectedIds">{!! json_encode(array_values($selectedItemIds), $jsonFlags) !!}</script>
    <script type="application/json" id="erqBaselineIds">{!! json_encode(array_values($clientBaselineItemIds), $jsonFlags) !!}</script>

    <div class="erq-body">
        <form class="erq-main" method="POST" action="{{ route('admin.event-requests.update', $er) }}" id="adminEditForm">
            @csrf
            @method('PUT')
            <div id="selectedInputsContainer" hidden></div>

            <section class="erq-card" id="menuReviewSection">
                <div class="erq-card-h">
                    <h2><i class="bi bi-journal-text"></i> Menu</h2>
                    <div class="erq-seg --r" role="group" aria-label="Show" id="viewModeToggle">
                        <button type="button" class="active" data-mode="selected" aria-pressed="true">Chosen (<span id="chosenCount">0</span>)</button>
                        <button type="button" data-mode="all" aria-pressed="false">Full menu</button>
                    </div>
                </div>
                <div class="erq-tools" id="menuTools">
                    <input type="search" id="dishSearch" placeholder="Search dish" aria-label="Search dish" autocomplete="off">
                    <div class="erq-fs" id="quickFilters" role="group" aria-label="Filter dishes">
                        <button type="button" class="erq-f active" data-qf="">All</button>
                        <button type="button" class="erq-f" data-qf="veg">Veg</button>
                        <button type="button" class="erq-f" data-qf="non_veg">Non-veg</button>
                        <button type="button" class="erq-f" data-qf="popular">Popular</button>
                        <button type="button" class="erq-f" data-qf="added">Added by us</button>
                        <button type="button" class="erq-f" data-qf="removed">Removed</button>
                    </div>
                </div>
                <div class="erq-chg" id="changesMadeBar" hidden>
                    <span>Compared with what the customer chose:</span>
                    <span class="--a"><span id="changesAdded">0</span> added</span>
                    <span class="--d"><span id="changesRemoved">0</span> removed</span>
                </div>
                <div class="erq-cats" id="menuCategoriesList"></div>
            </section>

            <section class="erq-card" id="eventDetailsSection" style="--acc:#2c5784">
                <div class="erq-card-h"><h2><i class="bi bi-card-text"></i> Event details</h2></div>
                <div class="erq-card-b erq-fields">
                    @php $f = fn ($n) => $errors->has($n) ? '--err' : ''; @endphp
                    <div class="--w2"><label for="f_name">Customer name <em>*</em></label>
                        <input id="f_name" name="client_name" class="{{ $f('client_name') }}" value="{{ old('client_name', $er->client_name) }}" maxlength="150" required>
                        @error('client_name')<div class="erq-e">{{ $message }}</div>@enderror</div>
                    <div class="--w2"><label for="f_event">Event name</label>
                        <input id="f_event" name="event_name" class="{{ $f('event_name') }}" value="{{ old('event_name', $er->event_name) }}" maxlength="150" placeholder="e.g. Ravi & Meena wedding">
                        @error('event_name')<div class="erq-e">{{ $message }}</div>@enderror</div>
                    <div class="--w2"><label for="f_mobile">Mobile number <em>*</em></label>
                        <input id="f_mobile" name="client_mobile" inputmode="numeric" class="{{ $f('client_mobile') }}" value="{{ old('client_mobile', $er->client_mobile) }}" required>
                        @error('client_mobile')<div class="erq-e">{{ $message }}</div>@enderror</div>
                    <div class="--w2"><label for="f_email">Email</label>
                        <input id="f_email" type="email" name="client_email" class="{{ $f('client_email') }}" value="{{ old('client_email', $er->client_email) }}" maxlength="150">
                        @error('client_email')<div class="erq-e">{{ $message }}</div>@enderror</div>
                    <div><label for="f_date">Event date <em>*</em></label>
                        <input id="f_date" type="date" name="event_date" class="{{ $f('event_date') }}" value="{{ old('event_date', $er->event_date?->toDateString()) }}" required>
                        @error('event_date')<div class="erq-e">{{ $message }}</div>@enderror</div>
                    <div><label for="guestCountInput">Guests <em>*</em></label>
                        <input id="guestCountInput" type="number" min="1" max="20000" name="guest_count" class="{{ $f('guest_count') }}" value="{{ old('guest_count', $er->guest_count) }}" required>
                        @error('guest_count')<div class="erq-e">{{ $message }}</div>@enderror</div>
                    <div><label for="f_meal">Meal <em>*</em></label>
                        <select id="f_meal" name="meal_type" class="{{ $f('meal_type') }}" required>
                            @foreach(\App\Models\EventRequest::mealTypes() as $value => $label)<option value="{{ $value }}" @selected(old('meal_type', $er->meal_type) === $value)>{{ $label }}</option>@endforeach
                        </select></div>
                    <div><label for="f_menu">Menu type <em>*</em></label>
                        <select id="f_menu" name="menu_type" class="{{ $f('menu_type') }}" required>
                            @foreach(\App\Models\EventRequest::menuTypes() as $value => $label)<option value="{{ $value }}" @selected(old('menu_type', $er->menu_type) === $value)>{{ $label }}</option>@endforeach
                        </select></div>
                    <div class="--all"><label for="f_note">Special instructions</label>
                        <textarea id="f_note" name="special_instructions" rows="3" maxlength="2000">{{ old('special_instructions', $er->special_instructions) }}</textarea></div>
                </div>
            </section>

            <div class="erq-save">
                <div><strong id="stickyTotal">₹0</strong><span id="stickyGuestCount">0</span> guests × <span id="adminPerPerson">₹0</span></div>
                <span class="erq-dirty" id="dirtyNote" hidden>Not saved yet</span>
                <button type="submit" class="erq-btn --dark">Save changes</button>
            </div>
        </form>

        <aside class="erq-side" aria-label="Summary">
            <section class="erq-card" style="--acc:var(--ef-emerald)">
                <div class="erq-card-h"><h2><i class="bi bi-receipt"></i> Price</h2></div>
                <div class="erq-card-b">
                    <div class="erq-kv"><span>Dishes</span><strong id="sideCount">0</strong></div>
                    <div class="erq-kv"><span class="--v"><i class="erq-veg"></i> Veg</span><strong id="sideVeg">0</strong></div>
                    <div class="erq-kv"><span class="--v"><i class="erq-veg --non"></i> Non-veg</span><strong id="sideNonVeg">0</strong></div>
                    <div class="erq-kv"><span>Per person</span><strong id="sidePerPerson">₹0</strong></div>
                    <div class="erq-kv"><span>Guests</span><strong id="sideGuests">0</strong></div>
                    <div class="erq-tot"><span>Estimated total</span><strong id="sideTotal">₹0</strong></div>
                    <p class="erq-was" id="savedTotal" data-saved="{{ (float) $er->estimated_total }}" hidden>Saved total: ₹{{ number_format($er->estimated_total, 0) }}</p>
                    @if($canDecide)
                        <div class="erq-dec">
                            <button type="button" class="erq-btn --ok" data-ask="approveForm" data-ask-title="Approve this request?" data-ask-text="It will be added to the booking calendar." data-ask-ok="Approve"><i class="bi bi-check-lg"></i> Approve</button>
                            <button type="button" class="erq-btn --sm" data-bs-toggle="modal" data-bs-target="#needChangesModal">Ask for changes</button>
                            <button type="button" class="erq-btn --sm --bad" data-bs-toggle="modal" data-bs-target="#rejectModal">Reject</button>
                        </div>
                    @endif
                </div>
            </section>

            <section class="erq-card">
                <div class="erq-card-h"><h2><i class="bi bi-link-45deg"></i> Customer link</h2></div>
                <div class="erq-card-b">
                    @if($publicUrl)
                        <input type="text" class="erq-link" readonly value="{{ $publicUrl }}" aria-label="Customer link" onfocus="this.select()">
                        <div class="erq-la">
                            <button type="button" class="erq-btn --sm" data-copy="{{ $publicUrl }}"><i class="bi bi-copy"></i> <span>Copy</span></button>
                            <a class="erq-btn --sm" href="{{ $waHref }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                            <button type="button" class="erq-btn --sm" data-ask="regenForm" data-ask-title="Make a new link?" data-ask-text="The old link will stop working. Send the new one to the customer." data-ask-ok="Make new link">New link</button>
                            <button type="button" class="erq-btn --sm --bad" data-ask="offForm" data-ask-title="Turn off this link?" data-ask-text="The customer will not be able to open it." data-ask-ok="Turn off">Turn off</button>
                        </div>
                    @else
                        <p style="margin:0 0 10px;font-size:.86rem;color:var(--ef-muted)">The link is off. The customer cannot open this request.</p>
                        <button type="submit" form="regenForm" class="erq-btn --sm">Create new link</button>
                    @endif
                </div>
            </section>

            <section class="erq-card" style="--acc:#2c5784">
                <div class="erq-card-h"><h2><i class="bi bi-clock-history"></i> History</h2></div>
                <div class="erq-card-b">
                    <ol class="erq-tl">
                        @forelse($er->revisions->reverse() as $rev)
                            <li><strong>{{ \App\Models\EventRequestRevision::labels()[$rev->action] ?? $rev->action }}</strong>
                                <small>{{ $rev->actor_name ?? ucfirst($rev->actor_type) }} · {{ $ist($rev->created_at) }}</small>
                                @if($rev->comment)<p>{{ $rev->comment }}</p>@endif</li>
                        @empty
                            <li>No updates yet.</li>
                        @endforelse
                    </ol>
                </div>
            </section>
        </aside>
    </div>
</div>

<form method="POST" action="{{ route('admin.event-requests.regenerate-link', $er) }}" id="regenForm" hidden>@csrf</form>
@if($token)<form method="POST" action="{{ route('admin.event-requests.deactivate-link', $er) }}" id="offForm" hidden>@csrf</form>@endif

@if($canDecide)
<form method="POST" action="{{ route('admin.event-requests.approve', $er) }}" id="approveForm" hidden>@csrf</form>

<div class="modal fade" id="needChangesModal" tabindex="-1" aria-labelledby="ncTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.event-requests.need-changes', $er) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="ncTitle">Ask the customer for changes</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <label class="form-label small fw-bold" for="ncComment">What should they change?</label>
                <textarea class="form-control" id="ncComment" name="comment" rows="4" placeholder="e.g. Paneer Tikka is not available, please choose another starter." required></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="erq-btn" data-bs-dismiss="modal">Cancel</button><button class="erq-btn --dark">Send back</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rjTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.event-requests.reject', $er) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="rjTitle">Reject this request</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <label class="form-label small fw-bold" for="rjComment">Reason</label>
                <textarea class="form-control" id="rjComment" name="comment" rows="4" required></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="erq-btn" data-bs-dismiss="modal">Cancel</button><button class="erq-btn --bad">Reject</button></div>
        </form>
    </div>
</div>
@endif

{{-- one confirm box for approve / new link / turn off --}}
<div class="modal fade" id="askModal" tabindex="-1" aria-labelledby="askTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="askTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p class="mb-0" id="askText"></p>
                <p class="erq-msg --bad mt-3 mb-0" id="askDirty" hidden>You have changes that are not saved. They will be lost. Cancel and press “Save changes” first to keep them.</p>
            </div>
            <div class="modal-footer"><button type="button" class="erq-btn" data-bs-dismiss="modal">Cancel</button><button type="submit" class="erq-btn --dark" id="askOk"></button></div>
        </div>
    </div>
</div>

{{-- shown before saving when the menu was changed --}}
<div class="modal fade" id="confirmSaveModal" tabindex="-1" aria-labelledby="csTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="csTitle">Save the new menu?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="erq-kv"><span>Customer chose</span><strong id="confirmBaselineCount"></strong></div>
                <div class="erq-kv"><span>Added by us</span><strong id="confirmAdded"></strong></div>
                <div class="erq-kv"><span>Removed</span><strong id="confirmRemoved"></strong></div>
                <div class="erq-kv"><span>Final menu</span><strong id="confirmFinalCount"></strong></div>
                <div class="erq-tot"><span>New price per person</span><strong id="confirmNewTotal"></strong></div>
            </div>
            <div class="modal-footer"><button type="button" class="erq-btn" data-bs-dismiss="modal">Cancel</button><button type="button" class="erq-btn --dark" id="confirmSaveBtn">Save changes</button></div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const $ = id => document.getElementById(id);
    const read = id => JSON.parse($(id).textContent || '[]');
    const menuData = read('erqMenuData');
    const initial = new Set(read('erqSelectedIds').map(Number));
    const baseline = new Set(read('erqBaselineIds').map(Number));
    const current = new Set(initial);
    const index = new Map();
    menuData.forEach(cat => cat.items.forEach(item => index.set(item.id, item)));

    let viewMode = 'selected', quickFilter = '', search = '', detailsDirty = false;
    const collapsed = new Set();
    const rupee = v => '₹' + Math.round(v).toLocaleString('en-IN');
    const dishes = n => n + (n === 1 ? ' dish' : ' dishes');
    const form = $('adminEditForm');

    const statusOf = id => current.has(id) ? (baseline.has(id) ? 'client' : 'added') : (baseline.has(id) ? 'removed' : 'unselected');
    const menuDirty = () => current.size !== initial.size || [...current].some(id => !initial.has(id));
    const isDirty = () => detailsDirty || menuDirty();
    const perPerson = () => [...current].reduce((s, id) => s + (index.get(id)?.price || 0), 0);
    const added = () => [...current].filter(id => !baseline.has(id)).length;
    const removed = () => [...baseline].filter(id => !current.has(id)).length;

    function visible(item) {
        const s = statusOf(item.id);
        if (viewMode === 'selected' && s === 'unselected') return false;
        if (search && !item.name.toLowerCase().includes(search)) return false;
        return { added: s === 'added', removed: s === 'removed', veg: item.is_veg, non_veg: !item.is_veg, popular: item.is_popular }[quickFilter] ?? true;
    }

    function toggle(id) {
        current.has(id) ? current.delete(id) : current.add(id);
        render();
        document.querySelector(`.erq-row[data-item-id="${id}"]`)?.focus({ preventScroll: true });
    }

    function buildRow(item) {
        const s = statusOf(item.id);
        const row = document.createElement('div');
        row.className = 'erq-row ' + s;
        row.dataset.itemId = item.id;
        row.tabIndex = 0;
        row.setAttribute('role', 'checkbox');
        row.setAttribute('aria-checked', current.has(item.id) ? 'true' : 'false');
        row.innerHTML = `<span class="erq-tick" aria-hidden="true">${{ client: '✓', added: '+', removed: '−', unselected: '' }[s]}</span>
            <span class="erq-veg ${item.is_veg ? '' : '--non'}" title="${item.is_veg ? 'Veg' : 'Non-veg'}"></span>
            <span class="erq-n"><span></span>${{ added: '<small>Added by us</small>', removed: '<small>Removed</small>' }[s] || ''}</span>
            <span class="erq-p">₹${Math.round(item.price)}</span>`;
        row.querySelector('.erq-n span').textContent = item.name;
        row.addEventListener('click', () => toggle(item.id));
        row.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(item.id); } });
        return row;
    }

    function renderMenu() {
        const box = $('menuCategoriesList');
        box.innerHTML = '';
        menuData.forEach(cat => {
            const items = cat.items.filter(visible);
            if (!items.length) return;
            const block = document.createElement('div');
            block.className = 'erq-cat' + (collapsed.has(cat.id) ? ' collapsed' : '');
            const head = document.createElement('button');
            head.type = 'button'; head.className = 'erq-cat-h';
            head.setAttribute('aria-expanded', String(!collapsed.has(cat.id)));
            head.innerHTML = '<i class="bi bi-chevron-down"></i><span></span><small></small>';
            head.querySelector('span').textContent = cat.name;
            head.querySelector('small').textContent = cat.items.filter(i => current.has(i.id)).length + ' of ' + cat.items.length + ' chosen';
            head.addEventListener('click', () => {
                collapsed.has(cat.id) ? collapsed.delete(cat.id) : collapsed.add(cat.id);
                block.classList.toggle('collapsed');
                head.setAttribute('aria-expanded', String(!collapsed.has(cat.id)));
            });
            const body = document.createElement('div');
            body.className = 'erq-cat-b';
            items.forEach(i => body.appendChild(buildRow(i)));
            block.append(head, body);
            box.appendChild(block);
        });
        const nothingChosen = viewMode === 'selected' && !current.size && !baseline.size;
        $('menuTools').hidden = nothingChosen;
        if (!box.children.length) {
            box.innerHTML = nothingChosen
                ? '<div class="erq-empty"><i class="bi bi-basket"></i><strong>No dishes chosen yet</strong>The customer chooses them from the link, or you can choose for them.<br><button type="button" class="erq-btn --sm" data-open-menu><i class="bi bi-plus-lg"></i> Choose dishes</button></div>'
                : '<div class="erq-empty"><i class="bi bi-search"></i><strong>No dishes match</strong>Try another word or filter.</div>';
        }
    }

    function renderTotals() {
        const guests = Number($('guestCountInput').value || 0), pp = perPerson(), total = pp * guests;
        const veg = [...current].filter(id => index.get(id)?.is_veg).length;
        $('chosenCount').textContent = $('sideCount').textContent = current.size;
        $('sideVeg').textContent = veg;
        $('sideNonVeg').textContent = current.size - veg;
        $('sideGuests').textContent = $('stickyGuestCount').textContent = guests.toLocaleString('en-IN');
        $('sidePerPerson').textContent = $('adminPerPerson').textContent = rupee(pp);
        $('sideTotal').textContent = $('stickyTotal').textContent = rupee(total);
        const saved = Number($('savedTotal').dataset.saved);
        $('savedTotal').hidden = !saved || Math.round(saved) === Math.round(total);
        $('dirtyNote').hidden = !isDirty();
        $('dirtyNote').textContent = menuDirty() && !current.size ? 'Choose at least one dish' : 'Not saved yet';
        $('changesMadeBar').hidden = !(added() || removed());
        $('changesAdded').textContent = added();
        $('changesRemoved').textContent = removed();
    }

    function render() {
        $('selectedInputsContainer').replaceChildren(...[...current].map(id => Object.assign(document.createElement('input'), { type: 'hidden', name: 'menu_item_ids[]', value: id })));
        renderMenu();
        renderTotals();
    }

    function setMode(mode) {
        viewMode = mode;
        $('viewModeToggle').querySelectorAll('button').forEach(b => { const on = b.dataset.mode === mode; b.classList.toggle('active', on); b.setAttribute('aria-pressed', String(on)); });
        renderMenu();
    }
    $('viewModeToggle').addEventListener('click', e => { const b = e.target.closest('button'); if (b) setMode(b.dataset.mode); });
    $('menuCategoriesList').addEventListener('click', e => { if (e.target.closest('[data-open-menu]')) setMode('all'); });
    $('quickFilters').addEventListener('click', e => {
        const b = e.target.closest('button'); if (!b) return;
        quickFilter = b.dataset.qf;
        $('quickFilters').querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
        renderMenu();
    });
    $('dishSearch').addEventListener('input', e => { search = e.target.value.trim().toLowerCase(); renderMenu(); });
    $('dishSearch').addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
    $('eventDetailsSection').addEventListener('input', () => { detailsDirty = true; renderTotals(); });

    document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
        const label = b.querySelector('span'), was = label.textContent;
        try { await navigator.clipboard.writeText(b.dataset.copy); label.textContent = 'Copied'; }
        catch (_) { label.textContent = 'Could not copy'; }
        setTimeout(() => { label.textContent = was; }, 1800);
    }));

    document.querySelectorAll('[data-ask]').forEach(b => b.addEventListener('click', () => {
        $('askTitle').textContent = b.dataset.askTitle;
        $('askText').textContent = b.dataset.askText;
        $('askOk').textContent = b.dataset.askOk;
        $('askOk').setAttribute('form', b.dataset.ask);
        $('askDirty').hidden = !isDirty();
        bootstrap.Modal.getOrCreateInstance($('askModal')).show();
    }));

    // Ask before saving, only when the menu was changed on this visit.
    let confirmedSave = false;
    form.addEventListener('submit', e => {
        if (confirmedSave || !menuDirty()) return;
        // stopPropagation too: the layout's double-submit guard listens on `document` and would disable the button.
        e.preventDefault();
        e.stopPropagation();
        if (!current.size) { setMode('all'); $('menuReviewSection').scrollIntoView({ block: 'start' }); return; }   // an empty menu is not saved by the server
        $('confirmBaselineCount').textContent = dishes(baseline.size);
        $('confirmFinalCount').textContent = dishes(current.size);
        $('confirmAdded').textContent = added();
        $('confirmRemoved').textContent = removed();
        $('confirmNewTotal').textContent = rupee(perPerson());
        bootstrap.Modal.getOrCreateInstance($('confirmSaveModal')).show();
    });
    $('confirmSaveBtn').addEventListener('click', () => {
        confirmedSave = true;
        bootstrap.Modal.getInstance($('confirmSaveModal'))?.hide();
        form.submit();
    });

    render();
})();
</script>
@endpush
</x-admin-layout>
