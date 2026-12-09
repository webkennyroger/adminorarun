<?php

/*
 * Menu lateral do painel (lido por App\Helpers\SidebarMenu e desenhado por
 * resources/views/components/layouts/admin-sidebar.blade.php).
 *
 * Cada seção é um grupo: ['group', 'icon', 'defaultOpen', 'items' => [item…]]. Dentro do grupo os itens são
 * numerados 01, 02… na tela. Cada item:
 *   - label   texto do menu (português)
 *   - icon    nome de um x-ui.icon (Heroicons)
 *   - route   nome da rota aberta pelo item
 *   - also    (opcional) padrões de rota que também deixam o item ativo (ex.: 'users.*')
 *   - badge   (opcional) 'chat' (mensagens não lidas) ou 'reports' (denúncias pendentes)
 *   - can     (opcional) Gate(s) que o usuário precisa passar; array = todos precisam passar
 *   - cannot  (opcional) Gate que o usuário NÃO pode passar (ex.: itens só para quem não é da equipe)
 * Sem "can"/"cannot" o item aparece para qualquer usuário autenticado. Grupo sem itens visíveis some.
 * Regras antigas do MenuHelper: painel só para admin/gerente (Gate access-admin-panel); Metas e Planos seguem
 * os Gates access-goals e access-subscriptions; usuário comum vê só a própria assinatura.
 */

return [
    [
        'group' => 'Visão geral',
        'icon' => 'squares-2x2',
        'defaultOpen' => true,
        'items' => [
            ['label' => 'Painel', 'icon' => 'squares-2x2', 'route' => 'dashboard', 'can' => 'access-admin-panel'],
            ['label' => 'Usuários', 'icon' => 'users', 'route' => 'users.index', 'also' => ['users.*'], 'can' => 'access-admin-panel'],
        ],
    ],
    [
        'group' => 'Catálogo',
        'icon' => 'rectangle-stack',
        'defaultOpen' => true,
        'items' => [
            ['label' => 'Desafios', 'icon' => 'trophy', 'route' => 'admin.challenges.index', 'can' => 'access-admin-panel'],
            ['label' => 'Categorias', 'icon' => 'tag', 'route' => 'categories.index', 'can' => 'access-admin-panel'],
            ['label' => 'Planos', 'icon' => 'clipboard-document-list', 'route' => 'plans.index', 'can' => ['access-admin-panel', 'access-subscriptions']],
            ['label' => 'Segmentos', 'icon' => 'map', 'route' => 'admin.segments.index', 'can' => 'access-admin-panel'],
            ['label' => 'Clubes', 'icon' => 'user-group', 'route' => 'admin.clubs.index', 'can' => 'access-admin-panel'],
            ['label' => 'Metas', 'icon' => 'flag', 'route' => 'goals.index', 'can' => ['access-admin-panel', 'access-goals']],
        ],
    ],
    [
        'group' => 'Comunidade',
        'icon' => 'chat-bubble-left-right',
        'defaultOpen' => true,
        'items' => [
            ['label' => 'Chat', 'icon' => 'chat-bubble-left-right', 'route' => 'admin.chat.index', 'badge' => 'chat', 'can' => 'access-admin-panel'],
            ['label' => 'Denúncias', 'icon' => 'shield-exclamation', 'route' => 'admin.reports.index', 'badge' => 'reports', 'can' => 'access-admin-panel'],
            ['label' => 'Suporte', 'icon' => 'lifebuoy', 'route' => 'support.list', 'also' => ['support.*'], 'can' => 'access-admin-panel'],
            ['label' => 'Calendário', 'icon' => 'calendar-days', 'route' => 'schedule.index', 'can' => 'access-admin-panel'],
        ],
    ],
    [
        'group' => 'Conta',
        'icon' => 'user-circle',
        'defaultOpen' => true,
        'items' => [
            ['label' => 'Perfil e configurações', 'icon' => 'user-circle', 'route' => 'profile.edit', 'also' => ['user-password.*', 'appearance.*', 'two-factor.*'], 'can' => 'access-admin-panel'],
            ['label' => 'Assinatura', 'icon' => 'credit-card', 'route' => 'billing.index', 'also' => ['billing.*'], 'cannot' => 'access-admin-panel'],
        ],
    ],
];
