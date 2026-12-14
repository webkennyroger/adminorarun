<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\ShowcaseRng;
use Database\Seeders\Showcase\Support\ActivitiesRoutes;
use Database\Seeders\Showcase\Support\ActivitiesTexts;
use Illuminate\Support\Facades\DB;

/**
 * Atividades dos personas nos últimos ~90 dias (corrida, trail, ciclismo, caminhada, esteira e musculação), com
 * rota GPS real (percursos de parques/orlas/trilhas das cidades de cada pessoa, ver `ActivitiesRoutes`), fotos,
 * marcações em treinos em grupo, curtidas e comentários (com respostas do autor) vindos dos outros personas.
 *
 * Tudo sai de sorteios determinísticos: o planejamento usa o gerador do módulo; cada treino e suas interações usam um
 * gerador próprio semeado no treino, então o resultado não depende de o registro já existir. A chave de
 * idempotência é (autor, `app_id` derivado de autor + dia + tipo).
 */
class ActivitiesModule extends ShowcaseModule
{
    private const WINDOW_DAYS = 90;

    private const RUN_TYPES = ['easy', 'recovery', 'tempo', 'progressive', 'fartlek', 'intervals', 'long', 'race'];

    private const TRAIL_TYPES = ['trail', 'trail_long'];

    private const WALK_TYPES = ['walk', 'walk_fast', 'walk_long'];

    private const BIKE_TYPES = ['bike', 'bike_ritmo', 'bike_long'];

    /** Tipos que podem virar treino em grupo (mesmo percurso, mesmo horário, partilhado entre as pessoas). */
    private const GROUP_TYPES = ['easy', 'long', 'walk', 'walk_long', 'bike', 'bike_long'];

    /** Pesos dos dias da semana (1 = segunda) por tipo de praticante. */
    private const DAY_WEIGHTS = [
        'run' => [1 => 0.8, 2 => 1.1, 3 => 0.9, 4 => 1.1, 5 => 0.6, 6 => 1.1, 7 => 1.5],
        'walk' => [1 => 1.0, 2 => 1.0, 3 => 1.0, 4 => 1.0, 5 => 0.9, 6 => 1.1, 7 => 1.1],
        'bike' => [1 => 0.5, 2 => 0.7, 3 => 0.6, 4 => 0.7, 5 => 0.5, 6 => 1.8, 7 => 2.2],
    ];

    /** Temperatura aproximada [mínima do dia, máxima] na primavera/verão por cidade. */
    private const TEMPERATURES = [
        'São Paulo' => [18, 28], 'Campinas' => [18, 29], 'Santos' => [22, 30], 'Rio de Janeiro' => [24, 32], 'Curitiba' => [14, 26],
        'Belo Horizonte' => [18, 28], 'Porto Alegre' => [19, 30], 'Recife' => [26, 31], 'Salvador' => [26, 31], 'Brasília' => [17, 29],
        'Florianópolis' => [20, 29], 'Fortaleza' => [26, 32], 'Goiânia' => [20, 32], 'Vitória' => [24, 32], 'Manaus' => [26, 33],
    ];

    private const HOT_CITIES = ['Fortaleza', 'Manaus', 'Recife', 'Salvador', 'Goiânia', 'Vitória', 'Rio de Janeiro'];

    private const FEELINGS = ['Muito bem', 'Bem', 'Mais ou menos', 'Sem forças', 'Com dor'];

    public function name(): string
    {
        return 'activities';
    }

