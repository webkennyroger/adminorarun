{{--
    Layout único das telas do painel: menu lateral numerado, cabeçalho fixo e conteúdo.
    Uso nas telas Livewire (#[Layout('components.layouts.app')]) ou direto: <x-layouts.app :title="'Usuários'">…</x-layouts.app>
    Contrato: $slot (conteúdo), $title (opcional, vai no <title>), @stack('styles') e @stack('scripts') ficam no <head>/final da página.
    Inclui: link "Pular para o conteúdo", <x-ui.confirm-modal /> (confirmAction), <x-toast.container />, @fluxScripts e @livewireScripts.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" flux-appearance="system">

<head>
    @include('partials.head')
</head>

<body x-data class="min-h-screen bg-(--bg-base) text-(--text-primary) antialiased">
    <a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:bg-(--accent-gold) focus:px-4 focus:py-2 focus:text-(--text-on-gold)">
        Pular para o conteúdo
    </a>

    <x-layouts.admin-sidebar />

    <div class="min-h-screen transition-[padding] duration-200 ease-out xl:pl-[272px]"
        :class="{ 'xl:!pl-[84px]': ! $store.sidebar.isExpanded }">
        <x-layouts.admin-header />

        <main id="conteudo" class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6">
            {{ $slot }}
        </main>
    </div>

    <x-ui.confirm-modal />
    <x-toast.container />

    @if (session('message'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                window.showToast('success', @js(session('message')));
            });
        </script>
    @endif

    @fluxScripts
    @livewireScripts

    <!-- Quill JS -->
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>

    @stack('scripts')
</body>

</html>
