@props([
    'placeholder' => 'Pesquisar...',
])

{{-- Cabeçalho das listas: "Mostrar N entradas", busca e, no slot, filtros e botões de ação. --}}
<div class="flex flex-col gap-2 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-3">
        <span style="color: var(--text-secondary);">Mostrar</span>
        <div class="w-24">
            <x-ui.select wire:model.live="perPage" :placeholder="null">
                @foreach ([10, 25, 50, 100] as $size)
                    <option value="{{ $size }}">{{ $size }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <span style="color: var(--text-secondary);">entradas</span>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="w-full sm:w-80">
            <x-ui.input wire:model.live.debounce.300ms="search" type="text" :placeholder="$placeholder"
                icon="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
        </div>

        {{ $slot }}
    </div>
</div>
