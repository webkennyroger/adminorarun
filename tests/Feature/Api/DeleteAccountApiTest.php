<?php

use App\Models\Activity;
use App\Models\Club;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Message;
use App\Models\Post;
use App\Models\Schedule;
use App\Models\Story;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->other = User::factory()->create();
});

/** Cria o arquivo no disco falso e devolve o caminho. */
function storedFile(string $path): string
{
    Storage::disk('public')->put($path, 'conteudo');

    return $path;
}

test('deletes the account with the right password, its tokens and every file the user uploaded', function () {
    $profileImage = storedFile('profiles/avatar.jpg');
    $cover = storedFile('covers/capa.jpg');
    $postFile = storedFile('activities_media/post.jpg');
    $activityFile = storedFile('activities_media/atividade.jpg');
    $storyFile = storedFile('stories/story.jpg');
    $chatFile = storedFile('messages/images/chat.jpg');
    $commentFile = storedFile('comments/media/comentario.jpg');
    $otherFile = storedFile('activities_media/de-outro.jpg');
    $otherChat = storedFile('messages/images/de-outro.jpg');

    $this->user->profile->update(['image' => $profileImage, 'cover_image' => $cover]);
    $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => [url('storage/'.$postFile)]]);
    $activity = Activity::factory()->create(['user_id' => $this->user->id, 'media' => [url('storage/'.$activityFile)]]);
    Story::factory()->create(['user_id' => $this->user->id, 'image_url' => asset('storage/'.$storyFile)]);
    Message::create(['sender_id' => $this->user->id, 'receiver_id' => $this->other->id, 'content' => 'oi', 'type' => 'image', 'file_path' => 'storage/'.$chatFile]);
    Comment::create(['user_id' => $this->user->id, 'body' => 'legal', 'media_path' => $commentFile, 'commentable_id' => $this->other->id, 'commentable_type' => Post::class]);
    $this->user->followers()->attach($this->other);

    // Dados do outro usuário, que precisam continuar intactos.
    $otherPost = Post::factory()->create(['user_id' => $this->other->id, 'type' => 'post', 'media' => [url('storage/'.$otherFile)]]);
    Message::create(['sender_id' => $this->other->id, 'receiver_id' => $this->user->id, 'content' => 'resposta', 'type' => 'image', 'file_path' => 'storage/'.$otherChat]);
    Like::create(['user_id' => $this->other->id, 'likeable_id' => $post->id, 'likeable_type' => Post::class]);
    Like::create(['user_id' => $this->user->id, 'likeable_id' => $otherPost->id, 'likeable_type' => Post::class]);
    $otherLike = Like::create(['user_id' => $this->other->id, 'likeable_id' => $otherPost->id, 'likeable_type' => Post::class]);
    $token = $this->user->createToken('auth_token')->plainTextToken;
    $this->user->createToken('segundo-aparelho');
    $otherToken = $this->other->createToken('auth_token');

    $this->withToken($token)
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertOk()
        ->assertJsonPath('message', 'Conta excluída com sucesso');

    expect(User::find($this->user->id))->toBeNull();
    expect(PersonalAccessToken::where('tokenable_id', $this->user->id)->count())->toBe(0);
    expect(Post::find($post->id))->toBeNull();
    expect(Activity::find($activity->id))->toBeNull();
    expect(Story::where('user_id', $this->user->id)->count())->toBe(0);
    expect(Message::where('sender_id', $this->user->id)->count())->toBe(0);
    expect(Comment::where('user_id', $this->user->id)->count())->toBe(0);
    expect(Like::where('likeable_type', Post::class)->where('likeable_id', $post->id)->count())->toBe(0);
    expect(Like::where('user_id', $this->user->id)->count())->toBe(0);

    foreach ([$profileImage, $cover, $postFile, $activityFile, $storyFile, $chatFile, $commentFile] as $path) {
        Storage::disk('public')->assertMissing($path);
    }

    // Nada do outro usuário foi tocado.
    expect(User::find($this->other->id))->not->toBeNull();
    expect(Post::find($otherPost->id))->not->toBeNull();
    expect(Like::find($otherLike->id))->not->toBeNull();
    expect(PersonalAccessToken::find($otherToken->accessToken->id))->not->toBeNull();
    Storage::disk('public')->assertExists($otherFile);
    Storage::disk('public')->assertExists($otherChat);
});

