<?php

use App\Models\Comment;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Showcase\Modules\FeedModule;
use Database\Seeders\Showcase\Modules\UsersModule;
use Database\Seeders\Showcase\ShowcaseContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    // Disco `public` isolado em uma pasta temporária própria: o `Storage::fake` compartilha a pasta com os outros
    // testes do showcase, e uma limpeza deles no meio desta rodada apagaria as fotos daqui.
    $this->feedDisk = sys_get_temp_dir().'/feed-module-test-'.uniqid();
    Storage::set('public', Storage::createLocalDriver(['driver' => 'local', 'root' => $this->feedDisk, 'url' => 'http://localhost/storage', 'visibility' => 'public']));
    Http::fake(['*' => Http::response('', 404)]); // sem rede: imagens de reserva (GD)
    config(['app.super_admin_email' => 'dono@example.com']);
});

afterEach(function () {
    File::deleteDirectory($this->feedDisk);
});

/** Contagem de linhas de todas as tabelas, para comparar o banco antes e depois. */
function feedTableCounts(): array
{
    $counts = [];
    foreach (DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%' order by name") as $table) {
        $counts[$table->name] = DB::table($table->name)->count();
    }

    return $counts;
}

function feedOwner(): User
{
    $owner = User::factory()->create(['email' => 'dono@example.com', 'email_verified_at' => now(), 'created_at' => feedNow()->subDays(300)]);
    $profile = Profile::firstOrNew(['user_id' => $owner->id]);
    $profile->forceFill(['role' => 'admin', 'plan' => 'free'])->save();

    return $owner;
}

function feedNow(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-14 15:00:00');
}

/** Roda os módulos `users` e `feed` como o comando faria e devolve o contexto. */
function feedSeed(): ShowcaseContext
{
    $ctx = new ShowcaseContext(feedNow());
    $ctx->beginModule('users');
    (new UsersModule)->run($ctx);
    $ctx->beginModule('feed');
    (new FeedModule)->run($ctx);

    return $ctx;
}

/** Assinatura do conteúdo (sem ids) para comparar execuções. */
function feedSignature(): string
{
    $posts = DB::table('posts')->orderBy('created_at')->orderBy('content')->get(['user_id', 'type', 'title', 'content', 'created_at', 'privacy', 'feed_type'])->toArray();
    $comments = DB::table('comments')->orderBy('created_at')->orderBy('body')->get(['user_id', 'body', 'created_at'])->toArray();
    $stories = DB::table('stories')->orderBy('created_at')->get(['user_id', 'created_at', 'expires_at'])->toArray();

    return md5(json_encode([$posts, $comments, $stories, DB::table('poll_votes')->count()]));
}

