{{--
    Ícone de traço único (SVG, currentColor). Usa os ícones Heroicons que o Flux já traz, então qualquer nome do
    conjunto serve (https://heroicons.com). Também aceita os nomes curtos do ORAX, traduzidos abaixo.
    <x-ui.icon name="users" class="size-4" />

    Props: name (padrão question-mark-circle) · variant: outline (padrão) | solid | mini | micro.
    O tamanho padrão é size-6 com especificidade zero: passe class="size-4" (ou w-4 h-4) para mudar.
    Nomes mais usados no painel: squares-2x2, users, user-group, trophy, tag, clipboard-document-list, map,
    flag, chat-bubble-left-right, shield-exclamation, lifebuoy, calendar-days, user-circle, credit-card,
    pencil-square, trash, plus, magnifying-glass, x-mark, check, bell, sun, moon, cog-6-tooth.
--}}
@props([
    'name' => 'question-mark-circle',
    'variant' => 'outline',
])

@php
    // Nomes antigos do projeto e nomes curtos do ORAX (Font Awesome) para o nome Heroicons equivalente.
    $aliases = [
        'search' => 'magnifying-glass',
        'pen' => 'pencil-square',
        'pencil' => 'pencil-square',
        'edit' => 'pencil-square',
        'cog' => 'cog-6-tooth',
        'gear' => 'cog-6-tooth',
        'gauge' => 'squares-2x2',
        'dashboard' => 'squares-2x2',
        'grid' => 'squares-2x2',
        'plus-circle' => 'plus-circle',
        'xmark' => 'x-mark',
        'close' => 'x-mark',
        'lightbulb' => 'light-bulb',
        'location-dot' => 'map-pin',
        'chat' => 'chat-bubble-left-right',
        'comments' => 'chat-bubble-left-right',
        'headset' => 'lifebuoy',
        'support' => 'lifebuoy',
        'report' => 'shield-exclamation',
        'flag-checkered' => 'flag',
        'cloud-arrow-up' => 'cloud-arrow-up',
        'file-lines' => 'document-text',
        'image' => 'photo',
        'upload' => 'arrow-up-tray',
        'download' => 'arrow-down-tray',
        'layer-group' => 'rectangle-stack',
        'person-running' => 'bolt',
        'chart-line' => 'presentation-chart-line',
        'chart-simple' => 'chart-bar',
        'bullseye' => 'flag',
        'crown' => 'sparkles',
        'filter' => 'funnel',
        'ellipsis' => 'ellipsis-horizontal',
        'trend-up' => 'arrow-trending-up',
        'trend-down' => 'arrow-trending-down',
        'logout' => 'arrow-right-start-on-rectangle',
        'check-double' => 'check-badge',
        'exclamation' => 'exclamation-circle',
        'user-gear' => 'user-circle',
    ];
    $icon = $aliases[$name] ?? $name;
    // O Flux registra os ícones como componentes anônimos (não como views): confere o arquivo; sem ele, mostra o ponto de interrogação.
    $known = preg_match('/^[a-z0-9-]+$/', $icon)
        && (is_file(base_path('vendor/livewire/flux/stubs/resources/views/flux/icon/'.$icon.'.blade.php')) || is_file(resource_path('views/flux/icon/'.$icon.'.blade.php')));
    $component = $known ? 'flux::icon.'.$icon : 'flux::icon.question-mark-circle';
@endphp

<x-dynamic-component :component="$component" :variant="$variant" {{ $attributes->merge(['class' => '[:where(&)]:size-5']) }} />
