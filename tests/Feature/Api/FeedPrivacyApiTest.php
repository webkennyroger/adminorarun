<?php

use App\Models\Activity;
use App\Models\Club;
use App\Models\Post;
use App\Models\User;

function feedIds($test, User $viewer, string $feed): array
{
    $response = $test->actingAs($viewer, 'sanctum')->getJson('/api/activities?feed='.$feed);
    $response->assertOk();

    return collect($response->json('data'))->pluck('id')->all();
}

function clubWithMember(bool $public, ?User $member = null): Club
{
    $creator = User::factory()->create();
    $club = Club::factory()->create(['is_public' => $public, 'creator_id' => $creator->id]);
    $club->members()->attach($creator->id, ['role' => 'creator']);
    if ($member) {
        $club->members()->attach($member->id, ['role' => 'member']);
    }

    return $club;
}

beforeEach(function () {
    $this->a = User::factory()->create();
    $this->b = User::factory()->create();
});

test('a private activity and post never show up for another user in any feed value', function () {
    $this->b->following()->attach($this->a->id);
    $club = clubWithMember(true);

    $activity = Activity::factory()->create(['user_id' => $this->a->id, 'privacy' => 'private', 'feed_type' => (string) $club->id]);
    $post = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'private', 'feed_type' => (string) $club->id]);
    $activityPersonal = Activity::factory()->create(['user_id' => $this->a->id, 'privacy' => 'private', 'feed_type' => 'personal']);
    $followersOnly = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'followers', 'feed_type' => 'timeline']);

    foreach (['timeline', 'network', 'community', 'personal', 'club_'.$club->id, 'foo', 'club_abc', 'club_9999', 'feed', ''] as $feed) {
        $ids = feedIds($this, $this->b, $feed);

        expect($ids)->not->toContain('activity_'.$activity->id)
            ->and($ids)->not->toContain((string) $activity->id)
            ->and($ids)->not->toContain('post_'.$post->id)
            ->and($ids)->not->toContain('activity_'.$activityPersonal->id)
            ->and($ids)->not->toContain('post_'.$followersOnly->id);
    }
});

test('an unknown feed value falls back to the safe timeline filter, not to everything', function () {
    $stranger = User::factory()->create();
    $this->b->following()->attach($this->a->id);

    $followed = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => 'timeline']);
    $notFollowed = Post::factory()->create(['user_id' => $stranger->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => 'timeline']);

    $ids = feedIds($this, $this->b, 'foo');

    expect($ids)->toContain('post_'.$followed->id)
        ->and($ids)->not->toContain('post_'.$notFollowed->id);

    $this->actingAs($this->b, 'sanctum')->getJson('/api/activities?feed[]=x')->assertOk();
});

test('club feed shows the club posts, activities and polls to members, whatever the friends privacy', function () {
    $club = clubWithMember(false, $this->b);
    $club->members()->attach($this->a->id, ['role' => 'member']);

    $friendsPost = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'friends', 'feed_type' => (string) $club->id]);
    $poll = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'poll', 'privacy' => 'public', 'feed_type' => (string) $club->id]);
    $activity = Activity::factory()->create(['user_id' => $this->a->id, 'privacy' => 'followers', 'feed_type' => (string) $club->id]);
    $privatePost = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'private', 'feed_type' => (string) $club->id]);
    $otherClub = clubWithMember(true, $this->a);
    $elsewhere = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => (string) $otherClub->id]);
    $timelinePost = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => 'timeline']);

    $ids = feedIds($this, $this->b, 'club_'.$club->id);

    expect($ids)->toContain('post_'.$friendsPost->id, 'poll_'.$poll->id, 'activity_'.$activity->id)
        ->and($ids)->not->toContain('post_'.$privatePost->id)
        ->and($ids)->not->toContain('post_'.$elsewhere->id)
        ->and($ids)->not->toContain('post_'.$timelinePost->id);

    // O autor vê o próprio conteúdo privado do clube.
    expect(feedIds($this, $this->a, 'club_'.$club->id))->toContain('post_'.$privatePost->id);
});