test('a wrong or missing password is rejected with 422 and nothing is deleted', function (?string $password) {
    $file = storedFile('profiles/avatar.jpg');
    $this->user->profile->update(['image' => $file]);
    $token = $this->user->createToken('auth_token')->plainTextToken;

    $this->withToken($token)
        ->deleteJson('/api/user', $password === null ? [] : ['password' => $password])
        ->assertStatus(422)
        ->assertJsonValidationErrors('password');

    expect(User::find($this->user->id))->not->toBeNull();
    expect(PersonalAccessToken::where('tokenable_id', $this->user->id)->count())->toBe(1);
    Storage::disk('public')->assertExists($file);
})->with([[null], ['senha-errada']]);

test('requires authentication', function () {
    $this->deleteJson('/api/user', ['password' => 'password'])->assertUnauthorized();

    expect(User::find($this->user->id))->not->toBeNull();
});

describe('google accounts', function () {
    beforeEach(function () {
        // A conta do Google tem uma senha aleatória que o usuário nunca viu.
        $this->user->forceFill(['google_id' => 'google-sub-1', 'email' => 'Corredor@Exemplo.test', 'password' => str()->random(24)])->save();
    });

    test('are confirmed by typing the account e-mail', function () {
        $file = storedFile('profiles/avatar.jpg');
        $this->user->profile->update(['image' => $file]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson('/api/user', ['email' => '  corredor@exemplo.test '])
            ->assertOk();

        expect(User::find($this->user->id))->toBeNull();
        Storage::disk('public')->assertMissing($file);
    });

    test('are not deleted with another e-mail', function () {
        $this->actingAs($this->user, 'sanctum')
            ->deleteJson('/api/user', ['email' => $this->other->email])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        expect(User::find($this->user->id))->not->toBeNull();
    });

    test('an e-mail does not confirm an account that has a password of its own', function () {
        $plain = User::factory()->create();

        $this->actingAs($plain, 'sanctum')
            ->deleteJson('/api/user', ['email' => $plain->email])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        expect(User::find($plain->id))->not->toBeNull();
    });
});

test('missing files do not break the deletion', function () {
    $this->user->profile->update(['image' => 'profiles/nao-existe.jpg', 'cover_image' => 'covers/nao-existe.jpg']);
    Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => [url('storage/activities_media/sumiu.jpg')]]);
    Message::create(['sender_id' => $this->user->id, 'receiver_id' => $this->other->id, 'content' => 'x', 'type' => 'image', 'file_path' => 'storage/messages/images/sumiu.jpg']);

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertOk();

    expect(User::find($this->user->id))->toBeNull();
});

test('only upload folders are cleaned: external urls and other paths are never deleted', function () {
    $outside = storedFile('outras-pastas/arquivo.jpg');
    $this->user->profile->update(['image' => 'https://exemplo.test/foto.jpg', 'cover_image' => '../outras-pastas/arquivo.jpg']);
    Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => ['storage/outras-pastas/arquivo.jpg', 'https://images.example.test/a.jpg', 42, null]]);

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertOk();

    expect(User::find($this->user->id))->toBeNull();
    Storage::disk('public')->assertExists($outside);
});

test('a file that a post or activity of another user also references is kept', function () {
    $shared = storedFile('activities_media/compartilhado.jpg');
    $own = storedFile('activities_media/so-meu.jpg');
    Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => [url('storage/'.$shared), url('storage/'.$own)]]);
    Activity::factory()->create(['user_id' => $this->other->id, 'media' => [url('storage/'.$shared)]]);

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertOk();

    Storage::disk('public')->assertExists($shared);
    Storage::disk('public')->assertMissing($own);
});

test('admin and manager accounts cannot delete themselves from the app', function (string $role) {
    $this->user->profile->update(['role' => $role]);

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertForbidden()
        ->assertJsonPath('message', fn ($message) => str_contains($message, 'administra'));

    expect(User::find($this->user->id))->not->toBeNull();
})->with(['admin', 'manager']);

