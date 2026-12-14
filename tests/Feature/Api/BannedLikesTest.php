<?php

use App\Models\Activity;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->me = User::factory()->create();
    $this->friend = User::factory()->create();
    $this->banned = User::factory()->create();
    $this->banned->suspend();
});

function feedItem($response, string $id): array
{
    return collect($response->json('data'))->firstWhere('id', $id);
}

test('feed likes and isLiked ignore likes from banned accounts', function () {
    $activity = Activity::factory()->create(['user_id' => $this->me->id, 'start_time' => now()->subHour()]);
    $post = Post::factory()->create(['user_id' => $this->me->id, 'type' => 'post', 'created_at' => now()->subMinutes(30)]);
    $poll = Post::factory()->create(['user_id' => $this->me->id, 'type' => 'poll', 'created_at' => now()->subMinutes(10)]);

    foreach ([$activity, $post, $poll] as $item) {
        $item->likes()->create(['user_id' => $this->banned->id]);
        $item->likes()->create(['user_id' => $this->friend->id]);
    }
    $post->allLikes()->create(['user_id' => $this->me->id]);

    $response = $this->actingAs($this->me, 'sanctum')->getJson('/api/activities?feed=personal')->assertOk();

    expect(feedItem($response, 'activity_'.$activity->id)['likes'])->toBe(1)
        ->and(feedItem($response, 'activity_'.$activity->id)['isLiked'])->toBeFalse()
        ->and(feedItem($response, 'post_'.$post->id)['likes'])->toBe(2)
        ->and(feedItem($response, 'post_'.$post->id)['isLiked'])->toBeTrue()
        ->and(feedItem($response, 'poll_'.$poll->id)['likes'])->toBe(1);
});

test('likes on comments and replies inside the feed skip banned accounts', function () {
    $post = Post::factory()->create(['user_id' => $this->me->id, 'type' => 'post', 'created_at' => now()->subMinutes(5)]);
    $comment = $post->comments()->create(['user_id' => $this->friend->id, 'body' => 'oi']);
    $reply = $comment->replies()->create(['user_id' => $this->friend->id, 'body' => 'resp', 'commentable_id' => $post->id, 'commentable_type' => Post::class]);
    foreach ([$comment, $reply] as $item) {
        $item->likes()->create(['user_id' => $this->banned->id]);
        $item->likes()->create(['user_id' => $this->friend->id]);
    }

    $item = feedItem($this->actingAs($this->me, 'sanctum')->getJson('/api/activities?feed=personal')->assertOk(), 'post_'.$post->id);

    expect($item['commentsList'][0]['likes'])->toBe(1)
        ->and($item['commentsList'][0]['replies'][0]['likes'])->toBe(1);
});

test('the like counter returned by the like toggle skips banned accounts', function () {
    $post = Post::factory()->create(['user_id' => $this->friend->id, 'type' => 'post', 'privacy' => 'public']);
    $post->likes()->create(['user_id' => $this->banned->id]);

    $this->actingAs($this->me, 'sanctum')->postJson("/api/posts/{$post->id}/like")
        ->assertOk()->assertJsonPath('is_liked', true)->assertJsonPath('likes_count', 1);

    $comment = $post->comments()->create(['user_id' => $this->friend->id, 'body' => 'oi']);
    $comment->likes()->create(['user_id' => $this->banned->id]);

    $this->actingAs($this->me, 'sanctum')->postJson("/api/comments/{$comment->id}/like")
        ->assertOk()->assertJsonPath('likes_count', 1);
});

test('a banned account that is reactivated gets its likes back', function () {
    $post = Post::factory()->create(['user_id' => $this->me->id, 'type' => 'post', 'created_at' => now()->subMinutes(5)]);
    $post->likes()->create(['user_id' => $this->banned->id]);

    $this->banned->profile()->update(['status' => 'active']);

    $item = feedItem($this->actingAs($this->me, 'sanctum')->getJson('/api/activities?feed=personal')->assertOk(), 'post_'.$post->id);
    expect($item['likes'])->toBe(1);
});

test('feed query count stays the same with likes from banned accounts', function () {
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->me->fresh(), 'sanctum')->getJson('/api/activities?feed=personal&per_page=20')->assertOk();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    };

    $add = function (int $n) {
        foreach (range(1, $n) as $i) {
            $activity = Activity::factory()->create(['user_id' => $this->me->id, 'start_time' => now()->subDays($i)]);
            $post = Post::factory()->create(['user_id' => $this->me->id, 'type' => 'post']);
            foreach ([$activity, $post] as $item) {
                $item->likes()->create(['user_id' => $this->banned->id]);
                $item->likes()->create(['user_id' => $this->friend->id]);
            }
        }
    };

    $add(2);
    $few = $count();
    $add(6);

    expect($count())->toBe($few);
});

test('deleting an item still removes the likes of banned accounts', function () {
    $activity = Activity::factory()->create(['user_id' => $this->me->id]);
    $comment = Post::factory()->create(['user_id' => $this->me->id, 'type' => 'post'])
        ->comments()->create(['user_id' => $this->friend->id, 'body' => 'oi']);
    $activity->likes()->create(['user_id' => $this->banned->id]);
    $comment->likes()->create(['user_id' => $this->banned->id]);

    $activity->delete();
    $comment->delete();

    expect(Like::count())->toBe(0);
});
