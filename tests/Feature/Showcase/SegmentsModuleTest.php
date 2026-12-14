<?php

use App\Models\Activity;
use App\Models\Segment;
use App\Models\SegmentEffort;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Modules\SegmentsModule;
use Database\Seeders\Showcase\Modules\UsersModule;
use Database\Seeders\Showcase\Personas;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseImages;
use Database\Seeders\Showcase\ShowcaseModules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
    $this->now = CarbonImmutable::parse('2026-12-15 12:00:00');
});

/** Roda só `users` + `segments` (sem depender dos demais módulos), como `showcase:seed --only=users,segments`. */
function runSegmentsShowcase(CarbonImmutable $now): ShowcaseContext
{
    $ctx = new ShowcaseContext($now, ShowcaseContext::SEED, new ShowcaseImages);
    foreach (ShowcaseModules::order(['users' => new UsersModule, 'segments' => new SegmentsModule]) as $name => $module) {
        $ctx->beginModule($name);
        $module->run($ctx);
    }

    return $ctx;
}

function purgeSegmentsShowcase(ShowcaseContext $ctx): void
{
    foreach (['segments', 'users'] as $name) {
        $ctx->beginModule($name);
        (['users' => new UsersModule, 'segments' => new SegmentsModule][$name])->purge($ctx);
    }
}

/** Contagem de linhas de todas as tabelas, para comparar o banco antes e depois. */
function segmentsShowcaseTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

    return 6371000 * 2 * atan2(sqrt($h), sqrt(1 - $h));
}

function straightMeters(Segment $segment): float
{
    return haversineMeters($segment->start_lat, $segment->start_lng, $segment->end_lat, $segment->end_lng);
}

/** Metros percorridos na rota da atividade durante o esforço (do instante de início até o fim do tempo do esforço). */
function effortMeters(SegmentEffort $effort): float
{
    $from = $effort->achieved_at->getTimestamp();
    $to = $from + $effort->duration_seconds;
    $meters = 0.0;
    $previous = null;
    foreach ($effort->activity->polylines['points'] as $point) {
        if ($previous !== null && $point['t'] > $from && $previous['t'] >= $from && $point['t'] <= $to) {
            $meters += haversineMeters($previous['lat'], $previous['lng'], $point['lat'], $point['lng']);
        }
        $previous = $point;
    }

    return $meters;
}

test('segments are real stretches created by demo personas, with distinct start and end', function () {
    runSegmentsShowcase($this->now);

    $segments = Segment::with('creator')->get();
    expect($segments->count())->toBeGreaterThanOrEqual(14)
        ->and($segments->pluck('name')->unique())->toHaveCount($segments->count())
        ->and($segments->pluck('name')->all())->toContain('Volta do Ibirapuera', 'Reta da Lagoa', 'Subida da Vista Chinesa', 'Ladeira do Barigui', 'Orla de Boa Viagem 3K', 'Sprint da Beira-Mar');

    foreach ($segments as $segment) {
        expect($segment->creator->email)->toEndWith('@demo.example.com')
            ->and($segment->sport_type)->toBeIn(['Corrida', 'Ciclismo', 'Caminhada'])
            ->and($segment->radius_m)->toBe(40)
            // Início e fim a mais de dois raios um do outro (senão o job de detecção casaria os dois no mesmo ponto).
            ->and(straightMeters($segment))->toBeGreaterThan(100)->toBeLessThan(15000)
            ->and($segment->created_at->between($this->now->subDays(101), $this->now->subDays(2)))->toBeTrue();
    }
});

test('efforts follow each persona pace, improve over time and rank with a clear leader', function () {
    runSegmentsShowcase($this->now);

    $personas = Personas::bySlug();
    $bySport = ['Corrida' => [1.0, 8.0], 'Ciclismo' => [3.0, 16.0], 'Caminhada' => [0.9, 3.0]];
    $improving = [];

    foreach (Segment::all() as $segment) {
        $efforts = SegmentEffort::with(['activity', 'user'])->where('segment_id', $segment->id)->get();
        expect($efforts)->not->toBeEmpty();

        foreach ($efforts as $effort) {
            $slug = strstr($effort->user->email, '@', true);
            $persona = $personas[$slug];
            [$slowest, $fastest] = $bySport[$segment->sport_type];
            $speed = effortMeters($effort) / $effort->duration_seconds;

            // Mesmo usuário, mesmo esporte e mesmo instante da atividade; só contas visíveis e sem atividade restrita.
            expect($effort->activity->user_id)->toBe($effort->user_id)
                ->and($effort->activity->sport_type)->toBe($segment->sport_type)
                ->and($effort->achieved_at->equalTo($effort->activity->start_time))->toBeTrue()
                ->and($effort->achieved_at->between($this->now->subDays(90), $this->now))->toBeTrue()
                ->and($effort->achieved_at->hour)->toBeBetween(4, 22)
                ->and($speed)->toBeGreaterThan($slowest)->toBeLessThan($fastest)
                ->and($persona['status'])->toBe('active')
                ->and($persona['privacy'])->not->toBe('private')
                ->and($persona['traits'])->not->toContain('new_account');
        }

        // Ranking (melhor tempo por pessoa): líder claro e tempos distintos entre as primeiras posições.
        $best = $efforts->groupBy('user_id')->map(fn ($rows) => $rows->min('duration_seconds'))->sort()->values();
        if ($best->count() >= 3) {
            expect($best[0])->toBeLessThan($best[1])->and($best[1])->toBeLessThan($best[2]);
        }

        // Quem tem vários esforços melhora ao longo das semanas (o primeiro costuma ser mais lento que o último).
        foreach ($efforts->groupBy('user_id') as $rows) {
            if ($rows->count() > 1) {
                $ordered = $rows->sortBy('achieved_at')->values();
                $improving[] = $ordered->first()->duration_seconds > $ordered->last()->duration_seconds;
            }
        }
    }

    expect(count(array_filter($improving)) / count($improving))->toBeGreaterThan(0.7);

    // Pelo menos um segmento popular tem um ranking cheio (8 pessoas ou mais).
    $biggest = SegmentEffort::selectRaw('segment_id, count(distinct user_id) as people')->groupBy('segment_id')->orderByDesc('people')->first();
    expect((int) $biggest->people)->toBeGreaterThanOrEqual(8);
});

