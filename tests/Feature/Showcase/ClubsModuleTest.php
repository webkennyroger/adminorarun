<?php

use App\Models\Club;
use App\Models\ClubEvent;
use App\Models\ClubJoinRequest;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\Showcase\Modules\ClubsModule;
use Database\Seeders\Showcase\Modules\UsersModule;
use Database\Seeders\Showcase\ShowcaseContext;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    // Disco de teste só deste processo: Storage::fake('public') limpa uma pasta compartilhada entre execuções simultâneas.
    $root = storage_path('framework/testing/disks/clubs-showcase-'.getmypid());
    (new Filesystem)->deleteDirectory($root);
    Storage::set('public', Storage::createLocalDriver(['root' => $root]));
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
});

/** Roda só os módulos users e clubs (sem depender dos demais módulos do showcase). */
function seedShowcaseClubs(): ShowcaseContext
{
    $ctx = new ShowcaseContext;
    foreach ([new UsersModule, new ClubsModule] as $module) {
        $ctx->beginModule($module->name());
        $module->run($ctx);
    }

    return $ctx;
}

function purgeShowcaseClubs(ShowcaseContext $ctx): void
{
    foreach (['clubs', 'users'] as $module) {
        $ctx->beginModule($module);
        $ctx->purgeTracked($module);
    }
}

function clubsOwner(): User
{
    $owner = User::factory()->create(['email' => config('app.super_admin_email'), 'name' => 'Dono Original']);
    $owner->profile->update(['role' => 'admin', 'bio' => 'Bio do dono']);

    return $owner->fresh();
}

/** Quem está em cada clube (e com que papel), os pedidos e as presenças por treino, sem depender dos ids. */
function clubsFingerprint(): array
{
    $emails = DB::table('users')->pluck('email', 'id');
    $names = DB::table('clubs')->pluck('name', 'id');

    return [
        DB::table('club_user')->get()->map(fn ($r) => $names[$r->club_id].'|'.$emails[$r->user_id].'|'.$r->role)->sort()->values()->all(),
        DB::table('club_join_requests')->get()->map(fn ($r) => $names[$r->club_id].'|'.$emails[$r->user_id].'|'.$r->status)->sort()->values()->all(),
        DB::table('club_event_attendees')->join('club_events', 'club_events.id', '=', 'club_event_attendees.club_event_id')->get()
            ->map(fn ($r) => $names[$r->club_id].'|'.$r->title.'|'.$emails[$r->user_id].'|'.$r->status)->sort()->values()->all(),
    ];
}

function clubsTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

test('the clubs module creates a varied set of clubs with coherent roles and counters', function () {
    seedShowcaseClubs();

    $clubs = Club::with('creator.profile')->get();
    expect($clubs)->toHaveCount(14)
        ->and($clubs->where('is_public', false))->toHaveCount(4)
        ->and($clubs->pluck('category')->unique()->diff(['Corrida', 'Ciclismo', 'Trilha', 'Outros']))->toBeEmpty()
        ->and($clubs->pluck('category')->unique()->count())->toBeGreaterThanOrEqual(4)
        ->and($clubs->pluck('name')->unique())->toHaveCount(14);

    $members = fn (Club $club) => DB::table('club_user')->where('club_id', $club->id);
    foreach ($clubs as $club) {
        expect($club->description)->not->toBeEmpty()
            ->and($club->creator->email)->toEndWith('@demo.example.com')
            ->and($club->creator_name)->toBe($club->creator->name)
            ->and($club->city)->toBe($club->creator->profile->city)
            ->and($club->state)->toBe($club->creator->profile->state)
            ->and($club->image)->toStartWith('clubs/')->and($club->avatar)->toStartWith('clubs/')
            ->and(Storage::disk('public')->exists($club->image))->toBeTrue()
            ->and(Storage::disk('public')->exists($club->avatar))->toBeTrue()
            // Contadores batem com as linhas reais, e a equipe tem o papel certo.
            ->and($club->members_count)->toBe($members($club)->count())->and($club->followers_count)->toBe($club->members_count)
            ->and($members($club)->where('role', 'creator')->pluck('user_id')->all())->toBe([$club->creator_id])
            ->and($members($club)->where('role', 'admin')->count())->toBeGreaterThanOrEqual(1);
        expect($members($club)->count())->toBeGreaterThanOrEqual(2);
    }

    // Tamanhos variados: alguns clubes grandes, outros pequenos.
    expect($clubs->max('members_count'))->toBeGreaterThanOrEqual(20)->and($clubs->min('members_count'))->toBeLessThanOrEqual(5);

    // Contas banidas/suspensas e pares com bloqueio nunca entram no mesmo clube.
    $hidden = Profile::whereIn('status', ['banned', 'suspended'])->pluck('user_id');
    expect(DB::table('club_user')->whereIn('user_id', $hidden)->count())->toBe(0)
        ->and(DB::table('club_join_requests')->whereIn('user_id', $hidden)->count())->toBe(0);
    foreach (DB::table('blocked_users')->get() as $block) {
        $shared = DB::table('club_user as a')->join('club_user as b', 'a.club_id', '=', 'b.club_id')
            ->where('a.user_id', $block->user_id)->where('b.user_id', $block->blocked_user_id)->count();
        expect($shared)->toBe(0);
    }

    // O clube feminino só tem mulheres.
    $women = Club::where('name', 'Elas na Rua')->firstOrFail();
    expect(DB::table('club_user')->join('profiles', 'profiles.user_id', '=', 'club_user.user_id')
        ->where('club_user.club_id', $women->id)->where('profiles.gender', '!=', 'female')->count())->toBe(0);
});

