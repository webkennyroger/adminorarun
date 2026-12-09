{{--
    Compatibilidade: cartão com título e descrição curta. Desenha x-ui.card; telas novas devem usar x-ui.card direto.
    title · desc
--}}
@props([
    'title',
    'desc' => '',
])

<x-ui.card :title="$title" {{ $attributes }}>
    @if ($desc)
        <p class="mb-4 text-xs text-(--text-muted)">{{ $desc }}</p>
    @endif
    <div class="space-y-6">
        {{ $slot }}
    </div>
</x-ui.card>
