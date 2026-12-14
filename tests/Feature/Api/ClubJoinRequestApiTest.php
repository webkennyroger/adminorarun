<?php

use App\Models\Club;
use App\Models\ClubJoinRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function privateClubWithStaff(): array
{
    $creator = User::factory()->create();
    $club = Club::factory()->create(['is_public' => false, 'creator_id' => $creator->id, 'members_count' => 2]);
    $club->members()->attach($creator->id, ['role' => 'creator']);
    $clubAdmin = User::factory()->create();
    $club->members()->attach($clubAdmin->id, ['role' => 'admin']);

    return [$club, $creator, $clubAdmin];
}

function pendingRequest(Club $club, ?User $user = null): ClubJoinRequest
{
    return ClubJoinRequest::factory()->create(['club_id' => $club->id, 'user_id' => ($user ?? User::factory()->create())->id]);
}

// --- Join ---

test('joining a public club still enters directly and reports the joined status', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertOk()
        ->assertJsonPath('is_following', true)
        ->assertJsonPath('status', 'joined');

    expect($club->isMember($user->id))->toBeTrue()
        ->and($club->refresh()->members_count)->toBe(1)
        ->and(ClubJoinRequest::count())->toBe(0);
});

test('joining a private club creates a pending request and does not add the member', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertOk()
        ->assertExactJson(['message' => 'Solicitação enviada', 'is_following' => false, 'status' => 'pending']);

    expect($club->isMember($user->id))->toBeFalse()
        ->and($club->refresh()->members_count)->toBe(2)
        ->and(ClubJoinRequest::where(['club_id' => $club->id, 'user_id' => $user->id, 'status' => 'pending'])->count())->toBe(1);
});

test('requesting again while pending is idempotent', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")->assertOk();
    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertOk()->assertJsonPath('status', 'pending');

    expect(ClubJoinRequest::count())->toBe(1);
});

test('a member of a private club still gets 400 when joining', function () {
    [$club, $creator] = privateClubWithStaff();

    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join")->assertStatus(400);
    expect(ClubJoinRequest::count())->toBe(0);
});

test('a rejected request blocks a new one for seven days and then reopens the same row', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();
    $rejected = ClubJoinRequest::factory()->rejected(now()->subDays(3))->create(['club_id' => $club->id, 'user_id' => $user->id]);

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertStatus(422)
        ->assertJsonPath('message', 'Aguarde alguns dias para solicitar de novo.');
    expect($rejected->refresh()->status)->toBe('rejected');

    $this->travel(5)->days();

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertOk()->assertJsonPath('status', 'pending');

    $rejected->refresh();
    expect(ClubJoinRequest::count())->toBe(1)
        ->and($rejected->status)->toBe('pending')
        ->and($rejected->decided_at)->toBeNull()
        ->and($rejected->decided_by)->toBeNull();
});

test('a former member who left a private club can ask to come back', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();
    ClubJoinRequest::factory()->create(['club_id' => $club->id, 'user_id' => $user->id, 'status' => 'approved', 'decided_at' => now()->subMonth()]);

    $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertOk()->assertJsonPath('status', 'pending');

    expect(ClubJoinRequest::count())->toBe(1);
});

test('the system admin joins a private club directly', function () {
    [$club] = privateClubWithStaff();
    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    $this->actingAs($admin, 'sanctum')->postJson("/api/clubs/{$club->id}/join")
        ->assertOk()->assertJsonPath('status', 'joined')->assertJsonPath('is_following', true);

    expect($club->isMember($admin->id))->toBeTrue()
        ->and($club->refresh()->members_count)->toBe(3)
        ->and(ClubJoinRequest::count())->toBe(0);
});

test('a banned account cannot request to join', function () {
    [$club] = privateClubWithStaff();
    $banned = User::factory()->create();
    $banned->suspend();

    $this->actingAs($banned, 'sanctum')->postJson("/api/clubs/{$club->id}/join")->assertForbidden();
    expect(ClubJoinRequest::count())->toBe(0);
});

test('requests need authentication', function () {
    $club = Club::factory()->create(['is_public' => false]);

    $this->postJson("/api/clubs/{$club->id}/join")->assertUnauthorized();
    $this->getJson("/api/clubs/{$club->id}/join-requests")->assertUnauthorized();
});

// --- Cancel ---

test('the user cancels their own pending request', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();
    pendingRequest($club, $user);

    $this->actingAs($user, 'sanctum')->deleteJson("/api/clubs/{$club->id}/join-request")->assertOk();

    expect(ClubJoinRequest::count())->toBe(0);
});

test('cancelling without a pending request is a 404 and never touches decided or other people requests', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();
    $other = pendingRequest($club);

    $this->actingAs($user, 'sanctum')->deleteJson("/api/clubs/{$club->id}/join-request")->assertNotFound();

    ClubJoinRequest::factory()->rejected()->create(['club_id' => $club->id, 'user_id' => $user->id]);
    $this->actingAs($user, 'sanctum')->deleteJson("/api/clubs/{$club->id}/join-request")->assertNotFound();

    expect(ClubJoinRequest::count())->toBe(2)->and($other->fresh())->not->toBeNull();
});

