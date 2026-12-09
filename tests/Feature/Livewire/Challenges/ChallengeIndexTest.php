<?php

use App\Livewire\Challenges\ChallengeIndex;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

beforeEach(function () {
    config(['services.supabase.url' => 'http://supabase.test', 'services.supabase.service_role_key' => 'test-service-key']);
});

function newChallenge(int $categoryId, array $overrides = []): int
{
    return (int) DB::connection('supabase')->table('challenges')->insertGetId($overrides + [
        'category_id' => $categoryId,
        'title' => 'Desafio de Teste',
        'description' => 'Descrição',
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-31',
        'goal_km' => 100,
    ]);
}

function fillChallengeForm($component, int $categoryId, array $overrides = [])
{
    foreach ($overrides + [
        'title' => 'Maratona de Março',
        'description' => 'Corra 100 km.',
        'category_id' => $categoryId,
        'start_date' => '2026-03-01',
        'end_date' => '2026-03-31',
        'goal_km' => '100.5',
    ] as $key => $value) {
        $component->set($key, $value);
    }

    return $component;
}

it('só deixa o administrador abrir a tela', function () {
    $this->actingAs($this->adminUser())->get(route('admin.challenges.index'))->assertOk();
    $this->actingAs($this->managerUser())->get(route('admin.challenges.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.challenges.index'))->assertForbidden();
});

it('lista, filtra por situação e busca por título, com a contagem de participantes', function () {
    $category = $this->challengeCategory('Trilha');
    $active = newChallenge($category, ['title' => 'Corrida de Verão']);
    newChallenge($category, ['title' => 'Maratona de Inverno', 'deleted_at' => now()]);
    $user = $this->appUser();
    $this->supabase()->table('challenge_participants')->insert(['challenge_id' => $active, 'user_id' => $user]);

    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->assertSee('Corrida de Verão')
        ->assertDontSee('Maratona de Inverno')
        ->assertSeeInOrder(['Corrida de Verão', '1'])
        ->set('statusFilter', 'archived')
        ->assertSee('Maratona de Inverno')->assertDontSee('Corrida de Verão')
        ->set('statusFilter', 'all')
        ->assertSee('Corrida de Verão')->assertSee('Maratona de Inverno')
        ->set('search', 'verão')
        ->assertSee('Corrida de Verão')->assertDontSee('Maratona de Inverno')
        ->set('search', '100%')
        ->assertDontSee('Corrida de Verão');
});

it('cria um desafio, valida contra as constraints do banco e audita', function () {
    $category = $this->challengeCategory('Categoria Teste');

    Livewire::actingAs($admin = $this->adminUser())->test(ChallengeIndex::class)
        ->call('create')
        ->assertSet('showModal', true)
        ->call('save')
        ->assertHasErrors(['title' => 'required', 'category_id' => 'required', 'start_date' => 'required', 'end_date' => 'required', 'goal_km' => 'required']);

    $component = Livewire::actingAs($admin)->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category)->call('save')->assertHasNoErrors()->assertSet('showModal', false);

    $row = $this->supabase()->table('challenges')->where('title', 'Maratona de Março')->first();
    expect($row)->not->toBeNull()
        ->and($row->goal_km)->toBe('100.50')
        ->and($row->image_path)->toBeNull()
        ->and($row->deleted_at)->toBeNull();

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('challenge.create')->and($log->target_id)->toBe((string) $row->id)->and($log->admin_id)->toBe($admin->id)
        ->and($log->details['title'])->toBe('Maratona de Março');
});

it('recusa entradas fora das regras do banco', function (array $input, string $field) {
    $category = $this->challengeCategory('Categoria Teste');

    $component = Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category, $input)->call('save')->assertHasErrors($field);

    expect($this->supabase()->table('challenges')->count())->toBe(0);
})->with([
    'fim antes do início' => [['start_date' => '2026-04-10', 'end_date' => '2026-04-01'], 'end_date'],
    'data inválida' => [['start_date' => '31/03/2026'], 'start_date'],
    'meta zero' => [['goal_km' => '0'], 'goal_km'],
    'meta negativa' => [['goal_km' => '-5'], 'goal_km'],
    'meta com 3 casas' => [['goal_km' => '1.234'], 'goal_km'],
    'meta acima de numeric(8,2)' => [['goal_km' => '1000000'], 'goal_km'],
    'meta não numérica' => [['goal_km' => 'abc'], 'goal_km'],
    'título longo' => [['title' => str_repeat('a', 256)], 'title'],
    'descrição longa' => [['description' => str_repeat('a', 2001)], 'description'],
    'categoria inexistente' => [['category_id' => 999999999], 'category_id'],
]);

it('aceita fim no mesmo dia do início', function () {
    $category = $this->challengeCategory('Categoria Teste');

    $component = Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category, ['start_date' => '2026-05-05', 'end_date' => '2026-05-05'])
        ->call('save')->assertHasNoErrors();
});

it('envia a imagem para o bucket catalog em challenges/{id}/ e grava o caminho', function () {
    Http::fake(['*' => Http::response(['Key' => 'catalog/ok'], 200)]);
    $category = $this->challengeCategory('Categoria Teste');

    $component = Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category)
        ->set('image', UploadedFile::fake()->image('capa.png', 200, 200))
        ->call('save')
        ->assertHasNoErrors();

    $row = $this->supabase()->table('challenges')->where('title', 'Maratona de Março')->first();
    expect($row->image_path)->toMatch('#^challenges/'.$row->id.'/[0-9a-f-]{36}\.png$#');

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'http://supabase.test/storage/v1/object/catalog/'.$row->image_path
        && $request->hasHeader('Authorization', 'Bearer test-service-key'));

    expect(AdminAuditLog::latest('id')->first()->details['image_path'])->toBe($row->image_path);
});

