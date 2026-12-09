<div>
    <x-common.page-breadcrumb title="Chat" />

    <div class="grid gap-4 mb-6 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            'Conversas' => $totals['conversations'],
            'Mensagens' => $totals['messages'],
            'Mensagens nas últimas 24 h' => $totals['last_24h'],
            'Mensagens denunciadas' => $totals['reported'],
        ] as $label => $value)
            <x-ui.card>
                <x-ui.text size="sm" variant="muted">{{ $label }}</x-ui.text>
                <p class="mt-1 text-2xl font-semibold" style="color: var(--text-primary);">{{ number_format($value, 0, ',', '.') }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.alert variant="info" class="mb-6" title="Conversas privadas">
        O painel não lê as conversas. Aqui aparecem somente as mensagens que usuários denunciaram (a cópia guardada na
        denúncia) e os totais acima, sem conteúdo. Os anexos do chat são privados e não são exibidos.
    </x-ui.alert>

    <x-ui.card :padding="false">
        <x-slot:header>
            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <span class="text-sm" style="color: var(--text-secondary);">Mostrar</span>
                    <div class="w-24">
                        <x-ui.select wire:model.live="perPage" :placeholder="null">
                            @foreach (\App\Livewire\Chat\ChatIndex::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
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
                    <x-ui.input wire:model.live.debounce.300ms="search" type="text" placeholder="Pesquisar pelo motivo da denúncia..."
                        icon="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                </div>
            </div>
        </x-slot:header>

        @if ($connectionError)
            <x-moderation.connection-error />
        @else
            <x-ui.data-table>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3">Remetente</th>
                    <th scope="col" class="px-4 py-3">Denunciante</th>
                    <th scope="col" class="px-4 py-3">Mensagem denunciada</th>
                    <th scope="col" class="px-4 py-3">Motivo</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Denunciada em</th>
                    <th scope="col" class="px-4 py-3 text-right">Denúncia</th>
                </x-slot:header>

                @forelse ($reports as $report)
                    @php $message = $report->snapshot ?? []; @endphp
                    <tr wire:key="chat-report-{{ $report->id }}">
                        <td class="px-4 py-4 font-medium whitespace-nowrap" style="color: var(--text-primary);">
                            {{ \App\Support\AuthorLookup::label($authors, $message['author_id'] ?? null) }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">
                            {{ \App\Support\AuthorLookup::label($authors, $report->reporter_id) }}
                        </td>
                        <td class="px-4 py-4">
                            <div class="max-w-md">
                                <span class="block whitespace-pre-line" style="color: var(--text-secondary);">{{ \Illuminate\Support\Str::limit($message['content'] ?? '', 200) ?: '(sem texto)' }}</span>
                                @if (! empty($message['attachment_name']))
                                    <x-ui.badge size="xs">Anexo: {{ $message['attachment_name'] }}</x-ui.badge>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4" style="color: var(--text-secondary);">{{ \Illuminate\Support\Str::limit($report->reason, 60) }}</td>
                        <td class="px-4 py-4">
                            @if ($report->status === 'pending')
                                <x-ui.badge variant="warning" size="sm">Pendente</x-ui.badge>
                            @elseif ($report->status === 'resolved')
                                <x-ui.badge variant="success" size="sm">Resolvida</x-ui.badge>
                            @else
                                <x-ui.badge variant="info" size="sm">Descartada</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap" style="color: var(--text-secondary);">{{ $report->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-4 text-right">
                            <a href="{{ route('admin.reports.index', ['typeFilter' => 'message']) }}" wire:navigate
                                class="text-sm font-medium underline underline-offset-2" style="color: var(--text-secondary);">
                                Abrir denúncias
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-4">
                            <x-ui.empty-state title="Nenhuma mensagem denunciada"
                                description="Nenhum usuário denunciou mensagens de chat para os filtros selecionados." icon="document" />
                        </td>
                    </tr>
                @endforelse

                <x-slot:footer>
                    <x-ui.pagination :paginator="$reports" />
                </x-slot:footer>
            </x-ui.data-table>
        @endif
    </x-ui.card>
</div>
