<?php

use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->friend = User::factory()->create();
});

test('uploading an image for a post stores it on the public disk and returns its url', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->post('/api/activities/upload', [
            'files' => [UploadedFile::fake()->image('foto.jpg')],
        ], ['Accept' => 'application/json']);

    $response->assertOk()->assertJsonPath('success', true);

    $files = Storage::disk('public')->allFiles('activities_media');
    expect($files)->toHaveCount(1);
    expect($response->json('data.0'))->toEndWith('/storage/'.$files[0]);
});

test('sending an image in a chat message keeps its type and file path', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->post('/api/messages', [
            'recipient_id' => $this->friend->id,
            'content' => '',
            'type' => 'image',
            'file' => UploadedFile::fake()->image('foto.jpg'),
        ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.type', 'image');

    $filePath = $response->json('data.file_path');
    expect($filePath)->toStartWith('storage/messages/images/');
    Storage::disk('public')->assertExists(substr($filePath, strlen('storage/')));

    $message = Message::findOrFail($response->json('data.id'));
    expect($message->type)->toBe('image');
    expect($message->file_path)->toBe($filePath);
});

test('the chat history returns the type and file path of an image message', function () {
    $this->actingAs($this->user, 'sanctum')
        ->post('/api/messages', [
            'recipient_id' => $this->friend->id,
            'type' => 'image',
            'file' => UploadedFile::fake()->image('foto.png'),
        ], ['Accept' => 'application/json'])
        ->assertCreated();

    $this->actingAs($this->friend, 'sanctum')
        ->getJson("/api/messages/{$this->user->id}")
        ->assertOk()
        ->assertJsonPath('data.0.type', 'image')
        ->assertJsonPath('data.0.file_path', fn ($path) => str_starts_with($path, 'storage/messages/images/'));
});

test('a chat attachment above the size limit is rejected', function () {
    $this->actingAs($this->user, 'sanctum')
        ->post('/api/messages', [
            'recipient_id' => $this->friend->id,
            'type' => 'image',
            'file' => UploadedFile::fake()->image('grande.jpg')->size(10241),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422);

    expect(Message::count())->toBe(0);
});

test('editing a post saves the media sent by the app', function () {
    $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => []]);
    $url = 'https://example.com/storage/activities_media/foto.jpg';

    $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/posts/post_{$post->id}", [
            'content' => 'Com foto',
            'mediaPaths' => [$url],
        ])
        ->assertOk()
        ->assertJsonPath('data.mediaPaths', [$url]);

    expect($post->refresh()->media)->toBe([$url]);
});

test('editing a post without media keeps the existing media', function () {
    $url = 'https://example.com/storage/activities_media/foto.jpg';
    $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post', 'media' => [$url]]);

    $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/posts/post_{$post->id}", ['content' => 'Só texto'])
        ->assertOk();

    expect($post->refresh()->media)->toBe([$url]);
});
