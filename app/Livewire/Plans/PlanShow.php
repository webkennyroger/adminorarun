<?php

namespace App\Livewire\Plans;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\TrainingPlan;
use App\Models\Supabase\TrainingPlanWorkout;
use App\Support\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Grade semana x dia dos treinos de um plano (public.training_plan_workouts). Cada treino tem um título
 * e uma lista de passos (steps); um dia de descanso é um treino com um único passo "rest".
 */
class PlanShow extends Component
{
    use ManagesCatalog;

    public int $planId;

    public bool $showModal = false;

    public ?int $week = null;

    public ?int $day = null;

    public string $title = '';

    /** @var array<int, array{type: string, duration_s: string|int|null, distance_m: string|int|null, target_pace_min_km: string|float|null}> */
    public array $steps = [];

    public function mount(int $plan): void
    {
        $this->planId = TrainingPlan::findOrFail($plan)->id;
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'steps' => ['required', 'array', 'min:1', 'max:50'],
            'steps.*.type' => ['required', Rule::in(array_keys(TrainingPlanWorkout::STEP_TYPES))],
            'steps.*.duration_s' => ['nullable', 'integer', 'between:1,86400'],
            'steps.*.distance_m' => ['nullable', 'integer', 'between:1,200000'],
            'steps.*.target_pace_min_km' => ['nullable', 'numeric', 'between:1,60'],
        ];
    }

    protected $messages = [
        'title.required' => 'O título do treino é obrigatório.',
        'title.max' => 'O título pode ter no máximo 255 caracteres.',
        'steps.required' => 'Adicione pelo menos um passo.',
        'steps.min' => 'Adicione pelo menos um passo.',
        'steps.max' => 'Um treino pode ter no máximo 50 passos.',
        'steps.*.type.required' => 'Escolha o tipo de cada passo.',
        'steps.*.type.in' => 'Tipo de passo inválido.',
        'steps.*.duration_s.integer' => 'A duração precisa ser um número inteiro de segundos.',
        'steps.*.duration_s.between' => 'A duração precisa ficar entre 1 e 86400 segundos.',
        'steps.*.distance_m.integer' => 'A distância precisa ser um número inteiro de metros.',
        'steps.*.distance_m.between' => 'A distância precisa ficar entre 1 e 200000 metros.',
        'steps.*.target_pace_min_km.numeric' => 'O ritmo precisa ser um número (min/km).',
        'steps.*.target_pace_min_km.between' => 'O ritmo precisa ficar entre 1 e 60 min/km.',
    ];

    public function editCell(int $week, int $day): void
    {
        $plan = TrainingPlan::find($this->planId);
        if (! $plan || $week < 1 || $week > $plan->weeks || $day < 1 || $day > 7) {
            $this->toast('error', 'Semana ou dia fora do plano.');

            return;
        }

        $this->resetForm();
        $this->week = $week;
        $this->day = $day;

        $workout = $this->findWorkout($week, $day);
        if ($workout) {
            $this->title = $workout->title;
            $this->steps = collect($workout->steps)->map(fn ($step) => [
                'type' => (string) ($step['type'] ?? 'work'),
                'duration_s' => $step['duration_s'] ?? '',
                'distance_m' => $step['distance_m'] ?? '',
                'target_pace_min_km' => $step['target_pace_min_km'] ?? '',
            ])->all();
        } else {
            $this->steps = [$this->blankStep('warmup')];
        }

        $this->showModal = true;
    }

    public function addStep(): void
    {
        if (count($this->steps) < 50) {
            $this->steps[] = $this->blankStep('work');
        }
    }

    public function removeStep(int $index): void
    {
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
    }

    /** Atalho: o dia vira descanso (título "Descanso" e um único passo rest). */
    public function makeRestDay(): void
    {
        $this->title = 'Descanso';
        $this->steps = [$this->blankStep('rest')];
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $plan = TrainingPlan::find($this->planId);
        if (! $plan || $this->week === null || $this->day === null || $this->week < 1 || $this->week > $plan->weeks || $this->day < 1 || $this->day > 7) {
            $this->closeModal();
            $this->toast('error', 'Semana ou dia fora do plano.');

            return;
        }

        $this->title = trim($this->title);
        $this->validate();

        foreach ($this->steps as $index => $step) {
            if ($step['type'] !== 'rest' && blank($step['duration_s']) && blank($step['distance_m'])) {
                $this->addError("steps.{$index}.duration_s", 'Informe a duração ou a distância do passo.');
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $stepsJson = collect($this->steps)->map(function ($step) {
            $out = ['type' => $step['type']];
            if (filled($step['duration_s'])) {
                $out['duration_s'] = (int) $step['duration_s'];
            }
            if (filled($step['distance_m'])) {
                $out['distance_m'] = (int) $step['distance_m'];
            }
            if (filled($step['target_pace_min_km'])) {
                $out['target_pace_min_km'] = (float) $step['target_pace_min_km'];
            }

            return $out;
        })->all();

        $workout = $this->findWorkout($this->week, $this->day);
        $isNew = $workout === null;

        if ($isNew) {
            $workout = TrainingPlanWorkout::create([
                'training_plan_id' => $this->planId,
                'week_number' => $this->week,
                'day_number' => $this->day,
                'title' => $this->title,
                'steps' => $stepsJson,
            ]);
        } else {
            $workout->update(['title' => $this->title, 'steps' => $stepsJson]);
        }

        AuditLogger::record($isNew ? 'training_plan_workout.create' : 'training_plan_workout.update', 'training_plan_workout', $workout->id, [
            'training_plan_id' => $this->planId,
            'week' => $this->week,
            'day' => $this->day,
            'title' => $this->title,
            'steps' => $stepsJson,
        ]);

        $this->toast('success', 'Treino salvo.');
        $this->closeModal();
    }

    public function deleteWorkout(): void
    {
        $workout = ($this->week !== null && $this->day !== null) ? $this->findWorkout($this->week, $this->day) : null;
        $this->closeModal();

        if (! $workout) {
            $this->toast('error', 'Treino não encontrado.');

            return;
        }

        $workout->delete();

        AuditLogger::record('training_plan_workout.delete', 'training_plan_workout', $workout->id, [
            'training_plan_id' => $this->planId,
            'week' => $workout->week_number,
            'day' => $workout->day_number,
            'title' => $workout->title,
        ]);
        $this->toast('success', 'Treino removido do plano.');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function findWorkout(int $week, int $day): ?TrainingPlanWorkout
    {
        return TrainingPlanWorkout::query()
            ->where('training_plan_id', $this->planId)
            ->where('week_number', $week)
            ->where('day_number', $day)
            ->first();
    }

    private function blankStep(string $type): array
    {
        return ['type' => $type, 'duration_s' => '', 'distance_m' => '', 'target_pace_min_km' => ''];
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->reset(['week', 'day', 'title', 'steps']);
    }

    public function render()
    {
        $plan = TrainingPlan::findOrFail($this->planId);

        $grid = TrainingPlanWorkout::query()
            ->where('training_plan_id', $plan->id)
            ->orderBy('week_number')
            ->orderBy('day_number')
            ->get(['id', 'week_number', 'day_number', 'title', 'steps'])
            ->keyBy(fn ($workout) => $workout->week_number.'-'.$workout->day_number);

        return view('livewire.plans.plan-show', [
            'plan' => $plan,
            'grid' => $grid,
            'levels' => TrainingPlan::LEVELS,
            'stepTypes' => TrainingPlanWorkout::STEP_TYPES,
            'editingExisting' => $this->week !== null && $this->day !== null && $grid->has($this->week.'-'.$this->day),
        ]);
    }
}
