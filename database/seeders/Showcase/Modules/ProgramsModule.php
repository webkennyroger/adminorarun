<?php

namespace Database\Seeders\Showcase\Modules;

use App\Models\Activity;
use App\Models\Category;
use App\Models\Challenge;
use App\Models\Goal;
use App\Models\TrainingPlan;
use App\Models\UserDocument;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseModule;
use Database\Seeders\Showcase\Support\ProgramsCatalog;
use Database\Seeders\Showcase\Support\ProgramsTrainingPlans;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Desafios (e participação com progresso), planos de treino (e matrículas com progresso), metas pessoais dos
 * corredores, metas do painel e agenda (provas e treinos).
 *
 * Regras adotadas (o módulo não depende de `activities`):
 *  - O app calcula o progresso de um desafio na hora, somando as atividades do usuário entre `start_date` e `end_date`
 *    (StatsController). O que fica em `challenge_user.progress` (km) é o espelho disso: se o usuário já tem
 *    atividades na janela, usa-se a mesma soma; senão, estima-se `weekly_km` da persona x dias decorridos na janela
 *    x um fator sorteado (0,5 a 1,1). Rodar o módulo de novo atualiza `progress` e `status` das linhas dele.
 *  - `status`: `completed` quando o progresso atinge a meta; `failed` em desafio encerrado sem atingir; senão `joined`.
 *  - Matrícula em plano: `current_week`/`current_day` = posição do próximo treino (o app avança 1 dia por conclusão,
 *    contando os descansos), `started_at` vem de `dias concluídos + dias de atraso`, e `status` = `completed` quando
 *    todos os dias foram feitos.
 *  - Metas pessoais (`Goal` do app) ficam em `user_documents` (chave `goals`), no formato do `GoalModel` do app;
 *    `Goal` (tabela `goals`) são as metas de negócio do painel (usuários, vendas, receita, despesas).
 *  - Agenda (`schedules`): o calendário do painel só mostra os eventos do usuário logado; por isso o dono recebe a
 *    agenda de provas/treinos/marcos dos desafios e as personas recebem a agenda pessoal delas.
 * Nada aqui notifica ninguém: Challenge/TrainingPlan/Schedule não têm observers e `ChallengeCreated` não é disparada.
 */
class ProgramsModule extends ShowcaseModule
{
    /** Quantas personas recebem metas pessoais. */
    private const GOALS_PERSONAS = 20;

    /** Plano de treino por apelido (título do catálogo). */
    private const PLANS = [
        '5k' => '5K do zero em 8 semanas',
        '10k' => '10K em 10 semanas',
        'half' => 'Meia maratona em 12 semanas',
        'marathon' => 'Maratona em 16 semanas',
        'trail' => 'Trail iniciante',
        'strength' => 'Fortalecimento para corredores',
    ];

    /**
     * Matrículas: [slug (`@owner` = dono), plano, 'done' ou fração concluída do plano]. Um plano ativo por pessoa.
     */
    private const ENROLLMENTS = [
        ['camila.duarte', '5k', 'done'],
        ['sabrina.lopes', '5k', 0.55],
        ['natalia.brandao', '5k', 0.4],
        ['isabela.furtado', '5k', 0.0],
        ['vanessa.rocha', '5k', 0.25],
        ['mariana.alves', '10k', 'done'],
        ['andre.vasconcelos', '10k', 0.6],
        ['vinicius.rezende', '10k', 0.35],
        ['jonas.queiroz', '10k', 0.2],
        ['tatiane.mendes', '10k', 0.75],
        ['@owner', '10k', 0.3],
        ['fernanda.bastos', 'half', 'done'],
        ['juliana.menezes', 'half', 0.5],
        ['rafael.moreira', 'half', 0.3],
        ['felipe.araujo', 'marathon', 0.55],
        ['rodrigo.teixeira', 'marathon', 0.35],
        ['otavio.linhares', 'marathon', 0.7],
        ['bruno.salgado', 'trail', 0.45],
        ['beatriz.nogueira', 'trail', 0.3],
        ['larissa.fontes', 'strength', 'done'],
        ['aline.carvalho', 'strength', 0.66],
        ['patricia.lacerda', 'strength', 0.5],
        ['renata.monteiro', 'strength', 0.8],
        ['matheus.kowalski', 'strength', 0.33],
    ];

