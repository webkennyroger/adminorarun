<?php

use App\Models\Club;
use App\Models\ClubEvent;
use App\Models\ClubEventAttendee;
use App\Models\User;

function clubWithRole(string $role, array $clubAttributes = []): array
{
    $user = User::factory()->create();
    $club = Club::factory()->create($clubAttributes);
    $club->members()->attach($user->id, ['role' => $role]);

    return [$user, $club];
}

function eventPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Treino de sábado',
        'description' => 'Trote leve com o grupo',
        'starts_at' => now()->addDays(2)->toIso8601String(),
        'location_name' => 'Parque Ibirapuera',
        'latitude' => -23.5874,
        'longitude' => -46.6576,
        'distance_km' => 6.5,
        'pace_note' => '6:00 min/km',
    ], $overrides);
}

function confirm(ClubEvent $event, User $user, string $status = 'going'): ClubEventAttendee
{
    return ClubEventAttendee::factory()->create([
        'club_event_id' => $event->id,
        'user_id' => $user->id,
        'status' => $status,
    ]);
}

// --- Authentication / 404 ---

test('every club event route requires authentication', function () {
    $club = Club::factory()->create();
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->getJson("/api/clubs/{$club->id}/events")->assertStatus(401);
    $this->postJson("/api/clubs/{$club->id}/events", eventPayload())->assertStatus(401);
    $this->putJson("/api/club-events/{$event->id}", ['title' => 'x'])->assertStatus(401);
    $this->deleteJson("/api/club-events/{$event->id}")->assertStatus(401);
    $this->postJson("/api/club-events/{$event->id}/rsvp")->assertStatus(401);
    $this->postJson("/api/club-events/{$event->id}/check-in")->assertStatus(401);
});

test('unknown clubs and events return 404', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')->getJson('/api/clubs/999/events')->assertStatus(404);
    $this->actingAs($user, 'sanctum')->postJson('/api/clubs/999/events', eventPayload())->assertStatus(404);
    $this->actingAs($user, 'sanctum')->putJson('/api/club-events/999', ['title' => 'x'])->assertStatus(404);
    $this->actingAs($user, 'sanctum')->deleteJson('/api/club-events/999')->assertStatus(404);
    $this->actingAs($user, 'sanctum')->postJson('/api/club-events/999/rsvp')->assertStatus(404);
    $this->actingAs($user, 'sanctum')->postJson('/api/club-events/999/check-in')->assertStatus(404);
});

test('events of a deleted club are not reachable', function () {
    [$user, $club] = clubWithRole('creator');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);
    $club->delete();

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")->assertStatus(404);
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/rsvp")->assertStatus(404);
});

// --- Listing ---

test('index lists upcoming events ordered with going_count and is_going', function () {
    [$user, $club] = clubWithRole('member');
    $other = User::factory()->create();
    $later = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->addDays(5), 'title' => 'Depois']);
    $sooner = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->addDays(1), 'title' => 'Antes']);
    ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->subDays(2), 'title' => 'Passado']);
    confirm($sooner, $user);
    confirm($sooner, $other);
    confirm($later, $other, 'checked_in');

    $response = $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events");

    $response->assertOk()
        ->assertJsonPath('is_member', true)
        ->assertJsonPath('can_manage', false)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.title', 'Antes')
        ->assertJsonPath('data.0.going_count', 2)
        ->assertJsonPath('data.0.is_going', true)
        ->assertJsonPath('data.0.can_manage', false)
        ->assertJsonPath('data.1.title', 'Depois')
        ->assertJsonPath('data.1.going_count', 1)
        ->assertJsonPath('data.1.is_going', false);
});

test('index keeps events that started less than 3 hours ago', function () {
    [$user, $club] = clubWithRole('member');
    ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->subHours(2)]);
    ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->subHours(4)]);

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")
        ->assertOk()->assertJsonCount(1, 'data');
});

test('index only returns the events of the requested club', function () {
    [$user, $club] = clubWithRole('member');
    ClubEvent::factory()->create(['club_id' => $club->id]);
    ClubEvent::factory()->create();

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")
        ->assertOk()->assertJsonCount(1, 'data');
});

