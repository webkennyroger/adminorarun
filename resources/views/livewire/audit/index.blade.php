<div>
    <x-common.page-breadcrumb title="Auditoria" />

    <x-ui.card :padding="false">
        <!-- Filtros -->
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-end"
            style="border-bottom: 1px solid var(--border-color);">
            <div class="relative z-20 w-full sm:w-64">
                <x-form.multiple-select wire:model.live="action" :multiple="false" placeholder="Todas as ações"
                    :options="array_merge(
                        [['value' => '', 'label' => 'Todas as ações']],
                        $actions->map(fn ($name) => ['value' => $name, 'label' => $name])->all(),
                    )" />
            </div>

            <div class="relative z-20 w-full sm:w-64">
                <x-form.multiple-select wire:model.live="admin" :multiple="false" placeholder="Todos os administradores"
                    :options="array_merge(
                        [['value' => '', 'label' => 'Todos os administradores']],
                        $admins->map(fn ($user) => ['value' => (string) $user->id, 'label' => $user->name])->all(),
                    )" />
            </div>
        </div>

        <!-- Tabela -->
        <div class="p-4">
            <x-ui.data-table striped hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Data</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Administrador</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Ação</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Alvo</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Detalhes</th>
                </x-slot:header>

                @forelse ($logs as $log)
                    <tr wire:key="log-{{ $log->id }}">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.text size="sm" variant="muted">{{ $log->created_at?->format('d/m/Y H:i:s') }}</x-ui.text>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.text size="sm" variant="strong">{{ $log->admin?->name ?? 'Administrador removido' }}</x-ui.text>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.badge size="sm">{{ $log->action }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.text size="sm">{{ $log->target_type }} #{{ $log->target_id }}</x-ui.text>
                        </td>
                        <td class="px-4 py-4">
                            @if ($log->details)
                                <dl class="space-y-0.5 text-xs" style="color: var(--text-secondary);">
                                    @foreach ($log->details as $key => $value)
                                        <div>
                                            <dt class="inline font-medium">{{ $key }}:</dt>
                                            <dd class="inline">{{ is_scalar($value) || $value === null ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <x-ui.empty-state title="Nenhum registro encontrado"
                                description="Nenhuma ação do administrador foi registrada para os filtros selecionados." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <!-- Paginação -->
        <div class="px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$logs" />
        </div>
    </x-ui.card>
</div>
