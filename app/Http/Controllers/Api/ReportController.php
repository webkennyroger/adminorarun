<?php

namespace App\Http\Controllers\Api;

use App\Events\ReportCreated;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    /**
     * Cria uma denúncia de post/enquete, atividade, comentário, mensagem
     * ou usuário.
     *
     * O app envia `type` + `id` do conteúdo (ou do usuário, quando
     * `type` for "user"); o autor do conteúdo é resolvido aqui, não
     * confiamos em nada que o cliente mande sobre quem é o denunciado.
     * Não é possível denunciar a si mesmo, e repetir uma denúncia ainda
     * pendente do mesmo alvo devolve a que já existe, sem criar outra.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:post,poll,activity,comment,message,user',
            'id' => 'required|integer',
            'reason' => 'required|string|max:255',
            'details' => 'nullable|string|max:2000',
        ]);

        $reporter = $request->user();
        $reportable = null;
        $reportedMessageId = null;

        switch ($validated['type']) {
            case 'post':
            case 'poll':
                $reportable = Post::findOrFail($validated['id']);
                $reportedUserId = $reportable->user_id;
                break;
            case 'activity':
                $reportable = Activity::findOrFail($validated['id']);
                $reportedUserId = $reportable->user_id;
                // Atividade que não é pública só é visível ao dono: não revela que existe.
                abort_if($reportable->privacy !== 'public' && (int) $reportedUserId !== $reporter->id, 404);
                break;
            case 'comment':
                $reportable = Comment::findOrFail($validated['id']);
                $reportedUserId = $reportable->user_id;
                break;
            case 'message':
                $message = Message::findOrFail($validated['id']);
                // Só quem participou da conversa pode denunciar a mensagem.
                abort_unless(in_array($reporter->id, [$message->sender_id, $message->receiver_id], true), 404);
                $reportedMessageId = $message->id;
                $reportedUserId = $message->sender_id;
                break;
            case 'user':
                $reportedUserId = User::findOrFail($validated['id'])->id;
                break;
        }

        if ((int) $reportedUserId === $reporter->id) {
            throw ValidationException::withMessages([
                'id' => 'Você não pode denunciar a si mesmo ou ao seu próprio conteúdo.',
            ]);
        }

        $pending = Report::where('reporter_id', $reporter->id)->where('status', 'pending');
        if ($reportable) {
            $pending->where('reportable_type', $reportable->getMorphClass())->where('reportable_id', $reportable->id);
        } elseif ($reportedMessageId) {
            $pending->where('reported_message_id', $reportedMessageId);
        } else {
            $pending->where('reported_user_id', $reportedUserId)->whereNull('reportable_type')->whereNull('reported_message_id');
        }

        if ($existing = $pending->first()) {
            return response()->json(['success' => true, 'id' => $existing->id, 'already_reported' => true]);
        }

        $report = Report::create([
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $reportedUserId,
            'reported_message_id' => $reportedMessageId,
            'reportable_type' => $reportable?->getMorphClass(),
            'reportable_id' => $reportable?->id,
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => 'pending',
        ]);

        $pendingCount = Report::where('status', 'pending')->count();
        event(new ReportCreated($report, $pendingCount));

        return response()->json(['success' => true, 'id' => $report->id], 201);
    }
}
