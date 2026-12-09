{{--
    Página inteira sem menu (erros, avisos). Mesmo tema do painel: papel claro / escuro pela classe "dark" no <html>.
    <x-layouts.fullscreen-layout :title="'Erro'">…</x-layouts.fullscreen-layout>   ·   title: texto do <title>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Painel' }} | {{ config('app.name') }}</title>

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
    {{ $slot }}

    @stack('scripts')
</body>

</html>
