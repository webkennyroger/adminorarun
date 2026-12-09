<x-layouts.app>
    <x-admin.page-header title="Perguntas frequentes"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Perguntas frequentes']]" />

    <x-ui.card class="max-w-3xl" :padding="false">
        <div class="px-5">
            <x-ui.accordion>
                <x-ui.accordion-item heading="O que é este aplicativo?" :expanded="true">
                    Este é o painel administrativo do Ora Run, construído com Laravel e Livewire.
                </x-ui.accordion-item>
                <x-ui.accordion-item heading="Como falo com o suporte?">
                    Pelo chat do painel ou abrindo um ticket em Suporte.
                </x-ui.accordion-item>
            </x-ui.accordion>
        </div>
    </x-ui.card>
</x-layouts.app>
