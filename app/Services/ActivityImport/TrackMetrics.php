<?php

namespace App\Services\ActivityImport;

/**
 * Cálculos sobre uma trilha: pontos no formato
 * ['lat' => float, 'lng' => float, 'ele' => ?float, 't' => ?int (epoch)].
 */
class TrackMetrics
{
    private const EARTH_RADIUS_M = 6371000.0;

    /** Limite de pontos gravados por atividade (a distância usa todos). */
    public const MAX_STORED_POINTS = 5000;

    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_M * asin(min(1.0, sqrt($a)));
    }

    /** Distância total, em metros. */
    public static function distance(array $points): float
    {
        $total = 0.0;
        for ($i = 1, $n = count($points); $i < $n; $i++) {
            $total += self::haversine(
                $points[$i - 1]['lat'], $points[$i - 1]['lng'],
                $points[$i]['lat'], $points[$i]['lng'],
            );
        }

        return $total;
    }

    /** Ganho de elevação em metros, ignorando oscilações menores que 2 m. */
    public static function elevationGain(array $points): ?float
    {
        $reference = null;
        $gain = 0.0;
        $seen = false;
        foreach ($points as $point) {
            if ($point['ele'] === null) {
                continue;
            }
            $seen = true;
            if ($reference === null) {
                $reference = $point['ele'];

                continue;
            }
            if (abs($point['ele'] - $reference) >= 2.0) {
                if ($point['ele'] > $reference) {
                    $gain += $point['ele'] - $reference;
                }
                $reference = $point['ele'];
            }
        }

        return $seen ? $gain : null;
    }

    /** Primeiro e último timestamps (epoch) da trilha, ou null sem tempos. */
    public static function timeRange(array $points): ?array
    {
        $first = null;
        $last = null;
        foreach ($points as $point) {
            if ($point['t'] === null) {
                continue;
            }
            $first ??= $point['t'];
            $last = $point['t'];
        }

        return $first === null ? null : [$first, $last];
    }

    /** Reduz a trilha a no máximo $max pontos, mantendo o primeiro e o último. */
    public static function downsample(array $points, int $max = self::MAX_STORED_POINTS): array
    {
        $n = count($points);
        if ($n <= $max || $max < 2) {
            return $points;
        }
        $result = [];
        $step = ($n - 1) / ($max - 1);
        for ($i = 0; $i < $max; $i++) {
            $result[] = $points[(int) round($i * $step)];
        }

        return $result;
    }

    /** Pontos no formato gravado por ActivityController::store (lat, lng, t). */
    public static function toRoutePoints(array $points): array
    {
        return array_map(function (array $p) {
            $out = ['lat' => round($p['lat'], 6), 'lng' => round($p['lng'], 6)];
            if ($p['t'] !== null) {
                $out['t'] = $p['t'];
            }

            return $out;
        }, $points);
    }

    /** Polyline codificada (mesmo algoritmo de ActivityController::encodePolyline). */
    public static function encodePolyline(array $points): string
    {
        $result = '';
        $lastLat = 0;
        $lastLng = 0;
        foreach ($points as $point) {
            $lat = (int) round($point['lat'] * 1e5);
            $lng = (int) round($point['lng'] * 1e5);
            $result .= self::encodeNumber($lat - $lastLat).self::encodeNumber($lng - $lastLng);
            $lastLat = $lat;
            $lastLng = $lng;
        }

        return $result;
    }

    private static function encodeNumber(int $n): string
    {
        $n = $n < 0 ? ~($n << 1) : $n << 1;
        $result = '';
        while ($n >= 0x20) {
            $result .= chr((0x20 | ($n & 0x1F)) + 63);
            $n >>= 5;
        }

        return $result.chr($n + 63);
    }
}