test('private clubs have pending, approved and rejected join requests respecting the 7 day rule', function () {
    seedShowcaseClubs();

    foreach (Club::where('is_public', false)->get() as $club) {
        $requests = ClubJoinRequest::where('club_id', $club->id)->get();
        $byStatus = $requests->groupBy('status');
        $regulars = DB::table('club_user')->where('club_id', $club->id)->where('role', 'member')->count();
        expect($byStatus->get('pending', collect())->count())->toBeGreaterThanOrEqual(2)
            ->and($byStatus->get('approved', collect())->count())->toBe($regulars)
            ->and($byStatus->get('rejected', collect())->count())->toBeGreaterThanOrEqual(1);

        $moderators = DB::table('club_user')->where('club_id', $club->id)->whereIn('role', ['creator', 'admin'])->pluck('user_id')->all();
        foreach ($requests as $request) {
            $isMember = DB::table('club_user')->where('club_id', $club->id)->where('user_id', $request->user_id)->first();
            if ($request->status === 'pending') {
                expect($isMember)->toBeNull()->and($request->decided_by)->toBeNull()->and($request->decided_at)->toBeNull();
            } else {
                expect($request->decided_by)->toBeIn($moderators)
                    ->and($request->decided_at)->not->toBeNull()
                    ->and($request->decided_at->greaterThanOrEqualTo($request->created_at))->toBeTrue();
            }
            if ($request->status === 'approved') {
                expect($isMember)->not->toBeNull()->and($isMember->role)->toBe('member')
                    ->and($isMember->created_at)->toBe($request->decided_at->format('Y-m-d H:i:s'));
            }
            if ($request->status === 'rejected') {
                expect($isMember)->toBeNull();
            }
            expect($request->created_at->lessThanOrEqualTo(now()))->toBeTrue();
        }

        // Há recusa recente (ainda sem poder pedir de novo): a mais recente tem menos de 7 dias.
        $latest = $byStatus->get('rejected')->max('decided_at');
        expect($latest->greaterThan(now()->subDays(ClubJoinRequest::RETRY_AFTER_DAYS)))->toBeTrue();
    }

    expect(ClubJoinRequest::whereHas('club', fn ($q) => $q->where('is_public', true))->count())->toBe(0);
});