test('the super admin e-mail cannot delete itself either', function () {
    $this->user->forceFill(['email' => 'webkennyroger@gmail.com'])->save();

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertForbidden();

    expect(User::find($this->user->id))->not->toBeNull();
});

test('nothing is deleted when the active subscription cannot be cancelled', function () {
    config(['cashier.secret' => null]);
    $this->user->forceFill(['stripe_id' => 'cus_teste'])->save();
    $this->user->subscriptions()->create([
        'type' => 'default',
        'stripe_id' => 'sub_teste',
        'stripe_status' => 'active',
        'stripe_price' => 'price_teste',
        'quantity' => 1,
    ]);
    $file = storedFile('profiles/avatar.jpg');
    $this->user->profile->update(['image' => $file]);

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertStatus(502);

    expect(User::find($this->user->id))->not->toBeNull();
    Storage::disk('public')->assertExists($file);
});

describe('files of records that the database removes together with the account', function () {
    function deleteAccountAs($test, User $user): void
    {
        $test->actingAs($user, 'sanctum')->deleteJson('/api/user', ['password' => 'password'])->assertOk();
    }

    test('attachments of received messages are removed, and sent ones to the same file elsewhere are not', function () {
        $received = storedFile('messages/images/recebida.jpg');
        $shared = storedFile('messages/images/compartilhada.jpg');
        $between = User::factory()->create();
        Message::create(['sender_id' => $this->other->id, 'receiver_id' => $this->user->id, 'content' => 'a', 'type' => 'image', 'file_path' => 'storage/'.$received]);
        Message::create(['sender_id' => $this->other->id, 'receiver_id' => $this->user->id, 'content' => 'b', 'type' => 'image', 'file_path' => 'storage/'.$shared]);
        // Uma mensagem entre outras duas pessoas, que continua existindo, aponta para o mesmo arquivo.
        Message::create(['sender_id' => $this->other->id, 'receiver_id' => $between->id, 'content' => 'c', 'type' => 'image', 'file_path' => 'storage/'.$shared]);

        deleteAccountAs($this, $this->user);

        expect(Message::where('receiver_id', $this->user->id)->count())->toBe(0);
        Storage::disk('public')->assertMissing($received);
        Storage::disk('public')->assertExists($shared);
    });

    test('images of comments by other people on the posts, activities and comments of the user are removed', function () {
        $onPost = storedFile('comments/media/no-post.jpg');
        $onActivity = storedFile('comments/media/na-atividade.jpg');
        $reply = storedFile('comments/media/filha.jpg');
        $deepReply = storedFile('comments/media/neta.jpg');
        $kept = storedFile('comments/media/em-post-de-outro.jpg');

        $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post']);
        $activity = Activity::factory()->create(['user_id' => $this->user->id]);
        $otherPost = Post::factory()->create(['user_id' => $this->other->id, 'type' => 'post']);
        $make = fn (array $attributes) => Comment::create($attributes + ['user_id' => $this->other->id, 'body' => 'x']);

        $make(['commentable_id' => $post->id, 'commentable_type' => Post::class, 'media_path' => $onPost]);
        $make(['commentable_id' => $activity->id, 'commentable_type' => Activity::class, 'media_path' => $onActivity]);
        // Resposta de outra pessoa a um comentário do usuário em um post de outra pessoa, e a resposta a ela.
        $own = $make(['user_id' => $this->user->id, 'commentable_id' => $otherPost->id, 'commentable_type' => Post::class]);
        $answer = $make(['commentable_id' => $otherPost->id, 'commentable_type' => Post::class, 'parent_id' => $own->id, 'media_path' => $reply]);
        $make(['commentable_id' => $otherPost->id, 'commentable_type' => Post::class, 'parent_id' => $answer->id, 'media_path' => $deepReply]);
        // Comentário de outra pessoa no post de outra pessoa: fica.
        $survivor = $make(['commentable_id' => $otherPost->id, 'commentable_type' => Post::class, 'media_path' => $kept]);

        deleteAccountAs($this, $this->user);

        foreach ([$onPost, $onActivity, $reply, $deepReply] as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        Storage::disk('public')->assertExists($kept);
        expect(Comment::find($survivor->id))->not->toBeNull();
    });

    test('a comment image that a living comment also uses is kept', function () {
        $shared = storedFile('comments/media/igual.jpg');
        $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post']);
        $otherPost = Post::factory()->create(['user_id' => $this->other->id, 'type' => 'post']);
        Comment::create(['user_id' => $this->other->id, 'body' => 'x', 'media_path' => $shared, 'commentable_id' => $post->id, 'commentable_type' => Post::class]);
        Comment::create(['user_id' => $this->other->id, 'body' => 'y', 'media_path' => $shared, 'commentable_id' => $otherPost->id, 'commentable_type' => Post::class]);

        deleteAccountAs($this, $this->user);

        Storage::disk('public')->assertExists($shared);
    });

    test('images of clubs created by the user are removed, including soft deleted ones, and a living club keeps its own', function () {
        $cover = storedFile('clubs/capa.jpg');
        $avatar = storedFile('clubs/avatar.jpg');
        $trashed = storedFile('clubs/apagado.jpg');
        $shared = storedFile('clubs/compartilhada.jpg');
        $others = storedFile('clubs/de-outro.jpg');

        Club::factory()->create(['creator_id' => $this->user->id, 'image' => $cover, 'avatar' => $avatar]);
        Club::factory()->create(['creator_id' => $this->user->id, 'image' => $trashed, 'avatar' => 'assets/images/defaults/club_avatar.png'])->delete();
        Club::factory()->create(['creator_id' => $this->user->id, 'image' => $shared]);
        $otherClub = Club::factory()->create(['creator_id' => $this->other->id, 'image' => $others, 'avatar' => $shared]);

        deleteAccountAs($this, $this->user);

        expect(Club::withTrashed()->where('creator_id', $this->user->id)->count())->toBe(0);
        foreach ([$cover, $avatar, $trashed] as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        Storage::disk('public')->assertExists($shared);
        Storage::disk('public')->assertExists($others);
        expect(Club::find($otherClub->id))->not->toBeNull();
    });

    test('photos of scheduled events of the user are removed and another event keeps its own', function () {
        $photo = storedFile('events/foto.jpg');
        $shared = storedFile('events/igual.jpg');
        $others = storedFile('events/de-outro.jpg');
        Schedule::factory()->create(['user_id' => $this->user->id, 'photo' => $photo]);
        Schedule::factory()->create(['user_id' => $this->user->id, 'photo' => $shared]);
        Schedule::factory()->create(['user_id' => $this->other->id, 'photo' => $shared]);
        Schedule::factory()->create(['user_id' => $this->other->id, 'photo' => $others]);

        deleteAccountAs($this, $this->user);

        Storage::disk('public')->assertMissing($photo);
        Storage::disk('public')->assertExists($shared);
        Storage::disk('public')->assertExists($others);
    });

    test('a file that a post of another user references is kept whatever record it came from', function () {
        $received = storedFile('messages/images/no-post.jpg');
        Message::create(['sender_id' => $this->other->id, 'receiver_id' => $this->user->id, 'content' => 'a', 'type' => 'image', 'file_path' => 'storage/'.$received]);
        Post::factory()->create(['user_id' => $this->other->id, 'type' => 'post', 'media' => [url('storage/'.$received)]]);

        deleteAccountAs($this, $this->user);

        Storage::disk('public')->assertExists($received);
    });

    test('missing files of cascaded records do not break the deletion', function () {
        Message::create(['sender_id' => $this->other->id, 'receiver_id' => $this->user->id, 'content' => 'a', 'type' => 'image', 'file_path' => 'storage/messages/images/sumiu.jpg']);
        Club::factory()->create(['creator_id' => $this->user->id, 'image' => 'clubs/sumiu.jpg', 'avatar' => 'clubs/sumiu-avatar.jpg']);
        Schedule::factory()->create(['user_id' => $this->user->id, 'photo' => 'events/sumiu.jpg']);
        $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post']);
        Comment::create(['user_id' => $this->other->id, 'body' => 'x', 'media_path' => 'comments/media/sumiu.jpg', 'commentable_id' => $post->id, 'commentable_type' => Post::class]);

        deleteAccountAs($this, $this->user);

        expect(User::find($this->user->id))->toBeNull();
    });
});
