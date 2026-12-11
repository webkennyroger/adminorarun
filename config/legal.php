<?php

/*
|--------------------------------------------------------------------------
| Dados das páginas legais públicas (/terms, /policy, /account-deletion)
|--------------------------------------------------------------------------
|
| Todos os dados da empresa são opcionais e vêm do ambiente: quando um deles
| está vazio, a linha correspondente simplesmente não aparece nas páginas.
| A seção "Contato" só é exibida quando LEGAL_CONTACT_EMAIL está preenchido.
|
*/

return [

    // Data da última revisão do texto das páginas (dd/mm/aaaa).
    'updated_at' => '11/12/2026',

    'company_name' => env('LEGAL_COMPANY_NAME'),
    'company_document' => env('LEGAL_COMPANY_DOCUMENT'), // CNPJ
    'company_address' => env('LEGAL_COMPANY_ADDRESS'),
    'contact_email' => env('LEGAL_CONTACT_EMAIL'),
    'dpo_name' => env('LEGAL_DPO_NAME'), // encarregado pelo tratamento de dados (LGPD)

];
