{{--
    Avatar quadrado chanfrado (ou redondo com circle): mostra a imagem de "src" e, se faltar ou falhar ao carregar,
    cai para as iniciais de "name" (ou um ícone de pessoa). "status" põe um ponto de estado no canto.

    <x-ui.avatar :src="$user->image_url" :name="$user->name" size="sm" status="online" />

    src · name · initials (sobrepõe as calculadas) · alt · size: xs | sm | md (padrão) | lg | xl
    circle: false (padrão, chanfrado) | true (redondo) · status: online | offline | busy
--}}
@props([
    'src' => null,
    'name' => null,
    'initials' => null,
    'alt' => null,
    'size' => 'md',
    'circle' => false,
    'status' => null,
])

@php
    // O accessor image_url cai para um avatar gerado em ui-avatars.com (claro, externo e recebe o nome do usuário): no painel valem as iniciais.
    $src = $src && ! str_contains((string) $src, 'ui-avatars.com') ? $src : null;

    $sizes = [
        'xs' => 'size-6 text-[9px]',
        'sm' => 'size-8 text-[10px]',
        'md' => 'size-10 text-xs',
        'lg' => 'size-12 text-sm',
        'xl' => 'size-16 text-lg',
    ];
    $sizeClasses = $sizes[$size] ?? $sizes['md'];
    $shapeClass = $circle ? 'rounded-full overflow-hidden border border-(--border-color) bg-(--bg-elevated)' : 'chamfer-sm';

    $statusDotSizes = [
        'xs' => 'size-1.5',
        'sm' => 'size-2',
        'md' => 'size-2.5',
        'lg' => 'size-3',
        'xl' => 'size-3.5',
    ];
    $statusColors = [
        'online' => 'bg-(--c-success)',
        'offline' => 'bg-(--text-muted)',
        'busy' => 'bg-(--c-warning)',
    ];
    $statusDotSize = $statusDotSizes[$size] ?? $statusDotSizes['md'];
    $statusColor = $statusColors[$status] ?? null;

    $computedInitials = $initials;

    if (! $computedInitials && $name) {
        $parts = array_values(array_filter(preg_split('/\s+/', trim($name))));

        if (count($parts) === 1) {
            $computedInitials = mb_strtoupper(mb_substr($parts[0], 0, 2));
        } elseif (count($parts) > 1) {
            $computedInitials = mb_strtoupper(mb_substr(reset($parts), 0, 1).mb_substr(end($parts), 0, 1));
        }
    }
@endphp

<div class="relative inline-block shrink-0">
    <div
        x-data="{ imgFailed: false }"
        {{ $attributes->merge(['class' => "relative inline-flex shrink-0 select-none items-center justify-center $sizeClasses $shapeClass"]) }}
    >
        <span class="{{ $circle ? '' : 'chamfer-clip absolute inset-0' }} flex items-center justify-center overflow-hidden font-semibold uppercase text-(--text-secondary)" style="{{ $circle ? '' : 'background-color: var(--bg-elevated);' }}">
            @if ($src)
                <img
                    src="{{ $src }}"
                    alt="{{ $alt ?? $name ?? '' }}"
                    x-show="!imgFailed"
                    x-on:error="imgFailed = true"
                    class="size-full object-cover"
                >
            @endif

            <span
                @if ($src) x-show="imgFailed" x-cloak @endif
                aria-hidden="true"
            >
                @if ($computedInitials)
                    {{ $computedInitials }}
                @elseif ($slot->isNotEmpty())
                    {{ $slot }}
                @else
                    <x-ui.icon name="user" class="size-1/2 text-(--text-muted)" />
                @endif
            </span>
        </span>
    </div>

    @if ($statusColor)
        <span class="absolute -bottom-0.5 -right-0.5 rounded-full border-2 border-(--bg-panel) {{ $statusDotSize }} {{ $statusColor }}"></span>
    @endif
</div>
