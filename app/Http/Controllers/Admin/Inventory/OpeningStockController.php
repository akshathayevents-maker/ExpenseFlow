<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Services\Inventory\OpeningStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin: load the stock already on the shelf, with its limits, for the whole catalogue on one page. */
class OpeningStockController extends Controller
{
    public const MAX_ROWS = 2000;

    public function index(): View
    {
        $items = $this->items();

        return view('admin.inventory.opening', [
            'groups' => $items->groupBy(fn ($i) => $i->category?->name ?? 'Other')->sortKeys(),
            'stats' => [
                'all' => $items->count(),
                'todo' => $items->where('is_new', true)->count(),
                'stocked' => $items->where('current_stock', '>', 0)->count(),
                'nomin' => $items->where('minimum_stock', '<=', 0)->count(),
                'value' => $items->sum(fn ($i) => $i->estimatedValue()),
            ],
        ]);
    }

    /** Count sheet: print it, or fill it in Excel and load it back into the page. */
    public function sheet(): StreamedResponse
    {
        $items = $this->items()->sortBy([fn ($a, $b) => strcasecmp($a->category?->name ?? '', $b->category?->name ?? ''), fn ($a, $b) => strcasecmp($a->name, $b->name)]);
        // neutralise spreadsheet formulas in free-text cells (CSV injection)
        $safe = fn (?string $v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        $num = fn ($v) => (float) $v > 0 ? (string) (float) $v : '';

        return response()->streamDownload(function () use ($items, $safe, $num) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel shows Tamil names correctly
            fputcsv($out, ['ID', 'Item', 'Tamil name', 'Category', 'Unit', 'Stock now', 'Stock in hand', 'Minimum', 'Maximum', 'Rate']);
            foreach ($items as $i) {
                fputcsv($out, [$i->id, $safe($i->name), $safe($i->name_ta), $safe($i->category?->name), $i->unit, (float) $i->current_stock, '', $num($i->minimum_stock), $num($i->maximum_stock), $i->is_new ? $num($i->average_cost) : '']);
            }
            fclose($out);
        }, 'stock-count-sheet-'.now('Asia/Kolkata')->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request, OpeningStockService $service): RedirectResponse
    {
        // one JSON field: hundreds of items × 4 inputs would exceed PHP's max_input_vars
        $rows = json_decode((string) $request->input('rows'), true);
        $number = ['sometimes', 'nullable', 'numeric', 'min:0', 'max:10000000'];
        $data = Validator::make(['rows' => is_array($rows) ? array_values($rows) : null], [
            'rows' => ['required', 'array', 'max:'.self::MAX_ROWS],
            'rows.*' => ['array'],
            'rows.*.id' => ['required', 'integer', 'distinct'],
            'rows.*.seen' => ['required_with:rows.*.qty', 'numeric'],
            'rows.*.qty' => $number, 'rows.*.min' => $number, 'rows.*.max' => $number, 'rows.*.cost' => $number,
        ], [
            'rows.required' => 'Enter stock or a limit for at least one item.',
            'rows.*.*.numeric' => 'Use numbers only.', 'rows.*.*.min' => 'Numbers cannot be below zero.', 'rows.*.*.max' => 'One of the numbers is too large.',
        ])->validate();

        $done = $service->save($data['rows'], $request->user());
        $parts = array_filter([
            $done['opening'] ? $done['opening'].' opening '.str('balance')->plural($done['opening']) : null,
            $done['counted'] ? $done['counted'].' stock '.str('correction')->plural($done['counted']) : null,
            $done['limits'] ? $done['limits'].' '.str('limit')->plural($done['limits']) : null,
        ]);

        return redirect()->route('admin.inventory.opening.index')
            ->with('opening_saved', true)
            ->with('success', $parts ? 'Saved: '.implode(', ', $parts).'.' : 'Nothing had changed.');
    }

    /** @return Collection<int, InventoryItem> */
    private function items(): Collection
    {
        $moved = InventoryTransaction::distinct()->pluck('inventory_item_id')->flip();

        return InventoryItem::with('category:id,name')->active()->orderBy('name')->get()
            // never in the ledger = its first number is an opening balance, not a correction
            ->each(function ($i) use ($moved) {   // block body on purpose: each() stops when the callback returns false
                $i->is_new = (float) $i->current_stock == 0.0 && ! isset($moved[$i->id]);
            });
    }
}
