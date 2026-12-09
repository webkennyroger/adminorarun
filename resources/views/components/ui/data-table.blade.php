{{--
    Tabela padrão das listagens: painel chanfrado, cabeçalho em caixa alta (rótulo), linhas com filete fino, destaque
    ao passar o mouse e ao selecionar, números tabulares. Slots: "header" (as <th>), o corpo (as <tr>) e "footer"
    (paginação, em faixa própria).

    <x-ui.data-table>
        <x-slot:header>
            <th class="admin-col-check"><x-ui.table-checkbox header :checked="$all" wire:click="toggleSelectAllOnPage" aria-label="Selecionar todos" /></th>
            <th>Nome</th><th class="admin-col-actions">Ações</th>
        </x-slot:header>
        @forelse ($rows as $row)
            <tr wire:key="row-{{ $row->id }}"> ... <td class="admin-col-actions"><x-admin.row-button .../></td> </tr>
        @empty
            <tr><td colspan="3"><x-ui.empty-state title="Nenhum usuário" /></td></tr>
        @endforelse
        <x-slot:footer>{{ $rows->links() }}</x-slot:footer>
    </x-ui.data-table>

    Colunas padrão: .admin-col-check (seleção) e .admin-col-actions (ações, encostadas à direita).
    Props legadas (striped, hoverable, compact) são aceitas e ignoradas; sortable / selectable são só documentação.
--}}
@props([
    'striped' => true,
    'hoverable' => true,
    'compact' => false,
    'sortable' => false,
    'sortMethod' => 'reorder',
    'selectable' => false,
])

<div {{ $attributes->merge(['class' => 'chamfer-alt ui-table-card']) }}>
    <div class="chamfer-clip">
        <div class="relative overflow-x-auto">
            <table class="admin-table w-full text-left text-[13px]">
                @if (isset($header))
                    <thead>
                        <tr>
                            {{ $header }}
                        </tr>
                    </thead>
                @endif

                <tbody class="text-(--text-primary)">
                    {{ $slot }}
                </tbody>
            </table>
        </div>

        @if (isset($footer))
            <div class="admin-table-footer">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
