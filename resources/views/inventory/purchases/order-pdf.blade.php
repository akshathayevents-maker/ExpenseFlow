@php
    $q = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
    $items = $purchase->items->sortBy('sort_order')->values();
    $total = $items->sum(fn ($i) => (float) $i->quantity * (float) $i->rate);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order {{ $purchase->reference() }}</title>
<style>
@if($fontPath)
@font-face { font-family: 'NotoSansTamil'; src: url("file://{{ $fontPath }}") format('truetype'); font-weight: normal; }
@font-face { font-family: 'NotoSansTamil'; src: url("file://{{ str_replace('-Regular', '-Bold', $fontPath) }}") format('truetype'); font-weight: bold; }
@endif
@page { size: A4 portrait; margin: 14mm 14mm 16mm; }
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Noto Sans', 'DejaVu Sans', @if($fontPath)'NotoSansTamil',@endif sans-serif; color: #2a170a; font-size: 12.5px; line-height: 1.45; }
.serif { font-family: 'Noto Serif', Georgia, 'DejaVu Serif', serif; }
.top { display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 10px; border-bottom: 2px solid #c9a227; }
.brand { font-size: 22px; font-weight: 700; letter-spacing: .02em; color: #3d2010; }
.tag { font-size: 9.5px; letter-spacing: .28em; text-transform: uppercase; color: #9a6b1f; margin-top: 2px; }
.addr { font-size: 10.5px; color: #6b4426; margin-top: 4px; }
.doc { text-align: right; }
.doc .t { font-size: 15px; letter-spacing: .3em; text-transform: uppercase; color: #9a6b1f; font-weight: 700; }
.doc .r { font-size: 18px; font-weight: 700; color: #3d2010; }
.meta { display: flex; gap: 10px; margin: 14px 0 12px; }
.box { flex: 1; border: 1px solid #e3d3b4; border-radius: 6px; padding: 8px 12px; background: #fbf6ec; }
.box small { display: block; font-size: 9px; letter-spacing: .16em; text-transform: uppercase; color: #9a6b1f; font-weight: 700; }
.box b { font-size: 13.5px; }
.note { margin: 0 0 10px; font-size: 11px; color: #6b4426; }
table { width: 100%; border-collapse: collapse; }
thead th { background: #3d2010; color: #f6efe2; font-size: 9.5px; letter-spacing: .12em; text-transform: uppercase; padding: 7px 8px; text-align: left; font-weight: 700; }
thead th.r, td.r { text-align: right; }
thead th.c, td.c { text-align: center; }
tbody td { padding: 8px; border-bottom: 1px solid #eadcc2; vertical-align: middle; }
tbody tr:nth-child(even) td { background: #fdf9f1; }
tbody tr { page-break-inside: avoid; }
.n { color: #9a6b1f; font-weight: 700; width: 26px; }
.it b { display: block; font-size: 13px; }
.it span { display: block; font-size: 11.5px; color: #5a3a1e; }
.qty { font-size: 14px; font-weight: 700; white-space: nowrap; }
.qty small { font-size: 10.5px; font-weight: 600; color: #6b4426; }
.blank { display: inline-block; width: 70px; border-bottom: 1px solid #b8893e; height: 14px; }
.tick { display: inline-block; width: 14px; height: 14px; border: 1.3px solid #b8893e; border-radius: 3px; }
tfoot td { padding: 9px 8px; font-weight: 700; border-top: 2px solid #c9a227; }
.foot { margin-top: 18px; display: flex; justify-content: space-between; gap: 20px; font-size: 11px; color: #6b4426; }
.sign { width: 46%; border-top: 1px solid #b8893e; padding-top: 4px; text-align: center; margin-top: 34px; }
.small { font-size: 10px; color: #9a7b55; margin-top: 14px; text-align: center; }
</style>
</head>
<body>
    <div class="top">
        <div>
            <div class="brand serif">Akshathay Catering Service</div>
            <div class="tag">Akshathay Mini Hall</div>
            <div class="addr">No 144, Nanjundapuram Main Rd, Coimbatore - 36 · +91 98945 94074 · +91 97892 24440</div>
        </div>
        <div class="doc">
            <div class="t serif">Purchase Order</div>
            <div class="r">{{ $purchase->reference() }}</div>
        </div>
    </div>

    <div class="meta">
        <div class="box"><small>To (shop)</small><b>{{ $purchase->supplierLabel() }}</b>@if($purchase->vendor?->phone)<br>{{ $purchase->vendor->phone }}@endif</div>
        <div class="box"><small>Order date</small><b>{{ $purchase->purchase_date->format('d M Y') }}</b></div>
        <div class="box"><small>Items</small><b>{{ $items->count() }}</b></div>
    </div>
    <p class="note">Please supply the items below. Kindly mention the rate for each item on your bill.@if(! $withRates) Our expected rates are not shown.@endif</p>

    <table>
        <thead><tr>
            <th class="c">#</th><th>Item</th><th class="r">Quantity</th>
            @if($withRates)<th class="r">Rate ₹</th><th class="r">Amount ₹</th>@else<th class="r">Rate ₹ (shop)</th>@endif
            <th class="c">Packed</th>
        </tr></thead>
        <tbody>
        @foreach($items as $k => $i)
            <tr>
                <td class="c n">{{ $k + 1 }}</td>
                <td class="it"><b>{{ $i->item?->name ?? $i->description }}</b>@if($i->item?->name_ta)<span lang="ta">{{ $i->item->name_ta }}</span>@endif</td>
                <td class="r qty">{{ $q($i->quantity) }} <small>{{ $i->unit }}</small></td>
                @if($withRates)
                    <td class="r">{{ (float) $i->rate > 0 ? number_format($i->rate, 2) : '—' }}</td>
                    <td class="r">{{ (float) $i->rate > 0 ? number_format($i->quantity * $i->rate, 2) : '—' }}</td>
                @else
                    <td class="r"><span class="blank"></span></td>
                @endif
                <td class="c"><span class="tick"></span></td>
            </tr>
        @endforeach
        </tbody>
        @if($withRates && $total > 0)
            <tfoot><tr><td colspan="4" class="r">Estimated total</td><td class="r">₹{{ number_format($total, 2) }}</td><td></td></tr></tfoot>
        @endif
    </table>

    @if($purchase->notes)<p class="note" style="margin-top:12px"><b>Note:</b> {{ $purchase->notes }}</p>@endif

    <div class="foot">
        <div class="sign">Prepared by — {{ $purchase->creator?->name }}</div>
        <div class="sign">Shop — received the order</div>
    </div>
    <p class="small">Please quote {{ $purchase->reference() }} on your bill. Thank you.</p>
</body>
</html>
