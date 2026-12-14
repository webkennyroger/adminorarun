<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Message;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\ChallengeCreated;
use App\Notifications\TicketCreated;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Notificações do app. As de curtida, comentário, novo seguidor e mensagem não
 * têm armazenamento próprio: são derivadas dos dados que já existem. As
 * gravadas na tabela `notifications` (tickets, desafios) entram junto.
 * O "lido" das derivadas é um único marco, `notifications_read_at`, nas
 * configurações do perfil.
 */
class NotificationController extends Controller
{
    private const LIMIT = 50;

    private const READ_KEY = 'notifications_read_at';

    /**
     * List the authenticated user's notifications, newest first.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $readAt = $this->readMarker($user);

        // Quem bloqueou ou foi bloqueado não gera aviso.
        $blockedIds = DB::table('blocked_users')->where('user_id', $user->id)->select('blocked_user_id as id')
            ->union(DB::table('blocked_users')->where('blocked_user_id', $user->id)->select('user_id as id'))
            ->pluck('id')
            ->all();

        $items = $this->likes($user, $blockedIds)
            ->concat($this->comments($user, $blockedIds))
            ->concat($this->followers($user, $blockedIds))
            ->concat($this->messages($user, $blockedIds))
            ->concat($this->stored($user))
            ->sortByDesc('created_at')
            ->take(self::LIMIT)
            ->map(function (array $item) use ($readAt) {
                $createdAt = $item['created_at'];
                $item['read_at'] ??= $readAt && $createdAt->lessThanOrEqualTo($readAt) ? $readAt->toIso8601String() : null;
                $item['created_at'] = $createdAt->toIso8601String();

                return $item;
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Mark every notification of the authenticated user as read.
     */
    public function markAllAsRead(Request $request)
    {
        $user = $request->user();

        $profile = $user->profile ?? new Profile(['user_id' => $user->id]);
        $profile->settings = array_merge($profile->settings ?? [], [self::READ_KEY => now()->toIso8601String()]);
        $profile->save();

        $user->unreadNotifications->markAsRead();

        return response()->json(['success' => true]);
    }

    private function readMarker(User $user): ?Carbon
    {
        $value = $user->profile?->settings[self::READ_KEY] ?? null;

        return is_string($value) ? Carbon::parse($value) : null;
    }

    private function likes(User $user, array $blockedIds)
    {
        return Like::with(['user.profile', 'likeable'])
            ->where('user_id', '!=', $user->id)
            ->whereNotIn('user_id', $blockedIds)
            ->whereHasMorph('likeable', [Activity::class, Post::class, Comment::class], fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(function (Like $like) {
                $item = $like->likeable;

                return $this->item(
                    'like_'.$like->id,
                    'like',
                    $like->user,
                    match (true) {
                        $item instanceof Comment => 'curtiu seu comentário',
                        $item instanceof Activity => 'curtiu sua atividade',
                        $item->type === 'poll' => 'curtiu sua enquete',
                        default => 'curtiu sua publicação',
                    },
                    match (true) {
                        $item instanceof Comment => $item->body,
                        $item instanceof Activity => $item->title,
                        // Enquete: o título é a pergunta; o conteúdo é só a descrição.
                        $item->type === 'poll' => $item->title ?: $item->content,
                        default => $item->content ?: $item->title,
                    },
                    $like->created_at,
                );
            });
    }

    private function comments(User $user, array $blockedIds)
    {
        return Comment::with(['user.profile', 'commentable'])
            ->where('user_id', '!=', $user->id)
            ->whereNotIn('user_id', $blockedIds)
            ->whereHasMorph('commentable', [Activity::class, Post::class], fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Comment $comment) => $this->item(
                'comment_'.$comment->id,
                'comment',
                $comment->user,
                match (true) {
                    $comment->commentable instanceof Activity => 'comentou na sua atividade',
                    $comment->commentable->type === 'poll' => 'comentou na sua enquete',
                    default => 'comentou na sua publicação',
                },
                $comment->body,
                $comment->created_at,
            ));
    }

    private function followers(User $user, array $blockedIds)
    {
        return $user->followers()
            ->visible()
            ->with('profile')
            ->whereNotIn('users.id', $blockedIds)
            ->orderByPivot('created_at', 'desc')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (User $follower) => $this->item(
                'follow_'.$follower->id,
                'follow',
                $follower,
                'começou a seguir você',
                null,
                $follower->pivot->created_at,
            ));
    }

    /**
     * Última mensagem recebida de cada pessoa, não a conversa inteira.
     */
    private function messages(User $user, array $blockedIds)
    {
        $latestIds = Message::where('receiver_id', $user->id)
            ->where('deleted_by_receiver', false)
            ->whereNotIn('sender_id', $blockedIds)
            ->selectRaw('max(id)')
            ->groupBy('sender_id');

        return Message::with('sender.profile')
            ->whereIn('id', $latestIds)
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Message $message) => $this->item(
                'message_'.$message->id,
                'message',
                $message->sender,
                'enviou uma mensagem',
                $message->content ? Str::limit($message->content, 80) : 'Anexo enviado',
                $message->created_at,
            ));
    }

    /**
     * Avisos gravados na tabela `notifications` (a conta de admin recebe os de
     * ticket e de desafio criado). Não há um autor: o título faz esse papel.
     */
    private function stored(User $user)
    {
        return $user->notifications()
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => match ($notification->type) {
                    TicketCreated::class => 'ticket',
                    ChallengeCreated::class => 'challenge',
                    default => 'system',
                },
                'user_name' => $notification->data['title'] ?? '',
                'user_handle' => '',
                'user_avatar' => $notification->data['image'] ?? null,
                'content' => $notification->data['description'] ?? '',
                'context_content' => null,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at,
            ]);
    }

    private function item(string $id, string $type, ?User $actor, string $content, ?string $context, $createdAt): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'user_name' => $actor?->name ?? '',
            'user_handle' => $actor ? '@'.($actor->profile?->nickname ?? $actor->id) : '',
            // Sem foto, o app mostra as iniciais: não vale o avatar gerado por serviço externo.
            'user_avatar' => $actor?->profile?->image ? asset('storage/'.$actor->profile->image) : $actor?->avatar,
            'content' => $content,
            'context_content' => $context ? Str::limit($context, 120) : null,
            'read_at' => null,
            'created_at' => $createdAt,
        ];
    }
}
