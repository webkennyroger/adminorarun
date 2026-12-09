{{--
    Página de erro padrão (403, 404, 419, 429, 500, 503): código grande em Chakra Petch, título, frase curta e
    botão de voltar. <x-layouts.error-page code="404" title="Página não encontrada" message="…" />
    code · title (também vai no <title>) · message · action (texto do botão, padrão "Voltar ao início") · href (padrão /)
--}}
@props(['code', 'title', 'message' => null, 'action' => 'Voltar ao início', 'href' => '/'])

<x-layouts.fullscreen-layout :title="$title">
    <main class="grid min-h-screen place-items-center p-6">
        <div class="chamfer w-full max-w-md p-8 text-center sm:p-10">
            <p class="font-display text-[5.5rem] leading-none tnum text-(--accent-blue)">{{ $code }}</p>
            <h1 class="font-display mt-4 text-2xl text-(--text-primary)">{{ $title }}</h1>
            @if ($message)
                <p class="mt-3 text-sm text-(--text-secondary)">{{ $message }}</p>
            @endif
            <div class="rule-fold mx-auto my-6 max-w-48"></div>
            <x-ui.button :href="$href" icon="arrow-left">{{ $action }}</x-ui.button>
        </div>
    </main>
</x-layouts.fullscreen-layout>
