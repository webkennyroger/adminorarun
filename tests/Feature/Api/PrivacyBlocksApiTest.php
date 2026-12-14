<?php

use App\Models\Activity;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->viewer = User::factory()->create();
});

function ownerActivity(User $owner, string $privacy): Activity
{
    return Activity::factory()->create(['user_id' => $owner->id, 'privacy' => $privacy]);
}

test('profile hides private and followers-only activities from strangers', function () {
    ownerActivity($this->owner, 'public');
    ownerActivity($this->owner, 'followers');
    ownerActivity($this->owner, 'friends');
    ownerActivity($this->owner, 'private');

    $response = $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();

    expect(collect($response->json('data.activities'))->pluck('privacy')->all())->toBe(['public']);
});

test('profile shows followers-only activities to followers but never private ones', function () {
    ownerActivity($this->owner, 'public');
    ownerActivity($this->owner, 'followers');
    ownerActivity($this->owner, 'friends');
    ownerActivity($this->owner, 'private');
    $this->viewer->following()->attach($this->owner->id);

    $response = $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();

    expect(collect($response->json('data.activities'))->pluck('privacy')->sort()->values()->all())->toBe(['followers', 'friends', 'public']);
});

test('profile shows every activity to the owner', function () {
    ownerActivity($this->owner, 'public');
    ownerActivity($this->owner, 'private');

    $response = $this->actingAs($this->owner, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertOk();

    expect($response->json('data.activities'))->toHaveCount(2);
});

test('profile is not found when either side blocked the other', function () {
    $this->owner->blockedUsers()->attach($this->viewer->id);

    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$this->owner->id}")->assertNotFound();
    $this->actingAs($this->owner, 'sanctum')->getJson("/api/users/{$this->viewer->id}")->assertNotFound();
});

test('cannot follow a user when there is a block between them', function () {
    $this->owner->blockedUsers()->attach($this->viewer->id);

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/users/{$this->owner->id}/follow")->assertForbidden();
    $this->actingAs($this->owner, 'sanctum')->postJson("/api/users/{$this->viewer->id}/follow")->assertForbidden();

    expect($this->viewer->following()->count())->toBe(0);
});

test('comment, like and save are refused when there is a block', function () {
    $activity = ownerActivity($this->owner, 'public');
    $this->owner->blockedUsers()->attach($this->viewer->id);
    $id = "activity_{$activity->id}";

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/comment", ['body' => 'oi'])->assertForbidden();
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/like")->assertForbidden();
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/save")->assertForbidden();
    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/activities/{$id}/comments")->assertForbidden();

    expect($activity->comments()->count())->toBe(0)->and($activity->likes()->count())->toBe(0);
});

test('comment and like work for a public item without blocks', function () {
    $activity = ownerActivity($this->owner, 'public');
    $id = "activity_{$activity->id}";

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/comment", ['body' => 'oi'])->assertOk();
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/like")->assertOk()->assertJsonPath('is_liked', true);
});

test('comment and like are refused on a private item of someone else', function () {
    $activity = ownerActivity($this->owner, 'private');
    $id = "activity_{$activity->id}";

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/comment", ['body' => 'oi'])->assertForbidden();
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/like")->assertForbidden();

    // O dono continua podendo.
    $this->actingAs($this->owner, 'sanctum')->postJson("/api/activities/{$id}/like")->assertOk();
});

test('a followers-only item accepts interaction only from followers', function () {
    $activity = ownerActivity($this->owner, 'followers');
    $id = "activity_{$activity->id}";

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/like")->assertForbidden();

    $this->viewer->following()->attach($this->owner->id);
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/activities/{$id}/like")->assertOk();
});

test('comment likes are refused when the comment author blocked the user or the item is private', function () {
    $activity = ownerActivity($this->owner, 'public');
    $comment = $activity->comments()->create(['user_id' => $this->owner->id, 'body' => 'x']);

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/comments/{$comment->id}/like")->assertOk();

    $this->owner->blockedUsers()->attach($this->viewer->id);
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/comments/{$comment->id}/like")->assertForbidden();
});

test('poll votes are refused when there is a block', function () {
    $poll = Post::factory()->create(['user_id' => $this->owner->id, 'type' => 'poll', 'privacy' => 'public']);
    $option = $poll->pollOptions()->create(['option_text' => 'A']);
    $this->owner->blockedUsers()->attach($this->viewer->id);

    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/polls/{$poll->id}/vote", ['option_id' => $option->id])->assertForbidden();
});

test('the feed also hides content from users who blocked the viewer', function () {
    $activity = ownerActivity($this->owner, 'public');
    $activity->update(['feed_type' => 'community']);
    $this->owner->blockedUsers()->attach($this->viewer->id);

    $response = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/activities?feed=community')->assertOk();

    expect($response->json('data'))->toBe([]);
});

test('suggestions exclude blocks in both directions', function () {
    $this->owner->blockedUsers()->attach($this->viewer->id);

    $response = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/users/suggested')->assertOk();

    expect(collect($response->json('data'))->pluck('id')->all())->not->toContain($this->owner->id);
});
