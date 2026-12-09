{{--
    Painel com filete de 1px e canto chanfrado (sem sombra). Slots opcionais "header" e "footer".

    <x-ui.card>conteúdo</x-ui.card>
    <x-ui.card :padding="false"> ... tabela ou lista que vai de ponta a ponta ... </x-ui.card>
    <x-ui.card title="Resumo"> ... </x-ui.card>

    padding: true (p-5, padrão) | false · title: rótulo em caixa alta no cabeçalho (ou use o slot "header")
    shape: tl (corta topo-esquerdo e base-direito, padrão) | alt (topo-direito e base-esquerdo) | all | none
    tone: null | blue (fundo azul claro) | gold (fundo ouro claro) | flat (fundo do ground)
    Dica: conteúdo com fundo próprio encostando nos cantos (tabela, imagem) vai dentro de <div class="chamfer-clip">.
--}}
@props([
    'padding' => true,
    'title' => null,
    'shape' => 'tl',
    'tone' => null,
])

@php
    $shapeClass = match ($shape) {
        'alt' => 'chamfer-alt',
        'all' => 'chamfer-all',
        'none' => '',
        default => 'chamfer',
    };
    $bg = match ($tone) {
        'blue' => 'var(--accent-blue-soft)',
        'gold' => 'color-mix(in srgb, var(--accent-gold) 12%, var(--bg-panel))',
        'flat' => 'var(--bg-base)',
        default => null,
    };
@endphp

<div {{ $attributes->merge(['class' => $shapeClass.' ui-card text-(--text-primary)']) }}
    @if ($bg) style="--chamfer-bg: {{ $bg }};" @endif>
    @if (isset($header) || $title)
        <div class="flex items-center justify-between gap-3 px-5 py-3 hairline">
            @if ($title)
                <h3 class="label-caps text-(--text-secondary)">{{ $title }}</h3>
            @endif
            @isset($header)
                {{ $header }}
            @endisset
        </div>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 py-3 hairline-t">
            {{ $footer }}
        </div>
    @endisset
</div>
