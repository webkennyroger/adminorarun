<div>
    <x-common.page-breadcrumb title="Categorias de desafio" />

    <x-ui.card :padding="false" class="pt-4">
        <x-catalog.toolbar placeholder="Pesquisar categoria...">
            <x-catalog.button wire:click="create" class="w-full sm:w-auto">Nova categoria</x-catalog.button>
        </x-catalog.toolbar>

        <div class="max-w-full px-5 overflow-x-auto">
            <x-ui.data-table hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 text-start">Nome</th>
                    <th scope="col" class="px-4 py-3 text-start">Identificador</th>
                    <th scope="col" class="px-4 py-3 text-start">Cor</th>
                    <th scope="col" class="px-4 py-3 text-start">Desafios</th>
                    <th scope="col" class="px-4 py-3 text-start">Ações</th>
                </x-slot:header>

                @forelse ($categories as $category)
                    <tr wire:key="category-{{ $category->id }}">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-category-badge :color="$category->color">{{ $category->name }}</x-category-badge>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $category->slug }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $availableColors[$category->color] ?? $category->color }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $category->challenges_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex gap-2">
                                <x-catalog.button size="sm" variant="secondary" wire:click="edit({{ $category->id }})">Editar</x-catalog.button>
                                <x-catalog.button size="sm" variant="danger" wire:click="confirmDelete({{ $category->id }})">Excluir</x-catalog.button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <x-ui.empty-state title="Nenhuma categoria encontrada"
                                description="Tente ajustar a busca ou crie uma nova categoria." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <div class="flex items-center flex-col sm:flex-row justify-between px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$categories" />
        </div>
    </x-ui.card>

    @if ($showModal)
        <x-catalog.modal :title="$editingId ? 'Editar categoria' : 'Nova categoria'" maxWidth="max-w-lg">
            <form wire:submit="save" class="space-y-4">
                <x-ui.input label="Nome *" wire:model="name" type="text" maxlength="100" :error="$errors->first('name')" />

                <div>
                    <x-ui.select label="Cor *" wire:model.live="color" :placeholder="null" :error="$errors->first('color')">
                        @foreach ($availableColors as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="mt-2">
                        <x-category-badge :color="$color">{{ $name !== '' ? $name : 'Prévia' }}</x-category-badge>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <x-catalog.button variant="secondary" wire:click="closeModal">Cancelar</x-catalog.button>
                    <x-catalog.button type="submit">Salvar</x-catalog.button>
                </div>
            </form>
        </x-catalog.modal>
    @endif

    @if ($confirmingCategory)
        <x-catalog.modal title="Excluir categoria" close="cancelDelete" maxWidth="max-w-md">
            <p class="text-sm" style="color: var(--text-secondary);">
                Excluir a categoria "{{ $confirmingCategory->name }}"? Só é possível quando nenhum desafio a usa. Esta ação não pode ser desfeita.
            </p>
            <div class="flex justify-end gap-3 pt-5">
                <x-catalog.button variant="secondary" wire:click="cancelDelete">Cancelar</x-catalog.button>
                <x-catalog.button variant="danger" wire:click="delete">Sim, excluir</x-catalog.button>
            </div>
        </x-catalog.modal>
    @endif
</div>