test('index shows cancelled events with their status', function () {
    [$user, $club] = clubWithRole('member');
    ClubEvent::factory()->create(['club_id' => $club->id, 'status' => 'cancelled']);

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")
        ->assertOk()->assertJsonPath('data.0.status', 'cancelled');
});

test('a non member can see the events of a public club but not manage them', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['is_public' => true]);
    ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")
        ->assertOk()
        ->assertJsonPath('is_member', false)
        ->assertJsonPath('can_manage', false)
        ->assertJsonCount(1, 'data');
});

test('a non member cannot see the events of a private club', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['is_public' => false]);
    ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")->assertStatus(403);
});

test('a member of a private club can see its events', function () {
    [$user, $club] = clubWithRole('member', ['is_public' => false]);
    ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/events")
        ->assertOk()->assertJsonCount(1, 'data');
});

// --- Create ---

test('the club creator and admins can create an event', function (string $role) {
    [$user, $club] = clubWithRole($role);

    $response = $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/events", eventPayload());

    $response->assertStatus(201)
        ->assertJsonPath('title', 'Treino de sábado')
        ->assertJsonPath('status', 'scheduled')
        ->assertJsonPath('going_count', 0)
        ->assertJsonPath('is_going', false)
        ->assertJsonPath('can_manage', true);
    $this->assertDatabaseHas('club_events', [
        'club_id' => $club->id,
        'creator_id' => $user->id,
        'location_name' => 'Parque Ibirapuera',
    ]);
})->with(['creator', 'admin']);

test('a plain member cannot create an event', function () {
    [$user, $club] = clubWithRole('member');

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/events", eventPayload())->assertStatus(403);
    expect(ClubEvent::count())->toBe(0);
});

test('an outsider cannot create an event', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/events", eventPayload())->assertStatus(403);
});

test('creating an event stores the start time in the application timezone', function () {
    [$user, $club] = clubWithRole('creator');
    $startsAt = now()->addDays(2)->setTime(9, 30)->utc();

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/events", eventPayload([
        'starts_at' => $startsAt->toIso8601String(),
    ]))->assertStatus(201);

    expect(ClubEvent::first()->starts_at->equalTo($startsAt))->toBeTrue();
});

test('creating an event validates the payload', function (array $overrides, string $field) {
    [$user, $club] = clubWithRole('creator');

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/events", eventPayload($overrides))
        ->assertStatus(422)->assertJsonValidationErrors($field);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'missing location' => [['location_name' => ''], 'location_name'],
    'past start' => [['starts_at' => '2020-01-01 06:00:00'], 'starts_at'],
    'invalid start' => [['starts_at' => 'amanhã'], 'starts_at'],
    'latitude out of range' => [['latitude' => 91], 'latitude'],
    'longitude out of range' => [['longitude' => -181], 'longitude'],
    'latitude without longitude' => [['longitude' => null], 'longitude'],
    'negative distance' => [['distance_km' => -1], 'distance_km'],
]);

test('an event can be created without coordinates, distance or pace', function () {
    [$user, $club] = clubWithRole('creator');

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/events", [
        'title' => 'Treino livre',
        'starts_at' => now()->addDay()->toIso8601String(),
        'location_name' => 'Praça central',
    ])->assertStatus(201)->assertJsonPath('latitude', null);
});

// --- Update / delete ---

test('the event author and club admins can update an event', function () {
    [$admin, $club] = clubWithRole('admin');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($admin, 'sanctum')->putJson("/api/club-events/{$event->id}", ['title' => 'Novo título'])
        ->assertOk()->assertJsonPath('title', 'Novo título');
    expect($event->fresh()->title)->toBe('Novo título');
});

