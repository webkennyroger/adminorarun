<?php

use App\Livewire\Stories\StoryIndex;
use App\Models\AdminAuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\ModerationFixtures as Fx;
use Tests\Support\SupabaseTransaction;

uses(SupabaseTransaction::class);

function storyExists(int $id): bool
{
    return DB::connection('supabase')->table('stories')->where('id', $id)->exists();
}

function expiredStory(string $userId): int
{
    return DB::connection('supabase')->table('stories')->insertGetId([
        'user_id' => $userId,
        'media_path' => "{$userId}/velho.jpg",
        'media_type' => 'image',
        'created_at' => now()->subDays(3),
        'expires_at' => now()->subDays(2),
    ]);
}

it('lists active stories by default with the media from the stories bucket', function () {
    $author = Fx::appUser('Autora de Story');
    $active = Fx::story($author);
    expiredStory($author);
    $path = DB::connection('supabase')->table('stories')->where('id', $active)->value('media_path');

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->assertOk()
        ->assertSee('Autora de Story')
        ->assertSee("/storage/v1/object/public/stories/{$path}", false)
        ->assertDontSee("{$author}/velho.jpg", false)
        ->assertSee('Ativos (1)')
        ->assertSee('Expirados (1)');
});

it('filters expired stories and all stories', function () {
    $author = Fx::appUser();
    $active = Fx::story($author);
    expiredStory($author);
    $activePath = DB::connection('supabase')->table('stories')->where('id', $active)->value('media_path');

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->set('statusFilter', 'expired')
        ->assertSee("{$author}/velho.jpg", false)
        ->assertDontSee($activePath, false)
        ->set('statusFilter', 'all')
        ->assertSee("{$author}/velho.jpg", false)
        ->assertSee($activePath, false);
});

it('searches by author', function () {
    $ana = Fx::appUser('Ana Storyteller');
    $bia = Fx::appUser('Bia Fotógrafa');
    Fx::story($ana);
    Fx::story($bia);

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->set('search', 'Bia')
        ->assertSee('Bia Fotógrafa')
        ->assertDontSee('Ana Storyteller');
});

it('shows a friendly empty state and paginates', function () {
    $component = Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->assertSee('Nenhum story encontrado');

    $author = Fx::appUser('Muitos Stories');
    foreach (range(1, 12) as $n) {
        Fx::story($author, ['media_path' => "{$author}/story-{$n}.jpg"]);
    }

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->assertSee('story-12.jpg', false)
        ->assertDontSee('story-2.jpg', false)
        ->call('gotoPage', 2)
        ->assertSee('story-2.jpg', false);
});

it('requires a reason to remove a story', function () {
    $id = Fx::story(Fx::appUser());

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->call('askRemoval', $id)
        ->call('confirmRemoval')
        ->assertHasErrors(['removalReason' => 'required']);

    expect(storyExists($id))->toBeTrue()
        ->and(AdminAuditLog::count())->toBe(0);
});

it('removes the story from the database and from the storage, and audits it', function () {
    Http::fake();
    config(['services.supabase.url' => 'http://supabase.test', 'services.supabase.service_role_key' => 'service-key']);

    $author = Fx::appUser();
    $id = Fx::story($author, ['media_path' => "{$author}/story.jpg"]);
    $admin = Fx::admin();

    Livewire::actingAs($admin)
        ->test(StoryIndex::class)
        ->call('askRemoval', $id)
        ->set('removalReason', 'Nudez não permitida')
        ->call('confirmRemoval')
        ->assertHasNoErrors()
        ->assertSet('removalId', null);

    expect(storyExists($id))->toBeFalse();

    $log = AdminAuditLog::where('action', 'story.remove')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->target_id)->toBe((string) $id)
        ->and($log->details['reason'])->toBe('Nudez não permitida')
        ->and($log->details['storage_failed'])->toBeFalse();

    Http::assertSent(fn ($request) => $request->method() === 'DELETE'
        && str_ends_with($request->url(), '/storage/v1/object/stories')
        && $request['prefixes'] === ["{$author}/story.jpg"]);
});

it('handles a story that does not exist anymore', function () {
    Http::fake();

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->call('askRemoval', 99999999)
        ->set('removalReason', 'Motivo qualquer')
        ->call('confirmRemoval')
        ->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
    Http::assertNothingSent();
});

it('shows a friendly message when the app database is unreachable', function () {
    config(['database.connections.supabase.port' => '1']);
    DB::purge('supabase');

    Livewire::actingAs(Fx::admin())
        ->test(StoryIndex::class)
        ->assertSet('connectionError', true)
        ->assertSee('Não foi possível carregar os dados do app');
});

it('allows only admins or managers', function () {
    $this->get(route('admin.stories.index'))->assertRedirect(route('login'));
    $this->actingAs(Fx::regularUser())->get(route('admin.stories.index'))->assertForbidden();
    $this->actingAs(Fx::admin())->get(route('admin.stories.index'))->assertOk();

    $id = Fx::story(Fx::appUser());

    Livewire::actingAs(Fx::regularUser())
        ->test(StoryIndex::class)
        ->call('askRemoval', $id)
        ->assertForbidden();

    expect(storyExists($id))->toBeTrue();
});
