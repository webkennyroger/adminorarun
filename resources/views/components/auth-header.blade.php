{{-- Título e frase curta no topo dos formulários de acesso. <x-auth-header :title="__('Entrar')" :description="__('…')" /> --}}
@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1.5">
    <h1 class="font-display text-3xl leading-tight text-(--text-primary)">{{ $title }}</h1>
    <p class="text-[13px] text-(--text-secondary)">{{ $description }}</p>
</div>
