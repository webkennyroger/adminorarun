{{--
    Abas que trocam o conteúdo no cliente (Alpine). Cada aba é um item de "tabs" e o conteúdo vem em slots nomeados
    com o mesmo "name". Aba ativa = filete ouro embaixo. Para filtrar no servidor use x-admin.filter-tabs; para
    páginas irmãs com rota própria use config/admin_tabs.php (desenhadas pelo x-admin.page-header).

    <x-ui.tabs :tabs="[['name' => 'info', 'label' => 'Dados', 'icon' => 'user', 'count' => 3], ['name' => 'log', 'label' => 'Histórico']]" active="info">
        <x-slot:info> ... </x-slot:info>
        <x-slot:log> ... </x-slot:log>
    </x-ui.tabs>

    tabs: lista de ['name', 'label', 'icon'?, 'count'?] · active: name da aba aberta (a primeira, por padrão)
--}}
@props([
    'tabs' => [],
    'active' => null,
])

<div x-data="{ activeTab: '{{ $active ?? ($tabs[0]['name'] ?? '') }}' }" class="w-full">
    <div class="mb-6 hairline">
        <nav class="-mb-px flex flex-wrap gap-x-7" aria-label="Seções" role="tablist">
            @foreach ($tabs as $tab)
                <button
                    type="button"
                    role="tab"
                    @click="activeTab = '{{ $tab['name'] }}'"
                    :aria-selected="activeTab === '{{ $tab['name'] }}'"
                    :class="activeTab === '{{ $tab['name'] }}' ? 'border-(--accent-gold) text-(--text-primary)' : 'border-transparent text-(--text-muted) hover:text-(--text-primary)'"
                    class="label-caps inline-flex items-center gap-2 border-b-2 pb-3 transition-colors"
                >
                    @if (isset($tab['icon']))
                        <x-ui.icon :name="$tab['icon']" class="size-4" />
                    @endif
                    {{ $tab['label'] ?? $tab['name'] }}
                    @if (isset($tab['count']))
                        <span class="tnum bg-(--bg-elevated) px-1.5 text-[10px] text-(--text-secondary)">{{ $tab['count'] }}</span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    <div>
        @foreach ($tabs as $tab)
            <div
                x-show="activeTab === '{{ $tab['name'] }}'"
                x-cloak
                role="tabpanel"
            >
                @if (isset(${$tab['name']}))
                    {{ ${$tab['name']} }}
                @endif
            </div>
        @endforeach
    </div>
</div>
