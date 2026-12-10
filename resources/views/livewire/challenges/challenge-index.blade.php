@php
    $ids = $challenges->pluck('id')->all();
    $pageSelected = $ids && ! array_diff($ids, array_map('intval', (array) $selected));
    $isEditing = filled($challengeId);
@endphp
<div class="space-y-4">
    <x-admin.page-header title="Desafios"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Desafios']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Novo desafio</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Busca e itens por página --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="w-full sm:w-80"><x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por título ou descrição…" label="Buscar desafios" /></div>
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

    <x-admin.bulk-bar :count="count((array) $selected)" :total="$challenges->total()" :all="true" noun="desafios" />

    <x-ui.data-table>
        <x-slot:header>
            <th class="admin-col-check"><x-ui.table-checkbox header :checked="$pageSelected" wire:click="toggleSelectAll" aria-label="Selecionar todos da página" /></th>
            <th>Desafio</th>
            <th class="hidden lg:table-cell">Categoria</th>
            <th class="hidden md:table-cell">Período</th>
            <th class="hidden text-right sm:table-cell">Meta</th>
            <th class="admin-col-actions">Ações</th>
        </x-slot:header>

        @forelse ($challenges as $challenge)
            <tr wire:key="challenge-{{ $challenge->id }}">
                <td class="admin-col-check"><x-ui.table-checkbox wire:model.live="selected" value="{{ $challenge->id }}" aria-label="Selecionar {{ $challenge->title }}" /></td>
                <td>
                    <button type="button" wire:click="view({{ $challenge->id }})" class="group flex min-w-0 items-center gap-3 text-left">
                        <x-admin.thumb :url="$challenge->image ? Storage::url($challenge->image) : null" icon="trophy" size="size-12" class="max-sm:hidden" />
                        <span class="min-w-0">
                            <span class="block max-w-[7.5rem] truncate font-semibold sm:max-w-[22rem] text-(--text-primary) group-hover:underline">{{ $challenge->title }}</span>
                            <span class="block max-w-[7.5rem] truncate text-xs sm:max-w-[22rem] text-(--text-muted)">{{ Str::limit(strip_tags($challenge->description), 60) }}</span>
                        </span>
                    </button>
                </td>
                <td class="hidden lg:table-cell">
                    @if ($challenge->category)
                        <x-category-badge :color="$challenge->category->color">{{ $challenge->category->name }}</x-category-badge>
                    @else
                        <span class="text-xs text-(--text-muted)">N/A</span>
                    @endif
                </td>
                <td class="num hidden whitespace-nowrap text-(--text-secondary) md:table-cell">{{ $challenge->start_date->format('d/m/Y') }} &rarr; {{ $challenge->end_date->format('d/m/Y') }}</td>
                <td class="num hidden whitespace-nowrap text-right sm:table-cell">{{ number_format($challenge->goal_km, 2, ',', '.') }} km</td>
                <td class="admin-col-actions">
                    <div class="flex flex-col items-end gap-1.5 sm:flex-row sm:justify-end">
                        <x-admin.row-button icon="eye" tip="Ver detalhes" tone="amber" wire:click="view({{ $challenge->id }})" />
                        <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit({{ $challenge->id }})" />
                        <x-admin.row-button icon="trash" tip="Excluir" tone="red"
                            @click="confirmAction({{ \Illuminate\Support\Js::from('Excluir o desafio '.$challenge->title.'? Esta ação não pode ser desfeita.') }}, () => $wire.delete({{ $challenge->id }}))" />
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <x-ui.empty-state title="Nenhum desafio" icon="trophy"
                        :description="filled($search) ? 'Ajuste a busca.' : 'Crie o primeiro desafio.'" />
                </td>
            </tr>
        @endforelse

        @if ($challenges->hasPages())
            <x-slot:footer><x-ui.pagination :paginator="$challenges" /></x-slot:footer>
        @endif
    </x-ui.data-table>

    {{-- Criar / editar --}}
    <x-ui.modal name="challenge-form" maxWidth="2xl" icon="trophy" :title="$isEditing ? 'Editar desafio' : 'Novo desafio'"
        :subtitle="$isEditing ? 'Dados do desafio' : 'Meta em quilômetros'" form="challenge-form" target="save,update">
        <form wire:submit="$wire.challengeId ? $wire.update() : $wire.save()" id="challenge-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Dados">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <x-ui.input label="Título" wire:model="title" type="text" :error="$errors->first('title')" />
                    </div>
                    <x-ui.select label="Categoria" wire:model="category_id" placeholder="Selecione uma categoria" :error="$errors->first('category_id')">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input label="Meta (km)" wire:model="goal_km" type="number" step="0.01" min="0" :error="$errors->first('goal_km')" />
                    <x-ui.date-picker label="Data de início" wire:model="start_date" :error="$errors->first('start_date')" />
                    <x-ui.date-picker label="Data de fim" wire:model="end_date" :error="$errors->first('end_date')" />
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Descrição">
                <x-admin.rich-field model="description" :value="$description ?? ''" :version="$formVersion" height="140px" :error="$errors->first('description')" />
            </x-admin.form-section>

            <x-admin.form-section title="Capa">
                <x-ui.file-upload model="image" removeModel="removeImage" :file="$image" :current="$existing_image ? Storage::url($existing_image) : null"
                    :removed="$removeImage" accept="image/*" hint="JPG, PNG ou WebP, até 2 MB." :error="$errors->first('image')" />
            </x-admin.form-section>

            <div class="chamfer p-4">
                <x-ui.switch label="Destaque do mês" description="Só um desafio fica em destaque por vez." wire:model="is_featured" />
            </div>
        </form>
    </x-ui.modal>

    {{-- Detalhes --}}
    <x-ui.modal name="challenge-detail" maxWidth="2xl" icon="eye" title="Detalhes do desafio" :subtitle="$selectedChallenge?->title ?? ''">
        @if ($selectedChallenge)
            <div class="space-y-6">
                @if ($selectedChallenge->image)
                    <img src="{{ Storage::url($selectedChallenge->image) }}" alt="{{ $selectedChallenge->title }}" class="h-48 w-full border border-(--border-color) object-cover">
                @endif

                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <dt class="label-caps text-(--text-muted)">Título</dt>
                        <dd class="mt-1 text-sm font-semibold text-(--text-primary)">{{ $selectedChallenge->title }}</dd>
                    </div>
                    <div>
                        <dt class="label-caps text-(--text-muted)">Início</dt>
                        <dd class="num mt-1 text-sm text-(--text-primary)">{{ $selectedChallenge->start_date->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="label-caps text-(--text-muted)">Fim</dt>
                        <dd class="num mt-1 text-sm text-(--text-primary)">{{ $selectedChallenge->end_date->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="label-caps text-(--text-muted)">Meta</dt>
                        <dd class="num mt-1 text-sm text-(--text-primary)">{{ number_format($selectedChallenge->goal_km, 2, ',', '.') }} km</dd>
                    </div>
                    <div>
                        <dt class="label-caps text-(--text-muted)">Categoria</dt>
                        <dd class="mt-1">
                            @if ($selectedChallenge->category)
                                <x-category-badge :color="$selectedChallenge->category->color">{{ $selectedChallenge->category->name }}</x-category-badge>
                            @else
                                <span class="text-sm text-(--text-muted)">N/A</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="label-caps text-(--text-muted)">Descrição</dt>
                        <dd class="mt-1 text-[13px] leading-relaxed text-(--text-primary) [&_a]:text-(--accent-blue) [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5">{!! \App\Support\HtmlSanitizer::clean($selectedChallenge->description) !!}</dd>
                    </div>
                </dl>
            </div>
        @endif

        <x-slot:footer>
            <x-ui.button variant="ghost" type="button" @click="$dispatch('close-modal', 'challenge-detail')">Fechar</x-ui.button>
            @if ($selectedChallenge)
                <x-ui.button type="button" icon="pencil-square" wire:click="edit({{ $selectedChallenge->id }})" @click="$dispatch('close-modal', 'challenge-detail')">Editar</x-ui.button>
            @endif
        </x-slot:footer>
    </x-ui.modal>
</div>
