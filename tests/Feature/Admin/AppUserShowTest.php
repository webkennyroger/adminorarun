<?php

use App\Livewire\Users\UserShow;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithSupabase;

uses(InteractsWithSupabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['name' => 'Admin Teste']);
});

function accountStatus(string $userId): ?string
{
    return DB::connection('supabase')->table('private.account_flags')->where('user_id', $userId)->value('status');
}

function bannedUntil(string $userId): mixed
{
    return DB::connection('supabase')->table('auth.users')->where('id', $userId)->value('banned_until');
}

test('the page shows profile, auth e-mail, status, counts and the latest reports against the user', function () {
    $id = $this->createAppUser('perfil@example.com', ['name' => 'Perfil', 'last_name' => 'Completo', 'nickname' => 'perfil.completo']);
    $follower = $this->createAppUser('seguidor@example.com', ['name' => 'Seguidor']);
    $db = DB::connection('supabase');
    $db->table('activities')->insert([['user_id' => $id, 'sport_type' => 'run'], ['user_id' => $id, 'sport_type' => 'walk']]);
    $db->table('posts')->insert(['user_id' => $id, 'content' => 'Oi']);
    $db->table('followers')->insert(['follower_id' => $follower, 'following_id' => $id]);
    $this->createReportAgainst($id, $follower, 'Linguagem ofensiva');

    $component = Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->assertOk()
        ->assertSee('Perfil Completo')
        ->assertSee('perfil.completo')
        ->assertSee('perfil@example.com')
        ->assertSee('Ativa')
        ->assertSee('Linguagem ofensiva')
        ->assertSee('Seguidor');

    $stats = $component->viewData('stats');
    expect($stats)->toBe(['activities' => 2, 'posts' => 1, 'followers' => 1, 'following' => 0]);
});

test('an unknown or malformed user id is a 404', function (string $id) {
    $this->actingAs($this->admin)->get(route('admin.users.show', $id))->assertNotFound();
})->with(['unknown uuid' => '00000000-0000-4000-8000-00000000dead', 'not a uuid' => 'abc', 'sql' => "1' or '1'='1"]);

test('an administrator can suspend an account with a reason, which is audited', function () {
    $id = $this->createAppUser('suspender@example.com', ['name' => 'Suspender']);

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->call('startAction', 'suspend')
        ->set('reason', 'Assédio a outros corredores')
        ->call('confirmAction')
        ->assertHasNoErrors()
        ->assertSet('pendingAction', null)
        ->assertSee('Conta suspensa.')
        ->assertSee('Suspensa');

    expect(accountStatus($id))->toBe('banned')
        ->and(bannedUntil($id))->not->toBeNull();

    $log = AdminAuditLog::sole();
    expect($log->action)->toBe('user.suspend')
        ->and($log->target_type)->toBe('user')
        ->and($log->target_id)->toBe($id)
        ->and($log->admin_id)->toBe($this->admin->id)
        ->and($log->details)->toMatchArray(['reason' => 'Assédio a outros corredores', 'from' => 'active', 'to' => 'banned']);
});

test('an administrator can reactivate a suspended account, which is audited', function () {
    $id = $this->createAppUser('reativar@example.com', ['status' => 'banned']);

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->call('startAction', 'reactivate')
        ->set('reason', 'Recurso aceito')
        ->call('confirmAction')
        ->assertHasNoErrors()
        ->assertSee('Conta reativada.');

    expect(accountStatus($id))->toBe('active')
        ->and(bannedUntil($id))->toBeNull();

    $log = AdminAuditLog::sole();
    expect($log->action)->toBe('user.reactivate')
        ->and($log->details)->toMatchArray(['reason' => 'Recurso aceito', 'from' => 'banned', 'to' => 'active']);
});

test('an inactive account can be reactivated too', function () {
    $id = $this->createAppUser('inativo@example.com', ['status' => 'inactive']);

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->call('startAction', 'reactivate')
        ->set('reason', 'Voltou')
        ->call('confirmAction')
        ->assertHasNoErrors();

    expect(accountStatus($id))->toBe('active');
});

test('the reason is required and bounded', function (string $reason) {
    $id = $this->createAppUser('motivo@example.com');

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->call('startAction', 'suspend')
        ->set('reason', $reason)
        ->call('confirmAction')
        ->assertHasErrors(['reason']);

    expect(accountStatus($id))->toBe('active')
        ->and(AdminAuditLog::count())->toBe(0);
})->with(['empty' => '', 'blank' => '   ', 'too short' => 'ab', 'too long' => str_repeat('x', 501)]);

test('a suspended account cannot be suspended again and an active one cannot be reactivated', function () {
    $banned = $this->createAppUser('ja-suspenso@example.com', ['status' => 'banned']);
    $active = $this->createAppUser('ja-ativo@example.com');

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $banned])
        ->call('startAction', 'suspend')
        ->set('reason', 'Repetido')
        ->call('confirmAction')
        ->assertHasErrors(['reason']);

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $active])
        ->call('startAction', 'reactivate')
        ->set('reason', 'Repetido')
        ->call('confirmAction')
        ->assertHasErrors(['reason']);

    expect(AdminAuditLog::count())->toBe(0);
});

test('an invalid action is rejected', function () {
    $id = $this->createAppUser('acao@example.com');

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->call('startAction', 'delete')
        ->assertSet('pendingAction', null);

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->set('reason', 'Qualquer motivo')
        ->call('confirmAction')
        ->assertStatus(422);

    expect(accountStatus($id))->toBe('active');
});

test('an account without a state record is not changed behind the scenes', function () {
    $id = $this->createAppUser('sem-registro@example.com');
    DB::connection('supabase')->table('private.account_flags')->where('user_id', $id)->delete();

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->assertSee('Sem registro')
        ->assertDontSee('Suspender conta');

    expect(DB::connection('supabase')->table('private.account_flags')->where('user_id', $id)->exists())->toBeFalse();
});

test('cancelling closes the dialog without changing anything', function () {
    $id = $this->createAppUser('cancelar@example.com');

    Livewire::actingAs($this->admin)->test(UserShow::class, ['user' => $id])
        ->call('startAction', 'suspend')
        ->assertSet('pendingAction', 'suspend')
        ->call('cancelAction')
        ->assertSet('pendingAction', null);

    expect(accountStatus($id))->toBe('active');
});
