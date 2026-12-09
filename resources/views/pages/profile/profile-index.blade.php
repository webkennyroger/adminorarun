@php
    $profile = $user->profile;
    $roleLabels = ['admin' => 'Administrador', 'manager' => 'Gerente', 'user' => 'Usuário'];
    $role = $profile?->role ?? 'user';
    $plan = $profile?->plan;
    $isActive = ($profile?->status ?? 'active') === 'active';
    $activitiesCount = $user->activities()->count();
    $rows = [
        'Apelido' => $profile?->nickname ? '@'.$profile->nickname : null,
        'Sobrenome' => $profile?->last_name,
        'Telefone' => $profile?->phone,
        'Cidade/Estado' => $profile?->city ? $profile->city.($profile->state ? ' / '.$profile->state : '') : null,
        'Membro desde' => $user->created_at?->format('d/m/Y'),
    ];
@endphp

<x-layouts.app :title="$user->name">
    <x-admin.page-header :title="$user->name" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Usuários', 'href' => route('users.index')], ['label' => $user->name]]">
        <x-slot:actions>
            <x-ui.button :href="route('users.index')" variant="secondary" icon="arrow-left">Voltar</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="space-y-6">
        <x-ui.card>
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <x-ui.avatar :src="$user->image_url" :name="$user->name" size="xl" />
                <div class="min-w-0 flex-1">
                    <p class="num truncate text-[13px] text-(--text-secondary)">{{ $user->email }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <x-ui.badge variant="info">{{ $roleLabels[$role] ?? ucfirst($role) }}</x-ui.badge>
                        @if ($plan)
                            <x-ui.badge :variant="$plan === 'free' ? 'neutral' : 'primary'">{{ $plan === 'free' ? 'Gratuito' : 'Assinante' }}</x-ui.badge>
                        @endif
                        <x-ui.badge :variant="$isActive ? 'success' : 'danger'" dot>{{ $isActive ? 'Ativo' : 'Inativo' }}</x-ui.badge>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-ui.card title="Dados do perfil" :padding="false" class="lg:col-span-2">
                <dl>
                    @foreach ($rows as $label => $value)
                        <div class="flex items-baseline justify-between gap-6 px-5 py-3 {{ $loop->first ? '' : 'hairline-t' }}">
                            <dt class="label-caps shrink-0 !text-[10px] text-(--text-muted)">{{ $label }}</dt>
                            <dd class="num min-w-0 truncate text-right text-[13px] text-(--text-primary)">{{ $value ?: '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>

            <x-ui.card title="Atividades" shape="alt">
                <p class="font-display text-[2.5rem] leading-none tnum text-(--accent-blue)">{{ number_format($activitiesCount, 0, ',', '.') }}</p>
                <p class="label-caps mt-2 !text-[10px] text-(--text-muted)">{{ $activitiesCount === 1 ? 'atividade registrada' : 'atividades registradas' }}</p>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
