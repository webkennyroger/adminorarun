{{--
    Trilha de navegação em caixa alta pequena (rótulo). O último item é a página atual.
    <x-ui.breadcrumbs :items="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Usuários']]" />

    items: lista de ['label' => texto, 'href' => url|null]
--}}
@props([
    'items' => [],
])

<nav {{ $attributes->merge(['class' => 'flex']) }} aria-label="Trilha de navegação">
    <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1">
        @foreach ($items as $index => $item)
            @php
                $isLast = $index === count($items) - 1;
                $href = $item['href'] ?? ($item['url'] ?? null);
                $label = $item['label'] ?? '';
            @endphp

            <li class="flex items-center">
                @if ($href && ! $isLast)
                    <a href="{{ $href }}" class="label-caps !text-[10px] text-(--text-muted) transition-colors hover:text-(--accent-blue)">{{ $label }}</a>
                @else
                    <span class="label-caps !text-[10px] text-(--text-primary)" @if ($isLast) aria-current="page" @endif>{{ $label }}</span>
                @endif
            </li>

            @unless ($isLast)
                <li class="flex items-center text-(--border-strong)" aria-hidden="true">/</li>
            @endunless
        @endforeach
    </ol>
</nav>
