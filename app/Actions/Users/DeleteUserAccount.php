<?php

namespace App\Actions\Users;

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Story;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Exclui a conta de um usuário e os arquivos que ele enviou.
 *
 * O registro é apagado por `User::delete()` (a mesma chamada do painel), cujas chaves estrangeiras com cascade
 * removem o restante. Antes dele, o que não tem chave estrangeira é apagado explicitamente (tokens, notificações,
 * sessões, assinaturas, e o que depende dos hooks dos modelos: curtidas e comentários de outros usuários em
 * posts, atividades e comentários do usuário). Os caminhos dos arquivos são coletados antes, para que existam
 * depois do delete, e os arquivos só são removidos do disco `public` depois do commit.
 */
class DeleteUserAccount
{
    /**
     * Pastas do disco `public` de onde os arquivos do usuário podem ser removidos. Um caminho fora delas
     * (ou com `..`) é ignorado, para nunca apagar algo que não seja um upload do app.
     */
    private const MEDIA_DIRECTORIES = ['activities_media/', 'comments/media/', 'messages/', 'stories/', 'profile-photos/', 'profiles/', 'covers/'];

    /**
     * Cancela a assinatura Stripe ativa (se houver) antes de qualquer exclusão: se o Stripe falhar, a exceção
     * propaga e nada é apagado, para não manter uma cobrança sem conta.
     */
    public function execute(User $user): void
    {
        foreach ($user->subscriptions()->active()->get() as $subscription) {
            $subscription->cancelNow();
        }

        $paths = $this->collectFilePaths($user);
        $userId = $user->id;
        $email = $user->email;

        DB::transaction(function () use ($user, $userId, $email) {
            // Os hooks dos modelos apagam também curtidas, respostas e votos que apontam para o conteúdo do usuário.
            Post::where('user_id', $userId)->chunkById(100, fn ($posts) => $posts->each->delete());
            Activity::where('user_id', $userId)->chunkById(100, fn ($activities) => $activities->each->delete());
            Comment::where('user_id', $userId)->chunkById(100, fn ($comments) => $comments->each->delete());

            $user->tokens()->delete();
            $user->notifications()->delete();
            foreach ($user->subscriptions()->get() as $subscription) {
                $subscription->items()->delete();
                $subscription->delete();
            }
            DB::table('sessions')->where('user_id', $userId)->delete();
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            $user->delete();
        });

        $this->deleteFiles($paths);
    }

    /**
     * @return list<string> caminhos relativos ao disco `public`
     */
    private function collectFilePaths(User $user): array
    {
        $candidates = [
            $user->profile?->image,
            $user->profile?->cover_image,
            ...Story::where('user_id', $user->id)->pluck('image_url')->all(),
            ...Message::where('sender_id', $user->id)->whereNotNull('file_path')->pluck('file_path')->all(),
            ...Comment::where('user_id', $user->id)->whereNotNull('media_path')->pluck('media_path')->all(),
        ];

        // `media` guarda URLs enviadas pelo cliente: um arquivo que outro usuário também referencia não é apagado.
        foreach ([Post::class, Activity::class] as $model) {
            foreach ($model::where('user_id', $user->id)->pluck('media') as $media) {
                foreach ((array) $media as $url) {
                    if (is_string($url) && ! $this->isReferencedByOthers($url, $user)) {
                        $candidates[] = $url;
                    }
                }
            }
        }

        $paths = [];
        foreach ($candidates as $candidate) {
            $path = $this->relativePath($candidate);
            if ($path !== null) {
                $paths[$path] = $path;
            }
        }

        return array_values($paths);
    }

    /**
     * Converte uma URL (`https://host/storage/x/y.jpg`), `storage/x/y.jpg` ou `x/y.jpg` no caminho do disco
     * `public`, ou null se não for um arquivo de upload do app.
     */
    private function relativePath(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $path = parse_url(trim($value), PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }

        $path = ltrim($path, '/');
        if (str_contains($path, 'storage/')) {
            $path = substr($path, strpos($path, 'storage/') + strlen('storage/'));
        }

        if (str_contains($path, '..')) {
            return null;
        }

        foreach (self::MEDIA_DIRECTORIES as $directory) {
            if (str_starts_with($path, $directory) && strlen($path) > strlen($directory)) {
                return $path;
            }
        }

        return null;
    }

    private function isReferencedByOthers(string $url, User $user): bool
    {
        $name = basename((string) parse_url($url, PHP_URL_PATH));
        if ($name === '') {
            return false;
        }

        // O nome gerado pelo Laravel é único; `%` e `_` no nome só fariam coincidir mais, e então o arquivo é mantido.
        $like = '%'.$name.'%';

        return Post::where('user_id', '!=', $user->id)->where('media', 'like', $like)->exists()
            || Activity::where('user_id', '!=', $user->id)->where('media', 'like', $like)->exists();
    }

    /**
     * Remove os arquivos tolerando ausência e falhas: a conta já foi excluída e o erro só é registrado.
     *
     * @param  list<string>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            try {
                Storage::disk('public')->delete($path);
            } catch (\Throwable $e) {
                Log::warning('Account deletion: could not delete file', ['path' => $path, 'error' => $e->getMessage()]);
            }
        }
    }
}
