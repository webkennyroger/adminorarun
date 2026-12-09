{{--
    Campo de texto padrão (rótulo + campo + ícone opcional + erro/dica). Canto reto, filete e foco azul de 2px.
    O estado de erro é só visual: quem valida é o Livewire, que passa a mensagem em "error".

    <x-ui.input label="Nome" wire:model="name" :error="$errors->first('name')" />
    <x-ui.input type="password" label="Senha" wire:model="password" />   (type password ganha o botão do olho)
    <x-ui.input label="E-mail" type="email" icon="envelope" hint="Usado no login" />

    label · error (mensagem) · hint (linha de apoio curta) · icon (nome de x-ui.icon; um "d" de path SVG ainda funciona)
    Demais atributos (type, name, wire:model, placeholder, required, maxlength, step…) vão para o <input>.
--}}
@props([
    'label' => null,
    'error' => null,
    'hint' => null,
    'icon' => null,
])

@php
    $isPassword = $attributes->get('type') === 'password';
    $id = $attributes->get('id') ?? 'in-'.substr(md5(($attributes->get('name') ?? '').($attributes->wire('model')->value() ?? '').$label), 0, 8);
    $iconIsName = $icon && preg_match('/^[a-z][a-z0-9-]*$/', $icon);
    $describedBy = $error ? $id.'-error' : ($hint ? $id.'-hint' : null);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="label-caps block text-(--text-secondary)">{{ $label }}</label>
    @endif

    <div class="relative" @if ($isPassword) x-data="{ show: false }" @endif>
        @if ($icon)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-(--text-muted)">
                @if ($iconIsName)
                    <x-ui.icon :name="$icon" class="size-4" />
                @else
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $icon }}"/></svg>
                @endif
            </div>
        @endif

        <input
            id="{{ $id }}"
            @if ($isPassword) x-bind:type="show ? 'text' : 'password'" @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'field-control '.($icon ? 'pl-10 ' : '').($isPassword ? 'pr-11 ' : '').($error ? 'is-invalid' : '')]) }}
        />

        @if ($isPassword)
            <button type="button" x-on:click="show = !show" x-bind:aria-label="show ? 'Ocultar senha' : 'Mostrar senha'" x-bind:aria-pressed="show"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-(--text-muted) transition-colors hover:text-(--text-primary)"
                title="Mostrar ou ocultar a senha" data-testid="toggle-password">
                <x-ui.icon name="eye" class="size-[18px]" x-show="!show" />
                <x-ui.icon name="eye-slash" class="size-[18px]" x-show="show" x-cloak />
            </button>
        @endif
    </div>

    @if ($error)
        <p id="{{ $id }}-error" class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
</div>
