<?php

use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->admin = User::factory()->create();
    $this->admin->profile->update(['role' => 'admin']);
});

test('can create a post via api', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/posts', [
            'content' => 'Test Post Content',
            'privacy' => 'public',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.description', 'Test Post Content');

    expect(Post::where('content', 'Test Post Content')->exists())->toBeTrue();
});

test('can update a post via api', function () {
    $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/posts/post_{$post->id}", [
            'content' => 'Updated Content',
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.description', 'Updated Content');

    expect($post->refresh()->content)->toBe('Updated Content');
});

test('can delete a post via api', function () {
    $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/posts/post_{$post->id}");

    $response->assertStatus(200)
        ->assertJsonPath('success', true);

    expect(Post::find($post->id))->toBeNull();
});

test('admin can delete any post', function () {
    $post = Post::factory()->create(['user_id' => $this->user->id, 'type' => 'post']);

    $response = $this->actingAs($this->admin, 'sanctum')
        ->deleteJson("/api/posts/post_{$post->id}");

    $response->assertStatus(200);
    expect(Post::find($post->id))->toBeNull();
});

test('cannot delete another users post', function () {
    $otherUser = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $otherUser->id, 'type' => 'post']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/posts/post_{$post->id}");

    $response->assertStatus(403);
    expect(Post::find($post->id))->not->toBeNull();
});

test('can create a poll via api', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/polls', [
            'question' => 'What is your favorite color?',
            'options' => ['Red', 'Blue', 'Green'],
            'privacy' => 'public',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', true);

    $poll = Post::where('title', 'What is your favorite color?')->first();
    expect($poll)->not->toBeNull();
    expect($poll->pollOptions)->toHaveCount(3);
});

test('updating a poll keeps the same post and its options', function () {
    $created = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/polls', [
            'question' => 'Original question',
            'options' => ['Red', 'Blue'],
        ])->assertStatus(201);

    $poll = Post::where('title', 'Original question')->firstOrFail();
    $optionIds = $poll->pollOptions()->pluck('id')->all();
    $created->assertJsonPath('data.id', "poll_{$poll->id}");

    $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/polls/{$poll->id}", ['question' => 'Edited question'])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', "poll_{$poll->id}")
        ->assertJsonPath('data.title', 'Edited question');

    expect(Post::where('type', 'poll')->count())->toBe(1);
    expect($poll->refresh()->title)->toBe('Edited question');
    expect($poll->pollOptions()->pluck('id')->all())->toBe($optionIds);
});

test('cannot update another users poll', function () {
    $poll = Post::factory()->create(['user_id' => $this->admin->id, 'type' => 'poll', 'title' => 'Not yours']);

    $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/polls/poll_{$poll->id}", ['question' => 'Hijacked'])
        ->assertStatus(403);

    expect($poll->refresh()->title)->toBe('Not yours');
});

test('can vote on a poll with the option ids returned on creation', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/polls', [
            'question' => 'Pick one',
            'options' => ['Red', 'Blue'],
        ])->assertStatus(201);

    $pollId = $response->json('data.id');
    $optionId = $response->json('data.pollData.options.1.id');

    $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/polls/{$pollId}/vote", ['option_id' => $optionId])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.pollData.hasVoted', true)
        ->assertJsonPath('data.pollData.options.1.votes', 1);
});

test('voting with an option of another poll is rejected', function () {
    $other = $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/polls', ['question' => 'Other poll', 'options' => ['A', 'B']])
        ->assertStatus(201);
    $mine = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/polls', ['question' => 'My poll', 'options' => ['C', 'D']])
        ->assertStatus(201);

    $foreignOptionId = $other->json('data.pollData.options.0.id');

    $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/polls/'.$mine->json('data.id').'/vote', ['option_id' => $foreignOptionId])
        ->assertStatus(422);

    expect(\App\Models\PollVote::count())->toBe(0);
});
