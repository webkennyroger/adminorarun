<?php

use App\Models\Activity;
use App\Models\Category;
use App\Models\Challenge;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Modules\ProgramsModule;
use Database\Seeders\Showcase\Modules\UsersModule;
use Database\Seeders\Showcase\ShowcaseContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
    Notification::fake();
});

/** Roda os módulos diretamente (sem a descoberta, que depende dos módulos dos outros agentes). */
function programsRun(?ShowcaseContext $ctx = null, array $names = ['users', 'programs']): ShowcaseContext
{
    $ctx ??= new ShowcaseContext(CarbonImmutable::parse('2026-12-14 15:00:00'));
    $modules = ['users' => new UsersModule, 'programs' => new ProgramsModule];
    foreach ($names as $name) {
        $ctx->beginModule($name);
        $modules[$name]->run($ctx);
    }

    return $ctx;
}

/** Desfaz como o `showcase:purge`: módulos na ordem inversa. */
function programsPurge(ShowcaseContext $ctx): void
{
    foreach (['programs' => new ProgramsModule, 'users' => new UsersModule] as $name => $module) {
        $ctx->beginModule($name);
        $module->purge($ctx);
    }
}

/** Contagem de linhas de todas as tabelas, para comparar o banco antes e depois. */
function programsTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

function programsOwner(): User
{
    // Conta antiga, como a do dono de verdade (o relógio do showcase nos testes é fixo).
    return User::factory()->create(['email' => config('app.super_admin_email'), 'name' => 'Dono Original', 'created_at' => '2025-01-10 09:00:00']);
}

