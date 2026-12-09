{{--
    Marca Ora Run: triângulo dobrado (três faces douradas, SVG próprio) + nome em Chakra Petch 700 itálico.
    <x-ui.brand href="{{ route('dashboard') }}" />   ·   <x-ui.brand size="sm" :compact="true" />

    name (padrão config('app.name')) · href (vira link) · size: sm | md (padrão) | lg
    compact: só o triângulo (menu recolhido) · sub: linha pequena em caixa alta sob o nome (padrão "Painel"; '' remove)
    logo / alt: legado (URL de imagem no lugar do triângulo)
--}}
@props([
    'name' => null,
    'logo' => null,
    'href' => null,
    'alt' => null,
    'size' => 'md',
    'compact' => false,
    'sub' => 'Painel',
])

@php
    $displayName = $name ?? 'Ora Run';
    $logoSlot = ($logo instanceof \Illuminate\View\ComponentSlot && $logo->isNotEmpty()) ? $logo : null;
    $logoUrl = is_string($logo) ? $logo : null;

    $markSizes = ['sm' => 'size-6', 'md' => 'size-8', 'lg' => 'size-11'];
    $nameSizes = ['sm' => 'text-lg', 'md' => 'text-2xl', 'lg' => 'text-3xl'];
    $markClass = $markSizes[$size] ?? $markSizes['md'];
    $nameClass = $nameSizes[$size] ?? $nameSizes['md'];

    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" aria-label="{{ $displayName }}" @endif
    {{ $attributes->merge(['class' => 'flex items-center gap-2.5 overflow-hidden']) }}
>
    @if ($logoSlot)
        {{ $logoSlot }}
    @elseif ($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ $alt ?? $displayName }}" class="{{ $markClass }} shrink-0 object-contain" />
    @else
        <svg class="{{ $markClass }} shrink-0" viewBox="0 0 32 32" fill="none" aria-hidden="true">
            <path d="M16 3 3 27l11-6Z" fill="#e0c27a"/>
            <path d="m16 3 13 24-15-6Z" fill="#c19a3d"/>
            <path d="m3 27 11-6 15 6Z" fill="#8a6a1f"/>
        </svg>
    @endif

    @unless ($compact)
        <span class="min-w-0 leading-none">
            <span class="font-display block truncate uppercase tracking-[0.08em] text-(--text-primary) {{ $nameClass }}">{{ $displayName }}</span>
            @if ($sub !== '' && $sub !== null)
                <span class="label-caps mt-1 block truncate !text-[9px] !tracking-[0.2em] text-(--text-muted)">{{ $sub }}</span>
            @endif
        </span>
    @endunless
</{{ $tag }}>
