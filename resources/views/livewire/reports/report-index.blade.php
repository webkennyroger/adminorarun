<div>
    @php
        $statusBadges = [
            'pending' => ['warning', 'Pendente'],
            'reviewed' => ['info', 'Revisada'],
            'resolved' => ['success', 'Resolvida'],
        ];
    @endphp

    <x-admin.page-header title="Denúncias" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Denúncias']]" />

    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
            <x-admin.filter-tabs :active="$statusFilter" action="setStatusFilter" :colors="['pending' => 'var(--c-warning-ink)']" :tabs="[
                '' => ['label' => 'Todas', 'count' => $statusCounts['all']],
                'pending' => ['label' => 'Pendentes', 'count' => $statusCounts['pending']],
                'reviewed' => ['label' => 'Revisadas', 'count' => $statusCounts['reviewed']],
                'resolved' => ['label' => 'Resolvidas', 'count' => $statusCounts['resolved']],
            ]" />

            <div class="flex w-full flex-wrap items-center gap-3 sm:w-auto">
                <div class="w-28">
                    <x-ui.select wire:model.live="perPage" :placeholder="null" aria-label="Itens por página">
                        @foreach ([5, 10, 25, 50, -1] as $option)
                            <option value="{{ $option }}" @selected($perPage == $option)>{{ $option === -1 ? 'Todos' : $option }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="w-full sm:w-72">
                    <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar denúncias…" label="Buscar denúncias" />
                </div>
            </div>
        </div>

        <x-ui.data-table>
            <x-slot:header>
                <th>Denunciante</th>
                <th>Denunciado</th>
                <th>Motivo</th>
                <th>Status</th>
                <th>Data</th>
                <th class="admin-col-actions">Ações</th>
            </x-slot:header>

            @forelse ($reports as $report)
                @php [$badgeVariant, $badgeLabel] = $statusBadges[$report->status] ?? $statusBadges['resolved']; @endphp
                <tr wire:key="report-{{ $report->id }}">
                    <td class="font-semibold text-(--text-primary)">{{ $report->reporter?->name ?? 'Usuário removido' }}</td>
                    <td class="max-w-xs truncate text-(--text-secondary)">{{ $this->reportedContentLabel($report) }}</td>
                    <td class="max-w-xs truncate text-(--text-secondary)">{{ $report->reason }}</td>
                    <td><x-ui.badge :variant="$badgeVariant" dot>{{ $badgeLabel }}</x-ui.badge></td>
                    <td class="num whitespace-nowrap text-(--text-muted)">{{ $report->created_at->format('d/m/Y H:i') }}</td>
                    <td class="admin-col-actions">
                        <div class="flex justify-end gap-1.5">
                            <x-admin.row-button icon="eye" tip="Ver detalhes" wire:click="view({{ $report->id }})" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-0">
                        <x-ui.empty-state title="Nenhuma denúncia encontrada" icon="shield-exclamation" description="Nada para os filtros selecionados." />
                    </td>
                </tr>
            @endforelse

            <x-slot:footer>
                @if ($reports->hasPages())
                    <x-ui.pagination :paginator="$reports" />
                @else
                    <span class="num text-xs text-(--text-muted)">{{ number_format($reports->total(), 0, ',', '.') }} {{ $reports->total() === 1 ? 'denúncia' : 'denúncias' }}</span>
                @endif
            </x-slot:footer>
        </x-ui.data-table>
    </div>

    {{-- Detalhes e moderação --}}
    <x-ui.modal name="report-detail" maxWidth="2xl" icon="shield-exclamation" title="Detalhes da denúncia"
        :subtitle="$selectedReport ? '#'.$selectedReport->id : null">
        @if ($selectedReport)
            @php [$badgeVariant, $badgeLabel] = $statusBadges[$selectedReport->status] ?? $statusBadges['resolved']; @endphp
            <div class="space-y-6">
                <x-admin.form-section title="Denúncia">
                    <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="label-caps !text-[10px] text-(--text-muted)">Denunciante</dt>
                            <dd class="mt-1.5 flex items-center gap-2 text-[13px] font-semibold text-(--text-primary)">
                                <x-ui.avatar size="xs" :name="$selectedReport->reporter?->name" />
                                {{ $selectedReport->reporter?->name ?? 'Usuário removido' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="label-caps !text-[10px] text-(--text-muted)">Status</dt>
                            <dd class="mt-1.5"><x-ui.badge :variant="$badgeVariant" dot>{{ $badgeLabel }}</x-ui.badge></dd>
                        </div>
                        <div>
                            <dt class="label-caps !text-[10px] text-(--text-muted)">Denunciado</dt>
                            <dd class="mt-1.5 text-[13px] font-semibold text-(--text-primary)">{{ $this->reportedContentLabel($selectedReport) }}</dd>
                        </div>
                        <div>
                            <dt class="label-caps !text-[10px] text-(--text-muted)">Data</dt>
                            <dd class="num mt-1.5 text-[13px] text-(--text-primary)">{{ $selectedReport->created_at->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="label-caps !text-[10px] text-(--text-muted)">Motivo</dt>
                            <dd class="mt-1.5 text-[13px] font-semibold text-(--text-primary)">{{ $selectedReport->reason }}</dd>
                        </div>
                        @if ($selectedReport->details)
                            <div class="sm:col-span-2">
                                <dt class="label-caps !text-[10px] text-(--text-muted)">Detalhes</dt>
                                <dd class="mt-1.5 whitespace-pre-line text-[13px] text-(--text-secondary)">{{ $selectedReport->details }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-admin.form-section>

                {{-- Conteúdo denunciado --}}
                <x-ui.alert variant="warning" title="Conteúdo denunciado">
                    @if ($selectedReport->reportable_type && $selectedReport->reportable)
                        @php $reportableType = class_basename($selectedReport->reportable_type); @endphp
                        @if ($reportableType === 'Post')
                            <p class="font-semibold text-(--text-primary)">{{ $selectedReport->reportable->title }}</p>
                            <p class="mt-1 whitespace-pre-line">{{ strip_tags((string) $selectedReport->reportable->content) }}</p>
                        @elseif ($reportableType === 'Comment')
                            <p class="whitespace-pre-line">{{ $selectedReport->reportable->body }}</p>
                        @else
                            <p>{{ $reportableType }}</p>
                        @endif
                    @elseif ($selectedReport->reportable_type)
                        <p class="italic">Este conteúdo já foi excluído.</p>
                    @elseif ($selectedReport->reportedMessage)
                        <p class="whitespace-pre-line">{{ $selectedReport->reportedMessage->content }}</p>
                    @elseif ($selectedReport->reportedUser)
                        <p class="font-semibold text-(--text-primary)">{{ $selectedReport->reportedUser->name }}</p>
                        <p class="mt-1">{{ $selectedReport->reportedUser->email }}</p>
                    @else
                        <p class="italic">Nenhum conteúdo associado.</p>
                    @endif
                </x-ui.alert>
            </div>
        @endif

        <x-slot:footer>
            <div class="flex flex-wrap items-center justify-end gap-3">
                @if ($selectedReport)
                    @if ($selectedReport->reportedUser)
                        <x-ui.button size="sm" variant="danger" type="button" icon="no-symbol"
                            @click="confirmAction('Tem certeza que deseja banir este usuário?', () => $wire.banReportedUser({{ $selectedReport->id }}))">Banir usuário</x-ui.button>
                    @endif

                    @if ($selectedReport->reportable)
                        <x-ui.button size="sm" variant="danger" type="button" icon="trash"
                            @click="confirmAction('Tem certeza que deseja excluir o conteúdo denunciado?', () => $wire.deleteReportable({{ $selectedReport->id }}))">Excluir conteúdo</x-ui.button>
                    @endif

                    @if ($selectedReport->status !== 'resolved')
                        <x-ui.button size="sm" type="button" icon="check" wire:click="markResolved({{ $selectedReport->id }})">Marcar como resolvida</x-ui.button>
                    @endif
                @endif

                <x-ui.button size="sm" variant="secondary" type="button" @click="open = false">Fechar</x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.modal>
</div>
