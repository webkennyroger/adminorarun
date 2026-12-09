<?php

use App\Livewire\Feed\FeedIndex;
use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\ModerationFixtures as Fx;
use Tests\Support\SupabaseTransaction;

uses(SupabaseTransaction::class);

function postExists(int $id): bool
{
    return DB::connection('supabase')->table('posts')->where('id', $id)->exists();
}

it('lists posts and polls with the author and the counters', function () {
    $author = Fx::appUser('Autora do Feed');
    $voter = Fx::appUser('Votante');
    $postId = Fx::post($author, ['title' => 'Dica de treino', 'content' => 'Alongue sempre']);
    Fx::comment($voter, $postId);
    $pollId = Fx::poll($author, 'Qual treino hoje?');
    Fx::pollVote($voter, $pollId);

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->assertOk()
        ->assertSee('Autora do Feed')
        ->assertSee('Dica de treino')
        ->assertSee('Alongue sempre')
        ->assertSee('Qual treino hoje?')
        ->assertSee('Enquete');
});

it('shows a friendly empty state', function () {
    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->assertSee('Nenhuma publicação encontrada');
});

it('filters by type, scope and search', function () {
    $author = Fx::appUser('Ana Moderada');
    Fx::post($author, ['content' => 'Post da timeline']);
    Fx::post($author, ['content' => 'Post da comunidade', 'scope' => 'community']);
    Fx::poll($author, 'Enquete da timeline');

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->set('typeFilter', 'poll')
        ->assertSee('Enquete da timeline')
        ->assertDontSee('Post da timeline')
        ->set('typeFilter', '')
        ->set('scopeFilter', 'community')
        ->assertSee('Post da comunidade')
        ->assertDontSee('Post da timeline')
        ->set('scopeFilter', '')
        ->set('search', 'timeline')
        ->assertSee('Post da timeline')
        ->assertDontSee('Post da comunidade')
        ->set('search', 'Ana Moder')
        ->assertSee('Post da comunidade');
});

it('paginates and clamps the page size to the allowed options', function () {
    $author = Fx::appUser();

    foreach (range(1, 12) as $n) {
        Fx::post($author, ['content' => "Publicação número {$n}"]);
    }

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->assertSee('Publicação número 12')
        ->assertDontSee('Publicação número 2')
        ->call('gotoPage', 2)
        ->assertSee('Publicação número 2')
        ->set('perPage', 100000)
        ->assertSet('perPage', 10);
});

it('shows poll options with their vote counts in the detail', function () {
    $author = Fx::appUser('Autor da Enquete');
    $pollId = Fx::poll($author, 'Qual treino?', ['Corrida', 'Pedal']);
    Fx::pollVote(Fx::appUser('Votante Um'), $pollId);
    Fx::pollVote(Fx::appUser('Votante Dois'), $pollId);

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->call('view', $pollId)
        ->assertSee('Corrida')
        ->assertSee('Pedal')
        ->assertSee('2 votos')
        ->assertSee('Total: 2 voto(s)');
});

it('requires a reason to remove a post', function () {
    $postId = Fx::post(Fx::appUser());

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->call('askRemoval', $postId)
        ->assertSee('Motivo (obrigatório)')
        ->call('confirmRemoval')
        ->assertHasErrors(['removalReason' => 'required'])
        ->set('removalReason', 'x')
        ->call('confirmRemoval')
        ->assertHasErrors(['removalReason' => 'min']);

    expect(postExists($postId))->toBeTrue()
        ->and(AdminAuditLog::count())->toBe(0);
});

it('removes a post with its comments, cleans the storage and audits the action', function () {
    Http::fake();
    config(['services.supabase.url' => 'http://supabase.test', 'services.supabase.service_role_key' => 'service-key']);

    $author = Fx::appUser();
    $postId = Fx::post($author, ['media_paths' => "{{$author}/a.jpg,{$author}/b.mp4}"]);
    $commenter = Fx::appUser('Comentarista');
    $commentId = Fx::comment($commenter, $postId, ['media_path' => "{$commenter}/c.jpg"]);
    $admin = Fx::admin();

    Livewire::actingAs($admin)
        ->test(FeedIndex::class)
        ->call('askRemoval', $postId)
        ->set('removalReason', 'Spam comercial')
        ->call('confirmRemoval')
        ->assertHasNoErrors()
        ->assertSet('removalId', null)
        ->assertDispatched('toast');

    expect(postExists($postId))->toBeFalse()
        ->and(DB::connection('supabase')->table('comments')->where('id', $commentId)->exists())->toBeFalse();

    $log = AdminAuditLog::where('action', 'post.remove')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->target_type)->toBe('post')
        ->and($log->target_id)->toBe((string) $postId)
        ->and($log->details['reason'])->toBe('Spam comercial')
        ->and($log->details['author_id'])->toBe($author)
        ->and($log->details['excerpt'])->toContain('Texto do post de teste');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/storage/v1/object/posts')
        && $request['prefixes'] === ["{$author}/a.jpg", "{$author}/b.mp4"]);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/storage/v1/object/comments')
        && $request['prefixes'] === ["{$commenter}/c.jpg"]);
});

it('still removes the post and flags the audit when the storage is unavailable', function () {
    Http::fake(['*' => Http::response('erro', 500)]);
    config(['services.supabase.url' => 'http://supabase.test', 'services.supabase.service_role_key' => 'service-key']);

    $author = Fx::appUser();
    $postId = Fx::post($author, ['media_paths' => "{{$author}/a.jpg}"]);

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->call('askRemoval', $postId)
        ->set('removalReason', 'Conteúdo impróprio')
        ->call('confirmRemoval')
        ->assertDispatched('toast');

    expect(postExists($postId))->toBeFalse()
        ->and(AdminAuditLog::where('action', 'post.remove')->sole()->details['storage_failed'])->toBeTrue();
});

it('handles a post that does not exist anymore', function () {
    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->call('askRemoval', 99999999)
        ->set('removalReason', 'Motivo qualquer')
        ->call('confirmRemoval')
        ->assertDispatched('toast')
        ->call('view', 99999999)
        ->assertSet('viewingId', null);

    expect(AdminAuditLog::count())->toBe(0);
});

it('shows a friendly message when the app database is unreachable', function () {
    config(['database.connections.supabase.port' => '1']);
    DB::purge('supabase');

    Livewire::actingAs(Fx::admin())
        ->test(FeedIndex::class)
        ->assertSet('connectionError', true)
        ->assertSee('Não foi possível carregar os dados do app');
});

it('allows only admins or managers', function () {
    $this->get(route('admin.feed.index'))->assertRedirect(route('login'));
    $this->actingAs(Fx::regularUser())->get(route('admin.feed.index'))->assertForbidden();
    $this->actingAs(Fx::admin())->get(route('admin.feed.index'))->assertOk();

    $postId = Fx::post(Fx::appUser());

    Livewire::actingAs(Fx::regularUser())
        ->test(FeedIndex::class)
        ->call('askRemoval', $postId)
        ->assertForbidden();

    expect(postExists($postId))->toBeTrue();
});
