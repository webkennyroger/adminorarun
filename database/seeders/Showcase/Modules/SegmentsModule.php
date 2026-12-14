<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Activity;
use App\Models\Segment;
use App\Models\SegmentEffort;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Illuminate\Support\Str;

/**
 * Segmentos em trechos conhecidos das cidades das personas e os esforços (tempos) de quem passou por eles.
 *
 * O backend só guarda início, fim e raio do segmento; o trajeto abaixo (`points`) serve para desenhar a rota das
 * atividades de apoio. `segment_efforts.activity_id` é NOT NULL e único por segmento, então cada esforço ganha uma
 * atividade própria (`app_id` = `showcase-segment-<segmento>-<persona>-<n>`), com rota GPS e carimbo de tempo por
 * ponto, no mesmo formato que o app envia: aquecimento, o trecho do segmento e desaceleração. Essas atividades
 * entram no módulo `segments` (e no purge dele), não no `activities`.
 *
 * Nomes de esporte seguem o app (`Corrida`, `Ciclismo`, `Caminhada`), pois o app cria o segmento com o esporte da
 * atividade e o job `MatchSegmentsForActivity` compara `segments.sport_type` com `activities.sport_type`.
 * O modelo não tem estrela/favorito de segmento nem recorde por gênero (KOM/QOM): o ranking é só o melhor tempo por
 * usuário (`SegmentController::show`), que é o que as telas mostram.
 */
class SegmentsModule extends ShowcaseModule
{
    private const RADIUS_M = 40;

    /** Esforços só nos últimos 90 dias. */
    private const WINDOW_DAYS = 90;

    /** Cidades vizinhas: quem mora lá aparece nos segmentos da outra com frequência maior que um visitante qualquer. */
    private const NEAR = [
        'São Paulo' => ['Campinas', 'Santos'],
        'Campinas' => ['São Paulo', 'Santos'],
        'Santos' => ['São Paulo', 'Campinas'],
    ];

    /** Esporte da atividade a partir do esporte da persona (trilheiros também correm no asfalto). */
    private const SPORT_OF = [
        'corrida de rua' => 'Corrida',
        'trail' => 'Corrida',
        'ciclismo' => 'Ciclismo',
        'caminhada' => 'Caminhada',
    ];

    /** Quanto a pessoa "aperta" no segmento em relação ao ritmo típico de treino (menor = mais rápido). */
    private const PUSH = ['iniciante' => 0.97, 'intermediário' => 0.93, 'avançado' => 0.91, 'elite-amador' => 0.9];

