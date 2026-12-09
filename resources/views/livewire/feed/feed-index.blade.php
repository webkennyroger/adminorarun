<div>
    <x-common.page-breadcrumb title="Feed (Posts e Enquetes)" />

    <x-ui.card :padding="false">
        <x-slot:header>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <span class="text-sm" style="color: var(--text-secondary);">Mostrar</span>
                    <div class="w-24">
                        <x-ui.select wire:model.live="perPage" :placeholder="null">
                            @foreach (\App\Livewire\Feed\FeedIndex::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-40">
                        <x-ui.select wire:model.live="typeFilter" :placeholder="null">
                            <option value="">Todos os tipos</option>
                            <option value="post">Posts</option>
                            <option value="poll">Enquetes</option>
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-48">
                        <x-ui.select wire:model.live="scopeFilter" :placeholder="null">
                            <option value="">Todos os escopos</option>
                            @foreach (\App\Livewire\Feed\FeedIndex::SCOPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="w-full xl:w-[380px]">
                    <x-ui.input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar por texto ou autor..."
                        icon="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </div>
            </div>
        </x-slot:header>

        @if ($connectionError)
            <x-moderation.connection-error />
        @else
            <x-ui.data-table>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3">Autor</th>
                    <th scope="col" class="px-4 py-3">Conteúdo</th>
                    <th scope="col" class="px-4 py-3">Tipo</th>
                    <th scope="col" class="px-4 py-3">Escopo</th>
                    <th scope="col" class="px-4 py-3">Curtidas</th>
                    <th scope="col" class="px-4 py-3">Comentários</th>
                    <th scope="col" class="px-4 py-3">Votos</th>
                    <th scope="col" class="px-4 py-3">Criado em</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </x-slot:header>

                @forelse ($posts as $post)
                    <tr wire:key="post-{{ $post->id }}">
                        <td class="px-4 py-4 font-medium" style="color: var(--text-primary);">
                            {{ \App\Support\AuthorLookup::label($authors, $post->user_id) }}
                        </td>
                        <td class="px-4 py-4">
                            <div class="max-w-xs">
                                @if ($post->title)
                                    <span class="block font-medium" style="color: var(--text-primary);">{{ \Illuminate\Support\Str::limit($post->title, 40) }}</span>
                                @endif
                                <span style="color: var(--text-secondary);">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 70) }}</span>
                                @if (count($post->media_paths) > 0)
                                    <x-ui.badge size="xs">{{ count($post->media_paths) }} mídia(s)</x-ui.badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            @if ($post->type === 'poll')
                                <x-ui.badge variant="info" size="sm">Enquete</x-ui.badge>
                            @else
                                <x-ui.badge variant="primary" size="sm">Post</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">
                            {{ \App\Livewire\Feed\FeedIndex::SCOPES[$post->scope] ?? $post->scope }}
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $post->likes_count }}</td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $post->comments_count }}</td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $post->type === 'poll' ? $post->votes_count : '—' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">
                            {{ $post->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="px-4 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="view({{ $post->id }})" title="Ver detalhes"
                                    class="inline-flex items-center justify-center rounded-xl px-2.5 py-1 transition-all duration-200 hover:bg-[var(--bg-hover)] focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:ring-offset-2"
                                    style="color: var(--text-secondary);">
                                    <x-ui.icon name="eye" class="w-4 h-4" />
                                </button>
                                <button type="button" wire:click="askRemoval({{ $post->id }})" title="Remover"
                                    class="inline-flex items-center justify-center rounded-xl px-2.5 py-1 transition-all duration-200 hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:ring-offset-2"
                                    style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                    <x-ui.icon name="trash" class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-4">
                            <x-ui.empty-state title="Nenhuma publicação encontrada"
                                description="Ajuste a busca ou os filtros para encontrar publicações." icon="document" />
                        </td>
                    </tr>
                @endforelse

                <x-slot:footer>
                    <x-ui.pagination :paginator="$posts" />
                </x-slot:footer>
            </x-ui.data-table>
        @endif
    </x-ui.card>

    @if ($viewing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 dark:bg-black/70" wire:click="closeView">
            <div class="rounded-2xl p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto"
                style="background-color: var(--bg-surface); border: 1px solid var(--border-color);" wire:click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-semibold" style="color: var(--text-primary);">
                        Detalhes {{ $viewing->type === 'poll' ? 'da enquete' : 'da publicação' }}
                    </h3>
                    <button type="button" wire:click="closeView" title="Fechar"
                        class="inline-flex items-center justify-center rounded-xl p-1.5 transition-all duration-200 hover:bg-[var(--bg-hover)]"
                        style="color: var(--text-secondary);">
                        <x-ui.icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    <x-moderation.author :author="$authors[$viewing->user_id] ?? null" />

                    @if ($viewing->title)
                        <p class="font-medium" style="color: var(--text-primary);">{{ $viewing->title }}</p>
                    @endif
                    <p class="whitespace-pre-line" style="color: var(--text-primary);">{{ $viewing->content }}</p>

                    <x-moderation.media bucket="posts" :paths="$viewing->media_paths" />

                    @if ($viewing->type === 'poll')
                        <ul class="space-y-2">
                            @forelse ($viewing->options as $option)
                                <li class="flex items-center justify-between px-3 py-2 rounded-lg" style="border: 1px solid var(--border-color);">
                                    <span style="color: var(--text-primary);">{{ $option->option_text }}</span>
                                    <span class="text-sm" style="color: var(--text-secondary);">{{ $option->votes_count }} votos</span>
                                </li>
                            @empty
                                <li class="text-sm" style="color: var(--text-secondary);">Nenhuma opção cadastrada.</li>
                            @endforelse
                        </ul>
                        <p class="text-sm" style="color: var(--text-secondary);">
                            Total: {{ $viewing->votes_count }} voto(s)
                            @if ($viewing->poll_expires_at) · encerra em {{ $viewing->poll_expires_at->format('d/m/Y H:i') }} @endif
                        </p>
                    @endif

                    <div class="grid grid-cols-3 gap-4 text-sm" style="color: var(--text-secondary);">
                        <div>Curtidas: <span style="color: var(--text-primary);">{{ $viewing->likes_count }}</span></div>
                        <div>Comentários: <span style="color: var(--text-primary);">{{ $viewing->comments_count }}</span></div>
                        <div>Escopo: <span style="color: var(--text-primary);">{{ \App\Livewire\Feed\FeedIndex::SCOPES[$viewing->scope] ?? $viewing->scope }}</span></div>
                    </div>
                    <p class="text-sm" style="color: var(--text-secondary);">Criado em {{ $viewing->created_at->format('d/m/Y H:i') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if ($removalId !== null)
        <x-moderation.removal-modal title="Remover publicação"
            description="A publicação, seus comentários, curtidas, votos e mídias serão apagados do app. Esta ação não pode ser desfeita."
            confirm="Sim, remover" />
    @endif
</div>
