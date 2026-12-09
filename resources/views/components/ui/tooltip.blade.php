{{--
    Dica ao passar o mouse ou focar (balão de tinta, sem seta). Envolve o elemento.
    <x-ui.tooltip text="Editar" position="top"> <button>...</button> </x-ui.tooltip>

    text · position: top (padrão) | bottom | left | right
--}}
@props([
    'text' => '',
    'position' => 'top',
])

@php
    $positions = [
        'top' => 'bottom-full left-1/2 -translate-x-1/2 mb-1.5',
        'bottom' => 'top-full left-1/2 -translate-x-1/2 mt-1.5',
        'left' => 'right-full top-1/2 -translate-y-1/2 mr-1.5',
        'right' => 'left-full top-1/2 -translate-y-1/2 ml-1.5',
    ];
    $positionClass = $positions[$position] ?? $positions['top'];
@endphp

<div
    x-data="{ show: false }"
    @mouseenter="show = true"
    @mouseleave="show = false"
    @focusin="show = true"
    @focusout="show = false"
    @keydown.escape="show = false"
    class="relative inline-flex"
    {{ $attributes }}
>
    {{ $slot }}

    <div
        x-show="show"
        x-cloak
        x-transition.opacity.duration.100ms
        class="pointer-events-none absolute z-50 whitespace-nowrap bg-(--text-primary) px-2 py-1 text-[11px] font-medium text-(--bg-base) {{ $positionClass }}"
        style="box-shadow: var(--overlay-shadow);"
        role="tooltip"
    >
        {{ $text }}
    </div>
</div>
