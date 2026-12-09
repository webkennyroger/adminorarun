<?php

use App\Livewire\Activities\ActivityList;
use App\Models\AdminAuditLog;
use App\Models\Supabase\Activity;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\ModerationFixtures as Fx;
use Tests\Support\SupabaseTransaction;

uses(SupabaseTransaction::class);

function activityExists(int $id): bool
{
    return DB::connection('supabase')->table('activities')->where('id', $id)->exists();
}

it('lists activities with the author, sport and privacy', function () {
    $author = Fx::appUser('Atleta Teste');
    Fx::activity($author, ['title' => 'Longão de domingo', 'distance_m' => 21097, 'duration_s' => 6300]);

    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
        ->assertOk()
        ->assertSee('Atleta Teste')
        ->assertSee('Longão de domingo')
        ->assertSee('21,10 km')
        ->assertSee('01:45:00')
        ->assertSee('Pública');
});

it('shows a friendly empty state', function () {
    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
        ->assertSee('Nenhuma atividade encontrada');
});

it('filters by sport, visibility, user and text', function () {
    $ana = Fx::appUser('Ana Corredora');
    $bia = Fx::appUser('Bia Ciclista');
    Fx::activity($ana, ['title' => 'Corrida no parque']);
    Fx::activity($bia, ['title' => 'Pedal na serra', 'sport_type' => 'cycling', 'privacy' => 'private']);

    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
        ->set('sportFilter', 'cycling')
        ->assertSee('Pedal na serra')
        ->assertDontSee('Corrida no parque')
        ->set('sportFilter', '')
        ->set('privacyFilter', 'public')
        ->assertSee('Corrida no parque')
        ->assertDontSee('Pedal na serra')
        ->set('privacyFilter', '')
        ->set('userSearch', 'Bia')
        ->assertSee('Pedal na serra')
        ->assertDontSee('Corrida no parque')
        ->set('userSearch', '')
        ->set('search', 'parque')
        ->assertSee('Corrida no parque')
        ->assertDontSee('Pedal na serra');
});

it('paginates the list', function () {
    $author = Fx::appUser();

    foreach (range(1, 12) as $n) {
        Fx::activity($author, ['title' => "Treino {$n}"]);
    }

    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
        ->assertSee('Treino 12')
        ->assertDontSee('Treino 2')
        ->call('gotoPage', 2)
        ->assertSee('Treino 2');
});

it('never reads the route columns', function () {
    $author = Fx::appUser();
    $id = Fx::activity($author, ['title' => 'Com trajeto']);
    DB::connection('supabase')->table('activities')->where('id', $id)->update(['route' => json_encode([
        'points' => [['lat' => -27.5, 'lng' => -48.5, 't' => 1764860000], ['lat' => -27.51, 'lng' => -48.51, 't' => 1764860060]],
    ])]);

    $queries = [];
    DB::connection('supabase')->listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
        ->assertSee('Com trajeto')
        ->call('view', $id)
        ->assertSee('Com trajeto')
        ->assertDontSee('-48.5');

    expect(Activity::query()->find($id)->getAttributes())->not->toHaveKeys(['route', 'route_preview']);

    foreach ($queries as $sql) {
        expect($sql)->not->toMatch('/select\s+\*|"activities"\."\*"|[".]route(_preview)?"/i');
    }
});

it('requires a reason to remove an activity', function () {
    $id = Fx::activity(Fx::appUser());

    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
        ->call('askRemoval', $id)
        ->call('confirmRemoval')
        ->assertHasErrors(['removalReason' => 'required']);

    expect(activityExists($id))->toBeTrue()
        ->and(AdminAuditLog::count())->toBe(0);
});

it('removes an activity and audits the action', function () {
    $author = Fx::appUser();
    $id = Fx::activity($author, ['title' => 'Atividade suspeita']);
    $admin = Fx::admin();

    Livewire::actingAs($admin)
        ->test(ActivityList::class)
        ->call('askRemoval', $id)
        ->set('removalReason', 'Atividade falsa')
        ->call('confirmRemoval')
        ->assertHasNoErrors()
        ->assertSet('removalId', null);

    expect(activityExists($id))->toBeFalse();

    $log = AdminAuditLog::where('action', 'activity.remove')->sole();
    expect($log->admin_id)->toBe($admin->id)
        ->and($log->target_id)->toBe((string) $id)
        ->and($log->details['reason'])->toBe('Atividade falsa')
        ->and($log->details['author_id'])->toBe($author);
});

it('handles an activity that does not exist anymore', function () {
    Livewire::actingAs(Fx::admin())
        ->test(ActivityList::class)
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
        ->test(ActivityList::class)
        ->assertSet('connectionError', true)
        ->assertSee('Não foi possível carregar os dados do app');
});

it('allows only admins or managers', function () {
    $this->get(route('admin.activities.index'))->assertRedirect(route('login'));
    $this->actingAs(Fx::regularUser())->get(route('admin.activities.index'))->assertForbidden();
    $this->actingAs(Fx::admin())->get(route('admin.activities.index'))->assertOk();

    $id = Fx::activity(Fx::appUser());

    Livewire::actingAs(Fx::regularUser())
        ->test(ActivityList::class)
        ->call('askRemoval', $id)
        ->assertForbidden();

    expect(activityExists($id))->toBeTrue();
});
