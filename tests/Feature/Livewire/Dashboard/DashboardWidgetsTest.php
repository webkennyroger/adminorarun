<?php

use App\Livewire\Dashboard\Recent;
use App\Livewire\Dashboard\Stats\Stats;
use App\Livewire\Dashboard\UserGrowthChart;
use App\Models\Activity;
use App\Models\Report;
use App\Models\Support;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function makeAdmin(): User
{
    $admin = User::factory()->create();
    $admin->profile()->update(['role' => 'admin']);

    return $admin;
}

test('Stats widget counts users, plans, activities and pending work from the database', function () {
    $admin = makeAdmin();

    // 2 premium (non-free) users, 3 free users (explicit 'free' plan), admin itself has no profile plan set (free by default)
    User::factory()->create()->profile()->update(['plan' => 'pro']);
    User::factory()->create()->profile()->update(['plan' => 'pro']);
    User::factory()->create()->profile()->update(['plan' => 'free']);
    User::factory()->create()->profile()->update(['plan' => 'free']);
    User::factory()->create()->profile()->update(['plan' => 'free']);

    Report::create(['reporter_id' => $admin->id, 'reason' => 'Spam', 'status' => 'pending']);
    Report::create(['reporter_id' => $admin->id, 'reason' => 'Ofensa', 'status' => 'resolved']);
    Support::factory()->create(['status' => 'open']);
    Support::factory()->create(['status' => 'closed']);
    Activity::factory()->count(2)->create();

    $totalUsers = User::count();

    Livewire::actingAs($admin)
        ->test(Stats::class)
        ->assertOk()
        ->assertSet('totalUsers', $totalUsers)
        ->assertSet('premiumUsers', 2)
        ->assertSet('freeUsers', $totalUsers - 2)
        ->assertSet('totalActivities', 2)
        ->assertSet('pendingReports', 1)
        ->assertSet('openTickets', 1)
        ->assertSee('Status do sistema')
        ->assertSee('Com pendências');
});

test('Stats widget shows the ready state when nothing is pending', function () {
    Livewire::actingAs(makeAdmin())
        ->test(Stats::class)
        ->assertSet('pendingReports', 0)
        ->assertSet('openTickets', 0)
        ->assertSee('Pronto');
});

test('UserGrowthChart widget computes current period counts and chart series for users and activities', function () {
    $admin = makeAdmin();

    $now = Carbon::now();
    User::factory()->count(3)->create(['created_at' => $now]);
    Activity::factory()->count(2)->create(['created_at' => $now]);

    $totalUsers = User::count();
    $currentMonthUsers = User::whereMonth('created_at', $now->month)
        ->whereYear('created_at', $now->year)
        ->count();

    $component = Livewire::actingAs($admin)
        ->test(UserGrowthChart::class)
        ->assertOk()
        ->assertSet('totalUsers', $totalUsers)
        ->assertSet('currentPeriodUsers', $currentMonthUsers)
        ->assertSet('totalActivities', 2);

    expect($component->get('chartLabels'))->toHaveCount(12);
    expect($component->get('usersChartValues'))->toHaveCount(12);
    expect($component->get('activitiesChartValues'))->toHaveCount(12);
    // Today's bucket (last element) should reflect the rows created "now".
    expect(array_sum($component->get('usersChartValues')))->toBeGreaterThanOrEqual(3);
    expect(array_sum($component->get('activitiesChartValues')))->toBe(2);
});

test('UserGrowthChart widget switches the period and ignores unknown periods', function () {
    $component = Livewire::actingAs(makeAdmin())
        ->test(UserGrowthChart::class)
        ->call('setPeriod', 'yearly')
        ->assertSet('period', 'yearly');

    expect($component->get('chartLabels'))->toHaveCount(12);

    $component->call('setPeriod', 'weekly')->assertSet('period', 'yearly');
});

test('Recent widget lists pending reports and the latest users with links', function () {
    $admin = makeAdmin();
    $reporter = User::factory()->create(['name' => 'Joana Denunciante']);

    Report::create(['reporter_id' => $reporter->id, 'reason' => 'Conteudo improprio', 'status' => 'pending']);
    Report::create(['reporter_id' => $reporter->id, 'reason' => 'Ja resolvida', 'status' => 'resolved']);

    Livewire::actingAs($admin)
        ->test(Recent::class)
        ->assertOk()
        ->assertSee('Conteudo improprio')
        ->assertDontSee('Ja resolvida')
        ->assertSee('Joana Denunciante')
        ->assertSee(route('users.show', $reporter->id));
});

test('the dashboard no longer renders the template demo widgets', function () {
    $this->actingAs(makeAdmin())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Status do sistema')
        ->assertDontSee('Principais países')
        ->assertDontSee('Instagram');
});
