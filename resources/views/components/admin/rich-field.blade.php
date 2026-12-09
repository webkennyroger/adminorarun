{{--
    Campo de texto informativo: o editor (negrito, listas, links…) no lugar do textarea. Use em tudo que é descrição ou
    texto explicativo; textarea só para dado técnico.

    <x-admin.rich-field label="Descrição" model="description" :value="$description" :error="$errors->first('description')" />

    label · model (propriedade Livewire que recebe o HTML) · value (HTML inicial) · height ('140px') · placeholder
    hint · error · version: em modal que serve a vários registros passe :version="$formVersion" (o editor recomeça a cada abertura)
--}}
@props(['label' => null, 'model', 'value' => '', 'version' => 0, 'height' => '140px', 'placeholder' => 'Escreva aqui…', 'hint' => null, 'error' => null])

<div class="space-y-1.5">
    @if ($label)
        <label class="label-caps block text-(--text-secondary)">{{ $label }}</label>
    @endif
    <div wire:key="rich-{{ $model }}-{{ $version }}" x-on:content-change="$wire.{{ $model }} = $event.detail">
        <x-editor.tiptap :name="$model" :value="$value" :placeholder="$placeholder" :height="$height" />
    </div>
    @if ($hint)
        <p class="text-xs text-(--text-muted)">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="text-xs text-(--c-danger-ink)">{{ $error }}</p>
    @endif
</div>
