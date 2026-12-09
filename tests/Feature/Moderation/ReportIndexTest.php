<?php

use App\Livewire\Reports\ReportIndex;
use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\ModerationFixtures as Fx;
use Tests\Support\SupabaseTransaction;

uses(SupabaseTransaction::class);

function reportedPost(string $authorId, int $postId, string $reporterId, array $extra = []): int
{
    return Fx::report('post', $postId, [
        'author_id' => $authorId,
        'type' => 'post',
        'title' => null,
        'content' => 'Texto ofensivo do post',
        'media_paths' => ["{$authorId}/foto.jpg"],
    ], $reporterId, $extra);
}

function reportStatus(int $id): string
{
    return DB::connection('supabase')->table('reports')->where('id', $id)->value('status');
}

it('lists reports with the snapshot preview, author and reporter', function () {
    $author = Fx::appUser('Autor Ofensivo');
    $reporter = Fx::appUser('Denunciante Zelosa');
    reportedPost($author, Fx::post($author), $reporter);

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->assertOk()
        ->assertSee('Texto ofensivo do post')
        ->assertSee('Autor Ofensivo')
        ->assertSee('Denunciante Zelosa')
        ->assertSee('Conteúdo ofensivo')
        ->assertSee('Pendente');
});

it('shows a friendly empty state', function () {
    DB::connection('supabase')->table('reports')->delete();

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->assertSee('Nenhuma denúncia encontrada');
});

it('filters by target type, status and search text', function () {
    $author = Fx::appUser('Autor Um');
    $reporter = Fx::appUser('Denunciante');
    reportedPost($author, Fx::post($author), $reporter);
    Fx::report('comment', 987654, ['author_id' => $author, 'body' => 'Comentário agressivo'], $reporter, ['status' => 'resolved']);

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->set('typeFilter', 'comment')
        ->assertSee('Comentário agressivo')
        ->assertDontSee('Texto ofensivo do post')
        ->set('typeFilter', '')
        ->set('statusFilter', 'pending')
        ->assertSee('Texto ofensivo do post')
        ->assertDontSee('Comentário agressivo')
        ->set('statusFilter', '')
        ->set('search', 'agressivo')
        ->assertSee('Comentário agressivo')
        ->assertDontSee('Texto ofensivo do post');
});

