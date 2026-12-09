<?php

use App\Livewire\Plans\PlanShow;
use App\Models\AdminAuditLog;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

function newShowPlan(int $weeks = 2): int
{
    return (int) DB::connection('supabase')->table('training_plans')->insertGetId([
        'title' => 'Plano Grade', 'description' => '', 'sport_type' => 'Corrida', 'weeks' => $weeks, 'level' => 'beginner',
    ]);
}

it('só deixa o administrador abrir a grade e dá 404 para plano inexistente', function () {
    $id = newShowPlan();

    $this->actingAs($this->adminUser())->get(route('admin.plans.show', $id))->assertOk()->assertSee('Plano Grade');
    $this->actingAs($this->adminUser())->get(route('admin.plans.show', 999999999))->assertNotFound();
    $this->actingAs($this->managerUser())->get(route('admin.plans.show', $id))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.plans.show', $id))->assertForbidden();
});

it('mostra a grade semana x dia com os treinos existentes', function () {
    $id = newShowPlan(3);
    $this->supabase()->table('training_plan_workouts')->insert([
        'training_plan_id' => $id, 'week_number' => 2, 'day_number' => 4, 'title' => 'Tiros Curtos', 'steps' => json_encode([['type' => 'warmup', 'duration_s' => 300]]),
    ]);

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->assertSee('Semana 3')->assertDontSee('Semana 4')->assertSee('Tiros Curtos')->assertSee('1 passo');
});

it('cria um treino com passos e audita', function () {
    $id = newShowPlan();

    Livewire::actingAs($admin = $this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 1, 3)->assertSet('showModal', true)
        ->set('title', 'Intervalado')
        ->set('steps', [
            ['type' => 'warmup', 'duration_s' => '300', 'distance_m' => '', 'target_pace_min_km' => ''],
            ['type' => 'work', 'duration_s' => '', 'distance_m' => '800', 'target_pace_min_km' => '6.5'],
            ['type' => 'rest', 'duration_s' => '', 'distance_m' => '', 'target_pace_min_km' => ''],
        ])
        ->call('save')->assertHasNoErrors()->assertSet('showModal', false);

    $row = $this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->first();
    expect([$row->week_number, $row->day_number, $row->title])->toBe([1, 3, 'Intervalado'])
        ->and(json_decode($row->steps, true))->toBe([
            ['type' => 'warmup', 'duration_s' => 300],
            ['type' => 'work', 'distance_m' => 800, 'target_pace_min_km' => 6.5],
            ['type' => 'rest'],
        ]);

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('training_plan_workout.create')->and($log->admin_id)->toBe($admin->id)->and($log->target_id)->toBe((string) $row->id);
});

it('edita o treino da mesma célula sem duplicar', function () {
    $id = newShowPlan();
    $this->supabase()->table('training_plan_workouts')->insert([
        'training_plan_id' => $id, 'week_number' => 1, 'day_number' => 2, 'title' => 'Antigo', 'steps' => json_encode([['type' => 'work', 'duration_s' => 60, 'target_pace_min_km' => 7.0]]),
    ]);

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 1, 2)
        ->assertSet('title', 'Antigo')
        ->assertSet('steps.0.duration_s', 60)
        ->set('title', 'Novo')->call('save')->assertHasNoErrors();

    expect($this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->count())->toBe(1);
    expect($this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->value('title'))->toBe('Novo');
    expect(AdminAuditLog::latest('id')->first()->action)->toBe('training_plan_workout.update');
});

it('cria dia de descanso com o atalho', function () {
    $id = newShowPlan();

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 2, 7)->call('makeRestDay')->call('save')->assertHasNoErrors();

    $row = $this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->first();
    expect($row->title)->toBe('Descanso')->and(json_decode($row->steps, true))->toBe([['type' => 'rest']]);
});

it('recusa entradas fora das regras do banco', function (string $title, array $steps, string $field) {
    $id = newShowPlan();

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 1, 1)->set('title', $title)->set('steps', $steps)->call('save')->assertHasErrors($field);

    expect($this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->count())->toBe(0);
})->with([
    'título vazio' => ['', [['type' => 'rest', 'duration_s' => '', 'distance_m' => '', 'target_pace_min_km' => '']], 'title'],
    'título longo' => [str_repeat('a', 256), [['type' => 'rest', 'duration_s' => '', 'distance_m' => '', 'target_pace_min_km' => '']], 'title'],
    'sem passos' => ['T', [], 'steps'],
    'tipo inválido' => ['T', [['type' => 'sprint', 'duration_s' => '10', 'distance_m' => '', 'target_pace_min_km' => '']], 'steps.0.type'],
    'passo de esforço sem duração nem distância' => ['T', [['type' => 'work', 'duration_s' => '', 'distance_m' => '', 'target_pace_min_km' => '']], 'steps.0.duration_s'],
    'duração negativa' => ['T', [['type' => 'work', 'duration_s' => '-3', 'distance_m' => '', 'target_pace_min_km' => '']], 'steps.0.duration_s'],
    'duração fracionada' => ['T', [['type' => 'work', 'duration_s' => '1.5', 'distance_m' => '', 'target_pace_min_km' => '']], 'steps.0.duration_s'],
    'distância absurda' => ['T', [['type' => 'work', 'duration_s' => '', 'distance_m' => '9999999', 'target_pace_min_km' => '']], 'steps.0.distance_m'],
    'ritmo não numérico' => ['T', [['type' => 'work', 'duration_s' => '60', 'distance_m' => '', 'target_pace_min_km' => 'rápido']], 'steps.0.target_pace_min_km'],
    'passos demais' => ['T', array_fill(0, 51, ['type' => 'rest', 'duration_s' => '', 'distance_m' => '', 'target_pace_min_km' => '']), 'steps'],
]);

it('não abre célula fora das semanas do plano nem dos 7 dias', function () {
    $id = newShowPlan(2);

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 3, 1)->assertSet('showModal', false)->assertDispatched('toast')
        ->call('editCell', 1, 8)->assertSet('showModal', false)
        ->call('editCell', 0, 1)->assertSet('showModal', false);
});

it('remove o treino e audita', function () {
    $id = newShowPlan();
    $this->supabase()->table('training_plan_workouts')->insert(['training_plan_id' => $id, 'week_number' => 1, 'day_number' => 5, 'title' => 'Sai']);

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 1, 5)->call('deleteWorkout');

    expect($this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->count())->toBe(0);
    expect(AdminAuditLog::latest('id')->first()->action)->toBe('training_plan_workout.delete');
});

it('trata remoção de treino inexistente sem erro', function () {
    $id = newShowPlan();

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 1, 1)->call('deleteWorkout')->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('adiciona e remove passos', function () {
    $id = newShowPlan();

    Livewire::actingAs($this->adminUser())->test(PlanShow::class, ['plan' => $id])
        ->call('editCell', 1, 1)->assertCount('steps', 1)
        ->call('addStep')->assertCount('steps', 2)
        ->call('removeStep', 0)->assertCount('steps', 1)->assertSet('steps.0.type', 'work');
});
