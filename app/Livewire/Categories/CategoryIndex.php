<?php

namespace App\Livewire\Categories;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\ChallengeCategory;
use App\Support\AuditLogger;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Categorias de desafio (public.challenge_categories): o app só lê, o painel escreve.
 */
class CategoryIndex extends Component
{
    use ManagesCatalog, WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $color = 'zinc';

    public ?int $confirmingDeletionId = null;

    /** Cores que o <x-category-badge> sabe desenhar. */
    public array $availableColors = [
        'zinc' => 'Cinza',
        'red' => 'Vermelho',
        'orange' => 'Laranja',
        'amber' => 'Âmbar',
        'yellow' => 'Amarelo',
        'lime' => 'Lima',
        'green' => 'Verde',
        'emerald' => 'Esmeralda',
        'teal' => 'Verde-azulado',
        'cyan' => 'Ciano',
        'sky' => 'Céu',
        'blue' => 'Azul',
        'indigo' => 'Índigo',
        'violet' => 'Violeta',
        'purple' => 'Roxo',
        'fuchsia' => 'Fúcsia',
        'pink' => 'Rosa',
        'rose' => 'Rosé',
    ];

    protected $queryString = ['search' => ['except' => '']];

    protected function rules(): array
    {
        // O slug nasce do nome e não muda ao renomear (o app pode usá-lo como identificador estável).
        $slug = Str::slug($this->name);

        $rules = [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('supabase.challenge_categories', 'name')->ignore($this->editingId),
            ],
            'color' => ['required', 'string', Rule::in(array_keys($this->availableColors))],
        ];

        if ($this->editingId === null) {
            $rules['name'][] = function (string $attribute, mixed $value, \Closure $fail) use ($slug) {
                if ($slug === '' || ! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || strlen($slug) > 100) {
                    $fail('O nome precisa ter letras ou números.');
                } elseif (ChallengeCategory::where('slug', $slug)->exists()) {
                    $fail('Já existe uma categoria com este nome.');
                }
            };
        }

        return $rules;
    }

    protected $messages = [
        'name.required' => 'O nome da categoria é obrigatório.',
        'name.max' => 'O nome pode ter no máximo 100 caracteres.',
        'name.unique' => 'Já existe uma categoria com este nome.',
        'color.required' => 'Selecione uma cor para a categoria.',
        'color.in' => 'Selecione uma cor válida.',
    ];

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $category = ChallengeCategory::find($id);
        if (! $category) {
            $this->toast('error', 'Categoria não encontrada.');

            return;
        }

        $this->resetForm();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->color = $category->color;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $this->validate();

        if ($this->editingId !== null) {
            $category = ChallengeCategory::find($this->editingId);
            if (! $category) {
                $this->closeModal();
                $this->toast('error', 'Categoria não encontrada.');

                return;
            }

            $category->fill(['name' => $this->name, 'color' => $this->color]);
            $changes = $category->getDirty();
            $category->save();

            if ($changes !== []) {
                AuditLogger::record('challenge_category.update', 'challenge_category', $category->id, $changes);
            }
            $this->toast('success', "A categoria \"{$this->name}\" foi atualizada.", 'Categoria atualizada');
        } else {
            $category = ChallengeCategory::create([
                'name' => $this->name,
                'slug' => Str::slug($this->name),
                'color' => $this->color,
            ]);

            AuditLogger::record('challenge_category.create', 'challenge_category', $category->id, [
                'name' => $category->name,
                'color' => $category->color,
            ]);
            $this->toast('success', "A categoria \"{$this->name}\" foi criada.", 'Categoria criada');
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
        $category = $this->confirmingDeletionId ? ChallengeCategory::find($this->confirmingDeletionId) : null;
        $this->confirmingDeletionId = null;

        if (! $category) {
            $this->toast('error', 'Categoria não encontrada.');

            return;
        }

        // challenges.category_id é ON DELETE RESTRICT (inclui desafios arquivados).
        if ($category->challenges()->exists()) {
            $this->toast('error', 'Há desafios nesta categoria (inclusive arquivados). Mova-os para outra categoria antes de excluir.', 'Categoria em uso');

            return;
        }

        $category->delete();

        AuditLogger::record('challenge_category.delete', 'challenge_category', $category->id, [
            'name' => $category->name,
        ]);
        $this->toast('success', "A categoria \"{$category->name}\" foi excluída.", 'Categoria excluída');
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->editingId = null;
        $this->name = '';
        $this->color = 'zinc';
    }

    public function render()
    {
        $categories = ChallengeCategory::query()
            ->withCount('challenges')
            ->when(trim($this->search) !== '', fn ($query) => $query->where('name', 'ilike', $this->likePattern($this->search)))
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.categories.category-index', [
            'categories' => $categories,
            'confirmingCategory' => $this->confirmingDeletionId ? ChallengeCategory::find($this->confirmingDeletionId) : null,
        ]);
    }
}
