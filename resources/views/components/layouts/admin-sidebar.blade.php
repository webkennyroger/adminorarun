{{--
    Menu lateral do painel, lido de config/admin_sidebar.php por App\Helpers\SidebarMenu (permissões, item ativo e
    badges já vêm resolvidos). Grupos recolhíveis, itens numerados 01, 02… dentro de cada grupo; item ativo com
    fundo suave e marca ouro no canto.

    Estado vem do store Alpine "sidebar" (resources/js/components/sidebar.js):
      - desktop (xl, 1280px+): isExpanded alterna entre menu largo e trilho só com ícones;
      - abaixo de xl: o menu é uma gaveta aberta por isMobileOpen (botão no cabeçalho), fechada por Esc, pelo
        fundo escuro ou pelo botão de fechar.
    Sem props. Use <x-layouts.admin-sidebar /> uma vez, dentro de <x-layouts.app>.
--}}
@php
    $groups = \App\Helpers\SidebarMenu::groups(auth()->user());
    $home = Gate::allows('access-admin-panel') ? route('dashboard') : route('billing.index');
@endphp

{{-- Fundo escuro da gaveta (só abaixo de xl) --}}
<div x-show="$store.sidebar.isMobileOpen" x-cloak x-transition.opacity.duration.200ms
    @click="$store.sidebar.setMobileOpen(false)"
    class="fixed inset-0 z-40 bg-(--bg-overlay) xl:hidden" aria-hidden="true"></div>

<aside id="menu-lateral"
    class="group/side fixed inset-y-0 left-0 z-50 flex w-[272px] max-w-[85vw] flex-col border-r border-(--border-color) bg-(--bg-panel) transition-[transform,width] duration-200 ease-out max-xl:-translate-x-full max-xl:data-[open=true]:translate-x-0 xl:max-w-none"
    :class="{ 'xl:w-[84px]': !$store.sidebar.isExpanded }"
    :data-rail="!$store.sidebar.isExpanded ? 'true' : 'false'"
    :data-open="$store.sidebar.isMobileOpen ? 'true' : 'false'"
    @keydown.escape.window="$store.sidebar.setMobileOpen(false)"
    aria-label="Menu principal">

    {{-- Marca --}}
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-(--border-color) px-5 xl:group-data-[rail=true]/side:justify-center xl:group-data-[rail=true]/side:px-0">
        <span class="xl:group-data-[rail=true]/side:hidden"><x-ui.brand :href="$home" size="md" /></span>
        <span class="hidden xl:group-data-[rail=true]/side:block"><x-ui.brand :href="$home" size="md" :compact="true" /></span>
        <button type="button" @click="$store.sidebar.setMobileOpen(false)" aria-label="Fechar menu"
            class="grid size-8 place-items-center text-(--text-secondary) hover:text-(--text-primary) xl:hidden">
            <x-ui.icon name="x-mark" class="size-5" />
        </button>
    </div>

    <nav class="custom-scrollbar flex-1 overflow-y-auto overflow-x-hidden px-3 py-4">
        @foreach ($groups as $group)
            <div @class(['mt-5' => ! $loop->first, 'xl:group-data-[rail=true]/side:mt-2 xl:group-data-[rail=true]/side:border-t xl:group-data-[rail=true]/side:border-(--border-color) xl:group-data-[rail=true]/side:pt-2' => ! $loop->first])
                x-data="{ open: {{ $group['defaultOpen'] || $group['active'] ? 'true' : 'false' }} }">

                {{-- Cabeçalho do grupo (some no trilho) --}}
                <button type="button" @click="open = ! open" :aria-expanded="open"
                    class="label-caps group/head flex w-full items-center gap-2 px-3 py-1.5 text-(--text-muted) hover:text-(--text-primary) xl:group-data-[rail=true]/side:hidden">
                    <span class="flex-1 text-left">{{ $group['group'] }}</span>
                    @if ($group['badge'] > 0)
                        <span class="status-dot" data-state="warn" x-show="! open" aria-label="Há itens novos"></span>
                    @endif
                    <x-ui.icon name="chevron-down" class="size-3.5 transition-transform" x-bind:class="open ? '' : '-rotate-90'" />
                </button>

                <ul class="mt-1 space-y-0.5 xl:group-data-[rail=true]/side:block" :class="open ? '' : 'hidden'">
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                @class([
                                    'relative flex h-10 items-center gap-3 px-3 text-[13px] transition-colors focus-visible:outline-offset-[-2px]',
                                    'xl:group-data-[rail=true]/side:justify-center xl:group-data-[rail=true]/side:px-0',
                                    'bg-(--bg-hover) font-semibold text-(--text-primary)' => $item['active'],
                                    'text-(--text-secondary) hover:bg-(--bg-hover) hover:text-(--text-primary)' => ! $item['active'],
                                ])>
                                @if ($item['active'])
                                    <span class="corner-mark absolute right-0 top-0" aria-hidden="true"></span>
                                @endif

                                {{-- Número do item (menu largo) ou ícone (trilho) --}}
                                <span @class(['num w-6 shrink-0 text-[11px] xl:group-data-[rail=true]/side:hidden', 'text-(--accent-blue)' => $item['active'], 'text-(--text-muted)' => ! $item['active']])>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="relative hidden xl:group-data-[rail=true]/side:block">
                                    <x-ui.icon :name="$item['icon']" class="size-5" />
                                    @if ($item['badge'] > 0)
                                        <span class="status-dot absolute -right-1 -top-1" data-state="warn"></span>
                                    @endif
                                </span>

                                <span class="min-w-0 flex-1 truncate xl:group-data-[rail=true]/side:hidden">{{ $item['label'] }}</span>

                                @if ($item['badge'] > 0)
                                    <span class="num min-w-5 bg-(--accent-gold) px-1.5 text-center text-[10px] font-semibold leading-5 text-(--text-on-gold) xl:group-data-[rail=true]/side:hidden"
                                        data-sidebar-badge="{{ $item['route'] }}">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Rodapé: quem está logado --}}
    @auth
        <div class="shrink-0 border-t border-(--border-color) px-5 py-3 xl:group-data-[rail=true]/side:hidden">
            <p class="label-caps text-[10px] text-(--text-muted)">Conectado como</p>
            <p class="mt-1 truncate text-[13px] text-(--text-primary)">{{ auth()->user()->name }}</p>
        </div>
    @endauth
</aside>
