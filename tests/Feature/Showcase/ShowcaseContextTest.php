<?php

use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\ShowcaseContext;
use Database\Seeders\Showcase\ShowcaseImages;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->ctx = fn (?int $seed = null) => new ShowcaseContext(CarbonImmutable::parse('2026-12-15 12:00:00'), $seed ?? ShowcaseContext::SEED, new ShowcaseImages);
});

test('the same seed and module produce the same sequence', function () {
    $a = ($this->ctx)();
    $b = ($this->ctx)();
    $a->beginModule('feed');
    $b->beginModule('feed');

    $draw = fn (ShowcaseContext $ctx) => [
        $ctx->rng()->int(1, 1000), $ctx->rng()->float(1, 9), $ctx->rng()->chance(0.5),
        $ctx->rng()->pick(['a', 'b', 'c', 'd']), $ctx->rng()->shuffle([1, 2, 3, 4, 5]), $ctx->rng()->weighted(['x' => 1, 'y' => 5]),
        $ctx->moment(30, 1)->toDateTimeString(),
    ];

    expect($draw($a))->toBe($draw($b));
});

test('a module draws the same numbers whatever ran before it', function () {
    $alone = ($this->ctx)();
    $alone->beginModule('clubs');
    $first = $alone->rng()->int(1, 1_000_000);

    $after = ($this->ctx)();
    $after->beginModule('users');
    $after->rng()->int(1, 1_000_000);
    $after->beginModule('clubs');

    expect($after->rng()->int(1, 1_000_000))->toBe($first);

    $other = ($this->ctx)();
    $other->beginModule('chat');
    expect($other->rng()->int(1, 1_000_000))->not->toBe($first);
});

test('the rng does not touch the global mt_rand state', function () {
    mt_srand(42);
    $expected = mt_rand();

    mt_srand(42);
    $ctx = ($this->ctx)();
    $ctx->rng()->int(1, 100);
    $ctx->rng()->shuffle([1, 2, 3]);

    expect(mt_rand())->toBe($expected);
});

test('moments are spread inside the window, never in the future and at plausible hours', function () {
    $ctx = ($this->ctx)();
    $ctx->beginModule('activities');

    $days = [];
    for ($i = 0; $i < 200; $i++) {
        $moment = $ctx->moment(180, 0);
        expect($moment->lessThanOrEqualTo($ctx->now()))->toBeTrue()
            ->and($moment->hour)->toBeBetween(5, 22);
        $days[$moment->toDateString()] = true;
    }

    expect(count($days))->toBeGreaterThan(60)
        ->and($ctx->daysAgo(3)->toDateString())->toBe('2026-12-12')
        ->and($ctx->daysAgo(2, 6, 30)->toDateTimeString())->toBe('2026-12-13 06:30:00')
        ->and($ctx->daysAgo(0, 23)->lessThanOrEqualTo($ctx->now()))->toBeTrue();
});

test('the faker is pt_BR and seeded', function () {
    $a = ($this->ctx)();
    $b = ($this->ctx)();
    $a->beginModule('support');
    $b->beginModule('support');

    expect($a->faker()->name())->toBe($b->faker()->name());
});

test('track records a model or a table and id, and is idempotent', function () {
    $ctx = ($this->ctx)();
    $ctx->beginModule('feed');
    $post = Post::factory()->create();

    $ctx->track($post);
    $ctx->track($post);
    $ctx->track('likes', 7, ['why' => 'test']);
    $ctx->trackFile('activities_media/a.jpg');

    expect($ctx->tracked('posts'))->toBe([(string) $post->id])
        ->and($ctx->isTracked('likes', 7))->toBeTrue()
        ->and($ctx->isTracked('likes', 8))->toBeFalse()
        ->and($ctx->tracked('@files', 'feed'))->toBe(['activities_media/a.jpg'])
        ->and($ctx->tracked('posts', 'clubs'))->toBe([])
        ->and($ctx->trackedCounts())->toBe(['@files' => 1, 'likes' => 1, 'posts' => 1])
        ->and(DB::table('showcase_records')->where('table_name', 'likes')->value('extra'))->toBe('{"why":"test"}');

    $ctx->untrack('likes', 7);
    expect($ctx->isTracked('likes', 7))->toBeFalse();
});

