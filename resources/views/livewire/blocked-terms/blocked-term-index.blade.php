<div>
    <x-common.page-breadcrumb title="Termos bloqueados" />

    <x-ui.card :padding="false" class="pt-4">
        <div class="px-4 pb-4">
            <p class="text-sm" style="color: var(--text-secondary);">
                O app recusa textos (posts, comentários, nomes, clubes...) que contenham estes termos como palavra inteira,
                sem diferenciar acento nem maiúsculas. Evite palavras comuns no esporte.
            </p>

            <form wire:submit="add" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-start">
                <x-ui.input wire:model.live.debounce.300ms="term" type="text" maxlength="200" placeholder="Novo termo ou expressão"
                    :error="$errors->first('term')"
                    :hint="$normalizedTerm !== '' ? 'Será gravado como: '.$normalizedTerm : null" />
                <x-ui.select wire:model="category" :placeholder="null" :error="$errors->first('category')">
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-ui.select>
                <x-catalog.button type="submit">Adicionar</x-catalog.button>
            </form>
        </div>

        <div style="border-top: 1px solid var(--border-color);">
            <x-catalog.toolbar placeholder="Pesquisar termo...">
                <div class="w-full sm:w-44">
                    <x-ui.select wire:model.live="categoryFilter" placeholder="Todas as categorias">
                        @foreach ($categories as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-catalog.toolbar>
        </div>

        <div class="max-w-full px-5 overflow-x-auto">
            <x-ui.data-table hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 text-start">Termo</th>
                    <th scope="col" class="px-4 py-3 text-start">Categoria</th>
                    <th scope="col" class="px-4 py-3 text-start">Adicionado em</th>
                    <th scope="col" class="px-4 py-3 text-start">Ações</th>
                </x-slot:header>

                @forelse ($terms as $blocked)
                    <tr wire:key="term-{{ $blocked->id }}">
                        <td class="px-4 py-3 text-sm font-medium" style="color: var(--text-primary);">{{ $blocked->term }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $categories[$blocked->category] ?? $blocked->category }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $blocked->created_at?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <x-catalog.button size="sm" variant="danger" wire:click="confirmDelete({{ $blocked->id }})">Remover</x-catalog.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-0">
                            <x-ui.empty-state title="Nenhum termo encontrado"
                                description="Tente ajustar a busca ou adicione um termo acima." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <div class="flex items-center flex-col sm:flex-row justify-between px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$terms" />
        </div>
    </x-ui.card>

    @if ($confirmingTerm)
        <x-catalog.modal title="Remover termo" close="cancelDelete" maxWidth="max-w-md">
            <p class="text-sm" style="color: var(--text-secondary);">
                Remover "{{ $confirmingTerm->term }}" do filtro? O app volta a aceitar textos com esse termo.
            </p>
            <div class="flex justify-end gap-3 pt-5">
                <x-catalog.button variant="secondary" wire:click="cancelDelete">Cancelar</x-catalog.button>
                <x-catalog.button variant="danger" wire:click="delete">Sim, remover</x-catalog.button>
            </div>
        </x-catalog.modal>
    @endif
</div>
