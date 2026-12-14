<?php

namespace Database\Seeders\Showcase\Support;

use Database\Seeders\Showcase\ShowcaseRng;
use RuntimeException;

/**
 * Rotas do módulo Activities: percursos reais de parques, orlas e trilhas (traçados a partir do OpenStreetMap, com
 * altitude do modelo digital de terreno, guardados em `activities_routes.json`) e o simulador que "corre" por eles,
 * gerando pontos GPS a cada ~6-10 s com ritmo, ruído de GPS e altitude, como o app grava (`lat`, `lng`, `t`, `alt`).
 */
final class ActivitiesRoutes
{
    private const FILE = __DIR__.'/activities_routes.json';

    private const EARTH_RADIUS = 6371000.0;

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $raw = null;

    /** @var array<string, array<string, mixed>> */
    private static array $decoded = [];

    /**
     * Ids dos percursos de uma cidade para o uso (`road`, `trail`, `walk`, `bike`), em ordem fixa.
     *
     * @return list<string>
     */
    public static function forCity(string $city, string $use): array
    {
        $ids = [];
        foreach (self::raw() as $id => $venue) {
            $isBike = $venue['mode'] === 'bike';
            if ($venue['city'] === $city && in_array($use, $venue['uses'], true) && ($use === 'bike') === $isBike) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Percurso decodificado: `lat[]`, `lng[]`, `alt[]`, `cum[]` (distância acumulada, m) e `total` (m). Nos circuitos
     * fechados o último ponto volta ao primeiro.
     *
     * @return array<string, mixed>
     */
    public static function venue(string $id): array
    {
        if (isset(self::$decoded[$id])) {
            return self::$decoded[$id];
        }

        $raw = self::raw()[$id] ?? throw new RuntimeException("Percurso desconhecido: {$id}.");
        [$lat, $lng] = self::decodePolyline($raw['polyline']);
        $alt = array_map('floatval', $raw['alt']);

        if ($raw['kind'] === 'loop' && self::haversine($lat[0], $lng[0], end($lat), end($lng)) > 3.0) {
            $lat[] = $lat[0];
            $lng[] = $lng[0];
            $alt[] = $alt[0];
        }

        $cum = [0.0];
        for ($i = 1, $n = count($lat); $i < $n; $i++) {
            $cum[] = $cum[$i - 1] + self::haversine($lat[$i - 1], $lng[$i - 1], $lat[$i], $lng[$i]);
        }

        return self::$decoded[$id] = [
            'id' => $id,
            'city' => $raw['city'],
            'label' => $raw['label'],
            'at' => $raw['at'],
            'kind' => $raw['kind'],
            'mode' => $raw['mode'],
            'uses' => $raw['uses'],
            'lat' => $lat,
            'lng' => $lng,
            'alt' => $alt,
            'cum' => $cum,
            'total' => end($cum),
        ];
    }

    /**
     * Sorteios que definem por onde a pessoa passa (ponto de partida, sentido, volta ou ida e volta). Ficam separados
     * da distância para duas pessoas de um treino em grupo poderem repetir exatamente o mesmo traçado.
     *
     * @return array{u1: float, u2: float, flip: bool}
     */
    public static function layoutDraws(ShowcaseRng $rng): array
    {
        return ['u1' => $rng->float(0, 1, 5), 'u2' => $rng->float(0, 1, 5), 'flip' => $rng->chance(0.5)];
    }

    /**
     * Distância de um treino num percurso: percursos de ida e volta curtos (trilhas em linha) viram voltas inteiras.
     */
    public static function fitDistance(array $venue, float $distance, bool $trail): float
    {
        if ($venue['kind'] === 'line' && $trail) {
            $round = 2 * $venue['total'];

            return $round * max(1, min(3, (int) round($distance / $round)));
        }

        return $distance;
    }

    /**
     * Simula o treino ao longo do percurso.
     *
     * @param  list<array{0: float, 1: float}>  $segments  [comprimento em m, fator de velocidade] (soma = distância do treino)
     * @param  array{u1: float, u2: float, flip: bool}  $draws
     * @param  string  $terrain  `road`|`walk`|`trail`|`bike` (sensibilidade à ladeira)
     * @return array{points: list<array<string, mixed>>, distance: float, duration: int, gain: float, loss: float, maxAlt: float, maxSpeed: float}
     */
    public static function simulate(array $venue, array $draws, ShowcaseRng $rng, array $segments, float $baseSpeed, string $terrain, int $startEpoch): array
    {
        $total = 0.0;
        $ends = [];
        foreach ($segments as [$length]) {
            $total += $length;
            $ends[] = $total;
        }

        $layout = self::resolveLayout($venue, $total, $draws);
        $gradeK = ['road' => 4.0, 'walk' => 2.5, 'trail' => 6.0, 'bike' => 9.0][$terrain] ?? 4.0;
        [$lo, $hi] = $terrain === 'bike' ? [0.35, 1.9] : [0.55, 1.25];
        $cadence = $terrain === 'bike' ? [6.0, 9.0] : [6.0, 10.0];

        $points = [];
        $d = 0.0;
        $t = 0.0;
        $seg = 0;
        $factor = $segments[0][1];
        $noise = 0.0;
        $lateral = 0.0;
        $altNoise = 0.0;
        $phase = $rng->float(0, 6.2832, 3);
        $wave = $rng->float(180, 420, 1);
        $speedWave = $rng->float(0.015, 0.04, 3);

        while (true) {
            $s = self::pathPosition($layout, $venue['total'], $d);
            [$lat, $lng, $alt] = self::locate($venue, $s);
            $ahead = self::locate($venue, self::pathPosition($layout, $venue['total'], min($total, $d + 6.0)));
            $heading = atan2(($ahead[1] - $lng) * cos(deg2rad($lat)), $ahead[0] - $lat);

            $lateral = 0.86 * $lateral + self::gauss($rng) * 1.0;
            $altNoise = 0.9 * $altNoise + self::gauss($rng) * 0.12;
            $metersNorth = $lateral * -sin($heading);
            $metersEast = $lateral * cos($heading);
            $points[] = [
                'lat' => round($lat + $metersNorth / 111320, 6),
                'lng' => round($lng + $metersEast / (111320 * cos(deg2rad($lat))), 6),
                't' => $startEpoch + (int) round($t),
                'alt' => round($alt + $altNoise, 1),
            ];

            if ($d >= $total) {
                break;
            }

            while ($seg < count($ends) - 1 && $d >= $ends[$seg]) {
                $seg++;
            }
            $dt = $rng->float($cadence[0], $cadence[1], 1);

            $ahead30 = self::locate($venue, self::pathPosition($layout, $venue['total'], min($total, $d + 30.0)));
            $grade = ($ahead30[2] - $alt) / 30.0;
            $gradeFactor = max($lo, min($hi, 1.0 - $gradeK * $grade));

            $noise = 0.9 * $noise + self::gauss($rng) * 0.011;
            $factor += ($segments[$seg][1] - $factor) * min(1.0, $dt / 7.0);
            $start = $d < 150 ? 0.72 + 0.28 * ($d / 150) : 1.0;
            $speed = $baseSpeed * $factor * (1 + $speedWave * sin($d / $wave * 6.2832 + $phase) + $noise) * $gradeFactor * $start;
            $speed = max(0.6, $speed);

            $step = $speed * $dt;
            if ($d + $step >= $total) {
                $dt = ($total - $d) / $speed;
                $step = $total - $d;
            }
            $d += $step;
            $t += $dt;
        }

        return self::metrics($points);
    }

    /**
     * Polyline codificada (algoritmo do Google, 1e5), igual à `summary_polyline` que a API grava.
     *
     * @param  list<array<string, mixed>>  $points
     */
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

    // -- Interno -----------------------------------------------------------------------------------------------------

    /** @return array<string, array<string, mixed>> */
    private static function raw(): array
    {
        if (self::$raw === null) {
            $json = json_decode((string) file_get_contents(self::FILE), true);
            self::$raw = is_array($json) ? $json : throw new RuntimeException('activities_routes.json inválido.');
        }

        return self::$raw;
    }

    /** @return array{0: list<float>, 1: list<float>} */
    private static function decodePolyline(string $encoded): array
    {
        $lats = [];
        $lngs = [];
        $index = 0;
        $length = strlen($encoded);
        $read = function () use ($encoded, &$index): int {
            $shift = 0;
            $result = 0;
            do {
                $byte = ord($encoded[$index++]) - 63;
                $result |= ($byte & 0x1F) << $shift;
                $shift += 5;
            } while ($byte >= 0x20);

            return ($result & 1) ? ~($result >> 1) : ($result >> 1);
        };

        $lat = 0;
        $lng = 0;
        while ($index < $length) {
            $lat += $read();
            $lng += $read();
            $lats[] = $lat / 1e5;
            $lngs[] = $lng / 1e5;
        }

        return [$lats, $lngs];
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

    /**
     * @param  array{u1: float, u2: float, flip: bool}  $draws
     * @return array<string, mixed>
     */
    private static function resolveLayout(array $venue, float $distance, array $draws): array
    {
        $length = $venue['total'];

        if ($venue['kind'] === 'loop') {
            return ['type' => 'loop', 's0' => $draws['u1'] * $length, 'dir' => $draws['flip'] ? 1 : -1];
        }

        if ($distance <= $length && $draws['u2'] < 0.4) {
            return ['type' => 'p2p', 'a' => $draws['u1'] * ($length - $distance), 'mirror' => $draws['flip']];
        }

        if ($distance <= 2 * $length) {
            $half = $distance / 2;

            return ['type' => 'oab', 'a' => $draws['u1'] * ($length - $half), 'w' => $half, 'mirror' => $draws['flip']];
        }

        return ['type' => 'bounce', 's0' => $draws['u1'] * $length, 'dir' => $draws['flip'] ? 1 : -1];
    }

    /** Posição (m) no percurso depois de percorrer `$d` metros do treino. */
    private static function pathPosition(array $layout, float $length, float $d): float
    {
        switch ($layout['type']) {
            case 'loop':
                $s = fmod($layout['s0'] + $layout['dir'] * $d, $length);

                return $s < 0 ? $s + $length : $s;
            case 'p2p':
                $s = $layout['a'] + $d;

                return $layout['mirror'] ? $length - $s : $s;
            case 'oab':
                $m = fmod($d, 2 * $layout['w']);
                $s = $layout['a'] + ($m <= $layout['w'] ? $m : 2 * $layout['w'] - $m);

                return $layout['mirror'] ? $length - $s : $s;
            default:
                $m = fmod($layout['s0'] + $layout['dir'] * $d, 2 * $length);
                if ($m < 0) {
                    $m += 2 * $length;
                }

                return $m <= $length ? $m : 2 * $length - $m;
        }
    }

    /** @return array{0: float, 1: float, 2: float} lat, lng, alt na posição `$s` do percurso */
    private static function locate(array $venue, float $s): array
    {
        $cum = $venue['cum'];
        $lo = 0;
        $hi = count($cum) - 1;
        $s = max(0.0, min($cum[$hi], $s));
        while ($hi - $lo > 1) {
            $mid = intdiv($lo + $hi, 2);
            if ($cum[$mid] <= $s) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        $span = $cum[$hi] - $cum[$lo];
        $f = $span > 0 ? ($s - $cum[$lo]) / $span : 0.0;

        return [
            $venue['lat'][$lo] + ($venue['lat'][$hi] - $venue['lat'][$lo]) * $f,
            $venue['lng'][$lo] + ($venue['lng'][$hi] - $venue['lng'][$lo]) * $f,
            $venue['alt'][$lo] + ($venue['alt'][$hi] - $venue['alt'][$lo]) * $f,
        ];
    }

    /** Ruído gaussiano (Box-Muller) a partir do gerador determinístico. */
    private static function gauss(ShowcaseRng $rng): float
    {
        $u1 = max(1e-6, $rng->float(0, 1, 6));
        $u2 = $rng->float(0, 1, 6);

        return sqrt(-2 * log($u1)) * cos(6.2831853 * $u2);
    }

    /**
     * @param  list<array<string, mixed>>  $points
     * @return array{points: list<array<string, mixed>>, distance: float, duration: int, gain: float, loss: float, maxAlt: float, maxSpeed: float}
     */
    private static function metrics(array $points): array
    {
        $distance = 0.0;
        $maxSpeed = 0.0;
        $gain = 0.0;
        $loss = 0.0;
        $maxAlt = $points[0]['alt'];
        $reference = $points[0]['alt'];
        $window = [];

        for ($i = 1, $n = count($points); $i < $n; $i++) {
            $step = self::haversine($points[$i - 1]['lat'], $points[$i - 1]['lng'], $points[$i]['lat'], $points[$i]['lng']);
            $distance += $step;
            $window[] = [$step, $points[$i]['t'] - $points[$i - 1]['t']];
            if (count($window) > 3) {
                array_shift($window);
            }
            if (count($window) === 3) {
                $time = array_sum(array_column($window, 1));
                $maxSpeed = max($maxSpeed, $time > 0 ? array_sum(array_column($window, 0)) / $time : 0);
            }

            $altitude = $points[$i]['alt'];
            $maxAlt = max($maxAlt, $altitude);
            if (abs($altitude - $reference) >= 2.0) {
                $altitude > $reference ? $gain += $altitude - $reference : $loss += $reference - $altitude;
                $reference = $altitude;
            }
        }

        return [
            'points' => $points,
            'distance' => $distance,
            'duration' => (int) end($points)['t'] - (int) $points[0]['t'],
            'gain' => $gain,
            'loss' => $loss,
            'maxAlt' => $maxAlt,
            'maxSpeed' => $maxSpeed,
        ];
    }

    private static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
