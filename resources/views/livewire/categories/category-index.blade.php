@php
    $ids = $categories->pluck('id')->all();
    $pageSelected = $ids && ! array_diff($ids, array_map('intval', (array) $selected));
@endphp
<div class="space-y-4">
    <x-admin.page-header title="Categorias"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Categorias']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Nova categoria</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Busca e itens por página --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="w-full sm:w-80"><x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por nome…" label="Buscar categorias" /></div>
        <div class="flex items-center gap-2 sm:ml-auto">
            <span class="label-caps text-(--text-muted)">Mostrar</span>
            <div class="w-28">
                <x-ui.select wire:model.live="perPage" :placeholder="null" aria-label="Itens por página">
                    @foreach ([5, 10, 25, 50, 100] as $n)
                        <option value="{{ $n }}">{{ $n }}</option>
                    @endforeach
                    <option value="-1">Todos</option>
                </x-ui.select>
            </div>
        </div>
    </div>

    <x-admin.bulk-bar :count="count((array) $selected)" :total="$categories->total()" :all="true" noun="categorias" />

    <x-ui.data-table>
        <x-slot:header>
            <th class="admin-col-check"><x-ui.table-checkbox header :checked="$pageSelected" wire:click="toggleSelectAll" aria-label="Selecionar todas da página" /></th>
            <th>Categoria</th>
            <th class="text-right">Desafios</th>
            <th class="admin-col-actions">Ações</th>
        </x-slot:header>

        @forelse ($categories as $category)
            <tr wire:key="category-{{ $category->id }}">
                <td class="admin-col-check"><x-ui.table-checkbox wire:model.live="selected" value="{{ $category->id }}" aria-label="Selecionar {{ $category->name }}" /></td>
                <td>
                    <button type="button" wire:click="edit({{ $category->id }})" class="text-left hover:opacity-80" aria-label="Editar {{ $category->name }}">
                        <x-category-badge :color="$category->color">{{ $category->name }}</x-category-badge>
                    </button>
                </td>
                <td class="num text-right">{{ number_format($category->challenges_count, 0, ',', '.') }}</td>
                <td class="admin-col-actions">
                    <div class="flex justify-end gap-1.5">
                        <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit({{ $category->id }})" />
                        <x-admin.row-button icon="trash" tip="Excluir" tone="red"
                            @click="confirmAction({{ \Illuminate\Support\Js::from('Excluir a categoria '.$category->name.'? Esta ação não pode ser desfeita.') }}, () => $wire.delete({{ $category->id }}))" />
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4">
                    <x-ui.empty-state title="Nenhuma categoria" icon="tag"
                        :description="filled($search) ? 'Ajuste a busca.' : 'Crie a primeira categoria.'" />
                </td>
            </tr>
        @endforelse

        @if ($categories->hasPages())
            <x-slot:footer><x-ui.pagination :paginator="$categories" /></x-slot:footer>
        @endif
    </x-ui.data-table>

    {{-- Criar / editar --}}
    <x-ui.modal name="category-form" maxWidth="lg" icon="tag" :title="$editing ? 'Editar categoria' : 'Nova categoria'"
        :subtitle="$editing ? $editing->name : 'Cor e nome'" form="category-form" target="save">
        <form wire:submit="save" id="category-form" class="space-y-6" novalidate>
            <x-admin.form-section title="Identificação">
                <x-ui.input label="Nome da categoria" wire:model="name" type="text" maxlength="255" :error="$errors->first('name')" />
            </x-admin.form-section>

            <x-admin.form-section title="Cor">
                <div class="grid grid-cols-6 gap-3 p-1 sm:grid-cols-9" role="radiogroup" aria-label="Cor da categoria">
                    @foreach ($availableColors as $colorCode => $colorName)
                        <label class="relative flex cursor-pointer items-center justify-center" title="{{ $colorName }}">
                            <input type="radio" wire:model.live="color" value="{{ $colorCode }}" class="peer sr-only">
                            <x-color-picker :color="$color" :colorCode="$colorCode" />
                            <span class="sr-only">{{ $colorName }}</span>
                        </label>
                    @endforeach
                </div>
                @error('color') <p class="text-xs text-(--c-danger-ink)">{{ $message }}</p> @enderror
            </x-admin.form-section>
        </form>
    </x-ui.modal>
</div>