    /**
     * `alt`: [altitude do início em metros, perfil `climb` (subida contínua) ou `rolling` (ondulado), ganho em metros].
     * `popular`: atrai visitantes de outras cidades. Coordenadas aproximadas dos trajetos reais.
     */
    private const SEGMENTS = [
        'ibirapuera' => [
            'name' => 'Volta do Ibirapuera', 'sport' => 'Corrida', 'city' => 'São Paulo', 'place' => 'no Ibirapuera',
            'location' => 'Parque Ibirapuera, São Paulo', 'creator' => 'mariana.alves', 'popular' => true, 'alt' => [735, 'rolling', 14],
            'points' => [[-23.5878, -46.6596], [-23.5840, -46.6590], [-23.5822, -46.6568], [-23.5826, -46.6540], [-23.5850, -46.6522], [-23.5890, -46.6518], [-23.5935, -46.6525], [-23.5965, -46.6545], [-23.5972, -46.6575], [-23.5950, -46.6598], [-23.5915, -46.6600], [-23.5892, -46.6599]],
        ],
        'lago-ibirapuera' => [
            'name' => 'Caminhada do Lago do Ibirapuera', 'sport' => 'Caminhada', 'city' => 'São Paulo', 'place' => 'no Ibirapuera',
            'location' => 'Parque Ibirapuera, São Paulo', 'creator' => 'patricia.lacerda', 'popular' => true, 'alt' => [733, 'rolling', 6],
            'points' => [[-23.5888, -46.6575], [-23.5893, -46.6552], [-23.5890, -46.6530], [-23.5872, -46.6522], [-23.5852, -46.6530], [-23.5846, -46.6552], [-23.5855, -46.6572], [-23.5872, -46.6580]],
        ],
        'lagoa' => [
            'name' => 'Reta da Lagoa', 'sport' => 'Corrida', 'city' => 'Rio de Janeiro', 'place' => 'na Lagoa',
            'location' => 'Lagoa Rodrigo de Freitas, Rio de Janeiro', 'creator' => 'fernanda.bastos', 'popular' => true, 'alt' => [4, 'rolling', 3],
            'points' => [[-22.9812, -43.2058], [-22.9770, -43.2052], [-22.9730, -43.2046], [-22.9690, -43.2038]],
        ],
        'vista-chinesa' => [
            'name' => 'Subida da Vista Chinesa', 'sport' => 'Corrida', 'city' => 'Rio de Janeiro', 'place' => 'na Vista Chinesa',
            'location' => 'Estrada da Vista Chinesa, Rio de Janeiro', 'creator' => 'lucas.pimentel', 'popular' => false, 'alt' => [95, 'climb', 230],
            'points' => [[-22.9676, -43.2371], [-22.9692, -43.2398], [-22.9701, -43.2431], [-22.9690, -43.2465], [-22.9672, -43.2490], [-22.9650, -43.2513]],
        ],
        'barigui' => [
            'name' => 'Ladeira do Barigui', 'sport' => 'Corrida', 'city' => 'Curitiba', 'place' => 'no Barigui',
            'location' => 'Parque Barigui, Curitiba', 'creator' => 'matheus.kowalski', 'popular' => false, 'alt' => [905, 'climb', 34],
            'points' => [[-25.4262, -49.3086], [-25.4247, -49.3077], [-25.4232, -49.3070], [-25.4217, -49.3058], [-25.4204, -49.3049]],
        ],
        'boa-viagem' => [
            'name' => 'Orla de Boa Viagem 3K', 'sport' => 'Corrida', 'city' => 'Recife', 'place' => 'na orla de Boa Viagem',
            'location' => 'Av. Boa Viagem, Recife', 'creator' => 'tatiane.mendes', 'popular' => true, 'alt' => [3, 'rolling', 2],
            'points' => [[-8.1018, -34.8896], [-8.1080, -34.8920], [-8.1150, -34.8946], [-8.1220, -34.8972], [-8.1275, -34.8992]],
        ],
        'pedal-boa-viagem' => [
            'name' => 'Pedal da Av. Boa Viagem', 'sport' => 'Ciclismo', 'city' => 'Recife', 'place' => 'na orla de Boa Viagem',
            'location' => 'Av. Boa Viagem, Recife', 'creator' => 'thiago.cavalcanti', 'popular' => false, 'alt' => [3, 'rolling', 4],
            'points' => [[-8.0905, -34.8835], [-8.1040, -34.8903], [-8.1215, -34.8972], [-8.1400, -34.9030], [-8.1530, -34.9070]],
        ],
        'sprint-beira-mar' => [
            'name' => 'Sprint da Beira-Mar', 'sport' => 'Corrida', 'city' => 'Fortaleza', 'place' => 'na Beira-Mar',
            'location' => 'Av. Beira Mar, Fortaleza', 'creator' => 'sabrina.lopes', 'popular' => false, 'alt' => [6, 'rolling', 2],
            'points' => [[-3.7250, -38.4980], [-3.7248, -38.4950], [-3.7243, -38.4920], [-3.7236, -38.4895]],
        ],
        'pedal-beira-mar' => [
            'name' => 'Pedal da Beira-Mar', 'sport' => 'Ciclismo', 'city' => 'Fortaleza', 'place' => 'na Beira-Mar',
            'location' => 'Av. Beira Mar, Fortaleza', 'creator' => 'gustavo.ferraz', 'popular' => false, 'alt' => [5, 'rolling', 5],
            'points' => [[-3.7190, -38.5105], [-3.7240, -38.5000], [-3.7248, -38.4930], [-3.7220, -38.4850], [-3.7195, -38.4800], [-3.7230, -38.4730]],
        ],
        'orla-guaiba' => [
            'name' => 'Orla do Guaíba do Gasômetro ao Beira-Rio', 'sport' => 'Ciclismo', 'city' => 'Porto Alegre', 'place' => 'na orla do Guaíba',
            'location' => 'Orla do Guaíba, Porto Alegre', 'creator' => 'eduardo.prado', 'popular' => false, 'alt' => [4, 'rolling', 3],
            'points' => [[-30.0390, -51.2322], [-30.0470, -51.2303], [-30.0550, -51.2310], [-30.0620, -51.2345], [-30.0655, -51.2368]],
        ],
        'eixao' => [
            'name' => 'Eixão do Lazer', 'sport' => 'Ciclismo', 'city' => 'Brasília', 'place' => 'no Eixão',
            'location' => 'Eixo Rodoviário, Brasília', 'creator' => 'leticia.barreto', 'popular' => true, 'alt' => [1085, 'rolling', 18],
            'points' => [[-15.7830, -47.9030], [-15.7900, -47.9040], [-15.7980, -47.9035], [-15.8050, -47.9020], [-15.8100, -47.9010]],
        ],
        'parque-da-cidade' => [
            'name' => 'Reta do Parque da Cidade', 'sport' => 'Corrida', 'city' => 'Brasília', 'place' => 'no Parque da Cidade',
            'location' => 'Parque da Cidade Sarah Kubitschek, Brasília', 'creator' => 'felipe.araujo', 'popular' => false, 'alt' => [1100, 'rolling', 6],
            'points' => [[-15.7965, -47.9040], [-15.8010, -47.9026], [-15.8060, -47.9010], [-15.8110, -47.8996]],
        ],
        'pampulha' => [
            'name' => 'Orla da Pampulha', 'sport' => 'Corrida', 'city' => 'Belo Horizonte', 'place' => 'na Pampulha',
            'location' => 'Lagoa da Pampulha, Belo Horizonte', 'creator' => 'vinicius.rezende', 'popular' => false, 'alt' => [800, 'rolling', 12],
            'points' => [[-19.8517, -43.9733], [-19.8545, -43.9700], [-19.8590, -43.9690], [-19.8640, -43.9710], [-19.8665, -43.9740]],
        ],
        'beira-mar-norte' => [
            'name' => 'Beira-Mar Norte 4K', 'sport' => 'Corrida', 'city' => 'Florianópolis', 'place' => 'na Beira-Mar Norte',
            'location' => 'Av. Beira-Mar Norte, Florianópolis', 'creator' => 'priscila.andrade', 'popular' => true, 'alt' => [3, 'rolling', 4],
            'points' => [[-27.5845, -48.5455], [-27.5800, -48.5410], [-27.5762, -48.5360], [-27.5742, -48.5300], [-27.5750, -48.5230]],
        ],
        'barra-ondina' => [
            'name' => 'Orla da Barra a Ondina', 'sport' => 'Corrida', 'city' => 'Salvador', 'place' => 'na orla da Barra',
            'location' => 'Av. Oceânica, Salvador', 'creator' => 'juliana.menezes', 'popular' => false, 'alt' => [6, 'rolling', 9],
            'points' => [[-13.0103, -38.5330], [-13.0085, -38.5265], [-13.0082, -38.5200], [-13.0085, -38.5135], [-13.0090, -38.5090]],
        ],
    ];

