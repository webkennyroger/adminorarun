{{--
    Campo de data: botão que abre um x-ui.calendar num menu suspenso e mostra a data escolhida (dd/mm/aaaa).
    <x-ui.date-picker label="Início" wire:model="starts_on" :error="$errors->first('starts_on')" />

    label · placeholder · error · hint · wire:model (valor aaaa-mm-dd)
    O calendário abre para baixo; se faltar espaço no contêiner rolável (ex.: campo no fim de um modal), abre para cima.
--}}
@props([
    'label' => null,
    'placeholder' => 'Selecione uma data...',
    'error' => null,
    'hint' => null,
])

@php
    $modelName = $attributes->wire('model')->value();
@endphp

<div
    x-data="{
        open: false,
        up: false,
        toggle() {
            if (! this.open) {
                const field = this.$refs.trigger.getBoundingClientRect();
                const box = this.$el.closest('.overflow-y-auto')?.getBoundingClientRect();
                const below = (box ? box.bottom : window.innerHeight) - field.bottom;
                const above = field.top - (box ? box.top : 0);
                this.up = below < 290 && above > below;
            }
            this.open = ! this.open;
        },
        selected: @if ($modelName) $wire.entangle('{{ $modelName }}') @else null @endif,
        get display() {
            if (! this.selected) return '';
            const [y, m, d] = this.selected.split('-');
            return `${d}/${m}/${y}`;
        },
    }"
    x-init="$watch('selected', () => { open = false })"
    @click.outside="open = false"
    @keydown.escape="open = false"
    class="relative space-y-1.5"
>
    @if ($label)
        <label class="label-caps block text-(--text-secondary)">{{ $label }}</label>
    @endif

    <div class="relative">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-(--text-muted)">
            <x-ui.icon name="calendar" class="size-4" />
        </div>

        <button
            type="button"
            x-ref="trigger"
            @click="toggle()"
            :aria-expanded="open"
            {{ $attributes->whereDoesntStartWith('wire:model')->merge(['class' => 'field-control pl-10 text-left '.($error ? 'is-invalid' : '')]) }}
        >
            <span x-text="display" x-show="selected" class="text-(--text-primary)"></span>
            <span x-show="! selected" class="text-(--text-muted)">{{ $placeholder }}</span>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.150ms
            class="absolute left-0 z-50"
            :class="up ? 'bottom-full mb-1.5 origin-bottom-left' : 'mt-1.5 origin-top-left'"
            style="box-shadow: var(--overlay-shadow);"
            @calendar-change="selected = $event.detail"
        >
            <x-ui.calendar x-model="selected" />
        </div>
    </div>

    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
</div>
