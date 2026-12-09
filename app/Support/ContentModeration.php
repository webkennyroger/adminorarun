<?php

namespace App\Support;

use App\Models\Supabase\PostgresArray;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Remoção moderada de conteúdo do app. Posts, enquetes, atividades, comentários e stories não têm coluna de
 * exclusão lógica: a linha sai do banco (com os filhos, por cascade) e a mídia sai do Storage. Clubes têm
 * deleted_at e apenas ficam ocultos. Toda remoção entra no AuditLogger com o motivo e uma cópia resumida.
 */
class ContentModeration
{
    public const TYPES = ['post', 'activity', 'comment', 'story', 'club'];

    /**
     * Remove o conteúdo.
     *
     * @param  array<string, mixed>  $context  ex.: ['report_id' => 12]
     * @return array{removed: bool, storage_failed: bool} removed=false quando o conteúdo não existe (mais)
     */
    public static function remove(string $type, string|int $id, string $reason, array $context = []): array
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new RuntimeException('Tipo de conteúdo não suportado.');
        }

        $id = (string) $id;
        if (! ctype_digit($id) || strlen($id) > 18) {
            return ['removed' => false, 'storage_failed' => false];
        }

        $removal = match ($type) {
            'post' => self::removePost((int) $id),
            'activity' => self::removeActivity((int) $id),
            'comment' => self::removeComment((int) $id),
            'story' => self::removeStory((int) $id),
            'club' => self::hideClub((int) $id),
        };

        if ($removal === null) {
            return ['removed' => false, 'storage_failed' => false];
        }

        $storageFailed = false;
        foreach ($removal['media'] as $bucket => $paths) {
            try {
                SupabaseStorage::remove($bucket, $paths);
            } catch (RuntimeException) {
                $storageFailed = true;
                Log::warning('Moderação: arquivos não removidos do Storage.', ['bucket' => $bucket, 'type' => $type, 'id' => $id]);
            }
        }

        AuditLogger::record(
            $removal['action'],
            $type,
            $id,
            ['reason' => $reason, 'storage_failed' => $storageFailed] + $removal['details'] + $context
        );

        return ['removed' => true, 'storage_failed' => $storageFailed];
    }

    /** O conteúdo ainda existe (e, no caso de clube, não está oculto)? */
    public static function exists(string $type, string|int $id): bool
    {
        $id = (string) $id;
        $table = ['post' => 'posts', 'activity' => 'activities', 'comment' => 'comments', 'story' => 'stories', 'club' => 'clubs'][$type] ?? null;

        if ($table === null || ! ctype_digit($id) || strlen($id) > 18) {
            return false;
        }

        $query = DB::connection('supabase')->table($table)->where('id', (int) $id);

        return ($type === 'club' ? $query->whereNull('deleted_at') : $query)->exists();
    }

    /**
     * @return array{action: string, details: array<string, mixed>, media: array<string, list<string>>}|null
     */
    private static function removePost(int $id): ?array
    {
        $db = DB::connection('supabase');
        $post = $db->table('posts')->where('id', $id)->first(['user_id', 'type', 'title', 'content', 'scope', 'media_paths']);

        if ($post === null) {
            return null;
        }

        $commentMedia = $db->table('comments')->where('post_id', $id)->whereNotNull('media_path')->pluck('media_path')->all();
        $db->table('posts')->where('id', $id)->delete();

        return [
            'action' => 'post.remove',
            'details' => ['author_id' => $post->user_id, 'post_type' => $post->type, 'scope' => $post->scope, 'excerpt' => self::excerpt($post->title, $post->content)],
            'media' => ['posts' => PostgresArray::parse($post->media_paths), 'comments' => $commentMedia],
        ];
    }

    /**
     * @return array{action: string, details: array<string, mixed>, media: array<string, list<string>>}|null
     */
    private static function removeActivity(int $id): ?array
    {
        $db = DB::connection('supabase');
        $activity = $db->table('activities')->where('id', $id)->first(['user_id', 'title', 'sport_type', 'scope', 'description', 'media_paths']);

        if ($activity === null) {
            return null;
        }

        $commentMedia = $db->table('comments')->where('activity_id', $id)->whereNotNull('media_path')->pluck('media_path')->all();
        $db->table('activities')->where('id', $id)->delete();

        return [
            'action' => 'activity.remove',
            'details' => ['author_id' => $activity->user_id, 'sport_type' => $activity->sport_type, 'scope' => $activity->scope, 'excerpt' => self::excerpt($activity->title, $activity->description)],
            'media' => ['posts' => PostgresArray::parse($activity->media_paths), 'comments' => $commentMedia],
        ];
    }

    /**
     * @return array{action: string, details: array<string, mixed>, media: array<string, list<string>>}|null
     */
    private static function removeComment(int $id): ?array
    {
        $db = DB::connection('supabase');
        $comment = $db->table('comments')->where('id', $id)->first(['user_id', 'post_id', 'activity_id', 'body']);

        if ($comment === null) {
            return null;
        }

        $tree = $db->select(
            'with recursive tree as (select id, media_path from comments where id = ? union all select c.id, c.media_path from comments c join tree t on c.parent_id = t.id) select media_path from tree where media_path is not null',
            [$id]
        );
        $db->table('comments')->where('id', $id)->delete();

        return [
            'action' => 'comment.remove',
            'details' => ['author_id' => $comment->user_id, 'post_id' => $comment->post_id, 'activity_id' => $comment->activity_id, 'excerpt' => self::excerpt(null, $comment->body)],
            'media' => ['comments' => array_column($tree, 'media_path')],
        ];
    }

    /**
     * @return array{action: string, details: array<string, mixed>, media: array<string, list<string>>}|null
     */
    private static function removeStory(int $id): ?array
    {
        $db = DB::connection('supabase');
        $story = $db->table('stories')->where('id', $id)->first(['user_id', 'media_path', 'media_type']);

        if ($story === null) {
            return null;
        }

        $db->table('stories')->where('id', $id)->delete();

        return [
            'action' => 'story.remove',
            'details' => ['author_id' => $story->user_id, 'media_type' => $story->media_type],
            'media' => ['stories' => [$story->media_path]],
        ];
    }

    /**
     * @return array{action: string, details: array<string, mixed>, media: array<string, list<string>>}|null
     */
    private static function hideClub(int $id): ?array
    {
        $db = DB::connection('supabase');
        $club = $db->table('clubs')->where('id', $id)->whereNull('deleted_at')->first(['creator_id', 'name']);

        if ($club === null) {
            return null;
        }

        $db->table('clubs')->where('id', $id)->whereNull('deleted_at')->update(['deleted_at' => now()]);

        return [
            'action' => 'club.hide',
            'details' => ['author_id' => $club->creator_id, 'name' => $club->name],
            'media' => [],
        ];
    }

    private static function excerpt(?string $title, ?string $text): string
    {
        return Str::limit(trim(($title ? $title.': ' : '').strip_tags((string) $text)), 200);
    }
}
