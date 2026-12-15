<?php

use App\Models\Activity;
use App\Models\User;
use Carbon\Carbon;

afterEach(fn () => Carbon::setTestNow());

test('o perfil de outro usuario traz a capa, o plano real e a distancia total em km', function () {
    $viewer = User::factory()->create();
    $owner = User::factory()->create();
    $owner->profile->update(['cover_image' => 'covers/capa.jpg', 'plan' => 'annual']);
    Activity::factory()->for($owner)->create(['distance' => 5000, 'start_time' => now()->subDays(20)]);
    Activity::factory()->for($owner)->create(['distance' => 2500, 'start_time' => now()->subDays(21)]);

    $response = $this->actingAs($viewer, 'sanctum')->getJson("/api/users/{$owner->id}")->assertOk();

    expect($response->json('data.user.cover_url'))->toBe(asset('storage/covers/capa.jpg'))
        ->and($response->json('data.user.is_pro'))->toBeTrue()
        ->and($response->json('data.stats.total_distance_km'))->toBe(7.5);
});

test('o perfil sem capa devolve cover_url vazio e plano free nao e pro', function () {
    $viewer = User::factory()->create();
    $owner = User::factory()->create();

    $response = $this->actingAs($viewer, 'sanctum')->getJson("/api/users/{$owner->id}")->assertOk();

    expect($response->json('data.user.cover_url'))->toBe('')
        ->and($response->json('data.user.is_pro'))->toBeFalse();
});

test('as conquistas tem ids unicos e textos legiveis', function () {
    $viewer = User::factory()->create();
    $owner = User::factory()->create();
    Activity::factory()->count(41)->for($owner)->create(['start_time' => now()->subDays(40)]);

    $achievements = $this->actingAs($viewer, 'sanctum')->getJson("/api/users/{$owner->id}")
        ->assertOk()->json('data.achievements');

    $items = collect($achievements['achievements']);
    expect($items->pluck('id')->unique())->toHaveCount($items->count())
        ->and($achievements['total_count'])->toBe(41)
        ->and($achievements['unlocked_count'])->toBe(3)
        ->and($items->firstWhere('name', '40'))->toMatchArray([
            'title' => '40 atividades',
            'unlocked' => true,
            'locked' => false,
        ])
        ->and($items->firstWhere('name', '50')['unlocked'])->toBeFalse()
        ->and($items->every(fn ($a) => $a['title'] !== '' && $a['description'] !== ''))->toBeTrue();
});

test('o grafico semanal devolve a semana corrente de segunda a domingo', function () {
    // Quarta-feira.
    Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00'));
    $viewer = User::factory()->create();
    $owner = User::factory()->create();
    Activity::factory()->for($owner)->create(['distance' => 4000, 'duration' => 1200, 'start_time' => '2026-12-07 07:00:00']); // segunda
    Activity::factory()->for($owner)->create(['distance' => 6000, 'duration' => 1800, 'start_time' => '2026-12-09 07:00:00']); // quarta
    Activity::factory()->for($owner)->create(['distance' => 9000, 'start_time' => '2026-12-06 07:00:00']); // domingo anterior: fora

    $weekly = $this->actingAs($viewer, 'sanctum')->getJson("/api/users/{$owner->id}")
        ->assertOk()->json('data.weekly_stats');

    $days = collect($weekly['daily_data']);
    expect($days)->toHaveCount(7)
        ->and($days->pluck('day')->all())->toBe([0, 1, 2, 3, 4, 5, 6])
        ->and($days->pluck('date')->all())->toBe([
            '2026-12-07', '2026-12-08', '2026-12-09', '2026-12-10', '2026-12-11', '2026-12-12', '2026-12-13',
        ])
        ->and($days[0]['distance'])->toBe(4)
        ->and($days[2]['distance'])->toBe(6)
        ->and($days[1]['distance'])->toBe(0)
        ->and($weekly['total_distance_km'])->toBe(10)
        ->and($weekly['activities_count'])->toBe(2);
});

test('o ganho de elevacao semanal vem da altitude dos pontos da rota', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-09 12:00:00'));
    $viewer = User::factory()->create();
    $owner = User::factory()->create();
    $points = [];
    foreach ([100, 110, 105, 120] as $i => $alt) {
        $points[] = ['lat' => -23.55 + $i * 0.001, 'lng' => -46.63, 'alt' => $alt];
    }
    Activity::factory()->for($owner)->create(['start_time' => '2026-12-08 07:00:00', 'polylines' => ['points' => $points]]);
    Activity::factory()->for($owner)->create(['start_time' => '2026-12-09 07:00:00', 'polylines' => null]);

    $weekly = $this->actingAs($viewer, 'sanctum')->getJson("/api/users/{$owner->id}")
        ->assertOk()->json('data.weekly_stats');

    // +10 (100 -> 110) e +15 (105 -> 120); a descida 110 -> 105 nao conta.
    expect($weekly['total_elevation_m'])->toBe(25);
});
