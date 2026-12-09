{{--
    Envio de imagem (Livewire WithFileUploads): arrastar e soltar ou clicar, barra de progresso, prévia e botão de
    remover. O componente Livewire precisa de:
        use WithFileUploads;  public $photo = null;  public ?string $currentPhoto = null;  public bool $removePhoto = false;
        (ao salvar: $photo grava o arquivo novo; $removePhoto apaga o atual)

    <x-ui.file-upload label="Capa" model="photo" :file="$photo" :current="$currentPhoto" :removed="$removePhoto" :error="$errors->first('photo')" />

    model (wire:model do arquivo) · removeModel (flag de remoção, padrão removePhoto) · file (o upload temporário)
    current (URL da imagem atual) · removed (flag lida do componente) · accept · label · hint
    layout: row (prévia pequena ao lado do texto, padrão) | stack (prévia grande em cima, colunas laterais)
    text / icon: texto e ícone do estado vazio (para arquivos que não são imagem) · error
--}}
@props([
    'model' => 'photo',
    'removeModel' => 'removePhoto',
    'file' => null,
    'current' => null,
    'removed' => false,
    'accept' => 'image/png,image/jpeg,image/webp',
    'label' => null,
    'hint' => 'JPG, PNG ou WebP, até 3 MB.',
    'layout' => 'row',
    'text' => 'Arraste a imagem aqui ou clique para escolher',
    'icon' => 'cloud-arrow-up',
    'error' => null,
])

@php
    $fileName = $file && method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : null;
    $preview = $file && method_exists($file, 'isPreviewable') && $file->isPreviewable()
        ? $file->temporaryUrl()
        : (($current && ! $removed) ? $current : null);
@endphp

<div class="space-y-1.5" x-data="{
        over: false,
        pick(files) {
            if (! files.length) return;
            $refs.input.files = files;
            $refs.input.dispatchEvent(new Event('change', { bubbles: true }));
        },
    }">
    @if ($label)
        <p class="label-caps text-(--text-secondary)">{{ $label }}</p>
    @endif

    <div class="cursor-pointer border border-dashed p-4 transition-colors {{ $error ? 'border-(--c-danger)' : 'border-(--border-input)' }}"
        :class="over ? 'bg-(--accent-blue-soft) !border-(--accent-blue)' : 'bg-(--bg-input)'"
        role="button" tabindex="0" aria-label="{{ $label ?? 'Enviar imagem' }}: arraste um arquivo ou clique para escolher"
        @click="$refs.input.click()"
        @keydown.enter.prevent="$refs.input.click()"
        @keydown.space.prevent="$refs.input.click()"
        @dragover.prevent="over = true"
        @dragleave.prevent="over = false"
        @drop.prevent="over = false; pick($event.dataTransfer.files)">
        <input type="file" x-ref="input" wire:model="{{ $model }}" accept="{{ $accept }}" class="sr-only" tabindex="-1" @click.stop>

        @if ($fileName && ! $preview)
            <div class="flex items-center gap-3">
                <span class="chamfer-sm flex size-11 shrink-0 items-center justify-center text-(--accent-blue)" style="--chamfer-bg: var(--bg-elevated);"><x-ui.icon name="document-text" class="size-5" /></span>
                <p class="min-w-0 flex-1 truncate text-[13px] font-semibold text-(--text-primary)">{{ $fileName }}</p>
                <button type="button" class="label-caps inline-flex shrink-0 items-center gap-1.5 text-(--c-danger-ink) hover:underline"
                    @click.stop="$wire.set('{{ $model }}', null)">
                    <x-ui.icon name="x-mark" class="size-3.5" /> Remover
                </button>
            </div>
        @elseif ($preview)
            <div class="{{ $layout === 'stack' ? 'space-y-3' : 'flex items-center gap-4' }}">
                <img src="{{ $preview }}" alt="Pré-visualização" class="{{ $layout === 'stack' ? 'aspect-[4/3] w-full' : 'size-24 shrink-0' }} border border-(--border-color) object-cover">
                <div class="min-w-0 space-y-2">
                    <p class="text-xs text-(--text-secondary)">Arraste outra imagem aqui ou clique para trocar.</p>
                    <button type="button" class="label-caps inline-flex items-center gap-1.5 text-(--c-danger-ink) hover:underline"
                        @click.stop="$wire.set('{{ $model }}', null); $wire.set('{{ $removeModel }}', true)">
                        <x-ui.icon name="trash" class="size-3.5" /> Remover imagem
                    </button>
                </div>
            </div>
        @else
            <div class="flex flex-col items-center gap-1.5 {{ $layout === 'stack' ? 'py-14' : 'py-3' }} text-center">
                <span class="chamfer-sm flex size-12 items-center justify-center text-(--text-muted)" style="--chamfer-bg: var(--bg-elevated);"><x-ui.icon :name="$icon" class="size-6" /></span>
                <p class="text-[13px] font-semibold text-(--text-primary)">{{ $text }}</p>
                @if ($hint)
                    <p class="text-xs text-(--text-muted)">{{ $hint }}</p>
                @endif
            </div>
        @endif

        <div @click.stop><x-ui.upload-progress :target="$model" class="mt-3" /></div>
    </div>

    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @endif
</div>
