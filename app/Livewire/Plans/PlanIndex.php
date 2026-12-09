<?php

namespace App\Livewire\Plans;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\TrainingPlan;
use App\Support\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Planos de treino do catálogo (public.training_plans): o app só lê. Os treinos de cada plano
 * (semana x dia) são editados em PlanShow. Não há coluna de publicação: todo plano gravado aparece no app.
 */
class PlanIndex extends Component
{
    use ManagesCatalog, WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $sport_type = '';

    public $weeks = '';

    public string $level = 'beginner';

    public ?int $confirmingDeletionId = null;

    protected $queryString = ['search' => ['except' => '']];

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('supabase.training_plans', 'title')->ignore($this->editingId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'sport_type' => ['required', 'string', 'max:100'],
            'weeks' => ['required', 'integer', 'between:1,52'],
            'level' => ['required', Rule::in(array_keys(TrainingPlan::LEVELS))],
        ];
    }

    protected $messages = [
        'title.required' => 'O título é obrigatório.',
        'title.max' => 'O título pode ter no máximo 255 caracteres.',
        'title.unique' => 'Já existe um plano com este título.',
        'description.max' => 'A descrição pode ter no máximo 2000 caracteres.',
        'sport_type.required' => 'Informe a modalidade.',
        'sport_type.max' => 'A modalidade pode ter no máximo 100 caracteres.',
        'weeks.required' => 'Informe a duração em semanas.',
        'weeks.integer' => 'A duração precisa ser um número inteiro de semanas.',
        'weeks.between' => 'A duração precisa ficar entre 1 e 52 semanas.',
        'level.required' => 'Selecione o nível.',
        'level.in' => 'Selecione um nível válido.',
    ];

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $plan = TrainingPlan::find($id);
        if (! $plan) {
            $this->toast('error', 'Plano não encontrado.');

            return;
        }

        $this->resetForm();
        $this->editingId = $plan->id;
        $this->title = $plan->title;
        $this->description = $plan->description;
        $this->sport_type = $plan->sport_type;
        $this->weeks = $plan->weeks;
        $this->level = $plan->level;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->title = trim($this->title);
        $this->description = trim($this->description);
        $this->sport_type = trim($this->sport_type);
        $validated = $this->validate();

        $fields = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'sport_type' => $validated['sport_type'],
            'weeks' => (int) $validated['weeks'],
            'level' => $validated['level'],
        ];

        if ($this->editingId !== null) {
            $plan = TrainingPlan::find($this->editingId);
            if (! $plan) {
                $this->closeModal();
                $this->toast('error', 'Plano não encontrado.');

                return;
            }

            // Encurtar o plano deixaria treinos fora da duração: o admin precisa removê-los antes.
            $lastWeek = (int) $plan->workouts()->max('week_number');
            if ($fields['weeks'] < $lastWeek) {
                $this->addError('weeks', "Há treinos até a semana {$lastWeek}. Remova-os antes de reduzir a duração.");

                return;
            }

            $plan->fill($fields);
            $changes = $plan->getDirty();
            $plan->save();

            if ($changes !== []) {
                AuditLogger::record('training_plan.update', 'training_plan', $plan->id, $changes);
            }
            $this->toast('success', 'Plano atualizado com sucesso!');
        } else {
            $plan = TrainingPlan::create($fields);

            AuditLogger::record('training_plan.create', 'training_plan', $plan->id, $fields);
            $this->toast('success', 'Plano criado com sucesso! Abra-o para montar os treinos.');
        }

        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeletionId = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeletionId = null;
    }

    public function delete(): void
    {
        $plan = $this->confirmingDeletionId ? TrainingPlan::find($this->confirmingDeletionId) : null;
        $this->confirmingDeletionId = null;

        if (! $plan) {
            $this->toast('error', 'Plano não encontrado.');

            return;
        }

        // A exclusão apagaria em cascata o treino e o progresso de quem se inscreveu.
        $enrolled = $plan->enrollments()->count();
        if ($enrolled > 0) {
            $this->toast('error', "Há {$enrolled} inscrito(s) neste plano: excluir apagaria o progresso deles.", 'Plano em uso');

            return;
        }

        $workouts = $plan->workouts()->count();
        $plan->delete();

        AuditLogger::record('training_plan.delete', 'training_plan', $plan->id, ['title' => $plan->title, 'workouts' => $workouts]);
        $this->toast('success', "O plano \"{$plan->title}\" foi excluído.", 'Plano excluído');
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->reset(['editingId', 'title', 'description', 'sport_type', 'weeks']);
        $this->level = 'beginner';
    }

    public function render()
    {
        $plans = TrainingPlan::query()
            ->withCount([
                'workouts',
                'enrollments',
                'enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'active'),
            ])
            ->when(trim($this->search) !== '', function ($q) {
                $pattern = $this->likePattern($this->search);
                $q->where(fn ($q) => $q->where('title', 'ilike', $pattern)->orWhere('sport_type', 'ilike', $pattern));
            })
            ->orderBy('title')
            ->paginate($this->perPage);

        return view('livewire.plans.plan-index', [
            'plans' => $plans,
            'confirmingPlan' => $this->confirmingDeletionId ? TrainingPlan::find($this->confirmingDeletionId) : null,
            'levels' => TrainingPlan::LEVELS,
        ]);
    }
}
