<?php

use App\Livewire\Admin\UiShowcase;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to login', function () {
    $this->get(route('admin.ui'))->assertRedirect(route('login'));
});

test('regular users cannot open the component showcase', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.ui'))->assertForbidden();
});

test('admin and manager see every component rendered', function (string $role) {
    $user = User::factory()->create();
    $user->profile()->update(['role' => $role]);

    $this->actingAs($user)->get(route('admin.ui'))
        ->assertOk()
        ->assertSee('Vitrine')
        ->assertSee('Status do sistema')
        ->assertSee('Novo desafio')
        ->assertSee('Nenhum desafio');
})->with(['admin', 'manager']);

test('the showcase filter tabs call a Livewire action', function () {
    $user = User::factory()->create();
    $user->profile()->update(['role' => 'admin']);

    Livewire::actingAs($user)->test(UiShowcase::class)
        ->call('setFilter', 'active')
        ->assertSet('filter', 'active');
});
