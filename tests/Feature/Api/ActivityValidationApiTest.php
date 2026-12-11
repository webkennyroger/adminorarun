<?php

use App\Models\Activity;
use App\Models\Post;
use App\Models\User;

function activityPayload(array $extra = []): array
{
    return $extra + [
        'id' => 'local-1',
        'activityTitle' => 'Corrida',
        'sport' => 'run',
        'createdAt' => '2026-12-01T10:00:00Z',
        'distanceInMeters' => 5000,
        'durationInSeconds' => 1500,
    ];
}

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('stores an activity with valid route points, tags and media', function () {
    $friend = User::factory()->create();

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities', activityPayload([
            'routePoints' => [['lat' => -23.5, 'lng' => -46.6], ['lat' => -23.6, 'lng' => -46.7]],
            'taggedPartnerIds' => [(string) $friend->id],
            'mediaPaths' => ['https://example.com/a.jpg'],
        ]))
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Activity::where('user_id', $this->user->id)->count())->toBe(1);
});

test('rejects route points beyond the limit', function () {
    $points = array_fill(0, 20001, ['lat' => 1, 'lng' => 1]);

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities', activityPayload(['routePoints' => $points]))
        ->assertStatus(422)
        ->assertJsonValidationErrorFor('routePoints', 'errors');
});

test('rejects too many or unknown tagged partners', function () {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities', activityPayload(['taggedPartnerIds' => range(1, 21)]))
        ->assertStatus(422)
        ->assertJsonValidationErrorFor('taggedPartnerIds', 'errors');

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities', activityPayload(['taggedPartnerIds' => [999999]]))
        ->assertStatus(422)
        ->assertJsonValidationErrorFor('taggedPartnerIds.0', 'errors');
});

test('rejects too many or too long media paths', function () {
    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities', activityPayload(['mediaPaths' => array_fill(0, 11, 'a.jpg')]))
        ->assertStatus(422)
        ->assertJsonValidationErrorFor('mediaPaths', 'errors');

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/activities', activityPayload(['mediaPaths' => [str_repeat('a', 501)]]))
        ->assertStatus(422)
        ->assertJsonValidationErrorFor('mediaPaths.0', 'errors');
});

test('comment body has a maximum length on create and update', function () {
    $post = Post::factory()->create();

    $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/posts/{$post->id}/comments", ['body' => str_repeat('a', 2001)])
        ->assertStatus(422)
        ->assertJsonValidationErrors('body');

    $created = $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/posts/{$post->id}/comments", ['body' => str_repeat('a', 2000)])
        ->assertSuccessful();

    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/comments/'.$created->json('data.id'), ['body' => str_repeat('a', 2001)])
        ->assertStatus(422)
        ->assertJsonValidationErrors('body');
});

test('routes without a controller method were removed', function () {
    $activity = Activity::factory()->create(['user_id' => $this->user->id]);

    foreach ([
        ['get', "/api/activities/{$activity->id}"],
        ['post', "/api/activities/{$activity->id}/vote"],
        ['post', '/api/activities/sync'],
    ] as [$method, $uri]) {
        expect($this->actingAs($this->user, 'sanctum')->json($method, $uri)->status())->toBeIn([404, 405]);
    }

    // Toda rota registrada aponta para um método que existe.
    foreach (app('router')->getRoutes() as $route) {
        $action = $route->getAction('uses');
        if (is_string($action) && str_contains($action, '@')) {
            [$class, $method] = explode('@', $action);
            expect(method_exists($class, $method))->toBeTrue("{$route->uri()} -> {$action}");
        }
    }
});
