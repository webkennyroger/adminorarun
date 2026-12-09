{{--
    Área de texto multilinha (rótulo + textarea + erro/dica), mesmo visual do x-ui.input. Use só para dado técnico
    ou texto curto; descrição longa usa x-admin.rich-field (editor).

    <x-ui.textarea label="Mensagem" wire:model="message" rows="4" :error="$errors->first('message')" />

    label · error · hint · rows (4)
--}}
@props([
    'label' => null,
    'error' => null,
    'hint' => null,
    'rows' => 4,
])

@php
    $id = $attributes->get('id') ?? 'txt-'.substr(md5(($attributes->get('name') ?? '').($attributes->wire('model')->value() ?? '').$label), 0, 8);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="label-caps block text-(--text-secondary)">{{ $label }}</label>
    @endif

    <textarea
        id="{{ $id }}"
        rows="{{ $rows }}"
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->merge(['class' => 'field-control '.($error ? 'is-invalid' : '')]) }}
    >{{ $slot }}</textarea>

    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
</div>
