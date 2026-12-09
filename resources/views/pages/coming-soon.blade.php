<x-layouts.app>
    <x-admin.page-header title="Em breve"
        :breadcrumbs="[['label' => 'Painel', 'href' => route('dashboard')], ['label' => 'Em breve']]" />

    <x-ui.card>
        <x-ui.empty-state title="Em breve" icon="clock" description="Este recurso está em desenvolvimento.">
            <x-slot:action>
                <x-ui.button :href="route('dashboard')" icon="arrow-left">Voltar ao painel</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    </x-ui.card>
</x-layouts.app>