test('the feed module creates a lively and coherent social feed, is idempotent, and purge restores the database', function () {
    // Primeira rodada sem dono; ele aparece depois e só ganha curtidas/salvos (o conteúdo não depende dele).
    $baseline = feedTableCounts();
    $ctx = feedSeed();
    $signature = feedSignature();
    $withoutOwner = feedTableCounts();
    $owner = feedOwner();
    feedSeed();
    expect(feedSignature())->toBe($signature)
        ->and(feedTableCounts()['likes'])->toBeGreaterThan($withoutOwner['likes']);
    $now = feedNow();

    // Volume e variedade.
    $posts = Post::where('type', 'post');
    $polls = Post::where('type', 'poll');
    expect($posts->count())->toBeBetween(120, 180)
        ->and($polls->count())->toBe(8)
        ->and(Comment::count())->toBeBetween(400, 600)
        ->and(Comment::whereNotNull('parent_id')->count())->toBeGreaterThan(60)
        ->and(Comment::whereNotNull('media_path')->count())->toBeGreaterThan(5)
        ->and(DB::table('likes')->where('likeable_type', Post::class)->count())->toBeGreaterThan(600)
        ->and(DB::table('likes')->where('likeable_type', Comment::class)->count())->toBeGreaterThan(300)
        ->and(DB::table('saved_items')->count())->toBeGreaterThan(30)
        ->and(DB::table('stories')->count())->toBeBetween(25, 40)
        ->and(DB::table('stories')->where('expires_at', '>', $now)->count())->toBeGreaterThanOrEqual(15)
        ->and(DB::table('stories')->where('expires_at', '<=', $now)->count())->toBeGreaterThan(0)
        ->and(Post::whereNotNull('media')->get()->filter(fn (Post $post) => $post->media !== [])->count())->toBeGreaterThan(30)
        ->and(Post::where('feed_type', 'community')->count())->toBeGreaterThan(20)
        ->and(Post::where('feed_type', 'personal')->count())->toBeGreaterThan(20);

    // Datas: nunca no futuro, dentro de ~60 dias, e sempre depois de a pessoa ter criado a conta.
    $created = User::pluck('created_at', 'id');
    $earliest = $now->subDays(61);
    foreach (['posts', 'comments', 'likes', 'saved_items', 'poll_votes', 'stories'] as $table) {
        expect(DB::table($table)->where('created_at', '>', $now)->count())->toBe(0, "{$table} no futuro");
        expect(DB::table($table)->where('created_at', '<', $earliest)->count())->toBe(0, "{$table} antes de 61 dias");
        foreach (DB::table($table)->get(['user_id', 'created_at']) as $row) {
            expect(CarbonImmutable::parse($row->created_at)->greaterThanOrEqualTo(CarbonImmutable::parse($created[$row->user_id])))->toBeTrue("{$table}: antes da conta");
        }
    }
    $parentOf = Comment::whereNotNull('parent_id')->get(['id', 'parent_id', 'created_at', 'commentable_id']);
    $times = Comment::pluck('created_at', 'id');
    $postTimes = Post::pluck('created_at', 'id');
    foreach ($parentOf as $reply) {
        expect(CarbonImmutable::parse($reply->created_at)->greaterThanOrEqualTo(CarbonImmutable::parse($times[$reply->parent_id])))->toBeTrue('resposta antes do comentário');
    }
    foreach (Comment::get(['commentable_id', 'created_at']) as $comment) {
        expect(CarbonImmutable::parse($comment->created_at)->greaterThanOrEqualTo(CarbonImmutable::parse($postTimes[$comment->commentable_id])))->toBeTrue('comentário antes do post');
    }

    // Bloqueios e contas ocultas: ninguém interage com quem bloqueou (nos dois sentidos) nem como conta banida/suspensa.
    $blocked = [];
    foreach (DB::table('blocked_users')->get() as $row) {
        $blocked[$row->user_id.'|'.$row->blocked_user_id] = $blocked[$row->blocked_user_id.'|'.$row->user_id] = true;
    }
    $hidden = Profile::whereIn('status', User::BLOCKED_STATUSES)->pluck('user_id')->all();
    expect($blocked)->not->toBeEmpty();

    $postAuthor = Post::pluck('user_id', 'id');
    $commentAuthor = Comment::pluck('user_id', 'id');
    $interactions = [];
    foreach (DB::table('likes')->get() as $like) {
        $target = $like->likeable_type === Post::class ? $postAuthor[$like->likeable_id] : $commentAuthor[$like->likeable_id];
        $interactions[] = [$like->user_id, $target, $like->user_id !== $owner->id];
    }
    foreach (Comment::get(['user_id', 'commentable_id']) as $comment) {
        $interactions[] = [$comment->user_id, $postAuthor[$comment->commentable_id], true];
    }
    foreach (DB::table('poll_votes')->get() as $vote) {
        $interactions[] = [$vote->user_id, $postAuthor[$vote->post_id], true];
    }
    foreach (DB::table('saved_items')->get() as $saved) {
        $interactions[] = [$saved->user_id, $postAuthor[$saved->saved_item_id], true];
    }
    foreach ($interactions as [$actor, $target, $isDemo]) {
        expect($blocked[$actor.'|'.$target] ?? false)->toBeFalse('interação entre bloqueados');
        expect(in_array($actor, $hidden, true))->toBeFalse('conta banida/suspensa interagindo');
    }

    // Privacidade: `private` ninguém interage (só o autor salva); `friends` só os seguidores do autor.
    $follows = DB::table('followers')->get()->mapWithKeys(fn ($row) => [$row->follower_id.'>'.$row->following_id => true]);
    foreach (Post::whereIn('privacy', ['friends', 'private'])->get() as $post) {
        $actors = collect()
            ->merge(DB::table('likes')->where('likeable_type', Post::class)->where('likeable_id', $post->id)->pluck('user_id'))
            ->merge(Comment::where('commentable_id', $post->id)->pluck('user_id'))
            ->merge(DB::table('poll_votes')->where('post_id', $post->id)->pluck('user_id'))
            ->reject(fn ($id) => $id === $post->user_id);
        if ($post->privacy === 'private') {
            expect($actors)->toBeEmpty();
        }
        foreach ($actors as $actor) {
            expect($follows->has($actor.'>'.$post->user_id) || $actor === $owner->id)->toBeTrue('post friends visto por quem não segue');
        }
    }
    expect(Post::where('user_id', $ctx->user('marcelo.tavares')->id)->pluck('privacy')->unique()->all())->toBe(['private'])
        ->and(Post::where('user_id', $ctx->user('beatriz.nogueira')->id)->pluck('privacy')->unique()->all())->toBe(['friends']);

    // Enquetes: voto único (exceto a de múltipla escolha), contadores reais, uma encerrada, uma com maioria clara,
    // uma obrigatória da moderadora.
    $closed = 0;
    $majority = 0;
    foreach (Post::where('type', 'poll')->get() as $poll) {
        $options = DB::table('poll_options')->where('post_id', $poll->id)->get();
        $votes = DB::table('poll_votes')->where('post_id', $poll->id)->get();
        expect($options->count())->toBeGreaterThanOrEqual(2)
            ->and($votes->count())->toBeGreaterThan(5)
            ->and($options->sum('votes_count'))->toBe($votes->count())
            ->and($votes->pluck('poll_option_id')->diff($options->pluck('id')))->toBeEmpty();
        foreach ($options as $option) {
            expect($option->votes_count)->toBe($votes->where('poll_option_id', $option->id)->count());
        }
        if (! ($poll->meta['isMultiple'] ?? false)) {
            expect($votes->pluck('user_id')->duplicates())->toBeEmpty();
        } else {
            expect($votes->pluck('user_id')->duplicates())->not->toBeEmpty();
        }
        if ($poll->poll_expires_at && $poll->poll_expires_at->lessThan($now)) {
            $closed++;
            expect($votes->max('created_at'))->toBeLessThanOrEqual($poll->poll_expires_at->format('Y-m-d H:i:s'));
        }
        if ($options->max('votes_count') / $votes->count() >= 0.6) {
            $majority++;
        }
    }
    $mandatory = Post::where('is_mandatory', true)->get();
    expect($closed)->toBeGreaterThanOrEqual(2)
        ->and($majority)->toBeGreaterThanOrEqual(1)
        ->and($mandatory->pluck('user_id')->unique()->all())->toBe([$ctx->user('claudia.ribeiro')->id])
        ->and($mandatory->pluck('type')->all())->toContain('poll', 'post');

    // Moderação: posts e um comentário ríspidos marcados para o módulo Operations.
    $reportable = DB::table('showcase_records')->where('module', 'feed')->where('extra', 'like', '%"reportable":true%')->get();
    expect($reportable->where('table_name', 'posts')->count())->toBeGreaterThanOrEqual(2)
        ->and($reportable->where('table_name', 'comments')->count())->toBeGreaterThanOrEqual(1);
    foreach ($reportable->where('table_name', 'posts') as $record) {
        expect(Post::find($record->record_id)->content)->not->toBeEmpty();
    }

    // Textos: pt-BR natural, sem placeholders nem repetição óbvia.
    foreach (array_merge(Post::pluck('content')->all(), Post::pluck('title')->filter()->all(), Comment::pluck('body')->all()) as $text) {
        expect($text)->not->toMatch('/lorem|ipsum|teste \d|post de exemplo|\{[a-z0-9]+\}/i');
    }
    expect(Post::where('type', 'post')->pluck('content')->unique()->count())->toBe(Post::where('type', 'post')->count())
        ->and(Comment::pluck('body')->unique()->count() / Comment::count())->toBeGreaterThan(0.55)
        ->and(Post::where('type', 'post')->get()->every(fn (Post $post) => mb_strlen($post->content) >= 40))->toBeTrue();

    // Marcações: a pessoa marcada existe e aparece no texto.
    $tagged = Post::whereNotNull('meta')->get()->filter(fn (Post $post) => isset($post->meta['tagged_users']));
    expect($tagged->count())->toBeGreaterThanOrEqual(5);
    foreach ($tagged as $post) {
        foreach ($post->meta['tagged_users'] as $tag) {
            expect(User::find($tag['id'])->name)->toBe($tag['name'])
                ->and($post->content)->toContain(Str::before($tag['name'], ' '));
        }
    }

    // Fotos: os arquivos existem nas pastas que o app usa e estão registrados para o purge.
    $disk = Storage::disk('public');
    foreach (Post::get() as $post) {
        foreach ($post->media ?? [] as $url) {
            $path = Str::after($url, 'storage/');
            expect($path)->toStartWith('activities_media/')
                ->and($disk->exists($path))->toBeTrue("arquivo ausente: {$path} ({$post->id}); arquivos no disco: ".count($disk->allFiles()))
                ->and($ctx->isTracked(ShowcaseContext::FILES, $path))->toBeTrue();
        }
    }
    foreach (Comment::whereNotNull('media_path')->pluck('media_path') as $path) {
        expect($path)->toStartWith('comments/media/')->and($disk->exists($path))->toBeTrue();
    }
    foreach (DB::table('stories')->get() as $story) {
        $path = Str::after($story->image_url, 'storage/');
        expect($path)->toStartWith('stories/')->and($disk->exists($path))->toBeTrue()
            ->and(CarbonImmutable::parse($story->expires_at)->equalTo(CarbonImmutable::parse($story->created_at)->addHours(24)))->toBeTrue();
    }

    // Dono: curtidas e salvos ligados ao conteúdo demo, rastreados; nenhum post, comentário ou voto em nome dele.
    $ownerLikes = DB::table('likes')->where('user_id', $owner->id)->pluck('id');
    expect($ownerLikes->count())->toBeGreaterThanOrEqual(5)
        ->and(DB::table('saved_items')->where('user_id', $owner->id)->count())->toBeGreaterThanOrEqual(1)
        ->and(Post::where('user_id', $owner->id)->count())->toBe(0)
        ->and(Comment::where('user_id', $owner->id)->count())->toBe(0)
        ->and(DB::table('poll_votes')->where('user_id', $owner->id)->count())->toBe(0)
        ->and($ctx->isTracked('users', $owner->id))->toBeFalse()
        ->and($owner->fresh()->profile->role)->toBe('admin');
    foreach ($ownerLikes as $id) {
        expect($ctx->isTracked('likes', $id))->toBeTrue();
    }

    // Tudo o que existe foi registrado.
    expect(count($ctx->tracked('posts', 'feed')))->toBe(Post::count())
        ->and(count($ctx->tracked('comments', 'feed')))->toBe(Comment::count())
        ->and(count($ctx->tracked('likes', 'feed')))->toBe(DB::table('likes')->count())
        ->and(count($ctx->tracked('saved_items', 'feed')))->toBe(DB::table('saved_items')->count())
        ->and(count($ctx->tracked('poll_votes', 'feed')))->toBe(DB::table('poll_votes')->count())
        ->and(count($ctx->tracked('poll_options', 'feed')))->toBe(DB::table('poll_options')->count())
        ->and(count($ctx->tracked('stories', 'feed')))->toBe(DB::table('stories')->count());

    // Mais uma rodada: nada duplica.
    $afterOwner = feedTableCounts();
    feedSeed();
    expect(feedTableCounts())->toBe($afterOwner)
        ->and(feedSignature())->toBe($signature);

    // Purge: o conteúdo do feed some (inclusive as curtidas do dono), junto com as fotos do módulo.
    $ctx->beginModule('feed');
    (new FeedModule)->purge($ctx);
    $afterFeedPurge = feedTableCounts();
    foreach (['posts', 'comments', 'likes', 'saved_items', 'poll_options', 'poll_votes', 'stories'] as $table) {
        expect($afterFeedPurge[$table])->toBe(0, $table);
    }
    expect(collect(Storage::disk('public')->allFiles())->filter(fn ($path) => Str::startsWith($path, ['activities_media/', 'comments/media/', 'stories/'])))->toBeEmpty();

    // Sem os usuários demo o banco volta ao que era antes do showcase (só o dono).
    $ctx->beginModule('users');
    (new UsersModule)->purge($ctx);
    expect(feedTableCounts())->toBe(array_merge($baseline, ['users' => $baseline['users'] + 1, 'profiles' => $baseline['profiles'] + 1]));
});
