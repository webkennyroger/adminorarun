<?php

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Message;
use App\Models\Post;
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
