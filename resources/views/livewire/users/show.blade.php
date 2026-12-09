<div>
    <x-common.page-breadcrumb title="Usuário" :links="[
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ['label' => 'Usuários', 'url' => route('admin.users.index')],
        ['label' => $user?->fullName() ?? 'Usuário', 'url' => null],
    ]" />

    @if ($notice)
        <x-ui.alert variant="success" class="mb-6">{{ $notice }}</x-ui.alert>
    @endif

    @if ($unavailable)
        <x-ui.alert variant="warning" title="Banco do app indisponível" class="mb-6">
            Não foi possível consultar este usuário no Supabase agora. Tente novamente em instantes.
        </x-ui.alert>
    @else
        <div class="grid grid-cols-12 gap-4 md:gap-6">
            {{-- Perfil --}}
            <div class="col-span-12 xl:col-span-8">
                <x-ui.card>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-4">
                            <x-ui.avatar size="xl" :src="$user->avatarUrl()" :name="$user->fullName()" />
                            <div>
                                <x-ui.heading size="md">{{ $user->fullName() }}</x-ui.heading>
                                @if ($user->nickname)
                                    <x-ui.text size="sm" variant="muted">&#64;{{ $user->nickname }}</x-ui.text>
                                @endif
                                <div class="mt-2">
                                    @include('livewire.users.status-badge', ['status' => $user->account_status])
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-3">
                            @if ($user->account_status !== null && $user->account_status !== 'banned')
                                <button type="button" wire:click="startAction('suspend')"
                                    class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all hover:opacity-80"
                                    style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                                    Suspender conta
                                </button>
                            @endif
                            @if ($user->account_status !== null && $user->account_status !== 'active')
                                <button type="button" wire:click="startAction('reactivate')"
                                    class="inline-flex items-center justify-center rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-emerald-500/20 transition-all hover:opacity-90">
                                    Reativar conta
                                </button>
                            @endif
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 gap-4 mt-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs" style="color: var(--text-muted);">E-mail (login)</dt>
                            <dd class="text-sm font-medium" style="color: var(--text-primary);">{{ $user->email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs" style="color: var(--text-muted);">Papel no app</dt>
                            <dd class="text-sm font-medium" style="color: var(--text-primary);">{{ $user->account_role ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs" style="color: var(--text-muted);">Cadastro</dt>
                            <dd class="text-sm font-medium" style="color: var(--text-primary);">{{ $user->created_at?->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs" style="color: var(--text-muted);">Último acesso</dt>
                            <dd class="text-sm font-medium" style="color: var(--text-primary);">{{ $user->last_sign_in_at?->format('d/m/Y H:i') ?? 'Nunca' }}</dd>
                        </div>
                        @if ($user->bio)
                            <div class="sm:col-span-2">
                                <dt class="text-xs" style="color: var(--text-muted);">Bio</dt>
                                <dd class="text-sm whitespace-pre-line" style="color: var(--text-primary);">{{ $user->bio }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-ui.card>
            </div>

            {{-- Contagens --}}
            <div class="col-span-12 xl:col-span-4">
                <x-ui.card>
                    <x-ui.heading size="md">Atividade no app</x-ui.heading>
                    <dl class="grid grid-cols-2 gap-4 mt-4">
                        @foreach (['activities' => 'Atividades', 'posts' => 'Posts', 'followers' => 'Seguidores', 'following' => 'Seguindo'] as $key => $label)
                            <div>
                                <dt class="text-xs" style="color: var(--text-muted);">{{ $label }}</dt>
                                <dd class="text-xl font-bold" style="color: var(--text-primary);">{{ number_format($stats[$key], 0, ',', '.') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>
            </div>

            {{-- Denúncias contra o usuário --}}
            <div class="col-span-12">
                <x-ui.card :padding="false">
                    <div class="px-6 py-4" style="border-bottom: 1px solid var(--border-color);">
                        <x-ui.heading size="md">Últimas denúncias contra este usuário</x-ui.heading>
                    </div>
                    <div class="p-4">
                        <x-ui.data-table striped hoverable>
                            <x-slot:header>
                                <th scope="col" class="px-4 py-3 font-normal text-start">Denunciante</th>
                                <th scope="col" class="px-4 py-3 font-normal text-start">Alvo</th>
                                <th scope="col" class="px-4 py-3 font-normal text-start">Motivo</th>
                                <th scope="col" class="px-4 py-3 font-normal text-start">Status</th>
                                <th scope="col" class="px-4 py-3 font-normal text-start">Data</th>
                            </x-slot:header>

                            @forelse ($reports as $report)
                                <tr wire:key="report-{{ $report->id }}">
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <x-ui.text size="sm">{{ $report->reporter_name ?? 'Usuário removido' }}</x-ui.text>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <x-ui.text size="sm">{{ $report->target_type }}</x-ui.text>
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-ui.text size="sm">{{ $report->reason }}</x-ui.text>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        @if ($report->status === 'pending')
                                            <x-ui.badge variant="warning" size="sm">Pendente</x-ui.badge>
                                        @elseif ($report->status === 'reviewed')
                                            <x-ui.badge variant="info" size="sm">Revisada</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="success" size="sm">Resolvida</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <x-ui.text size="sm" variant="muted">{{ $report->created_at->format('d/m/Y H:i') }}</x-ui.text>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-0">
                                        <x-ui.empty-state title="Nenhuma denúncia"
                                            description="Este usuário não foi denunciado." />
                                    </td>
                                </tr>
                            @endforelse
                        </x-ui.data-table>
                    </div>
                </x-ui.card>
            </div>
        </div>

        {{-- Motivo da suspensão/reativação --}}
        @if ($pendingAction)
            <div class="fixed inset-0 z-50 flex items-center justify-center backdrop-blur-sm"
                style="background-color: rgba(0, 0, 0, 0.5);" wire:click="cancelAction">
                <div class="w-full max-w-lg mx-4 rounded-2xl shadow-2xl"
                    style="background-color: var(--bg-surface); border: 1px solid var(--border-color);" wire:click.stop>
                    <form wire:submit="confirmAction">
                        <div class="px-6 py-4" style="border-bottom: 1px solid var(--border-color);">
                            <x-ui.heading size="md">
                                {{ $pendingAction === 'suspend' ? 'Suspender conta' : 'Reativar conta' }}
                            </x-ui.heading>
                        </div>

                        <div class="px-6 py-5 space-y-3">
                            <x-ui.text size="sm">
                                @if ($pendingAction === 'suspend')
                                    O usuário não conseguirá entrar nem escrever no app até a conta ser reativada.
                                @else
                                    O usuário volta a entrar e a usar o app normalmente.
                                @endif
                            </x-ui.text>

                            <label for="reason" class="block text-sm font-medium" style="color: var(--text-primary);">
                                Motivo (obrigatório)
                            </label>
                            <textarea id="reason" wire:model="reason" rows="3" maxlength="500" required
                                class="w-full rounded-lg px-4 py-2.5 text-sm focus:outline-hidden focus:ring-3 focus:ring-emerald-500/10"
                                style="background-color: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary);"></textarea>
                            @error('reason')
                                <p class="text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end gap-3 px-6 py-4" style="border-top: 1px solid var(--border-color);">
                            <button type="button" wire:click="cancelAction"
                                class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all hover:opacity-80"
                                style="background-color: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-color);">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold text-white transition-all hover:opacity-90 {{ $pendingAction === 'suspend' ? 'bg-red-500' : 'bg-emerald-500' }}">
                                {{ $pendingAction === 'suspend' ? 'Suspender' : 'Reativar' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
