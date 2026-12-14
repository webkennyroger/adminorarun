<?php

use App\Models\Activity;
use App\Models\Club;
use App\Models\Message;
use App\Models\Post;
use App\Models\Segment;
use App\Models\SegmentEffort;
use App\Models\User;

beforeEach(function () {
    $this->viewer = User::factory()->create();
    $this->banned = User::factory()->create();
    $this->banned->suspend();
    $this->admin = User::factory()->create();
    $this->admin->profile()->update(['role' => 'admin']);
});

test('profile of a banned user is a 404 for regular users but admin still sees it', function () {
    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$this->banned->id}")->assertNotFound();
    $this->actingAs($this->admin, 'sanctum')->getJson("/api/users/{$this->banned->id}")->assertOk();
});

test('suspended and inactive users are hidden too, an active user is unchanged', function () {
    $suspended = User::factory()->create();
    $suspended->profile()->update(['status' => 'suspended']);
    $inactive = User::factory()->create();
    $inactive->profile()->update(['status' => 'inactive']);
    $active = User::factory()->create();

    foreach ([$suspended, $inactive] as $hidden) {
        $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$hidden->id}")->assertNotFound();
    }
    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$active->id}")->assertOk();
});

test('a user without profile counts as active', function () {
    $noProfile = User::factory()->create();
    $noProfile->profile()->delete();

    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/users/{$noProfile->id}")->assertOk();
    $this->actingAs($this->viewer, 'sanctum')->getJson('/api/users/suggested')
        ->assertJsonFragment(['id' => $noProfile->id]);
});

test('cannot follow a banned user but can still unfollow one', function () {
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/users/{$this->banned->id}/follow")->assertNotFound();
    expect($this->viewer->following()->count())->toBe(0);

    $this->viewer->following()->attach($this->banned->id);
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/users/{$this->banned->id}/follow")
        ->assertOk()->assertJsonPath('is_following', false);
});

test('suggested and following lists leave banned users out', function () {
    $friend = User::factory()->create();
    $this->viewer->following()->attach([$this->banned->id, $friend->id]);

    $suggested = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/users/suggested')->assertOk();
    expect(collect($suggested->json('data'))->pluck('id')->all())->not->toContain($this->banned->id);

    $following = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/users/following')->assertOk();
    expect(collect($following->json('data'))->pluck('id')->all())->toBe([$friend->id]);
});

test('sending a message to a banned user is refused and reading the thread is a 404', function () {
    Message::create(['sender_id' => $this->banned->id, 'receiver_id' => $this->viewer->id, 'content' => 'oi', 'type' => 'text']);

    $this->actingAs($this->viewer, 'sanctum')
        ->postJson('/api/messages', ['recipient_id' => $this->banned->id, 'content' => 'olá'])
        ->assertNotFound();
    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/messages/{$this->banned->id}")->assertNotFound();

    expect(Message::where('sender_id', $this->viewer->id)->count())->toBe(0);
});

test('messages with an active user are unchanged', function () {
    $friend = User::factory()->create();

    $this->actingAs($this->viewer, 'sanctum')
        ->postJson('/api/messages', ['recipient_id' => $friend->id, 'content' => 'olá'])
        ->assertCreated();
    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/messages/{$friend->id}")->assertOk();
});

test('conversations with a banned user are hidden', function () {
    $friend = User::factory()->create();
    Message::create(['sender_id' => $this->banned->id, 'receiver_id' => $this->viewer->id, 'content' => 'oi', 'type' => 'text']);
    Message::create(['sender_id' => $friend->id, 'receiver_id' => $this->viewer->id, 'content' => 'e aí', 'type' => 'text']);

    $response = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/conversations')->assertOk();

    expect(collect($response->json('data'))->pluck('user.id')->all())->toBe([$friend->id]);
});

test('feed hides activities and posts of a banned user and keeps the rest', function () {
    $friend = User::factory()->create();
    $this->viewer->following()->attach([$this->banned->id, $friend->id]);
    $attrs = ['privacy' => 'public', 'feed_type' => 'personal'];
    Activity::factory()->create(['user_id' => $this->banned->id] + $attrs);
    Post::factory()->create(['user_id' => $this->banned->id, 'type' => 'post'] + $attrs);
    $kept = Post::factory()->create(['user_id' => $friend->id, 'type' => 'post'] + $attrs);

    foreach (['timeline', 'community'] as $feed) {
        $response = $this->actingAs($this->viewer, 'sanctum')->getJson("/api/activities?feed={$feed}")->assertOk();
        expect(collect($response->json('data'))->pluck('user_id')->map(fn ($id) => (string) $id)->all())
            ->not->toContain((string) $this->banned->id);
    }

    $timeline = $this->actingAs($this->viewer, 'sanctum')->getJson('/api/activities?feed=timeline')->assertOk();
    expect(collect($timeline->json('data'))->pluck('id')->all())->toBe(['post_'.$kept->id]);
});

test('comments, replies and likes of a banned user are left out of the comment list', function () {
    $owner = User::factory()->create();
    $friend = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $owner->id, 'type' => 'post', 'privacy' => 'public']);
    $bannedComment = $post->comments()->create(['user_id' => $this->banned->id, 'body' => 'spam']);
    $good = $post->comments()->create(['user_id' => $friend->id, 'body' => 'legal']);
    $good->replies()->create(['user_id' => $this->banned->id, 'body' => 'spam resposta', 'commentable_id' => $post->id, 'commentable_type' => $post->getMorphClass()]);
    $good->likes()->create(['user_id' => $this->banned->id]);
    $good->likes()->create(['user_id' => $friend->id]);

    $response = $this->actingAs($this->viewer, 'sanctum')->getJson("/api/posts/{$post->id}/comments")->assertOk();

    $data = collect($response->json('data'));
    expect($data->pluck('id')->all())->toBe([(string) $good->id])
        ->and($data->first()['replies'])->toBe([])
        ->and($data->first()['likes'])->toBe(1)
        ->and($bannedComment->exists)->toBeTrue();
});

test('the content of a banned author cannot be reached directly', function () {
    $post = Post::factory()->create(['user_id' => $this->banned->id, 'type' => 'post', 'privacy' => 'public']);

    $this->actingAs($this->viewer, 'sanctum')->getJson("/api/posts/{$post->id}/comments")->assertForbidden();
    $this->actingAs($this->viewer, 'sanctum')->postJson("/api/posts/{$post->id}/like")->assertForbidden();
});

test('segment leaderboard, stories and club members leave banned users out', function () {
    $segment = Segment::factory()->create();
    SegmentEffort::factory()->create(['segment_id' => $segment->id, 'user_id' => $this->banned->id, 'duration_seconds' => 10]);
    $effort = SegmentEffort::factory()->create(['segment_id' => $segment->id, 'user_id' => $this->viewer->id, 'duration_seconds' => 99]);

    $board = $this->actingAs($this->viewer, 'sanctum')->getJson("/api/segments/{$segment->id}")->assertOk();
    expect(collect($board->json('data.leaderboard'))->pluck('user_id')->map(fn ($id) => (int) $id)->all())->toBe([$this->viewer->id]);

    $club = Club::factory()->create();
    $club->members()->attach([$this->banned->id => ['role' => 'member'], $this->viewer->id => ['role' => 'member']]);
    $members = $this->actingAs($this->viewer, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertOk();
    expect(collect($members->json())->pluck('id')->all())->toBe([$this->viewer->id])
        ->and($effort->exists)->toBeTrue();
});
