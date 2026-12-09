{{--
    Envoltório de campo (rótulo + conteúdo + erro/dica) para controles que não são x-ui.input.
    <x-ui.field label="Cor" :error="$errors->first('color')" badge="opcional"> ...controle... </x-ui.field>

    label · for (id do controle) · badge (nota curta ao lado do rótulo) · error · hint
--}}
@props([
    'label' => null,
    'badge' => null,
    'for' => null,
    'error' => null,
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <div class="flex items-center justify-between gap-2">
            <label @if ($for) for="{{ $for }}" @endif class="label-caps block text-(--text-secondary)">{{ $label }}</label>
            @if ($badge)
                <span class="label-caps !text-[10px] text-(--text-muted)">{{ $badge }}</span>
            @endif
        </div>
    @endif

    {{ $slot }}

    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
</div>
