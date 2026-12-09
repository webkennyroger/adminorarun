@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'value' => '#10b981',
    'swatches' => null,
])

@php
    $modelName = $attributes->wire('model')->value();
    $defaultSwatches = ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#06b6d4', '#3b82f6', '#8b5cf6', '#ec4899', '#64748b', '#111827'];
    $swatchList = $swatches ?? $defaultSwatches;
    $initial = $value ?: '#10b981';
@endphp

<div
    x-data="{
        hex: @if($modelName) $wire.entangle('{{ $modelName }}') @else '{{ $initial }}' @endif,
        normalize(val) {
            val = (val ?? '').trim();
            if (val && val[0] !== '#') val = '#' + val;
            return val;
        },
    }"
    class="space-y-1.5"
>
    @if($label)
        <label class="label-caps block text-(--text-secondary)">
            {{ $label }}
        </label>
    @endif

    <div class="flex items-center gap-2">
        <div
            class="relative shrink-0 w-11 h-11 overflow-hidden"
            style="border: 1px solid {{ $error ? 'var(--c-danger)' : 'var(--border-input)' }};"
        >
            <input
                type="color"
                x-model="hex"
                class="absolute -top-2 -left-2 w-[150%] h-[150%] cursor-pointer border-0 p-0 bg-transparent"
                tabindex="-1"
                aria-hidden="true"
            />
        </div>

        <input
            type="text"
            x-model="hex"
            @input="hex = normalize($event.target.value)"
            {{ $attributes->whereDoesntStartWith('wire:model')->merge([
                'class' => 'field-control flex-1 font-mono',
                'placeholder' => '#10b981',
                'maxlength' => 9,
            ]) }}
        />
    </div>

    @if(!empty($swatchList))
        <div class="flex flex-wrap items-center gap-1.5 pt-1">
            @foreach($swatchList as $swatch)
                <button
                    type="button"
                    @click="hex = '{{ $swatch }}'"
                    class="size-6 border-2 transition-transform duration-150 hover:scale-110"
                    :class="hex.toLowerCase() === '{{ strtolower($swatch) }}' ? 'border-(--accent-blue) scale-110' : 'border-(--border-color)'"
                    style="background-color: {{ $swatch }};"
                    aria-label="{{ $swatch }}"
                ></button>
            @endforeach
        </div>
    @endif

    @if($error)
        <p class="mt-1.5 text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @elseif($hint)
        <p class="mt-1.5 text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
</div>
