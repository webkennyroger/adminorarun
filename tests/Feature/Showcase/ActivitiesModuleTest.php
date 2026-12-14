<?php

use App\Models\Activity;
use App\Models\Comment;
use App\Models\User;
use App\Support\PrivacyZone;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Personas;
use Database\Seeders\Showcase\ShowcaseRng;
use Database\Seeders\Showcase\Support\ActivitiesRoutes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('public');
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
});

/** Contagem de linhas de todas as tabelas, para comparar o banco antes e depois. */
function activitiesTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

function activitiesUserIdBySlug(string $slug): int
{
    return (int) User::where('email', "{$slug}@demo.example.com")->value('id');
}

test('every route venue is a valid course with altitude, in a city of the cast and usable by its persona sport', function () {
    $cities = array_keys(Personas::cities());
    $uses = [];

    foreach (Personas::all() as $persona) {
        foreach (['corrida de rua' => 'road', 'trail' => 'trail', 'ciclismo' => 'bike', 'caminhada' => 'walk'] as $sport => $use) {
            if ($persona['sport'] === $sport && ! in_array('new_account', $persona['traits'], true)) {
                $uses[] = [$persona['city'], $use === 'trail' ? 'trail' : $use];
            }
        }
    }

    foreach ($uses as [$city, $use]) {
        expect(ActivitiesRoutes::forCity($city, $use))->not->toBeEmpty("{$city} sem percurso para {$use}");
    }

    foreach ($cities as $city) {
        foreach (['road', 'walk', 'trail', 'bike'] as $use) {
            foreach (ActivitiesRoutes::forCity($city, $use) as $id) {
                $venue = ActivitiesRoutes::venue($id);
                expect($venue['city'])->toBe($city)
                    ->and($venue['total'])->toBeGreaterThan(500.0)
                    ->and(count($venue['alt']))->toBe(count($venue['lat']))
                    ->and(count($venue['cum']))->toBe(count($venue['lat']))
                    ->and($venue['kind'])->toBeIn(['loop', 'line']);

                // Dentro do Brasil e perto do ponto de treino da cidade (o percurso é da cidade da pessoa).
                $center = Personas::cities()[$city];
                expect(PrivacyZone::haversineMeters($center['lat'], $center['lng'], $venue['lat'][0], $venue['lng'][0]))->toBeLessThan(60000.0, "{$id} longe de {$city}");
            }
        }
    }
});

test('the simulator follows the course with plausible GPS points, pace and altitude', function () {
    $venue = ActivitiesRoutes::venue(ActivitiesRoutes::forCity('Rio de Janeiro', 'road')[0]);
    $rng = new ShowcaseRng(7);
    $draws = ActivitiesRoutes::layoutDraws($rng);

    $sim = ActivitiesRoutes::simulate($venue, $draws, $rng, [[8000.0, 1.0]], 1000 / (5.5 * 60), 'road', 1_700_000_000);
    $points = $sim['points'];

    expect($sim['distance'])->toBeGreaterThan(7500.0)->toBeLessThan(8400.0)
        ->and($sim['duration'] / 60)->toBeGreaterThan(40.0)->toBeLessThan(55.0)
        ->and(count($points))->toBeGreaterThan(300);

    for ($i = 1; $i < count($points); $i++) {
        $dt = $points[$i]['t'] - $points[$i - 1]['t'];
        expect($dt)->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(11)
            ->and($points[$i])->toHaveKeys(['lat', 'lng', 't', 'alt']);
    }

    expect(ActivitiesRoutes::encodePolyline($points))->toBeString()->not->toBeEmpty();
});

