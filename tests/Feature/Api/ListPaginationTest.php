<?php

use App\Models\Activity;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Número de consultas SQL que a requisição executa.
 */
function queriesFor(callable $request): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $request();
    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

function seedFeed(User $user, int $activities, int $posts, int $comments = 2): void
{
    $start = now()->subDays(30);

    for ($i = 0; $i < $activities; $i++) {
        $activity = Activity::factory()->create([
            'user_id' => $user->id,
            'start_time' => $start->copy()->addMinutes($i * 2),
        ]);
        $author = User::factory()->create();
        $activity->likes()->create(['user_id' => $author->id]);
        for ($c = 0; $c < $comments; $c++) {
            $comment = $activity->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'a'.$c]);
            $comment->replies()->create([
                'user_id' => User::factory()->create()->id, 'body' => 'r', 'commentable_id' => $activity->id, 'commentable_type' => Activity::class,
            ]);
        }
    }

    for ($i = 0; $i < $posts; $i++) {
        $post = Post::factory()->create([
            'user_id' => $user->id,
            'type' => $i % 2 === 0 ? 'post' : 'poll',
            'created_at' => $start->copy()->addMinutes($i * 2 + 1),
        ]);
        $post->likes()->create(['user_id' => User::factory()->create()->id]);
        for ($c = 0; $c < $comments; $c++) {
            $post->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'p'.$c]);
        }
    }
}

test('feed without parameters returns only the default page, newest first', function () {
    $me = User::factory()->create();
    seedFeed($me, 20, 20);

    $response = $this->actingAs($me, 'sanctum')->getJson('/api/activities?feed=personal');

    $response->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.total', 40)
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.last_page', 3)
        ->assertJsonPath('meta.has_more_pages', true);

    $dates = collect($response->json('data'))->pluck('createdAt');
    expect($dates->all())->toBe($dates->sortDesc()->values()->all());
});

test('feed honours page and per_page without repeating or skipping items', function () {
    $me = User::factory()->create();
    seedFeed($me, 12, 12);

    $ids = collect();
    foreach ([1, 2, 3] as $page) {
        $response = $this->actingAs($me, 'sanctum')->getJson("/api/activities?feed=personal&page={$page}&per_page=10");
        $response->assertOk()->assertJsonPath('meta.current_page', $page);
        $ids = $ids->concat(collect($response->json('data'))->pluck('id'));
    }

    expect($ids)->toHaveCount(24)->and($ids->unique())->toHaveCount(24);
    // Última página parcial e sem próxima.
    $last = $this->actingAs($me, 'sanctum')->getJson('/api/activities?feed=personal&page=3&per_page=10');
    $last->assertJsonCount(4, 'data')->assertJsonPath('meta.has_more_pages', false);

    // per_page respeita o teto configurado.
    $this->actingAs($me, 'sanctum')->getJson('/api/activities?feed=personal&per_page=500')
        ->assertJsonPath('meta.per_page', config('pagination.feed.max'));
});

test('feed items keep the structure the app consumes', function () {
    $me = User::factory()->create();
    $activity = Activity::factory()->create(['user_id' => $me->id, 'start_time' => now()->subHour()]);
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post', 'created_at' => now()->subMinutes(30)]);
    $poll = Post::factory()->create(['user_id' => $me->id, 'type' => 'poll', 'created_at' => now()->subMinutes(10)]);
    $activity->likes()->create(['user_id' => $me->id]);
    $comment = $post->comments()->create(['user_id' => $me->id, 'body' => 'oi']);
    $comment->replies()->create(['user_id' => $me->id, 'body' => 'resp', 'commentable_id' => $post->id, 'commentable_type' => Post::class]);

    $response = $this->actingAs($me, 'sanctum')->getJson('/api/activities?feed=personal');

    $response->assertOk()
        ->assertJsonPath('data.0.id', 'poll_'.$poll->id)
        ->assertJsonPath('data.1.id', 'post_'.$post->id)
        ->assertJsonPath('data.2.id', 'activity_'.$activity->id)
        ->assertJsonStructure([
            'success',
            'data' => [
                0 => ['id', 'type', 'title', 'description', 'user_id', 'userName', 'userAvatarUrl', 'createdAt', 'pollData' => ['options', 'totalVotes', 'hasVoted'], 'likes', 'isLiked', 'isSaved', 'commentsList'],
                1 => ['id', 'type', 'userId', 'userName', 'createdAt', 'content', 'mediaPaths', 'likes', 'isLiked', 'isSaved', 'commentsList' => [['id', 'text', 'likes', 'isLiked', 'replies' => [['id', 'text', 'parent_id']]]], 'shares', 'privacy'],
                2 => ['id', 'userId', 'type', 'activityTitle', 'sport', 'createdAt', 'distanceInMeters', 'durationInSeconds', 'routePoints', 'mediaPaths', 'likes', 'isLiked', 'isSaved', 'commentsList', 'privacy', 'feedType', 'shares'],
            ],
            'meta' => ['current_page', 'per_page', 'total', 'last_page', 'has_more_pages'],
        ])
        ->assertJsonPath('data.2.likes', 1)
        ->assertJsonPath('data.2.isLiked', true)
        ->assertJsonPath('data.1.commentsList.0.replies.0.text', 'resp');
});

