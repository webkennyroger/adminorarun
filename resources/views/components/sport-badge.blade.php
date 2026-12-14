{{--
    Etiqueta de esporte/categoria dada só pelo nome (clubes, segmentos): a cor vem da categoria de mesmo nome.
    <x-sport-badge :name="$club->category" />
--}}
@props(['name'])

<x-category-badge :color="\App\Models\Category::colorFor($name)" {{ $attributes }}>{{ ucfirst((string) $name) }}</x-category-badge>