test('the activities module creates a lively, coherent history for each persona', function () {
    $this->artisan('showcase:seed', ['--only' => ['users', 'activities']])->assertSuccessful();

    $now = now();
    $activities = Activity::with('user.profile')->get();
    $total = $activities->count();

    expect($total)->toBeGreaterThan(600)->toBeLessThan(1000);

    // Contas especiais: a nova não tem nada; a banida e a suspensa poucas, e antigas.
    expect(Activity::where('user_id', activitiesUserIdBySlug('isabela.furtado'))->count())->toBe(0);
    $banned = Activity::where('user_id', activitiesUserIdBySlug('diego.machado'))->get();
    $suspended = Activity::where('user_id', activitiesUserIdBySlug('simone.pacheco'))->get();
    expect($banned->count())->toBeBetween(3, 14)
        ->and($suspended->count())->toBeBetween(3, 14)
        ->and($banned->every(fn ($a) => $a->start_time->lt($now->copy()->subDays(50))))->toBeTrue();

    // Todas as pessoas ativas treinam, e o volume segue o nível.
    $perUser = $activities->groupBy('user_id')->map->count();
    $avgOf = fn (string $level) => collect(Personas::all())
        ->filter(fn ($p) => $p['level'] === $level && $p['status'] === 'active' && ! in_array('new_account', $p['traits'], true) && $p['sport'] === 'corrida de rua')
        ->map(fn ($p) => $perUser[activitiesUserIdBySlug($p['slug'])] ?? 0)->avg();
    expect($avgOf('elite-amador'))->toBeGreaterThan($avgOf('intermediário'))
        ->and($avgOf('avançado'))->toBeGreaterThan($avgOf('iniciante'));

    $sports = ['Corrida', 'Trail running', 'Ciclismo', 'Ciclismo de estrada', 'Caminhada', 'Corrida (esteira)', 'Musculação'];
    $withRoute = 0;
    $withPhoto = 0;
    $withTags = 0;
    $titles = [];

    foreach ($activities as $activity) {
        $persona = Personas::bySlug()[Str::before($activity->user->email, '@')];

        // Tempo: nunca no futuro, dentro da janela, depois da criação da conta e em horário de gente acordada.
        expect($activity->start_time->lte($now))->toBeTrue()
            ->and($activity->start_time->gte($now->copy()->subDays(95)))->toBeTrue()
            ->and($activity->start_time->gte($activity->user->created_at))->toBeTrue()
            ->and($activity->created_at->lte($now))->toBeTrue()
            ->and((int) $activity->start_time->format('G'))->toBeBetween(4, 22)
            ->and($activity->sport_type)->toBeIn($sports)
            ->and($activity->title)->not->toBeEmpty()
            ->and($activity->privacy)->toBeIn(['public', 'followers', 'private'])
            ->and($activity->feed_type)->toBeIn(['feed', 'personal'])
            ->and($activity->app_id)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-a[0-9a-f]{3}-[0-9a-f]{12}$/');
        $titles[$activity->title] = ($titles[$activity->title] ?? 0) + 1;

        if ($activity->sport_type === 'Musculação') {
            expect((float) $activity->distance)->toBe(0.0)->and($activity->polylines)->toBeNull();

            continue;
        }

        $km = $activity->distance / 1000;
        $pace = $activity->duration / 60 / $km;
        $reference = $persona['pace'];

        if (str_starts_with($activity->sport_type, 'Ciclismo')) {
            expect($km)->toBeGreaterThan(12.0)->toBeLessThan(160.0)
                ->and($pace)->toBeBetween($reference * 0.7, $reference * 1.5);
        } elseif ($activity->sport_type !== 'Caminhada') {
            // Corrida: nunca mais rápida que o ritmo de prova da pessoa nem absurdamente lenta.
            expect($pace)->toBeBetween($reference * 0.66, $reference * 1.7);
        } else {
            expect($pace)->toBeBetween($reference * 0.75, $reference * 1.5);
        }
        expect($activity->calories)->toBeGreaterThan(0.0);

        if ($activity->polylines !== null) {
            $withRoute++;
            $points = $activity->polylines['points'];
            expect($activity->polylines['summary_polyline'])->toBeString()->not->toBeEmpty()
                ->and(count($points))->toBeGreaterThan(40)
                ->and($points[0])->toHaveKeys(['lat', 'lng', 't', 'alt'])
                ->and($points[0]['t'])->toBe($activity->start_time->getTimestamp());

            // A distância gravada é a da própria rota, e o último ponto fecha a duração.
            $sum = 0.0;
            for ($i = 1; $i < count($points); $i++) {
                $sum += PrivacyZone::haversineMeters($points[$i - 1]['lat'], $points[$i - 1]['lng'], $points[$i]['lat'], $points[$i]['lng']);
            }
            expect(abs($sum - $activity->distance))->toBeLessThan(max(25.0, $activity->distance * 0.005))
                ->and(end($points)['t'] - $points[0]['t'])->toBe((int) $activity->duration);

            // A rota fica na cidade da pessoa.
            $city = Personas::cities()[$persona['city']];
            expect(PrivacyZone::haversineMeters($city['lat'], $city['lng'], $points[0]['lat'], $points[0]['lng']))->toBeLessThan(60000.0);
        }

        $media = $activity->media ?? [];
        if ($media !== []) {
            $withPhoto++;
            foreach ($media as $url) {
                expect($url)->toContain('/storage/activities_media/')
                    ->and(Storage::disk('public')->exists('activities_media/'.basename($url)))->toBeTrue();
            }
        }

        if (! empty($activity->tagged_users)) {
            $withTags++;
            foreach ($activity->tagged_users as $tagged) {
                $friend = User::with('profile')->find($tagged['id']);
                expect($friend->id)->not->toBe($activity->user_id)
                    ->and($friend->profile->city)->toBe($persona['city'])
                    ->and($friend->isSuspended())->toBeFalse();
            }
        }
    }

    expect($withRoute)->toBeGreaterThan($total * 0.7)
        ->and($withPhoto / $total)->toBeBetween(0.2, 0.42)
        ->and($withTags)->toBeGreaterThan(10)
        ->and(count($titles))->toBeGreaterThan(60)
        ->and(max($titles))->toBeLessThan($total * 0.08);

    // Privacidade das personas restritas.
    $beatriz = Activity::where('user_id', activitiesUserIdBySlug('beatriz.nogueira'))->pluck('privacy')->unique()->all();
    $marcelo = Activity::where('user_id', activitiesUserIdBySlug('marcelo.tavares'))->get();
    expect($beatriz)->not->toContain('public')
        ->and($marcelo->where('privacy', 'private')->count())->toBeGreaterThan($marcelo->count() * 0.6);

    // Metadados no formato do importador (ganho de elevação, ritmo, FC, ...).
    $meta = DB::table('activities')->whereNotNull('meta')->pluck('meta')->map(fn ($m) => json_decode($m, true));
    expect($meta->count())->toBe($total)
        ->and($meta->filter(fn ($m) => isset($m['avgHeartRate'], $m['maxHeartRate']) && $m['maxHeartRate'] > $m['avgHeartRate'])->count())->toBeGreaterThan($total * 0.3)
        ->and($meta->filter(fn ($m) => ($m['elevationGain'] ?? 0) > 100)->count())->toBeGreaterThan(5);
});

