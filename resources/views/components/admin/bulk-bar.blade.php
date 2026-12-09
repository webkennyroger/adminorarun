{{--
    Barra de seleção em massa das tabelas (usa o trait de ações em massa do componente Livewire). Aparece quando há algo
    selecionado: "3 selecionados · Selecionar todos os 57 · Limpar seleção · [Apagar selecionados]".

    <x-admin.bulk-bar :count="$this->selectedCount()" :total="$rows->total()" :all="$allMatching" noun="planos" />

    Espera no componente Livewire: selectAllMatching(), clearSelection(), deleteSelected() e, se houver "actions",
    runBulkAction($key). count · total · all (todos os resultados já selecionados) · noun (plural para o texto)
    canDelete: false esconde o botão de apagar
    actions: ['chave' => ['label', 'icon'?, 'tone'? default|warning|danger, 'confirm'? texto]] (menu "Ações em massa")
--}}
@props(['count' => 0, 'total' => 0, 'all' => false, 'noun' => 'itens', 'canDelete' => true, 'actions' => []])

@if ($count > 0)
    <div class="chamfer flex flex-col justify-between gap-3 px-5 py-3 sm:flex-row sm:items-center" style="--chamfer-border: var(--accent-blue); --chamfer-bg: var(--accent-blue-soft);" role="status" data-bulk-bar>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px]">
            <span class="label-caps text-(--text-primary)"><span class="tnum">{{ number_format($count, 0, ',', '.') }}</span> {{ $count === 1 ? 'selecionado' : 'selecionados' }}</span>
            @if (! $all && $total > $count)
                <button type="button" wire:click="selectAllMatching" class="font-semibold text-(--accent-blue) underline-offset-4 hover:underline">Selecionar todos os {{ number_format($total, 0, ',', '.') }} {{ $noun }}</button>
            @endif
            <button type="button" wire:click="clearSelection" class="font-semibold text-(--text-secondary) underline-offset-4 hover:underline">Limpar seleção</button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (count($actions) > 0)
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <x-ui.button variant="secondary" size="sm" @click="open = !open" aria-haspopup="true" icon="rectangle-stack">
                        Ações em massa
                        <x-ui.icon name="chevron-down" class="size-3.5" />
                    </x-ui.button>
                    <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-30 mt-2 w-64 border border-(--border-strong) bg-(--bg-panel) p-1" style="box-shadow: var(--overlay-shadow);" role="menu">
                        @foreach ($actions as $key => $action)
                            @php $tone = $action['tone'] ?? 'default'; @endphp
                            <button type="button" role="menuitem"
                                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-[13px] transition-colors hover:bg-(--bg-hover) {{ $tone === 'danger' ? 'text-(--c-danger-ink)' : ($tone === 'warning' ? 'text-(--c-warning-ink)' : 'text-(--text-primary)') }}"
                                @click="open = false; {{ ! empty($action['confirm']) ? "confirmAction(".json_encode($action['confirm'], JSON_UNESCAPED_UNICODE).", () => \$wire.runBulkAction('".$key."'))" : "\$wire.runBulkAction('".$key."')" }}">
                                <x-ui.icon :name="$action['icon'] ?? 'bolt'" class="size-4" />{{ $action['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
            @if ($canDelete)
                <x-ui.button variant="danger" size="sm" icon="trash"
                    @click="confirmAction('Apagar {{ $count }} {{ $noun }}? Esta ação não pode ser desfeita.', () => $wire.deleteSelected())">
                    Apagar selecionados
                </x-ui.button>
            @endif
        </div>
    </div>
@endif
