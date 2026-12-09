{{--
    Cabeçalho padrão de toda página do painel: título em Chakra Petch itálico (caixa alta), trilha opcional acima e o
    slot "actions" à direita (a ação primária, ouro, fica sempre nesse canto). Se a página pertence a um conjunto de
    páginas irmãs de config/admin_tabs.php, as abas aparecem abaixo do título. Régua azul no pé.

    <x-admin.page-header title="Usuários" :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Usuários']]">
        <x-slot:actions>
            <x-ui.button wire:click="create" icon="plus">Novo usuário</x-ui.button>
        </x-slot:actions>
    </x-admin.page-header>

    title: texto do h1 · subtitle: só aparece se curto (até 48 caracteres), ex.: o nome do item em edição
    breadcrumbs: lista de ['label', 'href'?] (opcional) · icon: aceito por compatibilidade, não é desenhado
    O subtítulo explicativo longo não aparece: o painel é enxuto e o título basta.
--}}
@props([
    'breadcrumbs' => [],
    'title',
    'subtitle' => null,
    'icon' => null,
])

@php
    $currentRoute = request()->route()?->getName();
    // Em atualizações do Livewire a rota é a do próprio Livewire: usa a página que abriu o componente.
    if (! $currentRoute || \Livewire\Livewire::isLivewireRequest()) {
        try {
            $currentRoute = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/'.ltrim(\Livewire\Livewire::originalPath(), '/')))->getName();
        } catch (\Throwable) {
            $currentRoute = null;
        }
    }
    $tabSet = collect(config('admin_tabs', []))->first(fn ($set) => collect($set['tabs'])->contains(fn ($t) => $t['route'] === $currentRoute || collect($t['also'] ?? [])->contains(fn ($r) => \Illuminate\Support\Str::is($r, (string) $currentRoute))));
    $tabs = $tabSet
        ? collect($tabSet['tabs'])->filter(fn ($t) => \Illuminate\Support\Facades\Route::has($t['route']) && (! ($t['permission'] ?? null) || auth()->user()?->can($t['permission'])))->values()
        : collect();
    $hasTabs = $tabs->count() > 1;
    $shortSubtitle = $subtitle && mb_strlen((string) $subtitle) <= 48;
@endphp

<div class="mb-6">
    @if (count($breadcrumbs))
        <x-ui.breadcrumbs :items="$breadcrumbs" class="mb-3" />
    @endif

    <div class="flex flex-col gap-4 sm:min-h-10 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="font-display text-[1.75rem] uppercase leading-none tracking-[0.02em] text-(--text-primary) sm:text-[2.125rem]">{{ $title }}</h1>
            @if ($shortSubtitle)
                <p class="label-caps mt-2 text-(--text-muted)">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap items-center gap-3">
                {{ $actions }}
            </div>
        @endisset
    </div>

    @if ($hasTabs)
        <nav class="mt-5 flex flex-wrap gap-x-7 gap-y-1 hairline" aria-label="Seções desta página">
            @foreach ($tabs as $tab)
                @php
                    $on = $tab['route'] === $currentRoute || collect($tab['also'] ?? [])->contains(fn ($r) => \Illuminate\Support\Str::is($r, (string) $currentRoute));
                @endphp
                <a href="{{ route($tab['route']) }}" @if ($on) aria-current="page" @endif
                    class="label-caps -mb-px inline-flex items-center gap-2 border-b-2 pb-3 transition-colors {{ $on ? 'border-(--accent-gold) text-(--text-primary)' : 'border-transparent text-(--text-muted) hover:text-(--text-primary)' }}">
                    @if (! empty($tab['icon']))
                        <x-ui.icon :name="$tab['icon']" class="size-4 {{ $on ? 'text-(--accent-gold-ink)' : '' }}" />
                    @endif
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </nav>
    @else
        <div class="rule-fold mt-5" aria-hidden="true"></div>
    @endif
</div>