    private const SPORT_TYPES = ['corrida de rua' => 'running', 'trail' => 'trail', 'ciclismo' => 'cycling', 'caminhada' => 'walking'];

    private const SESSIONS = ['iniciante' => 3, 'intermediário' => 4, 'avançado' => 5, 'elite-amador' => 6];

    public function name(): string
    {
        return 'programs';
    }

    public function dependsOn(): array
    {
        return ['users'];
    }

    public function run(ShowcaseContext $ctx): void
    {
        $categories = $this->categories($ctx);
        $challenges = $this->challenges($ctx, $categories);
        $this->trainingPlans($ctx);
        $this->personalGoals($ctx);
        $this->panelGoals($ctx);
        $this->schedules($ctx, $challenges);
    }

    /**
     * O purge padrão apaga tudo o que o módulo registrou. A única exceção: uma categoria que este módulo criou mas que
     * já tem desafio de outra origem não é apagada (o FK em cascata levaria o desafio junto).
     */
    public function purge(ShowcaseContext $ctx): void
    {
        $ours = $ctx->tracked('challenges', $this->name());
        foreach ($ctx->tracked('categories', $this->name()) as $categoryId) {
            $foreign = Challenge::withTrashed()->where('category_id', $categoryId)->whereNotIn('id', $ours)->exists();
            if ($foreign) {
                $ctx->untrack('categories', $categoryId);
            }
        }

        $ctx->purgeTracked($this->name());
    }

    // -- Categorias ------------------------------------------------------------------------------------------------

    /**
     * Só cria as categorias que faltam (por slug ou nome); as que já existem não são alteradas nem registradas.
     *
     * @return array<string, Category> slug => categoria
     */
    private function categories(ShowcaseContext $ctx): array
    {
        $categories = [];
        foreach (ProgramsCatalog::CATEGORIES as $slug => $definition) {
            $category = Category::where('slug', $slug)->orWhere('name', $definition['name'])->first();
            if (! $category) {
                $category = Category::create(['name' => $definition['name'], 'slug' => $slug, 'color' => $definition['color']]);
                $ctx->track($category);
            }
            $categories[$slug] = $category;
        }

        return $categories;
    }

    // -- Desafios --------------------------------------------------------------------------------------------------

    /**
     * @param  array<string, Category>  $categories
     * @return list<array{title: string, state: string, start: CarbonImmutable, end: CarbonImmutable}> desafios do showcase vivos
     */
    private function challenges(ShowcaseContext $ctx, array $categories): array
    {
        $defs = ProgramsCatalog::challenges($ctx->now());
        $plan = $this->planChallenges($ctx, $defs);
        $ownerProgress = $ctx->rng()->float(18, 55, 1);
        $ownerAt = $ctx->moment(10, 5);

        $owner = $ctx->owner();
        $alive = [];

        foreach ($defs as $index => $def) {
            $challenge = $this->challenge($ctx, $def, $categories[$def['category']], $plan[$index]['created_at']);
            if (! $challenge) {
                continue;
            }
            $start = CarbonImmutable::instance($challenge->start_date);
            $end = CarbonImmutable::instance($challenge->end_date);
            $alive[] = ['title' => $challenge->title, 'state' => $def['state'], 'start' => $start, 'end' => $end];

            foreach ($plan[$index]['participants'] as $slug => $entry) {
                $user = $entry['in'] ? $ctx->users()->get($slug) : null;
                if (! $user) {
                    continue;
                }

                $estimate = $this->estimateKm($ctx->persona($slug), $entry['factor'], $start, $end, $ctx->now());
                $this->participate($ctx, $challenge, $user->id, $estimate, $this->afterCreation($ctx, $entry['at'], $user->created_at));
            }

            if ($owner && $index === 0) {
                $this->participate($ctx, $challenge, $owner->id, $ownerProgress, $ownerAt);
            }
        }

        return $alive;
    }

