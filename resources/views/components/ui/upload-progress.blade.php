{{--
    Barra de progresso de envio de arquivo, para qualquer upload via Livewire (WithFileUploads). "target" é o nome
    exato da propriedade wire:model (ex.: "photo", "files", "customFields.0.file"). Já vem dentro de x-ui.file-upload;
    use à parte só com input de arquivo nativo.
    <x-ui.upload-progress target="photo" />
--}}
@props(['target'])

<div
    x-data="{ active: false, progress: 0 }"
    x-on:livewire-upload-start.window="if ($event.detail.property === @js($target)) { active = true; progress = 0; }"
    x-on:livewire-upload-progress.window="if (active) { progress = $event.detail.progress; }"
    x-on:livewire-upload-finish.window="if ($event.detail.property === @js($target)) { active = false; }"
    x-on:livewire-upload-cancel.window="if ($event.detail.property === @js($target)) { active = false; }"
    x-on:livewire-upload-error.window="if ($event.detail.property === @js($target)) { active = false; }"
    x-show="active"
    x-cloak
    {{ $attributes->merge(['class' => 'space-y-1']) }}
>
    <div class="flex items-center justify-between text-xs text-(--text-muted)">
        <span class="label-caps !text-[10px]">Enviando</span>
        <span class="num" x-text="progress + '%'"></span>
    </div>
    <div class="h-1.5 w-full overflow-hidden border border-(--border-color) bg-(--bg-elevated)">
        <div class="h-full transition-[width] duration-200" :style="`width: ${progress}%; background-color: var(--accent-blue);`"></div>
    </div>
</div>
