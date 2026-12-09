{{--
    Interruptor liga/desliga (checkbox nativo escondido + trilho quadrado). Ligado = ouro. Agrupe interruptores
    dentro de um cartão (x-ui.card ou <div class="chamfer p-4">), um por linha.

    <x-ui.switch label="Ativo" description="Aparece no app" wire:model="active" />

    label (ou o slot) · description (apoio curto) · checked · align: right (padrão, trilho à direita) | left
--}}
@props([
    'label' => null,
    'description' => null,
    'checked' => false,
    'align' => 'right',
])

@php
    $switchOrder = $align === 'left' ? 'order-first' : 'order-last';
@endphp

<label class="inline-flex w-full cursor-pointer select-none items-center justify-between gap-4">
    @if ($label || $description || $slot->isNotEmpty())
        <span class="text-[13px] leading-5">
            @if ($label || $slot->isNotEmpty())
                <span class="block font-medium text-(--text-primary)">{{ $label ?? $slot }}</span>
            @endif
            @if ($description)
                <span class="mt-0.5 block text-xs text-(--text-muted)">{{ $description }}</span>
            @endif
        </span>
    @endif

    <span class="relative inline-flex h-[22px] w-10 shrink-0 items-center {{ $switchOrder }}">
        <input type="checkbox" @checked($checked) {{ $attributes->merge(['class' => 'peer sr-only']) }} />

        <span class="absolute inset-0 border border-(--border-input) bg-(--bg-input) transition-colors duration-150 peer-checked:border-(--accent-gold-edge) peer-checked:bg-(--accent-gold) peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-(--focus-ring) peer-disabled:opacity-50" aria-hidden="true"></span>

        <span class="absolute left-[3px] top-[3px] size-4 bg-(--text-muted) transition-transform duration-150 peer-checked:translate-x-[18px] peer-checked:bg-(--text-on-gold) peer-disabled:opacity-50" aria-hidden="true"></span>
    </span>
</label>
