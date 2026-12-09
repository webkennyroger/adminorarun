<?php

namespace App\Livewire\Challenges;

use App\Livewire\Concerns\ManagesCatalog;
use App\Models\Supabase\Challenge;
use App\Models\Supabase\ChallengeCategory;
use App\Support\AuditLogger;
use App\Support\SupabaseStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;
use Throwable;

/**
 * Desafios do catálogo (public.challenges): o app só lê os não arquivados; o painel cria, edita,
 * arquiva (deleted_at) e restaura. A imagem vai para o bucket `catalog` em challenges/{id}/{arquivo}.
 */
class ChallengeIndex extends Component
{
    use ManagesCatalog, WithFileUploads, WithPagination;

    public string $search = '';

    public int $perPage = 10;

    /** active | archived | all */
    public string $statusFilter = 'active';

    public string $categoryFilter = '';

    public bool $showModal = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public string $start_date = '';

    public string $end_date = '';

    public string $goal_km = '';

    public $category_id = '';

    public bool $is_featured = false;

    public $image = null;

    public ?string $existingImagePath = null;

    public bool $removeImage = false;

    public ?int $confirmingArchiveId = null;

    protected $queryString = ['search' => ['except' => '']];

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', Rule::exists('supabase.challenge_categories', 'id')],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'goal_km' => ['required', 'numeric', 'gt:0', 'max:999999.99', 'decimal:0,2'],
            'is_featured' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    protected $messages = [
        'title.required' => 'O título é obrigatório.',
        'title.max' => 'O título pode ter no máximo 255 caracteres.',
        'description.max' => 'A descrição pode ter no máximo 2000 caracteres.',
        'category_id.required' => 'Selecione uma categoria.',
        'category_id.exists' => 'A categoria selecionada não existe.',
        'start_date.required' => 'Informe a data de início.',
        'start_date.date_format' => 'Data de início inválida.',
        'end_date.required' => 'Informe a data de fim.',
        'end_date.date_format' => 'Data de fim inválida.',
        'end_date.after_or_equal' => 'A data de fim não pode ser anterior à de início.',
        'goal_km.required' => 'Informe a meta em km.',
        'goal_km.numeric' => 'A meta precisa ser um número.',
        'goal_km.gt' => 'A meta precisa ser maior que zero.',
        'goal_km.max' => 'A meta pode ter no máximo 999999,99 km.',
        'goal_km.decimal' => 'A meta pode ter no máximo 2 casas decimais.',
        'image.image' => 'O arquivo precisa ser uma imagem.',
        'image.mimes' => 'A imagem precisa ser JPG, PNG ou WebP.',
        'image.max' => 'A imagem pode ter no máximo 5 MB.',
    ];

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    /** Valida o arquivo assim que é escolhido e descarta o inválido (evita prévia de arquivo que não é imagem). */
    public function updatedImage(): void
    {
        try {
            $this->validateOnly('image');
        } catch (ValidationException $e) {
            $this->image = null;

            throw $e;
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $challenge = Challenge::find($id);
        if (! $challenge) {
            $this->toast('error', 'Desafio não encontrado.');

            return;
        }

        $this->resetForm();
        $this->editingId = $challenge->id;
        $this->title = $challenge->title;
        $this->description = $challenge->description;
        $this->start_date = $challenge->start_date->format('Y-m-d');
        $this->end_date = $challenge->end_date->format('Y-m-d');
        $this->goal_km = (string) $challenge->goal_km;
        $this->category_id = $challenge->category_id;
        $this->is_featured = $challenge->is_featured;
        $this->existingImagePath = $challenge->image_path;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->title = trim($this->title);
        $this->description = trim($this->description);
        $validated = $this->validate();

        $fields = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'category_id' => (int) $validated['category_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'goal_km' => $validated['goal_km'],
            'is_featured' => (bool) $validated['is_featured'],
        ];

        $oldImagePath = null;
        $details = [];

        try {
            $challenge = DB::connection('supabase')->transaction(function () use ($fields, &$oldImagePath, &$details) {
                if ($this->editingId !== null) {
                    $challenge = Challenge::find($this->editingId);
                    if (! $challenge) {
                        throw new RuntimeException('Desafio não encontrado.');
                    }
                    $challenge->fill($fields);
                    $details = $challenge->getDirty();
                } else {
                    $challenge = new Challenge($fields);
                    $details = $fields;
                }

                if ($this->image) {
                    $oldImagePath = $challenge->image_path;
                    // O caminho precisa do id: em desafio novo, grava primeiro e envia o arquivo em seguida.
                    $challenge->save();
                    $challenge->image_path = $this->uploadImage($challenge);
                    $details['image_path'] = $challenge->image_path;
                } elseif ($this->removeImage && $challenge->image_path) {
                    $oldImagePath = $challenge->image_path;
                    $challenge->image_path = null;
                    $details['image_path'] = null;
                }

                $challenge->save();

                return $challenge;
            });
        } catch (RuntimeException $e) {
            $this->addError($this->image ? 'image' : 'title', $e->getMessage());

            return;
        }

        $isNew = $this->editingId === null;

        if ($isNew || $details !== []) {
            AuditLogger::record($isNew ? 'challenge.create' : 'challenge.update', 'challenge', $challenge->id, $details);
        }

        if ($oldImagePath && $oldImagePath !== $challenge->image_path) {
            $this->removeFromStorage($oldImagePath);
        }

        $this->toast('success', $isNew ? 'Desafio criado com sucesso!' : 'Desafio atualizado com sucesso!');
        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function confirmArchive(int $id): void
    {
        $this->confirmingArchiveId = $id;
    }

    public function cancelArchive(): void
    {
        $this->confirmingArchiveId = null;
    }

    public function archive(): void
    {
        $challenge = $this->confirmingArchiveId ? Challenge::find($this->confirmingArchiveId) : null;
        $this->confirmingArchiveId = null;

        if (! $challenge || $challenge->deleted_at) {
            $this->toast('error', 'Desafio não encontrado.');

            return;
        }

        $challenge->update(['deleted_at' => now()]);

        AuditLogger::record('challenge.archive', 'challenge', $challenge->id, ['title' => $challenge->title]);
        $this->toast('success', 'O desafio foi arquivado e saiu do app.', 'Desafio arquivado');
    }

    public function restore(int $id): void
    {
        $challenge = Challenge::find($id);

        if (! $challenge || ! $challenge->deleted_at) {
            $this->toast('error', 'Desafio não encontrado.');

            return;
        }

        $challenge->update(['deleted_at' => null]);

        AuditLogger::record('challenge.restore', 'challenge', $challenge->id, ['title' => $challenge->title]);
        $this->toast('success', 'O desafio voltou a aparecer no app.', 'Desafio restaurado');
    }

    private function uploadImage(Challenge $challenge): string
    {
        $extension = $this->image->guessExtension() ?: 'jpg';
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;

        return SupabaseStorage::upload('catalog', "challenges/{$challenge->id}/".Str::uuid().".{$extension}", $this->image);
    }

    private function removeFromStorage(string $path): void
    {
        try {
            SupabaseStorage::remove('catalog', [$path]);
        } catch (Throwable $e) {
            // O arquivo antigo vira lixo no bucket, mas o desafio já está correto: só registra.
            Log::warning('Não foi possível remover a imagem antiga do desafio no Storage.', ['path' => $path, 'error' => $e->getMessage()]);
        }
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->reset(['editingId', 'title', 'description', 'start_date', 'end_date', 'goal_km', 'category_id', 'is_featured', 'image', 'existingImagePath', 'removeImage']);
    }

    public function render()
    {
        $challenges = Challenge::query()
            ->with('category')
            ->withCount('participants')
            ->when($this->statusFilter === 'active', fn ($q) => $q->whereNull('deleted_at'))
            ->when($this->statusFilter === 'archived', fn ($q) => $q->whereNotNull('deleted_at'))
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
            ->when(trim($this->search) !== '', fn ($q) => $q->where('title', 'ilike', $this->likePattern($this->search)))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.challenges.challenge-index', [
            'challenges' => $challenges,
            'categories' => ChallengeCategory::orderBy('name')->get(['id', 'name', 'color']),
            'confirmingChallenge' => $this->confirmingArchiveId ? Challenge::find($this->confirmingArchiveId) : null,
        ]);
    }
}
