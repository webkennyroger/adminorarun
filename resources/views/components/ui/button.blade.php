{{--
    Botão padrão do painel (vira link <a> quando "href" é informado). Cantos chanfrados e rótulo em caixa alta.
    Um botão primário (ouro) por tela, no canto superior direito do cabeçalho da página.

    <x-ui.button wire:click="create" icon="plus">Novo desafio</x-ui.button>
    <x-ui.button variant="secondary" size="sm" href="{{ route('users.index') }}">Usuários</x-ui.button>
    <x-ui.button type="submit" :loading="true" wire:target="save">Salvar</x-ui.button>

    variant: primary (ouro, padrão) | secondary (contorno azul) | outline (= secondary) | ghost | danger | link
    size: xs | sm | md (padrão) | lg
    icon: nome do x-ui.icon · iconPosition: left (padrão) | right · iconOnly: true quita o texto (passe aria-label)
    loading: troca o ícone por um spinner e desabilita o botão durante o wire:loading (use wire:target para limitar)
    disabled: desabilita (em link vira aria-disabled)
    startIcon / endIcon: HTML livre antes/depois do texto (legado)
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'iconPosition' => 'left',
    'iconOnly' => false,
    'loading' => false,
    'disabled' => false,
    'startIcon' => null,
    'endIcon' => null,
])

@php
    $tag = $href ? 'a' : 'button';
    $variant = $variant === 'outline' ? 'secondary' : $variant;
    $variants = ['primary', 'secondary', 'ghost', 'danger', 'link'];
    $variantClass = 'btn-'.(in_array($variant, $variants, true) ? $variant : 'primary');
    $sizeClass = match ($size) {
        'xs' => 'btn-xs',
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => '',
    };
    $classes = trim("btn {$variantClass} {$sizeClass}".($iconOnly ? ' btn-icon-only' : ''));
    $iconSize = $size === 'xs' ? 'size-3.5' : 'size-4';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    @if ($disabled) @if ($href) aria-disabled="true" tabindex="-1" @else disabled @endif @endif
    @if ($loading) wire:loading.attr="disabled" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>
    @if ($loading)
        <svg class="{{ $iconSize }} animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
    @elseif ($startIcon)
        <span class="inline-flex items-center">{!! $startIcon !!}</span>
    @elseif ($icon && $iconPosition === 'left')
        <x-ui.icon :name="$icon" :class="$iconSize" />
    @endif

    @if ($iconOnly) <span class="sr-only">{{ $slot }}</span> @else {{ $slot }} @endif

    @if (! $loading && $endIcon)
        <span class="inline-flex items-center">{!! $endIcon !!}</span>
    @elseif ($icon && $iconPosition === 'right' && ! $loading)
        <x-ui.icon :name="$icon" :class="$iconSize" />
    @endif
</{{ $tag }}>
