<?php

use App\Livewire\BlockedTerms\BlockedTermIndex;
use App\Models\AdminAuditLog;
use App\Models\Supabase\BlockedTerm;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

it('só deixa o administrador abrir a tela', function () {
    $this->actingAs($this->adminUser())->get(route('admin.blocked-terms.index'))->assertOk();
    $this->actingAs($this->managerUser())->get(route('admin.blocked-terms.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.blocked-terms.index'))->assertForbidden();
});

it('normaliza como o banco (private.normalize_text)', function (string $input) {
    $expected = $this->supabase()->selectOne('select private.normalize_text(?) as t', [$input])->t;

    expect(BlockedTerm::normalize($input))->toBe($expected);
})->with([
    'acentos e maiúsculas' => ['Ação  RÁPIDA, Coração!'],
    'cedilha e til' => ['Pãozinho de Maçã Ñandú'],
    'pontuação e símbolos' => ['  v!a@g#ra  $$ 100% '],
    'vários espaços' => ["a\t\tb   c\nd"],
    'só símbolos' => ['!!! ???'],
    'maiúsculas acentuadas' => ['ÁÀÂÃÄÅÉÈÊËÍÌÎÏÓÒÔÕÖÚÙÛÜÇÑ'],
    'misturado com dígitos' => ['Casa de Aposta 777'],
]);

it('lista e busca pelo termo normalizado e filtra por categoria', function () {
    $this->supabase()->table('private.blocked_terms')->insert([
        ['term' => 'golpe zzteste', 'category' => 'spam'],
        ['term' => 'ofensa zzteste', 'category' => 'hate'],
    ]);

    Livewire::actingAs($this->adminUser())->test(BlockedTermIndex::class)
        ->set('search', 'ZZTESTE')->assertSee('golpe zzteste')->assertSee('ofensa zzteste')
        ->set('categoryFilter', 'spam')->assertSee('golpe zzteste')->assertDontSee('ofensa zzteste')
        ->set('categoryFilter', '')->set('search', 'Golpé')->assertSee('golpe zzteste')
        ->set('search', '100%')->assertDontSee('golpe zzteste');
});

it('adiciona o termo normalizado e audita', function () {
    Livewire::actingAs($admin = $this->adminUser())->test(BlockedTermIndex::class)
        ->set('term', '  Ganhe DINHEIRO Rápido!!  ')
        ->assertSee('Será gravado como: ganhe dinheiro rapido')
        ->set('category', 'spam')
        ->call('add')->assertHasNoErrors()->assertSet('term', '');

    $row = $this->supabase()->table('private.blocked_terms')->where('term', 'ganhe dinheiro rapido')->first();
    expect($row)->not->toBeNull()->and($row->category)->toBe('spam');

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('blocked_term.create')->and($log->target_type)->toBe('blocked_term')
        ->and($log->target_id)->toBe((string) $row->id)->and($log->admin_id)->toBe($admin->id)
        ->and($log->details)->toBe(['term' => 'ganhe dinheiro rapido', 'category' => 'spam']);
});

it('o termo adicionado passa a bloquear texto no banco (contains_blocked_term)', function () {
    Livewire::actingAs($this->adminUser())->test(BlockedTermIndex::class)
        ->set('term', 'Xyzzy Proibido')->call('add')->assertHasNoErrors();

    $blocks = fn (string $text) => $this->supabase()->selectOne('select private.contains_blocked_term(?) as b', [$text])->b;

    expect($blocks('Isso é XYZZY, proibido!'))->toBeTrue()
        ->and($blocks('xyzzyproibido'))->toBeFalse();
});

it('recusa termo vazio, só símbolos, longo, repetido (inclusive com outra grafia) e categoria inválida', function () {
    $this->supabase()->table('private.blocked_terms')->insert(['term' => 'termo repetido', 'category' => 'other']);
    $before = $this->supabase()->table('private.blocked_terms')->count();

    Livewire::actingAs($this->adminUser())->test(BlockedTermIndex::class)
        ->set('term', '')->call('add')->assertHasErrors(['term' => 'required'])
        ->set('term', '!!! ???')->call('add')->assertHasErrors('term')
        ->set('term', str_repeat('a', 201))->call('add')->assertHasErrors(['term' => 'max'])
        ->set('term', str_repeat('ab ', 40))->call('add')->assertHasErrors('term')
        ->set('term', 'Térmo   REPETIDO!')->call('add')->assertHasErrors('term')
        ->set('term', 'termo novo')->set('category', 'xingamento')->call('add')->assertHasErrors(['category' => 'in']);

    expect($this->supabase()->table('private.blocked_terms')->count())->toBe($before);
    expect(AdminAuditLog::count())->toBe(0);
});

it('remove o termo e audita', function () {
    $id = $this->supabase()->table('private.blocked_terms')->insertGetId(['term' => 'sair da lista', 'category' => 'other']);

    Livewire::actingAs($this->adminUser())->test(BlockedTermIndex::class)
        ->call('confirmDelete', $id)->assertSee('Remover termo')->call('delete');

    expect($this->supabase()->table('private.blocked_terms')->where('id', $id)->exists())->toBeFalse();
    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('blocked_term.delete')->and($log->target_id)->toBe((string) $id)->and($log->details['term'])->toBe('sair da lista');
});

it('trata termo inexistente sem erro e sem auditar', function () {
    Livewire::actingAs($this->adminUser())->test(BlockedTermIndex::class)
        ->call('confirmDelete', 999999999)->call('delete')->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('bloqueia o gerente nas ações do componente', function () {
    Livewire::actingAs($this->managerUser())->test(BlockedTermIndex::class)->assertForbidden();
});
