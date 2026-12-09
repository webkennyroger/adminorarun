<?php

use App\Livewire\Chat\ChatIndex;
use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\ModerationFixtures as Fx;
use Tests\Support\SupabaseTransaction;

uses(SupabaseTransaction::class);

function reportedMessage(string $sender, string $recipient, string $snapshotText, array $extra = []): int
{
    $messageId = Fx::message($sender, $recipient, 'Texto privado que não deve vazar');

    return Fx::report('message', $messageId, [
        'author_id' => $sender,
        'message_id' => $messageId,
        'type' => 'text',
        'content' => $snapshotText,
    ], $recipient, $extra);
}

it('shows only messages that were reported, from the report snapshot', function () {
    $sender = Fx::appUser('Remetente Denunciado');
    $recipient = Fx::appUser('Destinatária Denunciante');
    reportedMessage($sender, $recipient, 'Cópia da mensagem denunciada');
    Fx::message($recipient, $sender, 'Conversa comum sem denúncia');

    Livewire::actingAs(Fx::admin())
        ->test(ChatIndex::class)
        ->assertOk()
        ->assertSee('Remetente Denunciado')
        ->assertSee('Destinatária Denunciante')
        ->assertSee('Cópia da mensagem denunciada')
        ->assertDontSee('Texto privado que não deve vazar')
        ->assertDontSee('Conversa comum sem denúncia');
});

it('shows aggregate counts without any message content', function () {
    $ana = Fx::appUser('Ana');
    $bia = Fx::appUser('Bia');
    $caio = Fx::appUser('Caio');
    Fx::message($ana, $bia, 'Primeira mensagem secreta');
    Fx::message($bia, $ana, 'Segunda mensagem secreta');
    Fx::message($ana, $caio, 'Terceira mensagem secreta');

    $component = Livewire::actingAs(Fx::admin())->test(ChatIndex::class);

    expect($component->html())->not->toContain('mensagem secreta');
    $component->assertSee('Conversas')->assertSee('Mensagens');

    expect($component->viewData('totals'))->toMatchArray(['conversations' => 2, 'messages' => 3, 'reported' => 0]);
});

it('has no free text search over private messages: the search only matches the report reason', function () {
    $sender = Fx::appUser('Remetente');
    $recipient = Fx::appUser('Destinatária');
    reportedMessage($sender, $recipient, 'palavra-secreta-no-snapshot', ['reason' => 'Assédio']);

    Livewire::actingAs(Fx::admin())
        ->test(ChatIndex::class)
        ->set('search', 'palavra-secreta')
        ->assertDontSee('palavra-secreta-no-snapshot')
        ->assertSee('Nenhuma mensagem denunciada')
        ->set('search', 'Assédio')
        ->assertSee('palavra-secreta-no-snapshot');
});

it('does not show attachments of the private bucket', function () {
    $sender = Fx::appUser('Remetente');
    $recipient = Fx::appUser('Destinatária');
    $messageId = Fx::message($sender, $recipient, 'foto');
    Fx::report('message', $messageId, [
        'author_id' => $sender,
        'type' => 'image',
        'content' => 'Veja esta foto',
        'attachment_path' => "{$sender}/foto-privada.jpg",
        'attachment_name' => 'foto-privada.jpg',
    ], $recipient);

    $component = Livewire::actingAs(Fx::admin())->test(ChatIndex::class)->assertSee('Veja esta foto');

    expect($component->html())->not->toContain('<img')
        ->and($component->html())->not->toContain('/storage/v1/object');
});

it('filters by report status and paginates', function () {
    $sender = Fx::appUser();
    $recipient = Fx::appUser('Outra');
    reportedMessage($sender, $recipient, 'Denúncia pendente', ['status' => 'pending']);
    reportedMessage($sender, $recipient, 'Denúncia resolvida', ['status' => 'resolved']);

    Livewire::actingAs(Fx::admin())
        ->test(ChatIndex::class)
        ->set('statusFilter', 'resolved')
        ->assertSee('Denúncia resolvida')
        ->assertDontSee('Denúncia pendente');

    foreach (range(1, 11) as $n) {
        reportedMessage($sender, $recipient, "Mensagem denunciada {$n}", ['status' => 'resolved']);
    }

    Livewire::actingAs(Fx::admin())
        ->test(ChatIndex::class)
        ->set('statusFilter', 'resolved')
        ->assertSee('Mensagem denunciada 11')
        ->assertDontSee('Denúncia resolvida')
        ->call('gotoPage', 2)
        ->assertSee('Denúncia resolvida');
});

it('shows a friendly empty state', function () {
    Livewire::actingAs(Fx::admin())
        ->test(ChatIndex::class)
        ->assertSee('Nenhuma mensagem denunciada');
});

it('is read only: it has no moderation actions', function () {
    $component = Livewire::actingAs(Fx::admin())->test(ChatIndex::class);

    expect(method_exists($component->instance(), 'confirmRemoval'))->toBeFalse()
        ->and(AdminAuditLog::count())->toBe(0);
});

it('shows a friendly message when the app database is unreachable', function () {
    config(['database.connections.supabase.port' => '1']);
    DB::purge('supabase');

    Livewire::actingAs(Fx::admin())
        ->test(ChatIndex::class)
        ->assertSet('connectionError', true)
        ->assertSee('Não foi possível carregar os dados do app');
});

it('allows only admins or managers', function () {
    $this->get(route('admin.chat.index'))->assertRedirect(route('login'));
    $this->actingAs(Fx::regularUser())->get(route('admin.chat.index'))->assertForbidden();
    $this->actingAs(Fx::admin())->get(route('admin.chat.index'))->assertOk();
});