test('likes and comments respect blocks, privacy, hidden accounts and the timeline', function () {
    $this->artisan('showcase:seed', ['--only' => ['users', 'activities']])->assertSuccessful();

    $now = now();
    $likes = DB::table('likes')->where('likeable_type', Activity::class)->get();
    $comments = DB::table('comments')->where('commentable_type', Activity::class)->get();
    $total = Activity::count();

    expect($likes->count())->toBeGreaterThan($total * 3)
        ->and($comments->count())->toBeGreaterThan($total * 0.5)
        ->and($comments->whereNotNull('parent_id')->count())->toBeGreaterThan(50);

    $activities = Activity::get()->keyBy('id');
    $blocked = DB::table('blocked_users')->get()->flatMap(fn ($b) => [$b->user_id.'|'.$b->blocked_user_id, $b->blocked_user_id.'|'.$b->user_id])->flip();
    $followers = DB::table('followers')->get()->mapWithKeys(fn ($f) => [$f->follower_id.'|'.$f->following_id => true]);
    $hidden = DB::table('profiles')->whereIn('status', User::BLOCKED_STATUSES)->pluck('user_id')->flip();
    $created = User::pluck('created_at', 'id');

    foreach ($likes as $like) {
        $activity = $activities[$like->likeable_id];
        expect($like->user_id)->not->toBe($activity->user_id)
            ->and(isset($blocked[$like->user_id.'|'.$activity->user_id]))->toBeFalse()
            ->and($activity->privacy)->not->toBe('private')
            ->and(CarbonImmutable::parse($like->created_at)->lte($now))->toBeTrue()
            ->and(CarbonImmutable::parse($like->created_at)->gte($activity->start_time))->toBeTrue()
            ->and(CarbonImmutable::parse($like->created_at)->gte(CarbonImmutable::parse($created[$like->user_id])))->toBeTrue();
        if ($activity->privacy === 'followers') {
            expect(isset($followers[$like->user_id.'|'.$activity->user_id]))->toBeTrue();
        }
    }

    // Contas banidas/suspensas curtem pouco, mas existem (para o painel).
    $hiddenLikes = $likes->filter(fn ($l) => isset($hidden[$l->user_id]))->count();
    expect($hiddenLikes)->toBeGreaterThan(0)->toBeLessThan($likes->count() * 0.03);

    foreach ($comments as $comment) {
        $activity = $activities[$comment->commentable_id];
        expect(isset($blocked[$comment->user_id.'|'.$activity->user_id]))->toBeFalse()
            ->and(isset($hidden[$comment->user_id]))->toBeFalse()
            ->and($comment->body)->not->toBeEmpty()
            ->and(CarbonImmutable::parse($comment->created_at)->lte($now))->toBeTrue()
            ->and(CarbonImmutable::parse($comment->created_at)->gte($activity->start_time))->toBeTrue();
    }

    // Respostas: o autor responde ao comentário (e o comentarista pode treplicar), sempre na mesma atividade.
    $byId = $comments->keyBy('id');
    $authorReplies = 0;
    foreach ($comments->whereNotNull('parent_id') as $reply) {
        $parent = $byId[$reply->parent_id];
        expect($parent->commentable_id)->toBe($reply->commentable_id)
            ->and(CarbonImmutable::parse($reply->created_at)->gte(CarbonImmutable::parse($parent->created_at)))->toBeTrue();
        if ($reply->user_id === $activities[$reply->commentable_id]->user_id) {
            $authorReplies++;
        }
    }
    expect($authorReplies)->toBeGreaterThan(50);

    // Curtidas em comentários também existem.
    expect(DB::table('likes')->where('likeable_type', Comment::class)->count())->toBeGreaterThan(20);
});

