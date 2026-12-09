<?php

use Livewire\Volt\Component;

new class extends Component {
    //
}; ?>

<section class="w-full">
    <x-settings.layout :heading="__('Appearance')">
        {{-- Mesmo mecanismo do botão do cabeçalho: classe "dark" no <html> e preferência em localStorage "theme". --}}
        <div x-data="{
                theme: localStorage.getItem('theme') || 'system',
                set(value) {
                    this.theme = value;
                    localStorage.setItem('theme', value);
                    const dark = value === 'dark' || (value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                },
            }"
            class="grid grid-cols-1 gap-3 sm:grid-cols-3" role="radiogroup" aria-label="{{ __('Appearance') }}">
            @foreach (['light' => ['sun', __('Light')], 'dark' => ['moon', __('Dark')], 'system' => ['computer-desktop', __('System')]] as $value => [$icon, $label])
                <button type="button" role="radio" @click="set('{{ $value }}')" :aria-checked="theme === '{{ $value }}'"
                    class="chamfer flex items-center gap-3 px-4 py-3 text-left transition-colors hover:bg-(--bg-hover)"
                    :style="theme === '{{ $value }}' ? '--chamfer-border: var(--accent-gold-edge); --chamfer-bg: color-mix(in srgb, var(--accent-gold) 12%, var(--bg-panel));' : ''">
                    <x-ui.icon name="{{ $icon }}" class="size-5 shrink-0 text-(--accent-blue)" />
                    <span class="label-caps text-(--text-primary)">{{ $label }}</span>
                </button>
            @endforeach
        </div>
    </x-settings.layout>
</section>
