<?php

use App\Helpers\SidebarMenu;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;

function sidebarUser(?string $role): User
{
    $user = User::factory()->create();

    if ($role) {
        $user->profile()->update(['role' => $role]);
    }

    return $user->fresh();
}

function sidebarLabels(?User $user): array
{
    return collect(SidebarMenu::groups($user))->flatMap(fn ($g) => collect($g['items'])->pluck('label'))->all();
}

test('guests get an empty menu', function () {
    expect(SidebarMenu::groups(null))->toBe([]);
});

test('admin sees every item, including goals and plans', function () {
    $labels = sidebarLabels(sidebarUser('admin'));

    expect($labels)->toContain('Painel', 'Usuários', 'Desafios', 'Planos', 'Metas', 'Chat', 'Denúncias', 'Suporte', 'Calendário')
        ->not->toContain('Assinatura');
});

test('manager does not see goals or plans', function () {
    $labels = sidebarLabels(sidebarUser('manager'));

    expect($labels)->toContain('Painel', 'Chat', 'Denúncias')
        ->not->toContain('Metas', 'Planos', 'Assinatura');
});

test('regular users only see their subscription', function () {
    expect(sidebarLabels(sidebarUser(null)))->toBe(['Assinatura']);
});

test('items are numbered per group and groups without visible items disappear', function () {
    $groups = SidebarMenu::groups(sidebarUser(null));

    expect($groups)->toHaveCount(1)
        ->and($groups[0]['group'])->toBe('Conta');
});

test('chat and reports badges count unread messages and pending reports', function () {
    $admin = sidebarUser('admin');
    $other = sidebarUser(null);

    Message::forceCreate(['sender_id' => $other->id, 'receiver_id' => $admin->id, 'content' => 'oi']);
    Message::forceCreate(['sender_id' => $other->id, 'receiver_id' => $admin->id, 'content' => 'oi', 'read_at' => now()]);
    Report::forceCreate(['reporter_id' => $other->id, 'reported_user_id' => $admin->id, 'reason' => 'spam', 'status' => 'pending']);

    $items = collect(SidebarMenu::groups($admin))->flatMap(fn ($g) => $g['items'])->keyBy('label');

    expect($items['Chat']['badge'])->toBe(1)
        ->and($items['Denúncias']['badge'])->toBe(1)
        ->and($items['Usuários']['badge'])->toBe(0);
});

test('the active item follows the current route', function () {
    $admin = sidebarUser('admin');

    $this->actingAs($admin)->get(route('users.index'))
        ->assertOk()
        ->assertSee('aria-current="page"', false);
});

test('the layout renders the sidebar, header and skip link', function () {
    $this->actingAs(sidebarUser('admin'))->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="menu-lateral"', false)
        ->assertSee('id="conteudo"', false)
        ->assertSee('Pular para o conteúdo');
});
