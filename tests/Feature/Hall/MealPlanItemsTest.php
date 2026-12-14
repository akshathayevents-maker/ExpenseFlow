<?php

use App\Models\HallBooking;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Services\Inventory\HallMenuService;
use App\Services\Recipes\RecipeLibraryService;

function planPayload(array $extra = []): array
{
    return array_merge(['name' => 'Veg-360', 'category' => 'standard', 'price_per_person' => 360, 'is_active' => 1], $extra);
}

it('creates a plan with an ordered dish list (blank and duplicate rows dropped)', function () {
    $this->actingAs(icUser('admin'))->get(route('hall.meal-plans.create'))->assertOk()->assertSee('Dishes in this plan')->assertSee('Add dish');

    $this->post(route('hall.meal-plans.store'), planPayload(['items' => [' Idly ', '', 'Sambar', 'idly', 'Kesari']]))
        ->assertRedirect(route('hall.meal-plans.index'));

    expect(MealPlan::first()->items)->toBe(['Idly', 'Sambar', 'Kesari']);
});

it('edits dishes; old plans show their description lines as dishes until re-saved', function () {
    $old = MealPlan::create(planPayload(['description' => "1. Idly\n- Vada\nCoffee"]));
    expect($old->dishList())->toBe(['Idly', 'Vada', 'Coffee']);

    $this->actingAs(icUser('admin'))->get(route('hall.meal-plans.edit', $old))->assertOk()
        ->assertSee('value="Vada"', false)->assertSee('value="Coffee"', false);

    $this->put(route('hall.meal-plans.update', $old), planPayload(['description' => 'Buffet', 'items' => ['Idly', 'Pongal', 'Coffee']]))
        ->assertRedirect();
    expect($old->fresh()->dishList())->toBe(['Idly', 'Pongal', 'Coffee']);
});

it('feeds the hall order final menu from the plan dishes', function () {
    $plan = MealPlan::create(planPayload(['items' => ['Idly', 'Kesari']]));
    $b = HallBooking::create([
        'booking_type' => 'food_only', 'created_by' => icUser('manager')->id, 'meal_plan_id' => $plan->id,
        'customer_name' => 'Vijay', 'customer_mobile' => '9876543210', 'event_type' => 'wedding',
        'booking_date' => now()->addDays(3)->toDateString(), 'start_time' => '18:30', 'end_time' => '22:00',
        'number_of_people' => 100, 'has_dinner' => true, 'hall_cost' => 0, 'total_amount' => 36000,
        'payment_status' => 'pending', 'status' => 'confirmed',
    ]);
    expect(collect(app(HallMenuService::class)->draftLines($b))->pluck('name')->all())->toBe(['Idly', 'Kesari']);
});

it('validates dish names', function () {
    $this->actingAs(icUser('admin'))->post(route('hall.meal-plans.store'), planPayload(['items' => [str_repeat('x', 151)]]))
        ->assertSessionHasErrors('items.0');
    expect(MealPlan::count())->toBe(0);
});

it('shows which recipe each dish will use and adds a missing dish to the recipes by name', function () {
    $admin = icUser('admin');
    $rice = icItem('Rice', 'kg');
    $mk = function (string $name, array $extra = [], bool $ingredients = true) use ($admin, $rice) {
        $r = Recipe::create($extra + ['name' => $name, 'yield_per_batch' => 100, 'yield_unit' => 'people', 'is_active' => true, 'created_by' => $admin->id]);
        if ($ingredients) {
            $r->ingredients()->create(['inventory_item_id' => $rice->id, 'ingredient_name' => 'Rice', 'quantity_per_batch' => 10, 'unit' => 'kg', 'sort_order' => 0]);
        }

        return $r;
    };
    $mk('Upma', ['verification_status' => 'verified', 'verified_by' => $admin->id, 'verified_at' => now()]);
    $mk('Poori', ['is_active' => false, 'verification_status' => 'needs_review']);
    $mk('Chicken Biryani', ['is_active' => false, 'verification_status' => 'needs_review']);
    $mk('Chicken 65', ['is_active' => false, 'verification_status' => 'needs_review']);
    $mk('Old Dish', ['is_active' => false, 'verification_status' => 'archived']);
    $ask = fn (array $names) => collect($this->postJson(route('hall.meal-plans.match-recipes'), ['names' => $names])->assertOk()->json('dishes'))->keyBy('name');

    $this->actingAs(icUser('manager'));
    $d = $ask(['upma', 'Rava Upma', 'poori', 'Biriyani', 'Chicken', 'Old Dish', 'Elaneer Payasam']);
    expect($d->map(fn ($m) => $m['state'])->all())->toBe(['upma' => 'ready', 'Rava Upma' => 'ready', 'poori' => 'unchecked',
        'Biriyani' => 'none', 'Chicken' => 'none', 'Old Dish' => 'none', 'Elaneer Payasam' => 'none'])
        ->and($d['Biriyani']['similar'])->toBe(['Chicken Biryani'])      // offered, never picked for the user
        ->and($d['Rava Upma']['recipe'])->toBe('Upma');

    $this->postJson(route('kitchen.recipes.quick'), ['name' => ' Elaneer  Payasam '])->assertCreated()->assertJsonPath('name', 'Elaneer Payasam');
    $this->postJson(route('kitchen.recipes.quick'), ['name' => 'elaneer payasam'])->assertOk();      // no second entry
    $this->postJson(route('kitchen.recipes.quick'), ['name' => 'Old Dish'])->assertStatus(422);
    $stub = Recipe::where('name', 'Elaneer Payasam')->sole();
    expect($stub->is_active)->toBeFalse()->and($stub->verification_status)->toBe('needs_review')
        ->and($ask(['Elaneer Payasam'])['Elaneer Payasam']['state'])->toBe('empty');
    $this->get(route('kitchen.recipes.show', $stub))->assertOk();
    $this->get(route('kitchen.recipes.edit', $stub))->assertOk();

    $this->actingAs(icUser('employee'))->postJson(route('kitchen.recipes.quick'), ['name' => 'X'])->assertForbidden();
    $this->postJson(route('hall.meal-plans.match-recipes'), ['names' => ['X']])->assertForbidden();
});

it('lets the starter import and AI fill in a name-only recipe instead of skipping the dish', function () {
    $admin = icUser('admin');
    $this->actingAs($admin);
    $lib = app(RecipeLibraryService::class);
    $stub = $lib->addNameOnly('Lemon Rice', $admin);
    expect($lib->findDuplicate('Lemon Rice')['exact'])->toBeNull();

    $full = $lib->createDraft(['name' => 'Lemon Rice', 'category' => null, 'cuisine' => null, 'food_type' => 'veg', 'description' => null, 'yield_per_batch' => 100, 'yield_unit' => 'people',
        'prep_time_minutes' => 10, 'cook_time_minutes' => 20, 'ingredients' => [['ingredient_name' => 'Rice', 'quantity_per_batch' => 10, 'unit' => 'kg']],
        'steps' => [['title' => 'Cook', 'instruction' => 'Cook the rice.']]], $admin, 'starter');
    expect($full->id)->toBe($stub->id)->and(Recipe::count())->toBe(1)->and($full->ingredients)->toHaveCount(1)
        ->and($lib->findDuplicate('Lemon Rice')['exact']?->id)->toBe($stub->id);
});
