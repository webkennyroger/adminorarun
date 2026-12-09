{{--
    Etiqueta de estado, quadrada, rótulo em caixa alta. Para status, categorias e contagens.

    <x-ui.badge variant="success" dot>Ativo</x-ui.badge>

    variant: default | neutral | primary (ouro) | info (azul) | success | warning | danger
    size: xs | sm | md (padrão)
    dot: ponto de estado antes do texto
    startIcon / endIcon: HTML livre antes/depois do texto (legado)
--}}
@props([
    'variant' => 'default',
    'size' => 'md',
    'dot' => false,
    'startIcon' => null,
    'endIcon' => null,
])

@php
    $variants = [
        'default' => 'bg-(--bg-elevated) text-(--text-secondary) border-(--border-color)',
        'neutral' => 'bg-(--bg-elevated) text-(--text-secondary) border-(--border-color)',
        'primary' => 'bg-[color-mix(in_srgb,var(--accent-gold)_16%,transparent)] text-(--accent-gold-ink) border-[color-mix(in_srgb,var(--accent-gold)_55%,transparent)]',
        'info' => 'bg-(--accent-blue-soft) text-(--accent-blue) border-[color-mix(in_srgb,var(--accent-blue)_40%,transparent)]',
        'success' => 'bg-(--c-success-soft) text-(--c-success-ink) border-[color-mix(in_srgb,var(--c-success)_40%,transparent)]',
        'warning' => 'bg-(--c-warning-soft) text-(--c-warning-ink) border-[color-mix(in_srgb,var(--c-warning)_45%,transparent)]',
        'danger' => 'bg-(--c-danger-soft) text-(--c-danger-ink) border-[color-mix(in_srgb,var(--c-danger)_45%,transparent)]',
    ];
    $sizes = [
        'xs' => 'px-1.5 py-px text-[9px] gap-1',
        'sm' => 'px-2 py-0.5 text-[10px] gap-1.5',
        'md' => 'px-2.5 py-1 text-[10px] gap-1.5',
    ];
    $classes = 'label-caps inline-flex items-center whitespace-nowrap border '.($variants[$variant] ?? $variants['default']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($dot)
        <span class="size-1.5 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    @if ($startIcon)
        <span class="inline-flex items-center">{!! $startIcon !!}</span>
    @endif
    {{ $slot }}
    @if ($endIcon)
        <span class="inline-flex items-center">{!! $endIcon !!}</span>
    @endif
</span>