test('each effort has its own activity with a timestamped route that matches the effort', function () {
    runSegmentsShowcase($this->now);

    expect(Activity::count())->toBe(SegmentEffort::count());

    foreach (SegmentEffort::with(['activity', 'segment'])->limit(40)->get() as $effort) {
        $activity = $effort->activity;
        $points = $activity->polylines['points'];

        expect($activity->app_id)->toStartWith('showcase-segment-')
            ->and($activity->privacy)->toBeIn(['public', 'followers'])
            ->and($activity->polylines['summary_polyline'])->not->toBeEmpty()
            ->and($points)->not->toBeEmpty()
            ->and($points[0])->toHaveKeys(['lat', 'lng', 't', 'alt'])
            ->and(end($points)['t'] - $points[0]['t'])->toBe((int) $activity->duration)
            // A atividade é mais longa que o segmento (aquecimento e desaceleração) e dura mais que o esforço.
            ->and($activity->duration)->toBeGreaterThan($effort->duration_seconds)
            ->and($activity->distance)->toBeGreaterThan(straightMeters($effort->segment));

        $times = array_column($points, 't');
        $sorted = $times;
        sort($sorted);
        expect($times)->toBe($sorted);
    }
});

test('the owner gets efforts to compare with the ranking and is left untouched', function () {
    $owner = User::factory()->create(['email' => config('app.super_admin_email'), 'name' => 'Dono Original']);
    $owner->profile->update(['role' => 'admin', 'bio' => 'Bio do dono', 'city' => 'São Paulo']);
    $profileBefore = $owner->profile->fresh()->toArray();
    $passwordBefore = $owner->fresh()->password;

    $ctx = runSegmentsShowcase($this->now);

    $efforts = SegmentEffort::where('user_id', $owner->id)->orderBy('achieved_at')->get();
    expect($efforts)->toHaveCount(2)
        ->and($efforts->pluck('segment_id')->unique())->toHaveCount(1)
        ->and(Segment::find($efforts[0]->segment_id)->name)->toBe('Volta do Ibirapuera')
        ->and($efforts[1]->duration_seconds)->toBeLessThan($efforts[0]->duration_seconds)
        ->and($ctx->isTracked('segment_efforts', $efforts[0]->id))->toBeTrue()
        ->and($owner->profile->fresh()->toArray())->toBe($profileBefore)
        ->and($owner->fresh()->password)->toBe($passwordBefore);

    // O purge remove só o que o showcase criou: o dono e o perfil dele continuam.
    purgeSegmentsShowcase($ctx);
    expect(SegmentEffort::count())->toBe(0)
        ->and(Activity::count())->toBe(0)
        ->and(Segment::count())->toBe(0)
        ->and($owner->fresh())->not->toBeNull()
        ->and($owner->profile->fresh()->toArray())->toBe($profileBefore);
});

test('running twice does not duplicate anything, the result is deterministic and the purge restores the database', function () {
    $initial = segmentsShowcaseTableCounts();

    $ctx = runSegmentsShowcase($this->now);
    $first = segmentsShowcaseTableCounts();
    $durations = SegmentEffort::orderBy('segment_id')->orderBy('user_id')->orderBy('duration_seconds')->pluck('duration_seconds')->all();

    runSegmentsShowcase($this->now);
    expect(segmentsShowcaseTableCounts())->toBe($first);

    // Sem o dono (que só existe se o e-mail do super-admin estiver cadastrado), tudo é registrado e some no purge.
    expect($ctx->trackedCounts('segments'))->toBe([
        'activities' => SegmentEffort::count(),
        'segment_efforts' => SegmentEffort::count(),
        'segments' => Segment::count(),
    ]);

    purgeSegmentsShowcase($ctx);
    expect(segmentsShowcaseTableCounts())->toBe($initial);

    // Recriar do zero com a mesma semente e o mesmo "agora" gera exatamente os mesmos tempos.
    runSegmentsShowcase($this->now);
    expect(SegmentEffort::orderBy('segment_id')->orderBy('user_id')->orderBy('duration_seconds')->pluck('duration_seconds')->all())->toBe($durations);
});

test('without the users module the segments module still needs the demo users and creates nothing alone', function () {
    $module = new SegmentsModule;

    expect($module->name())->toBe('segments')->and($module->dependsOn())->toBe(['users']);

    $ctx = new ShowcaseContext($this->now, ShowcaseContext::SEED, new ShowcaseImages);
    $ctx->beginModule('segments');
    $module->run($ctx);

    expect(Segment::count())->toBe(0)->and(Activity::count())->toBe(0)->and(SegmentEffort::count())->toBe(0);
});
