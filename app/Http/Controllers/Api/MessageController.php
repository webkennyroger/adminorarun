<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use App\Support\ContentAccess;
use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    // Lista mensagens entre dois usuários
    public function getMessages(Request $request, $userId)
    {
        $authUser = Auth::user();
        if ($authUser->id == $userId) {
            return response()->json(['error' => 'Operação inválida'], 403);
        }
        // Conta banida/suspensa/inativa responde como inexistente.
        $partner = User::with('profile')->find($userId);
        if (! $partner || ContentAccess::isHidden($partner, $authUser)) {
            return response()->json(['success' => false, 'error' => 'Usuário não encontrado.'], 404);
        }
        $perPage = min(
            (int) config('pagination.messages.max'),
            max(1, (int) $request->query('per_page', config('pagination.messages.default')))
        );
        $page = max(1, (int) $request->query('page', 1));

        $query = Message::where(function ($query) use ($authUser, $userId) {
            $query->where(function ($q) use ($authUser, $userId) {
                $q->where('sender_id', $authUser->id)
                    ->where('receiver_id', $userId)
                    ->where('deleted_by_sender', false);
            })->orWhere(function ($q) use ($authUser, $userId) {
                $q->where('sender_id', $userId)
                    ->where('receiver_id', $authUser->id)
                    ->where('deleted_by_receiver', false);
            });
        });

        $total = (clone $query)->count();

        // A página 1 são as mais recentes; dentro da página a ordem continua cronológica.
        $messages = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'success' => true,
            'data' => $messages,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'has_more_pages' => $page * $perPage < $total,
            ],
        ]);
    }

    // Envia mensagem
    public function sendMessage(Request $request)
    {
        $authUser = Auth::user();

        $validator = Validator::make($request->all(), [
            'recipient_id' => 'required|exists:users,id|different:'.$authUser->id,
            'content' => 'nullable|string|max:2000',
            'type' => 'nullable|string|in:text,image,video,audio,document',
            'file' => ['nullable', 'file', 'max:10240', SafeUpload::of(SafeUpload::kindsForChatType($request->input('type')))], // 10MB max
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'error' => $validator->errors()], 422);
        }

        $recipient = User::findOrFail($request->recipient_id);
        if (ContentAccess::isHidden($recipient, $authUser)) {
            return response()->json(['success' => false, 'error' => 'Usuário não encontrado.'], 404);
        }
        $isBlocked = $authUser->blockedUsers()->where('blocked_user_id', $recipient->id)->exists()
            || $recipient->blockedUsers()->where('blocked_user_id', $authUser->id)->exists();

        if ($isBlocked) {
            return response()->json(['success' => false, 'error' => 'Não é possível enviar mensagens para este usuário.'], 403);
        }

        $type = $request->input('type', 'text');
        $filePath = null;

        if ($request->hasFile('file')) {
            // Disco `public` (storage/app/public, volume persistente em produção): o diretório `public/`
            // do contêiner não é gravável pelo www-data. O app resolve o caminho relativo à raiz do servidor.
            $stored = SafeUpload::of(SafeUpload::kindsForChatType($type))->store($request->file('file'), 'messages/'.$type.'s');
            $filePath = 'storage/'.$stored;

            if ($type === 'text') {
                $type = 'document'; // Fallback if file provided but type is text
            }
        }

        $message = Message::create([
            'sender_id' => $authUser->id,
            'receiver_id' => $request->recipient_id,
            'content' => $request->input('content') ?? ($filePath ? ucfirst($type) : ''),
            'type' => $type,
            'file_path' => $filePath,
        ]);

        // Broadcast a mensagem em tempo real
        broadcast(new MessageSent($message))->toOthers();

        return response()->json(['success' => true, 'data' => $message], 201);
    }

    // Marca mensagens como lidas
    public function markAsRead(Request $request, $userId)
    {
        $authUser = Auth::user();
        Message::where('sender_id', $userId)
            ->where('receiver_id', $authUser->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    // Lista conversas do usuário autenticado
    public function getConversations(Request $request)
    {
        $authUser = Auth::user();
        $showArchived = $request->boolean('archived', false);

        $perPage = min(
            (int) config('pagination.conversations.max'),
            max(1, (int) $request->query('per_page', config('pagination.conversations.default')))
        );
        $page = max(1, (int) $request->query('page', 1));

        // Uma única consulta agrupa as mensagens por interlocutor e já traz o id da última
        // mensagem visível, se a conversa está arquivada (pelo papel do usuário logado, mesmo
        // com mensagens apagadas) e quantas não lidas ele tem.
        $me = (int) $authUser->id;
        $partner = "CASE WHEN sender_id = {$me} THEN receiver_id ELSE sender_id END";
        $visible = "((sender_id = {$me} AND deleted_by_sender = FALSE) OR (receiver_id = {$me} AND deleted_by_receiver = FALSE))";
        $lastId = "MAX(CASE WHEN {$visible} THEN id END)";
        $archived = "MAX(CASE WHEN (sender_id = {$me} AND archived_by_sender = TRUE) OR (receiver_id = {$me} AND archived_by_receiver = TRUE) THEN 1 ELSE 0 END)";

        // Conversas com conta banida/suspensa/inativa ficam escondidas (já na consulta, para a página não encolher).
        $hiddenPartners = ContentAccess::hiddenUserIds();

        $conversations = Message::query()
            ->where(function ($q) use ($me) {
                $q->where('sender_id', $me)->orWhere('receiver_id', $me);
            })
            ->whereNotIn(DB::raw($partner), $hiddenPartners)
            ->selectRaw("{$partner} AS partner_id, {$lastId} AS last_id, {$archived} AS archived, "
                ."SUM(CASE WHEN receiver_id = {$me} AND read_at IS NULL AND deleted_by_receiver = FALSE THEN 1 ELSE 0 END) AS unread")
            ->groupByRaw($partner)
            ->havingRaw("{$lastId} IS NOT NULL AND {$archived} = ?", [$showArchived ? 1 : 0])
            ->orderByRaw("{$lastId} DESC")
            ->forPage($page, $perPage)
            ->toBase()
            ->get();

        $lastMessages = Message::whereIn('id', $conversations->pluck('last_id'))->get()->keyBy('id');
        $users = User::with('profile')->whereIn('id', $conversations->pluck('partner_id'))->get()->keyBy('id');

        $result = [];

        foreach ($conversations as $conversation) {
            $user = $users->get($conversation->partner_id);
            $lastMessage = $lastMessages->get($conversation->last_id);
            if (! $user || ! $lastMessage) {
                continue;
            }

            $result[] = [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar' => $user->image_url,
                ],
                'last_message' => [
                    'content' => $lastMessage->content,
                    'created_at' => $lastMessage->created_at->toIso8601String(),
                ],
                'unread_count' => (int) $conversation->unread,
                'is_archived' => (bool) $conversation->archived,
            ];
        }

        // Sort by last message time descending
        usort($result, function ($a, $b) {
            return ($b['last_message']['created_at'] ?? '') <=> ($a['last_message']['created_at'] ?? '');
        });

        return response()->json(['success' => true, 'data' => $result]);
    }

    // Apaga conversa (apenas para o usuário logado)
    public function destroy($userId)
    {
        $authUser = Auth::user();

        Message::where('sender_id', $authUser->id)
            ->where('receiver_id', $userId)
            ->update(['deleted_by_sender' => true]);

        Message::where('sender_id', $userId)
            ->where('receiver_id', $authUser->id)
            ->update(['deleted_by_receiver' => true]);

        return response()->json(['success' => true, 'message' => 'Conversa apagada com sucesso']);
    }

    // Arquiva conversa (apenas para o usuário logado)
    public function archive($userId, Request $request)
    {
        $authUser = Auth::user();
        $status = $request->input('status', true);

        Message::where('sender_id', $authUser->id)
            ->where('receiver_id', $userId)
            ->update(['archived_by_sender' => $status]);

        Message::where('sender_id', $userId)
            ->where('receiver_id', $authUser->id)
            ->update(['archived_by_receiver' => $status]);

        return response()->json(['success' => true, 'message' => $status ? 'Conversa arquivada' : 'Conversa desarquivada']);
    }

    // Limpa conversa para todos (Hard Delete)
    public function clearForEveryone($userId)
    {
        $authUser = Auth::user();

        Message::where(function ($q) use ($authUser, $userId) {
            $q->where('sender_id', $authUser->id)->where('receiver_id', $userId);
        })->orWhere(function ($q) use ($authUser, $userId) {
            $q->where('sender_id', $userId)->where('receiver_id', $authUser->id);
        })->delete();

        return response()->json(['success' => true, 'message' => 'Conversa removida para todos']);
    }

    // Apaga todas as conversas
    public function destroyAll()
    {
        $authUser = Auth::user();

        Message::where('sender_id', $authUser->id)->update(['deleted_by_sender' => true]);
        Message::where('receiver_id', $authUser->id)->update(['deleted_by_receiver' => true]);

        return response()->json(['success' => true, 'message' => 'Todas as conversas foram apagadas']);
    }

    // Arquiva todas as conversas
    public function archiveAll()
    {
        $authUser = Auth::user();

        Message::where('sender_id', $authUser->id)->update(['archived_by_sender' => true]);
        Message::where('receiver_id', $authUser->id)->update(['archived_by_receiver' => true]);

        return response()->json(['success' => true, 'message' => 'Todas as conversas foram arquivadas']);
    }
}