test('feed query count does not grow with the number of items', function () {
    $me = User::factory()->create();
    seedFeed($me, 3, 3);
    $few = queriesFor(fn () => $this->actingAs($me->fresh(), 'sanctum')->getJson('/api/activities?feed=personal&per_page=20')->assertOk());

    seedFeed($me, 8, 8, 4);
    $many = queriesFor(fn () => $this->actingAs($me->fresh(), 'sanctum')->getJson('/api/activities?feed=personal&per_page=20')->assertOk());

    expect($many)->toBe($few);
});

test('comments list is limited, accepts page and per_page and keeps the data format', function () {
    $me = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post']);
    foreach (range(1, 7) as $i) {
        $post->comments()->forceCreate(['user_id' => $me->id, 'body' => "c{$i}", 'created_at' => now()->subMinutes(10 - $i)]);
    }

    $all = $this->actingAs($me, 'sanctum')->getJson("/api/posts/{$post->id}/comments");
    $all->assertOk()->assertJsonCount(7, 'data')->assertJsonPath('meta.total', 7)->assertJsonPath('data.0.text', 'c7');

    $page2 = $this->actingAs($me, 'sanctum')->getJson("/api/posts/{$post->id}/comments?per_page=3&page=2");
    $page2->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.text', 'c4')
        ->assertJsonPath('meta.has_more_pages', true)
        ->assertJsonStructure(['data' => ['*' => ['id', 'userId', 'userName', 'text', 'timestamp', 'parent_id', 'replies', 'likes', 'isLiked']]]);
});

test('comments query count does not grow with comments and replies', function () {
    $me = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post']);
    $addComments = function (int $n) use ($me, $post) {
        foreach (range(1, $n) as $i) {
            $comment = $post->comments()->create(['user_id' => User::factory()->create()->id, 'body' => 'c']);
            $comment->likes()->create(['user_id' => $me->id]);
            $comment->replies()->create(['user_id' => User::factory()->create()->id, 'body' => 'r', 'commentable_id' => $post->id, 'commentable_type' => Post::class]);
        }
    };

    $addComments(2);
    $few = queriesFor(fn () => $this->actingAs($me->fresh(), 'sanctum')->getJson("/api/posts/{$post->id}/comments")->assertOk());
    $addComments(6);
    $many = queriesFor(fn () => $this->actingAs($me->fresh(), 'sanctum')->getJson("/api/posts/{$post->id}/comments")->assertOk());

    expect($many)->toBe($few);
});

test('messages return the newest page in chronological order', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    foreach (range(1, 8) as $i) {
        Message::forceCreate([
            'sender_id' => $i % 2 ? $me->id : $other->id,
            'receiver_id' => $i % 2 ? $other->id : $me->id,
            'content' => "m{$i}",
            'created_at' => now()->subMinutes(20 - $i),
        ]);
    }

    $this->actingAs($me, 'sanctum')->getJson("/api/messages/{$other->id}")
        ->assertOk()
        ->assertJsonCount(8, 'data')
        ->assertJsonPath('data.0.content', 'm1')
        ->assertJsonPath('data.7.content', 'm8')
        ->assertJsonPath('meta.has_more_pages', false);

    $page1 = $this->actingAs($me, 'sanctum')->getJson("/api/messages/{$other->id}?per_page=3");
    expect(collect($page1->json('data'))->pluck('content')->all())->toBe(['m6', 'm7', 'm8']);
    $page1->assertJsonPath('meta.has_more_pages', true);

    $page2 = $this->actingAs($me, 'sanctum')->getJson("/api/messages/{$other->id}?per_page=3&page=2");
    expect(collect($page2->json('data'))->pluck('content')->all())->toBe(['m3', 'm4', 'm5']);
});

