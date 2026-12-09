<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <x-ui.card :padding="false" title="Últimas denúncias">
        <x-slot:header>
            <a href="{{ route('admin.reports.index') }}" class="label-caps text-(--accent-blue) hover:underline">Ver todas</a>
        </x-slot:header>

        @forelse ($reports as $report)
            <a href="{{ route('admin.reports.index') }}" wire:key="report-{{ $report->id }}"
                class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-(--bg-hover) {{ $loop->first ? '' : 'hairline-t' }}">
                <x-ui.icon name="shield-exclamation" class="size-4 shrink-0 text-(--c-warning-ink)" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[13px] text-(--text-primary)">{{ $report->reason }}</span>
                    <span class="block truncate text-[11px] text-(--text-muted)">por {{ $report->reporter?->name ?? 'usuário removido' }}</span>
                </span>
                <span class="num shrink-0 text-[11px] text-(--text-muted)">{{ $report->created_at?->format('d/m H:i') }}</span>
            </a>
        @empty
            <x-ui.empty-state title="Nenhuma denúncia pendente" description="Tudo em dia." icon="shield-check" class="!py-10" />
        @endforelse
    </x-ui.card>

    <x-ui.card :padding="false" title="Últimos usuários" shape="alt">
        <x-slot:header>
            <a href="{{ route('users.index') }}" class="label-caps text-(--accent-blue) hover:underline">Ver todos</a>
        </x-slot:header>

        @forelse ($users as $user)
            <a href="{{ route('users.show', $user->id) }}" wire:key="user-{{ $user->id }}"
                class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-(--bg-hover) {{ $loop->first ? '' : 'hairline-t' }}">
                <x-ui.avatar :src="$user->image_url" :name="$user->name" size="sm" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[13px] text-(--text-primary)">{{ $user->name }}</span>
                    <span class="block truncate text-[11px] text-(--text-muted)">{{ $user->email }}</span>
                </span>
                <span class="num shrink-0 text-[11px] text-(--text-muted)">{{ $user->created_at?->format('d/m/Y') }}</span>
            </a>
        @empty
            <x-ui.empty-state title="Nenhum usuário" description="Ainda não há cadastros." icon="users" class="!py-10" />
        @endforelse
    </x-ui.card>
</div>