    private const TITLES = [
        'Corrida' => [
            'morning' => ['Corrida da manhã', 'Rodagem de manhã cedo', 'Treino matinal'],
            'noon' => ['Corrida na hora do almoço', 'Treino de almoço'],
            'evening' => ['Corrida no fim da tarde', 'Corrida depois do trabalho', 'Treino da noite'],
        ],
        'Ciclismo' => [
            'morning' => ['Pedal da manhã', 'Pedal de domingo', 'Pedal antes do trabalho'],
            'noon' => ['Pedal de almoço', 'Pedal rápido'],
            'evening' => ['Pedal do fim da tarde', 'Pedal depois do trabalho'],
        ],
        'Caminhada' => [
            'morning' => ['Caminhada da manhã', 'Caminhada com as amigas', 'Caminhada leve'],
            'noon' => ['Caminhada do almoço', 'Caminhada leve'],
            'evening' => ['Caminhada do fim da tarde', 'Caminhada para desacelerar'],
        ],
    ];

    private const NOTES_PR = [
        'Novo PR no trecho! 🔥',
        'Bati meu recorde no segmento, a perna respondeu hoje.',
        'Melhorei o tempo no segmento, vamos que vamos.',
        'PR no segmento 💪 O treino de ritmo está valendo.',
    ];