    /**
     * Todos os sorteios dos desafios, sempre na mesma ordem (existam ou não os registros).
     *
     * @param  list<array<string, mixed>>  $defs
     * @return list<array{created_at: CarbonImmutable, participants: array<string, array{in: bool, factor: float, at: CarbonImmutable}>}>
     */
    private function planChallenges(ShowcaseContext $ctx, array $defs): array
    {
        $rng = $ctx->rng();
        $today = $ctx->now()->startOfDay();
        $plan = [];

        foreach ($defs as $def) {
            $startAgo = $this->daysSince($today, $def['start']);
            $endAgo = $this->daysSince($today, $def['end']);
            $length = $def['start']->diffInDays($def['end']) + 1;
            $entry = ['created_at' => $ctx->moment(max($startAgo + 12, 6), max($startAgo + 4, 1)), 'participants' => []];

            foreach ($ctx->personas() as $slug => $persona) {
                // Quem já corre muito mais (ou muito menos) que a meta tende a não entrar.
                $volume = $persona['weekly_km'] * $length / 7;
                $fit = ($volume > $def['goal_km'] * 3 || $volume < $def['goal_km'] * 0.3) ? 0.4 : 1.0;
                $in = $rng->chance(min(0.95, $this->affinity($persona, $def['key']) * $def['appeal'] * $fit));
                $factor = $rng->float(0.5, 1.1);

                // Entra de uma semana antes do início até uma semana depois (nunca depois do fim, nem antes da conta).
                $from = $startAgo < 0 ? 10 : $startAgo + 7;
                $to = $startAgo < 0 ? 0 : max($startAgo - 6, $endAgo, 0);
                $from = max(min($from, $persona['joined_days_ago'] - 1), 0);
                $at = $ctx->moment($from, min($to, $from));

                $eligible = $persona['status'] === 'active'
                    && ! in_array('new_account', $persona['traits'], true)
                    && $persona['joined_days_ago'] > $endAgo + 1;

                $entry['participants'][$slug] = ['in' => $in && $eligible, 'factor' => $factor, 'at' => $at];
            }

            $plan[] = $entry;
        }

        return $plan;
    }

    private function affinity(array $persona, string $challengeKey): float
    {
        $sport = $persona['sport'];
        $beginner = $persona['level'] === 'iniciante';

        return match (true) {
            $challengeKey === 'pedal-fim-de-ano' => $sport === 'ciclismo' ? 0.95 : 0.04,
            $challengeKey === 'caminhada-saudavel' => match ($sport) {
                'caminhada' => 0.85,
                'corrida de rua' => $beginner ? 0.4 : 0.1,
                default => 0.1,
            },
            $challengeKey === 'elevacao' => match ($sport) {
                'trail' => 0.95,
                'corrida de rua' => 0.45,
                default => 0.08,
            },
            $challengeKey === '21-dias' => 0.5,
            default => match ($sport) {
                'corrida de rua', 'trail' => $beginner ? 0.55 : 0.75,
                'caminhada' => 0.22,
                default => 0.07,
            },
        };
    }

    /**
     * Cria o desafio se ainda não existe (chave: título). Um desafio de mesmo título que o showcase não criou, ou que
     * foi excluído pelo painel, é deixado em paz (devolve null).
     *
     * @param  array<string, mixed>  $def
     */
    private function challenge(ShowcaseContext $ctx, array $def, Category $category, CarbonImmutable $createdAt): ?Challenge
    {
        $image = $ctx->images()->pick($def['image'], 'challenge-'.$def['key'], 'challenges')['path'];

        $challenge = Challenge::withTrashed()->where('title', $def['title'])->first();
        if ($challenge) {
            if ($challenge->trashed() || ! $ctx->isTracked('challenges', $challenge->id)) {
                return null;
            }

            return $challenge;
        }

        // Só um desafio em destaque por vez (como no painel); se já há um de outra origem, este não é destaque.
        $featured = $def['featured'] && ! Challenge::where('is_featured', true)->exists();

        $challenge = new Challenge([
            'image' => $image,
            'title' => $def['title'],
            'description' => $def['description'],
            'start_date' => $def['start'],
            'end_date' => $def['end'],
            'goal_km' => $def['goal_km'],
            'category_id' => $category->id,
            'is_featured' => $featured,
        ]);
        $challenge->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        $ctx->track($challenge);

        return $challenge;
    }

