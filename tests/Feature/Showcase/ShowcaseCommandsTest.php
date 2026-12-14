<?php

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\Showcase\ShowcaseContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
});

/** Contagem de linhas de todas as tabelas, para comparar o banco antes e depois. */
function showcaseTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

test('seed and purge refuse to run in production without the flag', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->artisan('showcase:seed', ['--only' => ['users']])
        ->expectsOutputToContain('--i-know-this-is-production')
        ->assertFailed();
    expect(User::count())->toBe(0);

    $this->artisan('showcase:purge')->expectsOutputToContain('--i-know-this-is-production')->assertFailed();
    $this->artisan('showcase:purge', ['--dry-run' => true])->assertSuccessful();
});

test('seed runs in production with the flag and ignores SHOWCASE_PASSWORD there', function () {
    $this->app->detectEnvironment(fn () => 'production');
    putenv('SHOWCASE_PASSWORD=senha-local-123');
    $_ENV['SHOWCASE_PASSWORD'] = $_SERVER['SHOWCASE_PASSWORD'] = 'senha-local-123';

    try {
        $this->artisan('showcase:seed', ['--only' => ['users'], '--i-know-this-is-production' => true])
            ->expectsOutputToContain('PRODUÇÃO')
            ->assertSuccessful();
    } finally {
        putenv('SHOWCASE_PASSWORD');
        unset($_ENV['SHOWCASE_PASSWORD'], $_SERVER['SHOWCASE_PASSWORD']);
    }

    expect(User::count())->toBe(36)
        ->and(Hash::check('senha-local-123', User::first()->password))->toBeFalse();
});

test('an unknown module in --only is an error', function () {
    $this->artisan('showcase:seed', ['--only' => ['users,naoexiste']])
        ->expectsOutputToContain('naoexiste')
        ->assertFailed();
    expect(User::count())->toBe(0);
});

test('the users module creates the demo cast with coherent data', function () {
    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();

    $users = User::with('profile')->get();
    expect($users)->toHaveCount(36);

    foreach ($users as $user) {
        expect($user->email)->toEndWith('@demo.example.com')
            ->and($user->email_verified_at)->not->toBeNull()
            ->and($user->created_at->between(now()->subDays(185), now()))->toBeTrue()
            ->and($user->profile->nickname)->not->toBeEmpty()
            ->and($user->profile->phone)->toMatch('/^\(\d{2}\) 9\d{4}-\d{4}$/')
            ->and($user->isSuperAdmin())->toBeFalse();

        if ($user->profile->image) {
            expect(Storage::disk('public')->exists($user->profile->image))->toBeTrue()
                ->and($user->profile->image)->toStartWith('profiles/');
        }
    }

    // Plano e papel coerentes com as personas, assinaturas só para quem paga.
    expect(Profile::where('role', 'manager')->count())->toBe(1)
        ->and(Profile::where('status', 'banned')->count())->toBe(1)
        ->and(Profile::where('status', 'suspended')->count())->toBe(1)
        ->and(Profile::whereIn('plan', ['monthly', 'annual'])->count())->toBe(DB::table('subscriptions')->count())
        ->and(DB::table('subscriptions')->where('stripe_id', 'not like', 'sub_showcase_%')->count())->toBe(0)
        ->and(DB::table('subscriptions')->where('stripe_status', 'active')->count())->toBe(DB::table('subscription_items')->count());

    // Influenciadores com muito mais seguidores que a média; ninguém segue a si mesmo nem quem bloqueou.
    $followers = fn (string $slug) => DB::table('followers')->where('following_id', User::where('email', "{$slug}@demo.example.com")->value('id'))->count();
    expect($followers('fernanda.bastos'))->toBeGreaterThan(25)
        ->and($followers('priscila.andrade'))->toBeGreaterThan(25)
        ->and(DB::table('followers')->whereColumn('follower_id', 'following_id')->count())->toBe(0)
        ->and(DB::table('blocked_users')->count())->toBe(4);

    foreach (DB::table('blocked_users')->get() as $block) {
        expect(DB::table('followers')->where(fn ($q) => $q->where('follower_id', $block->user_id)->where('following_id', $block->blocked_user_id))
            ->orWhere(fn ($q) => $q->where('follower_id', $block->blocked_user_id)->where('following_id', $block->user_id))->count())->toBe(0);
    }
});

