<x-admin-layout title="Category Report">
@php
    $tz = 'Asia/Kolkata';
    $today = now($tz)->toDateString();
    $chips = [
        'All time' => ['', ''],
        'This month' => [now($tz)->startOfMonth()->toDateString(), $today],
        'Last month' => [now($tz)->subMonthNoOverflow()->startOfMonth()->toDateString(), now($tz)->subMonthNoOverflow()->endOfMonth()->toDateString()],
        'This year' => [now($tz)->startOfYear()->toDateString(), $today],
    ];
    $requests = (int) $data->sum('total_count');
    $top = $data->first();
    $max = max(1, (float) $data->max('total_amount'));
    $label = $from || $to ? ($from ? \Carbon\Carbon::parse($from)->format('d M Y') : 'Start').' – '.($to ? \Carbon\Carbon::parse($to)->format('d M Y') : 'today') : 'All time';
@endphp
@push('styles')
<style>
/* Category report — banner + period chips, summary, ranked bars. --ef tokens only. */
.cr{display:flex;flex-direction:column;gap:14px;max-width:1100px}
.cr-hero{display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding:18px 20px;border-radius:16px;color:#fff;background:linear-gradient(135deg,var(--ef-ink),color-mix(in srgb,var(--ef-emerald) 38%,var(--ef-ink)))}
.cr-hero h1{margin:0;font-size:1.3rem;font-weight:800;color:#fff}
.cr-hero p{margin:2px 0 0;font-size:.84rem;color:rgba(255,255,255,.72)}
.cr-hero a.--back{color:var(--ef-gold-hi);font-size:.8rem;font-weight:800;text-decoration:none}
.cr-per{margin-left:auto;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.cr-per a{padding:7px 13px;border-radius:999px;font-size:.8rem;font-weight:750;text-decoration:none;color:rgba(255,255,255,.85);border:1px solid rgba(255,255,255,.2)}
.cr-per a.--on{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}
.cr-per form{display:flex;gap:4px}
.cr-per input{min-height:34px;border-radius:9px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#fff;padding:2px 8px;font-size:.8rem;color-scheme:dark}
.cr-per button{min-height:34px;padding:0 12px;border-radius:9px;border:0;background:rgba(255,255,255,.16);color:#fff;font-weight:750;font-size:.8rem}
@media (max-width:767.98px){.cr-hero{padding:14px}.cr-per{margin-left:0}}
.cr-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1px;border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-border);overflow:hidden}
.cr-k{background:var(--ef-surface);padding:13px 15px;display:flex;flex-direction:column;gap:2px;min-width:0}
.cr-k small{font-size:.68rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ef-muted)}
.cr-k strong{font-size:1.35rem;font-weight:800;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cr-k span{font-size:.74rem;color:var(--ef-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
@media (max-width:639.98px){.cr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.cr-k strong{font-size:1.15rem}}
.cr-list{border:1px solid var(--ef-border);border-radius:14px;background:var(--ef-surface);box-shadow:var(--ef-shadow);overflow:hidden}
.cr-row{display:grid;grid-template-columns:34px minmax(0,1fr) 90px 130px;gap:6px 14px;align-items:center;padding:12px 16px;border-top:1px solid var(--ef-border)}
.cr-row:first-child{border-top:0}
.cr-n{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:800;background:var(--ef-bg-subtle);color:var(--ef-muted)}
.cr-row:nth-child(1) .cr-n{background:color-mix(in srgb,var(--ef-gold) 22%,transparent);color:color-mix(in srgb,var(--ef-gold) 70%,#000)}
.cr-name b{display:block;font-size:.92rem;font-weight:800}
.cr-bar{display:flex;align-items:center;gap:8px;margin-top:5px}
.cr-bar span{flex:1;height:7px;border-radius:4px;background:var(--ef-bg-subtle);overflow:hidden}
.cr-bar i{display:block;height:100%;border-radius:4px;background:var(--ef-gold)}
.cr-bar em{font-style:normal;font-size:.74rem;font-weight:800;color:var(--ef-ink-2);min-width:40px;text-align:right}
.cr-c{text-align:right;font-size:.82rem;color:var(--ef-muted)}
.cr-c b{display:block;font-size:.95rem;color:var(--ef-ink);font-variant-numeric:tabular-nums}
.cr-foot{display:grid;grid-template-columns:34px minmax(0,1fr) 90px 130px;gap:14px;padding:12px 16px;border-top:2px solid var(--ef-border);background:var(--ef-bg-subtle);font-weight:800;font-size:.88rem}
@media (max-width:639.98px){.cr-row,.cr-foot{grid-template-columns:28px minmax(0,1fr) auto}.cr-row .cr-c.--req{display:none}.cr-foot .--req{display:none}}
.cr-empty{padding:40px 16px;text-align:center;color:var(--ef-muted)}
.cr-empty .bi{display:block;font-size:2rem;color:var(--ef-faint);margin-bottom:6px}
</style>
@endpush

<div class="cr">
    <section class="cr-hero">
        <div style="flex:1 1 260px;min-width:0">
            <a href="{{ route('admin.reports.index') }}" class="--back"><i class="bi bi-arrow-left"></i> All reports</a>
            <h1>Expenses by category</h1>
            <p>{{ $label }} · approved and paid expense requests</p>
        </div>
        <nav class="cr-per" aria-label="Period">
            @foreach($chips as $l => [$a, $b])<a href="{{ route('admin.reports.category', array_filter(['from' => $a, 'to' => $b])) }}" class="{{ $from === $a && $to === $b ? '--on' : '' }}">{{ $l }}</a>@endforeach
            <form method="GET" action="{{ route('admin.reports.category') }}"><input type="date" name="from" value="{{ $from }}" aria-label="From"><input type="date" name="to" value="{{ $to }}" aria-label="To"><button>Go</button></form>
        </nav>
    </section>

    <section class="cr-kpis">
        <div class="cr-k"><small>Total spent</small><strong>₹{{ number_format($grandTotal, 0) }}</strong><span>{{ $label }}</span></div>
        <div class="cr-k"><small>Categories</small><strong>{{ $data->count() }}</strong><span>with expenses</span></div>
        <div class="cr-k"><small>Requests</small><strong>{{ number_format($requests) }}</strong><span>avg ₹{{ $requests ? number_format($grandTotal / $requests, 0) : 0 }} each</span></div>
        <div class="cr-k"><small>Biggest category</small><strong>{{ $top?->name ?? '—' }}</strong><span>{{ $top && $grandTotal > 0 ? number_format($top->total_amount / $grandTotal * 100, 0).'% of spend' : '—' }}</span></div>
    </section>

    <section class="cr-list">
        @forelse($data as $i => $cat)
            @php $share = $grandTotal > 0 ? $cat->total_amount / $grandTotal * 100 : 0; @endphp
            <div class="cr-row">
                <span class="cr-n">{{ $i + 1 }}</span>
                <div class="cr-name" style="min-width:0"><b>{{ $cat->name }}</b>
                    <div class="cr-bar"><span><i style="width:{{ round((float) $cat->total_amount / $max * 100, 1) }}%"></i></span><em>{{ number_format($share, 1) }}%</em></div></div>
                <span class="cr-c --req"><b>{{ $cat->total_count }}</b>{{ Str::plural('request', $cat->total_count) }}</span>
                <span class="cr-c"><b>₹{{ number_format($cat->total_amount, 0) }}</b>{{ $cat->total_count ? 'avg ₹'.number_format($cat->total_amount / $cat->total_count, 0) : '' }}</span>
            </div>
        @empty
            <div class="cr-empty"><i class="bi bi-tags"></i>No expenses in this period. Try “All time”.</div>
        @endforelse
        @if($data->isNotEmpty())
            <div class="cr-foot"><span></span><span>Total</span><span class="--req" style="text-align:right">{{ number_format($requests) }}</span><span style="text-align:right">₹{{ number_format($grandTotal, 0) }}</span></div>
        @endif
    </section>
</div>
</x-admin-layout>
