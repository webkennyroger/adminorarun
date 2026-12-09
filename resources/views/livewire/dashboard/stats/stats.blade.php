@php
    $waiting = $pendingReports + $openTickets;
@endphp

<x-admin.stat-tiles
    title="Status do sistema"
    :status="$waiting > 0 ? 'warn' : 'ok'"
    :status-label="$waiting > 0 ? 'Com pendências' : 'Pronto'"
    :note="$waiting > 0 ? $waiting.' '.($waiting === 1 ? 'item aguardando' : 'itens aguardando') : 'Nada pendente'"
    cols="grid-cols-2 sm:grid-cols-3 xl:grid-cols-6"
    :tiles="[
        ['label' => 'Usuários', 'value' => (int) $totalUsers, 'sub' => $newUsers.' em 7 dias'],
        ['label' => 'Assinantes', 'value' => (int) $premiumUsers, 'sub' => $freeUsers.' no plano gratuito'],
        ['label' => 'Atividades', 'value' => (int) $totalActivities, 'sub' => $newActivities.' em 7 dias'],
        ['label' => 'Denúncias', 'value' => (int) $pendingReports, 'sub' => 'pendentes'],
        ['label' => 'Suporte', 'value' => (int) $openTickets, 'sub' => 'chamados abertos'],
        ['label' => 'Chat', 'value' => (int) $unreadMessages, 'sub' => 'não lidas'],
    ]" />
