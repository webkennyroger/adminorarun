<?php

use App\Models\Club;
use App\Models\User;

test('index lists clubs without the missing deleted_at column error', function () {
    $user = User::factory()->create();
    Club::factory()->count(3)->create();

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/clubs');

    $response->assertStatus(200);
    expect($response->json('data'))->toHaveCount(3);
});

test('user can join a club', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();

    $response = $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join");

    $response->assertStatus(200)->assertJsonPath('is_following', true);
    expect($club->isMember($user->id))->toBeTrue();
    expect($club->refresh()->members_count)->toBe(1);
});

test('joining twice returns an error instead of duplicating membership', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    $club->members()->attach($user->id, ['role' => 'member']);

    $response = $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join");

    $response->assertStatus(400);
});

test('user can leave a club', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['members_count' => 1]);
    $club->members()->attach($user->id, ['role' => 'member']);

    $response = $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/leave");

    $response->assertStatus(200)->assertJsonPath('is_following', false);
    expect($club->isMember($user->id))->toBeFalse();
});

test('the creator cannot leave their own club', function () {
    $creator = User::factory()->create();
    $club = Club::factory()->create(['creator_id' => $creator->id]);
    $club->members()->attach($creator->id, ['role' => 'creator']);

    $response = $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/leave");

    $response->assertStatus(400);
    expect($club->isMember($creator->id))->toBeTrue();
});

test('index lists public clubs to everyone and hides private clubs from non-members', function () {
    $viewer = User::factory()->create();
    $public = Club::factory()->create();
    $private = Club::factory()->create(['is_public' => false]);

    $response = $this->actingAs($viewer, 'sanctum')->getJson('/api/clubs')->assertOk();

    expect(collect($response->json('data'))->pluck('id')->all())->toBe([$public->id])
        ->and($private->exists)->toBeTrue();
});

test('index shows a private club to its members, its creator and admins', function () {
    $private = Club::factory()->create(['is_public' => false]);
    $member = User::factory()->create();
    $private->members()->attach($member->id, ['role' => 'member']);
    $creator = User::factory()->create();
    $ownClub = Club::factory()->create(['is_public' => false, 'creator_id' => $creator->id]);
    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    $ids = fn (User $u) => collect($this->actingAs($u, 'sanctum')->getJson('/api/clubs')->assertOk()->json('data'))->pluck('id')->all();

    expect($ids($member))->toBe([$private->id])
        ->and($ids($creator))->toBe([$ownClub->id])
        ->and($ids($admin))->toContain($private->id, $ownClub->id);
});

test('search and categories do not leak private clubs to non-members', function () {
    $viewer = User::factory()->create();
    Club::factory()->create(['name' => 'Secreto Run Club', 'category' => 'secret', 'is_public' => false]);

    $search = $this->actingAs($viewer, 'sanctum')->getJson('/api/clubs?search=Secreto')->assertOk();
    $categories = $this->actingAs($viewer, 'sanctum')->getJson('/api/clubs/categories')->assertOk();

    expect($search->json('data'))->toBe([])
        ->and($categories->json())->not->toContain('secret');
});

test('private club details and members are forbidden to non-members and open to members', function () {
    $club = Club::factory()->create(['is_public' => false]);
    $outsider = User::factory()->create();
    $member = User::factory()->create();
    $club->members()->attach($member->id, ['role' => 'member']);

    $this->actingAs($outsider, 'sanctum')->getJson("/api/clubs/{$club->id}")->assertForbidden();
    $this->actingAs($outsider, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertForbidden();
    $this->actingAs($member, 'sanctum')->getJson("/api/clubs/{$club->id}")->assertOk();
    $this->actingAs($member, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertOk();
});

test('public club details stay open to non-members', function () {
    $club = Club::factory()->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson("/api/clubs/{$club->id}")->assertOk();
});
