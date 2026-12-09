<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Mídia do app no Storage do Supabase. O banco guarda só o caminho do arquivo no bucket.
 */
class SupabaseStorage
{
    /** URL pública de um arquivo de bucket público (null se não há caminho). */
    public static function publicUrl(string $bucket, ?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return rtrim((string) config('services.supabase.url'), '/')."/storage/v1/object/public/{$bucket}/".ltrim($path, '/');
    }

    /** Envia um arquivo (chave de serviço: só no servidor). Devolve o caminho gravado. */
    public static function upload(string $bucket, string $path, UploadedFile $file): string
    {
        $response = self::client()
            ->withHeaders(['Content-Type' => $file->getMimeType() ?: 'application/octet-stream', 'x-upsert' => 'true'])
            ->withBody($file->getContent(), $file->getMimeType() ?: 'application/octet-stream')
            ->post(self::objectUrl($bucket, $path));

        if ($response->failed()) {
            throw new RuntimeException('Não foi possível enviar o arquivo para o Storage.');
        }

        return $path;
    }

    /** Remove arquivos de um bucket (ignora caminhos vazios). */
    public static function remove(string $bucket, array $paths): void
    {
        $paths = array_values(array_filter($paths));
        if ($paths === []) {
            return;
        }

        $response = self::client()->delete(rtrim((string) config('services.supabase.url'), '/')."/storage/v1/object/{$bucket}", ['prefixes' => $paths]);

        if ($response->failed()) {
            throw new RuntimeException('Não foi possível remover o arquivo do Storage.');
        }
    }

    private static function objectUrl(string $bucket, string $path): string
    {
        return rtrim((string) config('services.supabase.url'), '/')."/storage/v1/object/{$bucket}/".ltrim($path, '/');
    }

    private static function client()
    {
        $key = (string) config('services.supabase.service_role_key');

        return Http::withToken($key)->withHeaders(['apikey' => $key])->timeout(30);
    }
}