test('a plain member cannot update or delete an event of someone else', function () {
    [$member, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($member, 'sanctum')->putJson("/api/club-events/{$event->id}", ['title' => 'Hack'])->assertStatus(403);
    $this->actingAs($member, 'sanctum')->deleteJson("/api/club-events/{$event->id}")->assertStatus(403);
    expect($event->fresh()->title)->not->toBe('Hack');
});

test('an outsider cannot update or delete an event', function () {
    $outsider = User::factory()->create();
    $event = ClubEvent::factory()->create();

    $this->actingAs($outsider, 'sanctum')->putJson("/api/club-events/{$event->id}", ['title' => 'Hack'])->assertStatus(403);
    $this->actingAs($outsider, 'sanctum')->deleteJson("/api/club-events/{$event->id}")->assertStatus(403);
});

test('an event author who is still a member can update it', function () {
    [$member, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'creator_id' => $member->id]);

    $this->actingAs($member, 'sanctum')->putJson("/api/club-events/{$event->id}", ['title' => 'Meu treino'])->assertOk();
});

test('an event author who left the club cannot update it', function () {
    $author = User::factory()->create();
    $club = Club::factory()->create();
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'creator_id' => $author->id]);

    $this->actingAs($author, 'sanctum')->putJson("/api/club-events/{$event->id}", ['title' => 'x'])->assertStatus(403);
});

test('updating validates the payload and rejects cancelled events', function () {
    [$admin, $club] = clubWithRole('admin');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);
    $cancelled = ClubEvent::factory()->create(['club_id' => $club->id, 'status' => 'cancelled']);

    $this->actingAs($admin, 'sanctum')->putJson("/api/club-events/{$event->id}", ['title' => ''])
        ->assertStatus(422)->assertJsonValidationErrors('title');
    $this->actingAs($admin, 'sanctum')->putJson("/api/club-events/{$event->id}", ['starts_at' => '2020-01-01 06:00:00'])
        ->assertStatus(422)->assertJsonValidationErrors('starts_at')
        ->assertJsonPath('errors.starts_at.0', 'O treino precisa ser marcado para uma data e hora futuras.');
    $this->actingAs($admin, 'sanctum')->postJson("/api/clubs/{$club->id}/events", [])
        ->assertStatus(422)
        ->assertJsonPath('errors.title.0', fn ($message) => str_contains($message, 'título') && ! str_contains($message, 'title'));
    $this->actingAs($admin, 'sanctum')->putJson("/api/club-events/{$cancelled->id}", ['title' => 'x'])->assertStatus(422);
});

test('deleting an event without confirmations removes it', function () {
    [$admin, $club] = clubWithRole('admin');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($admin, 'sanctum')->deleteJson("/api/club-events/{$event->id}")->assertOk();
    $this->assertDatabaseMissing('club_events', ['id' => $event->id]);
});

test('deleting an event with confirmations cancels it and keeps the attendees', function () {
    [$admin, $club] = clubWithRole('admin');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);
    confirm($event, User::factory()->create());

    $this->actingAs($admin, 'sanctum')->deleteJson("/api/club-events/{$event->id}")
        ->assertOk()->assertJsonPath('status', 'cancelled')->assertJsonPath('going_count', 1);
    expect($event->fresh()->status)->toBe('cancelled');
    expect($event->attendees()->count())->toBe(1);
});

// --- RSVP ---

test('a member can toggle their rsvp and the counts follow', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);
    confirm($event, User::factory()->create());

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/rsvp")
        ->assertOk()->assertJsonPath('is_going', true)->assertJsonPath('going_count', 2);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/rsvp")
        ->assertOk()->assertJsonPath('is_going', false)->assertJsonPath('going_count', 1);
});

test('rsvp is not duplicated and is limited to the user', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/rsvp")->assertOk();

    expect(ClubEventAttendee::where('club_event_id', $event->id)->where('user_id', $user->id)->count())->toBe(1);
});

test('only club members can rsvp', function () {
    $outsider = User::factory()->create();
    $event = ClubEvent::factory()->create();

    $this->actingAs($outsider, 'sanctum')->postJson("/api/club-events/{$event->id}/rsvp")->assertStatus(403);
    expect(ClubEventAttendee::count())->toBe(0);
});

test('rsvp is rejected for cancelled and past events but a confirmation can be withdrawn', function () {
    [$user, $club] = clubWithRole('member');
    $cancelled = ClubEvent::factory()->create(['club_id' => $club->id, 'status' => 'cancelled']);
    $past = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->subHours(4)]);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$cancelled->id}/rsvp")->assertStatus(422);
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$past->id}/rsvp")->assertStatus(422);

    confirm($cancelled, $user);
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$cancelled->id}/rsvp")
        ->assertOk()->assertJsonPath('is_going', false);
});

