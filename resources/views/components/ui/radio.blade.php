{{--
    Botão de rádio com rótulo (círculo de filete; marcado = ponto ouro). Use dentro de <x-ui.radio-group>.

    <x-ui.radio label="Diário" value="daily" wire:model="frequency" description="Todo dia" />

    label (ou o slot) · value · description · error · checked
--}}
@props([
    'label' => null,
    'description' => null,
    'value' => null,
    'error' => null,
    'checked' => false,
])

<div>
    <label class="inline-flex cursor-pointer select-none items-start gap-3">
        <span class="relative mt-0.5 inline-flex size-[1.0625rem] shrink-0">
            <input
                type="radio"
                @if (! is_null($value)) value="{{ $value }}" @endif
                @checked($checked)
                {{ $attributes->merge(['class' => 'peer sr-only']) }}
            />
            <span class="absolute inset-0 rounded-full border bg-(--bg-input) transition-colors duration-150 {{ $error ? 'border-(--c-danger)' : 'border-(--border-input)' }} peer-checked:border-(--accent-gold-edge) peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-(--focus-ring)" aria-hidden="true"></span>
            <span class="absolute inset-0 m-auto size-2 scale-50 rounded-full bg-(--accent-gold) opacity-0 transition-all duration-150 peer-checked:scale-100 peer-checked:opacity-100" aria-hidden="true"></span>
        </span>

        @if ($label || $slot->isNotEmpty())
            <span class="text-[13px] leading-5">
                <span class="block font-medium text-(--text-primary)">{{ $label ?? $slot }}</span>
                @if ($description)
                    <span class="mt-0.5 block text-xs text-(--text-muted)">{{ $description }}</span>
                @endif
            </span>
        @endif
    </label>

    @if ($error)
        <p class="ml-[1.9375rem] mt-1.5 text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @endif
</div>
