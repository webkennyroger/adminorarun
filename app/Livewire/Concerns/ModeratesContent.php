<?php

namespace App\Livewire\Concerns;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\WithPagination;
use PDOException;
use RuntimeException;

/**
 * Base das telas de moderação sobre o banco do app: paginação, busca, erro de conexão amigável e
 * remoção com motivo obrigatório.
 */
trait ModeratesContent
{
    use WithPagination;

    public const PER_PAGE_OPTIONS = [10, 25, 50];

    public string $search = '';

    public int $perPage = 10;

    public ?int $removalId = null;

    public string $removalReason = '';

    public bool $connectionError = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->perPage = self::PER_PAGE_OPTIONS[0];
        }

        $this->resetPage();
    }

    public function askRemoval(int $id): void
    {
        $this->ensureCanModerate();
        $this->resetValidation();
        $this->removalReason = '';
        $this->removalId = $id;
    }

    public function cancelRemoval(): void
    {
        $this->resetValidation();
        $this->removalReason = '';
        $this->removalId = null;
    }

    protected function ensureCanModerate(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->isAdmin() || $user->isManager()), 403);
    }

    /** Valida e devolve o motivo digitado pelo administrador (obrigatório em toda ação de moderação). */
    protected function validatedReason(string $property = 'removalReason'): string
    {
        $this->validate(
            [$property => ['required', 'string', 'min:3', 'max:500']],
            [
                "{$property}.required" => 'Informe o motivo.',
                "{$property}.min" => 'O motivo deve ter ao menos 3 caracteres.',
                "{$property}.max" => 'O motivo deve ter no máximo 500 caracteres.',
            ]
        );

        return trim($this->{$property});
    }

    /**
     * Executa a consulta da lista; se o banco do app estiver fora do ar mostra o aviso e uma lista vazia.
     *
     * @param  Closure(int): LengthAwarePaginator  $query  recebe o tamanho da página
     */
    protected function paginateSafely(Closure $query): LengthAwarePaginator
    {
        try {
            $this->connectionError = false;

            return $query($this->perPage);
        } catch (QueryException|PDOException $e) {
            report($e);
            $this->connectionError = true;

            return new LengthAwarePaginator([], 0, $this->perPage, 1, ['path' => request()->url()]);
        }
    }

    /**
     * Executa uma ação de escrita no banco do app mostrando falhas como aviso, sem derrubar a tela.
     *
     * @param  Closure(): void  $action
     */
    protected function attempt(Closure $action): void
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            $this->toast('error', $e->getMessage());
        } catch (QueryException|PDOException $e) {
            report($e);
            $this->toast('error', 'Não foi possível concluir a ação: o banco do app não respondeu. Tente novamente.');
        }
    }

    protected function toast(string $type, string $message): void
    {
        $this->dispatch('toast', ['type' => $type, 'message' => $message]);
    }

    /** Padrão para ILIKE com os curingas do usuário neutralizados. */
    protected function likePattern(string $term): string
    {
        return '%'.addcslashes(trim($term), '\\%_').'%';
    }

    /** Subconsulta com os ids dos perfis cujo nome ou apelido combina com o padrão (para whereIn/orWhereIn). */
    protected function authorIdsMatching(string $like): Closure
    {
        return fn ($sub) => $sub->select('id')->from('profiles')
            ->whereRaw("(coalesce(name, '') || ' ' || coalesce(last_name, '') || ' ' || coalesce(nickname::text, '')) ilike ?", [$like]);
    }

    protected function reportRemoval(array $result, string $success): void
    {
        if (! $result['removed']) {
            $this->toast('error', 'O conteúdo não existe mais.');

            return;
        }

        $this->toast(
            $result['storage_failed'] ? 'warning' : 'success',
            $result['storage_failed'] ? $success.' Os arquivos de mídia não puderam ser apagados do Storage.' : $success
        );
    }
}
