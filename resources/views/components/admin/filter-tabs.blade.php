{{--
    Abas de filtro de listas. Diferente de x-ui.tabs (troca o conteúdo no cliente), cada aba dispara uma ação
    Livewire (wire:click, padrão setFilter), então o filtro é resolvido no servidor. Aba ativa = filete ouro.
    Aceita contador por aba.

    <x-admin.filter-tabs :tabs="['all' => 'Todos', 'pending' => ['label' => 'Pendentes', 'count' => 4]]" :active="$status" action="setStatus" />

    tabs: ['valor' => 'Rótulo'] ou ['valor' => ['label', 'count'?]] · active: valor ativo · action: método Livewire (setFilter)
    icons: ['valor' => 'nome-do-ícone'] · colors: ['valor' => 'cor CSS'] para o contador (padrão azul)
--}}
@props([
    'tabs' => [],
    'active' => null,
    'action' => 'setFilter',
    'colors' => [],
    'icons' => [],
])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-7 gap-y-1 hairline']) }} role="tablist">
    @foreach ($tabs as $value => $tab)
        @php
            $label = is_array($tab) ? $tab['label'] : $tab;
            $count = is_array($tab) ? ($tab['count'] ?? null) : null;
            $isActive = (string) $active === (string) $value;
            $color = $colors[$value] ?? 'var(--accent-blue)';
            $icon = $icons[$value] ?? null;
        @endphp
        <button
            type="button"
            role="tab"
            wire:click="{{ $action }}('{{ $value }}')"
            aria-selected="{{ $isActive ? 'true' : 'false' }}"
            class="label-caps -mb-px inline-flex items-center gap-2 border-b-2 pb-3 transition-colors {{ $isActive ? 'border-(--accent-gold) text-(--text-primary)' : 'border-transparent text-(--text-muted) hover:text-(--text-primary)' }}"
        >
            @if ($icon)
                <x-ui.icon :name="$icon" class="size-4" />
            @endif

            {{ $label }}

            @if ($count)
                <span class="tnum px-1.5 text-[10px] font-bold" style="background-color: color-mix(in srgb, {{ $color }} 16%, transparent); color: {{ $color }};">{{ $count }}</span>
            @endif
        </button>
    @endforeach
</div>