    /** Linha de `challenge_user` (ranking): cria ou, se for do showcase, atualiza progresso e status. */
    private function participate(ShowcaseContext $ctx, Challenge $challenge, int $userId, float $estimate, CarbonImmutable $joinedAt): void
    {
        $progress = $this->actualKm($challenge, $userId) ?? $estimate;
        $goal = (float) $challenge->goal_km;
        $ended = CarbonImmutable::instance($challenge->end_date)->endOfDay()->lessThan($ctx->now());
        $status = match (true) {
            $goal > 0 && $progress >= $goal => 'completed',
            $ended => 'failed',
            default => 'joined',
        };

        $row = DB::table('challenge_user')->where('challenge_id', $challenge->id)->where('user_id', $userId)->first();
        if (! $row) {
            $ctx->insertTracked('challenge_user', [
                'user_id' => $userId,
                'challenge_id' => $challenge->id,
                'progress' => $progress,
                'status' => $status,
                'created_at' => $joinedAt,
                'updated_at' => $joinedAt,
            ]);

            return;
        }

        if ($ctx->isTracked('challenge_user', $row->id) && (abs((float) $row->progress - $progress) > 0.001 || $row->status !== $status)) {
            DB::table('challenge_user')->where('id', $row->id)->update(['progress' => $progress, 'status' => $status, 'updated_at' => $ctx->now()]);
        }
    }

    /** Soma de quilômetros das atividades do usuário na janela do desafio (a mesma conta do app), ou null se não há. */
    private function actualKm(Challenge $challenge, int $userId): ?float
    {
        $meters = (float) Activity::where('user_id', $userId)
            ->where('start_time', '>=', $challenge->start_date)
            ->where('start_time', '<=', $challenge->end_date)
            ->sum('distance');

        return $meters > 0 ? round($meters / 1000, 2) : null;
    }

    /** Estimativa de quilômetros: volume semanal da persona x dias da janela já decorridos (desde a conta) x fator. */
    private function estimateKm(array $persona, float $factor, CarbonImmutable $start, CarbonImmutable $end, CarbonImmutable $now): float
    {
        $today = $now->startOfDay();
        $startAgo = $this->daysSince($today, $start);
        $endAgo = $this->daysSince($today, $end);
        if ($startAgo < 0) {
            return 0.0;
        }

        $firstDay = min($startAgo, $persona['joined_days_ago']);
        $lastDay = max($endAgo, 0);
        $days = max(0.0, $firstDay - $lastDay + ($lastDay > 0 ? 1 : 0.5));

        return round($persona['weekly_km'] * $days / 7 * $factor, 1);
    }

    /** Dias entre `$date` e hoje (positivo = no passado). */
    private function daysSince(CarbonImmutable $today, CarbonImmutable $date): int
    {
        return (int) round($date->startOfDay()->diffInDays($today, false));
    }

    /** Garante que o instante cai depois da criação da conta e nunca no futuro. */
    private function afterCreation(ShowcaseContext $ctx, CarbonImmutable $at, mixed $accountCreatedAt): CarbonImmutable
    {
        $earliest = CarbonImmutable::instance($accountCreatedAt)->addHour();
        $at = $at->lessThan($earliest) ? $earliest : $at;

        return $at->greaterThan($ctx->now()) ? $ctx->now() : $at;
    }

    // -- Planos de treino e matrículas -----------------------------------------------------------------------------

