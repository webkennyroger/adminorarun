<?php

namespace App\Livewire\Concerns;

/**
 * Base dos módulos Livewire do catálogo e da moderação sobre o Supabase: só administrador (o grupo de
 * rotas também admite gerente, mas catálogo e moderação são do administrador) e utilitários comuns.
 */
trait ManagesCatalog
{
    /** Roda a cada requisição do componente (inclusive nas ações), não só no carregamento da página. */
    public function bootManagesCatalog(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Acesso negado. Esta área é exclusiva do administrador.');
    }

    /** Padrão para ILIKE com os curingas digitados pelo usuário escapados. */
    protected function likePattern(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($term)).'%';
    }

    protected function toast(string $type, string $message, ?string $title = null): void
    {
        $this->dispatch('toast', array_filter(['type' => $type, 'message' => $message, 'title' => $title]));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }
}
