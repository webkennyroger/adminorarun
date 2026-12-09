@props([
    'variant' => 'primary',
    'size' => 'md',
])

{{-- Mesmas classes do <x-ui.button>, sem o @props dele (bug de compilação conhecido do componente compartilhado). --}}
@php
    $base = 'inline-flex items-center justify-center font-semibold rounded-xl transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';
    $sizes = [
        'md' => 'px-4 py-2.5 text-sm gap-2',
        'sm' => 'px-3 py-1.5 text-xs gap-1.5',
    ];
    $variants = [
        'primary' => 'bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-white focus:ring-emerald-500/50 shadow-lg shadow-emerald-500/20',
        'secondary' => 'hover:opacity-80 focus:ring-emerald-500/30',
        'danger' => 'hover:opacity-80 focus:ring-red-500/50',
    ];
    $styles = [
        'primary' => '',
        'secondary' => 'background-color: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-color);',
        'danger' => 'background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);',
    ];
@endphp

<button {{ $attributes->merge(['type' => 'button'])->class([$base, $sizes[$size] ?? $sizes['md'], $variants[$variant] ?? $variants['primary']]) }}
    @if(($styles[$variant] ?? '') !== '') style="{{ $styles[$variant] }}" @endif>
    {{ $slot }}
</button>
