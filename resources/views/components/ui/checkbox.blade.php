{{--
    Caixa de seleção com rótulo (quadrada; marcada = ouro). Controlada por fora (wire:model / wire:click).
    Em linhas de tabela use x-ui.table-checkbox.

    <x-ui.checkbox label="Lembrar de mim" wire:model="remember" description="Neste aparelho" :error="$errors->first('remember')" />

    label (ou o slot) · description / hint (apoio curto) · error · checked
--}}
@props([
    'label' => null,
    'description' => null,
    'hint' => null,
    'error' => null,
    'checked' => false,
])

@php
    $help = $description ?? $hint;
@endphp

<div>
    <label class="inline-flex cursor-pointer select-none items-start gap-3">
        <input type="checkbox" @checked($checked) {{ $attributes->merge(['class' => 'check-box mt-0.5 '.($error ? '!border-(--c-danger)' : '')]) }} />

        @if ($label || $slot->isNotEmpty())
            <span class="text-[13px] leading-5">
                <span class="block font-medium text-(--text-primary)">{{ $label ?? $slot }}</span>
                @if ($help)
                    <span class="mt-0.5 block text-xs text-(--text-muted)">{{ $help }}</span>
                @endif
            </span>
        @endif
    </label>

    @if ($error)
        <p class="ml-[1.9375rem] mt-1.5 text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @endif
</div>