test('clubs have group workouts with attendances, some full, some cancelled, past and upcoming', function () {
    seedShowcaseClubs();

    $events = ClubEvent::with('club')->withCount('attendees')->get();
    expect($events->count())->toBeGreaterThanOrEqual(25)->toBeLessThanOrEqual(32)
        ->and($events->where('status', ClubEvent::STATUS_CANCELLED)->count())->toBeGreaterThanOrEqual(1)
        ->and($events->where('starts_at', '<', now())->count())->toBeGreaterThanOrEqual(5)
        ->and($events->where('starts_at', '>', now())->count())->toBeGreaterThanOrEqual(15);

    foreach ($events as $event) {
        $role = DB::table('club_user')->where('club_id', $event->club_id)->where('user_id', $event->creator_id)->value('role');
        expect($role)->toBeIn(['creator', 'admin'])
            ->and($event->location_name)->not->toBeEmpty()
            ->and($event->latitude)->toBeBetween(-34, 6)->and($event->longitude)->toBeBetween(-74, -34)
            ->and((int) $event->starts_at->format('G'))->toBeBetween(5, 21)
            ->and($event->created_at->lessThan($event->starts_at))->toBeTrue()
            ->and($event->created_at->greaterThan($event->club->created_at))->toBeTrue()
            ->and($event->attendees_count)->toBeGreaterThanOrEqual(2);

        foreach ($event->attendees as $attendee) {
            $joined = DB::table('club_user')->where('club_id', $event->club_id)->where('user_id', $attendee->user_id)->value('created_at');
            expect($joined)->not->toBeNull()
                ->and($attendee->created_at->lessThanOrEqualTo(now()))->toBeTrue()
                ->and($attendee->created_at->lessThanOrEqualTo($event->starts_at))->toBeTrue()
                ->and($attendee->created_at->format('Y-m-d H:i:s') >= $joined)->toBeTrue();
            // Só passado tem check-in.
            if ($event->starts_at->isFuture()) {
                expect($attendee->status)->toBe('going');
            }
        }
    }

    expect($events->where('starts_at', '<', now())->sum(fn ($e) => $e->attendees->where('status', 'checked_in')->count()))->toBeGreaterThan(10)
        // Vagas esgotadas: a descrição avisa e o número de confirmados bate com o limite combinado.
        ->and($events->filter(fn ($e) => str_contains($e->description, 'Vagas esgotadas'))->count())->toBeGreaterThanOrEqual(2);
    $cancelled = $events->firstWhere('status', ClubEvent::STATUS_CANCELLED);
    expect($cancelled->attendees_count)->toBeGreaterThan(0)->and($cancelled->description)->toContain('CANCELADO');
});

test('club posts use the club id as feed type, written by members, with private clubs kept off public timelines', function () {
    seedShowcaseClubs();

    $clubPosts = Post::where('feed_type', '!=', 'personal')->get();
    expect($clubPosts->count())->toBeGreaterThanOrEqual(28)->toBeLessThanOrEqual(36)
        ->and(Post::where('feed_type', 'personal')->count())->toBe(0);

    foreach ($clubPosts as $post) {
        $club = Club::findOrFail((int) $post->feed_type);
        $joined = DB::table('club_user')->where('club_id', $club->id)->where('user_id', $post->user_id)->value('created_at');
        expect($joined)->not->toBeNull()
            ->and($post->created_at->format('Y-m-d H:i:s') >= $joined)->toBeTrue()
            ->and($post->created_at->lessThanOrEqualTo(now()))->toBeTrue()
            ->and($post->type)->toBe('post')
            ->and($post->privacy)->toBe($club->is_public ? 'public' : 'friends')
            ->and($post->content)->not->toBeEmpty();
        foreach ($post->media as $url) {
            expect($url)->toContain('/storage/activities_media/');
        }
    }
    expect($clubPosts->filter(fn ($p) => $p->media !== [])->count())->toBeGreaterThan(5);
});

