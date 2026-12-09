<?php

use App\Livewire\Clubs\ClubIndex;
use App\Models\AdminAuditLog;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

function newClub(string $creator, array $overrides = []): int
{
    return (int) DB::connection('supabase')->table('clubs')->insertGetId($overrides + [
        'name' => 'Clube de Teste',
        'description' => 'Descrição do clube',
        'city' => 'Cuiabá',
        'state' => 'MT',
        'category' => 'Corrida',
        'is_public' => true,
        'creator_id' => $creator,
    ]);
}

it('só deixa o administrador abrir a tela', function () {
    $this->actingAs($this->adminUser())->get(route('admin.clubs.index'))->assertOk();
    $this->actingAs($this->managerUser())->get(route('admin.clubs.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.clubs.index'))->assertForbidden();
});

it('lista clubes ativos com criador e membros, filtra por situação e busca', function () {
    $ana = $this->appUser('Ana Criadora');
    $alfa = newClub($ana, ['name' => 'Clube Alfa']);
    newClub($ana, ['name' => 'Clube Beta', 'city' => 'Varzea Grande']);
    newClub($ana, ['name' => 'Clube Removido', 'deleted_at' => now()]);
    $this->supabase()->table('club_members')->insert(['club_id' => $alfa, 'user_id' => $this->appUser()]);

    Livewire::actingAs($this->adminUser())->test(ClubIndex::class)
        ->assertSee('Clube Alfa')->assertSee('Ana Criadora')->assertDontSee('Clube Removido')
        ->set('statusFilter', 'removed')->assertSee('Clube Removido')->assertDontSee('Clube Alfa')
        ->set('statusFilter', 'all')->assertSee('Clube Removido')->assertSee('Clube Alfa')
        ->set('statusFilter', 'active')
        ->set('search', 'varzea')->assertSee('Clube Beta')->assertDontSee('Clube Alfa')
        ->set('search', 'Ana Cria')->assertSee('Clube Alfa')->assertSee('Clube Beta')
        ->set('search', '50%')->assertDontSee('Clube Alfa');

    // O criador entra como membro por trigger (+1) e o outro usuário também: 2 membros no Alfa.
    expect($this->supabase()->table('clubs')->find($alfa)->members_count)->toBe(2);
});

it('mostra os detalhes com a lista de membros e o papel de cada um', function () {
    $ana = $this->appUser('Ana Dona');
    $bia = $this->appUser('Bia Membro');
    $club = newClub($ana, ['image_path' => 'clubs/capa.png']);
    $this->supabase()->table('club_members')->insert(['club_id' => $club, 'user_id' => $bia]);
    config(['services.supabase.url' => 'http://supabase.test']);

    Livewire::actingAs($this->adminUser())->test(ClubIndex::class)
        ->call('view', $club)
        ->assertSee('Membros (2)')
        ->assertSeeInOrder(['Ana Dona', 'Criador', 'Bia Membro', 'Membro'])
        ->assertSee('http://supabase.test/storage/v1/object/public/clubs/clubs/capa.png', false);
});

it('remove o clube com motivo (soft delete), audita e permite restaurar', function () {
    $ana = $this->appUser();
    $club = newClub($ana, ['name' => 'Clube Spam']);

    Livewire::actingAs($admin = $this->adminUser())->test(ClubIndex::class)
        ->call('confirmRemove', $club)->assertSee('Remover clube')
        ->set('reason', 'Divulgação de golpe')
        ->call('remove')->assertHasNoErrors();

    $row = $this->supabase()->table('clubs')->find($club);
    expect($row)->not->toBeNull()->and($row->deleted_at)->not->toBeNull()
        ->and($this->supabase()->table('club_members')->where('club_id', $club)->exists())->toBeTrue();

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('club.remove')->and($log->target_id)->toBe((string) $club)->and($log->admin_id)->toBe($admin->id)
        ->and($log->details)->toMatchArray(['name' => 'Clube Spam', 'reason' => 'Divulgação de golpe', 'creator_id' => $ana]);

    Livewire::actingAs($admin)->test(ClubIndex::class)->set('statusFilter', 'removed')->call('restore', $club);

    expect($this->supabase()->table('clubs')->find($club)->deleted_at)->toBeNull();
    expect(AdminAuditLog::latest('id')->first()->action)->toBe('club.restore');
});

it('exige um motivo válido para remover', function (string $reason) {
    $club = newClub($this->appUser());

    Livewire::actingAs($this->adminUser())->test(ClubIndex::class)
        ->call('confirmRemove', $club)->set('reason', $reason)->call('remove')->assertHasErrors('reason');

    expect($this->supabase()->table('clubs')->find($club)->deleted_at)->toBeNull();
    expect(AdminAuditLog::count())->toBe(0);
})->with(['vazio' => [''], 'curto' => ['abc'], 'longo' => [str_repeat('a', 501)]]);

it('não remove duas vezes nem restaura clube ativo', function () {
    $club = newClub($this->appUser(), ['deleted_at' => now()]);
    $active = newClub($this->appUser(), ['name' => 'Ativo']);

    Livewire::actingAs($this->adminUser())->test(ClubIndex::class)
        ->call('confirmRemove', $club)->set('reason', 'Motivo qualquer')->call('remove')->assertDispatched('toast')
        ->call('restore', $active)->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('trata clube inexistente sem erro e sem auditar', function () {
    Livewire::actingAs($this->adminUser())->test(ClubIndex::class)
        ->call('view', 999999999)->assertSet('viewingId', null)->assertDispatched('toast')
        ->call('confirmRemove', 999999999)->set('reason', 'Motivo qualquer')->call('remove')->assertDispatched('toast')
        ->call('restore', 999999999)->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('bloqueia o gerente nas ações do componente', function () {
    Livewire::actingAs($this->managerUser())->test(ClubIndex::class)->assertForbidden();
});
