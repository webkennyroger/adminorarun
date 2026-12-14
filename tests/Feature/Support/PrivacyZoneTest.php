<?php

use App\Support\PrivacyZone;

/** Rota reta para o norte com um ponto a cada ~11 m. */
function straightRoute(int $count): array
{
    $points = [];
    for ($i = 0; $i < $count; $i++) {
        $points[] = ['lat' => -23.5 + $i * 0.0001, 'lng' => -46.6, 't' => 1000 + $i];
    }

    return $points;
}

test('trim removes the first and last 200 m and keeps the order and extra fields', function () {
    $route = straightRoute(200); // ~2,2 km
    $trimmed = PrivacyZone::trim($route, 200);

    expect($trimmed)->not->toBeEmpty()
        ->and(count($trimmed))->toBeLessThan(count($route));

    $first = $trimmed[0];
    $last = $trimmed[count($trimmed) - 1];

    expect(PrivacyZone::haversineMeters($route[0]['lat'], $route[0]['lng'], $first['lat'], $first['lng']))->toBeGreaterThanOrEqual(200)
        ->and(PrivacyZone::haversineMeters($last['lat'], $last['lng'], $route[199]['lat'], $route[199]['lng']))->toBeGreaterThanOrEqual(200)
        ->and($first)->toHaveKey('t');

    $times = array_column($trimmed, 't');
    $sorted = $times;
    sort($sorted);
    expect($times)->toBe($sorted);

    // Nenhum ponto entregue fica a menos de 200 m (pelo trajeto) das pontas.
    foreach ($trimmed as $point) {
        expect(PrivacyZone::haversineMeters($route[0]['lat'], $route[0]['lng'], $point['lat'], $point['lng']))->toBeGreaterThanOrEqual(200);
    }
});

test('trim returns an empty route when it is shorter than twice the radius', function () {
    expect(PrivacyZone::trim(straightRoute(30), 200))->toBe([]) // ~320 m
        ->and(PrivacyZone::trim([], 200))->toBe([])
        ->and(PrivacyZone::trim(null, 200))->toBe([]);
});

test('trim discards points without numeric coordinates', function () {
    $route = straightRoute(200);
    $route[50] = ['foo' => 'bar'];
    $route[60] = ['lat' => 'x', 'lng' => 'y'];

    $trimmed = PrivacyZone::trim($route, 200);

    foreach ($trimmed as $point) {
        expect($point)->toHaveKeys(['lat', 'lng']);
    }
});

test('trim uses the configured radius by default', function () {
    config(['privacy.zone_meters' => 500]);
    $route = straightRoute(200);

    $trimmed = PrivacyZone::trim($route);

    expect(PrivacyZone::haversineMeters($route[0]['lat'], $route[0]['lng'], $trimmed[0]['lat'], $trimmed[0]['lng']))->toBeGreaterThanOrEqual(500);

    config(['privacy.zone_meters' => 0]);
    expect(PrivacyZone::trim($route))->toHaveCount(200);
});
