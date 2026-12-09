<div>
    <x-common.page-breadcrumb title="Denúncias" />

    <x-ui.card :padding="false">
        <x-slot:header>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <span class="text-sm" style="color: var(--text-secondary);">Mostrar</span>
                    <div class="w-24">
                        <x-ui.select wire:model.live="perPage" :placeholder="null">
                            @foreach (\App\Livewire\Reports\ReportIndex::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-48">
                        <x-ui.select wire:model.live="typeFilter" :placeholder="null">
                            <option value="">Todos os tipos</option>
                            @foreach (\App\Livewire\Reports\ReportIndex::TARGET_TYPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full sm:w-44">
                        <x-ui.select wire:model.live="statusFilter" :placeholder="null">
                            <option value="">Todos os status</option>
                            @foreach (\App\Livewire\Reports\ReportIndex::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="w-full xl:w-[380px]">
                    <x-ui.input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar por motivo, texto ou autor..."
                        icon="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </div>
            </div>
        </x-slot:header>

        @if ($connectionError)
            <x-moderation.connection-error />
        @else
            <div class="p-4">
                <x-ui.data-table striped hoverable>
                    <x-slot:header>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Tipo</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Conteúdo denunciado</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Autor</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Denunciante</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Motivo</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Status</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Data</th>
                        <th scope="col" class="px-4 py-3 font-normal text-start">Ações</th>
                    </x-slot:header>

                    @forelse ($reports as $report)
                        <tr wire:key="report-{{ $report->id }}">
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.badge size="sm">{{ \App\Livewire\Reports\ReportIndex::TARGET_TYPES[$report->target_type] ?? $report->target_type }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-4">
                                <x-ui.text size="sm" class="max-w-xs">{{ $this->previewOf($report) }}</x-ui.text>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.text size="sm">{{ \App\Support\AuthorLookup::label($authors, $report->snapshot['author_id'] ?? null) }}</x-ui.text>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.text size="sm">{{ \App\Support\AuthorLookup::label($authors, $report->reporter_id) }}</x-ui.text>
                            </td>
                            <td class="px-4 py-4">
                                <x-ui.text size="sm" class="max-w-[14rem]">{{ \Illuminate\Support\Str::limit($report->reason, 60) }}</x-ui.text>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if ($report->status === 'pending')
                                    <x-ui.badge variant="warning" size="sm">Pendente</x-ui.badge>
                                @elseif ($report->status === 'resolved')
                                    <x-ui.badge variant="success" size="sm">Resolvida</x-ui.badge>
                                @else
                                    <x-ui.badge variant="info" size="sm">Descartada</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <x-ui.text size="sm" variant="muted">{{ $report->created_at->format('d/m/Y H:i') }}</x-ui.text>
                            </td>
                            <td class="px-4 py-4 text-sm font-medium whitespace-nowrap">
                                <button type="button" wire:click="view({{ $report->id }})" title="Ver detalhes"
                                    class="inline-flex items-center justify-center p-2 transition-colors rounded-lg hover:bg-[var(--bg-hover)]"
                                    style="color: var(--text-secondary);">
                                    <x-ui.icon name="eye" class="w-5 h-5" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-0">
                                <x-ui.empty-state title="Nenhuma denúncia encontrada"
                                    description="Não há denúncias para os filtros selecionados." />
                            </td>
                        </tr>
                    @endforelse
                </x-ui.data-table>
            </div>

            <div class="px-5 py-4" style="border-top: 1px solid var(--border-color);">
                <x-ui.pagination :paginator="$reports" />
            </div>
        @endif
    </x-ui.card>

    @if ($viewing)
        @php
            $snapshot = $viewing->snapshot ?? [];
            $author = $authors[$snapshot['author_id'] ?? null] ?? null;
            $reporter = $authors[$viewing->reporter_id] ?? null;
            $canRemove = in_array($viewing->target_type, \App\Support\ContentModeration::TYPES, true) && $contentExists;
            $canSuspend = $author !== null && ($author['role'] ?? null) === 'user' && ($author['status'] ?? null) !== 'banned';
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center backdrop-blur-sm"
            style="background-color: rgba(0, 0, 0, 0.5);" wire:click="closeView">
            <div class="w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto rounded-2xl shadow-2xl"
                style="background-color: var(--bg-surface); border: 1px solid var(--border-color);" wire:click.stop>
                <div class="flex items-center justify-between px-6 py-4" style="border-bottom: 1px solid var(--border-color);">
                    <x-ui.heading size="md">Denúncia #{{ $viewing->id }}</x-ui.heading>
                    <button type="button" wire:click="closeView" title="Fechar"
                        class="inline-flex items-center justify-center p-2 transition-colors rounded-lg hover:bg-[var(--bg-hover)]"
                        style="color: var(--text-secondary);">
                        <x-ui.icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <div class="px-6 py-5 space-y-5">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <x-ui.text size="sm" variant="muted">Denunciante</x-ui.text>
                            <div class="mt-1"><x-moderation.author :author="$reporter" /></div>
                        </div>
                        <div>
                            <x-ui.text size="sm" variant="muted">Autor do conteúdo</x-ui.text>
                            <div class="mt-1"><x-moderation.author :author="$author" /></div>
                        </div>
                        <div>
                            <x-ui.text size="sm" variant="muted">Status</x-ui.text>
                            <div class="mt-1">
                                @if ($viewing->status === 'pending')
                                    <x-ui.badge variant="warning" size="sm">Pendente</x-ui.badge>
                                @elseif ($viewing->status === 'resolved')
                                    <x-ui.badge variant="success" size="sm">Resolvida</x-ui.badge>
                                @else
                                    <x-ui.badge variant="info" size="sm">Descartada</x-ui.badge>
                                @endif
                                <x-ui.text size="sm" variant="muted" class="mt-1">{{ $viewing->created_at->format('d/m/Y H:i') }}</x-ui.text>
                            </div>
                        </div>
                    </div>

                    <div>
                        <x-ui.text size="sm" variant="muted">Motivo</x-ui.text>
                        <x-ui.text variant="strong">{{ $viewing->reason }}</x-ui.text>
                        @if ($viewing->details)
                            <x-ui.text class="mt-1 whitespace-pre-line">{{ $viewing->details }}</x-ui.text>
                        @endif
                    </div>

                    <x-ui.alert variant="warning" :title="'Conteúdo denunciado: '.(\App\Livewire\Reports\ReportIndex::TARGET_TYPES[$viewing->target_type] ?? $viewing->target_type)">
                        <div class="space-y-3" style="color: var(--text-primary);">
                            @switch($viewing->target_type)
                                @case('post')
                                    @if (! empty($snapshot['title']))
                                        <p class="font-medium">{{ $snapshot['title'] }}</p>
                                    @endif
                                    <p class="whitespace-pre-line">{{ $snapshot['content'] ?? '' }}</p>
                                    @if (($snapshot['type'] ?? 'post') === 'poll')
                                        <ul class="space-y-1 text-sm">
                                            @foreach ($snapshot['poll_options'] ?? [] as $option)
                                                <li>• {{ is_array($option) ? ($option['text'] ?? '') : $option }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <x-moderation.media bucket="posts" :paths="$snapshot['media_paths'] ?? []" />
                                    @break
                                @case('activity')
                                    <p class="font-medium">{{ $snapshot['title'] ?? '' }}</p>
                                    <p class="text-sm">{{ $snapshot['sport_type'] ?? '' }}@if (! empty($snapshot['location'])) · {{ $snapshot['location'] }}@endif</p>
                                    @if (! empty($snapshot['description']))
                                        <p class="whitespace-pre-line">{{ $snapshot['description'] }}</p>
                                    @endif
                                    <x-moderation.media bucket="posts" :paths="$snapshot['media_paths'] ?? []" />
                                    @break
                                @case('comment')
                                    <p class="whitespace-pre-line">{{ $snapshot['body'] ?? '' }}</p>
                                    <x-moderation.media bucket="comments" :paths="[$snapshot['media_path'] ?? null]" />
                                    @break
                                @case('story')
                                    <x-moderation.media bucket="stories" :paths="[$snapshot['media_path'] ?? null]" :type="$snapshot['media_type'] ?? null" />
                                    @break
                                @case('message')
                                    <p class="whitespace-pre-line">{{ $snapshot['content'] ?? '' }}</p>
                                    @if (! empty($snapshot['attachment_name']))
                                        <p class="text-sm italic">Anexo privado: {{ $snapshot['attachment_name'] }} (não exibido)</p>
                                    @endif
                                    @break
                                @case('club')
                                    <p class="font-medium">{{ $snapshot['name'] ?? '' }}</p>
                                    <p class="whitespace-pre-line">{{ $snapshot['description'] ?? '' }}</p>
                                    <x-moderation.media bucket="clubs" :paths="[$snapshot['image_path'] ?? null, $snapshot['avatar_path'] ?? null]" />
                                    @break
                                @case('user')
                                    <p class="font-medium">{{ trim(($snapshot['name'] ?? '').' '.($snapshot['last_name'] ?? '')) }} @if (! empty($snapshot['nickname']))({{ '@'.$snapshot['nickname'] }})@endif</p>
                                    @if (! empty($snapshot['bio']))
                                        <p class="whitespace-pre-line">{{ $snapshot['bio'] }}</p>
                                    @endif
                                    <x-moderation.media bucket="avatars" :paths="[$snapshot['avatar_path'] ?? null]" />
                                    <x-moderation.media bucket="covers" :paths="[$snapshot['cover_path'] ?? null]" />
                                    @break
                            @endswitch
                            <p class="text-xs italic" style="color: var(--text-muted);">
                                Cópia guardada no momento da denúncia.
                                @if (in_array($viewing->target_type, \App\Support\ContentModeration::TYPES, true))
                                    {{ $contentExists ? 'O conteúdo ainda está no app.' : 'O conteúdo já foi removido do app.' }}
                                @endif
                            </p>
                        </div>
                    </x-ui.alert>

                    <div>
                        <x-ui.textarea wire:model="actionNote" rows="3" label="Nota / motivo da decisão (obrigatório)"
                            placeholder="Registre o que foi decidido e por quê" :error="$errors->first('actionNote')" />
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3 px-6 py-4" style="border-top: 1px solid var(--border-color);">
                    @if ($canSuspend)
                        <button type="button" wire:click="suspendAuthor"
                            wire:confirm="Suspender a conta do autor? Ele não conseguirá mais entrar no app."
                            class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50"
                            style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                            Suspender autor
                        </button>
                    @endif

                    @if ($canRemove)
                        <button type="button" wire:click="removeContent"
                            wire:confirm="{{ $viewing->target_type === 'club' ? 'Ocultar este clube do app?' : 'Remover este conteúdo do app? Esta ação não pode ser desfeita.' }}"
                            class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50"
                            style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                            {{ $viewing->target_type === 'club' ? 'Ocultar clube' : 'Remover conteúdo' }}
                        </button>
                    @endif

                    @if ($viewing->status === 'pending')
                        <button type="button" wire:click="dismiss"
                            class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-emerald-500/30"
                            style="background-color: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-color);">
                            Descartar
                        </button>
                        <button type="button" wire:click="resolve"
                            class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 transition-all hover:from-emerald-400 hover:to-teal-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/50">
                            Resolver
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
