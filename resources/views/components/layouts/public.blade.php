{{--
    Layout das páginas públicas, abertas sem login (Termos de Uso, Política de Privacidade, Exclusão de conta).
    Mesmo tema do painel: papel claro / escuro pela classe "dark" no <html>, botão de tema no canto superior direito.
    <x-layouts.public title="Termos de Uso" :updated="config('legal.updated_at')">…seções…</x-layouts.public>

    title: título da página (h1 e <title>) · updated: data de "Última atualização" (opcional)
    O rodapé liga as três páginas legais entre si.
--}}
@props(['title', 'updated' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" flux-appearance="system">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $title }} | {{ config('app.name') }}</title>

    <script>
        (function () {
            const saved = localStorage.getItem('theme');
            const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body x-data class="min-h-screen bg-(--bg-base) text-(--text-primary) antialiased">
    <header class="hairline">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 p-4 sm:px-6">
            <x-ui.brand :href="url('/')" sub="" />
            <x-ui.theme-toggle />
        </div>
    </header>

    <main class="mx-auto max-w-3xl p-4 sm:p-6">
        <h1 class="font-display text-3xl uppercase tracking-[0.04em] text-(--text-primary)">{{ $title }}</h1>
        @if ($updated)
            <p class="label-caps mt-2 text-(--text-muted)">Última atualização: {{ $updated }}</p>
        @endif
        <div class="rule-fold my-6 max-w-48"></div>

        <x-ui.card>
            <div class="space-y-8 text-[14px] leading-relaxed text-(--text-secondary)
                [&_a]:text-(--accent-blue) [&_a]:underline [&_a]:underline-offset-2
                [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:space-y-1.5 [&_ol]:pl-5">
                {{ $slot }}
            </div>
        </x-ui.card>
    </main>

    <footer class="mx-auto max-w-3xl p-4 pb-10 sm:px-6">
        <nav class="flex flex-wrap gap-x-6 gap-y-2 text-[13px]" aria-label="Páginas legais">
            <a href="{{ route('terms.show') }}" class="text-(--text-secondary) hover:text-(--text-primary)">Termos de Uso</a>
            <a href="{{ route('policy.show') }}" class="text-(--text-secondary) hover:text-(--text-primary)">Política de Privacidade</a>
            <a href="{{ route('account-deletion.show') }}" class="text-(--text-secondary) hover:text-(--text-primary)">Exclusão de conta</a>
        </nav>
        <p class="label-caps mt-4 text-(--text-muted)">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
    </footer>

    @livewireScripts
</body>

</html>
