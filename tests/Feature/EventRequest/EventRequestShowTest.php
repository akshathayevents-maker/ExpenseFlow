<?php

use App\Models\EventRequest;
use App\Services\EventRequest\EventRequestTokenService;

function ersReq(array $a = []): EventRequest
{
    return EventRequest::forceCreate(array_merge([
        'client_name' => 'Ravi Kumar', 'client_mobile' => '9876543210', 'event_name' => 'Wedding lunch',
        'event_date' => now('Asia/Kolkata')->addDays(5)->toDateString(), 'meal_type' => 'lunch', 'guest_count' => 150,
        'menu_type' => 'veg', 'status' => 'submitted', 'per_person_cost' => 300, 'estimated_total' => 45000,
    ], $a));
}

it('shows the key facts and the decision buttons while a request waits for review', function (string $status) {
    $er = ersReq(['status' => $status]);

    $this->actingAs(icUser('admin'))->get(route('admin.event-requests.show', $er))->assertOk()
        ->assertSee('Wedding lunch')->assertSee('Ravi Kumar')->assertSee('₹45,000')->assertSee('In 5 days')
        ->assertSee('id="approveForm"', false)->assertSee('id="rejectModal"', false)->assertSee('id="needChangesModal"', false)
        ->assertDontSee('return confirm(', false);
})->with(['submitted', 'under_review', 'resubmitted']);

it('opens an empty draft and offers the customer link instead of a decision', function () {
    $er = ersReq(['status' => 'draft', 'event_name' => null, 'event_date' => null, 'guest_count' => null, 'meal_type' => null,
        'menu_type' => null, 'per_person_cost' => 0, 'estimated_total' => 0]);
    $show = route('admin.event-requests.show', $er);
    $this->actingAs(icUser('manager'));

    $this->get($show)->assertOk()->assertSee('Not set yet')->assertSee('The customer link is off')->assertDontSee('id="approveForm"', false);

    $token = app(EventRequestTokenService::class)->issue($er);
    $this->get($show)->assertOk()->assertSee('Send the link to the customer')
        ->assertSee(route('event-request.public.show', $token->token))->assertSee('https://wa.me/919876543210?text=', false);
});

it('shows the reason on rejected and sent-back requests', function (string $status) {
    $er = ersReq(['status' => $status, 'admin_comment' => 'Hall is full that day']);

    $this->actingAs(icUser('admin'))->get(route('admin.event-requests.show', $er))->assertOk()
        ->assertSee('Hall is full that day')->assertDontSee('id="approveForm"', false);
})->with(['rejected', 'need_changes']);

it('says why a save failed', function () {
    $er = ersReq();
    $show = route('admin.event-requests.show', $er);

    $this->actingAs(icUser('admin'))->from($show)->followingRedirects()
        ->put(route('admin.event-requests.update', $er), ['client_name' => 'Ravi', 'client_mobile' => '123'])
        ->assertOk()->assertSee('Not saved.');
});

it('is closed to employees', function () {
    $this->actingAs(icUser())->get(route('admin.event-requests.show', ersReq()))->assertForbidden();
});
