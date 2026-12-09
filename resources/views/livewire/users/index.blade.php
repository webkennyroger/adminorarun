<div>
    <x-common.page-breadcrumb title="Usuários" />

    @if ($unavailable)
        <x-ui.alert variant="warning" title="Banco do app indisponível" class="mb-6">
            Não foi possível consultar os usuários no Supabase agora. Tente novamente em instantes.
        </x-ui.alert>
    @endif

    <x-ui.card :padding="false">
        <!-- Filtros -->
        <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between"
            style="border-bottom: 1px solid var(--border-color);">
            <div class="relative z-20 w-full sm:w-52">
                <x-form.multiple-select wire:model.live="status" :multiple="false" placeholder="Todos os status"
                    :options="[
                        ['value' => '', 'label' => 'Todos os status'],
                        ['value' => 'active', 'label' => 'Ativas'],
                        ['value' => 'inactive', 'label' => 'Inativas'],
                        ['value' => 'banned', 'label' => 'Suspensas'],
                    ]" />
            </div>

            <div class="relative">
                <span class="absolute -translate-y-1/2 pointer-events-none left-4 top-1/2">
                    <x-ui.icon name="search" class="w-5 h-5" style="color: var(--text-muted);" />
                </span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar por nome, apelido ou e-mail"
                    aria-label="Buscar usuários"
                    class="h-11 w-full rounded-lg py-2.5 pl-12 pr-4 text-sm focus:outline-hidden focus:ring-3 focus:ring-emerald-500/10 xl:w-[360px]"
                    style="background-color: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary);" />
            </div>
        </div>

        <!-- Tabela -->
        <div class="p-4">
            <x-ui.data-table striped hoverable>
                <x-slot:header>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Usuário</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">E-mail</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Status</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Cadastro</th>
                    <th scope="col" class="px-4 py-3 font-normal text-start">Ações</th>
                </x-slot:header>

                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="flex items-center gap-3">
                                <x-ui.avatar size="sm" :src="$user->avatarUrl()" :name="$user->fullName()" />
                                <div>
                                    <x-ui.text size="sm" variant="strong">{{ $user->fullName() }}</x-ui.text>
                                    @if ($user->nickname)
                                        <x-ui.text size="sm" variant="muted">&#64;{{ $user->nickname }}</x-ui.text>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.text size="sm">{{ $user->email }}</x-ui.text>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            @include('livewire.users.status-badge', ['status' => $user->account_status])
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <x-ui.text size="sm" variant="muted">{{ $user->created_at?->format('d/m/Y H:i') }}</x-ui.text>
                        </td>
                        <td class="px-4 py-4 text-sm font-medium whitespace-nowrap">
                            <a href="{{ route('admin.users.show', $user->id) }}" title="Ver usuário" wire:navigate
                                class="inline-flex items-center justify-center rounded-lg p-2 transition-colors hover:bg-[var(--bg-hover)]"
                                style="color: var(--text-secondary);">
                                <x-ui.icon name="eye" class="w-5 h-5" />
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <x-ui.empty-state title="Nenhum usuário encontrado"
                                description="Não há usuários do app para os filtros selecionados." />
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        <!-- Paginação -->
        <div class="px-5 py-4" style="border-top: 1px solid var(--border-color);">
            <x-ui.pagination :paginator="$users" />
        </div>
    </x-ui.card>
</div>
