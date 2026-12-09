{{--
    Layout das telas de acesso (login, cadastro, recuperar senha, verificação, dois fatores): painel de marca à
    esquerda (só em telas largas; dobras de papel em ouro e azul) e o formulário num painel chanfrado à direita.
    Uso: <x-layouts.auth :title="'Entrar'"> …formulário… </x-layouts.auth>   ·   title: texto do <title>
    O tema claro/escuro segue o mesmo mecanismo do painel (botão no canto superior direito).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" flux-appearance="system">

<head>
    @include('partials.head')
</head>

<body x-data class="min-h-screen bg-(--bg-base) text-(--text-primary) antialiased">
    <div class="grid min-h-svh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">

        {{-- Painel de marca --}}
        <aside class="relative hidden overflow-hidden border-r border-(--border-color) bg-(--bg-panel) lg:block" aria-hidden="true">
            <svg class="absolute inset-0 size-full" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" fill="none">
                <polygon points="600,0 600,330 250,0" fill="var(--accent-gold)" fill-opacity=".16" />
                <polygon points="600,330 250,0 410,430" fill="var(--accent-gold)" fill-opacity=".34" />
                <polygon points="600,330 410,430 600,560" fill="var(--accent-gold)" fill-opacity=".1" />
                <polygon points="0,800 0,520 320,800" fill="var(--accent-blue)" fill-opacity=".1" />
                <polygon points="0,520 320,800 150,650" fill="var(--accent-blue)" fill-opacity=".2" />
                <g stroke="var(--border-strong)" stroke-width="1" vector-effect="non-scaling-stroke">
                    <line x1="250" y1="0" x2="600" y2="330" />
                    <line x1="250" y1="0" x2="410" y2="430" />
                    <line x1="410" y1="430" x2="600" y2="560" />
                    <line x1="0" y1="520" x2="320" y2="800" />
                    <line x1="150" y1="650" x2="320" y2="800" />
                </g>
            </svg>
            <div class="relative z-10 flex h-full flex-col justify-between p-10">
                <x-ui.brand :href="url('/')" size="lg" />
                <p class="label-caps text-(--text-muted)">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            </div>
        </aside>

        {{-- Formulário --}}
        <main class="relative flex flex-col items-center justify-center p-6 sm:p-10">
            <div class="absolute right-4 top-4"><x-ui.theme-toggle /></div>

            <div class="w-full max-w-sm">
                <div class="mb-8 flex justify-center lg:hidden"><x-ui.brand :href="url('/')" size="lg" /></div>

                <div class="chamfer w-full p-6 sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>

    @fluxScripts
    @livewireScripts
</body>

</html>
