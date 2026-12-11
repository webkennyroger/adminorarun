<?php

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;

beforeEach(function () {
    $this->reporter = User::factory()->create();
});

function reportAs(User $user, array $data)
{
    return test()->actingAs($user, 'sanctum')->postJson('/api/report', $data + ['reason' => 'spam']);
}

test('reports a post resolving the author on the server', function () {
    $post = Post::factory()->create();

    reportAs($this->reporter, ['type' => 'post', 'id' => $post->id])->assertStatus(201);

    $report = Report::first();
    expect($report->reported_user_id)->toBe($post->user_id)
        ->and($report->status)->toBe('pending');
});

test('reports an activity and a message', function () {
    $activity = Activity::factory()->create(['privacy' => 'public']);
    $sender = User::factory()->create();
    $message = Message::create(['sender_id' => $sender->id, 'receiver_id' => $this->reporter->id, 'content' => 'oi']);

    reportAs($this->reporter, ['type' => 'activity', 'id' => $activity->id])->assertStatus(201);
    reportAs($this->reporter, ['type' => 'message', 'id' => $message->id])->assertStatus(201);

    expect(Report::where('reportable_type', $activity->getMorphClass())->where('reported_user_id', $activity->user_id)->exists())->toBeTrue()
        ->and(Report::where('reported_message_id', $message->id)->where('reported_user_id', $sender->id)->exists())->toBeTrue();
});

test('cannot report a private activity of someone else nor a message of a conversation one is not part of', function () {
    $activity = Activity::factory()->create(['privacy' => 'private']);
    $message = Message::create(['sender_id' => User::factory()->create()->id, 'receiver_id' => User::factory()->create()->id, 'content' => 'oi']);

    reportAs($this->reporter, ['type' => 'activity', 'id' => $activity->id])->assertStatus(404);
    reportAs($this->reporter, ['type' => 'message', 'id' => $message->id])->assertStatus(404);

    expect(Report::count())->toBe(0);
});

test('reporting a target that does not exist returns 404', function () {
    reportAs($this->reporter, ['type' => 'user', 'id' => 999999])->assertStatus(404);
    reportAs($this->reporter, ['type' => 'post', 'id' => 999999])->assertStatus(404);
    reportAs($this->reporter, ['type' => 'comment', 'id' => 999999])->assertStatus(404);
});

test('cannot report oneself or own content', function () {
    $post = Post::factory()->create(['user_id' => $this->reporter->id]);
    $comment = $post->comments()->create(['user_id' => $this->reporter->id, 'body' => 'meu']);

    reportAs($this->reporter, ['type' => 'user', 'id' => $this->reporter->id])->assertStatus(422);
    reportAs($this->reporter, ['type' => 'post', 'id' => $post->id])->assertStatus(422);
    reportAs($this->reporter, ['type' => 'comment', 'id' => $comment->id])->assertStatus(422);

    expect(Report::count())->toBe(0);
});

test('repeating a pending report of the same target does not create another', function () {
    $target = User::factory()->create();

    $first = reportAs($this->reporter, ['type' => 'user', 'id' => $target->id])->assertStatus(201);
    reportAs($this->reporter, ['type' => 'user', 'id' => $target->id])
        ->assertStatus(200)
        ->assertJsonPath('id', $first->json('id'))
        ->assertJsonPath('already_reported', true);

    expect(Report::count())->toBe(1);

    // Resolvida a anterior, uma nova denúncia volta a ser aceita.
    Report::first()->update(['status' => 'resolved']);
    reportAs($this->reporter, ['type' => 'user', 'id' => $target->id])->assertStatus(201);
    expect(Report::count())->toBe(2);
});

test('same target reported by another user or with another type is a different report', function () {
    $post = Post::factory()->create();
    $comment = Comment::create(['commentable_type' => Post::class, 'commentable_id' => $post->id, 'user_id' => $post->user_id, 'body' => 'x']);
    $other = User::factory()->create();

    reportAs($this->reporter, ['type' => 'post', 'id' => $post->id])->assertStatus(201);
    reportAs($other, ['type' => 'post', 'id' => $post->id])->assertStatus(201);
    reportAs($this->reporter, ['type' => 'user', 'id' => $post->user_id])->assertStatus(201);
    reportAs($this->reporter, ['type' => 'comment', 'id' => $comment->id])->assertStatus(201);

    expect(Report::count())->toBe(4);
});
