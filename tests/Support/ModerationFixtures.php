<?php

namespace Tests\Support;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dados de teste do módulo de moderação, inseridos direto no Supabase local (dentro da transação do teste).
 */
class ModerationFixtures
{
    public static function admin(): User
    {
        $admin = User::factory()->create();
        $admin->profile()->update(['role' => 'admin']);

        return $admin;
    }

    public static function regularUser(): User
    {
        return User::factory()->create();
    }

    /** Cria um usuário do app (o trigger cria perfil e account_flags) e devolve o uuid. */
    public static function appUser(string $name = 'Maria Teste', string $role = 'user'): string
    {
        $id = (string) Str::uuid();

        DB::connection('supabase')->table('auth.users')->insert([
            'id' => $id,
            'email' => Str::lower(Str::random(10)).'@teste.invalid',
            'raw_user_meta_data' => json_encode(['name' => $name]),
            'raw_app_meta_data' => json_encode((object) []),
        ]);

        if ($role !== 'user') {
            DB::connection('supabase')->table('private.account_flags')->where('user_id', $id)->update(['role' => $role]);
        }

        return $id;
    }

    /** @param array<string, mixed> $attributes */
    public static function post(string $userId, array $attributes = []): int
    {
        return DB::connection('supabase')->table('posts')->insertGetId($attributes + [
            'user_id' => $userId,
            'type' => 'post',
            'content' => 'Texto do post de teste',
            'media_paths' => '{}',
            'scope' => 'timeline',
        ]);
    }

    /**
     * @param  list<string>  $options
     */
    public static function poll(string $userId, string $title = 'Qual treino?', array $options = ['Corrida', 'Pedal']): int
    {
        $id = self::post($userId, ['type' => 'poll', 'title' => $title, 'content' => '']);

        foreach ($options as $position => $text) {
            DB::connection('supabase')->table('poll_options')->insert(['post_id' => $id, 'option_text' => $text, 'position' => $position + 1]);
        }

        return $id;
    }

    public static function pollVote(string $userId, int $postId): void
    {
        $optionId = DB::connection('supabase')->table('poll_options')->where('post_id', $postId)->orderBy('position')->value('id');

        DB::connection('supabase')->table('poll_votes')->insert(['user_id' => $userId, 'post_id' => $postId, 'poll_option_id' => $optionId]);
    }

    /** @param array<string, mixed> $attributes */
    public static function comment(string $userId, int $postId, array $attributes = []): int
    {
        return DB::connection('supabase')->table('comments')->insertGetId($attributes + [
            'user_id' => $userId,
            'post_id' => $postId,
            'body' => 'Comentário de teste',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    public static function activity(string $userId, array $attributes = []): int
    {
        return DB::connection('supabase')->table('activities')->insertGetId($attributes + [
            'user_id' => $userId,
            'title' => 'Corrida matinal',
            'sport_type' => 'running',
            'privacy' => 'public',
            'media_paths' => '{}',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    public static function story(string $userId, array $attributes = []): int
    {
        return DB::connection('supabase')->table('stories')->insertGetId($attributes + [
            'user_id' => $userId,
            'media_path' => $userId.'/'.Str::uuid().'.jpg',
            'media_type' => 'image',
        ]);
    }

    public static function message(string $senderId, string $recipientId, string $content = 'Olá, tudo bem?'): int
    {
        return DB::connection('supabase')->table('messages')->insertGetId([
            'sender_id' => $senderId,
            'recipient_id' => $recipientId,
            'content' => $content,
        ]);
    }

    /**
     * Denúncia como o app a grava (a função report_content só roda autenticada; aqui o insert é direto).
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $attributes
     */
    public static function report(string $targetType, string|int $targetId, array $snapshot, ?string $reporterId = null, array $attributes = []): int
    {
        return DB::connection('supabase')->table('reports')->insertGetId($attributes + [
            'reporter_id' => $reporterId,
            'reported_user_id' => $snapshot['author_id'] ?? null,
            'target_type' => $targetType,
            'target_id' => (string) $targetId,
            'reason' => 'Conteúdo ofensivo',
            'snapshot' => json_encode($snapshot),
        ]);
    }

    public static function auditCount(string $action): int
    {
        return AdminAuditLog::query()->where('action', $action)->count();
    }
}
