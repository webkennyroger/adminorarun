<?php

/*
 * Páginas do painel que viram abas de uma mesma tela (lido por x-admin.page-header, que desenha as abas abaixo do
 * título). Cada conjunto tem 'label', 'icon' e as abas, na ordem:
 *   ['label', 'icon', 'route', 'also' => [padrões de rota que também marcam a aba], 'permission' => Gate|null]
 * Abas de rotas que não existem somem sozinhas; com menos de duas abas visíveis o conjunto não aparece.
 */

return [
    'support' => [
        'label' => 'Suporte',
        'icon' => 'lifebuoy',
        'tabs' => [
            ['label' => 'Tickets', 'icon' => 'inbox', 'route' => 'support.list', 'also' => ['support.show'], 'permission' => null],
            ['label' => 'Novo ticket', 'icon' => 'plus-circle', 'route' => 'support.index', 'permission' => null],
        ],
    ],
    'account' => [
        'label' => 'Perfil e configurações',
        'icon' => 'user-circle',
        'tabs' => [
            ['label' => 'Perfil', 'icon' => 'user-circle', 'route' => 'profile.edit', 'permission' => null],
            ['label' => 'Senha', 'icon' => 'lock-closed', 'route' => 'user-password.edit', 'permission' => null],
            ['label' => 'Aparência', 'icon' => 'sun', 'route' => 'appearance.edit', 'permission' => null],
            ['label' => 'Duas etapas', 'icon' => 'shield-check', 'route' => 'two-factor.show', 'permission' => null],
        ],
    ],
];
