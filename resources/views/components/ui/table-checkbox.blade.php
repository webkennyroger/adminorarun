{{--
    Caixa de seleção das linhas e do cabeçalho de x-ui.data-table, controlada por fora.
    Linhas:     <x-ui.table-checkbox wire:model.live="selected" value="{{ $item->id }}" aria-label="Selecionar" />
    Cabeçalho:  <x-ui.table-checkbox header :checked="$allSelected" wire:click="toggleSelectAllOnPage" aria-label="Selecionar todos" />

    header: no cabeçalho o "checked" só vale na primeira renderização do HTML; o x-effect força a propriedade
    a cada re-render, para o marcador não ficar preso depois de limpar a seleção no servidor.
--}}
@props(['header' => false, 'checked' => false])

<input
    type="checkbox"
    @checked($checked)
    @if ($header)
        x-data
        x-effect="$el.checked = @js($checked)"
    @endif
    {{ $attributes->merge(['class' => 'check-box']) }}
>