test('running the activities module twice does not duplicate anything and the purge restores the database', function () {
    $owner = User::factory()->create(['email' => config('app.super_admin_email')]);
    $owner->profile->update(['role' => 'admin']);
    $friend = User::factory()->create();
    $friendActivity = Activity::create(['user_id' => $friend->id, 'title' => 'Meu treino', 'sport_type' => 'Corrida', 'start_time' => now()->subDay(), 'distance' => 5000, 'duration' => 1800]);
    $friendActivity->likes()->create(['user_id' => $owner->id]);

    $before = activitiesTableCounts();
    unset($before['showcase_records']);

    $this->artisan('showcase:seed', ['--only' => ['users', 'activities']])->assertSuccessful();
    $first = activitiesTableCounts();
    $appIds = Activity::orderBy('id')->pluck('app_id')->all();

    $this->artisan('showcase:seed', ['--only' => ['users', 'activities']])->assertSuccessful();
    expect(activitiesTableCounts())->toBe($first)
        ->and(Activity::orderBy('id')->pluck('app_id')->all())->toBe($appIds);

    // O dono não é tocado e não curte/comenta nada do módulo.
    expect(DB::table('likes')->where('user_id', $owner->id)->where('likeable_id', '!=', $friendActivity->id)->count())->toBe(0)
        ->and(DB::table('comments')->where('user_id', $owner->id)->count())->toBe(0)
        ->and(Activity::where('user_id', $owner->id)->count())->toBe(0);

    $this->artisan('showcase:purge')->assertSuccessful();

    $after = activitiesTableCounts();
    expect($after['showcase_records'])->toBe(0);
    unset($after['showcase_records']);
    expect($after)->toBe($before)
        ->and(Activity::find($friendActivity->id))->not->toBeNull()
        ->and(DB::table('likes')->where('user_id', $owner->id)->count())->toBe(1)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});
