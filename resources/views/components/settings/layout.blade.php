{{--
    Moldura das telas de Configurações (perfil, senha, aparência, duas etapas): título da página com as abas
    de config/admin_tabs.php ("account") e o conteúdo num cartão. "heading" vira o rótulo do cartão.

    <x-settings.layout :heading="__('Update password')"> ...campos... </x-settings.layout>

    heading: rótulo do cartão · subheading: aceito por compatibilidade, não é desenhado (painel enxuto)
--}}
@props(['heading' => null, 'subheading' => null])

<x-admin.page-header title="Configurações" />

<x-ui.card :title="$heading" class="max-w-2xl">
    {{ $slot }}
</x-ui.card>
