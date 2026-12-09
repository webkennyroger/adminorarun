{{--
    Aviso em linha, com ícone e fundo suave, filete de 1px na cor do estado (sem barra lateral).

    <x-ui.alert variant="success" dismissible>Salvo com sucesso.</x-ui.alert>
    <x-ui.alert variant="danger" title="Não foi possível salvar">Verifique os campos.</x-ui.alert>

    variant: info (padrão) | success | warning | danger
    title: linha em destaque · dismissible: botão de fechar
    icon: nome de x-ui.icon, ou SVG <path> livre (legado)
--}}
@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
    'icon' => null,
])

@php
    $variants = [
        'info' => 'bg-(--accent-blue-soft) border-[color-mix(in_srgb,var(--accent-blue)_45%,transparent)] text-(--accent-blue)',
        'success' => 'bg-(--c-success-soft) border-[color-mix(in_srgb,var(--c-success)_45%,transparent)] text-(--c-success-ink)',
        'warning' => 'bg-(--c-warning-soft) border-[color-mix(in_srgb,var(--c-warning)_50%,transparent)] text-(--c-warning-ink)',
        'danger' => 'bg-(--c-danger-soft) border-[color-mix(in_srgb,var(--c-danger)_50%,transparent)] text-(--c-danger-ink)',
    ];
    $icons = [
        'info' => 'information-circle',
        'success' => 'check-circle',
        'warning' => 'exclamation-triangle',
        'danger' => 'x-circle',
    ];
    $rawSvg = $icon && str_contains($icon, '<');
    $iconName = ($icon && ! $rawSvg) ? $icon : ($icons[$variant] ?? $icons['info']);
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition.opacity.duration.200ms
    role="alert"
    {{ $attributes->merge(['class' => 'flex items-start gap-3 border p-3.5 '.($variants[$variant] ?? $variants['info'])]) }}
>
    @if ($rawSvg)
        <svg class="size-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg>
    @else
        <x-ui.icon :name="$iconName" class="size-5 shrink-0" />
    @endif
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="label-caps">{{ $title }}</p>
        @endif
        <div class="text-[13px] leading-relaxed text-(--text-primary) {{ $title ? 'mt-1' : '' }}">
            {{ $slot }}
        </div>
    </div>
    @if ($dismissible)
        <button type="button" @click="show = false" class="shrink-0 p-1 text-(--text-secondary) hover:text-(--text-primary)" aria-label="Fechar aviso">
            <x-ui.icon name="x-mark" class="size-4" />
        </button>
    @endif
</div>
