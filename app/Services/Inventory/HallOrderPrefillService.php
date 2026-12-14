<?php

namespace App\Services\Inventory;

use App\Models\HallBooking;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Services\Recipes\RecipeLibraryService;
use App\Support\ItemText;
use Illuminate\Support\Collection;

/**
 * Everything a material request for a hall order can be pre-filled with:
 * date / time / people from the booking, preparations from its final menu, and materials
 * from the kitchen recipes whose name matches a menu item, scaled to that item's head count.
 * Nothing is saved here — the form shows it and every value stays editable.
 */
class HallOrderPrefillService
{
    /** yield units that mean "servings" (one serving per guest) */
    private const SERVING_UNITS = ['people', 'person', 'persons', 'pax', 'guest', 'guests', 'serving', 'servings', 'portion', 'portions', 'plate', 'plates', 'unit', 'units'];

    /** on every recipe but never requested from the store; not worth a "pick by hand" line */
    private const NOT_STOCKED = ['water', 'hot water', 'warm water', 'cold water', 'drinking water'];

    private const MAX_CHOICES = 12;

    public function __construct(
        private UnitConversionService $units,
        private ItemCatalogueService $catalogue,
        private ItemSearchService $search,
        private HallMenuService $menus,
    ) {}

    public function forBooking(HallBooking $b): array
    {
        $b->loadMissing('meals');
        $people = (int) $b->number_of_people;
        $mealPeople = $b->meals->pluck('guest_count', 'meal_type')->filter()->map(fn ($n) => (int) $n);

        // same source as the final-menu editor: saved final menu → event request → meal plan dishes
        $menu = collect($this->menus->draftLines($b))->where('is_removed', false)->values();
        $preparations = $menu->map(fn ($m) => [
            'name' => mb_substr($m['name'], 0, 150),
            // an explicit serving count on the line (e.g. Ice Cream for 200) wins over the meal / booking head count
            'people' => ! empty($m['servings']) ? (int) $m['servings'] : ($mealPeople[$m['meal_type']] ?? $people ?: null),
            'meal_type' => $m['meal_type'],
        ])->unique(fn ($p) => mb_strtolower($p['name']))->values();

        $recipes = $this->recipeIndex();
        $lines = [];       // key item|unit => line
        $matched = [];
        $noRecipe = [];
        $unlinked = [];
        $unchecked = [];
        $noIngredients = [];

        foreach ($preparations as $p) {
            $recipe = $this->recipeFor($p['name'], $recipes);
            if (! $recipe) {
                $noRecipe[] = $p['name'];

                continue;
            }
            if ($recipe->ingredients->isEmpty()) {
                $noIngredients[] = $recipe->name;

                continue;
            }
            if (! $recipe->isVerified()) {
                $unchecked[] = $recipe->name;
            }
            $count = (int) ($p['people'] ?: $people);
            $materials = $this->materialsFor($recipe, $count);
            foreach ($materials['lines'] as $l) {
                $key = $l['inventory_item_id'].'|'.$l['unit'];
                $lines[$key] ??= ['inventory_item_id' => $l['inventory_item_id'], 'quantity' => 0, 'unit' => $l['unit'], 'from' => []];
                $lines[$key]['quantity'] = round($lines[$key]['quantity'] + $l['quantity'], 3);
                $lines[$key]['from'][] = $recipe->name;
            }
            foreach ($materials['unlinked'] as $name) {
                $unlinked[] = $name.' — '.$recipe->name;
            }
            $used = count($materials['lines']);
            $matched[] = ['menu' => $p['name'], 'recipe' => $recipe->name, 'recipe_id' => $recipe->id, 'people' => $count, 'items' => $used];
        }

        return [
            'booking_id' => $b->id,
            'required_date' => $b->booking_date->toDateString(),
            'required_time' => $b->start_time ? substr((string) $b->start_time, 0, 5) : null,
            'people' => $people ?: null,
            'preparations' => $preparations->map(fn ($p) => ['name' => $p['name'], 'people' => $p['people']])->all(),
            'lines' => array_values(array_map(fn ($l) => $l + ['from' => array_values(array_unique($l['from']))], $lines)),
            'recipes' => $matched,
            'no_recipe' => $noRecipe,
            'no_ingredients' => array_values(array_unique($noIngredients)),
            'unchecked' => array_values(array_unique($unchecked)),
            'unlinked' => array_values(array_unique($unlinked)),
            'menu_url' => route('hall.bookings.menu.edit', $b),
            'has_menu' => $menu->isNotEmpty(),
        ];
    }

