<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Vitrine dos componentes do painel (x-ui.* e x-admin.*), só para admin/gerente e fora do menu.
 * Serve de referência visual e de teste manual de claro/escuro; não grava nada.
 */
#[Layout('components.layouts.app', ['title' => 'Componentes'])]
class UiShowcase extends Component
{
    use WithFileUploads;

    public $photo = null;

    public ?string $currentPhoto = null;

    public bool $removePhoto = false;

    public ?string $date = null;

    public string $description = '';

    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
    }

    // Ações da barra de seleção em massa: só demonstração, não fazem nada.
    public function selectAllMatching(): void {}

    public function clearSelection(): void {}

    public function deleteSelected(): void {}

    public function render()
    {
        return view('livewire.admin.ui-showcase');
    }
}
