<div>
    <x-common.page-breadcrumb title="Stories" />

    <x-ui.card :padding="false">
        <x-slot:header>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <span class="text-sm" style="color: var(--text-secondary);">Mostrar</span>
                    <div class="w-24">
                        <x-ui.select wire:model.live="perPage" :placeholder="null">
                            @foreach (\App\Livewire\Stories\StoryIndex::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-56">
                        <x-ui.select wire:model.live="statusFilter" :placeholder="null">
                            <option value="active">Ativos ({{ $totals['active'] }})</option>
                            <option value="expired">Expirados ({{ $totals['expired'] }})</option>
                            <option value="all">Todos ({{ $totals['active'] + $totals['expired'] }})</option>
                        </x-ui.select>
                    </div>
                </div>

                <div class="w-full xl:w-[380px]">
                    <x-ui.input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar por autor..."
                        icon="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </div>
            </div>
        </x-slot:header>

        @if ($connectionError)
            <x-moderation.connection-error />
        @else
            <x-ui.data-table>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3">Mídia</th>
                    <th scope="col" class="px-4 py-3">Autor</th>
                    <th scope="col" class="px-4 py-3">Tipo</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Publicado em</th>
                    <th scope="col" class="px-4 py-3">Expira em</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </x-slot:header>

                @forelse ($stories as $story)
                    <tr wire:key="story-{{ $story->id }}">
                        <td class="px-4 py-4">
                            <x-moderation.media bucket="stories" :paths="[$story->media_path]" :type="$story->media_type" />
                        </td>
                        <td class="px-4 py-4 font-medium whitespace-nowrap" style="color: var(--text-primary);">
                            {{ \App\Support\AuthorLookup::label($authors, $story->user_id) }}
                        </td>
                        <td class="px-4 py-4">
                            <x-ui.badge variant="info" size="sm">{{ $story->media_type === 'video' ? 'Vídeo' : 'Imagem' }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-4">
                            @if ($story->expires_at->isFuture())
                                <x-ui.badge variant="success" size="sm">Ativo</x-ui.badge>
                            @else
                                <x-ui.badge size="sm">Expirado</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ $story->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ $story->expires_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-4 text-right">
                            <button type="button" wire:click="askRemoval({{ $story->id }})" title="Remover"
                                class="inline-flex items-center justify-center rounded-xl px-2.5 py-1 transition-all duration-200 hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:ring-offset-2"
                                style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                <x-ui.icon name="trash" class="w-4 h-4" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-4">
                            <x-ui.empty-state title="Nenhum story encontrado"
                                description="Não há stories para o filtro selecionado." icon="photo" />
                        </td>
                    </tr>
                @endforelse

                <x-slot:footer>
                    <x-ui.pagination :paginator="$stories" />
                </x-slot:footer>
            </x-ui.data-table>
        @endif
    </x-ui.card>

    @if ($removalId !== null)
        <x-moderation.removal-modal title="Remover story"
            description="O story será apagado do app e a mídia será removida do Storage. Esta ação não pode ser desfeita."
            confirm="Sim, remover" />
    @endif
</div>
