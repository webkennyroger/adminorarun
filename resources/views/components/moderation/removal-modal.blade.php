@props([
    'title' => 'Confirmar remoção',
    'description' => 'Esta ação não pode ser desfeita.',
    'confirm' => 'Remover',
])

<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 dark:bg-black/70" wire:click="cancelRemoval">
    <div class="w-full max-w-md p-6 mx-4 rounded-2xl"
        style="background-color: var(--bg-surface); border: 1px solid var(--border-color);" wire:click.stop>
        <div class="flex items-center gap-4 mb-4">
            <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 rounded-full bg-red-500/10">
                <x-ui.icon name="exclamation-triangle" class="w-6 h-6 text-red-500" />
            </div>
            <div class="flex-1">
                <h3 class="text-lg font-semibold" style="color: var(--text-primary);">{{ $title }}</h3>
                <p class="mt-1 text-sm" style="color: var(--text-secondary);">{{ $description }}</p>
            </div>
        </div>

        <x-ui.textarea wire:model="removalReason" rows="3" label="Motivo (obrigatório)"
            placeholder="Explique por que o conteúdo está sendo removido"
            :error="$errors->first('removalReason')" />

        <div class="flex justify-end gap-3 pt-5">
            <button type="button" wire:click="cancelRemoval"
                class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all duration-200 hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:ring-offset-2"
                style="background-color: var(--bg-elevated); color: var(--text-primary); border: 1px solid var(--border-color);">
                Cancelar
            </button>
            <button type="button" wire:click="confirmRemoval" wire:loading.attr="disabled" wire:target="confirmRemoval"
                class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition-all duration-200 hover:opacity-80 focus:outline-none focus:ring-2 focus:ring-red-500/50 focus:ring-offset-2"
                style="background-color: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);">
                {{ $confirm }}
            </button>
        </div>
    </div>
</div>
