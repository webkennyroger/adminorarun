<?php

use Livewire\Volt\Component;

new class extends Component {
    //
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Appearance')" :subheading="__('Update the appearance settings for your account')">
        {{-- Mesmo mecanismo do botão do cabeçalho: classe "dark" no <html> e preferência em localStorage "theme". --}}
        <div x-data="{
                theme: localStorage.getItem('theme') || 'system',
                set(value) {
                    this.theme = value;
                    localStorage.setItem('theme', value);
                    const dark = value === 'dark' || (value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    document.documentElement.classList.toggle('dark', dark);
                },
            }" class="grid grid-cols-3 gap-3" role="radiogroup" aria-label="{{ __('Appearance') }}">
            @foreach (['light' => [__('Light'), 'sun'], 'dark' => [__('Dark'), 'moon'], 'system' => [__('System'), 'computer-desktop']] as $value => [$label, $icon])
                <button type="button" role="radio" @click="set('{{ $value }}')"
                    :aria-checked="(theme === '{{ $value }}').toString()"
                    class="chamfer-sm flex items-center justify-center gap-2 px-3 py-3 text-[13px] font-semibold text-(--text-primary) transition-colors hover:text-(--accent-blue)"
                    :style="theme === '{{ $value }}' ? '--chamfer-border: var(--accent-gold-edge); --chamfer-bg: color-mix(in srgb, var(--accent-gold) 16%, var(--bg-panel))' : ''">
                    <x-ui.icon name="{{ $icon }}" class="size-4" />{{ $label }}
                </button>
            @endforeach
        </div>
    </x-settings.layout>
</section>
