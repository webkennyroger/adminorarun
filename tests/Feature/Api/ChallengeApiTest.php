<?php

use App\Models\Activity;
use App\Models\Challenge;
use App\Models\User;

test('user can join a challenge via api', function () {
    $user = User::factory()->create();
    $challenge = Challenge::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->postJson("/api/challenges/{$challenge->id}/join");

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('is_joined', true);

    expect($user->challenges()->where('challenges.id', $challenge->id)->exists())->toBeTrue();
});

test('joining a challenge twice does not duplicate the pivot row', function () {
    $user = User::factory()->create();
    $challenge = Challenge::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson("/api/challenges/{$challenge->id}/join");
    $this->actingAs($user, 'sanctum')->postJson("/api/challenges/{$challenge->id}/join");

    expect($user->challenges()->where('challenges.id', $challenge->id)->count())->toBe(1);
});

test('user can leave a joined challenge via api', function () {
    $user = User::factory()->create();
    $challenge = Challenge::factory()->create();
    $user->challenges()->attach($challenge->id, ['progress' => 0, 'status' => 'joined']);

    $response = $this->actingAs($user, 'sanctum')
        ->postJson("/api/challenges/{$challenge->id}/leave");

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('is_joined', false);

    expect($user->challenges()->where('challenges.id', $challenge->id)->exists())->toBeFalse();
});

test('active challenges endpoint only returns non-completed joined challenges', function () {
    $user = User::factory()->create();
    $active = Challenge::factory()->ongoing()->create();
    $completed = Challenge::factory()->ongoing()->create();
    $user->challenges()->attach($active->id, ['progress' => 0, 'status' => 'joined']);
    $user->challenges()->attach($completed->id, ['progress' => 100, 'status' => 'completed']);

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/active');

    $response->assertStatus(200);
    $ids = collect($response->json('data'))->pluck('id');
    expect($ids)->toContain($active->id);
    expect($ids)->not->toContain($completed->id);
});

test('available challenges returns zero progress for a joined challenge without a km goal', function () {
    $user = User::factory()->create();
    $zeroGoal = Challenge::factory()->ongoing()->create(['goal_km' => 0]);
    $normal = Challenge::factory()->ongoing()->create(['goal_km' => 100]);
    $user->challenges()->attach([$zeroGoal->id, $normal->id], ['progress' => 0, 'status' => 'joined']);
    Activity::factory()->for($user)->create(['distance' => 25000, 'start_time' => now()->subDay()]);

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/available');

    $response->assertStatus(200);
    $data = collect($response->json('data'))->keyBy('id');
    expect($data[$zeroGoal->id]['progress'])->toBe(0)
        ->and($data[$zeroGoal->id]['tier'])->toBe('PADRÃO')
        ->and($data[$zeroGoal->id]['current_km'])->toBe(25)
        ->and($data[$normal->id]['progress'])->toBe(25)
        ->and($data[$normal->id]['current_km'])->toBe(25);
});

test('active challenges returns zero progress for a joined challenge without a km goal', function () {
    $user = User::factory()->create();
    $zeroGoal = Challenge::factory()->ongoing()->create(['goal_km' => 0]);
    $normal = Challenge::factory()->ongoing()->create(['goal_km' => 100]);
    $user->challenges()->attach([$zeroGoal->id, $normal->id], ['progress' => 0, 'status' => 'joined']);
    Activity::factory()->for($user)->create(['distance' => 25000, 'start_time' => now()->subDay()]);

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/active');

    $response->assertStatus(200);
    $data = collect($response->json('data'))->keyBy('id');
    expect($data[$zeroGoal->id]['progress'])->toBe(0)
        ->and($data[$normal->id]['progress'])->toBe(25);
});

test('o tempo restante do desafio inclui os dias e os campos numericos', function () {
    Carbon\Carbon::setTestNow(Carbon\Carbon::parse('2026-12-14 12:00:00'));
    $user = User::factory()->create();
    $challenge = Challenge::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);

    $data = collect($this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/available')->assertOk()->json('data'))
        ->keyBy('id')[$challenge->id];

    // Do dia 14 as 12:00 ate o fim do dia 31 (23:59:59): 17 dias, 11:59:59.
    expect($data['time_remaining'])->toBe('17d 11:59:59')
        ->and($data['days_remaining'])->toBe(17)
        ->and($data['seconds_remaining'])->toBe(17 * 86400 + 11 * 3600 + 59 * 60 + 59);

    Carbon\Carbon::setTestNow();
});

