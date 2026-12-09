<div>
    <x-admin.page-header title="Clubes" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Clubes']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Novo clube</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="space-y-4">
        <x-admin.stat-tiles title="Status" :tiles="[
            ['label' => 'Clubes', 'value' => $totalClubs],
            ['label' => 'Públicos', 'value' => $publicClubs],
            ['label' => 'Privados', 'value' => $totalClubs - $publicClubs],
            ['label' => 'Membros', 'value' => $totalMembers],
        ]" />

        <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
            <x-admin.filter-tabs :tabs="['' => 'Todos', '1' => 'Públicos', '0' => 'Privados']" :active="$filterPublic" action="setFilterPublic" />

            <div class="flex w-full flex-wrap items-center gap-3 sm:w-auto">
                <div class="w-full sm:w-60">
                    <x-ui.select wire:model.live="filterCategory" placeholder="Todas as categorias" aria-label="Filtrar por categoria">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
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
                <div class="w-full sm:w-72">
                    <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por nome ou cidade…" label="Buscar clubes" />
                </div>
            </div>
        </div>

        <x-admin.bulk-bar :count="is_array($selected) ? count($selected) : 0" :total="$clubs->total()" :all="is_array($selected) && count($selected) >= $clubs->total()" noun="clubes" />

        <x-ui.data-table>
            <x-slot:header>
                <th class="admin-col-check"><x-ui.table-checkbox header :checked="$selectAll" wire:click="toggleSelectAll" aria-label="Selecionar todos" /></th>
                <th>Clube</th>
                <th>Local</th>
                <th>Categoria</th>
                <th>Visibilidade</th>
                <th class="text-right">Membros</th>
                <th>Criador</th>
                <th class="admin-col-actions">Ações</th>
            </x-slot:header>

            @forelse ($clubs as $club)
                <tr wire:key="club-{{ $club->id }}">
                    <td class="admin-col-check"><x-ui.table-checkbox wire:model.live="selected" value="{{ $club->id }}" aria-label="Selecionar {{ $club->name }}" /></td>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-ui.avatar :src="$club->avatar ? Storage::url($club->avatar) : null" :name="$club->name" size="md" />
                            <span class="font-semibold text-(--text-primary)">{{ $club->name }}</span>
                        </div>
                    </td>
                    <td class="text-(--text-secondary)">{{ $club->city }}/{{ $club->state }}</td>
                    <td><x-ui.badge variant="info">{{ $club->category }}</x-ui.badge></td>
                    <td>
                        @if ($club->is_public)
                            <x-ui.badge variant="success" dot>Público</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral" dot>Privado</x-ui.badge>
                        @endif
                    </td>
                    <td class="num text-right">{{ number_format($club->members_count, 0, ',', '.') }}</td>
                    <td class="text-(--text-secondary)">{{ $club->creator_name }}</td>
                    <td class="admin-col-actions">
                        <div class="flex justify-end gap-1.5">
                            <x-admin.row-button icon="user-group" tip="Gerenciar membros" wire:click="manageMembers({{ $club->id }})" />
                            <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit({{ $club->id }})" />
                            <x-admin.row-button icon="trash" tip="Excluir" tone="red"
                                @click="confirmAction('Excluir este clube? Esta ação não pode ser desfeita.', async () => { await $wire.confirmDelete({{ $club->id }}); $wire.delete(); })" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-0">
                        <x-ui.empty-state title="Nenhum clube encontrado" icon="user-group" description="Ajuste os filtros ou crie um clube." />
                    </td>
                </tr>
            @endforelse

            <x-slot:footer>
                @if ($clubs->hasPages())
                    <x-ui.pagination :paginator="$clubs" />
                @else
                    <span class="num text-xs text-(--text-muted)">{{ number_format($clubs->total(), 0, ',', '.') }} {{ $clubs->total() === 1 ? 'clube' : 'clubes' }}</span>
                @endif
            </x-slot:footer>
        </x-ui.data-table>
    </div>

    {{-- Criar / editar --}}
    <x-ui.modal name="club-form" maxWidth="2xl" icon="user-group" :title="$clubId ? 'Editar clube' : 'Novo clube'"
        :subtitle="$clubId ? $name : null" form="club-form" submit="Salvar" target="save,update">
        <form wire:submit="{{ $clubId ? 'update' : 'save' }}" id="club-form" class="space-y-8" novalidate>
            <x-admin.form-section title="Dados do clube">
                <x-ui.input label="Nome *" wire:model="name" type="text" :error="$errors->first('name')" />
                <x-ui.textarea label="Descrição" wire:model="description" rows="4" :error="$errors->first('description')" />
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input label="Cidade *" wire:model="city" type="text" :error="$errors->first('city')" />
                    <x-ui.input label="Estado (UF) *" wire:model="state" type="text" maxlength="2" :error="$errors->first('state')" />
                    <x-ui.input label="Categoria *" wire:model="category" type="text" placeholder="ex: corrida, ciclismo" :error="$errors->first('category')" />
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Imagens">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.file-upload label="Imagem de capa" model="image" remove-model="removeImage" :file="$image"
                        :current="$existing_image ? Storage::url($existing_image) : null" :removed="$removeImage" :error="$errors->first('image')" hint="Até 2 MB." />
                    <x-ui.file-upload label="Avatar" model="avatar" remove-model="removeAvatar" :file="$avatar"
                        :current="$existing_avatar ? Storage::url($existing_avatar) : null" :removed="$removeAvatar" :error="$errors->first('avatar')" hint="Até 2 MB." />
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Visibilidade">
                <x-ui.card>
                    <x-ui.switch wire:model="is_public" label="Público" description="Qualquer pessoa pode ver e entrar" />
                </x-ui.card>
            </x-admin.form-section>
        </form>
    </x-ui.modal>

    {{-- Membros --}}
    <x-ui.modal name="club-members" maxWidth="2xl" icon="users" title="Membros" :subtitle="$selectedClub ? $selectedClub->name : null">
        @if ($selectedClub)
            <ul class="divide-y divide-(--border-color) border border-(--border-color)">
                @forelse ($selectedClub->members as $member)
                    <li wire:key="member-{{ $member->id }}" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-ui.avatar :name="$member->name" size="sm" />
                            <div class="min-w-0 text-[13px]">
                                <p class="truncate font-semibold text-(--text-primary)">{{ $member->name }}</p>
                                <p class="truncate text-(--text-muted)">{{ $member->email }}</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($member->pivot->role === 'creator')
                                <x-ui.badge variant="primary">Criador</x-ui.badge>
                            @elseif ($member->pivot->role === 'admin')
                                <x-ui.badge variant="info">Admin</x-ui.badge>
                                <x-ui.button variant="ghost" size="xs" wire:click="demoteMember({{ $member->id }})">Rebaixar</x-ui.button>
                                <x-admin.row-button icon="user-minus" tip="Remover membro" tone="red"
                                    @click="confirmAction('Remover este membro do clube?', () => $wire.removeMember({{ $member->id }}))" />
                            @else
                                <x-ui.badge variant="neutral">Membro</x-ui.badge>
                                <x-ui.button variant="ghost" size="xs" wire:click="promoteMember({{ $member->id }})">Promover a admin</x-ui.button>
                                <x-admin.row-button icon="user-minus" tip="Remover membro" tone="red"
                                    @click="confirmAction('Remover este membro do clube?', () => $wire.removeMember({{ $member->id }}))" />
                            @endif
                        </div>
                    </li>
                @empty
                    <li><x-ui.empty-state title="Sem membros" icon="users" description="Este clube ainda não tem membros." /></li>
                @endforelse
            </ul>
        @endif

        <x-slot:footer>
            <x-ui.button variant="secondary" type="button" @click="open = false">Fechar</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