test('seeds challenges, ranking, plans, enrollments, goals and schedule with coherent content', function () {
    programsOwner();
    $ctx = programsRun();
    $now = $ctx->now();

    // -- Desafios: imagem, um só destaque, encerrados, ativos e um futuro.
    $challenges = Challenge::with('category')->get();
    expect($challenges)->toHaveCount(9)
        ->and($challenges->where('is_featured', true))->toHaveCount(1)
        ->and($challenges->filter(fn ($c) => $c->end_date->endOfDay()->lt($now)))->toHaveCount(2)
        ->and($challenges->filter(fn ($c) => $c->start_date->gt($now)))->toHaveCount(1)
        ->and($challenges->filter(fn ($c) => $c->start_date->lte($now) && $c->end_date->endOfDay()->gte($now)))->toHaveCount(6);

    foreach ($challenges as $challenge) {
        expect($challenge->image)->toStartWith('challenges/')
            ->and(Storage::disk('public')->exists($challenge->image))->toBeTrue()
            ->and($challenge->category)->not->toBeNull()
            ->and((float) $challenge->goal_km)->toBeGreaterThan(0)
            ->and($challenge->end_date->gte($challenge->start_date))->toBeTrue()
            ->and($challenge->description)->not->toContain('<')
            ->and($challenge->users()->count())->toBeGreaterThanOrEqual(3)
            ->and($ctx->isTracked('challenges', $challenge->id))->toBeTrue();
    }

    // -- Ranking: só contas demo ativas (sem a conta nova), progresso e status coerentes.
    $rows = DB::table('challenge_user as cu')
        ->join('challenges as c', 'c.id', '=', 'cu.challenge_id')
        ->join('users as u', 'u.id', '=', 'cu.user_id')
        ->get(['cu.*', 'c.goal_km', 'c.start_date', 'c.end_date', 'u.created_at as user_created_at', 'u.email']);
    expect($rows->count())->toBeGreaterThan(40);

    foreach ($rows as $row) {
        if (! User::isSuperAdminEmail($row->email)) {
            $persona = $ctx->persona(explode('@', $row->email)[0]);
            expect($persona['status'])->toBe('active')->and($persona['traits'])->not->toContain('new_account');
        }

        $reached = (float) $row->progress >= (float) $row->goal_km;
        $ended = CarbonImmutable::parse($row->end_date)->endOfDay()->lt($now);
        expect((float) $row->progress)->toBeGreaterThanOrEqual(0)
            ->and(CarbonImmutable::parse($row->created_at)->gte(CarbonImmutable::parse($row->user_created_at)))->toBeTrue()
            ->and(CarbonImmutable::parse($row->created_at)->lte($now))->toBeTrue()
            ->and($row->status)->toBe($reached ? 'completed' : ($ended ? 'failed' : 'joined'))
            ->and($ctx->isTracked('challenge_user', $row->id))->toBeTrue();
    }
    $future = Challenge::where('start_date', '>', $now)->first();
    expect(DB::table('challenge_user')->where('challenge_id', $future->id)->where('progress', '>', 0)->count())->toBe(0);

    // -- Planos: um treino por dia, passos válidos, descansos e a prova no último dia.
    $plans = DB::table('training_plans')->orderBy('id')->get();
    expect($plans->pluck('title')->all())->toBe([
        '5K do zero em 8 semanas', '10K em 10 semanas', 'Meia maratona em 12 semanas', 'Maratona em 16 semanas', 'Trail iniciante', 'Fortalecimento para corredores',
    ]);

    foreach ($plans as $plan) {
        $workouts = DB::table('training_plan_workouts')->where('training_plan_id', $plan->id)->get();
        $rests = $workouts->filter(fn ($workout) => str_contains($workout->title, 'Descanso'));
        expect($workouts)->toHaveCount($plan->weeks * 7)
            ->and($workouts->pluck('week_number')->unique()->count())->toBe((int) $plan->weeks)
            ->and($workouts->max('day_number'))->toBe(7)
            ->and($rests->count())->toBeGreaterThanOrEqual($plan->weeks * 2);

        foreach ($workouts as $workout) {
            $steps = json_decode($workout->steps, true);
            expect($steps)->toBeArray()->not->toBeEmpty()->and($workout->title)->not->toBe('');
            foreach ($steps as $step) {
                expect($step['type'])->toBeIn(['warmup', 'work', 'rest', 'cooldown']);
                foreach (['distance_m', 'duration_s', 'target_pace_min_km'] as $key) {
                    if (isset($step[$key])) {
                        expect($step[$key])->toBeGreaterThan(0);
                    }
                }
            }
        }
    }
    $race = DB::table('training_plan_workouts')->where('training_plan_id', $plans[3]->id)->where('week_number', 16)->where('day_number', 7)->first();
    expect($race->title)->toContain('maratona')->and(json_decode($race->steps, true)[1]['distance_m'])->toBe(42195);

    // -- Matrículas: posição no plano coerente com a data de início.
    $enrollments = DB::table('training_plan_user as tp')
        ->join('training_plans as p', 'p.id', '=', 'tp.training_plan_id')
        ->join('users as u', 'u.id', '=', 'tp.user_id')
        ->get(['tp.*', 'p.weeks', 'u.created_at as user_created_at']);
    expect($enrollments->count())->toBeGreaterThanOrEqual(20)
        ->and($enrollments->where('status', 'completed')->count())->toBeGreaterThanOrEqual(3)
        ->and($enrollments->where('status', 'active')->count())->toBeGreaterThanOrEqual(15);

    foreach ($enrollments as $row) {
        $started = CarbonImmutable::parse($row->started_at);
        $done = $row->status === 'completed' ? $row->weeks * 7 : ($row->current_week - 1) * 7 + ($row->current_day - 1);
        $elapsed = $started->diffInDays($now, false);

        expect($started->lte($now))->toBeTrue()
            ->and($started->gte(CarbonImmutable::parse($row->user_created_at)))->toBeTrue()
            ->and($row->current_day)->toBeBetween(1, 7)
            ->and($row->current_week)->toBeBetween(1, $row->weeks)
            // O app avança um dia por treino concluído: não dá para ter feito mais dias do que os que passaram.
            ->and($done)->toBeLessThanOrEqual((int) ceil($elapsed) + 1);
        if ($row->status === 'active') {
            expect($done)->toBeLessThan($row->weeks * 7);
        }
    }
    // No máximo um plano ativo por pessoa (o app só mostra o treino de um).
    expect($enrollments->where('status', 'active')->groupBy('user_id')->map->count()->max())->toBe(1);

    // -- Metas pessoais no formato do app, para 20 corredores ativos.
    $documents = DB::table('user_documents')->where('key', 'goals')->get();
    expect($documents)->toHaveCount(20);
    foreach ($documents as $document) {
        $user = User::find($document->user_id);
        $persona = $ctx->persona(explode('@', $user->email)[0]);
        expect($persona['status'])->toBe('active')->and($persona['traits'])->not->toContain('new_account');

        $goals = json_decode($document->data, true);
        expect($goals)->toBeArray()->not->toBeEmpty()->and(count($goals))->toBeLessThanOrEqual(3)
            ->and(collect($goals)->pluck('id')->unique()->count())->toBe(count($goals));
        foreach ($goals as $goal) {
            expect($goal)->toHaveKeys(['id', 'activityType', 'frequency', 'parameter', 'targetValue', 'currentValue', 'startDate', 'endDate', 'createdAt', 'isCompleted', 'currentStreak', 'bestStreak'])
                ->and($goal['activityType'])->toBeIn(['all', 'running', 'walking', 'trail', 'cycling'])
                ->and($goal['frequency'])->toBeIn(['daily', 'weekly', 'monthly', 'yearly', 'specific'])
                ->and($goal['parameter'])->toBeIn(['activity', 'duration', 'distance', 'calories', 'elevation'])
                ->and($goal['targetValue'])->toBeGreaterThan(0)
                ->and($goal['currentValue'])->toBeGreaterThanOrEqual(0)
                ->and($goal['isCompleted'])->toBe($goal['currentValue'] >= $goal['targetValue'])
                ->and(CarbonImmutable::parse($goal['createdAt'])->lte($now))->toBeTrue()
                ->and(CarbonImmutable::parse($goal['createdAt'])->gte(CarbonImmutable::parse($user->created_at)))->toBeTrue();
        }
    }

    // -- Metas do painel e agenda.
    expect(DB::table('goals')->count())->toBe(7)
        ->and(DB::table('goals')->whereNotIn('metric', ['users', 'sales', 'expenses', 'revenue'])->count())->toBe(0)
        ->and(DB::table('goals')->whereNotIn('period', ['monthly', 'quarterly', 'semiannual', 'annual'])->count())->toBe(0);

    $events = DB::table('schedules')->get();
    expect($events->count())->toBeGreaterThanOrEqual(30)
        ->and($events->where('event_date', '<', $now->toDateString())->count())->toBeGreaterThan(3)
        ->and($events->where('event_date', '>', $now->toDateString())->count())->toBeGreaterThan(10)
        ->and($events->pluck('color')->unique()->diff(['Primary', 'Success', 'Warning', 'Danger'])->all())->toBe([]);
    foreach ($events as $event) {
        expect($event->title)->not->toBe('')->and($event->description)->not->toBe('')
            ->and($event->event_time)->toMatch('/^\d{2}:\d{2}:\d{2}$/');
        if ($event->photo) {
            expect($event->photo)->toStartWith('events/')->and(Storage::disk('public')->exists($event->photo))->toBeTrue();
        }
    }
    // As provas de rua caem no fim de semana.
    $marathon = $events->firstWhere('title', 'Maratona Ventos do Sul, Porto Alegre');
    expect(CarbonImmutable::parse($marathon->event_date)->dayOfWeek)->toBe(0);

    // -- Nada de notificações nem de plano de assinatura.
    Notification::assertNothingSent();
    expect(DB::table('notifications')->count())->toBe(0)->and(DB::table('subscription_plans')->count())->toBe(0);
});

