<?php

use App\Livewire\Users\UserIndex;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithSupabase;

uses(InteractsWithSupabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create();
});

test('the list shows app users with e-mail and account status', function () {
    $this->createAppUser('maria@example.com', ['name' => 'Maria', 'last_name' => 'Souza', 'nickname' => 'maria.souza']);
    $this->createAppUser('banido@example.com', ['name' => 'Banido', 'status' => 'banned']);

    Livewire::actingAs($this->admin)->test(UserIndex::class)
        ->assertOk()
        ->assertSee('Maria Souza')
        ->assertSee('maria@example.com')
        ->assertSee('maria.souza')
        ->assertSee('Suspensa');
});

test('the list is paginated', function () {
    foreach (range(1, 17) as $i) {
        $this->createAppUser("lista{$i}@example.com", ['name' => 'Lista']);
    }

    $users = Livewire::actingAs($this->admin)->test(UserIndex::class)->viewData('users');

    expect($users->perPage())->toBe(15)
        ->and($users->count())->toBe(15)
        ->and($users->total())->toBeGreaterThanOrEqual(17);
});

test('search finds by name, nickname and e-mail', function (string $term) {
    $this->createAppUser('procurado@example.com', ['name' => 'Zacarias', 'last_name' => 'Quixote', 'nickname' => 'zaca.run']);
    $this->createAppUser('outro@example.com', ['name' => 'Outra Pessoa']);

    Livewire::actingAs($this->admin)->test(UserIndex::class)
        ->set('search', $term)
        ->assertSee('Zacarias Quixote')
        ->assertDontSee('Outra Pessoa');
})->with(['name' => 'zacar', 'full name' => 'Zacarias Quix', 'nickname' => 'zaca.run', 'e-mail' => 'PROCURADO@example']);

test('search treats wildcard characters literally', function () {
    $this->createAppUser('a@example.com', ['name' => 'Alguem']);

    Livewire::actingAs($this->admin)->test(UserIndex::class)
        ->set('search', '%')
        ->assertDontSee('Alguem');
});

test('the status filter narrows the list', function () {
    $this->createAppUser('ativo@example.com', ['name' => 'Pessoa Ativa']);
    $this->createAppUser('suspenso@example.com', ['name' => 'Pessoa Suspensa', 'status' => 'banned']);
    $this->createAppUser('inativo@example.com', ['name' => 'Pessoa Inativa', 'status' => 'inactive']);

    Livewire::actingAs($this->admin)->test(UserIndex::class)
        ->set('status', 'banned')
        ->assertSee('Pessoa Suspensa')
        ->assertDontSee('Pessoa Ativa')
        ->assertDontSee('Pessoa Inativa')
        ->set('status', 'active')
        ->assertSee('Pessoa Ativa')
        ->assertDontSee('Pessoa Suspensa')
        ->set('status', 'inactive')
        ->assertSee('Pessoa Inativa')
        ->assertDontSee('Pessoa Ativa');
});

test('an unknown status value is ignored instead of breaking the query', function () {
    $this->createAppUser('qualquer@example.com', ['name' => 'Qualquer Um']);

    Livewire::actingAs($this->admin)->test(UserIndex::class)
        ->set('status', "banned' or '1'='1")
        ->assertOk()
        ->assertSee('Qualquer Um');
});

test('the page shows a friendly warning when Supabase is unreachable', function () {
    DB::connection('supabase')->rollBack();
    config(['database.connections.supabase.port' => 1, 'database.connections.supabase.options' => [PDO::ATTR_TIMEOUT => 2]]);
    DB::purge('supabase');

    Livewire::actingAs($this->admin)->test(UserIndex::class)
        ->assertOk()
        ->assertSee('Banco do app indisponível');
});

test('the route renders for an administrator', function () {
    $this->actingAs($this->admin)->get(route('admin.users.index'))->assertOk()->assertSeeLivewire(UserIndex::class);
});
