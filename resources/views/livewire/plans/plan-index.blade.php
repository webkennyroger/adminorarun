<div>
    <x-common.page-breadcrumb title="Planos de treino" />

    <x-ui.card :padding="false" class="pt-4">
        <x-catalog.toolbar placeholder="Pesquisar plano...">
            <x-catalog.button wire:click="create" class="w-full sm:w-auto">Novo plano</x-catalog.button>
        </x-catalog.toolbar>

        <div class="max-w-full px-5 overflow-x-auto">
            <x-ui.data-table hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 text-start">Plano</th>
                    <th scope="col" class="px-4 py-3 text-start">Modalidade</th>
                    <th scope="col" class="px-4 py-3 text-start">Nível</th>
                    <th scope="col" class="px-4 py-3 text-start">Duração</th>
                    <th scope="col" class="px-4 py-3 text-start">Treinos</th>
                    <th scope="col" class="px-4 py-3 text-start">Inscritos</th>
                    <th scope="col" class="px-4 py-3 text-start">Ações</th>
                </x-slot:header>

                @forelse ($plans as $plan)
                    <tr wire:key="plan-{{ $plan->id }}">
                        <td class="px-4 py-4">
                            <div class="text-sm font-medium" style="color: var(--text-primary);">{{ $plan->title }}</div>
                            @if ($plan->description !== '')
                                <div class="text-xs" style="color: var(--text-muted);">{{ Str::limit($plan->description, 70) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $plan->sport_type }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $levels[$plan->level] ?? $plan->level }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $plan->weeks }} {{ $plan->weeks === 1 ? 'semana' : 'semanas' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $plan->workouts_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">
                            {{ $plan->enrollments_count }}
                            <span class="text-xs" style="color: var(--text-muted);">({{ $plan->active_enrollments_count }} ativos)</span>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex gap-2">
                                <a href="{{ route('admin.plans.show', $plan->id) }}" wire:navigate
                                    class="inline-flex items-center justify-center font-semibold rounded-xl px-3 py-1.5 text-xs bg-gradient-to-r from-emerald-500 to-teal-600 text-white">Treinos</a>
                                <x-catalog.button size="sm" variant="secondary" wire:click="edit({{ $plan->id }})">Editar</x-catalog.button>
                                <x-catalog.button size="sm" variant="danger" wire:click="confirmDelete({{ $plan->id }})">Excluir</x-catalog.button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-0">
                            <x-ui.empty-state title="Nenhum plano encontrado"
                                description="Tente ajustar a busca ou crie um novo plano de treino." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <div class="flex items-center flex-col sm:flex-row justify-between px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$plans" />
        </div>
    </x-ui.card>

    @if ($showModal)
        <x-catalog.modal :title="$editingId ? 'Editar plano' : 'Novo plano'">
            <form wire:submit="save" class="space-y-4">
                <x-ui.input label="Título *" wire:model="title" type="text" maxlength="255" :error="$errors->first('title')" />

                <x-ui.textarea label="Descrição" wire:model="description" rows="4" maxlength="2000" :error="$errors->first('description')" />

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-ui.input label="Modalidade *" wire:model="sport_type" type="text" maxlength="100" :error="$errors->first('sport_type')" />
                    <x-ui.input label="Semanas *" wire:model="weeks" type="number" min="1" max="52" :error="$errors->first('weeks')" />
                    <x-ui.select label="Nível *" wire:model="level" :placeholder="null" :error="$errors->first('level')">
                        @foreach ($levels as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <x-catalog.button variant="secondary" wire:click="closeModal">Cancelar</x-catalog.button>
                    <x-catalog.button type="submit">Salvar</x-catalog.button>
                </div>
            </form>
        </x-catalog.modal>
    @endif

    @if ($confirmingPlan)
        <x-catalog.modal title="Excluir plano" close="cancelDelete" maxWidth="max-w-md">
            <p class="text-sm" style="color: var(--text-secondary);">
                Excluir o plano "{{ $confirmingPlan->title }}" e todos os seus treinos? Só é possível quando ninguém está inscrito. Esta ação não pode ser desfeita.
            </p>
            <div class="flex justify-end gap-3 pt-5">
                <x-catalog.button variant="secondary" wire:click="cancelDelete">Cancelar</x-catalog.button>
                <x-catalog.button variant="danger" wire:click="delete">Sim, excluir</x-catalog.button>
            </div>
        </x-catalog.modal>
    @endif
</div>