    private function trainingPlans(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();

        // Sorteios das matrículas antes de qualquer consulta ao banco.
        $draws = [];
        foreach (self::ENROLLMENTS as [$slug]) {
            $persona = $slug === '@owner' ? null : $ctx->persona($slug);
            $draws[$slug] = [
                'slack' => $rng->int(0, 3),
                'late' => $rng->int(0, 6),
                'minute' => $rng->int(0, 45),
                'hour' => $persona ? $persona['hour'] : $rng->int(6, 7),
            ];
        }

        $plans = [];
        foreach (ProgramsTrainingPlans::all() as $index => $definition) {
            $key = array_search($definition['title'], self::PLANS, true);
            $plans[$key] = $this->trainingPlan($ctx, $definition, $index);
        }

        $owner = $ctx->owner();
        foreach (self::ENROLLMENTS as [$slug, $planKey, $mode]) {
            $plan = $plans[$planKey] ?? null;
            $user = $slug === '@owner' ? $owner : $ctx->users()->get($slug);
            if (! $plan || ! $user) {
                continue;
            }

            $joinedAgo = $slug === '@owner' ? 365 : $ctx->persona($slug)['joined_days_ago'];
            $this->enroll($ctx, $plan, $user->id, $mode, $joinedAgo, $draws[$slug]);
        }
    }

    /**
     * Cria o plano (e os treinos que faltarem) se ele é do showcase; um plano de mesmo título de outra origem fica
     * intacto e sem matrículas (devolve null).
     *
     * @param  array<string, mixed>  $definition
     */
    private function trainingPlan(ShowcaseContext $ctx, array $definition, int $index): ?TrainingPlan
    {
        $plan = TrainingPlan::where('title', $definition['title'])->first();
        if ($plan && ! $ctx->isTracked('training_plans', $plan->id)) {
            return null;
        }

        if (! $plan) {
            $createdAt = $ctx->daysAgo(178 - $index * 4, 10, 0);
            $plan = new TrainingPlan(Arr::only($definition, ['title', 'description', 'sport_type', 'weeks', 'level']));
            $plan->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
            $ctx->track($plan);
        }

        $existing = DB::table('training_plan_workouts')->where('training_plan_id', $plan->id)->get(['week_number', 'day_number'])
            ->mapWithKeys(fn ($row) => [$row->week_number.'-'.$row->day_number => true]);

        foreach ($definition['workouts'] as $workout) {
            if ($existing->has($workout['week'].'-'.$workout['day'])) {
                continue;
            }

            $ctx->insertTracked('training_plan_workouts', [
                'training_plan_id' => $plan->id,
                'week_number' => $workout['week'],
                'day_number' => $workout['day'],
                'title' => $workout['title'],
                'steps' => json_encode($workout['steps'], JSON_UNESCAPED_UNICODE),
                'created_at' => $plan->created_at,
                'updated_at' => $plan->created_at,
            ]);
        }

        return $plan;
    }

    /**
     * @param  'done'|float  $mode
     * @param  array{slack: int, late: int, minute: int, hour: int}  $draw
     */
    private function enroll(ShowcaseContext $ctx, TrainingPlan $plan, int $userId, string|float $mode, int $joinedDaysAgo, array $draw): void
    {
        if (DB::table('training_plan_user')->where('user_id', $userId)->where('training_plan_id', $plan->id)->exists()) {
            return;
        }

        $total = $plan->weeks * 7;
        $completed = $mode === 'done' ? $total : (int) floor($total * $mode);
        $behind = $mode === 'done' ? $draw['late'] : $draw['slack'];

        // O plano não pode ter começado antes da conta existir.
        $room = max($joinedDaysAgo - 1, 1);
        $elapsed = max($completed + $behind, $mode === 0.0 ? 1 : 0);
        if ($elapsed > $room) {
            $elapsed = $room;
            $completed = min($completed, max($room - $behind, 0));
        }

        $done = $completed >= $total;
        $startedAt = $ctx->daysAgo($elapsed, min(max($draw['hour'], 5), 21), $draw['minute']);
        $lastWorkout = $completed > 0 ? $startedAt->addDays($completed - 1)->setTime(min(max($draw['hour'], 5), 21), $draw['minute'])->addHours(1) : $startedAt;
        $updatedAt = $lastWorkout->greaterThan($ctx->now()) ? $ctx->now() : $lastWorkout;

        $ctx->insertTracked('training_plan_user', [
            'user_id' => $userId,
            'training_plan_id' => $plan->id,
            'started_at' => $startedAt,
            'current_week' => $done ? $plan->weeks : intdiv($completed, 7) + 1,
            'current_day' => $done ? 7 : $completed % 7 + 1,
            'status' => $done ? 'completed' : 'active',
            'created_at' => $startedAt,
            'updated_at' => $updatedAt,
        ]);
    }

