<?php

namespace App\Services\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enter stock in hand and limits (minimum / maximum) for many items at once.
 *
 * All rows are saved together or not at all. Quantities go through InventoryService only:
 * an item that was never in the ledger gets one "opening" row; an item that already has
 * movements gets a normal, visible "adjustment". Nothing is ever deleted or overwritten.
 */
class OpeningStockService
{
    public function __construct(private InventoryService $inventory, private AuditLogService $audit) {}

    /**
     * @param  array<int, array{id:int, seen?:float, qty?:?float, min?:?float, max?:?float, cost?:?float}>  $rows
     *                                                                                                             Only the keys that are present are changed. "seen" is the stock the person saw when typing.
     * @return array{opening:int, counted:int, limits:int, value:float}
     */
    public function save(array $rows, User $user): array
    {
        return DB::transaction(function () use ($rows, $user) {
            $items = InventoryItem::whereIn('id', array_column($rows, 'id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $moved = InventoryTransaction::whereIn('inventory_item_id', $items->keys())->distinct()->pluck('inventory_item_id')->flip();
            $done = ['opening' => 0, 'counted' => 0, 'limits' => 0, 'value' => 0.0];
            $errors = $old = $new = [];

            foreach ($rows as $row) {
                $item = $items->get($row['id']);
                if (! $item || $item->status !== 'active') {
                    $errors[] = 'Item #'.$row['id'].' is not an active item any more. Reload the page.';

                    continue;
                }
                $min = array_key_exists('min', $row) ? (float) ($row['min'] ?? 0) : (float) $item->minimum_stock;
                $max = array_key_exists('max', $row) ? $row['max'] : $item->maximum_stock;
                if ($max !== null && (float) $max > 0 && (float) $max < $min) {
                    $errors[] = "{$item->name}: maximum must be at least the minimum.";

                    continue;
                }
                $current = round((float) $item->current_stock, 3);
                $qty = isset($row['qty']) ? round((float) $row['qty'], 3) : null;
                if ($qty !== null && abs(round((float) ($row['seen'] ?? 0), 3) - $current) > 0.0005) {
                    $errors[] = "{$item->name}: stock changed to {$current} {$item->unit} since you opened this page. Check it and enter it again.";

                    continue;
                }
                if ($errors) {
                    continue;   // nothing will be saved; only collect the remaining messages
                }

                $before = ['min' => (float) $item->minimum_stock, 'max' => $item->maximum_stock];
                $maxValue = $max !== null && (float) $max > 0 ? (float) $max : null;
                $note = [];
                // limits first, so low-stock alerts are judged against the new minimum
                if ($before['min'] !== $min || (float) $before['max'] !== (float) $maxValue) {
                    $item->update(['minimum_stock' => $min, 'maximum_stock' => $maxValue]);
                    $done['limits']++;
                    $note[] = 'min '.$min.($maxValue ? ', max '.$maxValue : '');
                }
                if ($qty !== null && $qty !== $current) {
                    if ($current === 0.0 && ! isset($moved[$item->id])) {
                        $cost = isset($row['cost']) && $row['cost'] > 0 ? (float) $row['cost'] : null;
                        $this->inventory->openingStock($item, $qty, $user, $cost);
                        $done['opening']++;
                        $done['value'] += $qty * ($cost ?? (float) $item->average_cost);
                    } else {
                        $this->inventory->adjustStock($item, $qty, 'Stock count (opening stock page)', $user);
                        $done['counted']++;
                    }
                    array_unshift($note, $qty.' '.$item->unit);
                }
                if ($note) {
                    $old[$item->name] = $current.' '.$item->unit.', min '.$before['min'].($before['max'] ? ', max '.$before['max'] : '');
                    $new[$item->name] = implode(', ', $note);
                }
            }
            if ($errors) {
                throw ValidationException::withMessages(['rows' => array_slice($errors, 0, 12)]);
            }
            if ($new) {
                $this->audit->log('opening_stock', 'inventory_item', null, count($new).' items: '.$done['opening'].' opening, '.$done['counted'].' counted, '.$done['limits'].' limits', $old, $new);
            }

            return $done;
        });
    }
}
