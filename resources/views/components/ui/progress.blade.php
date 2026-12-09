{{--
    Barra de progresso (valor/máximo em porcentagem). Trilho de filete, preenchimento reto.

    <x-ui.progress :value="42" label="Meta" variant="success" size="md" />

    value · max (100) · label (mostra rótulo e %) · size: sm | md (padrão) | lg
    variant: default (azul) | gold | success | warning | danger · color: cor CSS livre (sobrepõe a variante)
--}}
@props([
    'value' => 0,
    'max' => 100,
    'label' => null,
    'size' => 'md',
    'variant' => 'default',
    'color' => null,
])

@php
    $max = (float) ($max ?: 100);
    $value = max(0, min((float) $value, $max));
    $percentage = $max > 0 ? round(($value / $max) * 100, 2) : 0;

    $sizes = [
        'sm' => 'h-1.5',
        'md' => 'h-2.5',
        'lg' => 'h-4',
    ];
    $fills = [
        'default' => 'var(--accent-blue)',
        'gold' => 'var(--accent-gold)',
        'success' => 'var(--c-success)',
        'warning' => 'var(--c-warning)',
        'danger' => 'var(--c-danger)',
    ];
    $fill = $color ?? ($fills[$variant] ?? $fills['default']);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'w-full']) }}>
    @if ($label)
        <div class="mb-1.5 flex items-center justify-between gap-2">
            <span class="label-caps text-(--text-secondary)">{{ $label }}</span>
            <span class="num text-xs text-(--text-primary)">{{ $percentage }}%</span>
        </div>
    @endif

    <div
        {{ $attributes->except('class') }}
        class="{{ $sizes[$size] ?? $sizes['md'] }} w-full overflow-hidden border border-(--border-color) bg-(--bg-elevated)"
        role="progressbar"
        aria-valuenow="{{ $value }}"
        aria-valuemin="0"
        aria-valuemax="{{ $max }}"
        @if ($label) aria-label="{{ $label }}" @endif
    >
        <div class="h-full transition-[width] duration-500 ease-out" style="width: {{ $percentage }}%; background-color: {{ $fill }};"></div>
    </div>
</div>
