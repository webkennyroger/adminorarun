<div>
    <x-common.page-breadcrumb title="Segmentos" />

    <x-ui.card :padding="false" class="pt-4">
        <x-catalog.toolbar placeholder="Pesquisar por nome ou criador...">
            <div class="w-full sm:w-44">
                <x-ui.select wire:model.live="sportFilter" placeholder="Todas as modalidades">
                    @foreach ($sportTypes as $sport)
                        <option value="{{ $sport }}">{{ $sport }}</option>
                    @endforeach
                </x-ui.select>
            </div>
        </x-catalog.toolbar>

        <div class="max-w-full px-5 overflow-x-auto">
            <x-ui.data-table hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 text-start">Segmento</th>
                    <th scope="col" class="px-4 py-3 text-start">Modalidade</th>
                    <th scope="col" class="px-4 py-3 text-start">Criador</th>
                    <th scope="col" class="px-4 py-3 text-start">Largada</th>
                    <th scope="col" class="px-4 py-3 text-start">Esforços</th>
                    <th scope="col" class="px-4 py-3 text-start">Criado em</th>
                    <th scope="col" class="px-4 py-3 text-start">Ações</th>
                </x-slot:header>

                @forelse ($segments as $segment)
                    <tr wire:key="segment-{{ $segment->id }}">
                        <td class="px-4 py-4 text-sm font-medium" style="color: var(--text-primary);">{{ $segment->name }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $segment->sport_type }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">
                            {{ $segment->creator_name ?? 'Conta removida' }}
                            @if ($segment->creator_nickname)
                                <span class="text-xs" style="color: var(--text-muted);">{{ '@'.$segment->creator_nickname }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">
                            {{ number_format($segment->start_lat, 5, ',', '.') }}, {{ number_format($segment->start_lng, 5, ',', '.') }}
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $segment->efforts_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $segment->created_at?->format('d/m/Y') }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex gap-2">
                                <x-catalog.button size="sm" variant="secondary" wire:click="view({{ $segment->id }})">Detalhes</x-catalog.button>
                                <x-catalog.button size="sm" variant="danger" wire:click="confirmRemove({{ $segment->id }})">Remover</x-catalog.button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-0">
                            <x-ui.empty-state title="Nenhum segmento encontrado"
                                description="Tente ajustar a busca ou o filtro de modalidade." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <div class="flex items-center flex-col sm:flex-row justify-between px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$segments" />
        </div>
    </x-ui.card>

    @if ($viewing)
        <x-catalog.modal :title="$viewing->name" close="closeView">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt style="color: var(--text-muted);">Modalidade</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->sport_type }}</dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Criador</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->creator_name ?? 'Conta removida' }}</dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Largada</dt>
                    <dd style="color: var(--text-primary);">
                        {{ $viewing->start_lat }}, {{ $viewing->start_lng }}
                        <a href="https://www.openstreetmap.org/?mlat={{ $viewing->start_lat }}&mlon={{ $viewing->start_lng }}#map=17/{{ $viewing->start_lat }}/{{ $viewing->start_lng }}"
                            target="_blank" rel="noopener noreferrer" class="text-emerald-400 underline">mapa</a>
                    </dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Chegada</dt>
                    <dd style="color: var(--text-primary);">
                        {{ $viewing->end_lat }}, {{ $viewing->end_lng }}
                        <a href="https://www.openstreetmap.org/?mlat={{ $viewing->end_lat }}&mlon={{ $viewing->end_lng }}#map=17/{{ $viewing->end_lat }}/{{ $viewing->end_lng }}"
                            target="_blank" rel="noopener noreferrer" class="text-emerald-400 underline">mapa</a>
                    </dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Raio de detecção</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->radius_m }} m</dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Criado em</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
            </dl>

            <h4 class="mt-6 mb-2 text-sm font-semibold" style="color: var(--text-primary);">Melhores esforços</h4>
            @if ($leaderboard->isEmpty())
                <p class="text-sm" style="color: var(--text-muted);">Nenhum esforço registrado neste segmento.</p>
            @else
                <ol class="space-y-1 text-sm">
                    @foreach ($leaderboard as $rank => $effort)
                        <li wire:key="effort-{{ $effort->id }}" class="flex justify-between gap-3" style="color: var(--text-secondary);">
                            <span>{{ $rank + 1 }}. {{ $effort->user_name }}@if ($effort->user_nickname) <span class="text-xs" style="color: var(--text-muted);">{{ '@'.$effort->user_nickname }}</span>@endif</span>
                            <span>{{ gmdate($effort->duration_seconds >= 3600 ? 'G:i:s' : 'i:s', $effort->duration_seconds) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="flex justify-end gap-3 pt-5">
                <x-catalog.button variant="secondary" wire:click="closeView">Fechar</x-catalog.button>
                <x-catalog.button variant="danger" wire:click="confirmRemove({{ $viewing->id }})">Remover segmento</x-catalog.button>
            </div>
        </x-catalog.modal>
    @endif

    @if ($removing)
        <x-catalog.modal title="Remover segmento" close="cancelRemove" maxWidth="max-w-md">
            <form wire:submit="remove" class="space-y-4">
                <p class="text-sm" style="color: var(--text-secondary);">
                    Remover o segmento "{{ $removing->name }}"? Ele e todos os esforços registrados nele serão apagados e esta ação não pode ser desfeita.
                </p>
                <x-ui.textarea label="Motivo *" wire:model="reason" rows="3" maxlength="500" :error="$errors->first('reason')" />
                <div class="flex justify-end gap-3 pt-2">
                    <x-catalog.button variant="secondary" wire:click="cancelRemove">Cancelar</x-catalog.button>
                    <x-catalog.button variant="danger" type="submit">Sim, remover</x-catalog.button>
                </div>
            </form>
        </x-catalog.modal>
    @endif
</div>