test('the owner joins one active challenge and one plan and keeps their profile untouched', function () {
    $owner = programsOwner();
    $owner->profile->update(['role' => 'admin', 'bio' => 'Bio do dono']);
    $passwordBefore = $owner->fresh()->password;

    $ctx = programsRun();

    $challenges = DB::table('challenge_user')->where('user_id', $owner->id)->get();
    expect($challenges)->toHaveCount(1)
        ->and($challenges[0]->status)->toBe('joined')
        ->and((float) $challenges[0]->progress)->toBeGreaterThan(0)
        ->and(Challenge::find($challenges[0]->challenge_id)->end_date->gte($ctx->now()->startOfDay()))->toBeTrue()
        ->and($ctx->isTracked('challenge_user', $challenges[0]->id))->toBeTrue();

    $plans = DB::table('training_plan_user')->where('user_id', $owner->id)->get();
    expect($plans)->toHaveCount(1)
        ->and($plans[0]->status)->toBe('active')
        ->and($plans[0]->current_week)->toBeGreaterThan(1)
        ->and($ctx->isTracked('training_plan_user', $plans[0]->id))->toBeTrue();

    $events = DB::table('schedules')->where('user_id', $owner->id)->get();
    expect($events->count())->toBeGreaterThanOrEqual(15)
        ->and($events->every(fn ($event) => $ctx->isTracked('schedules', $event->id)))->toBeTrue();

    $owner->refresh();
    expect($owner->name)->toBe('Dono Original')
        ->and($owner->password)->toBe($passwordBefore)
        ->and($owner->profile->role)->toBe('admin')
        ->and($owner->profile->bio)->toBe('Bio do dono')
        ->and($ctx->isTracked('users', $owner->id))->toBeFalse();
});

