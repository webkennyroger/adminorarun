<div>
    <x-admin.page-header title="Segmentos" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Segmentos']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Novo segmento</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="space-y-4">
        <x-admin.stat-tiles title="Status" :tiles="[
            ['label' => 'Segmentos', 'value' => $totalSegments],
            ['label' => 'Esportes', 'value' => $sportTypes->count()],
            ['label' => 'Tentativas', 'value' => $totalEfforts],
        ]" />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex w-full flex-wrap items-center gap-3 sm:w-auto">
                <div class="w-full sm:w-52">
                    <x-ui.select wire:model.live="sportType" placeholder="Todos os esportes" aria-label="Filtrar por esporte">
                        @foreach ($sportTypes as $type)
                            <option value="{{ $type }}" @selected($sportType === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="w-28">
                    <x-ui.select wire:model.live="perPage" :placeholder="null" aria-label="Itens por página">
                        @foreach ([5, 10, 25, 50, 100, -1] as $option)
                            <option value="{{ $option }}" @selected($perPage == $option)>{{ $option === -1 ? 'Todos' : $option }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>
            <div class="w-full sm:w-80">
                <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por nome…" label="Buscar segmentos" />
            </div>
        </div>

        <x-admin.bulk-bar :count="is_array($selected) ? count($selected) : 0" :total="$segments->total()" :all="is_array($selected) && count($selected) >= $segments->total()" noun="segmentos" />

        <x-ui.data-table>
            <x-slot:header>
                <th class="admin-col-check"><x-ui.table-checkbox header :checked="$selectAll" wire:click="toggleSelectAll" aria-label="Selecionar todos" /></th>
                <th>Nome</th>
                <th>Esporte</th>
                <th>Criado por</th>
                <th>Distância aprox.</th>
                <th class="text-right">Tentativas</th>
                <th class="admin-col-actions">Ações</th>
            </x-slot:header>

            @forelse ($segments as $segment)
                <tr wire:key="segment-{{ $segment->id }}">
                    <td class="admin-col-check"><x-ui.table-checkbox wire:model.live="selected" value="{{ $segment->id }}" aria-label="Selecionar {{ $segment->name }}" /></td>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-admin.thumb icon="map" size="size-10" />
                            <span class="font-semibold text-(--text-primary)">{{ $segment->name }}</span>
                        </div>
                    </td>
                    <td><x-sport-badge :name="$segment->sport_type" /></td>
                    <td class="text-(--text-secondary)">{{ $segment->creator?->name ?? 'N/A' }}</td>
                    <td class="num text-(--text-secondary)">{{ number_format((int) $segment->radius_m, 0, ',', '.') }} m raio</td>
                    <td class="num text-right">{{ number_format($segment->efforts_count, 0, ',', '.') }}</td>
                    <td class="admin-col-actions">
                        <div class="flex justify-end gap-1.5">
                            <x-admin.row-button icon="chart-bar" tip="Ver leaderboard" wire:click="viewLeaderboard({{ $segment->id }})" />
                            <x-admin.row-button icon="pencil-square" tip="Editar segmento" wire:click="edit({{ $segment->id }})" />
                            <x-admin.row-button icon="trash" tip="Excluir segmento" tone="red"
                                @click="confirmAction('Excluir este segmento? Todas as tentativas registradas para ele também serão removidas. Esta ação não pode ser desfeita.', async () => { await $wire.confirmDelete({{ $segment->id }}); $wire.delete(); })" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-0">
                        <x-ui.empty-state title="Nenhum segmento encontrado" icon="map" description="Ajuste os filtros de busca." />
                    </td>
                </tr>
            @endforelse

            <x-slot:footer>
                @if ($segments->hasPages())
                    <x-ui.pagination :paginator="$segments" />
                @else
                    <span class="num text-xs text-(--text-muted)">{{ number_format($segments->total(), 0, ',', '.') }} {{ $segments->total() === 1 ? 'segmento' : 'segmentos' }}</span>
                @endif
            </x-slot:footer>
        </x-ui.data-table>
    </div>

    {{-- Criar / editar --}}
    <x-ui.modal name="segment-form" maxWidth="xl" icon="map" :title="$editingId ? 'Editar segmento' : 'Novo segmento'"
        :subtitle="$editingId ? $name : 'Um trecho fixo de rua ou pista que gera um ranking entre os atletas.'" form="segment-form" submit="Salvar" target="save">
        <form wire:submit="save" id="segment-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Dados do segmento">
                <x-ui.input label="Nome *" wire:model="name" type="text" placeholder="ex: Volta do Ibirapuera" :error="$errors->first('name')" />
                <x-ui.select label="Esporte *" wire:model="sport_type" :placeholder="null" :error="$errors->first('sport_type')">
                    @foreach (array_unique([...\App\Livewire\Segments\SegmentIndex::SPORTS, $sport_type]) as $sport)
                        <option value="{{ $sport }}">{{ $sport }}</option>
                    @endforeach
                </x-ui.select>
            </x-admin.form-section>

            <x-admin.form-section title="Trecho">
                {{-- Mapa: clique para marcar o início (A) e o fim (B); arraste os marcadores para ajustar. --}}
                <div wire:ignore x-data="segmentMap()" x-on:open-modal.window="(Array.isArray($event.detail) ? $event.detail[0] : $event.detail) === 'segment-form' && setTimeout(() => show(), 80)" class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button variant="secondary" size="sm" type="button" x-on:click="tool = 'start'" x-bind:class="tool === 'start' ? 'ring-2 ring-(--accent-gold)' : ''">Marcar início (A)</x-ui.button>
                        <x-ui.button variant="secondary" size="sm" type="button" x-on:click="tool = 'end'" x-bind:class="tool === 'end' ? 'ring-2 ring-(--accent-gold)' : ''">Marcar fim (B)</x-ui.button>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="query" x-on:keydown.enter.prevent="search()" placeholder="Buscar lugar para centralizar o mapa (ex: Parque Ibirapuera)" aria-label="Buscar lugar no mapa"
                            class="h-9 min-w-0 flex-1 border border-(--border-color) bg-(--bg-panel) px-3 text-[13px] text-(--text-primary) outline-none focus:border-(--accent-blue)">
                        <x-ui.button variant="secondary" size="sm" type="button" x-on:click="search()">Buscar</x-ui.button>
                    </div>
                    <div class="segmap-canvas" x-ref="canvas"></div>
                    <p class="text-xs text-(--text-muted)"><span x-text="status || 'Clique no mapa para marcar o ponto selecionado; arraste os marcadores para ajustar.'"></span></p>
                </div>

                <x-ui.input label="Início (latitude, longitude) *" wire:model="start" type="text" placeholder="-23.5874, -46.6576"
                    hint="Preenchido pelo mapa; também aceita coordenadas coladas (no Google Maps, botão direito no ponto e clique nos números)." :error="$errors->first('start')" />
                <x-ui.input label="Fim (latitude, longitude) *" wire:model="end" type="text" placeholder="-23.5921, -46.6612" :error="$errors->first('end')" />
                <x-ui.input label="Raio de detecção (metros) *" wire:model="radius_m" type="number" min="10" max="200"
                    hint="Quanto o atleta pode se afastar do início e do fim e ainda contar (10 a 200 m)." :error="$errors->first('radius_m')" />
                @if ($editingId)
                    <p class="text-xs text-(--text-muted)">Mudar o trecho não recalcula as tentativas já registradas.</p>
                @endif
            </x-admin.form-section>
        </form>
    </x-ui.modal>

    {{-- Leaderboard --}}
    <x-ui.modal name="segment-leaderboard" maxWidth="2xl" icon="chart-bar" title="Leaderboard"
        :subtitle="$selectedSegment ? $selectedSegment->name.' · '.ucfirst($selectedSegment->sport_type).' · '.$selectedSegment->efforts_count.' tentativas' : null">
        @if ($selectedSegment)
            @if ($leaderboard->isEmpty())
                <x-ui.empty-state title="Nenhuma tentativa registrada" icon="flag" description="Este segmento ainda não tem tentativas." />
            @else
                <x-ui.data-table>
                    <x-slot:header>
                        <th class="w-14">#</th>
                        <th>Atleta</th>
                        <th>Tempo</th>
                        <th>Data</th>
                    </x-slot:header>

                    @foreach ($leaderboard as $index => $effort)
                        <tr wire:key="effort-{{ $effort->id }}">
                            <td class="num font-semibold {{ $index === 0 ? 'text-(--accent-gold-ink)' : 'text-(--text-primary)' }}">{{ $index + 1 }}º</td>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <x-ui.avatar :name="$effort->user?->name ?? 'Usuário removido'" size="xs" />
                                    <span class="text-(--text-primary)">{{ $effort->user?->name ?? 'Usuário removido' }}</span>
                                </div>
                            </td>
                            <td class="num text-(--accent-blue)">{{ $effort->duration_seconds < 3600 ? gmdate('i:s', $effort->duration_seconds) : gmdate('H:i:s', $effort->duration_seconds) }}</td>
                            <td class="num text-(--text-secondary)">{{ $effort->achieved_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </x-ui.data-table>
            @endif
        @endif

        <x-slot:footer>
            <x-ui.button variant="secondary" type="button" @click="open = false">Fechar</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
