{{--
    Seção "Contato" das páginas legais. Só aparece quando LEGAL_CONTACT_EMAIL está configurado (config/legal.php);
    as demais linhas (empresa, CNPJ, endereço, encarregado) também só aparecem se preenchidas.
    <x-legal.contact title="12. Contato" />
--}}
@props(['title' => 'Contato'])

@if (filled(config('legal.contact_email')))
    <x-legal.section :title="$title" id="contato">
        <ul class="list-none !pl-0">
            @if (filled(config('legal.company_name')))
                <li><strong class="text-(--text-primary)">Responsável:</strong> {{ config('legal.company_name') }}</li>
            @endif
            @if (filled(config('legal.company_document')))
                <li><strong class="text-(--text-primary)">CNPJ:</strong> {{ config('legal.company_document') }}</li>
            @endif
            @if (filled(config('legal.company_address')))
                <li><strong class="text-(--text-primary)">Endereço:</strong> {{ config('legal.company_address') }}</li>
            @endif
            @if (filled(config('legal.dpo_name')))
                <li><strong class="text-(--text-primary)">Encarregado pelo tratamento de dados:</strong> {{ config('legal.dpo_name') }}</li>
            @endif
            <li><strong class="text-(--text-primary)">E-mail:</strong>
                <a href="mailto:{{ config('legal.contact_email') }}">{{ config('legal.contact_email') }}</a>
            </li>
        </ul>
    </x-legal.section>
@endif