    // -- Metas pessoais (user_documents.goals) ---------------------------------------------------------------------

    private function personalGoals(ShowcaseContext $ctx): void
    {
        $rng = $ctx->rng();
        $eligible = array_keys(array_filter(
            $ctx->personas(),
            fn (array $persona) => $persona['status'] === 'active' && ! in_array('new_account', $persona['traits'], true),
        ));
        $chosen = $rng->pickMany($eligible, self::GOALS_PERSONAS);

        $now = $ctx->now();
        $weekFraction = max(0.05, $now->startOfWeek()->diffInHours($now) / 168);
        $monthDays = max($now->day - 1 + $now->hour / 24, 0.5);
        $monthFraction = max(0.05, $monthDays / $now->daysInMonth);

        foreach ($chosen as $slug) {
            $persona = $ctx->persona($slug);
            $draw = [
                'factors' => array_map(fn () => $rng->float(0.4, 1.15), range(1, 8)),
                'moments' => [$ctx->moment(min($persona['joined_days_ago'] - 1, 120), 3), $ctx->moment(min($persona['joined_days_ago'] - 1, 90), 3), $ctx->moment(min($persona['joined_days_ago'] - 1, 60), 2)],
                'extras' => $rng->int(0, 2),
                'order' => $rng->shuffle([3, 4, 5, 6, 7, 8]),
                'windows' => [$rng->int(10, 24), $rng->int(7, 28), $rng->int(40, 60), $rng->int(8, 25)],
                'streaks' => [$rng->int(0, 9), $rng->int(0, 5)],
                'version' => $ctx->moment(2, 0),
            ];

            $goals = $this->buildGoals($persona, $draw, $now, $weekFraction, $monthDays, $monthFraction);
            $user = $ctx->users()->get($slug);
            if (! $user || $goals === []) {
                continue;
            }

            $document = UserDocument::where('user_id', $user->id)->where('key', 'goals')->first();
            if ($document) {
                continue;
            }

            $version = $this->afterCreation($ctx, $draw['version'], $user->created_at);
            $document = UserDocument::create([
                'user_id' => $user->id,
                'key' => 'goals',
                'data' => $goals,
                'created_at' => $version,
                'updated_at' => $version,
            ]);
            $ctx->track($document);
        }
    }

