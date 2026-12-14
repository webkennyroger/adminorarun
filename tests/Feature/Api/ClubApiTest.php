<?php

use App\Models\Club;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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

test('index lists private clubs to non-members with minimal data only', function () {
    $viewer = User::factory()->create();
    $public = Club::factory()->create(['created_at' => now()->subDay()]);
    $private = Club::factory()->create([
        'is_public' => false,
        'name' => 'Clube Fechado',
        'category' => 'trail',
        'description' => 'descricao reservada',
        'city' => 'Cidade Reservada',
        'creator_name' => 'Dono Reservado',
        'members_count' => 7,
    ]);

    $response = $this->actingAs($viewer, 'sanctum')->getJson('/api/clubs')->assertOk();

    $items = collect($response->json('data'))->keyBy('id');
    expect($items->keys()->all())->toContain($public->id, $private->id)
        ->and($items[$private->id])->toBe([
            'id' => $private->id,
            'name' => 'Clube Fechado',
            'image' => $private->image,
            'avatar' => $private->avatar,
            'category' => 'trail',
            'members_count' => 7,
            'is_public' => false,
            'is_member' => false,
            'is_following' => false,
            'join_request_status' => null,
            'restricted' => true,
        ])
        ->and($items[$public->id])->toHaveKey('description')->not->toHaveKey('restricted')
        ->and($items[$public->id]['is_member'])->toBeFalse();
    expect($response->getContent())->not->toContain('descricao reservada')->not->toContain('Cidade Reservada')->not->toContain('Dono Reservado');
});

test('index shows the full private club to its members, its creator and admins', function () {
    $private = Club::factory()->create(['is_public' => false, 'description' => 'so para membros']);
    $member = User::factory()->create();
    $private->members()->attach($member->id, ['role' => 'member']);
    $creator = User::factory()->create();
    $ownClub = Club::factory()->create(['is_public' => false, 'creator_id' => $creator->id]);
    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    $item = fn (User $u, Club $club) => collect($this->actingAs($u, 'sanctum')->getJson('/api/clubs')->assertOk()->json('data'))->firstWhere('id', $club->id);

    expect($item($member, $private))->toHaveKey('description')->not->toHaveKey('restricted')
        ->and($item($member, $private)['is_following'])->toBeTrue()
        ->and($item($member, $ownClub)['restricted'])->toBeTrue()
        ->and($item($creator, $ownClub))->toHaveKey('description')->not->toHaveKey('restricted')
        ->and($item($admin, $private))->toHaveKey('description')->not->toHaveKey('restricted')
        ->and($item($admin, $ownClub))->toHaveKey('creator_name');
});

test('the club list does not query per club', function () {
    $viewer = User::factory()->create();
    $count = function () use ($viewer) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($viewer->fresh(), 'sanctum')->getJson('/api/clubs')->assertOk();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    };

    Club::factory()->count(2)->create(['is_public' => false]);
    Club::factory()->count(2)->create();
    $few = $count();
    Club::factory()->count(6)->create(['is_public' => false]);
    Club::factory()->count(6)->create();

    expect($count())->toBe($few);
});

test('search matches a private club of a non-member by name and category but not by description or location', function () {
    $viewer = User::factory()->create();
    $private = Club::factory()->create([
        'name' => 'Secreto Run Club',
        'category' => 'sigilo',
        'description' => 'palavra-escondida',
        'city' => 'Cidadela',
        'state' => 'ZZ',
        'is_public' => false,
    ]);
    $ids = fn (string $query) => collect($this->actingAs($viewer, 'sanctum')->getJson("/api/clubs?{$query}")->assertOk()->json('data'))->pluck('id')->all();

    expect($ids('search=Secreto'))->toBe([$private->id])
        ->and($ids('q=Secreto'))->toBe([$private->id])
        ->and($ids('search=sigilo'))->toBe([$private->id])
        ->and($ids('category=sigilo'))->toBe([$private->id])
        ->and($ids('search=palavra-escondida'))->toBe([])
        ->and($ids('city=Cidadela'))->toBe([])
        ->and($ids('state=ZZ'))->toBe([]);
});

test('search by description still works for members and for public clubs', function () {
    $member = User::factory()->create();
    $private = Club::factory()->create(['is_public' => false, 'description' => 'palavra-escondida']);
    $private->members()->attach($member->id, ['role' => 'member']);
    $public = Club::factory()->create(['description' => 'palavra-escondida publica']);

    $ids = collect($this->actingAs($member, 'sanctum')->getJson('/api/clubs?search=palavra-escondida')->assertOk()->json('data'))->pluck('id')->all();

    expect($ids)->toContain($private->id, $public->id);
});

