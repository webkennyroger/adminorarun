<?php

namespace App\Support;

use App\Models\User;

/**
 * Zona de privacidade: remove as pontas do trajeto (distância acumulada, em metros) antes de entregá-lo a terceiros.
 */
final class PrivacyZone
{
    private const EARTH_RADIUS_METERS = 6371000;

    /** Raio configurado (`privacy.zone_meters`); 0 ou negativo desliga o corte. */
    public static function radius(): float
    {
        return max(0.0, (float) config('privacy.zone_meters', 200));
    }

    /**
     * Devolve a rota como o visualizador pode vê-la: completa para o dono e para admin, aparada para os demais.
     *
     * @return array<int, mixed>
     */
    public static function forViewer(mixed $points, ?User $viewer, int|string $ownerId): array
    {
        if ($viewer !== null && ((string) $viewer->id === (string) $ownerId || $viewer->isAdmin())) {
            return is_array($points) ? $points : [];
        }

        return self::trim($points);
    }

    /**
     * Apara os primeiros e os últimos `$radius` metros (distância acumulada pelo trajeto, haversine).
     * Rota mais curta que 2x o raio vira vazia. A ordem e os demais campos dos pontos (ex.: `t`) são preservados.
     * Pontos sem `lat`/`lng` numéricos são descartados, pois não dá para saber onde estão.
     *
     * @return array<int, mixed>
     */
    public static function trim(mixed $points, ?float $radius = null): array
    {
        $radius ??= self::radius();

        if (! is_array($points)) {
            return [];
        }

        $valid = [];
        foreach ($points as $point) {
            if (is_array($point) && isset($point['lat'], $point['lng']) && is_numeric($point['lat']) && is_numeric($point['lng'])) {
                $valid[] = $point;
            }
        }

        if ($radius <= 0) {
            return $valid;
        }

        // Distância acumulada desde o primeiro ponto até cada ponto.
        $cumulative = [];
        $total = 0.0;
        foreach ($valid as $i => $point) {
            if ($i > 0) {
                $total += self::haversineMeters((float) $valid[$i - 1]['lat'], (float) $valid[$i - 1]['lng'], (float) $point['lat'], (float) $point['lng']);
            }
            $cumulative[$i] = $total;
        }

        if ($total < 2 * $radius) {
            return [];
        }

        $kept = [];
        foreach ($valid as $i => $point) {
            if ($cumulative[$i] >= $radius && ($total - $cumulative[$i]) >= $radius) {
                $kept[] = $point;
            }
        }

        return $kept;
    }

    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lngDelta / 2) ** 2;

        return self::EARTH_RADIUS_METERS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