    /**
     * Metas no formato do `GoalModel` do app. O progresso é uma estimativa (volume semanal da persona x fração da
     * janela decorrida); o app o recalcula com as atividades reais quando abre.
     *
     * @param  array<string, mixed>  $persona
     * @param  array<string, mixed>  $draw
     * @return list<array<string, mixed>>
     */
    private function buildGoals(array $persona, array $draw, CarbonImmutable $now, float $weekFraction, float $monthDays, float $monthFraction): array
    {
        $type = self::SPORT_TYPES[$persona['sport']];
        $weekly = (float) $persona['weekly_km'];
        $walker = $persona['sport'] === 'caminhada';
        $sessions = self::SESSIONS[$persona['level']];
        $sessions = match ($persona['sport']) {
            'ciclismo' => min($sessions, 4),
            'caminhada' => $persona['level'] === 'iniciante' ? 3 : 5,
            default => $sessions,
        };
        $minutes = $weekly * (float) $persona['pace'];
        $round = fn (float $value, int $step): int => max($step, (int) (round($value / $step) * $step));
        $f = $draw['factors'];
        [$startAgo, $endAhead, $pastStartAgo, $pastEndAgo] = $draw['windows'];
        $stamp = fn (CarbonImmutable $date): string => $date->format('Y-m-d\TH:i:s.v');

        $kinds = [
            1 => ['weekly', 'distance', $round($weekly * 1.05, 5), round($weekly * $weekFraction * $f[0], 1)],
            2 => ['weekly', 'activity', $sessions, (int) floor($sessions * $weekFraction * $f[1] * 1.5)],
            3 => ['monthly', 'distance', $round($weekly * 4.3, 10), round($weekly * $monthDays / 7 * $f[2], 1)],
            4 => ['weekly', 'duration', $round($minutes * 1.05, 10), (int) round($minutes * $weekFraction * $f[3])],
            5 => ['monthly', 'elevation', $round($weekly * ($persona['sport'] === 'trail' ? 40 : 25), 100), 0],
            6 => ['specific', 'distance', $round($weekly * ($startAgo + $endAhead) / 7, 10), round($weekly * $startAgo / 7 * $f[5], 1)],
            7 => ['weekly', 'calories', $round($weekly * 62, 100), (int) round($weekly * 62 * $weekFraction * $f[6])],
            8 => ['specific', 'distance', $round($weekly * ($pastStartAgo - $pastEndAgo) / 7 * 0.9, 10), 0],
        ];
        $kinds[5][3] = (int) round($kinds[5][2] * $monthFraction * $f[4] * 0.95);

        $primary = ($persona['level'] === 'iniciante' || $walker) ? 2 : 1;
        $extras = array_values(array_filter(
            $draw['order'],
            fn (int $kind) => ! ($kind === 5 && $walker) && ! ($kind === 8 && $persona['joined_days_ago'] <= $pastStartAgo + 2),
        ));
        $selected = [$primary, ...array_slice($extras, 0, $draw['extras'])];

        $goals = [];
        foreach ($selected as $position => $kind) {
            [$frequency, $parameter, $target, $current] = $kinds[$kind];

            $createdAt = $draw['moments'][$position];
            $startDate = $createdAt;
            $endDate = null;
            if ($kind === 6) {
                $createdAt = $startDate = $now->subDays($startAgo)->setTime(8, 0);
                $endDate = $now->addDays($endAhead)->startOfDay();
            } elseif ($kind === 8) {
                $createdAt = $startDate = $now->subDays($pastStartAgo)->setTime(8, 0);
                $endDate = $now->subDays($pastEndAgo)->startOfDay();
                $current = round($target * (1 + $f[7] / 10), 1);
            }

            $completed = $target > 0 && $current >= $target;
            $recurring = in_array($frequency, ['weekly', 'monthly'], true);
            // A sequência não pode ser maior que o número de períodos desde que a meta foi criada.
            $periods = intdiv((int) $createdAt->diffInDays($now), $frequency === 'monthly' ? 30 : 7);
            $streak = $recurring ? min($draw['streaks'][0], $periods) : 0;

            $goals[] = [
                'id' => 'goal_'.($createdAt->getTimestampMs() + $position),
                'activityType' => $type,
                'frequency' => $frequency,
                'parameter' => $parameter,
                'targetValue' => (float) $target,
                'currentValue' => (float) $current,
                'startDate' => $stamp($startDate),
                'endDate' => $endDate ? $stamp($endDate) : null,
                'createdAt' => $stamp($createdAt),
                'isCompleted' => $completed,
                'currentStreak' => $streak,
                'bestStreak' => $recurring ? $streak + ($frequency === 'monthly' ? $draw['streaks'][1] % 3 : $draw['streaks'][1]) : 0,
            ];
        }

        return $goals;
    }

    // -- Metas do painel (goals) -----------------------------------------------------------------------------------

