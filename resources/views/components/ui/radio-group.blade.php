{{--
    Agrupador (fieldset) de várias <x-ui.radio>, com legenda, apoio e erro comuns.

    <x-ui.radio-group label="Frequência" variant="horizontal"> <x-ui.radio .../> <x-ui.radio .../> </x-ui.radio-group>

    label · description · error · variant: default (coluna) | horizontal (em linha)
--}}
@props([
    'label' => null,
    'description' => null,
    'error' => null,
    'variant' => 'default',
])

@php
    $layout = $variant === 'horizontal'
        ? 'flex flex-wrap items-start gap-x-6 gap-y-3'
        : 'flex flex-col gap-3';
@endphp

<fieldset {{ $attributes->merge(['class' => 'm-0 space-y-2 border-0 p-0']) }}>
    @if ($label)
        <legend class="label-caps mb-1 p-0 text-(--text-secondary)">{{ $label }}</legend>
    @endif

    @if ($description)
        <p class="-mt-1 mb-2 text-xs text-(--text-muted)">{{ $description }}</p>
    @endif

    <div class="{{ $layout }}">
        {{ $slot }}
    </div>

    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @endif
</fieldset>