test('the demo passwords are random unless SHOWCASE_PASSWORD is set locally', function () {
    putenv('SHOWCASE_PASSWORD');
    unset($_ENV['SHOWCASE_PASSWORD'], $_SERVER['SHOWCASE_PASSWORD']);
    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();

    [$one, $two] = User::limit(2)->get();
    expect($one->password)->not->toBe($two->password)
        ->and(Hash::check('password', $one->password))->toBeFalse();
});

test('running the seed twice does not duplicate anything and gives the same result', function () {
    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();
    $first = showcaseTableCounts();
    $edges = DB::table('followers')->orderBy('follower_id')->orderBy('following_id')->get(['follower_id', 'following_id'])->toArray();

    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();

    expect(showcaseTableCounts())->toBe($first);

    // Recriar do zero com a mesma semente gera o mesmo grafo (determinismo).
    $this->artisan('showcase:purge')->assertSuccessful();
    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();
    $again = DB::table('followers')->orderBy('follower_id')->orderBy('following_id')->get(['follower_id', 'following_id'])->toArray();
    expect(count($again))->toBe(count($edges));
});

test('the owner follows and is followed by demo accounts without being modified', function () {
    $owner = User::factory()->create(['email' => config('app.super_admin_email'), 'name' => 'Dono Original']);
    $owner->profile->update(['role' => 'admin', 'bio' => 'Bio do dono']);
    $passwordBefore = $owner->fresh()->password;

    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();

    expect($owner->following()->count())->toBe(14)
        ->and($owner->followers()->count())->toBe(8)
        ->and($owner->following()->where('email', 'not like', '%@demo.example.com')->count())->toBe(0);

    $owner->refresh();
    expect($owner->name)->toBe('Dono Original')
        ->and($owner->password)->toBe($passwordBefore)
        ->and($owner->profile->role)->toBe('admin')
        ->and($owner->profile->bio)->toBe('Bio do dono');
});

test('the dry run lists what would go and changes nothing', function () {
    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();
    $before = showcaseTableCounts();

    $this->artisan('showcase:purge', ['--dry-run' => true])
        ->expectsOutputToContain('users 36')
        ->assertSuccessful();

    expect(showcaseTableCounts())->toBe($before);
});

test('purge leaves the database as it was, keeping what pre-existed (including the owner follows)', function () {
    $owner = User::factory()->create(['email' => config('app.super_admin_email')]);
    $friend = User::factory()->create();
    $owner->follow($friend);
    $friend->follow($owner);
    $friend->blockedUsers()->attach($owner->id);
    Storage::disk('public')->put('profiles/meu-arquivo.jpg', 'x');
    $friend->profile->update(['image' => 'profiles/meu-arquivo.jpg']);

    $before = showcaseTableCounts();
    unset($before['showcase_records']);

    $this->artisan('showcase:seed', ['--only' => ['users']])->assertSuccessful();
    expect(showcaseTableCounts())->not->toBe($before);
    expect(Storage::disk('public')->allFiles())->not->toBe(['profiles/meu-arquivo.jpg']);

    $this->artisan('showcase:purge')->assertSuccessful();

    $after = showcaseTableCounts();
    expect($after['showcase_records'])->toBe(0);
    unset($after['showcase_records']);

    expect($after)->toBe($before)
        ->and(User::find($owner->id))->not->toBeNull()
        ->and($owner->following()->pluck('users.id')->all())->toBe([$friend->id])
        ->and($owner->followers()->pluck('users.id')->all())->toBe([$friend->id])
        ->and($friend->blockedUsers()->pluck('users.id')->all())->toBe([$owner->id])
        ->and(Storage::disk('public')->allFiles())->toBe(['profiles/meu-arquivo.jpg']);
});

test('purge with nothing recorded is a harmless no-op', function () {
    User::factory()->create();
    $before = showcaseTableCounts();

    $this->artisan('showcase:purge')->expectsOutputToContain('Nada do showcase')->assertSuccessful();

    expect(showcaseTableCounts())->toBe($before)->and(ShowcaseContext::EMAIL_DOMAIN)->toBe('demo.example.com');
});
