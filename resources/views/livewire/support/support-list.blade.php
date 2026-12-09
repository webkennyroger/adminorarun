<div class="space-y-5">
    <x-admin.page-header title="Tickets de Suporte"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Suporte']]">
        <x-slot:actions>
            <x-ui.button icon="plus" :href="route('support.index')" wire:navigate>Novo ticket</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.stat-tiles title="Tickets" :tiles="[
        ['label' => 'Total', 'value' => $totalTickets, 'action' => 'setFilter(\'all\')'],
        ['label' => 'Pendentes', 'value' => $pendingTickets, 'action' => 'setFilter(\'pending\')'],
        ['label' => 'Resolvidos', 'value' => $solvedTickets, 'action' => 'setFilter(\'solved\')'],
    ]" cols="grid-cols-3" />

    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <x-admin.filter-tabs :active="$status" action="setFilter" :tabs="[
            'all' => ['label' => 'Todos', 'count' => $totalTickets],
            'pending' => ['label' => 'Pendentes', 'count' => $pendingTickets],
            'solved' => ['label' => 'Resolvidos', 'count' => $solvedTickets],
        ]" />

        <div class="flex items-center gap-3">
            <div class="w-full sm:w-72">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por assunto ou ID…" label="Buscar tickets" />
            </div>
            <div class="w-20 shrink-0">
                <x-ui.select wire:model.live="perPage" :placeholder="false" aria-label="Tickets por página">
                    <option value="5">5</option>
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </x-ui.select>
            </div>
        </div>
    </div>

    <x-admin.bulk-bar :count="count($selected)" :total="$tickets->total()" :all="$selectAll" noun="tickets" />

    <x-ui.data-table>
        <x-slot:header>
            <th class="admin-col-check">
                <x-ui.table-checkbox header :checked="$selectAll" wire:model.live="selectAll" aria-label="Selecionar todos" />
            </th>
            <th>Ticket</th>
            <th>Assunto</th>
            <th>Solicitante</th>
            <th>Status</th>
            <th>Prioridade</th>
            <th>Criado em</th>
            <th class="admin-col-actions">Ações</th>
        </x-slot:header>

        @forelse ($tickets as $ticket)
            @php
                $statusVariant = match ($ticket->status) {
                    'resolved', 'solved' => 'success',
                    'closed' => 'neutral',
                    'pending' => 'warning',
                    default => 'info',
                };
                $statusLabel = match ($ticket->status) {
                    'open' => 'Aberto',
                    'pending' => 'Pendente',
                    'resolved', 'solved' => 'Resolvido',
                    'closed' => 'Fechado',
                    default => ucfirst($ticket->status),
                };
                $priorityVariant = match ($ticket->priority) {
                    'high' => 'danger',
                    'medium' => 'warning',
                    default => 'success',
                };
                $priorityLabel = match ($ticket->priority) {
                    'high' => 'Alta',
                    'medium' => 'Média',
                    'low' => 'Baixa',
                    default => ucfirst($ticket->priority),
                };
            @endphp
            <tr wire:key="{{ $ticket->id }}">
                <td class="admin-col-check">
                    <x-ui.table-checkbox wire:model.live="selected" value="{{ $ticket->id }}" aria-label="Selecionar {{ $ticket->ticket_id }}" />
                </td>
                <td class="whitespace-nowrap">
                    <a href="{{ route('support.show', $ticket) }}" wire:navigate class="num font-semibold text-(--accent-blue) underline-offset-4 hover:underline">{{ $ticket->ticket_id }}</a>
                </td>
                <td class="text-(--text-primary)">{{ Str::limit($ticket->subject, 40) }}</td>
                <td class="max-w-44">
                    <div class="truncate font-semibold text-(--text-primary)">{{ optional($ticket->user)->name ?? 'Desconhecido' }}</div>
                    <div class="truncate text-xs text-(--text-muted)">{{ optional($ticket->user)->email ?? 'Sem e-mail' }}</div>
                </td>
                <td class="whitespace-nowrap"><x-ui.badge :variant="$statusVariant" dot>{{ $statusLabel }}</x-ui.badge></td>
                <td class="whitespace-nowrap"><x-ui.badge :variant="$priorityVariant">{{ $priorityLabel }}</x-ui.badge></td>
                <td class="num whitespace-nowrap text-(--text-secondary)">{{ $ticket->created_at->format('d/m/Y H:i') }}</td>
                <td class="admin-col-actions">
                    <div class="flex justify-end gap-1.5">
                        <x-admin.row-button icon="eye" tip="Ver ticket" :href="route('support.show', $ticket)" />
                        <x-admin.row-button icon="trash" tip="Excluir ticket" tone="red"
                            @click="confirmAction({{ Js::from('Excluir o ticket '.$ticket->ticket_id.'? Esta ação não pode ser desfeita.') }}, () => $wire.confirmDelete({{ $ticket->id }}).then(() => $wire.delete()))" />
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="p-0">
                    <x-ui.empty-state title="Nenhum ticket" icon="lifebuoy" description="Ajuste os filtros ou a busca." />
                </td>
            </tr>
        @endforelse

        @if ($tickets->hasPages())
            <x-slot:footer>
                <x-ui.pagination :paginator="$tickets" />
            </x-slot:footer>
        @endif
    </x-ui.data-table>
</div>