    private const NOTES_OTHER = [
        'Treino leve, só apertei um pouco no segmento.',
        'Dia de calor, mas deu pra manter o ritmo.',
        'Rodagem tranquila, sem forçar.',
        'Perna pesada hoje, fica para a próxima.',
        'Passei pelo segmento com o pessoal, bom demais.',
    ];

    /** Ritmo (min/km) usado para os esforços do dono, que não é uma persona. */
    private const OWNER_PACE = 5.9;

    public function name(): string
    {
        return 'segments';
    }

    public function dependsOn(): array
    {
        return ['users'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();
        $segments = [];

        foreach (self::SEGMENTS as $key => $def) {
            $segments[$key] = $this->createSegment($ctx, $key, $def);
        }

        foreach (self::SEGMENTS as $key => $def) {
            foreach ($ctx->personas() as $slug => $persona) {
                // Todos os sorteios acontecem sempre, na mesma ordem, existam ou não os registros (determinismo).
                $isLocal = $persona['city'] === $def['city'];
                $chance = match (true) {
                    $isLocal => 0.95,
                    in_array($persona['city'], self::NEAR[$def['city']] ?? [], true) => 0.6,
                    $def['popular'] => 0.5,
                    $def['sport'] === 'Ciclismo' => 0.35, // quem pedala costuma levar a bike nas viagens
                    default => 0.1,
                };
                $joins = $rng->chance($chance);
                $localCount = $rng->int(2, 5);
                $visitCount = $rng->chance(0.2) ? 2 : 1;
                $ability = $rng->float(0.985, 1.015, 3);
                $improvement = $rng->float(0.015, 0.06, 3);

                $count = $isLocal ? $localCount : $visitCount;
                $eligible = $joins
                    && $persona['status'] === 'active'
                    && ! in_array('new_account', $persona['traits'], true)
                    && $persona['privacy'] !== 'private'
                    && (self::SPORT_OF[$persona['sport']] ?? null) === $def['sport'];

                $segment = $segments[$key];
                $from = min(self::WINDOW_DAYS, $persona['joined_days_ago'] - 1, $segment['age'] - 1);

                // Sorteios dos esforços (datas, ruído, aquecimento...) também fora do `if`, pelo mesmo motivo.
                $efforts = $this->drawEfforts($ctx, $count, $from, $persona['hour'], $persona['level'], $def['sport']);

                $user = $ctx->users()->get($slug);
                if (! $eligible || $user === null || $segment['model'] === null || $from < 2) {
                    continue;
                }

                $who = [
                    'slug' => $slug,
                    'pace' => (float) $persona['pace'],
                    'level' => $persona['level'],
                    'weight' => (float) $persona['weight'],
                    'privacy' => $persona['privacy'],
                    'hour' => $persona['hour'],
                ];
                $this->createEfforts($ctx, $key, $def, $segment['model'], $user, $who, $efforts, $ability, $improvement);
            }
        }

        $this->seedOwner($ctx, $segments);
    }

    /**
     * Cria (ou reaproveita) o segmento. Devolve o model, a idade em dias e o comprimento do trajeto.
     *
     * @param  array<string, mixed>  $def
     * @return array{model: Segment|null, age: int}
     */
    private function createSegment(ShowcaseContext $ctx, string $key, array $def): array
    {
        $creator = $ctx->users()->get($def['creator']);
        $creatorPersona = $ctx->persona($def['creator']);
        $age = min($creatorPersona['joined_days_ago'] - 1, $ctx->rng()->int(78, 100));
        $createdAt = $ctx->moment($age, $age);

        if ($creator === null) {
            return ['model' => null, 'age' => $age];
        }

        $first = $def['points'][0];
        $last = $def['points'][array_key_last($def['points'])];

        $segment = Segment::where('name', $def['name'])->where('created_by', $creator->id)->first();
        if (! $segment) {
            $segment = new Segment([
                'name' => $def['name'],
                'sport_type' => $def['sport'],
                'start_lat' => $first[0],
                'start_lng' => $first[1],
                'end_lat' => $last[0],
                'end_lng' => $last[1],
                'radius_m' => self::RADIUS_M,
                'created_by' => $creator->id,
            ]);
            $segment->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }
        $ctx->track($segment, extra: ['key' => $key]);

        return ['model' => $segment, 'age' => max(2, (int) round(CarbonImmutable::instance($segment->created_at)->diffInDays($ctx->now(), true)))];
    }

    /**
     * Sorteios de cada esforço de uma pessoa em um segmento, em ordem cronológica.
     *
     * @return list<array<string, mixed>>
     */
    private function drawEfforts(ShowcaseContext $ctx, int $count, int $from, int $hour, string $level, string $sport): array
    {
        $rng = $ctx->rng();
        $weights = [max(4, $hour - 1) => 2, $hour => 8, min(22, $hour + 1) => 3];
        $warm = match ($sport) {
            'Ciclismo' => [2000, 6000],
            'Caminhada' => [200, 700],
            default => $level === 'iniciante' ? [500, 1200] : [1000, 2800],
        };

        $efforts = [];
        for ($i = 0; $i < $count; $i++) {
            $efforts[] = [
                'when' => $ctx->moment(max(2, $from), 1, $weights),
                'noise' => $rng->float(-0.012, 0.012, 3),
                'warm_m' => $rng->int($warm[0], $warm[1]),
                'cool_m' => (int) round($rng->int($warm[0], $warm[1]) * 0.6),
                'warm_pace' => $rng->float(1.05, 1.15, 3),
                'cool_pace' => $rng->float(1.08, 1.2, 3),
                'title' => $rng->int(0, 99),
                'place_in_title' => $rng->chance(0.6),
                'note' => $rng->chance(0.45),
                'note_pick' => $rng->int(0, 99),
                'mood' => $rng->chance(0.35) ? $rng->int(3, 5) : null,
                'delay' => $rng->int(2, 14),
            ];
        }
        usort($efforts, fn ($a, $b) => $a['when']->getTimestamp() <=> $b['when']->getTimestamp());

        return $efforts;
    }

    /**
     * @param  array<string, mixed>  $def
     * @param  array<string, mixed>  $who
     * @param  list<array<string, mixed>>  $efforts
     */
    private function createEfforts(ShowcaseContext $ctx, string $key, array $def, Segment $segment, User $user, array $who, array $efforts, float $ability, float $improvement): void
    {
        $path = $this->buildPath($def['points']);
        $count = count($efforts);
        $best = null;

        foreach ($efforts as $index => $effort) {
            // Melhora gradual ao longo das semanas (o primeiro esforço é o mais lento) mais o ruído de cada dia.
            $progress = $count > 1 ? 1 - $index / ($count - 1) : 0.5;
            $seconds = (int) round($this->baseSeconds($def, $path['length'], $who) * $ability * (1 + $improvement * $progress) * (1 + $effort['noise']));
            $isPr = $best === null || $seconds < $best;
            $best = $best === null ? $seconds : min($best, $seconds);

            $this->createEffort($ctx, $key, $def, $segment, $path, $user, $who, $index + 1, $effort, $seconds, $isPr && $count > 1 && $index > 0);
        }
    }

    /** Tempo "de referência" no trecho: ritmo da pessoa, quanto ela aperta, subida e sprint. */
    private function baseSeconds(array $def, float $length, array $who): float
    {
        $km = $length / 1000;
        $push = $def['sport'] === 'Ciclismo' ? 0.95 : ($def['sport'] === 'Caminhada' ? 0.96 : (self::PUSH[$who['level']] ?? 0.93));
        $grade = $def['alt'][1] === 'climb' ? $def['alt'][2] / $length * 100 : 0.0;
        $climb = 1 + $grade * match ($def['sport']) {
            'Ciclismo' => 0.15,
            'Caminhada' => 0.03,
            default => 0.035,
        };
        $sprint = $def['sport'] === 'Corrida' && $km < 1.2 ? 0.9 : 1.0;

        return $km * $who['pace'] * 60 * $push * $climb * $sprint;
    }

    /**
     * Cria a atividade de apoio (rota com carimbo de tempo) e o esforço, ambos registrados.
     *
     * @param  array<string, mixed>  $def
     * @param  array{pts: list<array{0: float, 1: float}>, cum: list<float>, length: float}  $path
     * @param  array<string, mixed>  $who
     * @param  array<string, mixed>  $effort
     */
    private function createEffort(ShowcaseContext $ctx, string $key, array $def, Segment $segment, array $path, User $user, array $who, int $number, array $effort, int $seconds, bool $isPr): void
    {
        $appId = 'showcase-segment-'.$key.'-'.$who['slug'].'-'.$number;
        $when = $effort['when'];

        $activity = Activity::where('user_id', $user->id)->where('app_id', $appId)->first();
        if (! $activity) {
            $route = $this->buildRoute($def, $path, $when, $seconds, $who, $effort);
            $titles = self::TITLES[$def['sport']][$when->hour < 10 ? 'morning' : ($when->hour < 15 ? 'noon' : 'evening')];
            $title = $titles[$effort['title'] % count($titles)];
            if ($effort['place_in_title']) {
                $title .= ' '.$def['place'];
            }
            $notes = $isPr ? self::NOTES_PR : self::NOTES_OTHER;
            $kcalPerKm = match ($def['sport']) {
                'Ciclismo' => 0.4,
                'Caminhada' => 0.55,
                default => 1.0,
            };
            $createdAt = $when->addSeconds($route['duration'] + $effort['delay'] * 60);

            $activity = Activity::withoutEvents(function () use ($user, $appId, $title, $def, $when, $route, $who, $kcalPerKm, $effort, $notes, $createdAt) {
                $activity = new Activity([
                    'user_id' => $user->id,
                    'app_id' => $appId,
                    'title' => $title,
                    'sport_type' => $def['sport'],
                    'start_time' => $when,
                    'distance' => round($route['distance'], 2),
                    'duration' => $route['duration'],
                    'calories' => round($route['distance'] / 1000 * $who['weight'] * $kcalPerKm, 2),
                    'polylines' => ['points' => $route['points'], 'summary_polyline' => $this->encodePolyline($route['points'])],
                    'privacy' => $who['privacy'],
                    'feed_type' => 'personal',
                    'location' => $def['location'],
                    'description' => $effort['note'] ? $notes[$effort['note_pick'] % count($notes)] : null,
                    'mood' => $effort['mood'],
                    'media' => [],
                    'tagged_users' => [],
                ]);
                $activity->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

                return $activity;
            });
        }
        $ctx->track($activity);

        $row = SegmentEffort::where('segment_id', $segment->id)->where('activity_id', $activity->id)->first();
        if (! $row) {
            $achievedAt = CarbonImmutable::instance($activity->start_time);
            $row = new SegmentEffort([
                'segment_id' => $segment->id,
                'activity_id' => $activity->id,
                'user_id' => $user->id,
                'duration_seconds' => $seconds,
                'achieved_at' => $achievedAt,
            ]);
            $row->forceFill(['created_at' => $activity->created_at, 'updated_at' => $activity->created_at])->save();
        }
        $ctx->track($row);
    }

    /**
     * O dono (super-admin) ganha 2 esforços em um segmento de corrida da cidade dele, ou no Ibirapuera se a cidade
     * do perfil não tem segmento, para ver "seu tempo" no ranking. Só linhas novas e registradas; o perfil não muda.
     *
     * @param  array<string, array{model: Segment|null, age: int}>  $segments
     */
    private function seedOwner(ShowcaseContext $ctx, array $segments): void
    {
        $rng = $ctx->rng();
        $ability = $rng->float(0.985, 1.015, 3);
        $improvement = $rng->float(0.025, 0.045, 3);
        $efforts = [];
        foreach ([[44, 36], [12, 5]] as [$fromDay, $toDay]) {
            $efforts[] = [
                'when' => $ctx->moment($fromDay, $toDay, [6 => 6, 7 => 4, 18 => 6, 19 => 4]),
                'noise' => $rng->float(-0.012, 0.012, 3),
                'warm_m' => $rng->int(1000, 2200),
                'cool_m' => $rng->int(600, 1300),
                'warm_pace' => $rng->float(1.05, 1.15, 3),
                'cool_pace' => $rng->float(1.08, 1.2, 3),
                'title' => $rng->int(0, 99),
                'place_in_title' => $rng->chance(0.6),
                'note' => $rng->chance(0.5),
                'note_pick' => $rng->int(0, 99),
                'mood' => $rng->int(3, 5),
                'delay' => $rng->int(2, 14),
            ];
        }

        $owner = $ctx->owner();
        if ($owner === null) {
            return;
        }

        $city = Str::lower(Str::ascii((string) $owner->profile?->city));
        $key = 'ibirapuera';
        foreach (self::SEGMENTS as $candidate => $def) {
            if ($def['sport'] === 'Corrida' && $city !== '' && Str::lower(Str::ascii($def['city'])) === $city) {
                $key = $candidate;
                break;
            }
        }

        $segment = $segments[$key]['model'] ?? null;
        if ($segment === null) {
            return;
        }

        $who = ['slug' => 'dono', 'pace' => self::OWNER_PACE, 'level' => 'intermediário', 'weight' => 72.0, 'privacy' => 'public', 'hour' => 6];
        $this->createEfforts($ctx, $key, self::SEGMENTS[$key], $segment, $owner, $who, $efforts, $ability, $improvement);
    }

    // -- Geometria -------------------------------------------------------------------------------------------------

    /**
     * @param  list<array{0: float, 1: float}>  $points
     * @return array{pts: list<array{0: float, 1: float}>, cum: list<float>, length: float}
     */
    private function buildPath(array $points): array
    {
        $cum = [0.0];
        for ($i = 1; $i < count($points); $i++) {
            $cum[] = $cum[$i - 1] + $this->haversine($points[$i - 1], $points[$i]);
        }

        return ['pts' => $points, 'cum' => $cum, 'length' => end($cum)];
    }

    /**
     * @param  array{pts: list<array{0: float, 1: float}>, cum: list<float>, length: float}  $path
     * @return array{0: float, 1: float}
     */
    private function pointAt(array $path, float $s): array
    {
        $s = max(0.0, min($path['length'], $s));
        $last = count($path['pts']) - 1;
        for ($i = 1; $i <= $last; $i++) {
            if ($s <= $path['cum'][$i] || $i === $last) {
                $span = $path['cum'][$i] - $path['cum'][$i - 1];
                $t = $span > 0 ? ($s - $path['cum'][$i - 1]) / $span : 0.0;
                [$lat1, $lng1] = $path['pts'][$i - 1];
                [$lat2, $lng2] = $path['pts'][$i];

                return [$lat1 + ($lat2 - $lat1) * $t, $lng1 + ($lng2 - $lng1) * $t];
            }
        }

        return $path['pts'][0];
    }

    /** Vai e volta ao longo do trajeto (onda triangular de período 2L). */
    private function pingPong(float $distance, float $length): float
    {
        $m = fmod($distance, 2 * $length);

        return $m <= $length ? $m : 2 * $length - $m;
    }

    /**
     * Rota da atividade: aquecimento terminando no início do segmento, o segmento (com o tempo do esforço) e
     * desaceleração a partir do fim, sempre sobre o próprio trajeto, com `t` (epoch) e `alt` em cada ponto.
     *
     * @param  array<string, mixed>  $def
     * @param  array{pts: list<array{0: float, 1: float}>, cum: list<float>, length: float}  $path
     * @param  array<string, mixed>  $who
     * @param  array<string, mixed>  $effort
     * @return array{points: list<array<string, float|int>>, distance: float, duration: int}
     */
    private function buildRoute(array $def, array $path, CarbonImmutable $start, int $effortSeconds, array $who, array $effort): array
    {
        $length = $path['length'];
        $step = $def['sport'] === 'Ciclismo' ? 60.0 : 28.0;
        $secPerKm = $who['pace'] * 60;
        $warm = (float) $effort['warm_m'];
        $cool = (float) $effort['cool_m'];
        $phases = [
            ['distance' => $warm, 'seconds' => $warm / 1000 * $secPerKm * $effort['warm_pace'], 'position' => fn (float $x) => $this->pingPong($warm - $x, $length)],
            ['distance' => $length, 'seconds' => (float) $effortSeconds, 'position' => fn (float $x) => $x],
            ['distance' => $cool, 'seconds' => $cool / 1000 * $secPerKm * $effort['cool_pace'], 'position' => fn (float $x) => $length - $this->pingPong($x, $length)],
        ];

        $points = [];
        $clock = (float) $start->getTimestamp();
        $total = 0.0;
        foreach ($phases as $phaseIndex => $phase) {
            $n = max(2, (int) ceil($phase['distance'] / $step));
            for ($i = $phaseIndex === 0 ? 0 : 1; $i <= $n; $i++) {
                $x = $phase['distance'] * $i / $n;
                $s = $phase['position']($x);
                [$lat, $lng] = $this->pointAt($path, $s);
                $points[] = [
                    'lat' => round($lat, 6),
                    'lng' => round($lng, 6),
                    't' => (int) round($clock + $phase['seconds'] * $i / $n),
                    'alt' => $this->altitude($def['alt'], $s, $length),
                ];
            }
            $clock += $phase['seconds'];
            $total += $phase['distance'];
        }

        return ['points' => $points, 'distance' => $total, 'duration' => (int) round($clock - $start->getTimestamp())];
    }

    /** @param  array{0: int, 1: string, 2: int}  $alt */
    private function altitude(array $alt, float $s, float $length): float
    {
        [$base, $profile, $gain] = $alt;
        $fraction = $length > 0 ? $s / $length : 0.0;
        $height = $profile === 'climb' ? $gain * $fraction : $gain * 0.5 * (1 - cos(2 * M_PI * $fraction));

        return round($base + $height + 0.6 * sin($s / 37), 1);
    }

    /** @param  array{0: float, 1: float}  $a  @param  array{0: float, 1: float}  $b */
    private function haversine(array $a, array $b): float
    {
        $dLat = deg2rad($b[0] - $a[0]);
        $dLng = deg2rad($b[1] - $a[1]);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;

        return 6371000 * 2 * atan2(sqrt($h), sqrt(1 - $h));
    }

    /**
     * Polilinha codificada (mesmo algoritmo do ActivityController::encodePolyline, que é privado).
     *
     * @param  list<array<string, float|int>>  $points
     */
    private function encodePolyline(array $points): string
    {
        $result = '';
        $lastLat = 0;
        $lastLng = 0;
        foreach ($points as $point) {
            $lat = (int) round($point['lat'] * 1e5);
            $lng = (int) round($point['lng'] * 1e5);
            $result .= $this->encodeNumber($lat - $lastLat).$this->encodeNumber($lng - $lastLng);
            $lastLat = $lat;
            $lastLng = $lng;
        }

        return $result;
    }

    private function encodeNumber(int $value): string
    {
        $value = $value < 0 ? ~($value << 1) : $value << 1;
        $result = '';
        while ($value >= 0x20) {
            $result .= chr((0x20 | ($value & 0x1F)) + 63);
            $value >>= 5;
        }

        return $result.chr($value + 63);
    }
}