test('conversations report last message, unread count and archive state', function () {
    $me = User::factory()->create();
    $ana = User::factory()->create(['name' => 'Ana']);
    $bia = User::factory()->create(['name' => 'Bia']);
    $caio = User::factory()->create(['name' => 'Caio']);
    $deleted = User::factory()->create(['name' => 'Apagada']);

    Message::forceCreate(['sender_id' => $ana->id, 'receiver_id' => $me->id, 'content' => 'a1', 'created_at' => now()->subMinutes(30)]);
    Message::forceCreate(['sender_id' => $ana->id, 'receiver_id' => $me->id, 'content' => 'a2', 'created_at' => now()->subMinutes(20)]);
    Message::forceCreate(['sender_id' => $me->id, 'receiver_id' => $bia->id, 'content' => 'b1', 'created_at' => now()->subMinutes(10)]);
    Message::forceCreate(['sender_id' => $caio->id, 'receiver_id' => $me->id, 'content' => 'c1', 'created_at' => now()->subMinutes(5)]);
    Message::forceCreate(['sender_id' => $deleted->id, 'receiver_id' => $me->id, 'content' => 'x']);
    Message::where('content', 'x')->update(['deleted_by_receiver' => true]);
    Message::where('content', 'c1')->update(['archived_by_receiver' => true]);

    $response = $this->actingAs($me, 'sanctum')->getJson('/api/conversations');

    $response->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.user.name', 'Bia')
        ->assertJsonPath('data.0.last_message.content', 'b1')
        ->assertJsonPath('data.0.unread_count', 0)
        ->assertJsonPath('data.0.is_archived', false)
        ->assertJsonPath('data.1.user.name', 'Ana')
        ->assertJsonPath('data.1.last_message.content', 'a2')
        ->assertJsonPath('data.1.unread_count', 2)
        ->assertJsonStructure(['data' => ['*' => ['user' => ['id', 'name', 'avatar'], 'last_message' => ['content', 'created_at'], 'unread_count', 'is_archived']]]);

    $this->actingAs($me, 'sanctum')->getJson('/api/conversations?archived=1')
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.name', 'Caio')
        ->assertJsonPath('data.0.is_archived', true)
        ->assertJsonPath('data.0.unread_count', 1);
});

test('conversations query count does not grow with the number of conversations', function () {
    $me = User::factory()->create();
    $chat = function (int $n) use ($me) {
        foreach (range(1, $n) as $i) {
            $other = User::factory()->create();
            Message::forceCreate(['sender_id' => $other->id, 'receiver_id' => $me->id, 'content' => 'oi']);
            Message::forceCreate(['sender_id' => $me->id, 'receiver_id' => $other->id, 'content' => 'olá']);
        }
    };

    $chat(2);
    $few = queriesFor(fn () => $this->actingAs($me->fresh(), 'sanctum')->getJson('/api/conversations')->assertOk()->assertJsonCount(2, 'data'));
    $chat(8);
    $many = queriesFor(fn () => $this->actingAs($me->fresh(), 'sanctum')->getJson('/api/conversations')->assertOk()->assertJsonCount(10, 'data'));

    expect($many)->toBe($few);
});

test('conversations accept per_page and page', function () {
    $me = User::factory()->create();
    foreach (range(1, 5) as $i) {
        Message::forceCreate(['sender_id' => User::factory()->create()->id, 'receiver_id' => $me->id, 'content' => "m{$i}", 'created_at' => now()->subMinutes(10 - $i)]);
    }

    $first = $this->actingAs($me, 'sanctum')->getJson('/api/conversations?per_page=2');
    expect(collect($first->json('data'))->pluck('last_message.content')->all())->toBe(['m5', 'm4']);

    $third = $this->actingAs($me, 'sanctum')->getJson('/api/conversations?per_page=2&page=3');
    expect(collect($third->json('data'))->pluck('last_message.content')->all())->toBe(['m1']);
});

test('performance indexes exist after migrating', function () {
    foreach ([
        'messages' => [['sender_id', 'receiver_id', 'created_at'], ['receiver_id', 'sender_id', 'created_at']],
        'activities' => [['user_id', 'start_time'], ['feed_type', 'privacy', 'start_time']],
        'posts' => [['user_id', 'created_at'], ['feed_type', 'privacy', 'created_at']],
        'comments' => [['parent_id']],
        'followers' => [['following_id']],
        'blocked_users' => [['blocked_user_id']],
        'poll_votes' => [['post_id']],
    ] as $table => $indexes) {
        foreach ($indexes as $columns) {
            expect(Schema::hasIndex($table, $columns))->toBeTrue("{$table}(".implode(', ', $columns).')');
        }
    }
});

test('performance indexes migration can run twice and be reverted', function () {
    $migration = require database_path('migrations/2026_12_12_100000_add_performance_indexes.php');

    $migration->up();
    expect(Schema::hasIndex('messages', ['sender_id', 'receiver_id', 'created_at']))->toBeTrue();

    $migration->down();
    expect(Schema::hasIndex('messages', ['sender_id', 'receiver_id', 'created_at']))->toBeFalse();

    $migration->up();
    expect(Schema::hasIndex('followers', ['following_id']))->toBeTrue();
});
