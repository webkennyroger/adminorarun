{{--
    Etiqueta de categoria: quadradinho com a cor da categoria e o nome em caixa alta.
    <x-category-badge :color="$category->color">{{ $category->name }}</x-category-badge>
    color: red, orange, amber, yellow, lime, green, emerald, teal, cyan, sky, blue, indigo, violet, purple, fuchsia, pink, rose (outro valor = zinc)
--}}
@props(['color' => 'zinc'])

@php
$swatch = match ($color) {
    'red' => 'bg-red-500',
    'orange' => 'bg-orange-500',
    'amber' => 'bg-amber-500',
    'yellow' => 'bg-yellow-500',
    'lime' => 'bg-lime-500',
    'green' => 'bg-green-500',
    'emerald' => 'bg-emerald-500',
    'teal' => 'bg-teal-500',
    'cyan' => 'bg-cyan-500',
    'sky' => 'bg-sky-500',
    'blue' => 'bg-blue-500',
    'indigo' => 'bg-indigo-500',
    'violet' => 'bg-violet-500',
    'purple' => 'bg-purple-500',
    'fuchsia' => 'bg-fuchsia-500',
    'pink' => 'bg-pink-500',
    'rose' => 'bg-rose-500',
    default => 'bg-zinc-500',
};
@endphp

<span {{ $attributes->class([
    'label-caps inline-flex items-center gap-2 whitespace-nowrap border border-(--border-color) bg-(--bg-elevated) px-2.5 py-1 !text-[10px] text-(--text-primary)',
]) }}>
    <span class="size-2.5 shrink-0 {{ $swatch }}" aria-hidden="true"></span>
    {{ $slot }}
</span>
