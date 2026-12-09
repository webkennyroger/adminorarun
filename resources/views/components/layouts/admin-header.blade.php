{{--
    Cabeçalho fixo do painel: botão do menu lateral (recolhe no desktop, abre a gaveta no celular), busca "Ir para"
    (atalho Ctrl+K; lista os itens do menu que o usuário pode ver), alternância de tema, notificações e menu do usuário.
    Sem props. Use <x-layouts.admin-header /> uma vez, dentro de <x-layouts.app>, ao lado do <x-layouts.admin-sidebar />.
--}}
@php
    $user = auth()->user();
    $goTo = \App\Helpers\SidebarMenu::searchIndex($user);
@endphp

<header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-(--border-color) bg-(--bg-panel) px-4 md:px-6">
    <div class="flex min-w-0 items-center gap-2">
        <x-ui.button variant="ghost" size="sm" icon="bars-3" :iconOnly="true" aria-label="Alternar menu lateral"
            @click="window.innerWidth >= 1280 ? $store.sidebar.toggleExpanded() : $store.sidebar.toggleMobileOpen()" />

        @if ($goTo)
            <div x-data="{
                    open: false,
                    q: '',
                    sel: 0,
                    items: @js($goTo),
                    get results() {
                        const q = this.q.trim().toLowerCase();
                        return q ? this.items.filter(i => (i.label + ' ' + i.group).toLowerCase().includes(q)) : this.items;
                    },
                    show() { this.open = true; this.q = ''; this.sel = 0; this.$nextTick(() => this.$refs.q.focus()); },
                    go() { const r = this.results[this.sel]; if (r) window.location.href = r.url; },
                }"
                @keydown.window.ctrl.k.prevent="show()" @keydown.window.meta.k.prevent="show()"
                @keydown.escape.window="open = false">
                <button type="button" @click="show()" aria-label="Ir para (Ctrl K)"
                    class="field-control flex h-9 items-center gap-2 px-3 text-[13px] text-(--text-muted) sm:min-w-64">
                    <x-ui.icon name="magnifying-glass" class="size-4" />
                    <span class="hidden flex-1 text-left sm:inline">Ir para</span>
                    <kbd class="num hidden border border-(--border-color) px-1.5 text-[10px] sm:inline">Ctrl K</kbd>
                </button>

                <template x-teleport="body">
                    <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-start justify-center p-4 pt-[12vh]" role="dialog" aria-modal="true" aria-label="Ir para">
                        <div class="absolute inset-0 bg-(--bg-overlay)" @click="open = false" x-transition.opacity></div>
                        <div class="chamfer relative w-full max-w-lg shadow-(--overlay-shadow)" x-transition>
                            <div class="relative z-10 flex items-center gap-2 border-b border-(--border-color) px-4">
                                <x-ui.icon name="magnifying-glass" class="size-4 text-(--text-muted)" />
                                <input x-ref="q" x-model="q" type="text" placeholder="Ir para…" autocomplete="off"
                                    class="h-12 w-full bg-transparent text-sm text-(--text-primary) placeholder:text-(--text-muted) focus:outline-none"
                                    @input="sel = 0"
                                    @keydown.arrow-down.prevent="sel = Math.min(sel + 1, results.length - 1)"
                                    @keydown.arrow-up.prevent="sel = Math.max(sel - 1, 0)"
                                    @keydown.enter.prevent="go()">
                            </div>
                            <ul class="custom-scrollbar relative z-10 max-h-80 overflow-y-auto py-1">
                                <template x-for="(r, i) in results" :key="r.url">
                                    <li>
                                        <a :href="r.url" @mouseenter="sel = i"
                                            class="flex items-center gap-3 px-4 py-2 text-[13px]"
                                            :class="sel === i ? 'bg-(--bg-hover) text-(--text-primary)' : 'text-(--text-secondary)'">
                                            <span class="flex-1 truncate" x-text="r.label"></span>
                                            <span class="label-caps text-[10px] text-(--text-muted)" x-text="r.group"></span>
                                        </a>
                                    </li>
                                </template>
                                <li x-show="results.length === 0" class="px-4 py-6 text-center text-[13px] text-(--text-muted)">Nada encontrado.</li>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        @endif
    </div>

    <div class="flex items-center gap-1 sm:gap-2">
        <x-ui.theme-toggle />

        @can('access-admin-panel')
            <livewire:layouts.header.notification-dropdown />
        @endcan

        <div class="mx-1 hidden h-6 w-px bg-(--border-color) sm:block"></div>

        {{-- Menu do usuário --}}
        <div class="relative" x-data="{ open: false }" @click.away="open = false" @keydown.escape.window="open = false">
            <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="menu"
                class="flex items-center gap-2.5 p-1 pr-2 text-left hover:bg-(--bg-hover)">
                <x-ui.avatar :src="$user->image_url" :name="$user->name" size="sm" />
                <span class="hidden leading-tight sm:block">
                    <span class="block max-w-40 truncate text-[13px] font-semibold text-(--text-primary)">{{ $user->name }}</span>
                    <span class="label-caps block text-[10px] text-(--text-muted)">{{ $user->isAdmin() ? 'Administrador' : ($user->isManager() ? 'Gerente' : 'Usuário') }}</span>
                </span>
                <x-ui.icon name="chevron-down" class="hidden size-3.5 text-(--text-muted) sm:block" />
            </button>

            <div x-show="open" x-cloak x-transition.origin.top.right.duration.100ms role="menu"
                class="chamfer absolute right-0 top-full z-50 mt-2 w-64 shadow-(--overlay-shadow)">
                <div class="relative z-10">
                    <div class="border-b border-(--border-color) px-4 py-3">
                        <span class="block truncate text-[13px] font-semibold text-(--text-primary)">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-(--text-secondary)">{{ $user->email }}</span>
                    </div>
                    <div class="py-1">
                        @foreach ([
                            ['profile.edit', 'Editar perfil', 'user-circle'],
                            ['support.index', 'Suporte', 'lifebuoy'],
                            ['terms.show', 'Termos de uso', 'document-text'],
                            ['policy.show', 'Privacidade', 'shield-check'],
                        ] as [$routeName, $label, $icon])
                            @if (Route::has($routeName))
                                <a href="{{ route($routeName) }}" role="menuitem" class="flex items-center gap-3 px-4 py-2 text-[13px] text-(--text-secondary) hover:bg-(--bg-hover) hover:text-(--text-primary)">
                                    <x-ui.icon :name="$icon" class="size-4" />{{ $label }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-(--border-color) py-1">
                        @csrf
                        <button type="submit" role="menuitem" class="flex w-full items-center gap-3 px-4 py-2 text-[13px] text-(--c-danger-ink) hover:bg-(--c-danger-soft)">
                            <x-ui.icon name="arrow-right-start-on-rectangle" class="size-4" />Sair da conta
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
