<?php

use App\Support\ContentAccess;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// A ordem importa: o Laravel usa o primeiro padrão que casa e `chat.{id}` também casaria com `chat.1_2`.
// Conversa entre duas pessoas: só uma das duas pontas entra, e não havendo bloqueio entre elas.
Broadcast::channel('chat.{id1}_{id2}', function ($user, $id1, $id2) {
    if (! ctype_digit((string) $id1) || ! ctype_digit((string) $id2)) {
        return false;
    }

    $isParticipant = (int) $user->id === (int) $id1 || (int) $user->id === (int) $id2;
    if (! $isParticipant) {
        return false;
    }

    $otherId = (int) $user->id === (int) $id1 ? (int) $id2 : (int) $id1;

    return ! ContentAccess::blockedBetween($user, $otherId);
});

// Grupo de chat: o chat em grupo foi removido (não há modelo nem API de grupos); o canal nega todos
// em vez de ficar aberto. Declarado antes de `chat.{id}`, que também casaria com este nome.
Broadcast::channel('chat.group.{groupId}', function ($user, $groupId) {
    return false;
});

// Chat recebido por um usuário (MessageSent): só o próprio usuário.
Broadcast::channel('chat.{id}', function ($user, $id) {
    return ctype_digit((string) $id) && (int) $user->id === (int) $id;
});

// Notificações em tempo real do painel admin (ex.: nova denúncia).
Broadcast::channel('admin.notifications', function ($user) {
    return $user->isAdmin() || $user->isManager();
});
