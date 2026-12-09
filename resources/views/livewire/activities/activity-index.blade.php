<div>
    <x-common.page-breadcrumb title="Atividades" />

    <x-ui.card :padding="false">
        <x-slot:header>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <span class="text-sm" style="color: var(--text-secondary);">Mostrar</span>
                    <div class="w-24">
                        <x-ui.select wire:model.live="perPage" :placeholder="null">
                            @foreach (\App\Livewire\Activities\ActivityList::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-44">
                        <x-ui.select wire:model.live="sportFilter" :placeholder="null">
                            <option value="">Todos os esportes</option>
                            @foreach ($sports as $sport)
                                <option value="{{ $sport }}">{{ $sport }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-44">
                        <x-ui.select wire:model.live="privacyFilter" :placeholder="null">
                            <option value="">Toda visibilidade</option>
                            @foreach (\App\Livewire\Activities\ActivityList::PRIVACIES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <div class="w-full sm:w-56">
                        <x-ui.input wire:model.live.debounce.300ms="userSearch" type="text" placeholder="Usuário..."
                            icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </div>
                    <div class="w-full sm:w-72">
                        <x-ui.input wire:model.live.debounce.300ms="search" type="text" placeholder="Título ou descrição..."
                            icon="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                    </div>
                </div>
            </div>
        </x-slot:header>

        @if ($connectionError)
            <x-moderation.connection-error />
        @else
            <x-ui.data-table>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3">Usuário</th>
                    <th scope="col" class="px-4 py-3">Atividade</th>
                    <th scope="col" class="px-4 py-3">Esporte</th>
                    <th scope="col" class="px-4 py-3">Distância</th>
                    <th scope="col" class="px-4 py-3">Duração</th>
                    <th scope="col" class="px-4 py-3">Visibilidade</th>
                    <th scope="col" class="px-4 py-3">Curtidas</th>
                    <th scope="col" class="px-4 py-3">Comentários</th>
                    <th scope="col" class="px-4 py-3">Data</th>
                    <th scope="col" class="px-4 py-3 text-right">Ações</th>
                </x-slot:header>

                @forelse ($activities as $activity)
                    <tr wire:key="activity-{{ $activity->id }}">
                        <td class="px-4 py-4 font-medium whitespace-nowrap" style="color: var(--text-primary);">
                            {{ \App\Support\AuthorLookup::label($authors, $activity->user_id) }}
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-primary);">
                            <span class="block max-w-xs">{{ \Illuminate\Support\Str::limit($activity->title, 50) }}</span>
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $activity->sport_type }}</td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ number_format($activity->distance_m / 1000, 2, ',', '.') }} km</td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ gmdate('H:i:s', (int) $activity->duration_s) }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.badge size="sm" :variant="$activity->privacy === 'public' ? 'primary' : 'default'">
                                {{ \App\Livewire\Activities\ActivityList::PRIVACIES[$activity->privacy] ?? $activity->privacy }}
                            </x-ui.badge>
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $activity->likes_count }}</td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ $activity->comments_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ $activity->start_time->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="view({{ $activity->id }})" title="Ver detalhes"
                                    class="inline-flex items-center justify-center rounded-xl px-2.5 py-1 transition-all duration-200 hover:bg-[var(--bg-hover)] focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:ring-offset-2"
                                    style="color: var(--text-secondary);">
                                    <x-ui.icon name="eye" class="w-4 h-4" />
                                </button>
                                <button type="button" wire:click="askRemoval({{ $activity->id }})" title="Remover"
                                    class="inline-flex items-center justify-center rounded-xl px-2.5 py-1 transition-all duration-200 hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:ring-offset-2"
                                    style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                    <x-ui.icon name="trash" class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-4">
                            <x-ui.empty-state title="Nenhuma atividade encontrada"
                                description="Ajuste a busca ou os filtros para encontrar atividades." icon="bolt" />
                        </td>
                    </tr>
                @endforelse

                <x-slot:footer>
                    <x-ui.pagination :paginator="$activities" />
                </x-slot:footer>
            </x-ui.data-table>
        @endif
    </x-ui.card>

    @if ($viewing)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 dark:bg-black/70" wire:click="closeView">
            <div class="rounded-2xl p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto"
                style="background-color: var(--bg-surface); border: 1px solid var(--border-color);" wire:click.stop>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xl font-semibold" style="color: var(--text-primary);">Detalhes da atividade</h3>
                    <button type="button" wire:click="closeView" title="Fechar"
                        class="inline-flex items-center justify-center rounded-xl p-1.5 transition-all duration-200 hover:bg-[var(--bg-hover)]"
                        style="color: var(--text-secondary);">
                        <x-ui.icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <div class="space-y-4">
                    <x-moderation.author :author="$authors[$viewing->user_id] ?? null" />
                    <p class="font-medium" style="color: var(--text-primary);">{{ $viewing->title }}</p>
                    @if ($viewing->description)
                        <p class="whitespace-pre-line" style="color: var(--text-primary);">{{ $viewing->description }}</p>
                    @endif
                    <x-moderation.media bucket="posts" :paths="$viewing->media_paths" />
                    <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3" style="color: var(--text-secondary);">
                        <div>Esporte: <span style="color: var(--text-primary);">{{ $viewing->sport_type }}</span></div>
                        <div>Distância: <span style="color: var(--text-primary);">{{ number_format($viewing->distance_m / 1000, 2, ',', '.') }} km</span></div>
                        <div>Duração: <span style="color: var(--text-primary);">{{ gmdate('H:i:s', (int) $viewing->duration_s) }}</span></div>
                        <div>Calorias: <span style="color: var(--text-primary);">{{ number_format($viewing->calories, 0, ',', '.') }}</span></div>
                        <div>Visibilidade: <span style="color: var(--text-primary);">{{ \App\Livewire\Activities\ActivityList::PRIVACIES[$viewing->privacy] ?? $viewing->privacy }}</span></div>
                        <div>Trajeto: <span style="color: var(--text-primary);">{{ $viewing->has_route ? 'gravado (não exibido)' : 'sem trajeto' }}</span></div>
                        @if ($viewing->location)
                            <div class="col-span-2">Local: <span style="color: var(--text-primary);">{{ $viewing->location }}</span></div>
                        @endif
                    </div>
                    <p class="text-sm" style="color: var(--text-secondary);">{{ $viewing->start_time->format('d/m/Y H:i') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if ($removalId !== null)
        <x-moderation.removal-modal title="Remover atividade"
            description="A atividade, seus comentários, curtidas e mídias serão apagados do app. Esta ação não pode ser desfeita."
            confirm="Sim, remover" />
    @endif
</div>
