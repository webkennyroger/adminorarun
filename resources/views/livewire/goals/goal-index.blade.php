@php
    $metrics = ['users' => 'Usuários', 'sales' => 'Vendas', 'expenses' => 'Despesas', 'revenue' => 'Renda'];
    $periods = ['monthly' => 'Mensal', 'quarterly' => 'Trimestral', 'semiannual' => 'Semestral', 'annual' => 'Anual'];
    $periodNames = $periods + ['weekly' => 'Semanal', 'yearly' => 'Anual'];
    $ids = $goals->pluck('id')->all();
    $pageSelected = $ids && ! array_diff($ids, array_map('intval', (array) $selected));
    $isEditing = filled($goalId);
@endphp
<div class="space-y-4">
    <x-admin.page-header title="Metas"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Metas']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Nova meta</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Busca e itens por página --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="w-full sm:w-80"><x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por título ou métrica…" label="Buscar metas" /></div>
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

    <x-admin.bulk-bar :count="count((array) $selected)" :total="$goals->total()" :all="true" noun="metas" />

    <x-ui.data-table>
        <x-slot:header>
            <th class="admin-col-check"><x-ui.table-checkbox header :checked="$pageSelected" wire:click="toggleSelectAll" aria-label="Selecionar todas da página" /></th>
            <th>Meta</th>
            <th class="hidden md:table-cell">Métrica</th>
            <th class="hidden md:table-cell">Período</th>
            <th class="text-right">Valor alvo</th>
            <th class="hidden lg:table-cell">Janela</th>
            <th class="admin-col-actions">Ações</th>
        </x-slot:header>

        @forelse ($goals as $goal)
            <tr wire:key="goal-{{ $goal->id }}">
                <td class="admin-col-check"><x-ui.table-checkbox wire:model.live="selected" value="{{ $goal->id }}" aria-label="Selecionar {{ $goal->title }}" /></td>
                <td>
                    <button type="button" wire:click="edit({{ $goal->id }})" class="text-left font-semibold text-(--text-primary) hover:underline">{{ $goal->title ?: '-' }}</button>
                </td>
                <td class="hidden md:table-cell"><x-ui.badge variant="info">{{ $metrics[$goal->metric] ?? ucfirst($goal->metric) }}</x-ui.badge></td>
                <td class="hidden text-(--text-secondary) md:table-cell">{{ $periodNames[$goal->period] ?? ucfirst($goal->period) }}</td>
                <td class="num whitespace-nowrap text-right font-semibold text-(--accent-blue)">
                    @if (in_array($goal->metric, ['revenue', 'expenses']))
                        R$ {{ number_format($goal->target_value, 2, ',', '.') }}
                    @else
                        {{ number_format($goal->target_value, 0, ',', '.') }}
                    @endif
                </td>
                <td class="num hidden whitespace-nowrap text-(--text-secondary) lg:table-cell">{{ $goal->start_date->format('d/m/Y') }} &rarr; {{ $goal->end_date->format('d/m/Y') }}</td>
                <td class="admin-col-actions">
                    <div class="flex flex-col items-end gap-1.5 sm:flex-row sm:justify-end">
                        <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit({{ $goal->id }})" />
                        <x-admin.row-button icon="trash" tip="Excluir" tone="red"
                            @click="confirmAction({{ \Illuminate\Support\Js::from('Excluir a meta '.$goal->title.'? Esta ação não pode ser desfeita.') }}, () => $wire.delete({{ $goal->id }}))" />
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <x-ui.empty-state title="Nenhuma meta" icon="flag"
                        :description="filled($search) ? 'Ajuste a busca.' : 'Crie a primeira meta.'" />
                </td>
            </tr>
        @endforelse

        @if ($goals->hasPages())
            <x-slot:footer><x-ui.pagination :paginator="$goals" /></x-slot:footer>
        @endif
    </x-ui.data-table>

    {{-- Criar / editar --}}
    <x-ui.modal name="goal-form" maxWidth="2xl" icon="flag" :title="$isEditing ? 'Editar meta' : 'Nova meta'"
        :subtitle="$isEditing ? 'Dados da meta' : 'Métrica, período e alvo'" form="goal-form" target="save,update">
        <form wire:submit="$wire.goalId ? $wire.update() : $wire.save()" id="goal-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Meta">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <x-ui.input label="Título" wire:model="title" type="text" :error="$errors->first('title')" />
                    </div>
                    <x-ui.select label="Métrica" wire:model="metric" :placeholder="null" :error="$errors->first('metric')">
                        @foreach ($metrics as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Período" wire:model="period" :placeholder="null" :error="$errors->first('period')">
                        @foreach ($periods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="md:col-span-2">
                        <x-ui.input label="Valor alvo" wire:model="target_value" type="number" step="0.01" min="0" :error="$errors->first('target_value')" />
                    </div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Janela">
                <div class="grid gap-4 md:grid-cols-2">
                    <x-ui.date-picker label="Data de início" wire:model="start_date" :error="$errors->first('start_date')" />
                    <x-ui.date-picker label="Data de fim" wire:model="end_date" :error="$errors->first('end_date')" />
                </div>
            </x-admin.form-section>
        </form>
    </x-ui.modal>
</div>
