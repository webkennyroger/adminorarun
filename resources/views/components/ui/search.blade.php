{{--
    Campo de busca das barras de filtro: lupa dentro do campo, foco no campo todo (anel azul) e sem a lista de
    sugestões do navegador.

    <x-ui.search wire:model.live.debounce.300ms="search" placeholder="Buscar por nome…" label="Buscar usuários" />

    label: rótulo acessível (aria-label), padrão "Buscar"
--}}
@props(['label' => 'Buscar'])

<label class="ui-search field-control flex min-w-0 flex-1 items-center gap-2.5 !py-0">
    <x-ui.icon name="magnifying-glass" class="size-4 shrink-0 text-(--text-muted)" />
    <input type="search" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-label="{{ $label }}"
        {{ $attributes->merge(['class' => 'h-[2.375rem] min-w-0 flex-1 bg-transparent text-[13px] text-(--text-primary)']) }} />
</label>
