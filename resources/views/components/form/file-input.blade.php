@props(['label' => null, 'id' => null])

<div>
    @if($label)
        <label @if($id) for="{{ $id }}" @endif class="label-caps mb-1.5 block text-(--text-secondary)">
            {{ $label }}
        </label>
    @endif
    <input type="file" @if($id) id="{{ $id }}" @endif
        {{ $attributes->merge(['class' => 'field-control cursor-pointer !p-0 text-xs text-(--text-secondary) file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-(--border-color) file:bg-(--bg-elevated) file:px-3 file:py-2.5 file:text-xs file:font-semibold file:text-(--text-primary) hover:file:bg-(--bg-hover)']) }} />
</div>
