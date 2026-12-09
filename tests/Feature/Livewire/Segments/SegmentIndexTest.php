<?php

use App\Livewire\Segments\SegmentIndex;
use App\Models\AdminAuditLog;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

function newSegment(?string $creator, array $overrides = []): int
{
    return (int) DB::connection('supabase')->table('segments')->insertGetId($overrides + [
        'name' => 'Subida da Praça',
        'sport_type' => 'Corrida',
        'start_lat' => -15.6014,
        'start_lng' => -56.0979,
        'end_lat' => -15.6050,
        'end_lng' => -56.1000,
        'radius_m' => 40,
        'created_by' => $creator,
    ]);
}

it('só deixa o administrador abrir a tela', function () {
    $this->actingAs($this->adminUser())->get(route('admin.segments.index'))->assertOk();
    $this->actingAs($this->managerUser())->get(route('admin.segments.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.segments.index'))->assertForbidden();
});

it('lista com criador e esforços, filtra por modalidade e busca por nome ou criador', function () {
    $ana = $this->appUser('Ana Moderada');
    $bia = $this->appUser('Bia Moderada');
    newSegment($ana, ['name' => 'Ladeira Azul']);
    newSegment($bia, ['name' => 'Reta do Parque', 'sport_type' => 'Ciclismo']);
    newSegment(null, ['name' => 'Segmento Órfão']);

    Livewire::actingAs($this->adminUser())->test(SegmentIndex::class)
        ->assertSee('Ladeira Azul')->assertSee('Ana Moderada')->assertSee('Conta removida')
        ->set('sportFilter', 'Ciclismo')->assertSee('Reta do Parque')->assertDontSee('Ladeira Azul')
        ->set('sportFilter', '')->set('search', 'Ana Mod')->assertSee('Ladeira Azul')->assertDontSee('Reta do Parque')
        ->set('search', 'reta')->assertSee('Reta do Parque')->assertDontSee('Ladeira Azul');
});

it('mostra os detalhes e o ranking de esforços como leitura', function () {
    $ana = $this->appUser('Ana Veloz');
    $bia = $this->appUser('Bia Calma');
    $segment = newSegment($ana);
    $activity = fn (string $user) => (int) $this->supabase()->table('activities')->insertGetId([
        'user_id' => $user, 'sport_type' => 'Corrida',
    ]);
    $this->supabase()->table('segment_efforts')->insert([
        ['segment_id' => $segment, 'activity_id' => $activity($bia), 'user_id' => $bia, 'duration_seconds' => 400, 'achieved_at' => now()],
        ['segment_id' => $segment, 'activity_id' => $activity($ana), 'user_id' => $ana, 'duration_seconds' => 250, 'achieved_at' => now()],
    ]);

    Livewire::actingAs($this->adminUser())->test(SegmentIndex::class)
        ->call('view', $segment)
        ->assertSee('Melhores esforços')->assertSee('openstreetmap.org')
        ->assertSeeInOrder(['Ana Veloz', '04:10', 'Bia Calma', '06:40']);
});

it('remove o segmento com motivo, apaga os esforços em cascata e audita', function () {
    $ana = $this->appUser();
    $segment = newSegment($ana, ['name' => 'Ofensivo']);

    Livewire::actingAs($admin = $this->adminUser())->test(SegmentIndex::class)
        ->call('confirmRemove', $segment)->assertSee('Remover segmento')
        ->set('reason', 'Nome ofensivo')
        ->call('remove')->assertHasNoErrors();

    expect($this->supabase()->table('segments')->where('id', $segment)->exists())->toBeFalse();

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('segment.remove')->and($log->target_id)->toBe((string) $segment)->and($log->admin_id)->toBe($admin->id)
        ->and($log->details)->toMatchArray(['name' => 'Ofensivo', 'reason' => 'Nome ofensivo', 'created_by' => $ana]);
});

it('exige um motivo válido para remover', function (string $reason) {
    $segment = newSegment(null);

    Livewire::actingAs($this->adminUser())->test(SegmentIndex::class)
        ->call('confirmRemove', $segment)->set('reason', $reason)->call('remove')->assertHasErrors('reason');

    expect($this->supabase()->table('segments')->where('id', $segment)->exists())->toBeTrue();
    expect(AdminAuditLog::count())->toBe(0);
})->with(['vazio' => [''], 'curto' => ['abc'], 'longo' => [str_repeat('a', 501)]]);

it('trata segmento inexistente sem erro e sem auditar', function () {
    Livewire::actingAs($this->adminUser())->test(SegmentIndex::class)
        ->call('view', 999999999)->assertSet('viewingId', null)->assertDispatched('toast')
        ->call('confirmRemove', 999999999)->set('reason', 'Motivo qualquer')->call('remove')->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('bloqueia o gerente nas ações do componente', function () {
    Livewire::actingAs($this->managerUser())->test(SegmentIndex::class)->assertForbidden();
});
