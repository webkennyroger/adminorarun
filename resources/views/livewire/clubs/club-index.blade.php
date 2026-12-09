@php
    use App\Support\SupabaseStorage;
@endphp
<div>
    <x-common.page-breadcrumb title="Clubes" />

    <x-ui.card :padding="false" class="pt-4">
        <x-catalog.toolbar placeholder="Pesquisar por clube, cidade ou criador...">
            <div class="w-full sm:w-40">
                <x-ui.select wire:model.live="statusFilter" :placeholder="null">
                    <option value="active">Ativos</option>
                    <option value="removed">Removidos</option>
                    <option value="all">Todos</option>
                </x-ui.select>
            </div>
        </x-catalog.toolbar>

        <div class="max-w-full px-5 overflow-x-auto">
            <x-ui.data-table hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 text-start">Clube</th>
                    <th scope="col" class="px-4 py-3 text-start">Local</th>
                    <th scope="col" class="px-4 py-3 text-start">Categoria</th>
                    <th scope="col" class="px-4 py-3 text-start">Criador</th>
                    <th scope="col" class="px-4 py-3 text-start">Membros</th>
                    <th scope="col" class="px-4 py-3 text-start">Situação</th>
                    <th scope="col" class="px-4 py-3 text-start">Ações</th>
                </x-slot:header>

                @forelse ($clubs as $club)
                    @php($imageUrl = SupabaseStorage::publicUrl('clubs', $club->avatar_path ?: $club->image_path))
                    <tr wire:key="club-{{ $club->id }}">
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-3">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="{{ $club->name }}" class="h-10 w-10 rounded-lg object-cover">
                                @else
                                    <div class="h-10 w-10 rounded-lg" style="background-color: var(--bg-elevated);"></div>
                                @endif
                                <span class="text-sm font-medium" style="color: var(--text-primary);">{{ $club->name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $club->city }}/{{ $club->state }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $club->category }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $club->creator_name ?? '—' }}</td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm" style="color: var(--text-secondary);">{{ $club->members_count }}</td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex flex-wrap gap-1">
                                @if ($club->deleted_at)
                                    <x-ui.badge variant="danger">Removido</x-ui.badge>
                                @else
                                    <x-ui.badge variant="success">Ativo</x-ui.badge>
                                @endif
                                <x-ui.badge variant="info">{{ $club->is_public ? 'Público' : 'Privado' }}</x-ui.badge>
                            </div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex gap-2">
                                <x-catalog.button size="sm" variant="secondary" wire:click="view({{ $club->id }})">Detalhes</x-catalog.button>
                                @if ($club->deleted_at)
                                    <x-catalog.button size="sm" variant="secondary" wire:click="restore({{ $club->id }})">Restaurar</x-catalog.button>
                                @else
                                    <x-catalog.button size="sm" variant="danger" wire:click="confirmRemove({{ $club->id }})">Remover</x-catalog.button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-0">
                            <x-ui.empty-state title="Nenhum clube encontrado"
                                description="Tente ajustar a busca ou o filtro de situação." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <div class="flex items-center flex-col sm:flex-row justify-between px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$clubs" />
        </div>
    </x-ui.card>

    @if ($viewing)
        <x-catalog.modal :title="$viewing->name" close="closeView">
            @if ($cover = SupabaseStorage::publicUrl('clubs', $viewing->image_path))
                <img src="{{ $cover }}" alt="{{ $viewing->name }}" class="w-full h-40 object-cover rounded-lg mb-4">
            @endif

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt style="color: var(--text-muted);">Local</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->city }}/{{ $viewing->state }}</dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Categoria</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->category }}</dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Criador</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->creator_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt style="color: var(--text-muted);">Criado em</dt>
                    <dd style="color: var(--text-primary);">{{ $viewing->created_at?->format('d/m/Y H:i') }}</dd>
                </div>
                @if ($viewing->deleted_at)
                    <div class="sm:col-span-2">
                        <dt style="color: var(--text-muted);">Removido em</dt>
                        <dd style="color: var(--text-primary);">{{ $viewing->deleted_at->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
                @if ($viewing->description)
                    <div class="sm:col-span-2">
                        <dt style="color: var(--text-muted);">Descrição</dt>
                        <dd class="whitespace-pre-line" style="color: var(--text-primary);">{{ $viewing->description }}</dd>
                    </div>
                @endif
            </dl>

            <h4 class="mt-6 mb-2 text-sm font-semibold" style="color: var(--text-primary);">Membros ({{ $viewing->members_count }})</h4>
            <ul class="space-y-1 text-sm">
                @foreach ($members as $member)
                    <li wire:key="member-{{ $member->user_id }}" class="flex justify-between gap-3" style="color: var(--text-secondary);">
                        <span>{{ $member->user_name }}@if ($member->user_nickname) <span class="text-xs" style="color: var(--text-muted);">{{ '@'.$member->user_nickname }}</span>@endif</span>
                        <span class="text-xs">{{ $roleLabels[$member->role] ?? $member->role }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($viewing->members_count > $members->count() && $membersLimit < 200)
                <div class="pt-3">
                    <x-catalog.button size="sm" variant="secondary" wire:click="loadMoreMembers">Ver mais membros</x-catalog.button>
                </div>
            @endif

            <div class="flex justify-end gap-3 pt-5">
                <x-catalog.button variant="secondary" wire:click="closeView">Fechar</x-catalog.button>
                @unless ($viewing->deleted_at)
                    <x-catalog.button variant="danger" wire:click="confirmRemove({{ $viewing->id }})">Remover clube</x-catalog.button>
                @endunless
            </div>
        </x-catalog.modal>
    @endif

    @if ($removing)
        <x-catalog.modal title="Remover clube" close="cancelRemove" maxWidth="max-w-md">
            <form wire:submit="remove" class="space-y-4">
                <p class="text-sm" style="color: var(--text-secondary);">
                    Remover o clube "{{ $removing->name }}"? Ele deixa de aparecer no app; os membros e as publicações são mantidos e você pode restaurá-lo depois.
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
