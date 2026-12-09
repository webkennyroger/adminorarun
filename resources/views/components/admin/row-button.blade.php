{{--
    Botão quadrado de ação de linha de tabela (editar, excluir, ativar…), com dica ao passar o mouse. Filete fino;
    a cor do tom aparece ao passar o mouse e no foco. Vira link com "href".

    <x-admin.row-button icon="pencil-square" tip="Editar" wire:click="edit(1)" />
    <x-admin.row-button icon="trash" tip="Excluir" tone="red" @click="confirmAction('Excluir?', () => $wire.delete(1))" />

    icon: nome de x-ui.icon · tip: texto da dica e aria-label · tone: blue (padrão) | amber | red | slate · href
--}}
@props(['icon', 'tip' => '', 'tone' => 'blue', 'href' => null])

@php
    $tones = [
        'blue' => 'text-(--accent-blue) hover:border-(--accent-blue) hover:bg-(--accent-blue-soft)',
        'amber' => 'text-(--c-warning-ink) hover:border-(--c-warning) hover:bg-(--c-warning-soft)',
        'red' => 'text-(--c-danger-ink) hover:border-(--c-danger) hover:bg-(--c-danger-soft)',
        'slate' => 'text-(--text-secondary) hover:border-(--border-strong) hover:bg-(--bg-elevated)',
    ];
    $tag = $href ? 'a' : 'button';
@endphp

<x-ui.tooltip :text="$tip">
    <{{ $tag }} @if ($href) href="{{ $href }}" @else type="button" @endif
        {{ $attributes->merge(['class' => 'inline-flex size-8 items-center justify-center border border-(--border-color) bg-transparent transition-colors '.($tones[$tone] ?? $tones['blue'])]) }}
        aria-label="{{ $tip }}">
        <x-ui.icon :name="$icon" class="size-4" />
    </{{ $tag }}>
</x-ui.tooltip>