test('categories include the categories of private clubs', function () {
    Club::factory()->create(['category' => 'sigilo', 'is_public' => false]);

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/clubs/categories')
        ->assertOk()->assertJsonFragment(['sigilo']);
});

test('private club details are minimal for non-members, full for members, and members and events stay forbidden', function () {
    $club = Club::factory()->create(['is_public' => false, 'description' => 'so para membros', 'members_count' => 4]);
    $outsider = User::factory()->create();
    $member = User::factory()->create();
    $club->members()->attach($member->id, ['role' => 'member']);

    $this->actingAs($outsider, 'sanctum')->getJson("/api/clubs/{$club->id}")
        ->assertOk()
        ->assertExactJson([
            'id' => $club->id,
            'name' => $club->name,
            'image' => $club->image,
            'avatar' => $club->avatar,
            'category' => $club->category,
            'members_count' => 4,
            'is_public' => false,
            'is_member' => false,
            'is_following' => false,
            'join_request_status' => null,
            'restricted' => true,
            'pending_requests_count' => 0,
        ]);
    $this->actingAs($outsider, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertForbidden();
    $this->actingAs($outsider, 'sanctum')->getJson("/api/clubs/{$club->id}/events")->assertForbidden();
    $this->actingAs($member, 'sanctum')->getJson("/api/clubs/{$club->id}")
        ->assertOk()->assertJsonPath('description', 'so para membros')->assertJsonMissingPath('restricted');
    $this->actingAs($member, 'sanctum')->getJson("/api/clubs/{$club->id}/members")->assertOk();
});

test('a club created as private stays private, with a boolean or a text flag', function (mixed $flag) {
    $payload = ['name' => 'Fechado', 'city' => 'SP', 'state' => 'SP', 'category' => 'running', 'is_public' => $flag];

    $response = $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/clubs', $payload)->assertCreated();

    expect($response->json('is_public'))->toBeFalse()
        ->and(Club::find($response->json('id'))->is_public)->toBeFalse();
})->with([false, 'false', 0, '0']);

test('a club can be switched to private and back by its creator', function () {
    $creator = User::factory()->create();
    $club = Club::factory()->create(['creator_id' => $creator->id]);
    $club->members()->attach($creator->id, ['role' => 'creator']);

    $this->actingAs($creator, 'sanctum')->putJson("/api/clubs/{$club->id}", ['is_public' => 'false'])->assertOk();
    expect($club->fresh()->is_public)->toBeFalse();

    $this->actingAs($creator, 'sanctum')->putJson("/api/clubs/{$club->id}", ['is_public' => true])->assertOk();
    expect($club->fresh()->is_public)->toBeTrue();
});

test('public club details stay open to non-members', function () {
    $club = Club::factory()->create();

    $this->actingAs(User::factory()->create(), 'sanctum')->getJson("/api/clubs/{$club->id}")->assertOk();
});

test('club cover and avatar saved as storage paths are returned as absolute urls', function () {
    $user = User::factory()->create();
    $club = Club::factory()->create(['image' => 'clubs/capa.jpg', 'avatar' => 'clubs/logo.jpg']);

    $detail = $this->actingAs($user, 'sanctum')->getJson("/api/clubs/{$club->id}")->assertOk();
    expect($detail->json('image'))->toBe(asset('storage/clubs/capa.jpg'));
    expect($detail->json('avatar'))->toBe(asset('storage/clubs/logo.jpg'));

    $list = $this->actingAs($user, 'sanctum')->getJson('/api/clubs')->assertOk();
    expect($list->json('data.0.image'))->toStartWith('http');
    // o atributo no banco continua sendo o caminho (o painel usa Storage::url)
    expect($club->fresh()->image)->toBe('clubs/capa.jpg');
});

test('club default asset paths and urls are left untouched', function () {
    expect(Club::publicMediaUrl('assets/images/defaults/club_cover.png'))->toBe('assets/images/defaults/club_cover.png')
        ->and(Club::publicMediaUrl('https://cdn.example.com/x.jpg'))->toBe('https://cdn.example.com/x.jpg')
        ->and(Club::publicMediaUrl(null))->toBeNull();
});
