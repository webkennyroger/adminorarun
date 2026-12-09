<div>
    <x-common.page-breadcrumb :title="$plan->title" :links="[
        ['label' => 'Dashboard', 'url' => url('/dashboard')],
        ['label' => 'Planos de treino', 'url' => route('admin.plans.index')],
        ['label' => $plan->title, 'url' => null],
    ]" />

    <x-ui.card :padding="false" class="pt-4">
        <div class="px-5 pb-4">
            <p class="text-sm" style="color: var(--text-secondary);">
                {{ $plan->sport_type }} · {{ $levels[$plan->level] ?? $plan->level }} · {{ $plan->weeks }} {{ $plan->weeks === 1 ? 'semana' : 'semanas' }}
                · {{ $grid->count() }} {{ $grid->count() === 1 ? 'treino' : 'treinos' }}
            </p>
            <p class="text-xs mt-1" style="color: var(--text-muted);">
                Clique numa célula para criar ou editar o treino do dia. Dias sem treino contam como descanso para o app.
            </p>
        </div>

        <div class="max-w-full px-5 pb-5 overflow-x-auto">
            <table class="w-full text-sm border-separate border-spacing-1">
                <thead>
                    <tr style="color: var(--text-secondary);">
                        <th class="px-2 py-2 text-start font-medium">Semana</th>
                        @foreach (range(1, 7) as $day)
                            <th class="px-2 py-2 text-start font-medium">Dia {{ $day }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach (range(1, $plan->weeks) as $week)
                        <tr wire:key="week-{{ $week }}">
                            <th class="px-2 py-2 text-start font-medium whitespace-nowrap" style="color: var(--text-secondary);">Semana {{ $week }}</th>
                            @foreach (range(1, 7) as $day)
                                @php($workout = $grid->get($week.'-'.$day))
                                <td wire:key="cell-{{ $week }}-{{ $day }}" class="align-top">
                                    <button type="button" wire:click="editCell({{ $week }}, {{ $day }})"
                                        class="w-full min-w-28 rounded-xl px-2 py-2 text-start text-xs transition-colors hover:opacity-80"
                                        style="background-color: var(--bg-elevated); border: 1px solid var(--border-color); color: {{ $workout ? 'var(--text-primary)' : 'var(--text-muted)' }};">
                                        @if ($workout)
                                            <span class="block font-medium">{{ $workout->title }}</span>
                                            <span class="block" style="color: var(--text-muted);">{{ count($workout->steps) }} {{ count($workout->steps) === 1 ? 'passo' : 'passos' }}</span>
                                        @else
                                            <span class="block">Vazio</span>
                                        @endif
                                    </button>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>

    @if ($showModal)
        <x-catalog.modal :title="'Semana '.$week.', dia '.$day">
            <form wire:submit="save" class="space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <x-ui.input label="Título do treino *" wire:model="title" type="text" maxlength="255" :error="$errors->first('title')" />
                    </div>
                    <x-catalog.button variant="secondary" wire:click="makeRestDay">Dia de descanso</x-catalog.button>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium" style="color: var(--text-secondary);">Passos *</label>
                        <x-catalog.button size="sm" variant="secondary" wire:click="addStep">Adicionar passo</x-catalog.button>
                    </div>
                    @error('steps') <p class="text-xs text-red-400">{{ $message }}</p> @enderror

                    @foreach ($steps as $index => $step)
                        <div wire:key="step-{{ $index }}" class="rounded-xl p-3 space-y-3" style="background-color: var(--bg-elevated); border: 1px solid var(--border-color);">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <x-ui.select label="Tipo" wire:model.live="steps.{{ $index }}.type" :placeholder="null" :error="$errors->first('steps.'.$index.'.type')">
                                    @foreach ($stepTypes as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </x-ui.select>
                                <x-ui.input label="Duração (s)" wire:model="steps.{{ $index }}.duration_s" type="number" min="1" max="86400" :error="$errors->first('steps.'.$index.'.duration_s')" />
                                <x-ui.input label="Distância (m)" wire:model="steps.{{ $index }}.distance_m" type="number" min="1" max="200000" :error="$errors->first('steps.'.$index.'.distance_m')" />
                                <x-ui.input label="Ritmo (min/km)" wire:model="steps.{{ $index }}.target_pace_min_km" type="number" step="0.1" min="1" max="60" :error="$errors->first('steps.'.$index.'.target_pace_min_km')" />
                            </div>
                            <div class="flex justify-end">
                                <x-catalog.button size="sm" variant="danger" wire:click="removeStep({{ $index }})">Remover passo</x-catalog.button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-between gap-3 pt-2">
                    <div>
                        @if ($editingExisting)
                            <x-catalog.button variant="danger" wire:click="deleteWorkout" wire:confirm="Remover este treino do plano?">Remover treino</x-catalog.button>
                        @endif
                    </div>
                    <div class="flex gap-3">
                        <x-catalog.button variant="secondary" wire:click="closeModal">Cancelar</x-catalog.button>
                        <x-catalog.button type="submit">Salvar</x-catalog.button>
                    </div>
                </div>
            </form>
        </x-catalog.modal>
    @endif
</div>