    public function dependsOn(): array
    {
        return ['users'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();
        $state = $this->loadState($ctx, $rng);

        $slots = $this->plan($ctx, $rng, $state);
        $slots = $this->addGroups($ctx, $rng, $slots, $state);

        $created = $this->createActivities($ctx, $slots, $state);
        $this->createInteractions($ctx, $created, $state);
    }

    // -- Estado compartilhado ----------------------------------------------------------------------------------------

    /**
     * Relações entre os personas (seguidores, bloqueios) e o perfil de treino de cada um.
     *
     * @return array<string, mixed>
     */
    private function loadState(ShowcaseContext $ctx, ShowcaseRng $rng): array
    {
        $users = $ctx->users();
        $idToSlug = [];
        $createdAt = [];
        foreach ($users as $slug => $user) {
            $idToSlug[$user->id] = $slug;
            $createdAt[$slug] = CarbonImmutable::instance($user->created_at);
        }

        $follows = [];
        foreach (DB::table('followers')->whereIn('follower_id', array_keys($idToSlug))->whereIn('following_id', array_keys($idToSlug))->get(['follower_id', 'following_id']) as $row) {
            $follows[$idToSlug[$row->follower_id]][$idToSlug[$row->following_id]] = true;
        }

        $blocked = [];
        foreach (DB::table('blocked_users')->whereIn('user_id', array_keys($idToSlug))->whereIn('blocked_user_id', array_keys($idToSlug))->get(['user_id', 'blocked_user_id']) as $row) {
            $blocked[$idToSlug[$row->user_id].'|'.$idToSlug[$row->blocked_user_id]] = true;
            $blocked[$idToSlug[$row->blocked_user_id].'|'.$idToSlug[$row->user_id]] = true;
        }

        // Sorteios por pessoa, sempre na mesma ordem: relógio com HR e "generosidade" nas curtidas.
        $profiles = [];
        foreach ($ctx->personas() as $slug => $persona) {
            $config = $this->config($slug, $persona);
            $watchChance = match (true) {
                $config['kind'] === 'walk' => 0.35,
                $persona['level'] === 'elite-amador' => 1.0,
                $persona['level'] === 'avançado' => 0.88,
                $persona['level'] === 'intermediário' => 0.66,
                default => 0.4,
            };
            $config['watch'] = $rng->chance($watchChance);
            $config['generosity'] = $rng->float(0.55, 1.4, 2);
            $profiles[$slug] = $config;
        }

        return [
            'ids' => array_flip($idToSlug),
            'slugs' => $idToSlug,
            'createdAt' => $createdAt,
            'follows' => $follows,
            'blocked' => $blocked,
            'profiles' => $profiles,
        ];
    }

    /** @return array<string, mixed> */
    private function config(string $slug, array $persona): array
    {
        $level = $persona['level'];
        $kind = match ($persona['sport']) {
            'trail' => 'trail',
            'ciclismo' => 'bike',
            'caminhada' => 'walk',
            default => 'run',
        };

        $rate = match ($kind) {
            'walk' => 2.0,
            'bike' => $level === 'avançado' ? 2.0 : 1.5,
            default => ['iniciante' => 2.0, 'intermediário' => 2.1, 'avançado' => 2.8, 'elite-amador' => 3.6][$level],
        };
        $rate = ['henrique.barros' => 3.4, 'patricia.lacerda' => 2.8][$slug] ?? $rate;

        $nominal = match ($kind) {
            'walk' => 5.0,
            'bike' => $level === 'avançado' ? 3.0 : 2.5,
            default => ['iniciante' => 2.5, 'intermediário' => 3.3, 'avançado' => 4.5, 'elite-amador' => 5.5][$level],
        };

        $from = min(self::WINDOW_DAYS, $persona['joined_days_ago'] - 2);
        $to = 0;
        if (in_array('banned', $persona['traits'], true)) {
            [$from, $to, $rate] = [90, 58, 1.8];
        } elseif (in_array('suspended', $persona['traits'], true)) {
            [$from, $to, $rate] = [min(85, $from), 40, 1.5];
        } elseif (in_array('new_account', $persona['traits'], true)) {
            $rate = 0.0;
        }

        return [
            'kind' => $kind,
            'rate' => $rate,
            'avg' => max(2.0, round($persona['weekly_km'] / $nominal, 1)),
            'from' => $from,
            'to' => $to,
            'walkRun' => $slug === 'vanessa.rocha' ? 0.15 : 0.0,
            'sportLabel' => $slug === 'marcelo.tavares' ? 'Ciclismo de estrada' : 'Ciclismo',
        ];
    }

    // -- Planejamento ------------------------------------------------------------------------------------------------

    /**
     * Treinos planejados (ainda sem simulação): quem, quando, que tipo, onde e quanto.
     *
     * @return list<array<string, mixed>>
     */
    private function plan(ShowcaseContext $ctx, ShowcaseRng $rng, array $state): array
    {
        $slots = [];

        foreach ($ctx->personas() as $slug => $persona) {
            $config = $state['profiles'][$slug];
            if ($config['rate'] <= 0) {
                continue;
            }

            $mine = [];
            $weeks = [];
            $span = max(1, $config['from'] - $config['to'] + 1);
            $weights = self::DAY_WEIGHTS[$config['kind'] === 'trail' ? 'run' : $config['kind']];
            $meanWeight = array_sum($weights) / 7;
            if ($persona['level'] === 'elite-amador') {
                $weights = [1 => 1.1, 2 => 1.2, 3 => 1.1, 4 => 1.2, 5 => 0.9, 6 => 1.2, 7 => 1.4];
                $meanWeight = array_sum($weights) / 7;
            }

            for ($d = $config['from']; $d >= $config['to']; $d--) {
                $date = $ctx->now()->startOfDay()->subDays($d);
                $weekKey = $date->format('o-W');
                $weeks[$weekKey] ??= $this->weekMultiplier($rng);

                // Cinco sorteios por dia, sempre.
                $uRun = $rng->float(0, 1, 4);
                $uGym = $rng->float(0, 1, 4);
                $uType1 = $rng->float(0, 1, 4);
                $uType2 = $rng->float(0, 1, 4);
                $seed = $rng->int(1, 2147483000);

                $weekday = $date->dayOfWeekIso;
                $ramp = $persona['level'] === 'iniciante' || $config['kind'] === 'walk' ? 0.8 + 0.3 * (1 - ($d - $config['to']) / $span) : 1.0;
                $p = min(0.9, $config['rate'] * $weeks[$weekKey] * $ramp / 7 * $weights[$weekday] / $meanWeight);

                if ($uRun < $p) {
                    $mine[] = $this->makeSlot($ctx, $slug, $persona, $config, $d, $weekday, $seed, $this->chooseType($config, $persona, $weekday, $uType1, $uType2));
                } elseif ($uGym < 0.045 && in_array($config['kind'], ['run', 'trail'], true) && $persona['level'] !== 'iniciante') {
                    $mine[] = $this->makeSlot($ctx, $slug, $persona, $config, $d, $weekday, $seed, 'gym');
                }
            }

            $slots = [...$slots, ...$this->markRaces($ctx, $rng, $slug, $persona, $config, $mine)];
        }

        return $slots;
    }

    /** Multiplicador de dedicação da semana: oscila, com algumas semanas de pausa (viagem, gripe, trabalho). */
    private function weekMultiplier(ShowcaseRng $rng): float
    {
        $u = $rng->float(0, 1, 4);
        $a = $rng->float(0, 1, 4);
        $b = $rng->float(0, 1, 4);
        if ($u < 0.07) {
            return 0.15;
        }

        return max(0.5, min(1.35, 0.85 + ($a + $b - 1.0) * 0.55));
    }

    private function chooseType(array $config, array $persona, int $weekday, float $u1, float $u2): string
    {
        $weekend = $weekday >= 6;
        $level = $persona['level'];

        switch ($config['kind']) {
            case 'walk':
                if ($config['walkRun'] > 0 && $u2 < $config['walkRun']) {
                    return 'easy';
                }
                if ($weekend && $u1 < 0.3) {
                    return 'walk_long';
                }

                return $u1 > ($weekend ? 0.85 : 0.75) ? 'walk_fast' : 'walk';

            case 'bike':
                if ($weekend) {
                    return $u1 < 0.7 ? 'bike_long' : ($u2 < 0.5 ? 'bike_ritmo' : 'bike');
                }

                return $u1 < 0.35 ? 'bike_ritmo' : 'bike';

            case 'trail':
                if ($u2 < 0.18 && ! $weekend) {
                    return 'easy';
                }

                return $weekend && $u1 < 0.6 ? 'trail_long' : 'trail';
        }

        $beginner = $level === 'iniciante';
        $quality = fn (float $u): string => $u < 0.35 ? 'intervals' : ($u < 0.65 ? 'tempo' : ($u < 0.8 ? 'fartlek' : 'progressive'));

        return match (true) {
            $weekday === 7 => $u1 < ($beginner ? 0.4 : 0.78) ? 'long' : 'easy',
            $weekday === 6 => $u1 < ($beginner ? 0.15 : 0.22) ? 'long' : 'easy',
            $weekday === 2, $weekday === 4 => $beginner
                ? ($u1 < 0.06 ? 'fartlek' : 'easy')
                : ($u1 < ($level === 'intermediário' ? 0.42 : 0.55) ? $quality($u2) : 'easy'),
            $weekday === 3 => $u1 < 0.12 && ! $beginner ? 'tempo' : 'easy',
            default => $u1 < 0.28 ? 'recovery' : 'easy',
        };
    }

    /**
     * Completa o treino: percurso, distância-alvo, horário e sorteios de traçado (todos de um gerador do treino).
     *
     * @return array<string, mixed>
     */
    private function makeSlot(ShowcaseContext $ctx, string $slug, array $persona, array $config, int $day, int $weekday, int $seed, string $type): array
    {
        $g = new ShowcaseRng($seed ^ 0x2545F491);
        $draws = ActivitiesRoutes::layoutDraws($g);
        $venueU = $g->float(0, 1, 5);
        $distU = $g->float(0, 1, 5);
        $timeA = $g->int(-45, 45);
        $timeB = $g->int(-45, 45);
        $weekendShift = $g->int(0, 70);
        $treadmill = $g->chance(0.05);

        if ($type !== 'gym' && $treadmill && in_array($type, ['easy', 'recovery', 'tempo', 'intervals', 'progressive'], true)) {
            $type = 'treadmill';
        }

        $distance = $this->targetDistance($persona, $config, $type, $distU);
        $venue = null;
        if (! in_array($type, ['gym', 'treadmill'], true)) {
            $venue = $this->pickVenue($persona['city'], $type, $distance, $venueU);
            if ($venue === null) {
                $type = 'treadmill';
                $distance = $this->targetDistance($persona, $config, $type, $distU);
            } elseif (in_array($type, self::TRAIL_TYPES, true)) {
                $distance = ActivitiesRoutes::fitDistance(ActivitiesRoutes::venue($venue), $distance, true);
            }
        }

        return [
            'slug' => $slug,
            'day' => $day,
            'seed' => $seed,
            'type' => $type,
            'venue' => $venue,
            'distance' => $distance,
            'draws' => $draws,
            'startMin' => $this->startMinute($persona, $type, $weekday, $timeA, $timeB, $weekendShift),
            'group' => [],
            'race' => null,
        ];
    }

    private function startMinute(array $persona, string $type, int $weekday, int $timeA, int $timeB, int $weekendShift): int
    {
        $hour = $persona['hour'];
        $minutes = $hour * 60 + intdiv($timeA + $timeB, 2);
        $weekend = $weekday >= 6;

        if ($type === 'gym') {
            $minutes = $hour < 12 ? 18 * 60 + 15 + abs($timeA) * 2 : 6 * 60 + 20 + abs($timeB);
        } elseif ($weekend && $hour <= 9) {
            $minutes += 30 + $weekendShift;
        } elseif ($weekend && $hour >= 17) {
            $minutes -= 90 + $weekendShift;
        }

        if ($minutes < 4 * 60 + 50) {
            $minutes = 4 * 60 + 50 + (4 * 60 + 50 - $minutes);
        }
        $minutes = min(21 * 60 + 30, $minutes);
        // Manaus (UTC-4): o banco guarda o horário de Brasília (+1 h).
        $offset = $persona['city'] === 'Manaus' ? 60 : 0;

        return $minutes + $offset;
    }

    private function targetDistance(array $persona, array $config, string $type, float $u): float
    {
        $avg = $config['avg'];
        $level = $persona['level'];
        $cap = ['iniciante' => 9.0, 'intermediário' => 22.0, 'avançado' => 32.0, 'elite-amador' => 35.0][$level];
        $range = fn (float $lo, float $hi): float => $avg * ($lo + ($hi - $lo) * $u);

        $km = match ($type) {
            'easy' => $range(0.7, 1.0),
            'recovery' => $range(0.45, 0.65),
            'tempo', 'progressive' => $range(0.85, 1.05),
            'intervals', 'fartlek' => $range(0.8, 1.0),
            'long' => min($cap, $range(1.5, 1.95)),
            'race' => 5.0,
            'trail' => $range(0.7, 1.0),
            'trail_long' => min($cap, $range(1.4, 1.9)),
            'walk' => $range(0.75, 1.05),
            'walk_fast' => $range(0.7, 0.95),
            'walk_long' => min(16.0, $range(1.4, 1.9)),
            'bike' => $range(0.6, 0.9),
            'bike_ritmo' => $range(0.75, 1.0),
            'bike_long' => min(140.0, $range(1.5, 2.1)),
            'treadmill' => $range(0.6, 0.95),
            default => 0.0,
        };

        $minimum = in_array($type, self::BIKE_TYPES, true) ? 12.0 : (in_array($type, self::WALK_TYPES, true) ? 1.5 : 2.5);

        return $type === 'gym' ? 0.0 : max($minimum, $km) * 1000;
    }

    /** Percurso da cidade para o tipo de treino; os mais compridos do que o treino pesam mais. */
    private function pickVenue(string $city, string $type, float $distance, float $u): ?string
    {
        $use = match (true) {
            in_array($type, self::TRAIL_TYPES, true) => 'trail',
            in_array($type, self::WALK_TYPES, true) => 'walk',
            in_array($type, self::BIKE_TYPES, true) => 'bike',
            default => 'road',
        };

        $ids = ActivitiesRoutes::forCity($city, $use);
        if ($ids === [] && $use === 'trail') {
            $ids = ActivitiesRoutes::forCity($city, 'road');
        }
        if ($ids === []) {
            return null;
        }

        $weights = [];
        foreach ($ids as $id) {
            $length = ActivitiesRoutes::venue($id)['total'];
            $weights[$id] = $length >= $distance * 0.35 ? 3.0 : ($length >= 1800 ? 1.4 : 0.5);
        }

        $total = array_sum($weights);
        $target = $u * $total;
        foreach ($weights as $id => $weight) {
            $target -= $weight;
            if ($target <= 0) {
                return (string) $id;
            }
        }

        return (string) array_key_last($weights);
    }

    /**
     * Marca algumas provas (5K/10K/meia) em fins de semana, conforme o nível.
     *
     * @param  list<array<string, mixed>>  $mine
     * @return list<array<string, mixed>>
     */
    private function markRaces(ShowcaseContext $ctx, ShowcaseRng $rng, string $slug, array $persona, array $config, array $mine): array
    {
        $level = $persona['level'];
        $chanceMore = $rng->float(0, 1, 3);
        $count = match (true) {
            ! in_array($config['kind'], ['run'], true) => 0,
            $level === 'iniciante' => $chanceMore < 0.3 ? 1 : 0,
            $level === 'intermediário' => $chanceMore < 0.7 ? 1 : 0,
            $level === 'avançado' => $chanceMore < 0.5 ? 2 : 1,
            default => 2,
        };
        if ($slug === 'camila.duarte') {
            $count = 1;
        }
        $distances = match ($level) {
            'iniciante' => [5],
            'intermediário' => [5, 10],
            default => [10, 21],
        };

        $candidates = [];
        foreach ($mine as $i => $slot) {
            $weekday = $ctx->now()->startOfDay()->subDays($slot['day'])->dayOfWeekIso;
            if ($weekday >= 6 && $slot['day'] >= 3 && in_array($slot['type'], ['easy', 'long', 'tempo'], true) && $slot['group'] === []) {
                $candidates[] = $i;
            }
        }

        foreach ($rng->pickMany($candidates, $count) as $i) {
            $km = $rng->pick($distances);
            $g = new ShowcaseRng($mine[$i]['seed'] ^ 0x1B873593);
            $mine[$i]['type'] = 'race';
            $mine[$i]['race'] = $km;
            $mine[$i]['distance'] = $km * 1000 * $g->float(1.004, 1.02, 4);
            $mine[$i]['startMin'] = 6 * 60 + $g->int(30, 120) + ($persona['city'] === 'Manaus' ? 60 : 0);
            $venue = $this->pickVenue($persona['city'], 'race', $mine[$i]['distance'], $g->float(0, 1, 5));
            if ($venue !== null) {
                $mine[$i]['venue'] = $venue;
            }
        }

        return $mine;
    }

    /**
     * Transforma alguns treinos em treinos em grupo: as outras pessoas da cidade ganham o "mesmo" treino (mesmo
     * percurso, sentido e horário, no ritmo do mais lento) e todos se marcam.
     *
     * @param  list<array<string, mixed>>  $slots
     * @return list<array<string, mixed>>
     */
    private function addGroups(ShowcaseContext $ctx, ShowcaseRng $rng, array $slots, array $state): array
    {
        $personas = $ctx->personas();
        $busy = [];
        foreach ($slots as $slot) {
            $busy[$slot['slug'].'|'.$slot['day']] = true;
        }

        usort($slots, fn ($a, $b) => [$b['day'], $a['slug']] <=> [$a['day'], $b['slug']]);
        $result = [];
        $groupSlots = [];

        foreach ($slots as $index => $slot) {
            $weekday = $ctx->now()->startOfDay()->subDays($slot['day'])->dayOfWeekIso;
            $profile = $state['profiles'][$slot['slug']];
            $p = ($weekday >= 6 ? 0.3 : 0.05) * ($profile['kind'] === 'run' ? 1.0 : 1.3);
            $roll = $rng->float(0, 1, 4);
            $two = $rng->chance(0.3);
            $slots[$index]['groupRoll'] = $roll;

            if ($roll >= $p || ! in_array($slot['type'], self::GROUP_TYPES, true) || $slot['venue'] === null || $personas[$slot['slug']]['status'] !== 'active') {
                continue;
            }

            $author = $personas[$slot['slug']];
            $candidates = [];
            foreach ($personas as $other => $persona) {
                $otherProfile = $state['profiles'][$other];
                if ($other === $slot['slug'] || $persona['city'] !== $author['city'] || $persona['status'] !== 'active' || $otherProfile['rate'] <= 0
                    || $otherProfile['kind'] !== $profile['kind'] || isset($busy[$other.'|'.$slot['day']])
                    || $slot['day'] > $otherProfile['from'] || $slot['day'] < $otherProfile['to']
                    || isset($state['blocked'][$slot['slug'].'|'.$other])) {
                    continue;
                }
                $candidates[] = $other;
            }

            $partners = [];
            foreach ($rng->pickMany($candidates, $two ? 2 : 1) as $other) {
                if (array_filter($partners, fn ($p) => isset($state['blocked'][$p.'|'.$other])) === []) {
                    $partners[] = $other;
                }
            }
            if ($partners === []) {
                continue;
            }

            $members = [$slot['slug'], ...$partners];
            $pace = max(array_map(fn ($m) => $personas[$m]['pace'], $members)) * 1.02;
            $slots[$index]['group'] = $partners;
            $slots[$index]['groupPace'] = $pace;

            foreach ($partners as $partner) {
                $busy[$partner.'|'.$slot['day']] = true;
                $groupSlots[] = [
                    ...$slot,
                    'slug' => $partner,
                    'seed' => $rng->int(1, 2147483000),
                    'group' => array_values(array_diff($members, [$partner])),
                    'groupPace' => $pace,
                    'mirror' => true,
                ];
            }
        }

        $result = [...$slots, ...$groupSlots];
        usort($result, fn ($a, $b) => [$b['day'], $a['startMin'], $a['slug']] <=> [$a['day'], $b['startMin'], $b['slug']]);

        return $result;
    }

    // -- Criação das atividades --------------------------------------------------------------------------------------

    /**
     * @param  list<array<string, mixed>>  $slots
     * @return list<array<string, mixed>> atividades existentes (criadas agora ou antes) para as interações
     */
    private function createActivities(ShowcaseContext $ctx, array $slots, array $state): array
    {
        $created = [];
        $ordinals = [];

        // Do mais antigo para o mais novo, para os ids acompanharem o tempo.
        usort($slots, fn ($a, $b) => [$b['day'], $a['startMin'], $a['slug']] <=> [$a['day'], $b['startMin'], $b['slug']]);

        foreach ($slots as $slot) {
            $slug = $slot['slug'];
            $persona = $ctx->persona($slug);
            $start = $ctx->now()->startOfDay()->subDays($slot['day'])->addMinutes($slot['startMin']);

            $key = $slug.'|'.$start->format('Y-m-d').'|'.($slot['type'] === 'gym' ? 'g' : 'a');
            $ordinals[$key] = ($ordinals[$key] ?? 0) + 1;
            $appId = $this->appId($key.'|'.$ordinals[$key]);

            $user = $ctx->user($slug);
            $activity = Activity::where('user_id', $user->id)->where('app_id', $appId)->first();

            if ($activity === null) {
                if ($start->lessThan($state['createdAt'][$slug]->addHours(2))) {
                    continue;
                }
                $built = $this->build($ctx, $slot, $persona, $state['profiles'][$slug], $start, $appId);
                if ($built === null || $built['row']['start_time']->addSeconds($built['row']['duration'] + 120)->greaterThan($ctx->now())) {
                    continue;
                }
                $activity = $this->store($ctx, $user, $built, $slot, $state);
            }
            $ctx->track($activity);

            $created[] = [
                'id' => $activity->id,
                'slug' => $slug,
                'userId' => $user->id,
                'start' => CarbonImmutable::instance($activity->start_time),
                'end' => CarbonImmutable::instance($activity->start_time)->addSeconds((int) $activity->duration),
                'privacy' => $activity->privacy,
                'type' => $slot['type'],
                'seed' => $slot['seed'],
                'distance' => (float) $activity->distance,
                'photos' => count($activity->media ?? []),
                'group' => $slot['group'] !== [],
                'at' => $slot['venue'] ? ActivitiesRoutes::venue($slot['venue'])['at'] : '',
                'hour' => (int) $activity->start_time->format('G'),
                'bike' => in_array($slot['type'], self::BIKE_TYPES, true),
            ];
        }

        return $created;
    }

    private function appId(string $key): string
    {
        $h = sha1('showcase-activity|'.$key);

        return substr($h, 0, 8).'-'.substr($h, 8, 4).'-4'.substr($h, 13, 3).'-a'.substr($h, 17, 3).'-'.substr($h, 20, 12);
    }

    /**
     * Monta o treino: segmentos de ritmo, simulação da rota, estatísticas, textos e foto.
     *
     * @return array{row: array<string, mixed>, meta: array<string, mixed>, photos: list<string>, group: list<string>}|null
     */
    private function build(ShowcaseContext $ctx, array $slot, array $persona, array $config, CarbonImmutable $start, string $appId): ?array
    {
        $r = new ShowcaseRng($slot['seed']);
        $type = $slot['type'];
        $slug = $slot['slug'];
        $weekday = $start->dayOfWeekIso;
        $localHour = (int) $start->format('G') - ($persona['city'] === 'Manaus' ? 1 : 0);
        $mirror = $slot['mirror'] ?? false;

        // Pequena diferença de largada entre quem corre junto.
        $startJitter = $r->int(-2, 4);
        if ($mirror) {
            $start = $start->addMinutes($startJitter);
        }

        $sport = $this->sportLabel($type, $config);
        $venue = $slot['venue'] ? ActivitiesRoutes::venue($slot['venue']) : null;
        $city = $persona['city'];
        $terrain = in_array($type, self::TRAIL_TYPES, true) ? 'trail' : (in_array($type, self::BIKE_TYPES, true) ? 'bike' : (in_array($type, self::WALK_TYPES, true) ? 'walk' : 'road'));

        // Ritmo: o ritmo típico da pessoa, a tendência de melhora ao longo dos meses e a forma do dia.
        $paceMin = (float) ($slot['groupPace'] ?? $persona['pace']);
        if (($slot['groupPace'] ?? null) === null && $slot['type'] === 'easy' && $config['kind'] === 'trail') {
            $paceMin *= 0.93;
        }
        $trend = 1 + ($persona['level'] === 'iniciante' ? 0.06 : 0.025) * ($slot['day'] / self::WINDOW_DAYS);
        $form = 1 + $r->float(-0.03, 0.03, 3) + (in_array($city, self::HOT_CITIES, true) ? 0.015 : 0.0);
        $baseSpeed = 1000 / ($paceMin * 60) / ($trend * $form);

        $segments = [];
        $title = '';
        $titleVars = ['dow' => ActivitiesTexts::WEEKDAYS[$weekday], 'km' => (int) round($slot['distance'] / 1000), 'n' => 0, 'at' => $venue['at'] ?? ''];
        $pm = fn (float $lo, float $hi): float => 1 / $r->float($lo, $hi, 3);

        switch ($type) {
            case 'gym':
                $minutes = $r->int(35, 75);
                $segments = [];
                $duration = $minutes * 60 + $r->int(0, 59);
                break;

            case 'treadmill':
                $distance = round($slot['distance'] / 10) * 10;
                $speed = $baseSpeed / $r->float(1.0, 1.08, 3);
                $duration = (int) round($distance / $speed);
                break;

            case 'intervals':
                [$segments, $titleVars['n'], $titleVars['w']] = $this->intervals($r, $persona, $baseSpeed, $slot['distance']);
                break;

            case 'fartlek':
                [$segments, $titleVars['n']] = $this->fartlek($r, $slot['distance']);
                break;

            case 'tempo':
                $d = $slot['distance'];
                $warm = min(1500.0, $d * 0.25);
                $cool = min(1000.0, $d * 0.18);
                $segments = [[$warm, $pm(1.08, 1.12)], [$d - $warm - $cool, $pm(0.92, 0.94)], [$cool, $pm(1.1, 1.14)]];
                break;

            case 'progressive':
                $parts = max(3, (int) round($slot['distance'] / 1000));
                for ($i = 0; $i < $parts; $i++) {
                    $segments[] = [$slot['distance'] / $parts, 1 / (1.10 - 0.16 * $i / ($parts - 1))];
                }
                break;

            case 'race':
                $km = $slot['race'];
                $racePace = match (true) {
                    $km <= 5 => 0.92,
                    $km <= 10 => 0.95,
                    default => 0.99,
                };
                $sprint = min(400.0, $slot['distance'] * 0.05);
                $segments = [[$slot['distance'] - $sprint, 1 / ($racePace * $r->float(0.99, 1.01, 3))], [$sprint, 1 / ($racePace * 0.93)]];
                break;

            case 'bike_ritmo':
                $d = $slot['distance'];
                $segments = [[$d * 0.15, $pm(1.08, 1.12)], [$d * 0.62, $pm(0.89, 0.93)], [$d * 0.23, $pm(1.08, 1.14)]];
                break;

            default:
                $factor = match ($type) {
                    'recovery' => $r->float(1.12, 1.19, 3),
                    'long' => $r->float(1.03, $persona['level'] === 'iniciante' ? 1.12 : 1.09, 3),
                    'trail', 'trail_long' => $r->float(1.0, 1.08, 3),
                    'walk', 'walk_long' => $r->float(0.98, 1.05, 3),
                    'walk_fast' => $r->float(0.88, 0.92, 3),
                    'bike' => $r->float(1.1, 1.16, 3),
                    'bike_long' => $r->float(0.98, 1.04, 3),
                    default => $r->float(1.0, 1.07, 3),
                };
                if (($slot['groupPace'] ?? null) !== null) {
                    $factor = $r->float(0.99, 1.03, 3);
                }
                $segments = [[$slot['distance'], 1 / $factor]];
        }

        // Rota e estatísticas.
        $polylines = null;
        $stats = ['gain' => 0.0, 'loss' => 0.0, 'maxAlt' => 0.0, 'maxSpeed' => 0.0];
        if ($venue !== null && $segments !== []) {
            $epoch = $start->getTimestamp();
            $sim = ActivitiesRoutes::simulate($venue, $slot['draws'], $r, $segments, $baseSpeed, $terrain, $epoch);
            $distance = round($sim['distance'], 2);
            $duration = $sim['duration'];
            $stats = $sim;
            $polylines = ['points' => $sim['points'], 'summary_polyline' => ActivitiesRoutes::encodePolyline($sim['points'])];
        } elseif ($type === 'gym') {
            $distance = 0.0;
        } elseif ($type === 'treadmill') {
            $stats['maxSpeed'] = $speed * 1.08;
        } else {
            return null;
        }

        $km = $distance / 1000;
        $titleVars['km'] = (int) round($km);
        $avgSpeed = $duration > 0 && $distance > 0 ? $distance / $duration : 0.0;

        // Título e descrição.
        $titleKey = $this->titleKey($type, $slot, $localHour, $weekday, $r);
        if ($type === 'race') {
            $title = $this->raceTitle($r, $slot['race'], $persona['level']);
        } else {
            $title = ActivitiesTexts::title($r, $titleKey, $titleVars);
            $withPlace = ! str_contains($title, $titleVars['at']) || $titleVars['at'] === '';
            if ($venue !== null && ! in_array($type, ['treadmill', 'gym'], true) && $withPlace && $r->chance(0.55) && ! str_contains($titleKey, 'hike')) {
                $title .= ' '.$venue['at'];
            }
        }

        $descKey = match (true) {
            in_array($type, ['trail', 'trail_long'], true) => 'trail',
            in_array($type, self::WALK_TYPES, true) => 'walk',
            in_array($type, self::BIKE_TYPES, true) => 'bike',
            $type === 'bike_long' => 'bike',
            $type === 'easy' && $persona['level'] === 'iniciante' => 'easy_beginner',
            default => $type,
        };
        $descChance = match (true) {
            $type === 'race' => 0.65,
            in_array($type, ['long', 'trail_long'], true) => 0.45,
            $slot['group'] !== [] => 0.5,
            default => 0.3,
        };
        $describe = $r->chance($descChance);
        $groupDesc = $slot['group'] !== [] && $r->chance(0.5);
        $description = '';
        if ($describe) {
            $pool = $groupDesc ? 'group' : (isset($this->descriptionKeys()[$descKey]) ? $descKey : 'easy');
            $description = ActivitiesTexts::description($r, $pool);
        }

        // Humor, calorias, frequência cardíaca, temperatura.
        $moodU = $r->float(0, 1, 4);
        $mood = $moodU < 0.4 ? null : $this->mood($r, $type);
        $weight = (float) $persona['weight'];
        $kcalFactor = $r->float(0.93, 1.07, 3);
        $calories = match (true) {
            $type === 'gym' => round(($duration / 60) * 5.4 * ($weight / 70) * $kcalFactor, 2),
            $terrain === 'bike' => round($weight * $km * 0.38 * $kcalFactor, 2),
            $terrain === 'walk' => round($weight * $km * 0.56 * $kcalFactor, 2),
            $terrain === 'trail' => round(($weight * $km * 1.03 + $stats['gain'] * $weight * 0.0075) * $kcalFactor, 2),
            $type === 'treadmill' => round($weight * $km * 0.95 * $kcalFactor, 2),
            default => round($weight * $km * 1.0 * $kcalFactor, 2),
        };

        $hr = $this->heartRate($r, $persona, $config, $type, $terrain);
        $temperature = $this->temperature($r, $city, $localHour, $venue === null);

        $meta = ['source' => 'app'];
        if ($distance > 0) {
            $meta['avgSpeed'] = round($avgSpeed, 3);
            $meta['avgPace'] = round($duration / $km, 1);
            $meta['maxSpeed'] = round(max($stats['maxSpeed'], $avgSpeed * 1.05), 3);
        }
        if ($polylines !== null) {
            $meta['elevationGain'] = round($stats['gain'], 1);
            $meta['elevationLoss'] = round($stats['loss'], 1);
            $meta['maxElevation'] = round($stats['maxAlt'], 1);
        }
        if ($hr !== null) {
            $meta['avgHeartRate'] = $hr[0];
            $meta['maxHeartRate'] = $hr[1];
        }
        $meta['temperature'] = $temperature;
        $meta['surface'] = match (true) {
            $type === 'treadmill' => 'Esteira',
            $terrain === 'trail' => 'Trilha',
            $type === 'gym' => null,
            default => 'Cidade',
        };
        if ($mood !== null) {
            $meta['feeling'] = self::FEELINGS[$mood];
        }
        $meta = array_filter($meta, fn ($v) => $v !== null);

        $photos = $this->photos($ctx, $r, $slot, $persona, $appId, $localHour);

        $end = $start->addSeconds($duration);
        $uploaded = $end->addMinutes($r->int(1, 12));

        return [
            'row' => [
                'user_id' => $ctx->user($slug)->id,
                'app_id' => $appId,
                'title' => mb_substr($title, 0, 120),
                'sport_type' => $sport,
                'location' => $venue !== null ? $venue['label'].', '.$city : $city.', '.$persona['state'],
                'start_time' => $start,
                'distance' => $distance,
                'duration' => $duration,
                'calories' => $calories,
                'polylines' => $polylines,
                'privacy' => $this->privacy($r, $persona),
                'description' => $description,
                'mood' => $mood,
                'media' => $photos,
                'created_at' => $uploaded->greaterThan($ctx->now()) ? $ctx->now() : $uploaded,
            ],
            'meta' => $meta,
            'photos' => $photos,
            'group' => $slot['group'],
        ];
    }

    /** @return array<string, true> */
    private function descriptionKeys(): array
    {
        return array_fill_keys(['easy', 'easy_beginner', 'recovery', 'tempo', 'progressive', 'fartlek', 'intervals', 'long', 'group', 'race', 'trail', 'walk', 'bike', 'treadmill', 'gym'], true);
    }

    private function store(ShowcaseContext $ctx, User $user, array $built, array $slot, array $state): Activity
    {
        $row = $built['row'];
        $createdAt = $row['created_at'];
        unset($row['created_at']);

        $taggedUsers = [];
        if ($built['group'] !== []) {
            // Mesmo formato que a API grava (id, nome, avatar e os campos de exibição), sem o perfil completo.
            foreach ($built['group'] as $member) {
                $taggedUsers[] = $ctx->user($member)->only(['id', 'name', 'avatar', 'image_url', 'cover_url', 'nickname', 'profile_url']);
            }
        }

        $private = $row['privacy'] === 'private';
        $activity = new Activity;
        $activity->mergeCasts(['meta' => 'array']);
        $activity->fill([
            ...$row,
            'feed_type' => $private ? 'personal' : 'feed',
            'tagged_users' => $taggedUsers,
        ]);
        $activity->forceFill([
            'meta' => $built['meta'],
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        return $activity;
    }

    private function sportLabel(string $type, array $config): string
    {
        return match (true) {
            $type === 'gym' => 'Musculação',
            $type === 'treadmill' => 'Corrida (esteira)',
            in_array($type, self::TRAIL_TYPES, true) => 'Trail running',
            in_array($type, self::WALK_TYPES, true) => 'Caminhada',
            in_array($type, self::BIKE_TYPES, true) => $config['sportLabel'],
            default => 'Corrida',
        };
    }

    private function titleKey(string $type, array $slot, int $localHour, int $weekday, ShowcaseRng $r): string
    {
        $grouped = $slot['group'] !== [];
        $special = $r->float(0, 1, 3);

        return match (true) {
            $type === 'easy' && $grouped => 'easy_group',
            $type === 'easy' && $weekday <= 5 && $localHour < 7 && $special < 0.25 => 'easy_morning',
            $type === 'easy' && $weekday <= 5 && $localHour >= 11 && $localHour <= 13 && $special < 0.4 => 'easy_noon',
            $type === 'easy' && $localHour >= 19 && $special < 0.35 => 'easy_night',
            $type === 'long' && $grouped => 'long_group',
            $type === 'walk' && $grouped => 'walk_group',
            $type === 'bike' && $grouped => 'bike_group',
            $type === 'bike_long' && $grouped => 'bike_group',
            $type === 'walk_fast' => 'walk_fast',
            $type === 'walk_long' => 'walk_long',
            $type === 'bike_long' => 'bike_long',
            $type === 'bike_ritmo' => 'bike_ritmo',
            default => $type,
        };
    }

    private function raceTitle(ShowcaseRng $r, int $km, string $level): string
    {
        $titles = match (true) {
            $km === 5 && $level === 'iniciante' => ['Minha primeira prova de 5K! 🏅', 'Primeiros 5K de prova!'],
            $km === 5 => ['Prova de 5K', 'Corrida de rua 5K', 'Minha prova de 5K'],
            $km === 10 => ['Prova de 10K', '10K de rua', 'Corrida de rua 10K', 'Prova de 10K 🏅'],
            default => ['Meia maratona!', 'Minha meia maratona', 'Meia maratona - missão cumprida 🏅'],
        };

        return $r->pick($titles);
    }

    /** Intervalado: aquecimento, n tiros de w metros com trote de recuperação e desaquecimento. */
    private function intervals(ShowcaseRng $r, array $persona, float $baseSpeed, float $planned): array
    {
        $elite = in_array($persona['level'], ['avançado', 'elite-amador'], true);
        $options = $elite ? [[10, 400], [8, 400], [6, 800], [5, 1000], [4, 1200], [12, 200], [3, 1600], [6, 600]] : [[6, 400], [8, 400], [5, 800], [4, 800], [6, 200], [4, 1000]];
        [$n, $w] = $r->pick($options);
        $recovery = $w <= 200 ? 200 : ($w <= 400 ? $r->pick([200, 300, 400]) : ($w <= 800 ? 400 : 400));
        $warm = $r->pick([1500, 1800, 2000]);
        $cool = $r->pick([1000, 1200, 1500]);

        $workFactor = 1 / ($persona['level'] === 'elite-amador' ? 0.86 : 0.83);
        $segments = [[(float) $warm, 1 / $r->float(1.1, 1.14, 3)]];
        for ($i = 0; $i < $n; $i++) {
            $segments[] = [(float) $w, $workFactor * (1 + 0.01 * ($i % 2 ? -1 : 1))];
            if ($i < $n - 1) {
                $segments[] = [(float) $recovery, 1 / $r->float(1.25, 1.32, 3)];
            }
        }
        $segments[] = [(float) $cool, 1 / $r->float(1.1, 1.16, 3)];

        return [$segments, $n, $w];
    }

    /** Fartlek: blocos rápidos e leves de tamanho variado entre aquecimento e desaquecimento. */
    private function fartlek(ShowcaseRng $r, float $planned): array
    {
        $segments = [[1200.0, 1 / $r->float(1.1, 1.14, 3)]];
        $budget = max(1500.0, $planned - 2200);
        $used = 0.0;
        $fast = 0;
        while ($used < $budget) {
            $fastLength = (float) $r->pick([200, 300, 400, 500]);
            $easyLength = (float) $r->pick([200, 300, 400]);
            $segments[] = [$fastLength, 1 / $r->float(0.84, 0.89, 3)];
            $segments[] = [$easyLength, 1 / $r->float(1.1, 1.18, 3)];
            $used += $fastLength + $easyLength;
            $fast++;
        }
        $segments[] = [1000.0, 1 / $r->float(1.1, 1.15, 3)];

        return [$segments, $fast];
    }

    private function mood(ShowcaseRng $r, string $type): int
    {
        $weights = in_array($type, ['race', 'long'], true) ? [0 => 7, 1 => 5, 2 => 1] : [0 => 4, 1 => 6, 2 => 2, 3 => 1];

        return (int) $r->weighted($weights);
    }

    /** @return array{0: int, 1: int}|null */
    private function heartRate(ShowcaseRng $r, array $persona, array $config, string $type, string $terrain): ?array
    {
        $noise = $r->float(-0.03, 0.03, 3);
        $spread = $r->int(10, 22);
        $watched = $config['watch'];
        if (! $watched) {
            return null;
        }

        $max = 208 - 0.7 * $persona['age'];
        $pct = match (true) {
            $type === 'gym' => 0.62,
            $type === 'race' => 0.9,
            $type === 'intervals' => 0.84,
            $type === 'tempo' => 0.85,
            $type === 'fartlek' => 0.8,
            $type === 'progressive' => 0.78,
            $type === 'recovery' => 0.66,
            $type === 'long' => 0.74,
            $terrain === 'trail' => 0.8,
            $terrain === 'walk' => $type === 'walk_fast' ? 0.66 : 0.58,
            $terrain === 'bike' => $type === 'bike_ritmo' ? 0.78 : 0.68,
            default => 0.72,
        };

        $avg = (int) round($max * ($pct + $noise));
        $peak = (int) min(round($max * 1.01), $avg + $spread);

        return [$avg, max($peak, $avg + 5)];
    }

    private function temperature(ShowcaseRng $r, string $city, int $hour, bool $indoor): ?int
    {
        $jitter = $r->int(-2, 2);
        if ($indoor) {
            return null;
        }

        [$min, $max] = self::TEMPERATURES[$city];
        $curve = [5 => 0.0, 6 => 0.1, 7 => 0.25, 8 => 0.4, 9 => 0.55, 10 => 0.7, 11 => 0.85, 12 => 0.95, 13 => 1.0, 14 => 1.0, 15 => 0.95, 16 => 0.9, 17 => 0.8, 18 => 0.65, 19 => 0.45, 20 => 0.3, 21 => 0.2];

        return (int) round($min + ($max - $min) * ($curve[max(5, min(21, $hour))] ?? 0.5)) + $jitter;
    }

    private function privacy(ShowcaseRng $r, array $persona): string
    {
        $u = $r->float(0, 1, 4);

        return match ($persona['privacy']) {
            'private' => $u < 0.85 ? 'private' : 'followers',
            'followers' => $u < 0.8 ? 'followers' : 'private',
            default => $u < 0.83 ? 'public' : ($u < 0.96 ? 'followers' : 'private'),
        };
    }

    /**
     * Fotos do treino (~30% têm; mais em provas, grupos e trilhas).
     *
     * @return list<string> URLs absolutas, como o endpoint de upload devolve
     */
    private function photos(ShowcaseContext $ctx, ShowcaseRng $r, array $slot, array $persona, string $appId, int $localHour): array
    {
        $type = $slot['type'];
        $chance = match (true) {
            $type === 'race' => 0.9,
            $slot['group'] !== [] => 0.6,
            in_array($type, self::TRAIL_TYPES, true) => 0.45,
            in_array($type, ['long', 'bike_long', 'walk_long'], true) => 0.4,
            in_array($type, ['gym', 'treadmill'], true) => 0.12,
            in_array($type, self::BIKE_TYPES, true) => 0.3,
            default => 0.2,
        };
        if (in_array('influencer', $persona['traits'], true)) {
            $chance = min(0.7, $chance * 1.5);
        }

        $has = $r->chance($chance);
        $second = $r->chance(0.12);
        $variant = $r->float(0, 1, 3);
        $sunrise = $localHour < 7 && $variant < 0.3;
        if (! $has) {
            return [];
        }

        $primary = match (true) {
            $type === 'race' => $variant < 0.7 ? 'medal_finish' : 'run_race',
            $type === 'gym' => $variant < 0.6 ? 'gym_strength' : 'stretching_recovery',
            $type === 'treadmill' => 'gym_strength',
            $slot['group'] !== [] && ! in_array($type, self::BIKE_TYPES, true) && ! in_array($type, self::WALK_TYPES, true) => 'run_group',
            in_array($type, self::BIKE_TYPES, true) => 'cycling',
            in_array($type, self::WALK_TYPES, true) => $sunrise ? 'scenery_sunrise' : 'walking',
            in_array($type, self::TRAIL_TYPES, true) => $sunrise ? 'scenery_sunrise' : 'run_trail',
            default => $sunrise ? 'scenery_sunrise' : ($variant > 0.93 ? 'shoes_gear' : ($variant > 0.88 ? 'food_healthy' : 'run_road')),
        };

        $tag = substr($appId, 0, 8);
        $urls = [$ctx->images()->pick($primary, $persona['slug'].'-act-'.$tag, 'activities')['url']];
        if ($second) {
            $extra = in_array($type, self::BIKE_TYPES, true) ? 'scenery_sunrise' : ($primary === 'medal_finish' ? 'run_race' : 'scenery_sunrise');
            $urls[] = $ctx->images()->pick($extra, $persona['slug'].'-act2-'.$tag, 'activities')['url'];
        }

        return $urls;
    }

    // -- Curtidas e comentários --------------------------------------------------------------------------------------

    /**
     * @param  list<array<string, mixed>>  $activities
     */
    private function createInteractions(ShowcaseContext $ctx, array $activities, array $state): void
    {
        if ($activities === []) {
            return;
        }

        $ids = array_column($activities, 'id');
        $existingLikes = [];
        $existingComments = [];
        foreach (array_chunk($ids, 400) as $chunk) {
            foreach (DB::table('comments')->where('commentable_type', Activity::class)->whereIn('commentable_id', $chunk)->get(['id', 'user_id', 'body', 'commentable_id', 'parent_id']) as $row) {
                $existingComments[$row->commentable_id.'|'.$row->user_id.'|'.($row->parent_id ?? 0).'|'.md5($row->body)] = $row->id;
            }
            foreach (DB::table('likes')->where('likeable_type', Activity::class)->whereIn('likeable_id', $chunk)->get(['user_id', 'likeable_id']) as $row) {
                $existingLikes[$row->user_id.'|A|'.$row->likeable_id] = true;
            }
        }
        $commentIds = array_filter(array_values($existingComments));
        foreach (array_chunk($commentIds, 400) as $chunk) {
            foreach (DB::table('likes')->where('likeable_type', Comment::class)->whereIn('likeable_id', $chunk)->get(['user_id', 'likeable_id']) as $row) {
                $existingLikes[$row->user_id.'|C|'.$row->likeable_id] = true;
            }
        }

        $personas = $ctx->personas();
        $order = array_keys($personas);

        foreach ($activities as $a) {
            $r = new ShowcaseRng($a['seed'] ^ 0x5BD1E995);
            $author = $a['slug'];
            $authorPersona = $personas[$author];
            $authorHidden = $authorPersona['status'] !== 'active';
            $boost = $this->interestBoost($a);
            $likes = [];
            $commenters = [];

            foreach ($order as $other) {
                // Quatro sorteios por candidato, sempre.
                $uLike = $r->float(0, 1, 4);
                $uDelay = $r->float(0, 1, 4);
                $uComment = $r->float(0, 1, 4);
                $uCommentDelay = $r->float(0, 1, 4);

                if ($other === $author || isset($state['blocked'][$author.'|'.$other]) || $a['privacy'] === 'private') {
                    continue;
                }
                $persona = $personas[$other];
                $follows = isset($state['follows'][$other][$author]);
                if ($a['privacy'] === 'followers' && ! $follows) {
                    continue;
                }

                $hidden = $persona['status'] !== 'active';
                $profile = $state['profiles'][$other];
                $sameCity = $persona['city'] === $authorPersona['city'];

                if ($hidden) {
                    // Contas banidas/suspensas curtiram antes de serem barradas: só treinos antigos e poucas.
                    $cutoff = $persona['status'] === 'banned' ? 55 : 38;
                    $p = $a['start']->diffInDays($ctx->now(), true) >= $cutoff ? 0.018 : 0.0;
                    $pComment = 0.0;
                } else {
                    $tie = $follows ? 1.0 : ($a['privacy'] === 'public' ? ($sameCity ? 0.1 : 0.03) * (in_array('influencer', $authorPersona['traits'], true) ? 3 : 1) : 0.0);
                    $p = min(0.92, 0.5 * $boost * $profile['generosity'] * $tie * ($authorHidden ? 0.5 : 1.0));
                    $pComment = min(0.5, ($follows ? 0.07 : ($sameCity ? 0.012 : 0.0)) * $boost * $profile['generosity']);
                }

                if ($uLike < $p) {
                    $when = $this->afterActivity($ctx, $r, $a['end'], 6 + 300 * -log(1 - min(0.999, $uDelay)), $state['createdAt'][$other]);
                    if ($when !== null) {
                        $likes[] = [$other, $when];
                    }
                }
                if ($uComment < $pComment && ! $hidden) {
                    $when = $this->afterActivity($ctx, $r, $a['end'], 12 + 420 * -log(1 - min(0.999, $uCommentDelay)), $state['createdAt'][$other]);
                    if ($when !== null) {
                        $commenters[] = [$other, $when];
                    }
                }
            }

            foreach ($likes as [$other, $when]) {
                $this->like($ctx, $state['ids'][$other], Activity::class, $a['id'], 'A', $when, $existingLikes);
            }

            $this->comments($ctx, $r, $a, array_slice($commenters, 0, 4), $state, $existingComments, $existingLikes);
        }
    }

    /** Quão "curtível" é o treino (prova e foto rendem mais; esteira e musculação, menos). */
    private function interestBoost(array $a): float
    {
        $boost = match (true) {
            $a['type'] === 'race' => 1.5,
            in_array($a['type'], ['long', 'trail_long', 'bike_long', 'walk_long'], true) => 1.15,
            in_array($a['type'], ['trail', 'intervals'], true) => 1.05,
            $a['type'] === 'gym' => 0.8,
            $a['type'] === 'treadmill' => 0.75,
            default => 0.95,
        };

        return $boost * ($a['photos'] > 0 ? 1.25 : 1.0) * ($a['group'] ? 1.2 : 1.0);
    }

    /**
     * Instante de uma interação depois do treino: em horário de quem está acordado, depois da criação da conta de
     * quem interage e nunca no futuro (senão não existe).
     */
    private function afterActivity(ShowcaseContext $ctx, ShowcaseRng $r, CarbonImmutable $end, float $delayMinutes, CarbonImmutable $accountCreated): ?CarbonImmutable
    {
        $when = $end->addMinutes((int) round(min($delayMinutes, 60 * 24 * 6)));
        $hour = (int) $when->format('G');
        if ($hour < 6) {
            $when = $when->setTime(6, 20)->addMinutes($r->int(0, 150));
        }
        if ($when->lessThan($accountCreated->addHour())) {
            return null;
        }

        return $when->greaterThan($ctx->now()) ? null : $when;
    }

    /**
     * @param  array<string, true>  $existingLikes
     */
    private function like(ShowcaseContext $ctx, int $userId, string $type, int $id, string $kind, CarbonImmutable $when, array &$existingLikes): void
    {
        $key = $userId.'|'.$kind.'|'.$id;
        if (isset($existingLikes[$key])) {
            return;
        }
        $existingLikes[$key] = true;

        $ctx->insertTracked('likes', [
            'user_id' => $userId,
            'likeable_id' => $id,
            'likeable_type' => $type,
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }

    /**
     * Comentários de uma atividade, com respostas do autor (e às vezes uma tréplica) e curtidas do autor nos comentários.
     *
     * @param  list<array{0: string, 1: CarbonImmutable}>  $commenters
     */
    private function comments(ShowcaseContext $ctx, ShowcaseRng $r, array $a, array $commenters, array $state, array &$existingComments, array &$existingLikes): void
    {
        $personas = $ctx->personas();
        $author = $a['slug'];
        $authorId = $state['ids'][$author];
        $authorPersona = $personas[$author];
        $authorHidden = $authorPersona['status'] !== 'active';

        $tags = [];
        foreach ([
            'race' => $a['type'] === 'race',
            'long' => in_array($a['type'], ['long', 'trail_long', 'bike_long', 'walk_long'], true),
            'intervals' => $a['type'] === 'intervals',
            'tempo' => in_array($a['type'], ['tempo', 'progressive', 'fartlek'], true),
            'trail' => in_array($a['type'], ['trail', 'trail_long'], true),
            'bike' => $a['bike'],
            'walk' => in_array($a['type'], self::WALK_TYPES, true),
            'photo' => $a['photos'] > 0,
            'beginner' => $authorPersona['level'] === 'iniciante' && ! in_array($a['type'], self::WALK_TYPES, true),
            'group' => $a['group'],
            'morning' => $a['hour'] < 7,
        ] as $tag => $on) {
            if ($on) {
                $tags[] = $tag;
            }
        }

        $used = [];
        foreach ($commenters as [$other, $when]) {
            [$text, $answers] = ActivitiesTexts::comment($r, $tags, $a['at'], $a['bike'], (string) $a['hour']);
            $replyChance = $answers !== [] ? 0.95 : 0.55;
            $reply = $r->chance($replyChance);
            $replyDelay = 15 + 300 * -log(1 - min(0.999, $r->float(0, 1, 4)));
            $replyText = $answers !== [] ? $r->pick($answers) : ActivitiesTexts::authorReply($r, $authorPersona['gender']);
            $followUp = $r->chance($answers !== [] ? 0.45 : 0.1);
            $followDelay = 10 + 120 * -log(1 - min(0.999, $r->float(0, 1, 4)));
            $followText = ActivitiesTexts::followUp($r);
            $authorLikes = $r->chance(0.45);
            $likeDelay = 5 + 200 * -log(1 - min(0.999, $r->float(0, 1, 4)));

            if (isset($used[$other])) {
                continue;
            }
            $used[$other] = true;

            $otherId = $state['ids'][$other];
            $commentId = $this->comment($ctx, $a['id'], $otherId, null, $text, $when, $existingComments);

            $repliedAt = null;
            if ($reply && ! $authorHidden) {
                $repliedAt = $this->afterActivity($ctx, $r, $when, $replyDelay, $state['createdAt'][$author]);
                if ($repliedAt !== null) {
                    $replyId = $this->comment($ctx, $a['id'], $authorId, $commentId, $replyText, $repliedAt, $existingComments);
                    if ($followUp) {
                        $followAt = $this->afterActivity($ctx, $r, $repliedAt, $followDelay, $state['createdAt'][$other]);
                        if ($followAt !== null) {
                            $this->comment($ctx, $a['id'], $otherId, $replyId, $followText, $followAt, $existingComments);
                        }
                    }
                }
            }

            if ($authorLikes && ! $authorHidden) {
                $likedAt = $this->afterActivity($ctx, $r, $when, $likeDelay, $state['createdAt'][$author]);
                if ($likedAt !== null) {
                    $this->like($ctx, $authorId, Comment::class, $commentId, 'C', $likedAt, $existingLikes);
                }
            }
        }
    }

    /**
     * @param  array<string, int>  $existing
     */
    private function comment(ShowcaseContext $ctx, int $activityId, int $userId, ?int $parentId, string $body, CarbonImmutable $when, array &$existing): int
    {
        $key = $activityId.'|'.$userId.'|'.($parentId ?? 0).'|'.md5($body);
        if (isset($existing[$key])) {
            return $existing[$key];
        }

        $id = $ctx->insertTracked('comments', [
            'user_id' => $userId,
            'parent_id' => $parentId,
            'body' => $body,
            'commentable_type' => Activity::class,
            'commentable_id' => $activityId,
            'created_at' => $when,
            'updated_at' => $when,
        ]);

        return $existing[$key] = $id;
    }
}