test('the owner joins three public clubs, has a pending and an approved request, and is never modified', function () {
    $owner = clubsOwner();
    $before = ['profile' => $owner->profile->fresh()->toArray(), 'user' => $owner->fresh()->only(['name', 'email', 'password'])];

    seedShowcaseClubs();

    $memberships = DB::table('club_user')->where('user_id', $owner->id)->get();
    expect($memberships)->toHaveCount(4)
        ->and($memberships->pluck('role')->unique()->all())->toBe(['member'])
        ->and(Club::whereIn('id', $memberships->pluck('club_id'))->where('is_public', true)->count())->toBe(3)
        ->and(Club::where('creator_id', $owner->id)->count())->toBe(0);

    $pending = ClubJoinRequest::where('user_id', $owner->id)->pending()->get();
    $approved = ClubJoinRequest::where('user_id', $owner->id)->where('status', 'approved')->get();
    expect($pending)->toHaveCount(1)->and($approved)->toHaveCount(1)
        ->and($pending->first()->club->is_public)->toBeFalse()->and($approved->first()->club->is_public)->toBeFalse()
        ->and($memberships->pluck('club_id')->contains($approved->first()->club_id))->toBeTrue()
        ->and($memberships->pluck('club_id')->contains($pending->first()->club_id))->toBeFalse()
        ->and(DB::table('club_event_attendees')->where('user_id', $owner->id)->count())->toBeGreaterThanOrEqual(3);

    // O app enxerga isso: "Pendente" no clube privado e 4 clubes em "Meus clubes".
    Sanctum::actingAs($owner);
    $this->getJson('/api/clubs/'.$pending->first()->club_id)->assertOk()->assertJsonPath('join_request_status', 'pending');
    $this->getJson('/api/clubs/my')->assertOk()->assertJsonCount(4);
    $this->getJson('/api/clubs/'.$approved->first()->club_id.'/events')->assertOk()->assertJsonPath('is_member', true);

    // E o criador do clube vê o pedido do dono na tela de pedidos.
    $club = $pending->first()->club;
    Sanctum::actingAs($club->creator);
    $this->getJson('/api/clubs/'.$club->id.'/join-requests')->assertOk()
        ->assertJsonFragment(['user_id' => $owner->id])
        ->assertJsonPath('data.0.user_id', fn ($id) => is_int($id));
    $this->getJson('/api/clubs/'.$club->id)->assertOk()->assertJsonPath('pending_requests_count', fn ($n) => $n >= 3);

    $after = $owner->fresh();
    expect($after->profile->fresh()->toArray())->toBe($before['profile'])
        ->and($after->only(['name', 'email', 'password']))->toBe($before['user']);
});

test('running the clubs module twice duplicates nothing and the purge restores the database', function () {
    $owner = clubsOwner();
    $initial = clubsTableCounts();

    $ctx = seedShowcaseClubs();
    $first = clubsTableCounts();
    $fingerprint = clubsFingerprint();
    $clubs = DB::table('clubs')->orderBy('id')->pluck('name', 'id')->all();
    $requests = DB::table('club_join_requests')->orderBy('id')->get(['club_id', 'user_id', 'status'])->toArray();

    seedShowcaseClubs();
    expect(clubsTableCounts())->toBe($first)
        ->and(DB::table('clubs')->orderBy('id')->pluck('name', 'id')->all())->toBe($clubs)
        ->and(DB::table('club_join_requests')->orderBy('id')->get(['club_id', 'user_id', 'status'])->toArray())->toEqual($requests)
        ->and($first['clubs'])->toBe(14)->and($first['club_events'])->toBeGreaterThan(0)->and($first['club_user'])->toBeGreaterThan(100);

    // Mesma semente, mesmo resultado (determinismo): recria do zero e compara a estrutura.
    purgeShowcaseClubs($ctx);
    expect(clubsTableCounts())->toBe($initial)
        ->and(DB::table('showcase_records')->count())->toBe(0)
        ->and(User::count())->toBe(1);

    seedShowcaseClubs();
    expect(clubsTableCounts())->toBe($first)->and(clubsFingerprint())->toBe($fingerprint);

    purgeShowcaseClubs(new ShowcaseContext);
    expect(clubsTableCounts())->toBe($initial)
        ->and($owner->fresh()->profile->role)->toBe('admin')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('without an owner the clubs module still runs and a purge of clubs alone leaves users untouched', function () {
    $ctx = seedShowcaseClubs();
    expect(Club::count())->toBe(14)->and(User::count())->toBe(36);

    $ctx->beginModule('clubs');
    $removed = $ctx->purgeTracked('clubs');

    expect($removed['clubs'])->toBe(14)
        ->and(Club::count())->toBe(0)->and(Post::count())->toBe(0)
        ->and(DB::table('club_user')->count())->toBe(0)->and(DB::table('club_events')->count())->toBe(0)
        ->and(DB::table('club_join_requests')->count())->toBe(0)->and(DB::table('club_event_attendees')->count())->toBe(0)
        ->and(User::count())->toBe(36);
});

test('the showcase command runs the clubs module after its dependency', function () {
    $this->artisan('showcase:seed', ['--only' => ['users', 'clubs']])->assertSuccessful();

    expect(Club::count())->toBe(14);

    $this->artisan('showcase:purge')->assertSuccessful();
    expect(Club::count())->toBe(0)->and(User::count())->toBe(0);
});

afterEach(function () {
    (new Filesystem)->deleteDirectory(storage_path('framework/testing/disks/clubs-showcase-'.getmypid()));
});
