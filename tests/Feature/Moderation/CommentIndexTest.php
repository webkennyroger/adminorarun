<?php

use App\Livewire\Comments\CommentIndex;
use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\ModerationFixtures as Fx;
use Tests\Support\SupabaseTransaction;

uses(SupabaseTransaction::class);

function commentExists(int $id): bool
{
    return DB::connection('supabase')->table('comments')->where('id', $id)->exists();
}

it('lists comments on posts and activities, including replies', function () {
    $author = Fx::appUser('Autor do Post');
    $commenter = Fx::appUser('Comentarista Ativa');
    $postId = Fx::post($author);
    $parent = Fx::comment($commenter, $postId, ['body' => 'Comentário raiz']);
    Fx::comment($author, $postId, ['body' => 'Resposta ao comentário', 'parent_id' => $parent]);
    DB::connection('supabase')->table('comments')->insert([
        'user_id' => $commenter,
        'activity_id' => Fx::activity($author),
        'body' => 'Comentário em atividade',
    ]);

    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->assertOk()
        ->assertSee('Comentarista Ativa')
        ->assertSee('Comentário raiz')
        ->assertSee('Resposta ao comentário')
        ->assertSee('Comentário em atividade')
        ->assertSee('Post #'.$postId)
        ->assertSee('Atividade #');
});

it('shows a friendly empty state', function () {
    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->assertSee('Nenhum comentário encontrado');
});

it('filters by target, kind and search', function () {
    $user = Fx::appUser('Usuária Filtro');
    $postId = Fx::post($user);
    $parent = Fx::comment($user, $postId, ['body' => 'Comentário raiz']);
    Fx::comment($user, $postId, ['body' => 'Resposta aninhada', 'parent_id' => $parent]);
    Fx::comment($user, $postId, ['body' => 'Comentário com foto', 'media_path' => "{$user}/foto.jpg"]);
    DB::connection('supabase')->table('comments')->insert(['user_id' => $user, 'activity_id' => Fx::activity($user), 'body' => 'Elogio na atividade']);

    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->set('targetFilter', 'activity')
        ->assertSee('Elogio na atividade')
        ->assertDontSee('Comentário raiz')
        ->set('targetFilter', 'post')
        ->set('kindFilter', 'reply')
        ->assertSee('Resposta aninhada')
        ->assertDontSee('Comentário raiz')
        ->set('kindFilter', 'media')
        ->assertSee('Comentário com foto')
        ->assertSee("/storage/v1/object/public/comments/{$user}/foto.jpg", false)
        ->assertDontSee('Resposta aninhada')
        ->set('kindFilter', '')
        ->set('targetFilter', '')
        ->set('search', 'aninhada')
        ->assertSee('Resposta aninhada')
        ->assertDontSee('Comentário raiz');
});

it('paginates the list', function () {
    $user = Fx::appUser();
    $postId = Fx::post($user);

    foreach (range(1, 12) as $n) {
        Fx::comment($user, $postId, ['body' => "Mensagem {$n}"]);
    }

    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->assertSee('Mensagem 12')
        ->assertDontSee('Mensagem 2')
        ->call('gotoPage', 2)
        ->assertSee('Mensagem 2');
});

it('requires a reason to remove a comment', function () {
    $user = Fx::appUser();
    $id = Fx::comment($user, Fx::post($user));

    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->call('askRemoval', $id)
        ->call('confirmRemoval')
        ->assertHasErrors(['removalReason' => 'required']);

    expect(commentExists($id))->toBeTrue()
        ->and(AdminAuditLog::count())->toBe(0);
});

it('removes a comment with its replies and their photos, and audits the action', function () {
    Http::fake();
    config(['services.supabase.url' => 'http://supabase.test', 'services.supabase.service_role_key' => 'service-key']);

    $author = Fx::appUser();
    $replier = Fx::appUser('Quem Respondeu');
    $postId = Fx::post($author);
    $parent = Fx::comment($author, $postId, ['body' => 'Comentário ofensivo', 'media_path' => "{$author}/p.jpg"]);
    $reply = Fx::comment($replier, $postId, ['parent_id' => $parent, 'media_path' => "{$replier}/r.jpg"]);
    $admin = Fx::admin();

    Livewire::actingAs($admin)
        ->test(CommentIndex::class)
        ->call('askRemoval', $parent)
        ->set('removalReason', 'Ofensa a outro usuário')
        ->call('confirmRemoval')
        ->assertHasNoErrors()
        ->assertSet('removalId', null);

    expect(commentExists($parent))->toBeFalse()
        ->and(commentExists($reply))->toBeFalse();

    $log = AdminAuditLog::where('action', 'comment.remove')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->target_id)->toBe((string) $parent)
        ->and($log->details['reason'])->toBe('Ofensa a outro usuário')
        ->and($log->details['author_id'])->toBe($author);

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/storage/v1/object/comments')
        && collect($request['prefixes'])->sort()->values()->all() === collect(["{$author}/p.jpg", "{$replier}/r.jpg"])->sort()->values()->all());
});

it('handles a comment that does not exist anymore', function () {
    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->call('askRemoval', 99999999)
        ->set('removalReason', 'Motivo qualquer')
        ->call('confirmRemoval')
        ->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('shows a friendly message when the app database is unreachable', function () {
    config(['database.connections.supabase.port' => '1']);
    DB::purge('supabase');

    Livewire::actingAs(Fx::admin())
        ->test(CommentIndex::class)
        ->assertSet('connectionError', true)
        ->assertSee('Não foi possível carregar os dados do app');
});

it('allows only admins or managers', function () {
    $this->get(route('admin.comments.index'))->assertRedirect(route('login'));
    $this->actingAs(Fx::regularUser())->get(route('admin.comments.index'))->assertForbidden();
    $this->actingAs(Fx::admin())->get(route('admin.comments.index'))->assertOk();

    $user = Fx::appUser();
    $id = Fx::comment($user, Fx::post($user));

    Livewire::actingAs(Fx::regularUser())
        ->test(CommentIndex::class)
        ->call('askRemoval', $id)
        ->assertForbidden();

    expect(commentExists($id))->toBeTrue();
});
