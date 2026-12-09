{{--
    Modal de confirmação genérico, incluído UMA vez no layout (x-layouts.app). Substitui o confirm() do navegador
    em ações destrutivas. Dispare com a função global (resources/js/components/confirm.js):

        @click="confirmAction('Apagar este desafio? Esta ação não pode ser desfeita.', () => $wire.delete({{ $id }}))"

    O texto vem do primeiro argumento; o segundo é o que roda ao confirmar. O wire:confirm do Livewire continua usando o confirm() do navegador: troque-o por confirmAction.
    Sem props.
--}}
<div
    x-data="{ open: false, message: '', callback: null }"
    x-on:request-confirm.window="open = true; message = $event.detail.message; callback = $event.detail.callback; $nextTick(() => $refs.confirmButton?.focus())"
    x-on:keydown.escape.window="open = false; callback = null;"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[70] overflow-y-auto"
    aria-modal="true"
    role="alertdialog"
    aria-label="Confirmação"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0"
        style="background-color: var(--bg-overlay);"
        @click="open = false; callback = null;"
    ></div>

    <div class="relative flex min-h-full items-center justify-center p-4" @click.self="open = false; callback = null;">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="chamfer-alt relative w-full max-w-sm p-6"
            style="--c: 12px; --chamfer-border: var(--border-strong); filter: drop-shadow(0 18px 24px rgba(21, 22, 26, 0.22));"
        >
            <div class="flex items-start gap-3">
                <span class="chamfer-sm flex size-9 shrink-0 items-center justify-center text-(--c-danger-ink)" style="--chamfer-bg: var(--c-danger-soft); --chamfer-border: color-mix(in srgb, var(--c-danger) 45%, transparent);">
                    <x-ui.icon name="exclamation-triangle" class="size-[18px]" />
                </span>
                <p class="pt-1.5 text-[13px] leading-relaxed text-(--text-primary)" x-text="message"></p>
            </div>

            <div class="mt-6 flex items-center justify-end gap-3">
                <x-ui.button type="button" variant="ghost" size="sm" @click="open = false; callback = null;">Cancelar</x-ui.button>
                <x-ui.button type="button" variant="danger" size="sm" x-ref="confirmButton" @click="open = false; const run = callback; callback = null; run && run();">Confirmar</x-ui.button>
            </div>
        </div>
    </div>
</div>
