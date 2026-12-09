{{--
    Modal padrão do painel (sobreposição + painel chanfrado), para confirmações e formulários em pop-up.
    Fica escondido e abre/fecha por eventos de window: `$dispatch('open-modal', 'nome')` (Alpine/Livewire) abre;
    `$dispatch('close-modal', 'nome')` fecha. O "name" precisa casar com o evento. Fecha também com Esc e clique no fundo.

    Jeito padrão (cabeçalho com ícone, título e subtítulo; rodapé com Cancelar e o botão de enviar):
        <x-ui.modal name="challenge-form" maxWidth="2xl" icon="trophy" :title="$editingId ? 'Editar desafio' : 'Novo desafio'"
            subtitle="Opcional" form="challenge-form" submit="Salvar" target="save">
            <form wire:submit="save" id="challenge-form" class="space-y-8" novalidate>
                <x-admin.form-section title="Dados" icon="trophy"> ...campos... </x-admin.form-section>
            </form>
        </x-ui.modal>
    Casos fora do padrão usam os slots "header" e "footer".

    name: identificador do evento · maxWidth: sm | md (padrão) | lg | xl | 2xl | 3xl | 4xl | 6xl | full | valor CSS ('700px')
    title / subtitle / icon: cabeçalho padrão (icon = nome de x-ui.icon)
    form: id do <form> que o botão do rodapé envia · submit: texto do botão (Salvar) · cancel: texto (Cancelar)
    submitVariant: primary | danger · submitIcon: ícone do botão (check) · target: wire:target do botão (save)
    open: true abre já no primeiro render (ex.: reabrir após erro de validação)
--}}
@props([
    'name' => 'modal',
    'maxWidth' => 'md',
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'form' => null,
    'submit' => 'Salvar',
    'cancel' => 'Cancelar',
    'submitVariant' => 'primary',
    'submitIcon' => 'check',
    'target' => 'save',
    'open' => false,
])

@php
    $maxWidths = [
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        '3xl' => 'max-w-3xl',
        '4xl' => 'max-w-4xl',
        '6xl' => 'max-w-6xl',
        'full' => 'max-w-[95vw]',
    ];
    // Aceita uma chave conhecida ou um valor arbitrário ('700px', '40rem').
    $widthClass = $maxWidths[$maxWidth] ?? "max-w-[{$maxWidth}]";
    $titleId = 'modal-title-'.$name;
@endphp

<div
    x-data="{ open: @js($open) }"
    x-on:open-modal.window="(Array.isArray($event.detail) ? $event.detail[0] : $event.detail) === '{{ $name }}' && (open = true)"
    x-on:close-modal.window="(Array.isArray($event.detail) ? $event.detail[0] : $event.detail) === '{{ $name }}' && (open = false)"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[60] overflow-y-auto"
    aria-modal="true"
    role="dialog"
    @if ($title) aria-labelledby="{{ $titleId }}" @endif
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0"
        style="background-color: var(--bg-overlay);"
        @click="open = false"
    ></div>

    <div class="relative flex min-h-full items-center justify-center p-4" @click.self="open = false">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="chamfer-alt relative flex max-h-[90vh] w-full flex-col {{ $widthClass }}"
            style="--c: 12px; --chamfer-bg: var(--bg-panel); --chamfer-border: var(--border-strong); filter: drop-shadow(0 18px 24px rgba(21, 22, 26, 0.22));"
        >
            @if ($title || isset($header))
                <div class="flex shrink-0 items-center justify-between gap-4 px-6 py-4 hairline">
                    @if ($title)
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($icon)
                                <span class="chamfer-sm flex size-9 shrink-0 items-center justify-center text-(--accent-blue)" style="--chamfer-bg: var(--accent-blue-soft); --chamfer-border: color-mix(in srgb, var(--accent-blue) 40%, transparent);">
                                    <x-ui.icon :name="$icon" class="size-[18px]" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                <h2 id="{{ $titleId }}" class="font-display truncate text-lg uppercase leading-tight">{!! $title !!}</h2>
                                @if ($subtitle)
                                    <p class="label-caps mt-0.5 truncate !text-[10px] text-(--text-muted)">{!! $subtitle !!}</p>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="min-w-0">{{ $header }}</div>
                    @endif
                    <button type="button" @click="open = false" class="shrink-0 p-1.5 text-(--text-secondary) transition-colors hover:text-(--text-primary)" aria-label="Fechar">
                        <x-ui.icon name="x-mark" class="size-5" />
                    </button>
                </div>
            @endif

            <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                {{ $slot }}
            </div>

            @if (isset($footer))
                <div class="flex shrink-0 items-center justify-end gap-3 px-6 py-4 hairline-t">
                    {{ $footer }}
                </div>
            @elseif ($form)
                <div class="flex shrink-0 items-center justify-end gap-3 px-6 py-4 hairline-t">
                    <x-ui.button variant="ghost" type="button" @click="open = false">{{ $cancel }}</x-ui.button>
                    <x-ui.button type="submit" :form="$form" :variant="$submitVariant" :icon="$submitIcon" wire:loading.attr="disabled" wire:target="{{ $target }}">{{ $submit }}</x-ui.button>
                </div>
            @endif
        </div>
    </div>
</div>
