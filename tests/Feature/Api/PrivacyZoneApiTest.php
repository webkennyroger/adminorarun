<?php

use App\Models\Activity;
use App\Models\User;
use App\Support\PrivacyZone;

function zoneRoute(int $count = 200): array
{
    $points = [];
    for ($i = 0; $i < $count; $i++) {
        $points[] = ['lat' => -23.5 + $i * 0.0001, 'lng' => -46.6, 't' => 1000 + $i];
    }

    return $points;
}

function zoneActivity(User $owner, string $privacy = 'public'): Activity
{
    return Activity::factory()->create([
        'user_id' => $owner->id,
        'privacy' => $privacy,
        'feed_type' => 'community',
        'polylines' => ['points' => zoneRoute(), 'summary_polyline' => 'abc'],
    ]);
}

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
});

test('the owner receives the full route in the feed and on the profile', function () {
    zoneActivity($this->owner);

    $feed = $this->actingAs($this->owner, 'sanctum')->getJson('/api/activities?feed=personal')->assertOk();
    expect($feed->json('data.0.routePoints'))->toHaveCount(200);

    $profile = $this->actingAs($this->owner, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();
    expect($profile->json('data.activities.0.routePoints'))->toHaveCount(200);
});

test('a third party receives the route without the first and last 200 m', function () {
    zoneActivity($this->owner);
    $full = zoneRoute();

    $feed = $this->actingAs($this->other, 'sanctum')->getJson('/api/activities?feed=community')->assertOk();
    $points = $feed->json('data.0.routePoints');

    expect($points)->not->toBeEmpty()->and(count($points))->toBeLessThan(200);
    expect(PrivacyZone::haversineMeters($full[0]['lat'], $full[0]['lng'], $points[0]['lat'], $points[0]['lng']))->toBeGreaterThanOrEqual(200);

    $profile = $this->actingAs($this->other, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();
    expect($profile->json('data.activities.0.routePoints'))->toBe($points);
});

test('a short route is delivered empty to third parties', function () {
    Activity::factory()->create([
        'user_id' => $this->owner->id,
        'privacy' => 'public',
        'polylines' => ['points' => zoneRoute(20)],
    ]);

    $profile = $this->actingAs($this->other, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();

    expect($profile->json('data.activities.0.routePoints'))->toBe([]);
});

test('an admin receives the full route', function () {
    zoneActivity($this->owner);
    $admin = User::factory()->create();
    $admin->profile->update(['role' => 'admin']);

    $profile = $this->actingAs($admin, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();

    expect($profile->json('data.activities.0.routePoints'))->toHaveCount(200);
});
