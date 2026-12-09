@props([
    'title',
    'close' => 'closeModal',
    'maxWidth' => 'max-w-2xl',
])

{{-- Janela de diálogo controlada pelo Livewire: renderize dentro de um @if. $close é a ação que a fecha. --}}
<div class="fixed inset-0 z-50 flex items-center justify-center backdrop-blur-sm" style="background-color: rgba(0, 0, 0, 0.5);"
    wire:click="{{ $close }}" wire:keydown.escape.window="{{ $close }}">
    <div class="w-full {{ $maxWidth }} mx-4 max-h-[90vh] overflow-y-auto rounded-2xl shadow-2xl p-6"
        style="background-color: var(--bg-surface); border: 1px solid var(--border-color);" wire:click.stop role="dialog" aria-modal="true">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold" style="color: var(--text-primary);">{{ $title }}</h3>
            <button type="button" wire:click="{{ $close }}" class="p-1 rounded-lg transition-colors" style="color: var(--text-secondary);" aria-label="Fechar">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