test('the ranking mirrors real activities in the challenge window when they exist', function () {
    $ctx = programsRun();
    $challenge = Challenge::where('is_featured', true)->first();
    $row = DB::table('challenge_user')->where('challenge_id', $challenge->id)->first();

    Activity::factory()->create(['user_id' => $row->user_id, 'start_time' => $ctx->now()->subDays(3), 'distance' => 12340, 'duration' => 4000]);
    Activity::factory()->create(['user_id' => $row->user_id, 'start_time' => $ctx->now()->subDays(1), 'distance' => 120000, 'duration' => 40000]);
    $count = DB::table('challenge_user')->count();

    programsRun($ctx, ['programs']);

    $updated = DB::table('challenge_user')->find($row->id);
    expect(DB::table('challenge_user')->count())->toBe($count)
        ->and((float) $updated->progress)->toBe(132.34)
        ->and($updated->status)->toBe('completed');
});

test('running twice changes nothing, the same seed gives the same data, and purge restores the initial state', function () {
    $owner = programsOwner();
    $category = Category::create(['name' => 'Corrida', 'slug' => 'corrida', 'color' => 'red']);
    $initial = programsTableCounts();
    $snapshot = fn () => [
        'ranking' => DB::table('challenge_user as cu')->join('challenges as c', 'c.id', '=', 'cu.challenge_id')->join('users as u', 'u.id', '=', 'cu.user_id')
            ->orderBy('c.title')->orderBy('u.email')->get(['c.title', 'u.email', 'cu.progress', 'cu.status', 'cu.created_at'])->map(fn ($row) => (array) $row)->all(),
        'goals' => DB::table('user_documents as d')->join('users as u', 'u.id', '=', 'd.user_id')->orderBy('u.email')->get(['u.email', 'd.data'])->map(fn ($row) => (array) $row)->all(),
        'schedules' => DB::table('schedules as s')->join('users as u', 'u.id', '=', 's.user_id')->orderBy('u.email')->orderBy('s.title')->get(['u.email', 's.title', 's.event_date', 's.description'])->map(fn ($row) => (array) $row)->all(),
        'plans' => DB::table('training_plan_user as t')->join('users as u', 'u.id', '=', 't.user_id')->orderBy('u.email')->get(['u.email', 't.started_at', 't.current_week', 't.current_day', 't.status'])->map(fn ($row) => (array) $row)->all(),
    ];

    $ctx = programsRun();
    $counts = programsTableCounts();
    $tracked = $ctx->trackedCounts();
    $first = $snapshot();
    expect($ctx->trackedCounts('programs'))->toHaveKeys(['categories', 'challenges', 'challenge_user', 'training_plans', 'training_plan_workouts', 'training_plan_user', 'user_documents', 'goals', 'schedules', '@files'])
        ->and($ctx->tracked('categories', 'programs'))->not->toContain((string) $category->id)
        ->and(Category::where('slug', 'corrida')->count())->toBe(1)
        ->and(Category::count())->toBe(4);

    // Idempotente.
    programsRun($ctx);
    expect(programsTableCounts())->toBe($counts)->and($ctx->trackedCounts())->toBe($tracked)->and($snapshot())->toEqual($first);

    // Purge: volta ao estado inicial e mantém o que já existia (categoria e dono).
    programsPurge($ctx);
    expect(programsTableCounts())->toBe($initial)
        ->and(Category::find($category->id))->not->toBeNull()
        ->and(User::find($owner->id))->not->toBeNull()
        ->and(collect(Storage::disk('public')->allFiles())->filter(fn ($file) => str_starts_with($file, 'challenges/') || str_starts_with($file, 'events/')))->toBeEmpty();

    // Determinístico: a mesma semente repete os dados.
    programsRun(new ShowcaseContext(CarbonImmutable::parse('2026-12-14 15:00:00')));
    expect($snapshot())->toEqual($first);
});

