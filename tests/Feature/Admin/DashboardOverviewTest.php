<?php

use App\Livewire\Dashboard\Overview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithSupabase;

uses(InteractsWithSupabase::class);

test('the dashboard shows the app numbers read from Supabase', function () {
    $db = DB::connection('supabase');
    $before = Livewire::actingAs(User::factory()->create())->test(Overview::class)->get('stats');

    $recent = $this->createAppUser('recente@example.com', ['last_sign_in_at' => now()->subDay()->toDateTimeString()]);
    $this->createAppUser('vinte-dias@example.com', [
        'last_sign_in_at' => now()->subDays(20)->toDateTimeString(),
        'created_at' => now()->subDays(20)->toDateTimeString(),
    ]);
    $this->createAppUser('antigo@example.com', ['created_at' => now()->subDays(60)->toDateTimeString()]);

    $db->table('activities')->insert(['user_id' => $recent, 'sport_type' => 'run']);
    $db->table('posts')->insert(['user_id' => $recent, 'content' => 'Bom dia']);
    $db->table('clubs')->insert(['name' => 'Corredores', 'city' => 'SP', 'state' => 'SP', 'category' => 'Corrida', 'creator_id' => $recent]);
    $db->table('clubs')->insert(['name' => 'Apagado', 'city' => 'SP', 'state' => 'SP', 'category' => 'Corrida', 'creator_id' => $recent, 'deleted_at' => now()]);
    $this->createReportAgainst($recent, null, 'Spam');
    $this->createReportAgainst($recent, null, 'Outro', 'resolved');

    $stats = Livewire::actingAs(User::factory()->create())->test(Overview::class)
        ->assertSet('unavailable', false)
        ->assertSee('Usuários do app')
        ->get('stats');

    expect($stats['users'] - $before['users'])->toBe(3)
        ->and($stats['active_7d'] - $before['active_7d'])->toBe(1)
        ->and($stats['new_30d'] - $before['new_30d'])->toBe(2)
        ->and($stats['new_7d'] - $before['new_7d'])->toBe(1)
        ->and($stats['activities'] - $before['activities'])->toBe(1)
        ->and($stats['posts'] - $before['posts'])->toBe(1)
        ->and($stats['clubs'] - $before['clubs'])->toBe(1)
        ->and($stats['open_reports'] - $before['open_reports'])->toBe(1);
});

test('the sign-up chart has one point per day of the last 30 days, with zeros filled in', function () {
    $this->createAppUser('hoje@example.com');

    $component = Livewire::actingAs(User::factory()->create())->test(Overview::class);
    $values = $component->get('chartValues');

    expect($component->get('chartLabels'))->toHaveCount(30)
        ->and($values)->toHaveCount(30)
        ->and(array_sum($values))->toBeGreaterThanOrEqual(1)
        ->and(end($values))->toBeGreaterThanOrEqual(1);
});

test('the dashboard page renders for an administrator', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeLivewire(Overview::class);
});

test('the dashboard shows a friendly warning when Supabase is unreachable', function () {
    DB::connection('supabase')->rollBack();
    config(['database.connections.supabase.port' => 1, 'database.connections.supabase.options' => [PDO::ATTR_TIMEOUT => 2]]);
    DB::purge('supabase');

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Banco do app indisponível')
        ->assertDontSee('Usuários do app');
});
