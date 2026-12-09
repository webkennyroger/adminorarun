@php
    use App\Support\SupabaseStorage;
@endphp
<div>
    <x-common.page-breadcrumb title="Desafios" />

    <x-ui.card :padding="false" class="pt-4">
        <x-catalog.toolbar placeholder="Pesquisar desafio...">
            <div class="w-full sm:w-40">
                <x-ui.select wire:model.live="statusFilter" :placeholder="null">
                    <option value="active">Ativos</option>
                    <option value="archived">Arquivados</option>
                    <option value="all">Todos</option>
                </x-ui.select>
            </div>
            <div class="w-full sm:w-44">
                <x-ui.select wire:model.live="categoryFilter" placeholder="Todas as categorias">
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            <x-catalog.button wire:click="create" class="w-full sm:w-auto">Novo desafio</x-catalog.button>
        </x-catalog.toolbar>

        <div class="max-w-full px-5 overflow-x-auto">
            <x-ui.data-table hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 text-start">Imagem</th>
                    <th scope="col" class="px-4 py-3 text-start">Título</th>
                    <th scope="col" class="px-4 py-3 text-start">Período</th>
                    <th scope="col" class="px-4 py-3 text-start">Meta</th>
                    <th scope="col" class="px-4 py-3 text-start">Categoria</th>
                    <th scope="col" class="px-4 py-3 text-start">Participantes</th>
                    <th scope="col" class="px-4 py-3 text-start">Situação</th>
                    <th scope="col" class="px-4 py-3 text-start">Ações</th>
                </x-slot:header>

                @forelse ($challenges as $challenge)
                    @php($imageUrl = SupabaseStorage::publicUrl('catalog', $challenge->image_path))
                    <tr wire:key="challenge-{{ $challenge->id }}" class="transition-colors duration-200">
                        <td class="px-4 py-4 whitespace-nowrap">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $challenge->title }}" class="h-12 w-12 rounded-lg object-cover">
                            @else
                                <div class="h-12 w-12 rounded-lg flex items-center justify-center" style="background-color: var(--bg-elevated);">
                                    <span class="text-xs" style="color: var(--text-muted);">Sem imagem</span>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <div class="text-sm font-medium" style="color: var(--text-primary);">{{ $challenge->title }}</div>
                            @if ($challenge->description !== '')
                                <div class="text-xs" style="color: var(--text-muted);">{{ Str::limit($challenge->description, 60) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">
                            {{ $challenge->start_date->format('d/m/Y') }} a {{ $challenge->end_date->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">
                            {{ number_format((float) $challenge->goal_km, 2, ',', '.') }} km
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            @if ($challenge->category)
                                <x-category-badge :color="$challenge->category->color">{{ $challenge->category->name }}</x-category-badge>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $challenge->participants_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex flex-wrap gap-1">
                                @if ($challenge->deleted_at)
                                    <x-ui.badge variant="danger">Arquivado</x-ui.badge>
                                @else
                                    <x-ui.badge variant="success">Ativo</x-ui.badge>
                                @endif
                                @if ($challenge->is_featured)
                                    <x-ui.badge variant="warning">Destaque</x-ui.badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex gap-2">
                                <x-catalog.button size="sm" variant="secondary" wire:click="edit({{ $challenge->id }})">Editar</x-catalog.button>
                                @if ($challenge->deleted_at)
                                    <x-catalog.button size="sm" variant="secondary" wire:click="restore({{ $challenge->id }})">Restaurar</x-catalog.button>
                                @else
                                    <x-catalog.button size="sm" variant="danger" wire:click="confirmArchive({{ $challenge->id }})">Arquivar</x-catalog.button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-0">
                            <x-ui.empty-state title="Nenhum desafio encontrado"
                                description="Tente ajustar a busca ou os filtros, ou crie um novo desafio." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <div class="flex items-center flex-col sm:flex-row justify-between px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$challenges" />
        </div>
    </x-ui.card>

    @if ($showModal)
        <x-catalog.modal :title="$editingId ? 'Editar desafio' : 'Novo desafio'">
            <form wire:submit="save" class="space-y-4">
                <x-ui.input label="Título *" wire:model="title" type="text" maxlength="255" :error="$errors->first('title')" />

                <x-ui.textarea label="Descrição" wire:model="description" rows="4" maxlength="2000" :error="$errors->first('description')" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Início *" wire:model="start_date" type="date" :error="$errors->first('start_date')" />
                    <x-ui.input label="Fim *" wire:model="end_date" type="date" :error="$errors->first('end_date')" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Meta (km) *" wire:model="goal_km" type="number" step="0.01" min="0.01" :error="$errors->first('goal_km')" />
                    <x-ui.select label="Categoria *" wire:model="category_id" placeholder="Selecione uma categoria" :error="$errors->first('category_id')">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <x-ui.checkbox wire:model="is_featured" label="Desafio em destaque"
                    description="Só um desafio fica em destaque: marcar este tira o destaque do atual." />

                <div class="space-y-2">
                    <label class="block text-sm font-medium" style="color: var(--text-secondary);">Imagem (JPG, PNG ou WebP, até 5 MB)</label>
                    @if ($image && $image->isPreviewable())
                        <img src="{{ $image->temporaryUrl() }}" alt="Prévia" class="h-32 rounded-lg">
                    @elseif ($existingImagePath && ! $removeImage)
                        <img src="{{ SupabaseStorage::publicUrl('catalog', $existingImagePath) }}" alt="Imagem atual" class="h-32 rounded-lg">
                    @endif
                    <x-form.file-input wire:model="image" id="challenge_image" accept="image/jpeg,image/png,image/webp" />
                    @error('image') <p class="text-xs text-red-400">{{ $message }}</p> @enderror
                    @if ($existingImagePath)
                        <x-ui.checkbox wire:model.live="removeImage" label="Remover a imagem atual" />
                    @endif
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <x-catalog.button variant="secondary" wire:click="closeModal">Cancelar</x-catalog.button>
                    <x-catalog.button type="submit" wire:loading.attr="disabled" wire:target="save,image">Salvar</x-catalog.button>
                </div>
            </form>
        </x-catalog.modal>
    @endif

    @if ($confirmingChallenge)
        <x-catalog.modal title="Arquivar desafio" close="cancelArchive" maxWidth="max-w-md">
            <p class="text-sm" style="color: var(--text-secondary);">
                Arquivar "{{ $confirmingChallenge->title }}"? Ele deixa de aparecer no app, mas a participação dos usuários é mantida e você pode restaurá-lo depois.
            </p>
            <div class="flex justify-end gap-3 pt-5">
                <x-catalog.button variant="secondary" wire:click="cancelArchive">Cancelar</x-catalog.button>
                <x-catalog.button variant="danger" wire:click="archive">Sim, arquivar</x-catalog.button>
            </div>
        </x-catalog.modal>
    @endif
</div>