    private function panelGoals(ShowcaseContext $ctx): void
    {
        foreach (ProgramsCatalog::adminGoals($ctx->now()) as $definition) {
            $exists = Goal::where('title', $definition['title'])->whereDate('start_date', $definition['start']->toDateString())->exists();
            if ($exists) {
                continue;
            }

            $createdAt = $definition['start']->setTime(9, 0);
            $createdAt = $createdAt->greaterThan($ctx->now()) ? $ctx->now() : $createdAt;

            $goal = new Goal([
                'title' => $definition['title'],
                'metric' => $definition['metric'],
                'period' => $definition['period'],
                'target_value' => $definition['target_value'],
                'start_date' => $definition['start'],
                'end_date' => $definition['end'],
            ]);
            $goal->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
            $ctx->track($goal);
        }
    }

    // -- Agenda (schedules) ----------------------------------------------------------------------------------------

    /**
     * @param  list<array{title: string, state: string, start: CarbonImmutable, end: CarbonImmutable}>  $challenges
     */
    private function schedules(ShowcaseContext $ctx, array $challenges): void
    {
        $rng = $ctx->rng();
        $today = $ctx->now()->startOfDay();

        // Todos os sorteios primeiro (o dono pode não existir; as personas sempre existem).
        $items = [];
        foreach (ProgramsCatalog::ownerSchedule($ctx->now(), $challenges) as $event) {
            $event['at'] = $this->onWeekday($today, $event['at'], $event['weekday'] ?? null);
            $items[] = ['owner' => true, 'slug' => null, 'event' => $event, 'photo' => $event['photo'] !== null && $rng->chance(0.6), 'created' => $this->createdDraw($ctx, $event['at'], 365)];
        }
        foreach (ProgramsCatalog::personaSchedule() as $event) {
            $event['at'] = $this->onWeekday($today, $event['at'], $event['weekday'] ?? 0);
            $persona = $ctx->persona($event['slug']);
            $photo = $rng->chance(0.45) ? match ($persona['sport']) {
                'ciclismo' => 'cycling',
                'trail' => 'run_trail',
                'caminhada' => 'walking',
                default => 'run_race',
            } : null;
            $items[] = ['owner' => false, 'slug' => $event['slug'], 'event' => ['photo' => $photo] + $event, 'photo' => $photo !== null, 'created' => $this->createdDraw($ctx, $event['at'], $persona['joined_days_ago'])];
        }

        $owner = $ctx->owner();
        foreach ($items as $item) {
            $user = $item['owner'] ? $owner : $ctx->users()->get($item['slug']);
            if (! $user) {
                continue;
            }

            $event = $item['event'];
            if (DB::table('schedules')->where('user_id', $user->id)->where('title', $event['title'])->exists()) {
                continue;
            }

            $photo = $item['photo'] ? $ctx->images()->pick($event['photo'], 'schedule-'.Str::slug($event['title']).'-'.($item['slug'] ?? 'owner'), 'events')['path'] : null;
            $createdAt = $item['owner'] ? $item['created'] : $this->afterCreation($ctx, $item['created'], $user->created_at);

            $ctx->insertTracked('schedules', [
                'user_id' => $user->id,
                'title' => $event['title'],
                'description' => $event['description'],
                'photo' => $photo,
                'event_date' => $today->addDays($event['at'])->toDateString(),
                'event_time' => $event['time'].':00',
                'color' => $event['color'],
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }
    }

    /** Leva `$at` (dias a partir de hoje) para o dia da semana pedido (0 = domingo), igual ou anterior mais próximo. */
    private function onWeekday(CarbonImmutable $today, int $at, ?int $weekday): int
    {
        return $weekday === null ? $at : $at - (($today->addDays($at)->dayOfWeek - $weekday + 7) % 7);
    }

    /** Quando o evento foi criado na agenda: algumas semanas antes da data (ou antes de hoje, se for futuro). */
    private function createdDraw(ShowcaseContext $ctx, int $at, int $accountAgo): CarbonImmutable
    {
        $from = ($at < 0 ? -$at : 0) + 25;
        $to = ($at < 0 ? -$at : 0) + 1;
        $from = max(min($from, $accountAgo - 1), 1);

        return $ctx->moment($from, min($to, $from));
    }
}