test('purge keeps a category that already has a challenge from somewhere else', function () {
    $ctx = programsRun();
    $misto = Category::where('slug', 'misto')->first();
    $foreign = Challenge::create([
        'title' => 'Desafio criado por outra pessoa', 'description' => 'Fora do showcase', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'goal_km' => 10, 'category_id' => $misto->id,
    ]);

    programsPurge($ctx);

    expect(Category::find($misto->id))->not->toBeNull()
        ->and(Challenge::find($foreign->id))->not->toBeNull()
        ->and(Category::whereIn('slug', ['corrida', 'caminhada', 'ciclismo'])->count())->toBe(0)
        ->and(Challenge::count())->toBe(1);
});

test('leaves alone challenges and plans with the same title created by someone else', function () {
    $category = Category::create(['name' => 'Corrida', 'slug' => 'corrida', 'color' => 'red']);
    $own = Challenge::create([
        'title' => 'Semana dos 5K', 'description' => 'Original da equipe', 'start_date' => '2026-12-01', 'end_date' => '2026-12-07', 'goal_km' => 5, 'category_id' => $category->id, 'is_featured' => true,
    ]);
    $plan = DB::table('training_plans')->insertGetId(['title' => 'Trail iniciante', 'description' => 'Plano da equipe', 'sport_type' => 'trail', 'weeks' => 4, 'level' => 'beginner', 'created_at' => now(), 'updated_at' => now()]);

    programsRun();

    expect(Challenge::count())->toBe(9)
        ->and($own->fresh()->description)->toBe('Original da equipe')
        ->and($own->users()->count())->toBe(0)
        ->and(Challenge::where('is_featured', true)->count())->toBe(1)
        ->and(DB::table('training_plans')->count())->toBe(6)
        ->and(DB::table('training_plan_workouts')->where('training_plan_id', $plan)->count())->toBe(0)
        ->and(DB::table('training_plan_user')->where('training_plan_id', $plan)->count())->toBe(0);
});
