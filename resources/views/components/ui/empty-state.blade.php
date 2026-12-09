{{--
    Bloco "nada por aqui" para listas vazias: ícone em quadrado chanfrado, título curto e, se houver, a ação
    para criar o primeiro registro. Sem texto explicativo longo.

    <x-ui.empty-state title="Nenhum desafio" icon="trophy" description="Crie o primeiro." :action="$html" />

    title · description (curta; padrão: nenhum item para os filtros) · icon (x-ui.icon) · action (HTML/slot do botão)
--}}
@props([
    'title' => 'Nenhum resultado encontrado',
    'description' => null,
    'icon' => null,
    'action' => null,
])

<div {{ $attributes->merge(['class' => 'px-6 py-14 text-center']) }}>
    <div class="chamfer-sm mx-auto mb-4 flex size-12 items-center justify-center text-(--text-muted)" style="--chamfer-bg: var(--bg-elevated);">
        <x-ui.icon :name="$icon ?? 'inbox'" class="size-6" />
    </div>

    <h3 class="label-caps mb-1 text-(--text-primary)">{{ $title }}</h3>

    <p class="mx-auto max-w-sm text-xs text-(--text-muted)">
        {{ $description ?? 'Nenhum item encontrado para os filtros selecionados.' }}
    </p>

    @if ($action)
        <div class="mt-5">{{ $action }}</div>
    @endif
</div>