test('a non member of a private club gets an empty club feed and cannot see its posts elsewhere', function () {
    $club = clubWithMember(false, $this->a);
    $this->b->following()->attach($this->a->id);

    $post = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => (string) $club->id]);
    $activity = Activity::factory()->create(['user_id' => $this->a->id, 'privacy' => 'public', 'feed_type' => (string) $club->id]);

    $response = $this->actingAs($this->b, 'sanctum')->getJson('/api/activities?feed=club_'.$club->id);
    $response->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);

    foreach (['timeline', 'network', 'foo'] as $feed) {
        $ids = feedIds($this, $this->b, $feed);
        expect($ids)->not->toContain('post_'.$post->id)->and($ids)->not->toContain('activity_'.$activity->id);
    }

    // Já o membro continua vendo no feed do próprio clube e na timeline.
    $member = User::factory()->create();
    $club->members()->attach($member->id, ['role' => 'member']);
    $member->following()->attach($this->a->id);
    expect(feedIds($this, $member, 'club_'.$club->id))->toContain('post_'.$post->id, 'activity_'.$activity->id)
        ->and(feedIds($this, $member, 'timeline'))->toContain('post_'.$post->id);
});

test('a non member of a public club only sees public items, plus followers items of authors they follow', function () {
    $club = clubWithMember(true, $this->a);

    $public = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => (string) $club->id]);
    $friends = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'friends', 'feed_type' => (string) $club->id]);

    $ids = feedIds($this, $this->b, 'club_'.$club->id);
    expect($ids)->toContain('post_'.$public->id)->and($ids)->not->toContain('post_'.$friends->id);

    $this->b->following()->attach($this->a->id);
    expect(feedIds($this, $this->b, 'club_'.$club->id))->toContain('post_'.$public->id, 'post_'.$friends->id);
});

test('club feed hides blocked, blocking and banned authors', function () {
    $club = clubWithMember(true, $this->b);
    $blocked = User::factory()->create();
    $blocker = User::factory()->create();
    $banned = User::factory()->create();
    $banned->suspend();
    foreach ([$blocked, $blocker, $banned] as $user) {
        $club->members()->attach($user->id, ['role' => 'member']);
    }
    $this->b->blockedUsers()->attach($blocked->id);
    $blocker->blockedUsers()->attach($this->b->id);

    $hidden = collect([$blocked, $blocker, $banned])->map(fn ($user) => [
        'post_'.Post::factory()->create(['user_id' => $user->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => (string) $club->id])->id,
        'activity_'.Activity::factory()->create(['user_id' => $user->id, 'privacy' => 'public', 'feed_type' => (string) $club->id])->id,
    ])->flatten()->all();
    $visible = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => (string) $club->id]);

    $ids = feedIds($this, $this->b, 'club_'.$club->id);

    expect($ids)->toContain('post_'.$visible->id)
        ->and(array_intersect($ids, $hidden))->toBe([]);
});

test('posts and polls expose feedType, with the club id for club posts', function () {
    $club = clubWithMember(true, $this->b);
    $this->b->following()->attach($this->a->id);

    $community = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => 'community']);
    $communityPoll = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'poll', 'privacy' => 'public', 'feed_type' => 'community']);
    $timeline = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => 'timeline']);
    $clubPost = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => (string) $club->id]);
    $clubPoll = Post::factory()->create(['user_id' => $this->a->id, 'type' => 'poll', 'privacy' => 'public', 'feed_type' => (string) $club->id]);

    $community_items = collect($this->actingAs($this->b, 'sanctum')->getJson('/api/activities?feed=community')->json('data'))->keyBy('id');
    expect($community_items['post_'.$community->id]['feedType'])->toBe('community')
        ->and($community_items['poll_'.$communityPoll->id]['feedType'])->toBe('community');

    $timeline_items = collect($this->actingAs($this->b, 'sanctum')->getJson('/api/activities?feed=timeline')->json('data'))->keyBy('id');
    expect($timeline_items['post_'.$timeline->id]['feedType'])->toBe('timeline');

    $club_items = collect($this->actingAs($this->b, 'sanctum')->getJson('/api/activities?feed=club_'.$club->id)->json('data'))->keyBy('id');
    expect($club_items['post_'.$clubPost->id]['feedType'])->toBe((string) $club->id)
        ->and($club_items['poll_'.$clubPoll->id]['feedType'])->toBe((string) $club->id);
});

test('per_page is capped by the configured maximum and paginates', function () {
    $max = (int) config('pagination.feed.max');
    Post::factory()->count($max + 3)->create(['user_id' => $this->a->id, 'type' => 'post', 'privacy' => 'public', 'feed_type' => 'community']);

    $response = $this->actingAs($this->b, 'sanctum')->getJson('/api/activities?feed=community&per_page=1000');

    $response->assertOk()->assertJsonPath('meta.per_page', $max)->assertJsonPath('meta.has_more_pages', true);
    expect($response->json('data'))->toHaveCount($max);
});
