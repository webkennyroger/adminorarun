{{--
    Botão que alterna tema claro/escuro (classe "dark" no <html>, preferência em localStorage "theme").
    Sem preferência salva, segue o tema do sistema. Mostra o ícone do tema para o qual vai trocar.

    <x-ui.theme-toggle />   ·   label: texto acessível (padrão "Alternar tema")
--}}
@props([
    'label' => 'Alternar tema',
])

<button
    type="button"
    x-data="{ dark: document.documentElement.classList.contains('dark') }"
    x-init="
        const saved = localStorage.getItem('theme');
        dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.classList.toggle('dark', dark);
    "
    @click="
        dark = !dark;
        localStorage.setItem('theme', dark ? 'dark' : 'light');
        document.documentElement.classList.add('theme-transition');
        document.documentElement.classList.toggle('dark', dark);
        setTimeout(() => document.documentElement.classList.remove('theme-transition'), 250);
    "
    {{ $attributes->merge(['class' => 'inline-flex size-9 items-center justify-center text-(--text-secondary) transition-colors hover:bg-(--bg-hover) hover:text-(--text-primary)']) }}
    :aria-label="dark ? 'Mudar para o tema claro' : 'Mudar para o tema escuro'"
    title="{{ $label }}"
>
    <x-ui.icon name="sun" class="size-5" x-show="dark" x-cloak />
    <x-ui.icon name="moon" class="size-5" x-show="!dark" />
</button>