    /**
     * One recipe's materials for $people people, in stock units. The single place recipe quantities become request lines:
     * the per-person standard when the ingredient has one, otherwise the recipe's batch quantity ÷ the people it serves.
     * Optional ingredients are left out; what cannot be turned into a stock line is named in "unlinked".
     *
     * @return array{lines: list<array{inventory_item_id: int, quantity: float, unit: string}>, unlinked: list<string>}
     */
    public function materialsFor(Recipe $recipe, int $people): array
    {
        $recipe->loadMissing('ingredients.inventoryItem');
        $perServing = $this->servingsFactor($recipe);
        $lines = [];
        $unlinked = [];
        foreach ($recipe->ingredients as $ing) {
            if ($ing->is_optional) {
                continue;
            }
            $item = $this->itemFor($ing);
            [$qty, $qtyUnit] = $this->quantityFor($ing, $perServing, $people);
            if (! $item && in_array(ItemText::normalize($ing->ingredient_name), self::NOT_STOCKED, true)) {
                continue;
            }
            if (! $item || $qty === null) {
                $unlinked[] = trim($ing->ingredient_name.($item ? ' (no quantity per person)' : ''));

                continue;
            }
            $u = $this->units->normalize($qtyUnit);
            if ($u && ! $this->units->canConvert($item, $u)) {   // e.g. recipe in kg, stock counted in pieces: never guess
                $unlinked[] = "{$ing->ingredient_name} (recipe says ".round($qty, 3)." {$u}, stock is in {$item->unit})";

                continue;
            }
            $q = $this->units->toBase($item, $qty, $u);
            $key = $item->id;
            $lines[$key] ??= ['inventory_item_id' => $item->id, 'quantity' => 0.0, 'unit' => $item->unit];
            $lines[$key]['quantity'] = round($lines[$key]['quantity'] + $q, 3);
        }

        return ['lines' => array_values($lines), 'unlinked' => $unlinked];
    }

    /**
     * Which recipe a typed preparation name means. The same name with another spelling of the same sounds is taken as that
     * recipe; anything looser ("biriyani" → every biryani) is returned as choices, never picked for the user.
     *
     * @return array{recipe: ?Recipe, choices: list<string>}
     */
    public function findByTypedName(string $typed): array
    {
        // numbers count here: "Chicken" is not "Chicken 65"
        $key = fn (?string $name) => ItemText::phonetic($name).'|'.preg_replace('/\D+/', '', (string) $name);
        $words = fn (?string $name) => array_map([ItemText::class, 'skeleton'], explode(' ', ItemText::phonetic($name)));
        if (ItemText::phonetic($typed) === '') {
            return ['recipe' => null, 'choices' => []];
        }
        $recipes = Recipe::whereNull('superseded_at')->where('verification_status', '!=', 'archived')->orderBy('name')->get(['id', 'name', 'name_ta']);
        $same = $recipes->filter(fn ($r) => in_array($key($typed), [$key($r->name), $key($r->name_ta)], true));
        if ($same->count() === 1) {
            return ['recipe' => Recipe::find($same->first()->id), 'choices' => []];
        }
        $choices = $same->isNotEmpty() ? $same
            : $recipes->filter(fn ($r) => ! array_diff($words($typed), $words($r->name.' '.$r->name_ta)));

        return ['recipe' => null, 'choices' => $choices->pluck('name')->unique()->take(self::MAX_CHOICES)->values()->all()];
    }