// --- Listing ---

test('creator and club admin list only pending requests, oldest first', function (string $who) {
    [$club, $creator, $clubAdmin] = privateClubWithStaff();
    $second = pendingRequest($club, User::factory()->create(['name' => 'Segunda']));
    $second->forceFill(['created_at' => now()->subHour()])->save();
    $first = pendingRequest($club, User::factory()->create(['name' => 'Primeira']));
    $first->forceFill(['created_at' => now()->subDay()])->save();
    ClubJoinRequest::factory()->rejected()->create(['club_id' => $club->id]);
    ClubJoinRequest::factory()->create(['club_id' => $club->id, 'status' => 'approved']);
    pendingRequest(Club::factory()->create(['is_public' => false]));

    $response = $this->actingAs($who === 'creator' ? $creator : $clubAdmin, 'sanctum')
        ->getJson("/api/clubs/{$club->id}/join-requests")->assertOk();

    expect(collect($response->json('data'))->pluck('name')->all())->toBe(['Primeira', 'Segunda'])
        ->and($response->json('data.0'))->toHaveKeys(['id', 'user_id', 'name', 'image_url', 'created_at'])
        ->and($response->json('data.0.id'))->toBe($first->id)
        ->and($response->json('data.0.user_id'))->toBe($first->user_id);
})->with(['creator', 'club admin']);

test('the system admin lists the requests of any club', function () {
    [$club] = privateClubWithStaff();
    pendingRequest($club);
    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    $this->actingAs($admin, 'sanctum')->getJson("/api/clubs/{$club->id}/join-requests")
        ->assertOk()->assertJsonCount(1, 'data');
});

test('a regular member and a stranger cannot list, approve or reject', function () {
    [$club] = privateClubWithStaff();
    $member = User::factory()->create();
    $club->members()->attach($member->id, ['role' => 'member']);
    $stranger = User::factory()->create();
    $joinRequest = pendingRequest($club);

    foreach ([$member, $stranger] as $user) {
        $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}/join-requests")->assertForbidden();
        $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$joinRequest->id}/approve")->assertForbidden();
        $this->actingAs($user, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$joinRequest->id}/reject")->assertForbidden();
    }

    expect($joinRequest->fresh()->status)->toBe('pending');
});

test('requests from banned accounts are left out of the list and the count', function () {
    [$club, $creator] = privateClubWithStaff();
    $banned = User::factory()->create();
    $banned->suspend();
    pendingRequest($club, $banned);
    pendingRequest($club);

    $this->actingAs($creator, 'sanctum')->getJson("/api/clubs/{$club->id}/join-requests")->assertJsonCount(1, 'data');
    $this->actingAs($creator, 'sanctum')->getJson("/api/clubs/{$club->id}")->assertJsonPath('pending_requests_count', 1);
});

test('the list returns at most 100 requests', function () {
    [$club, $creator] = privateClubWithStaff();
    ClubJoinRequest::factory()->count(102)->create(['club_id' => $club->id]);

    $this->actingAs($creator, 'sanctum')->getJson("/api/clubs/{$club->id}/join-requests")->assertJsonCount(100, 'data');
});

// --- Approve / reject ---

test('creator and club admin approve a request and the member count stays consistent', function (string $who) {
    [$club, $creator, $clubAdmin] = privateClubWithStaff();
    $applicant = User::factory()->create();
    $joinRequest = pendingRequest($club, $applicant);
    $decider = $who === 'creator' ? $creator : $clubAdmin;

    $this->actingAs($decider, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$joinRequest->id}/approve")
        ->assertOk()->assertJsonPath('status', 'approved')->assertJsonStructure(['message', 'status']);

    $joinRequest->refresh();
    expect($joinRequest->status)->toBe('approved')
        ->and($joinRequest->decided_by)->toBe($decider->id)
        ->and($joinRequest->decided_at)->not->toBeNull()
        ->and($club->getMemberRole($applicant->id))->toBe('member')
        ->and($club->refresh()->members_count)->toBe(3);

    $this->actingAs($applicant, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertOk();
})->with(['creator', 'club admin']);

test('approving never duplicates a user who is already a member', function () {
    [$club, $creator] = privateClubWithStaff();
    $applicant = User::factory()->create();
    $club->members()->attach($applicant->id, ['role' => 'member']);
    $joinRequest = pendingRequest($club, $applicant);

    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$joinRequest->id}/approve")->assertOk();

    expect(DB::table('club_user')->where(['club_id' => $club->id, 'user_id' => $applicant->id])->count())->toBe(1)
        ->and($club->refresh()->members_count)->toBe(2);
});

