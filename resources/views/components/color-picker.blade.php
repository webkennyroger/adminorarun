{{--
    Amostra de cor de categoria (quadrado). Fica dentro de um <label> com um <input type="radio" class="peer sr-only">
    antes dela: a escolhida ganha contorno azul e o foco por teclado também aparece.

    <label class="relative cursor-pointer">
        <input type="radio" wire:model.live="color" value="red" class="peer sr-only">
        <x-color-picker :color="$color" colorCode="red" />
    </label>

    color: valor atual · colorCode: cor desta amostra (red, orange, amber, yellow, lime, green, emerald, teal, cyan, sky, blue, indigo, violet, purple, fuchsia, pink, rose; outro valor = zinc)
--}}
@props(['color', 'colorCode'])

@php
    $bgColorClass = match ($colorCode) {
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

<div
    @class([
        'flex size-9 items-center justify-center border transition-[outline-color,transform] duration-150',
        'outline-2 outline-offset-2 outline-transparent peer-focus-visible:outline-(--focus-ring)',
        $bgColorClass,
        'border-(--text-primary) outline-(--accent-blue)' => $color === $colorCode,
        'border-transparent hover:scale-110' => $color !== $colorCode,
    ])
>
    @if ($color === $colorCode)
        <x-ui.icon name="check" class="size-4 text-white drop-shadow-[0_0_2px_rgba(0,0,0,0.6)]" />
    @endif
</div>