test('the super admin can never be tracked and trackFile rejects path traversal', function () {
    $ctx = ($this->ctx)();
    $owner = User::factory()->create(['email' => config('app.super_admin_email')]);

    expect(fn () => $ctx->track($owner))->toThrow(RuntimeException::class)
        ->and(fn () => $ctx->trackFile('../.env'))->toThrow(InvalidArgumentException::class)
        ->and($ctx->owner()?->id)->toBe($owner->id);
});

test('purge removes only what was tracked, rows and files', function () {
    $ctx = ($this->ctx)();
    $ctx->beginModule('feed');

    $mine = Post::factory()->create();
    $theirs = Post::factory()->create();
    $ctx->track($mine);

    Storage::disk('public')->put('activities_media/demo.jpg', 'x');
    Storage::disk('public')->put('activities_media/real.jpg', 'x');
    $ctx->trackFile('activities_media/demo.jpg');

    $removed = $ctx->purgeTracked('feed');

    expect($removed)->toBe(['@files' => 1, 'posts' => 1])
        ->and(Post::find($mine->id))->toBeNull()
        ->and(Post::find($theirs->id))->not->toBeNull()
        ->and(Storage::disk('public')->exists('activities_media/demo.jpg'))->toBeFalse()
        ->and(Storage::disk('public')->exists('activities_media/real.jpg'))->toBeTrue()
        ->and(DB::table('showcase_records')->count())->toBe(0);
});

test('purge never deletes a tracked user outside the reserved demo domain nor the super admin', function () {
    $ctx = ($this->ctx)();
    $owner = User::factory()->create(['email' => config('app.super_admin_email')]);
    $stranger = User::factory()->create(['email' => 'alguem@exemplo.com.br']);
    $demo = User::factory()->create(['email' => 'joao.demo@'.ShowcaseContext::EMAIL_DOMAIN]);

    DB::table('showcase_records')->insert([
        ['module' => 'users', 'table_name' => 'users', 'record_id' => (string) $owner->id, 'created_at' => now(), 'updated_at' => now()],
        ['module' => 'users', 'table_name' => 'users', 'record_id' => (string) $stranger->id, 'created_at' => now(), 'updated_at' => now()],
        ['module' => 'users', 'table_name' => 'users', 'record_id' => (string) $demo->id, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $ctx->purgeTracked();

    expect(User::find($owner->id))->not->toBeNull()
        ->and(User::find($stranger->id))->not->toBeNull()
        ->and(User::find($demo->id))->toBeNull();
});

test('the password is random per call, or the fixed one outside production', function () {
    $ctx = ($this->ctx)();

    putenv('SHOWCASE_PASSWORD');
    unset($_ENV['SHOWCASE_PASSWORD'], $_SERVER['SHOWCASE_PASSWORD']);
    expect($ctx->password())->toHaveLength(40)->not->toBe($ctx->password())
        ->and($ctx->usesFixedPassword())->toBeFalse();

    $_ENV['SHOWCASE_PASSWORD'] = $_SERVER['SHOWCASE_PASSWORD'] = 'senha-local-123';
    putenv('SHOWCASE_PASSWORD=senha-local-123');
    try {
        expect($ctx->password())->toBe('senha-local-123')->and($ctx->usesFixedPassword())->toBeTrue();

        $this->app->detectEnvironment(fn () => 'production');
        expect($ctx->password())->toHaveLength(40)->and($ctx->usesFixedPassword())->toBeFalse();
    } finally {
        putenv('SHOWCASE_PASSWORD');
        unset($_ENV['SHOWCASE_PASSWORD'], $_SERVER['SHOWCASE_PASSWORD']);
    }
});
