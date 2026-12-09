{{--
    Select nativo estilizado (rótulo + <select> + erro/dica). As opções vêm como <option> no slot.

    <x-ui.select label="Status" wire:model="status" placeholder="Todos">
        <option value="active">Ativo</option>
    </x-ui.select>

    label · error · hint · placeholder (primeira opção vazia; null/false remove) · options (legado, não usado)
--}}
@props([
    'label' => null,
    'error' => null,
    'hint' => null,
    'options' => [],
    'placeholder' => 'Selecione...',
])

@php
    $id = $attributes->get('id') ?? 'sel-'.substr(md5(($attributes->get('name') ?? '').($attributes->wire('model')->value() ?? '').$label), 0, 8);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="label-caps block text-(--text-secondary)">{{ $label }}</label>
    @endif

    <select
        id="{{ $id }}"
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'field-control '.($error ? 'is-invalid' : '')]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        {{ $slot }}
    </select>

    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
</div>
