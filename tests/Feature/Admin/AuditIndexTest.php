<?php

use App\Livewire\Audit\AuditIndex;
use App\Models\User;
use App\Support\AuditLogger;
use Livewire\Livewire;

test('it lists the recorded actions with administrator, target and details', function () {
    $admin = User::factory()->create(['name' => 'Ana Admin']);
    $this->actingAs($admin);
    AuditLogger::record('user.suspend', 'user', 'abc-123', ['reason' => 'Spam em massa']);

    Livewire::test(AuditIndex::class)
        ->assertOk()
        ->assertSee('Ana Admin')
        ->assertSee('user.suspend')
        ->assertSee('abc-123')
        ->assertSee('Spam em massa');
});

test('it shows an empty state when nothing was recorded', function () {
    Livewire::actingAs(User::factory()->create())->test(AuditIndex::class)
        ->assertSee('Nenhum registro encontrado');
});

test('it filters by action and by administrator', function () {
    $ana = User::factory()->create(['name' => 'Ana Admin']);
    $beto = User::factory()->create(['name' => 'Beto Gerente', 'role' => 'manager']);

    $this->actingAs($ana);
    AuditLogger::record('user.suspend', 'user', 'alvo-ana');
    $this->actingAs($beto);
    AuditLogger::record('report.resolve', 'report', 'alvo-beto');

    Livewire::actingAs($ana)->test(AuditIndex::class)
        ->assertSee('alvo-ana')->assertSee('alvo-beto')
        ->set('action', 'report.resolve')
        ->assertSee('alvo-beto')->assertDontSee('alvo-ana')
        ->set('action', '')
        ->set('admin', (string) $ana->id)
        ->assertSee('alvo-ana')->assertDontSee('alvo-beto');
});

test('an invalid administrator filter is ignored', function () {
    $ana = User::factory()->create();
    $this->actingAs($ana);
    AuditLogger::record('user.suspend', 'user', 'alvo-ana');

    Livewire::test(AuditIndex::class)
        ->set('admin', '1 or 1=1')
        ->assertOk()
        ->assertSee('alvo-ana');
});

test('it is paginated, newest first', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);
    foreach (range(1, 25) as $i) {
        AuditLogger::record('user.suspend', 'user', "alvo-{$i}");
    }

    $logs = Livewire::test(AuditIndex::class)->viewData('logs');

    expect($logs->perPage())->toBe(20)
        ->and($logs->count())->toBe(20)
        ->and($logs->total())->toBe(25)
        ->and($logs->first()->target_id)->toBe('alvo-25');
});

test('it keeps the record when the administrator is deleted', function () {
    $admin = User::factory()->create();
    $this->actingAs($admin);
    AuditLogger::record('user.suspend', 'user', 'alvo-orfao');
    $admin->delete();

    Livewire::actingAs(User::factory()->create())->test(AuditIndex::class)
        ->assertSee('alvo-orfao')
        ->assertSee('Administrador removido');
});