    /**
     * What a hall order would find for each dish name, so a meal plan can show it while dishes are typed.
     * state: ready (kitchen verified it) | unchecked | empty (name only, no ingredients) | none.
     *
     * @param  list<string>  $names
     * @return list<array{name: string, state: string, recipe: ?string, recipe_id: ?int, similar: list<string>}>
     */
    public function matchDishes(array $names): array
    {
        $recipes = $this->recipeIndex();

        return array_map(function ($name) use ($recipes) {
            $r = $this->recipeFor($name, $recipes);

            return [
                'name' => $name,
                'state' => match (true) {
                    ! $r => 'none',
                    $r->ingredients->isEmpty() => 'empty',
                    default => $r->isVerified() ? 'ready' : 'unchecked',
                },
                'recipe' => $r?->name,
                'recipe_id' => $r?->id,
                'similar' => $r ? [] : $this->findByTypedName($name)['choices'],
            ];
        }, array_values($names));
    }

    /**
     * Current recipes keyed by a spelling-insensitive name key (a trailing version number is ignored, "Chicken 65" is not).
     * When two share a name: one with ingredients, then a switched-on one, then the newest version wins (keyBy keeps the last).
     */
    private function recipeIndex(): Collection
    {
        return Recipe::with('ingredients.inventoryItem')->whereNull('superseded_at')->where('verification_status', '!=', 'archived')->get()
            ->sortBy(fn ($r) => [(int) $r->ingredients->isNotEmpty(), (int) $r->is_active, $r->version, $r->id])
            ->keyBy(fn ($r) => RecipeLibraryService::nameKey($r->name));
    }

    private function recipeFor(string $menuName, Collection $recipes): ?Recipe
    {
        $k = RecipeLibraryService::nameKey($menuName);
        if ($k === '') {
            return null;
        }
        if ($recipes->has($k)) {
            return $recipes[$k];
        }

        // "Rava Upma" ↔ recipe "Upma", "Ghee Pongal (special)" ↔ "Ghee Pongal": whole-word containment, longest recipe name
        // wins. Only recipes the kitchen switched on: an unchecked recipe is used for its own name, never as a near match.
        return $recipes->filter(fn ($r, $rk) => $r->is_active && mb_strlen($rk) >= 3 && (
            str_contains(" $k ", " $rk ") || str_contains(" $rk ", " $k ")
        ))->sortByDesc(fn ($r, $rk) => mb_strlen($rk))->first();
    }

    private function itemFor(RecipeIngredient $ing): ?InventoryItem
    {
        if ($ing->inventoryItem && $ing->inventoryItem->status === 'active') {
            return $ing->inventoryItem;
        }
        $name = trim((string) $ing->ingredient_name);
        if ($name === '') {
            return null;
        }
        $hit = $this->catalogue->itemNamed($name);
        if (! $hit) {
            $id = $this->search->search($name, 5)['exact_id'] ?? null;
            $hit = $id ? InventoryItem::find($id) : null;
        }
        $hit = $hit ? InventoryItem::find($hit->id) : null;

        return $hit && $hit->status === 'active' ? $hit : null;
    }

    /** per-guest share of one batch, or null when the recipe yield is not counted in servings */
    private function servingsFactor(Recipe $r): ?float
    {
        $unit = strtolower(trim((string) $r->yield_unit));

        return $r->yield_per_batch > 0 && ($unit === '' || in_array($unit, self::SERVING_UNITS, true)) ? 1 / (float) $r->yield_per_batch : null;
    }

    /** @return array{0: ?float, 1: ?string} quantity and the unit it is in (null = stock unit) */
    private function quantityFor(RecipeIngredient $ing, ?float $perServing, int $people): array
    {
        if ($people <= 0) {
            return [null, null];
        }
        if ($ing->quantity_per_guest) {   // recipe standard: stored per guest in the stock unit
            return [(float) $ing->quantity_per_guest * $people, null];
        }
        if ($perServing !== null && $ing->quantity_per_batch > 0) {
            return [(float) $ing->quantity_per_batch * $perServing * $people, $ing->unit];
        }

        return [null, null];
    }
}
