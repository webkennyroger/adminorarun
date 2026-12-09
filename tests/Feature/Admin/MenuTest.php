<?php

use App\Helpers\MenuHelper;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

function menuNames(): array
{
    return array_column(MenuHelper::getMainNavItems(), 'name');
}

test('there is no menu for guests or for accounts that are not admin or manager', function () {
    expect(MenuHelper::getMainNavItems())->toBe([]);

    $this->actingAs(User::factory()->create(['role' => 'user']));
    expect(MenuHelper::getMainNavItems())->toBe([]);
});

test('the menu is in Portuguese with the entries whose routes exist', function () {
    $this->actingAs(User::factory()->create());

    expect(menuNames())->toContain('Dashboard', 'Usuários', 'Denúncias', 'Conteúdo', 'Catálogo', 'Auditoria');

    $items = collect(MenuHelper::getMainNavItems())->keyBy('name');
    expect($items['Dashboard']['path'])->toBe('/dashboard')
        ->and($items['Usuários']['path'])->toBe('/users')
        ->and($items['Auditoria']['path'])->toBe('/admin/audit')
        ->and(array_column($items['Conteúdo']['subItems'], 'name'))->toContain('Feed', 'Comentários', 'Stories', 'Chat')
        ->and(array_column($items['Catálogo']['subItems'], 'name'))->toContain('Desafios', 'Segmentos', 'Clubes');
});

test('every area of the panel is in the menu now that all modules are registered', function () {
    $this->actingAs(User::factory()->create());

    expect(Route::has('admin.blocked-terms.index'))->toBeTrue();

    $catalog = collect(MenuHelper::getMainNavItems())->firstWhere('name', 'Catálogo');
    expect(array_column($catalog['subItems'], 'name'))->toContain('Termos bloqueados');
});

test('the menu still renders when Supabase is unreachable', function () {
    config(['database.connections.supabase.port' => 1, 'database.connections.supabase.options' => [PDO::ATTR_TIMEOUT => 2]]);
    DB::purge('supabase');
    $this->actingAs(User::factory()->create());

    $reports = collect(MenuHelper::getMainNavItems())->firstWhere('name', 'Denúncias');

    expect($reports['badge'])->toBe(0);
});
