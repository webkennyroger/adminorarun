<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Regras de bloqueio (nos dois sentidos) e de privacidade (`public`, `followers`/`friends`, `private`) da API.
 * Admin ignora a privacidade (moderação), mas não os bloqueios em ações de escrita.
 */
final class ContentAccess
{
    /**
     * Conta banida, suspensa ou inativa some para os outros usuários (perfil, mensagens, feed, listas).
     * Admin e gerente continuam vendo (moderação). Usuário sem perfil é ativo.
     */
    public static function isHidden(User $target, ?User $viewer = null): bool
    {
        if (! $target->isSuspended()) {
            return false;
        }

        return ! ($viewer && ($viewer->isAdmin() || $viewer->isManager()));
    }

    /** Subconsulta com os IDs das contas ocultas, para `whereNotIn('user_id', ...)` em listagens e no feed. */
    public static function hiddenUserIds(): Builder
    {
        return Profile::query()->select('user_id')->whereIn('status', User::BLOCKED_STATUSES);
    }

    /** IDs de quem o usuário bloqueou e de quem o bloqueou. */
    public static function blockedIds(User $user): array
    {
        return $user->blockedUsers()->pluck('users.id')
            ->merge(User::whereHas('blockedUsers', fn ($q) => $q->where('blocked_user_id', $user->id))->pluck('id'))
            ->unique()->values()->all();
    }

    public static function blockedBetween(User $user, int|string $otherId): bool
    {
        if ((string) $user->id === (string) $otherId) {
            return false;
        }

        return $user->blockedUsers()->where('blocked_user_id', $otherId)->exists()
            || User::whereKey($otherId)->whereHas('blockedUsers', fn ($q) => $q->where('blocked_user_id', $user->id))->exists();
    }

    /** Valores de `privacy` que o visualizador pode ver do dono (null = qualquer valor). */
    public static function visiblePrivacies(User $viewer, int|string $ownerId): ?array
    {
        if ((string) $viewer->id === (string) $ownerId || $viewer->isAdmin()) {
            return null;
        }

        $values = ['public'];
        if ($viewer->following()->where('following_id', $ownerId)->exists()) {
            $values[] = 'followers';
            $values[] = 'friends';
        }

        return $values;
    }

    /** O visualizador pode ver o item (atividade/post/enquete) pela privacidade dele? */
    public static function canSee(User $viewer, Activity|Post $item): bool
    {
        $allowed = self::visiblePrivacies($viewer, $item->user_id);

        return $allowed === null || $item->privacy === null || in_array($item->privacy, $allowed, true);
    }

    /** Pode interagir (comentar, curtir, votar, salvar): sem bloqueio com o autor e item visível. */
    public static function canInteract(User $viewer, Activity|Post $item): bool
    {
        return ! self::blockedBetween($viewer, $item->user_id)
            && ! self::ownerHidden($item)
            && self::canSee($viewer, $item);
    }

    /** O autor do item está banido/suspenso/inativo? (o item some para todos, inclusive no acesso direto) */
    private static function ownerHidden(Activity|Post $item): bool
    {
        return $item->user !== null && $item->user->isSuspended();
    }

    /** Pode interagir com o comentário: item pai interagível e sem bloqueio com o autor do comentário. */
    public static function canInteractWithComment(User $viewer, Comment $comment): bool
    {
        $parent = $comment->commentable;

        return ! self::blockedBetween($viewer, $comment->user_id)
            && ! ($comment->user && self::isHidden($comment->user, $viewer))
            && ($parent instanceof Activity || $parent instanceof Post)
            && self::canInteract($viewer, $parent);
    }
}
