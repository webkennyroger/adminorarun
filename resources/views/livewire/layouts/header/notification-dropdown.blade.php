{{-- Notificações do cabeçalho: sino com contador, abas por tipo, lista com arquivar individual ou em massa. --}}
<div class="relative" x-data="{ dropdownOpen: @entangle('isOpen') }" @click.away="dropdownOpen = false" @keydown.escape.window="dropdownOpen = false">

    <x-ui.button variant="ghost" size="sm" icon="bell" :iconOnly="true" aria-label="Notificações" title="Notificações"
        @click="dropdownOpen = ! dropdownOpen" ::aria-expanded="dropdownOpen" />
    @if ($this->unreadCount > 0)
        <span class="num pointer-events-none absolute -right-1 -top-1 min-w-4 bg-(--accent-gold) px-1 text-center text-[10px] font-semibold leading-4 text-(--text-on-gold)">
            {{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}
        </span>
    @endif

    <div x-show="dropdownOpen" x-cloak x-transition.origin.top.right.duration.100ms
        class="chamfer fixed inset-x-4 top-20 z-50 mx-auto w-[calc(100%-2rem)] max-w-sm shadow-(--overlay-shadow) sm:absolute sm:inset-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[380px]">
        <div class="relative z-10 flex flex-col">
            <div class="flex items-center justify-between gap-2 px-4 pb-2 pt-3">
                <div class="flex items-center gap-2">
                    <h3 class="font-display text-lg text-(--text-primary)">Notificações</h3>
                    @if ($this->unreadCount > 0)
                        <span class="num bg-(--accent-blue-soft) px-1.5 text-[11px] font-semibold text-(--accent-blue)">{{ $this->unreadCount }}</span>
                    @endif
                </div>
                <button type="button" @click="dropdownOpen = false" aria-label="Fechar"
                    class="grid size-7 place-items-center text-(--text-muted) hover:text-(--text-primary)">
                    <x-ui.icon name="x-mark" class="size-4" />
                </button>
            </div>

            <div class="no-scrollbar flex overflow-x-auto border-b border-(--border-color) px-2">
                @foreach ([
                    'all' => 'Todos',
                    'message' => 'Mensagem',
                    'challenges' => 'Desafios',
                    'tickets' => 'Ticket',
                    'registers' => 'Registro',
                    'security' => 'Segurança',
                ] as $key => $label)
                    <button type="button" wire:click="setTab('{{ $key }}')"
                        @class([
                            'label-caps -mb-px shrink-0 whitespace-nowrap border-b-2 px-3 py-2',
                            'border-(--accent-gold) text-(--text-primary)' => $activeTab === $key,
                            'border-transparent text-(--text-muted) hover:text-(--text-primary)' => $activeTab !== $key,
                        ])>{{ $label }}</button>
                @endforeach
            </div>

            <div class="custom-scrollbar flex h-[350px] flex-col overflow-y-auto p-2">
                @forelse ($this->filteredNotifications as $notification)
                    <div class="group relative flex items-center gap-3 p-2 hover:bg-(--bg-hover)">
                        <a href="{{ $notification->data['link'] ?? '#' }}" class="flex min-w-0 flex-1 gap-3">
                            <div class="relative inline-flex size-10 shrink-0">
                                @if (! empty($notification->data['image']))
                                    <img src="{{ Str::startsWith($notification->data['image'], 'http') ? $notification->data['image'] : Storage::url($notification->data['image']) }}" class="size-full object-cover" alt="">
                                @else
                                    <div class="flex size-full items-center justify-center bg-(--bg-hover) text-(--text-secondary) [&>svg]:size-5">
                                        {!! $notification->data['icon'] ?? '' !!}
                                    </div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-semibold text-(--text-primary)">{{ $notification->data['title'] ?? 'Notificação' }}</p>
                                <p class="truncate text-xs text-(--text-secondary)">{{ $notification->data['description'] ?? '' }}</p>
                                <p class="mt-0.5 truncate text-[11px] text-(--text-muted)">{{ $notification->created_at->diffForHumans() }}</p>
                            </div>
                        </a>
                        <button type="button" wire:click.stop="archiveItem('{{ $notification->id }}')" title="Arquivar esta notificação" aria-label="Arquivar esta notificação"
                            class="absolute right-2 top-1/2 grid size-7 -translate-y-1/2 place-items-center bg-(--bg-panel) text-(--text-muted) opacity-0 hover:text-(--c-danger-ink) focus-visible:opacity-100 group-hover:opacity-100">
                            <x-ui.icon name="archive-box" class="size-4" />
                        </button>
                    </div>
                @empty
                    <div class="flex h-full flex-col items-center justify-center px-4 text-center">
                        <x-ui.icon name="bell-slash" class="size-7 text-(--text-muted)" />
                        <p class="mt-2 text-[13px] text-(--text-secondary)">Ainda não há novas notificações.</p>
                    </div>
                @endforelse
            </div>

            <div class="shrink-0 border-t border-(--border-color)">
                @if (count($this->filteredNotifications) > 0)
                    <button type="button" wire:click="archiveAll"
                        class="label-caps w-full py-3 text-(--text-secondary) hover:bg-(--bg-hover) hover:text-(--text-primary)">
                        Arquivar todas as notificações
                    </button>
                @else
                    <button type="button" disabled class="label-caps w-full cursor-not-allowed py-3 text-(--text-muted)">Tudo limpo por aqui</button>
                @endif
            </div>
        </div>
    </div>
</div>