it('desfaz a criação quando o envio da imagem falha', function () {
    Http::fake(['*' => Http::response('erro', 500)]);
    $category = $this->challengeCategory('Categoria Teste');

    $component = Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category)
        ->set('image', UploadedFile::fake()->image('capa.png'))
        ->call('save')
        ->assertHasErrors('image')
        ->assertSet('showModal', true);

    expect($this->supabase()->table('challenges')->count())->toBe(0);
    expect(AdminAuditLog::count())->toBe(0);
});

it('rejeita arquivo que não é imagem ou é grande demais', function () {
    Http::fake();
    $category = $this->challengeCategory('Categoria Teste');

    $component = Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category)
        ->set('image', UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))
        ->assertHasErrors('image')->assertSet('image', null)
        ->set('image', UploadedFile::fake()->image('enorme.png')->size(6000))
        ->assertHasErrors('image')->assertSet('image', null)
        ->call('save')->assertHasNoErrors('image');

    // Sem imagem válida o desafio é salvo sem imagem e nada vai ao Storage.
    Http::assertNothingSent();
    expect($this->supabase()->table('challenges')->where('title', 'Maratona de Março')->value('image_path'))->toBeNull();
});

it('edita o desafio, troca a imagem e remove a antiga do Storage', function () {
    Http::fake(['*' => Http::response('', 200)]);
    $category = $this->challengeCategory('Categoria Teste');
    $id = newChallenge($category, ['image_path' => 'challenges/1/antiga.png']);

    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->call('edit', $id)
        ->assertSet('title', 'Desafio de Teste')
        ->assertSet('start_date', '2026-03-01')
        ->assertSet('goal_km', '100.00')
        ->set('title', 'Título Novo')
        ->set('goal_km', '42.195')
        ->assertSet('goal_km', '42.195')
        ->set('goal_km', '42.2')
        ->set('image', UploadedFile::fake()->image('nova.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $row = $this->supabase()->table('challenges')->find($id);
    expect($row->title)->toBe('Título Novo')->and($row->goal_km)->toBe('42.20')
        ->and($row->image_path)->toStartWith("challenges/{$id}/")->and($row->image_path)->toEndWith('.jpg');

    Http::assertSent(fn (Request $r) => $r->method() === 'DELETE'
        && $r->url() === 'http://supabase.test/storage/v1/object/catalog'
        && $r['prefixes'] === ['challenges/1/antiga.png']);

    $log = AdminAuditLog::where('action', 'challenge.update')->first();
    expect($log->target_id)->toBe((string) $id)->and($log->details)->toHaveKeys(['title', 'goal_km', 'image_path']);
});

it('remove a imagem atual a pedido', function () {
    Http::fake(['*' => Http::response('', 200)]);
    $id = newChallenge($this->challengeCategory('Categoria Teste'), ['image_path' => 'challenges/1/antiga.png']);

    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->call('edit', $id)->set('removeImage', true)->call('save')->assertHasNoErrors();

    expect($this->supabase()->table('challenges')->find($id)->image_path)->toBeNull();
    Http::assertSent(fn (Request $r) => $r->method() === 'DELETE');
});

it('não grava nem audita quando a edição não muda nada', function () {
    $id = newChallenge($this->challengeCategory('Categoria Teste'));

    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->call('edit', $id)->call('save')->assertHasNoErrors();

    expect(AdminAuditLog::count())->toBe(0);
});

it('mantém um único desafio em destaque (trigger do banco)', function () {
    $category = $this->challengeCategory('Categoria Teste');
    $first = newChallenge($category, ['title' => 'Primeiro', 'is_featured' => true]);

    $component = Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)->call('create');
    fillChallengeForm($component, $category, ['title' => 'Segundo', 'is_featured' => true])->call('save')->assertHasNoErrors();

    expect($this->supabase()->table('challenges')->find($first)->is_featured)->toBeFalse();
    expect($this->supabase()->table('challenges')->where('title', 'Segundo')->value('is_featured'))->toBeTrue();
});

it('arquiva e restaura, auditando', function () {
    $id = newChallenge($this->challengeCategory('Categoria Teste'));

    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->call('confirmArchive', $id)->assertSee('Arquivar desafio')
        ->call('archive');

    expect($this->supabase()->table('challenges')->find($id)->deleted_at)->not->toBeNull();

    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->set('statusFilter', 'archived')->call('restore', $id);

    expect($this->supabase()->table('challenges')->find($id)->deleted_at)->toBeNull();
    expect(AdminAuditLog::pluck('action')->all())->toBe(['challenge.archive', 'challenge.restore']);
});

it('trata desafio inexistente sem erro e sem auditar', function () {
    Livewire::actingAs($this->adminUser())->test(ChallengeIndex::class)
        ->call('edit', 999999999)->assertSet('showModal', false)->assertDispatched('toast')
        ->call('confirmArchive', 999999999)->call('archive')->assertDispatched('toast')
        ->call('restore', 999999999)->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('bloqueia o gerente nas ações do componente', function () {
    Livewire::actingAs($this->managerUser())->test(ChallengeIndex::class)->assertForbidden();
});
