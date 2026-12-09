<?php

use App\Livewire\Categories\CategoryIndex;
use App\Models\AdminAuditLog;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

it('só deixa o administrador abrir a tela', function () {
    $this->actingAs($this->adminUser())->get(route('admin.categories.index'))->assertOk();
    $this->actingAs($this->managerUser())->get(route('admin.categories.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.categories.index'))->assertForbidden();
});

it('lista e busca categorias com a contagem de desafios', function () {
    $id = $this->challengeCategory('Trilha Teste', 'trilha-teste', 'green');
    $this->challengeCategory('Piscina Teste', 'piscina-teste');
    $this->supabase()->table('challenges')->insert([
        'category_id' => $id, 'title' => 'Desafio X', 'start_date' => '2026-01-01', 'end_date' => '2026-01-31', 'goal_km' => 10,
    ]);

    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->set('search', 'Trilha')
        ->assertSee('Trilha Teste')
        ->assertDontSee('Piscina Teste')
        ->set('search', 'a_b%')
        ->assertDontSee('Trilha Teste');
});

it('cria uma categoria com slug gerado e registra na auditoria', function () {
    Livewire::actingAs($admin = $this->adminUser())->test(CategoryIndex::class)
        ->call('create')
        ->set('name', 'Pedestrianismo Árido')
        ->set('color', 'amber')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showModal', false);

    $row = $this->supabase()->table('challenge_categories')->where('name', 'Pedestrianismo Árido')->first();
    expect($row->slug)->toBe('pedestrianismo-arido')->and($row->color)->toBe('amber');

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('challenge_category.create')
        ->and($log->admin_id)->toBe($admin->id)
        ->and($log->target_id)->toBe((string) $row->id);
});

it('valida nome, cor e unicidade', function () {
    $this->challengeCategory('Repetida', 'repetida');

    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->call('create')
        ->set('name', '')->call('save')->assertHasErrors(['name' => 'required'])
        ->set('name', str_repeat('a', 101))->call('save')->assertHasErrors(['name' => 'max'])
        ->set('name', 'Repetida')->call('save')->assertHasErrors(['name' => 'unique'])
        ->set('name', 'repetida!')->call('save')->assertHasErrors('name')
        ->set('name', '!!!')->call('save')->assertHasErrors('name')
        ->set('name', 'Válida')->set('color', 'marrom')->call('save')->assertHasErrors(['color' => 'in']);

    expect($this->supabase()->table('challenge_categories')->where('slug', 'valida')->exists())->toBeFalse();
});

it('edita nome e cor sem mudar o slug', function () {
    $id = $this->challengeCategory('Antigo', 'antigo');

    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->call('edit', $id)
        ->assertSet('name', 'Antigo')
        ->set('name', 'Novo Nome')
        ->set('color', 'blue')
        ->call('save')
        ->assertHasNoErrors();

    $row = $this->supabase()->table('challenge_categories')->find($id);
    expect($row->name)->toBe('Novo Nome')->and($row->color)->toBe('blue')->and($row->slug)->toBe('antigo');
    expect(AdminAuditLog::where('action', 'challenge_category.update')->count())->toBe(1);
});

it('não grava nada ao editar sem mudanças', function () {
    $id = $this->challengeCategory('Igual', 'igual', 'red');

    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->call('edit', $id)->call('save')->assertHasNoErrors();

    expect(AdminAuditLog::count())->toBe(0);
});

it('exclui categoria sem desafios e audita', function () {
    $id = $this->challengeCategory('Vazia', 'vazia');

    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->call('confirmDelete', $id)->assertSee('Excluir a categoria')
        ->call('delete');

    expect($this->supabase()->table('challenge_categories')->where('id', $id)->exists())->toBeFalse();
    expect(AdminAuditLog::where('action', 'challenge_category.delete')->where('target_id', (string) $id)->exists())->toBeTrue();
});

it('recusa excluir categoria em uso, inclusive por desafio arquivado', function () {
    $id = $this->challengeCategory('Em uso', 'em-uso');
    $this->supabase()->table('challenges')->insert([
        'category_id' => $id, 'title' => 'Velho', 'start_date' => '2026-01-01', 'end_date' => '2026-01-31',
        'goal_km' => 5, 'deleted_at' => now(),
    ]);

    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->call('confirmDelete', $id)->call('delete')
        ->assertDispatched('toast');

    expect($this->supabase()->table('challenge_categories')->where('id', $id)->exists())->toBeTrue();
    expect(AdminAuditLog::count())->toBe(0);
});

it('trata categoria inexistente sem erro', function () {
    Livewire::actingAs($this->adminUser())->test(CategoryIndex::class)
        ->call('edit', 999999999)->assertSet('showModal', false)->assertDispatched('toast')
        ->call('confirmDelete', 999999999)->call('delete')->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});