test('o tempo restante conta ate o fim do ultimo dia do desafio', function () {
    Carbon\Carbon::setTestNow(Carbon\Carbon::parse('2026-12-14 20:00:00'));
    $user = User::factory()->create();
    $challenge = Challenge::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-15']);

    $data = collect($this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/available')->assertOk()->json('data'))
        ->keyBy('id')[$challenge->id];

    expect($data['time_remaining'])->toBe('1d 03:59:59')
        ->and($data['days_remaining'])->toBe(1);
    Carbon\Carbon::setTestNow();
});

test('o desafio expoe image_url absoluta ou nulo sem imagem', function () {
    $user = User::factory()->create();
    $withImage = Challenge::factory()->ongoing()->create(['image' => 'challenges/capa.jpg']);
    $without = Challenge::factory()->ongoing()->create(['image' => null]);
    $user->challenges()->attach($withImage->id, ['progress' => 0, 'status' => 'joined']);

    $available = collect($this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/available')->json('data'))->keyBy('id');
    $active = collect($this->actingAs($user, 'sanctum')->getJson('/api/stats/challenges/active')->json('data'))->keyBy('id');

    expect($available[$withImage->id]['image_url'])->toBe(asset('storage/challenges/capa.jpg'))
        ->and($available[$without->id]['image_url'])->toBeNull()
        ->and($active[$withImage->id]['image_url'])->toBe(asset('storage/challenges/capa.jpg'));
});

test('a temporada do nivel e derivada da data e nao fixa', function () {
    Carbon\Carbon::setTestNow(Carbon\Carbon::parse('2026-12-14 12:00:00'));
    $user = User::factory()->create();

    $data = $this->actingAs($user, 'sanctum')->getJson('/api/stats/tier')->assertOk()->json('data');

    expect($data['season'])->toBe('12')->and($data['season_year'])->toBe(2026);
    Carbon\Carbon::setTestNow();
});

test('o ranking do desafio ordena por progresso e oculta banidos e bloqueados', function () {
    $viewer = User::factory()->create();
    $top = User::factory()->create();
    $mid = User::factory()->create();
    $banned = User::factory()->create();
    $blocked = User::factory()->create();
    $outsider = User::factory()->create();
    $challenge = Challenge::factory()->ongoing()->create(['goal_km' => 100]);

    $banned->profile->update(['status' => 'banned']);
    $viewer->blockedUsers()->attach($blocked->id);

    foreach ([$viewer, $top, $mid, $banned, $blocked] as $participant) {
        $participant->challenges()->attach($challenge->id, ['progress' => 0, 'status' => 'joined']);
    }
    Activity::factory()->for($top)->create(['distance' => 60000, 'start_time' => now()->subDays(2)]);
    Activity::factory()->for($mid)->create(['distance' => 30000, 'start_time' => now()->subDays(2)]);
    Activity::factory()->for($banned)->create(['distance' => 90000, 'start_time' => now()->subDays(2)]);
    Activity::factory()->for($blocked)->create(['distance' => 80000, 'start_time' => now()->subDays(2)]);
    Activity::factory()->for($outsider)->create(['distance' => 95000, 'start_time' => now()->subDays(2)]);

    $response = $this->actingAs($viewer, 'sanctum')->getJson("/api/challenges/{$challenge->id}/ranking")->assertOk();

    expect($response->json('data.*.id'))->toBe([$top->id, $mid->id, $viewer->id])
        ->and($response->json('data.0'))->toMatchArray(['rank' => 1, 'current_km' => 60, 'progress' => 60, 'is_me' => false])
        ->and($response->json('data.2.is_me'))->toBeTrue()
        ->and($response->json('pagination.total'))->toBe(3);
});

test('o ranking do desafio e paginado', function () {
    $viewer = User::factory()->create();
    $challenge = Challenge::factory()->ongoing()->create();
    foreach (User::factory()->count(3)->create() as $participant) {
        $participant->challenges()->attach($challenge->id, ['progress' => 0, 'status' => 'joined']);
    }

    $page2 = $this->actingAs($viewer, 'sanctum')->getJson("/api/challenges/{$challenge->id}/ranking?per_page=2&page=2")->assertOk();

    expect($page2->json('data'))->toHaveCount(1)
        ->and($page2->json('data.0.rank'))->toBe(3)
        ->and($page2->json('pagination.last_page'))->toBe(2);
});
