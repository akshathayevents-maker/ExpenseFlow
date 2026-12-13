<x-admin-layout title="Scan Supplier Bills">
@include('partials._accent-styles')
@include('inventory._confirm')

@push('styles')
<style>
/* Supplier bills: shared dark-gold hero + tiles; one list that is cards on a narrow panel and columns on a wide one (never scrolls sideways). */
.bl-find{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,220px) auto;gap:8px;padding:12px}
.bl-in{width:100%;min-height:46px;padding:8px 12px;border:1px solid var(--ef-border-strong);border-radius:11px;background:var(--ef-surface);color:var(--ef-ink);font-size:16px}
.bl-in:focus{outline:none;border-color:var(--ef-gold);box-shadow:0 0 0 3px var(--ef-gold-soft)}
.bl-q{position:relative;min-width:0}.bl-q .bi{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--ef-faint);pointer-events:none}.bl-q .bl-in{padding-left:38px}
.bl-fb{display:flex;gap:8px}
.bl-b{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:8px 16px;border-radius:11px;border:1px solid var(--ef-border-strong);background:var(--ef-surface);color:var(--ef-ink);font-size:.86rem;font-weight:750;text-decoration:none;white-space:nowrap;cursor:pointer}
.bl-b:hover{border-color:var(--ef-gold);color:var(--ef-ink)}
.bl-b.--main{background:var(--ef-gold);border-color:var(--ef-gold);color:var(--ef-ink)}.bl-b.--main:hover{background:var(--ef-gold-hi)}
.bl-b.--dark{background:var(--ef-ink);border-color:var(--ef-ink);color:#fff}.bl-b.--dark:hover{color:#fff;opacity:.92}
.bl-b.--del{width:44px;padding:0;flex:0 0 44px;color:var(--ef-danger)}.bl-b.--del:hover{border-color:var(--ef-danger);color:var(--ef-danger)}
.bl-list{container:bll / inline-size}
.bl-th{display:none}
.bl-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 12px;align-items:center;padding:13px 14px;border-top:1px solid var(--ef-border);border-left:4px solid var(--acc)}
.bl-th+.bl-row{border-top:0}
.bl-row:hover{background:var(--ef-bg-subtle)}
.bl-v{min-width:0}
.bl-v a{font-size:.96rem;font-weight:800;color:var(--ef-ink);text-decoration:none;overflow-wrap:anywhere}.bl-v a:hover{text-decoration:underline}
.bl-v small{display:block;margin-top:1px;font-size:.78rem;color:var(--ef-muted);overflow-wrap:anywhere}
.bl-amt{font-size:1.08rem;font-weight:800;color:var(--ef-ink);text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.bl-amt.--nil{font-size:.82rem;font-weight:650;color:var(--ef-muted)}
.bl-st{justify-self:start;display:inline-flex;align-items:center;gap:6px;padding:3px 11px;border-radius:999px;font-size:.76rem;font-weight:800;white-space:nowrap;background:color-mix(in srgb,var(--acc) 14%,var(--ef-surface));color:color-mix(in srgb,var(--acc) 62%,#000)}
.bl-it{font-size:.8rem;font-weight:700;color:var(--ef-muted);text-align:right;white-space:nowrap}
.bl-up{grid-column:1/-1;font-size:.76rem;color:var(--ef-muted)}.bl-up span+span::before{content:"· "}
.bl-do{grid-column:1/-1;display:flex;gap:8px}.bl-do>a{flex:1}.bl-do form{display:flex;margin:0}
@container bll (min-width:860px){
  .bl-th,.bl-row{display:grid;grid-template-columns:minmax(170px,1.7fr) 150px 70px 110px minmax(130px,1fr) 156px;gap:14px}
  .bl-th{padding:9px 14px 9px 18px;background:var(--ef-bg-subtle);border-bottom:1px solid var(--ef-border);font-size:.72rem;font-weight:800;color:var(--ef-muted)}
  .bl-th .--r{text-align:right}
  .bl-row{padding:10px 14px}
  .bl-row>*{grid-row:1}
  .bl-v{grid-column:1}.bl-st{grid-column:2}.bl-it{grid-column:3}.bl-amt{grid-column:4}.bl-up{grid-column:5}.bl-do{grid-column:6}
  .bl-up span{display:block}.bl-up span+span::before{content:none}
  .bl-b{min-height:40px}.bl-b.--del{width:40px;flex-basis:40px}
}
.bl-empty{padding:44px 18px;text-align:center;color:var(--ef-muted)}
.bl-empty>.bi{display:block;font-size:2.1rem;color:var(--ef-gold);margin-bottom:8px}
.bl-empty b{display:block;color:var(--ef-ink)}.bl-empty p{margin:3px 0 14px;font-size:.86rem}
.bl-foot{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;justify-content:space-between;padding:10px 14px;border-top:1px solid var(--ef-border);font-size:.82rem;color:var(--ef-muted)}
.bl-foot nav{max-width:100%}.bl-foot .pagination{margin:0;flex-wrap:wrap}
@media (max-width:767.98px){
  .bl-find{grid-template-columns:minmax(0,1fr) auto}.bl-q{grid-column:1/-1}.bl-fb .bl-b{padding:8px 14px}
  .ac-act .ac-b{flex:1 1 0;padding:8px 10px}
}
</style>
@endpush

@php
    $labels = \App\Models\InventoryBillUpload::statusLabels();
    $tones = ['uploaded' => ['--grey', 'bi-cloud-check'], 'processing' => ['--info', 'bi-arrow-repeat'], 'extracted' => ['--info', 'bi-card-text'],
        'review_pending' => ['--warn', 'bi-hourglass-split'], 'imported' => ['--ok', 'bi-check2-circle'], 'converted' => ['--ok', 'bi-check2-circle'], 'failed' => ['--bad', 'bi-exclamation-octagon']];
    $status = (string) request('status');
    $vendor = (string) request('vendor');
    $tiles = [
        '' => ['--gold', 'bi-files', 'All bills', $counts->sum(), 'uploaded so far'],
        'review_pending' => ['--warn', 'bi-hourglass-split', 'Pending review', $counts['review_pending'] ?? 0, 'check the items'],
        'converted' => ['--ok', 'bi-check2-circle', 'Purchase created', $counts['converted'] ?? 0, 'finished'],
        'failed' => ['--bad', 'bi-exclamation-octagon', 'Failed', $counts['failed'] ?? 0, 'could not be read'],
    ];
@endphp

<div class="ac-page">
    <section class="ac-hero">
        <span class="ac-ic"><i class="bi bi-upc-scan"></i></span>
        <div class="ac-t">
            <h1>Scan supplier bills</h1>
            <p>Upload a photo or PDF, check the items that were read, then create the purchase.</p>
        </div>
        <div class="ac-act">
            <a href="{{ route('admin.inventory.items.index') }}" class="ac-b"><i class="bi bi-boxes"></i> Inventory items</a>
            <button type="button" class="ac-b --main" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-upload"></i> Upload bill</button>
        </div>
    </section>

    <nav class="ac-tiles" aria-label="Filter by status">
        @foreach($tiles as $k => [$tone, $icon, $label, $n, $note])
            <a class="ac-tile {{ $tone }} {{ $status === $k ? '--on' : '' }}" href="{{ route('admin.inventory.bills.index', $k ? ['status' => $k] : []) }}" @if($status === $k) aria-current="true" @endif>
                <small><i class="bi {{ $icon }}"></i>{{ $label }}</small><b>{{ $n }}</b><em>{{ $note }}</em>
            </a>
        @endforeach
    </nav>

    <section class="ac-sec --gold">
        <h2 class="ac-sh"><i class="bi bi-receipt"></i> Bills <small>{{ $bills->total() }} {{ \Illuminate\Support\Str::plural('bill', $bills->total()) }}</small></h2>
        <form method="GET" class="bl-find" role="search">
            <div class="bl-q"><i class="bi bi-search"></i><input type="search" name="vendor" class="bl-in" placeholder="Supplier name" aria-label="Supplier name" value="{{ $vendor }}"></div>
            <select name="status" class="bl-in" aria-label="Status">
                <option value="">All statuses</option>
                @foreach($labels as $val => $label)<option value="{{ $val }}" @selected($status === $val)>{{ $label }}</option>@endforeach
            </select>
            <div class="bl-fb">
                <button type="submit" class="bl-b --dark" data-no-loading>Filter</button>
                @if($vendor !== '' || $status !== '')<a href="{{ route('admin.inventory.bills.index') }}" class="bl-b">Reset</a>@endif
            </div>
        </form>

        @if($bills->isEmpty())
            <div class="bl-empty" style="border-top:1px solid var(--ef-border)">
                <i class="bi bi-file-earmark-text"></i>
                @if($vendor !== '' || $status !== '')
                    <b>No bills match</b><p>Try another supplier name or status.</p>
                    <a href="{{ route('admin.inventory.bills.index') }}" class="bl-b">Show all bills</a>
                @else
                    <b>No bills uploaded yet</b><p>Take a photo of a supplier bill to start.</p>
                    <button type="button" class="bl-b --main" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-cloud-upload"></i> Upload first bill</button>
                @endif
            </div>
        @else
            <div class="bl-list" style="border-top:1px solid var(--ef-border)">
                <div class="bl-th" aria-hidden="true"><span>Supplier</span><span>Status</span><span class="--r">Items</span><span class="--r">Total</span><span>Uploaded</span><span></span></div>
                @foreach($bills as $bill)
                    @php [$tone, $icon] = $tones[$bill->status] ?? ['--grey', 'bi-circle']; @endphp
                    <article class="bl-row ac-row {{ $tone }}">
                        <div class="bl-v">
                            <a href="{{ route('admin.inventory.bills.show', $bill) }}">{{ $bill->vendor_name ?: 'Supplier not read' }}</a>
                            <small>{{ $bill->invoice_number ? 'Bill '.$bill->invoice_number : 'No bill number' }} · {{ $bill->invoice_date?->format('d M Y') ?? 'no date' }}</small>
                        </div>
                        <span class="bl-amt {{ $bill->total_amount > 0 ? '' : '--nil' }}">{{ $bill->total_amount > 0 ? '₹'.number_format($bill->total_amount, 2) : 'No total' }}</span>
                        <span class="bl-st"><i class="bi {{ $icon }}"></i>{{ $labels[$bill->status] ?? ucfirst($bill->status) }}</span>
                        <span class="bl-it">{{ $bill->items_count }} {{ \Illuminate\Support\Str::plural('item', $bill->items_count) }}</span>
                        <div class="bl-up"><span>{{ $bill->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span> <span>by {{ $bill->uploader?->name ?? 'unknown' }}</span></div>
                        <div class="bl-do">
                            <a href="{{ route('admin.inventory.bills.show', $bill) }}" class="bl-b {{ $bill->canImport() ? '--main' : '' }}">{{ $bill->canImport() ? 'Review' : 'Open' }}</a>
                            @if($bill->canDelete() && ! $bill->purchase_id)
                                <form method="POST" action="{{ route('admin.inventory.bills.destroy', $bill) }}"
                                      data-confirm-title="Delete this bill?" data-confirm-what="{{ trim(($bill->vendor_name ?: 'Supplier not read').' '.$bill->invoice_number) }}"
                                      data-confirm-points='["The uploaded file and the items read from it are removed.","Your stock does not change."]'
                                      data-confirm-ok="Yes, delete" data-confirm-tone="bad">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="bl-b --del" aria-label="Delete bill from {{ $bill->vendor_name ?: 'unknown supplier' }}" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if($bills->hasPages())<div class="bl-foot"><span>{{ $bills->total() }} bills</span>{{ $bills->onEachSide(1)->links() }}</div>@endif
        @endif
    </section>
</div>

@include('admin.inventory.bills._upload-modal')

</x-admin-layout>
