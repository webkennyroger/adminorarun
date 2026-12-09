<?php

use App\Livewire\Plans\PlanIndex;
use App\Models\AdminAuditLog;
use App\Models\User;
use Livewire\Livewire;
use Tests\Concerns\TransactsSupabase;

uses(TransactsSupabase::class);

function newTrainingPlan(array $overrides = []): int
{
    return (int) DB::connection('supabase')->table('training_plans')->insertGetId($overrides + [
        'title' => 'Plano de Teste',
        'description' => 'Descrição',
        'sport_type' => 'Corrida',
        'weeks' => 4,
        'level' => 'beginner',
    ]);
}

function fillPlanForm($component, array $overrides = [])
{
    foreach ($overrides + [
        'title' => 'Meia Maratona',
        'description' => 'Plano de 12 semanas.',
        'sport_type' => 'Corrida',
        'weeks' => 12,
        'level' => 'advanced',
    ] as $key => $value) {
        $component->set($key, $value);
    }

    return $component;
}

it('só deixa o administrador abrir a tela', function () {
    $this->actingAs($this->adminUser())->get(route('admin.plans.index'))->assertOk();
    $this->actingAs($this->managerUser())->get(route('admin.plans.index'))->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.plans.index'))->assertForbidden();
});

it('lista planos com contagem de treinos e inscritos, e busca', function () {
    $plan = newTrainingPlan(['title' => 'Plano Alfa']);
    newTrainingPlan(['title' => 'Plano Beta', 'sport_type' => 'Ciclismo']);
    $this->supabase()->table('training_plan_workouts')->insert(['training_plan_id' => $plan, 'week_number' => 1, 'day_number' => 1, 'title' => 'T1']);
    $this->supabase()->table('training_plan_enrollments')->insert([
        ['user_id' => $this->appUser(), 'training_plan_id' => $plan, 'status' => 'active'],
        ['user_id' => $this->appUser(), 'training_plan_id' => $plan, 'status' => 'completed'],
    ]);

    Livewire::actingAs($this->adminUser())->test(PlanIndex::class)
        ->assertSee('Plano Alfa')->assertSee('Plano Beta')->assertSee('(1 ativos)')
        ->set('search', 'ciclismo')->assertSee('Plano Beta')->assertDontSee('Plano Alfa')
        ->set('search', 'alfa')->assertSee('Plano Alfa')->assertDontSee('Plano Beta');
});

it('cria um plano e audita', function () {
    $component = Livewire::actingAs($admin = $this->adminUser())->test(PlanIndex::class)->call('create')->assertSet('showModal', true);
    fillPlanForm($component)->call('save')->assertHasNoErrors()->assertSet('showModal', false);

    $row = $this->supabase()->table('training_plans')->where('title', 'Meia Maratona')->first();
    expect($row->weeks)->toBe(12)->and($row->level)->toBe('advanced');

    $log = AdminAuditLog::latest('id')->first();
    expect($log->action)->toBe('training_plan.create')->and($log->target_id)->toBe((string) $row->id)->and($log->admin_id)->toBe($admin->id);
});

it('recusa entradas fora das regras do banco', function (array $input, string $field) {
    newTrainingPlan(['title' => 'Já Existe']);
    $before = $this->supabase()->table('training_plans')->count();

    $component = Livewire::actingAs($this->adminUser())->test(PlanIndex::class)->call('create');
    fillPlanForm($component, $input)->call('save')->assertHasErrors($field);

    expect($this->supabase()->table('training_plans')->count())->toBe($before);
})->with([
    'título vazio' => [['title' => ''], 'title'],
    'título duplicado' => [['title' => 'Já Existe'], 'title'],
    'título longo' => [['title' => str_repeat('a', 256)], 'title'],
    'modalidade vazia' => [['sport_type' => ''], 'sport_type'],
    'modalidade longa' => [['sport_type' => str_repeat('a', 101)], 'sport_type'],
    'semanas zero' => [['weeks' => 0], 'weeks'],
    'semanas acima de 52' => [['weeks' => 53], 'weeks'],
    'semanas fracionadas' => [['weeks' => '2.5'], 'weeks'],
    'nível inválido' => [['level' => 'expert'], 'level'],
    'descrição longa' => [['description' => str_repeat('a', 2001)], 'description'],
]);

it('edita o plano e permite manter o próprio título', function () {
    $id = newTrainingPlan(['title' => 'Plano Velho']);

    Livewire::actingAs($this->adminUser())->test(PlanIndex::class)
        ->call('edit', $id)->assertSet('title', 'Plano Velho')->assertSet('weeks', 4)
        ->set('weeks', 6)->call('save')->assertHasNoErrors();

    expect($this->supabase()->table('training_plans')->find($id)->weeks)->toBe(6);
    expect(AdminAuditLog::where('action', 'training_plan.update')->first()->details)->toBe(['weeks' => 6]);
});

it('não deixa reduzir as semanas abaixo do último treino cadastrado', function () {
    $id = newTrainingPlan(['weeks' => 4]);
    $this->supabase()->table('training_plan_workouts')->insert(['training_plan_id' => $id, 'week_number' => 4, 'day_number' => 2, 'title' => 'Longão']);

    Livewire::actingAs($this->adminUser())->test(PlanIndex::class)
        ->call('edit', $id)->set('weeks', 3)->call('save')->assertHasErrors('weeks');

    expect($this->supabase()->table('training_plans')->find($id)->weeks)->toBe(4);
});

it('exclui plano sem inscritos junto com os treinos e audita', function () {
    $id = newTrainingPlan();
    $this->supabase()->table('training_plan_workouts')->insert(['training_plan_id' => $id, 'week_number' => 1, 'day_number' => 1, 'title' => 'T1']);

    Livewire::actingAs($this->adminUser())->test(PlanIndex::class)
        ->call('confirmDelete', $id)->assertSee('Excluir plano')->call('delete');

    expect($this->supabase()->table('training_plans')->where('id', $id)->exists())->toBeFalse();
    expect($this->supabase()->table('training_plan_workouts')->where('training_plan_id', $id)->exists())->toBeFalse();
    expect(AdminAuditLog::where('action', 'training_plan.delete')->first()->details)->toMatchArray(['workouts' => 1]);
});

it('recusa excluir plano com inscritos', function () {
    $id = newTrainingPlan();
    $this->supabase()->table('training_plan_enrollments')->insert(['user_id' => $this->appUser(), 'training_plan_id' => $id]);

    Livewire::actingAs($this->adminUser())->test(PlanIndex::class)
        ->call('confirmDelete', $id)->call('delete')->assertDispatched('toast');

    expect($this->supabase()->table('training_plans')->where('id', $id)->exists())->toBeTrue();
    expect(AdminAuditLog::count())->toBe(0);
});

it('trata plano inexistente sem erro', function () {
    Livewire::actingAs($this->adminUser())->test(PlanIndex::class)
        ->call('edit', 999999999)->assertSet('showModal', false)->assertDispatched('toast')
        ->call('confirmDelete', 999999999)->call('delete')->assertDispatched('toast');

    expect(AdminAuditLog::count())->toBe(0);
});

it('bloqueia o gerente nas ações do componente', function () {
    Livewire::actingAs($this->managerUser())->test(PlanIndex::class)->assertForbidden();
});