test('creator and club admin reject a request without adding the member', function (string $who) {
    [$club, $creator, $clubAdmin] = privateClubWithStaff();
    $applicant = User::factory()->create();
    $joinRequest = pendingRequest($club, $applicant);
    $decider = $who === 'creator' ? $creator : $clubAdmin;

    $this->actingAs($decider, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$joinRequest->id}/reject")
        ->assertOk()->assertJsonPath('status', 'rejected');

    $joinRequest->refresh();
    expect($joinRequest->status)->toBe('rejected')
        ->and($joinRequest->decided_by)->toBe($decider->id)
        ->and($joinRequest->decided_at)->not->toBeNull()
        ->and($club->isMember($applicant->id))->toBeFalse()
        ->and($club->refresh()->members_count)->toBe(2);
})->with(['creator', 'club admin']);

test('the system admin can decide a request', function () {
    [$club] = privateClubWithStaff();
    $joinRequest = pendingRequest($club);
    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    $this->actingAs($admin, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$joinRequest->id}/approve")->assertOk();

    expect($joinRequest->fresh()->decided_by)->toBe($admin->id);
});

test('a request of another club is a 404 and a decided request is a 422', function () {
    [$club, $creator] = privateClubWithStaff();
    [$otherClub] = privateClubWithStaff();
    $foreign = pendingRequest($otherClub);

    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$foreign->id}/approve")->assertNotFound();
    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/999999/reject")->assertNotFound();
    expect($foreign->fresh()->status)->toBe('pending');

    $mine = pendingRequest($club);
    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$mine->id}/reject")->assertOk();
    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$mine->id}/approve")->assertStatus(422);
    $this->actingAs($creator, 'sanctum')->postJson("/api/clubs/{$club->id}/join-requests/{$mine->id}/reject")->assertStatus(422);

    expect($mine->fresh()->status)->toBe('rejected')->and($club->refresh()->members_count)->toBe(2);
});

// --- Club payloads ---

test('show reports the join request status of the viewer and the pending count to staff only', function () {
    [$club, $creator, $clubAdmin] = privateClubWithStaff();
    $applicant = User::factory()->create();
    pendingRequest($club, $applicant);
    pendingRequest($club);
    $member = User::factory()->create();
    $club->members()->attach($member->id, ['role' => 'member']);

    $this->actingAs($creator, 'sanctum')->getJson("/api/clubs/{$club->id}")
        ->assertOk()->assertJsonPath('join_request_status', null)->assertJsonPath('pending_requests_count', 2)
        ->assertJsonPath('is_following', true)->assertJsonPath('name', $club->name);
    $this->actingAs($clubAdmin, 'sanctum')->getJson("/api/clubs/{$club->id}")->assertJsonPath('pending_requests_count', 2);
    $this->actingAs($member, 'sanctum')->getJson("/api/clubs/{$club->id}")
        ->assertJsonPath('pending_requests_count', 0)->assertJsonPath('join_request_status', null);
});

test('show of a public club reports the pending status to the applicant', function () {
    $club = Club::factory()->create(['is_public' => true]);
    $applicant = User::factory()->create();
    pendingRequest($club, $applicant);

    $this->actingAs($applicant, 'sanctum')->getJson("/api/clubs/{$club->id}")
        ->assertOk()->assertJsonPath('join_request_status', 'pending')->assertJsonPath('pending_requests_count', 0);
});

test('the club list carries the join request status without extra queries per club', function () {
    $user = User::factory()->create();
    $withRequest = Club::factory()->create(['is_public' => true]);
    $without = Club::factory()->create(['is_public' => true]);
    pendingRequest($withRequest, $user);
    pendingRequest($without);

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/clubs')->assertOk();
    $byId = collect($response->json('data'))->keyBy('id');

    expect($byId[$withRequest->id]['join_request_status'])->toBe('pending')
        ->and($byId[$without->id]['join_request_status'])->toBeNull();

    Club::factory()->count(5)->create(['is_public' => true]);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->actingAs($user, 'sanctum')->getJson('/api/clubs')->assertOk();
    $joinRequestQueries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'club_join_requests'))->count();
    DB::disableQueryLog();

    expect($joinRequestQueries)->toBe(1);
});

test('my clubs carries a null join request status', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create();
    $club->members()->attach($user->id, ['role' => 'member']);

    $this->actingAs($user, 'sanctum')->getJson('/api/clubs/my')
        ->assertOk()->assertJsonPath('0.join_request_status', null);
});

// --- Privacy and cascade ---

test('a pending applicant still cannot see members or events of a private club', function () {
    [$club] = privateClubWithStaff();
    $applicant = User::factory()->create();
    pendingRequest($club, $applicant);

    $this->actingAs($applicant, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertForbidden();
    $this->actingAs($applicant, 'sanctum')->getJson("/api/clubs/{$club->id}/events")->assertForbidden();
    $this->actingAs($applicant, 'sanctum')->getJson("/api/clubs/{$club->id}")
        ->assertOk()->assertJsonPath('restricted', true)->assertJsonPath('join_request_status', 'pending')
        ->assertJsonMissingPath('description');
});

test('deleting the club or the user removes their requests', function () {
    [$club] = privateClubWithStaff();
    $user = User::factory()->create();
    pendingRequest($club, $user);

    $user->delete();
    expect(ClubJoinRequest::count())->toBe(0);

    pendingRequest($club);
    $club->forceDelete();
    expect(ClubJoinRequest::count())->toBe(0);
});
