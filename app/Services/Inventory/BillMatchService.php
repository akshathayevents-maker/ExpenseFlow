<?php

namespace App\Services\Inventory;

use App\Models\InventoryBillUpload;
use App\Models\Purchase;
use App\Services\InvoiceOCRService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Scans a supplier bill at goods-receipt time and matches its lines to the purchase lines still due,
 * so the receive form can be pre-filled. Nothing is saved: the scan is a suggestion the storekeeper confirms.
 * OCR = InvoiceOCRService (local Python, synchronous); names are matched with ItemSearchService (EN/Tamil/Tanglish/aliases).
 */
class BillMatchService
{
    public function __construct(private InvoiceOCRService $ocr, private ItemSearchService $search) {}

    public function scan(Purchase $purchase, UploadedFile $file): array
    {
        $path = $file->store('tmp/bill-scan', 'private');
        try {
            $bill = new InventoryBillUpload;
            $bill->stored_path = $path;
            $data = $this->ocr->extract($bill);
        } finally {
            Storage::disk('private')->delete($path);
        }

        return $this->match($purchase, $data);
    }

    /** @param array{items?:array, invoice_number?:?string, total_amount?:float, ocr_message?:?string} $data */
    public function match(Purchase $purchase, array $data): array
    {
        $purchase->loadMissing('items.item');
        $lineByItem = $purchase->items->keyBy('inventory_item_id');

        // score every (bill row, purchase line) pair, then assign greedily best-first, one-to-one
        $pairs = [];
        foreach (array_values($data['items'] ?? []) as $bi => $row) {
            $name = trim((string) ($row['item_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            foreach ($this->search->search($name, 25, true)['results'] as $r) {
                if ($pi = $lineByItem->get($r['id'])) {
                    $pairs[] = ['bi' => $bi, 'pi' => $pi, 'score' => $r['score']];
                }
            }
            // fallback: plain similarity against ordered item names (OCR spelling noise)
            foreach ($purchase->items as $pi) {
                similar_text(Str::lower($name), Str::lower((string) $pi->item?->name), $pct);
                if ($pct >= 70) {
                    $pairs[] = ['bi' => $bi, 'pi' => $pi, 'score' => (int) $pct - 20];
                }
            }
        }
        usort($pairs, fn ($a, $b) => $b['score'] <=> $a['score']);

        $usedBill = $usedLine = $matches = [];
        foreach ($pairs as $p) {
            if (isset($usedBill[$p['bi']]) || isset($usedLine[$p['pi']->id])) {
                continue;
            }
            $usedBill[$p['bi']] = $usedLine[$p['pi']->id] = true;
            $row = $data['items'][$p['bi']];
            $qty = (float) ($row['quantity'] ?? 0);
            $rate = (float) ($row['unit_price'] ?? 0);
            if ($rate <= 0 && $qty > 0 && (float) ($row['total'] ?? 0) > 0) {
                $rate = round((float) $row['total'] / $qty, 2);
            }
            $matches[] = [
                'line_id' => $p['pi']->id,
                'item' => $p['pi']->item?->name,
                'bill_name' => $row['item_name'],
                'quantity' => $qty > 0 ? $qty : null,
                'rate' => $rate > 0 ? $rate : null,
                'ordered_qty' => (float) $p['pi']->quantity,
                'ordered_rate' => (float) $p['pi']->rate,
                'confidence' => $p['score'] >= 90 ? 'high' : 'check',
            ];
        }

        $unmatched = collect($data['items'] ?? [])->reject(fn ($r, $i) => isset($usedBill[$i]))
            ->map(function ($r) {
                $name = trim((string) ($r['item_name'] ?? ''));
                $qty = (float) ($r['quantity'] ?? 0);
                $rate = (float) ($r['unit_price'] ?? 0);
                if ($rate <= 0 && $qty > 0 && (float) ($r['total'] ?? 0) > 0) {
                    $rate = round((float) $r['total'] / $qty, 2);
                }
                // best catalogue guess so the user can add it as an extra item in one tap (they can change it)
                $top = $name === '' ? null : ($this->search->search($name, 1)['results'][0] ?? null);

                return [
                    'name' => $name,
                    'quantity' => $qty > 0 ? $qty : null,
                    'rate' => $rate > 0 ? $rate : null,
                    'suggest' => $top && $top['score'] >= 60 ? ['id' => $top['id'], 'name' => $top['name'], 'unit' => $top['unit']] : null,
                ];
            })->values()->all();

        return [
            'ok' => empty($data['ocr_message']),
            'message' => $data['ocr_message'] ?? null,
            'bill_number' => $data['invoice_number'] ?? null,
            'bill_total' => (float) ($data['total_amount'] ?? 0) ?: null,
            'matches' => $matches,
            'unmatched' => $unmatched,
            'not_on_bill' => $purchase->items->reject(fn ($pi) => isset($usedLine[$pi->id]))->map(fn ($pi) => $pi->item?->name)->values()->all(),
        ];
    }
}
