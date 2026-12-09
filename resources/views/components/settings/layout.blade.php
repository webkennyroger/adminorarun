{{--
    Moldura das telas de configuração da conta (senha, aparência, duas etapas): um cartão com o título da seção.
    As abas Perfil/Senha/Aparência/Duas etapas vêm do x-admin.page-header (config/admin_tabs.php, conjunto "account").
    heading: título do cartão · subheading: aceito por compatibilidade, não é desenhado (painel enxuto)
--}}
@props(['heading' => null, 'subheading' => null])

<x-ui.card class="max-w-xl" :title="$heading">
    {{ $slot }}
</x-ui.card>
