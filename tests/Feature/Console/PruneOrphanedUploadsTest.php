<?php

use App\Models\Activity;
use App\Models\Challenge;
use App\Models\Club;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Schedule;
use App\Models\Story;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->other = User::factory()->create();
});

/** Cria o arquivo no disco falso, com a idade (em dias) informada, e devolve o caminho. */
function uploadedFile(string $path, int $daysOld = 30): string
{
    Storage::disk('public')->put($path, 'conteudo');
    touch(Storage::disk('public')->path($path), time() - $daysOld * 86400);

    return $path;
}

test('keeps a file referenced by each kind of record, in any path format', function () {
    $files = collect([
        'profile' => 'profiles/avatar.jpg',
        'cover' => 'covers/capa.jpg',
        'profileList' => 'profile-photos/lista.jpg',
        'post' => 'activities_media/post.jpg',
        'postJson' => 'activities_media/post-2.mp4',
        'activity' => 'activities_media/atividade.jpg',
        'story' => 'stories/story.jpg',
        'chat' => 'messages/images/chat.jpg',
        'comment' => 'comments/media/comentario.jpg',
        'club' => 'clubs/clube.jpg',
        'clubAvatar' => 'clubs/avatar.jpg',
        'challenge' => 'challenges/desafio.jpg',
        'schedule' => 'events/evento.jpg',
    ])->map(fn ($path) => uploadedFile($path));

    $this->user->profile->update(['image' => $files['profile'], 'cover_image' => $files['cover']]);
    Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => [url('storage/'.$files['post']), url('storage/'.$files['postJson'])]]);
    Activity::factory()->create(['user_id' => $this->user->id, 'media' => [url('storage/'.$files['activity'])]]);
    Story::factory()->create(['user_id' => $this->user->id, 'image_url' => asset('storage/'.$files['story'])]);
    Message::create(['sender_id' => $this->user->id, 'receiver_id' => $this->other->id, 'content' => 'oi', 'type' => 'image', 'file_path' => 'storage/'.$files['chat']]);
    Comment::create(['user_id' => $this->user->id, 'body' => 'legal', 'media_path' => $files['comment'], 'commentable_id' => $this->other->id, 'commentable_type' => Post::class]);
    Club::factory()->create(['image' => $files['club'], 'avatar' => $files['clubAvatar']]);
    Challenge::factory()->create(['image' => $files['challenge']]);
    Schedule::factory()->create(['photo' => $files['schedule']]);
    DB::table('profiles')->where('user_id', $this->other->id)->update(['image' => $files['profileList']]);

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true])
        ->expectsOutputToContain('órfãos com mais de 7 dia(s): 0')
        ->assertExitCode(0);

    foreach ($files as $path) {
        Storage::disk('public')->assertExists($path);
    }
});

test('recognises a file referenced by a /storage/ URL and by a JSON list of media', function () {
    $listed = uploadedFile('activities_media/lista.jpg');
    $linked = uploadedFile('activities_media/url.jpg');
    $orphan = uploadedFile('activities_media/orfao.jpg');

    DB::table('posts')->insert([
        'user_id' => $this->user->id,
        'type' => 'post',
        'content' => 'oi',
        'media' => json_encode(['https://exemplo.com/storage/'.$listed, ['url' => '/storage/'.$linked]]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true])->assertExitCode(0);

    Storage::disk('public')->assertExists($listed);
    Storage::disk('public')->assertExists($linked);
    Storage::disk('public')->assertMissing($orphan);
});

test('the default run only simulates: it lists the old orphan and deletes nothing', function () {
    $orphan = uploadedFile('activities_media/orfao.jpg');

    $this->artisan('storage:prune-orphans')
        ->expectsOutputToContain('órfãos com mais de 7 dia(s): 1')
        ->expectsOutputToContain($orphan)
        ->expectsOutputToContain('Simulação: nada foi apagado')
        ->assertExitCode(0);

    Storage::disk('public')->assertExists($orphan);
});

test('--delete --force deletes only the old orphan', function () {
    $orphan = uploadedFile('messages/images/orfao.jpg');
    $referenced = uploadedFile('stories/story.jpg');
    $recent = uploadedFile('activities_media/recente.jpg', 1);
    Story::factory()->create(['user_id' => $this->user->id, 'image_url' => $referenced]);

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true])
        ->expectsOutputToContain('Arquivos apagados: 1')
        ->assertExitCode(0);

    Storage::disk('public')->assertMissing($orphan);
    Storage::disk('public')->assertExists($referenced);
    Storage::disk('public')->assertExists($recent);
});

test('--delete asks for confirmation and keeps the files when declined', function () {
    $orphan = uploadedFile('covers/orfao.jpg');

    $this->artisan('storage:prune-orphans', ['--delete' => true])
        ->expectsConfirmation('Apagar 1 arquivo(s) órfão(s)?', 'no')
        ->expectsOutputToContain('Operação cancelada')
        ->assertExitCode(0);

    Storage::disk('public')->assertExists($orphan);
});

test('a recent orphan stays, and --days changes the age limit', function () {
    $recent = uploadedFile('stories/recente.jpg', 3);

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true])->assertExitCode(0);
    Storage::disk('public')->assertExists($recent);

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true, '--days' => 2])->assertExitCode(0);
    Storage::disk('public')->assertMissing($recent);
});

test('files outside the managed folders and .gitignore/.gitkeep are never touched', function () {
    $outside = uploadedFile('livewire-tmp/arquivo.jpg');
    $other = uploadedFile('documentos/arquivo.pdf');
    $gitignore = uploadedFile('activities_media/.gitignore');
    $gitkeep = uploadedFile('stories/.gitkeep');

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true])
        ->expectsOutputToContain('órfãos com mais de 7 dia(s): 0')
        ->assertExitCode(0);

    foreach ([$outside, $other, $gitignore, $gitkeep] as $path) {
        Storage::disk('public')->assertExists($path);
    }
});

test('rejects an invalid --days value without deleting anything', function () {
    $orphan = uploadedFile('stories/orfao.jpg');

    $this->artisan('storage:prune-orphans', ['--delete' => true, '--force' => true, '--days' => 'abc'])
        ->expectsOutputToContain('--days')
        ->assertExitCode(1);

    Storage::disk('public')->assertExists($orphan);
});
