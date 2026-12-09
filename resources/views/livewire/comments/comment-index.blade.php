<div>
    <x-common.page-breadcrumb title="Comentários" />

    <x-ui.card :padding="false">
        <x-slot:header>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <span class="text-sm" style="color: var(--text-secondary);">Mostrar</span>
                    <div class="w-24">
                        <x-ui.select wire:model.live="perPage" :placeholder="null">
                            @foreach (\App\Livewire\Comments\CommentIndex::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-44">
                        <x-ui.select wire:model.live="targetFilter" :placeholder="null">
                            <option value="">Posts e atividades</option>
                            <option value="post">Em posts / enquetes</option>
                            <option value="activity">Em atividades</option>
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-44">
                        <x-ui.select wire:model.live="kindFilter" :placeholder="null">
                            <option value="">Todos</option>
                            <option value="root">Comentários</option>
                            <option value="reply">Respostas</option>
                            <option value="media">Com foto</option>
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
                    <th scope="col" class="px-4 py-3">Comentário</th>
                    <th scope="col" class="px-4 py-3">Em</th>
                    <th scope="col" class="px-4 py-3">Respostas</th>
                    <th scope="col" class="px-4 py-3">Data</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </x-slot:header>

                @forelse ($comments as $comment)
                    <tr wire:key="comment-{{ $comment->id }}">
                        <td class="px-4 py-4 font-medium whitespace-nowrap" style="color: var(--text-primary);">
                            {{ \App\Support\AuthorLookup::label($authors, $comment->user_id) }}
                        </td>
                        <td class="px-4 py-4">
                            <div class="max-w-md space-y-2">
                                <span class="block whitespace-pre-line" style="color: var(--text-secondary);">{{ \Illuminate\Support\Str::limit($comment->body, 160) }}</span>
                                @if ($comment->media_path)
                                    <x-moderation.media bucket="comments" :paths="[$comment->media_path]" />
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">
                            {{ $comment->post_id ? 'Post #'.$comment->post_id : 'Atividade #'.$comment->activity_id }}
                            @if ($comment->parent_id)
                                <x-ui.badge size="xs">Resposta</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $comment->replies_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ $comment->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-4 text-right">
                            <button type="button" wire:click="askRemoval({{ $comment->id }})" title="Remover"
                                class="inline-flex items-center justify-center rounded-xl px-2.5 py-1 transition-all duration-200 hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:ring-offset-2"
                                style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                <x-ui.icon name="trash" class="w-4 h-4" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-4">
                            <x-ui.empty-state title="Nenhum comentário encontrado"
                                description="Ajuste a busca ou os filtros para encontrar comentários." icon="document" />
                        </td>
                    </tr>
                @endforelse

                <x-slot:footer>
                    <x-ui.pagination :paginator="$comments" />
                </x-slot:footer>
            </x-ui.data-table>
        @endif
    </x-ui.card>

    @if ($removalId !== null)
        <x-moderation.removal-modal title="Remover comentário"
            description="O comentário, suas respostas e a foto anexada serão apagados do app. Esta ação não pode ser desfeita."
            confirm="Sim, remover" />
    @endif
</div>