it('treats like wildcards in the search literally', function () {
    $author = Fx::appUser();
    reportedPost($author, Fx::post($author), Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->set('search', '%')
        ->assertDontSee('Texto ofensivo do post');
});

it('paginates the list', function () {
    $author = Fx::appUser();
    $reporter = Fx::appUser('Outro');

    foreach (range(1, 12) as $n) {
        Fx::report('comment', 5000 + $n, ['author_id' => $author, 'body' => "Comentário {$n}"], $reporter);
    }

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->assertSee('Comentário 12')
        ->assertDontSee('Comentário 2')
        ->call('gotoPage', 2)
        ->assertSee('Comentário 2')
        ->assertDontSee('Comentário 12');
});

it('opens the detail with the reported content, media and reporter', function () {
    $author = Fx::appUser('Autor Detalhe');
    $reporter = Fx::appUser('Denunciante Detalhe');
    $id = reportedPost($author, Fx::post($author), $reporter, ['details' => 'Detalhes extras da denúncia']);

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->assertSee('Denúncia #'.$id)
        ->assertSee('Detalhes extras da denúncia')
        ->assertSee("/storage/v1/object/public/posts/{$author}/foto.jpg", false)
        ->assertSee('Autor Detalhe')
        ->assertSee('Denunciante Detalhe')
        ->assertSee('Remover conteúdo')
        ->assertSee('Suspender autor');
});

it('requires a note to resolve or dismiss', function (string $method) {
    $author = Fx::appUser();
    $id = reportedPost($author, Fx::post($author), Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->call($method)
        ->assertHasErrors(['actionNote' => 'required'])
        ->set('actionNote', 'ab')
        ->call($method)
        ->assertHasErrors(['actionNote' => 'min']);

    expect(reportStatus($id))->toBe('pending')
        ->and(AdminAuditLog::count())->toBe(0);
})->with(['resolve', 'dismiss', 'removeContent', 'suspendAuthor']);

it('resolves a report with a note and audits it', function () {
    $author = Fx::appUser();
    $id = reportedPost($author, $postId = Fx::post($author), Fx::appUser('Outro'));
    $admin = Fx::admin();

    Livewire::actingAs($admin)
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->set('actionNote', 'Já tratado pela equipe')
        ->call('resolve')
        ->assertHasNoErrors()
        ->assertSet('viewingId', null);

    expect(reportStatus($id))->toBe('resolved');

    $log = AdminAuditLog::where('action', 'report.resolve')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->target_type)->toBe('report')
        ->and($log->target_id)->toBe((string) $id)
        ->and($log->details['note'])->toBe('Já tratado pela equipe')
        ->and($log->details['target_id'])->toBe((string) $postId);
});

it('dismisses a report as reviewed without touching the content', function () {
    $author = Fx::appUser();
    $id = reportedPost($author, $postId = Fx::post($author), Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->set('actionNote', 'Denúncia improcedente')
        ->call('dismiss');

    expect(reportStatus($id))->toBe('reviewed')
        ->and(Fx::auditCount('report.dismiss'))->toBe(1)
        ->and(DB::connection('supabase')->table('posts')->where('id', $postId)->exists())->toBeTrue();
});

it('removes the reported content, cleans the storage and resolves the report', function () {
    Http::fake();
    config(['services.supabase.url' => 'http://supabase.test', 'services.supabase.service_role_key' => 'service-key']);

    $author = Fx::appUser();
    $postId = Fx::post($author, ['media_paths' => "{{$author}/foto.jpg}"]);
    $id = reportedPost($author, $postId, Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->set('actionNote', 'Violação das regras')
        ->call('removeContent');

    expect(DB::connection('supabase')->table('posts')->where('id', $postId)->exists())->toBeFalse()
        ->and(reportStatus($id))->toBe('resolved')
        ->and(Fx::auditCount('post.remove'))->toBe(1)
        ->and(Fx::auditCount('report.resolve'))->toBe(1);

    Http::assertSent(fn ($request) => $request->method() === 'DELETE'
        && str_ends_with($request->url(), '/storage/v1/object/posts')
        && $request['prefixes'] === ["{$author}/foto.jpg"]);
});

it('says so when the reported content no longer exists', function () {
    $author = Fx::appUser();
    $id = reportedPost($author, 888777, Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->assertSee('O conteúdo já foi removido do app')
        ->assertDontSee('Remover conteúdo')
        ->set('actionNote', 'Tentando remover mesmo assim')
        ->call('removeContent')
        ->assertDispatched('toast');

    expect(reportStatus($id))->toBe('pending')
        ->and(Fx::auditCount('post.remove'))->toBe(0);
});

it('suspends the author through account_flags and audits it', function () {
    $author = Fx::appUser('Autor Banido');
    $id = reportedPost($author, Fx::post($author), Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->set('actionNote', 'Reincidente')
        ->call('suspendAuthor');

    expect(DB::connection('supabase')->table('private.account_flags')->where('user_id', $author)->value('status'))->toBe('banned')
        ->and(DB::connection('supabase')->table('auth.users')->where('id', $author)->value('banned_until'))->not->toBeNull()
        ->and(reportStatus($id))->toBe('resolved')
        ->and(AdminAuditLog::where('action', 'user.suspend')->sole()->details['reason'])->toBe('Reincidente');
});

it('never suspends admin or moderator accounts', function () {
    $moderator = Fx::appUser('Moderadora', 'moderator');
    $id = reportedPost($moderator, Fx::post($moderator), Fx::appUser('Outro'));

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->assertDontSee('Suspender autor')
        ->set('actionNote', 'Tentativa')
        ->call('suspendAuthor')
        ->assertDispatched('toast');

    expect(DB::connection('supabase')->table('private.account_flags')->where('user_id', $moderator)->value('status'))->toBe('active')
        ->and(reportStatus($id))->toBe('pending');
});

it('uses the report snapshot as evidence for chat messages and offers no content removal', function () {
    $sender = Fx::appUser('Remetente Rude');
    $recipient = Fx::appUser('Destinatária');
    $messageId = Fx::message($sender, $recipient, 'Mensagem privada original');
    $id = Fx::report('message', $messageId, [
        'author_id' => $sender,
        'message_id' => $messageId,
        'type' => 'text',
        'content' => 'Texto guardado na denúncia',
    ], $recipient);

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->assertSee('Texto guardado na denúncia')
        ->assertDontSee('Mensagem privada original')
        ->assertDontSee('Remover conteúdo')
        ->assertSee('Suspender autor');
});

it('ignores a report that does not exist', function () {
    $component = Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->call('view', 99999999)
        ->assertDontSee('Denúncia #99999999')
        ->set('actionNote', 'Nota válida')
        ->call('resolve')
        ->assertDispatched('toast')
        ->assertSet('viewingId', null);

    expect(AdminAuditLog::count())->toBe(0);
});

it('shows a friendly message when the app database is unreachable', function () {
    config(['database.connections.supabase.port' => '1']);
    DB::purge('supabase');

    Livewire::actingAs(Fx::admin())
        ->test(ReportIndex::class)
        ->assertSet('connectionError', true)
        ->assertSee('Não foi possível carregar os dados do app');
});

it('allows only admins or managers to open the page', function () {
    $this->get(route('admin.reports.index'))->assertRedirect(route('login'));

    $this->actingAs(Fx::regularUser())->get(route('admin.reports.index'))->assertForbidden();

    $this->actingAs(Fx::admin())->get(route('admin.reports.index'))->assertOk();
});

it('refuses moderation actions from a non-admin even through the component', function () {
    $author = Fx::appUser();
    $id = reportedPost($author, Fx::post($author), Fx::appUser('Outro'));

    Livewire::actingAs(Fx::regularUser())
        ->test(ReportIndex::class)
        ->call('view', $id)
        ->set('actionNote', 'Tentando agir')
        ->call('resolve')
        ->assertForbidden();

    expect(reportStatus($id))->toBe('pending');
});
