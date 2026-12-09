{{--
    Miniatura de imagem nas listas, quadrada com canto chanfrado. Sem imagem, mostra um ícone no lugar.

    <x-admin.thumb :url="$challenge->image_url" icon="trophy" size="size-12" />

    url · icon (nome de x-ui.icon, padrão photo) · size: classe de tamanho (size-12)
    gradient: cor/gradiente CSS opcional atrás da imagem, para cartões que têm cor (ex.: categorias)
    rounded: aceito por compatibilidade e ignorado (a forma é sempre chanfrada)
--}}
@props(['url' => null, 'icon' => 'photo', 'gradient' => null, 'size' => 'size-12', 'rounded' => null])

<span {{ $attributes->merge(['class' => 'chamfer-sm relative flex shrink-0 items-center justify-center '.$size]) }} style="--chamfer-bg: var(--bg-elevated);">
    <span class="chamfer-clip absolute inset-0 flex items-center justify-center overflow-hidden text-(--text-muted)" @if ($gradient) style="background: {{ $gradient }}; color: #fff;" @endif>
        @if ($url)
            <img src="{{ $url }}" alt="" class="absolute inset-0 size-full object-cover" loading="lazy">
        @else
            <x-ui.icon :name="$icon" class="size-1/2" />
        @endif
    </span>
</span>
