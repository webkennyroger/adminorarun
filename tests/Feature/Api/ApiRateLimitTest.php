<?php

use App\Models\Post;
use App\Models\User;

test('login is limited per IP and answers 429 in JSON', function () {
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/login', ['email' => "user{$i}@example.com", 'password' => 'wrong'])
            ->assertStatus(422);
    }

    $this->postJson('/api/login', ['email' => 'user11@example.com', 'password' => 'wrong'])
        ->assertStatus(429)
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['message'])
        ->assertHeader('Retry-After');
});

test('login is also limited per IP and e-mail', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/login', ['email' => 'Alvo@Example.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    // Mesmo e-mail (maiúsculas não escapam do limite) é barrado...
    $this->postJson('/api/login', ['email' => 'alvo@example.com', 'password' => 'wrong'])
        ->assertStatus(429);

    // ...mas outro e-mail, do mesmo IP, ainda passa.
    $this->postJson('/api/login', ['email' => 'outro@example.com', 'password' => 'wrong'])
        ->assertStatus(422);
});

test('forgot password is limited per IP', function () {
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/forgot-password', ['email' => "user{$i}@example.com"])
            ->assertStatus(200);
    }

    $this->postJson('/api/forgot-password', ['email' => 'user11@example.com'])
        ->assertStatus(429)
        ->assertJsonPath('success', false);
});

test('report is limited per user, not shared between users', function () {
    $post = Post::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();

    foreach (range(1, 10) as $i) {
        $this->actingAs($first, 'sanctum')
            ->postJson('/api/report', ['type' => 'post', 'id' => $post->id, 'reason' => 'spam'])
            ->assertSuccessful();
    }

    $this->actingAs($first, 'sanctum')
        ->postJson('/api/report', ['type' => 'post', 'id' => $post->id, 'reason' => 'spam'])
        ->assertStatus(429)
        ->assertJsonPath('success', false);

    $this->actingAs($second, 'sanctum')
        ->postJson('/api/report', ['type' => 'post', 'id' => $post->id, 'reason' => 'spam'])
        ->assertSuccessful();
});

test('write routes are limited per user, not shared between users', function () {
    $target = User::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();

    foreach (range(1, 60) as $i) {
        $this->actingAs($first, 'sanctum')
            ->postJson("/api/users/{$target->id}/follow")
            ->assertStatus(200);
    }

    $this->actingAs($first, 'sanctum')
        ->postJson("/api/users/{$target->id}/follow")
        ->assertStatus(429);

    $this->actingAs($second, 'sanctum')
        ->postJson("/api/users/{$target->id}/follow")
        ->assertStatus(200);

    // Leituras não gastam o limite de escrita.
    $this->actingAs($first, 'sanctum')
        ->getJson('/api/notifications')
        ->assertStatus(200);
});

test('reads use the generous general limit', function () {
    $user = User::factory()->create();

    foreach (range(1, 240) as $i) {
        $this->actingAs($user, 'sanctum')->getJson('/api/notifications')->assertStatus(200);
    }

    $this->actingAs($user, 'sanctum')->getJson('/api/notifications')
        ->assertStatus(429)
        ->assertJsonPath('success', false);
});

test('uploads are limited per user', function () {
    $user = User::factory()->create();

    foreach (range(1, 20) as $i) {
        $this->actingAs($user, 'sanctum')->postJson('/api/activities/upload', [])->assertStatus(422);
    }

    $this->actingAs($user, 'sanctum')->postJson('/api/activities/upload', [])->assertStatus(429);
});
