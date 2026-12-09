<?php

namespace App\Livewire\BlockedTerms;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\BlockedTerm;
use App\Support\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Filtro de termos do app (private.blocked_terms): o banco recusa (PT422) texto de usuário que contenha
 * um destes termos, comparando palavra inteira, sem acento e sem diferença de maiúsculas. O painel lista,
 * adiciona e remove termos; o termo é normalizado como o banco faz (BlockedTerm::normalize).
 */
class BlockedTermIndex extends Component
{
    use ManagesCatalog, WithPagination;

    public string $search = '';

    public int $perPage = 25;

    public string $categoryFilter = '';

    public string $term = '';

    public string $category = 'other';

    public ?int $confirmingDeletionId = null;

    protected $queryString = ['search' => ['except' => '']];

    protected function rules(): array
    {
        return [
            'term' => ['required', 'string', 'max:200', function (string $attribute, mixed $value, \Closure $fail) {
                $normalized = BlockedTerm::normalize($value);

                if ($normalized === '') {
                    $fail('Digite pelo menos uma letra ou número.');
                } elseif (strlen($normalized) > 100) {
                    $fail('O termo pode ter no máximo 100 caracteres.');
                } elseif (BlockedTerm::where('term', $normalized)->exists()) {
                    $fail("O termo \"{$normalized}\" já está na lista.");
                }
            }],
            'category' => ['required', Rule::in(array_keys(BlockedTerm::CATEGORIES))],
        ];
    }

    protected $messages = [
        'term.required' => 'Digite o termo.',
        'term.max' => 'O termo pode ter no máximo 200 caracteres.',
        'category.required' => 'Selecione a categoria.',
        'category.in' => 'Selecione uma categoria válida.',
    ];

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function add(): void
    {
        $this->term = trim($this->term);
        $validated = $this->validate();
        $normalized = BlockedTerm::normalize($validated['term']);

        try {
            $blocked = BlockedTerm::create(['term' => $normalized, 'category' => $validated['category']]);
        } catch (UniqueConstraintViolationException) {
            // Corrida com outro administrador entre a validação e o insert.
            $this->addError('term', "O termo \"{$normalized}\" já está na lista.");

            return;
        }

        AuditLogger::record('blocked_term.create', 'blocked_term', $blocked->id, [
            'term' => $normalized,
            'category' => $blocked->category,
        ]);

        $this->reset('term');
        $this->category = 'other';
        $this->resetErrorBag();
        $this->toast('success', "O termo \"{$normalized}\" foi adicionado ao filtro.", 'Termo adicionado');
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
        $blocked = $this->confirmingDeletionId ? BlockedTerm::find($this->confirmingDeletionId) : null;
        $this->confirmingDeletionId = null;

        if (! $blocked) {
            $this->toast('error', 'Termo não encontrado.');

            return;
        }

        $blocked->delete();

        AuditLogger::record('blocked_term.delete', 'blocked_term', $blocked->id, [
            'term' => $blocked->term,
            'category' => $blocked->category,
        ]);
        $this->toast('success', "O termo \"{$blocked->term}\" foi removido do filtro.", 'Termo removido');
    }

    public function render()
    {
        // A busca usa a forma normalizada: "Ação" encontra "acao".
        $normalizedSearch = BlockedTerm::normalize($this->search);

        $terms = BlockedTerm::query()
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when(trim($this->search) !== '', fn ($q) => $q->where('term', 'ilike', $this->likePattern($normalizedSearch !== '' ? $normalizedSearch : $this->search)))
            ->orderBy('term')
            ->paginate($this->perPage);

        return view('livewire.blocked-terms.blocked-term-index', [
            'terms' => $terms,
            // Prévia do que será gravado (o banco normaliza do mesmo jeito).
            'normalizedTerm' => BlockedTerm::normalize($this->term),
            'categories' => BlockedTerm::CATEGORIES,
            'confirmingTerm' => $this->confirmingDeletionId ? BlockedTerm::find($this->confirmingDeletionId) : null,
        ]);
    }
}