test('a runner who already checked in cannot withdraw', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);
    confirm($event, $user, 'checked_in');

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/rsvp")->assertStatus(422);
    expect($event->attendees()->count())->toBe(1);
});

// --- Check-in ---

test('check-in works inside the window for a confirmed runner', function (int $minutesFromStart) {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->subMinutes($minutesFromStart)]);
    confirm($event, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")
        ->assertOk()->assertJsonPath('is_checked_in', true)->assertJsonPath('going_count', 1);
    expect(ClubEventAttendee::first()->status)->toBe('checked_in');
})->with([
    'one hour before' => -55,
    'at the start' => 0,
    'almost three hours after' => 175,
]);

test('check-in is rejected outside the window', function (int $minutesFromStart) {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()->subMinutes($minutesFromStart)]);
    confirm($event, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")->assertStatus(422);
    expect(ClubEventAttendee::first()->status)->toBe('going');
})->with([
    'too early' => -65,
    'too late' => 185,
]);

test('check-in requires a prior rsvp', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()]);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")->assertStatus(403);
    expect(ClubEventAttendee::count())->toBe(0);
});

test('check-in is rejected for cancelled events', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now(), 'status' => 'cancelled']);
    confirm($event, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")->assertStatus(422);
});

test('check-in is accepted close to the meeting point', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create([
        'club_id' => $club->id, 'starts_at' => now(), 'latitude' => -23.5874, 'longitude' => -46.6576,
    ]);
    confirm($event, $user);

    // About 220 m north of the point.
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in", ['lat' => -23.5854, 'lng' => -46.6576])
        ->assertOk()->assertJsonPath('is_checked_in', true);
});

test('check-in is rejected far from the meeting point', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create([
        'club_id' => $club->id, 'starts_at' => now(), 'latitude' => -23.5874, 'longitude' => -46.6576,
    ]);
    confirm($event, $user);

    // About 670 m north of the point.
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in", ['lat' => -23.5814, 'lng' => -46.6576])
        ->assertStatus(422);
    expect(ClubEventAttendee::first()->status)->toBe('going');
});

test('check-in without a position is accepted and without event coordinates ignores the position', function () {
    [$user, $club] = clubWithRole('member');
    $withPoint = ClubEvent::factory()->create([
        'club_id' => $club->id, 'starts_at' => now(), 'latitude' => -23.5874, 'longitude' => -46.6576,
    ]);
    $withoutPoint = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()]);
    confirm($withPoint, $user);
    confirm($withoutPoint, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$withPoint->id}/check-in")->assertOk();
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$withoutPoint->id}/check-in", ['lat' => 10, 'lng' => 10])->assertOk();
});

test('check-in validates the coordinates', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()]);
    confirm($event, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in", ['lat' => 120, 'lng' => 0])
        ->assertStatus(422)->assertJsonValidationErrors('lat');
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in", ['lat' => 10])
        ->assertStatus(422)->assertJsonValidationErrors('lng');
});

test('checking in twice is harmless', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()]);
    confirm($event, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")->assertOk();
    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")->assertOk();
    expect($event->attendees()->count())->toBe(1);
});

test('rsvps and check-ins of other events are isolated', function () {
    [$user, $club] = clubWithRole('member');
    $event = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()]);
    $other = ClubEvent::factory()->create(['club_id' => $club->id, 'starts_at' => now()]);
    confirm($other, $user);

    $this->actingAs($user, 'sanctum')->postJson("/api/club-events/{$event->id}/check-in")->assertStatus(403);
    expect(ClubEventAttendee::where('club_event_id', $other->id)->first()->status)->toBe('going');
});

test('deleting a club cascades to its events and attendees', function () {
    $club = Club::factory()->create();
    $event = ClubEvent::factory()->create(['club_id' => $club->id]);
    confirm($event, User::factory()->create());

    $club->forceDelete();

    expect(ClubEvent::count())->toBe(0);
    expect(ClubEventAttendee::count())->toBe(0);
});
