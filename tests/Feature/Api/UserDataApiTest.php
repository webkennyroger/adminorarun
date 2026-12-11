<?php

use App\Models\User;
use App\Models\UserDocument;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->other = User::factory()->create();
});

test('requires authentication', function () {
    $this->getJson('/api/user/data/shoes')->assertUnauthorized();
    $this->putJson('/api/user/data/shoes', ['data' => [], 'updated_at' => '2026-12-01T10:00:00.000Z'])->assertUnauthorized();
});

test('returns an empty document when nothing was saved yet', function () {
    $this->actingAs($this->user, 'sanctum')->getJson('/api/user/data/shoes')
        ->assertOk()
        ->assertExactJson(['key' => 'shoes', 'data' => null, 'updated_at' => null]);
});

test('saves and reads back a document, keeping the version date with milliseconds', function () {
    $shoes = [['id' => '1', 'name' => 'Pegasus', 'currentKm' => 120.5]];

    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => $shoes, 'updated_at' => '2026-12-01T10:00:00.123Z'])
        ->assertOk()
        ->assertExactJson(['key' => 'shoes', 'data' => $shoes, 'updated_at' => '2026-12-01T10:00:00.123Z']);

    $this->actingAs($this->user, 'sanctum')->getJson('/api/user/data/shoes')
        ->assertOk()
        ->assertExactJson(['key' => 'shoes', 'data' => $shoes, 'updated_at' => '2026-12-01T10:00:00.123Z']);

    expect(UserDocument::where('user_id', $this->user->id)->count())->toBe(1);
});

test('accepts a client date with a time zone offset', function () {
    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/goals', ['data' => [], 'updated_at' => '2026-12-01T07:00:00.000-03:00'])
        ->assertOk()
        ->assertJsonPath('updated_at', '2026-12-01T10:00:00.000Z');
});

test('a newer write replaces the document and an empty list is a valid document', function () {
    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/goals', ['data' => [['id' => 'a']], 'updated_at' => '2026-12-01T10:00:00.000Z'])
        ->assertOk();

    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/goals', ['data' => [], 'updated_at' => '2026-12-01T10:00:05.000Z'])
        ->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('updated_at', '2026-12-01T10:00:05.000Z');

    expect(UserDocument::where('user_id', $this->user->id)->where('key', 'goals')->count())->toBe(1);
});

test('re-sending the same version is accepted', function () {
    $body = ['data' => [['id' => 'a']], 'updated_at' => '2026-12-01T10:00:00.000Z'];

    $this->actingAs($this->user, 'sanctum')->putJson('/api/user/data/saved_workouts', $body)->assertOk();
    $this->actingAs($this->user, 'sanctum')->putJson('/api/user/data/saved_workouts', $body)->assertOk();
});

test('an older version gets 409 with the server document and nothing is overwritten', function () {
    $server = [['id' => 'servidor']];
    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => $server, 'updated_at' => '2026-12-01T10:00:10.000Z'])
        ->assertOk();

    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => [['id' => 'antigo']], 'updated_at' => '2026-12-01T10:00:09.999Z'])
        ->assertStatus(409)
        ->assertExactJson(['key' => 'shoes', 'data' => $server, 'updated_at' => '2026-12-01T10:00:10.000Z']);

    $this->actingAs($this->user, 'sanctum')->getJson('/api/user/data/shoes')->assertJsonPath('data', $server);
});

test('a version far in the future is limited to now so it cannot lock out other devices', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => [], 'updated_at' => now()->addYears(5)->toIso8601String()])
        ->assertOk();

    expect(strtotime($response->json('updated_at')))->toBeLessThan(now()->addMinute()->getTimestamp());
});

test('documents are isolated between users', function () {
    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => [['id' => 'meu']], 'updated_at' => '2026-12-01T10:00:00.000Z'])
        ->assertOk();

    $this->actingAs($this->other, 'sanctum')->getJson('/api/user/data/shoes')
        ->assertOk()
        ->assertJsonPath('data', null);

    // O outro usuário grava com uma data mais antiga sem conflito: o documento é só dele.
    $this->actingAs($this->other, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => [['id' => 'dele']], 'updated_at' => '2026-11-01T10:00:00.000Z'])
        ->assertOk();

    $this->actingAs($this->user, 'sanctum')->getJson('/api/user/data/shoes')->assertJsonPath('data.0.id', 'meu');
});

test('a key outside the allow list is a 404', function () {
    $this->actingAs($this->user, 'sanctum')->getJson('/api/user/data/password')->assertNotFound();
    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/password', ['data' => [], 'updated_at' => '2026-12-01T10:00:00.000Z'])
        ->assertNotFound();

    expect(UserDocument::count())->toBe(0);
});

test('validates the body', function (array $body, string $field) {
    $this->actingAs($this->user, 'sanctum')->putJson('/api/user/data/shoes', $body)
        ->assertStatus(422)
        ->assertJsonValidationErrors($field);
})->with([
    'without data' => [['updated_at' => '2026-12-01T10:00:00.000Z'], 'data'],
    'data that is not a list or object' => [['data' => 'texto', 'updated_at' => '2026-12-01T10:00:00.000Z'], 'data'],
    'without a version date' => [['data' => []], 'updated_at'],
    'invalid version date' => [['data' => [], 'updated_at' => 'ontem'], 'updated_at'],
]);

test('rejects a document over the size limit', function () {
    $big = [['blob' => str_repeat('a', UserDocument::MAX_BYTES)]];

    $this->actingAs($this->user, 'sanctum')
        ->putJson('/api/user/data/shoes', ['data' => $big, 'updated_at' => '2026-12-01T10:00:00.000Z'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('data');

    expect(UserDocument::count())->toBe(0);
});

test('documents are removed with the account', function () {
    UserDocument::create(['user_id' => $this->user->id, 'key' => 'shoes', 'data' => [['id' => '1']], 'updated_at' => now()]);
    UserDocument::create(['user_id' => $this->other->id, 'key' => 'shoes', 'data' => [], 'updated_at' => now()]);
    $token = $this->user->createToken('auth_token')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/user', ['password' => 'password'])->assertOk();

    expect(UserDocument::where('user_id', $this->user->id)->count())->toBe(0);
    expect(UserDocument::where('user_id', $this->other->id)->count())->toBe(1);
});
