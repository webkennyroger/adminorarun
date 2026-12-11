<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PruneOrphanedUploads extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:prune-orphans
        {--days=7 : Só considera órfãos os arquivos com mais de N dias, para não apagar um upload recente que ainda será vinculado}
        {--delete : Apaga os órfãos (sem esta opção o comando só simula)}
        {--force : Não pede confirmação ao usar --delete}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Lista (e, com --delete, apaga) arquivos enviados que nenhum registro referencia';

    /**
     * Pastas do disco `public` onde o app grava uploads. Só elas são examinadas: o resto do disco nunca é tocado.
     */
    private const MANAGED_DIRECTORIES = [
        'activities_media', 'comments/media', 'messages', 'stories',
        'profile-photos', 'profiles', 'covers', 'challenges', 'clubs', 'events',
    ];

    /**
     * Tabela => colunas que guardam caminhos/URLs de arquivos (string, URL ou JSON com listas/objetos).
     */
    private const REFERENCE_COLUMNS = [
        'profiles' => ['image', 'cover_image'],
        'users' => ['avatar'],
        'posts' => ['media', 'meta'],
        'activities' => ['media', 'meta'],
        'stories' => ['image_url'],
        'messages' => ['file_path', 'attachments'],
        'group_messages' => ['attachments'],
        'comments' => ['media_path'],
        'clubs' => ['image', 'avatar'],
        'challenges' => ['image'],
        'schedules' => ['photo'],
        'chat_groups' => ['image'],
        'support_replies' => ['attachment'],
    ];

    private const SAMPLE_SIZE = 20;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT);
        if ($days === false || $days < 1) {
            $this->error('A opção --days deve ser um número inteiro maior ou igual a 1.');

            return self::FAILURE;
        }

        $disk = Storage::disk('public');
        $referenced = $this->referencedPaths();
        $limit = now()->subDays($days)->getTimestamp();

        $orphans = [];
        $totalSize = 0;
        foreach (self::MANAGED_DIRECTORIES as $directory) {
            foreach ($disk->allFiles($directory) as $path) {
                if (in_array(basename($path), ['.gitignore', '.gitkeep'], true) || isset($referenced[$path])) {
                    continue;
                }

                if ($disk->lastModified($path) >= $limit) {
                    continue;
                }

                $orphans[$path] = $disk->size($path);
                $totalSize += $orphans[$path];
            }
        }

        $count = count($orphans);
        $this->info("Arquivos órfãos com mais de {$days} dia(s): {$count} (".$this->formatSize($totalSize).').');

        if ($count === 0) {
            return self::SUCCESS;
        }

        foreach (array_slice(array_keys($orphans), 0, self::SAMPLE_SIZE) as $path) {
            $this->line(" - {$path}");
        }
        if ($count > self::SAMPLE_SIZE) {
            $this->line(' ... e mais '.($count - self::SAMPLE_SIZE).' arquivo(s).');
        }

        if (! $this->option('delete')) {
            $this->warn('Simulação: nada foi apagado. Use --delete para apagar.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Apagar {$count} arquivo(s) órfão(s)?")) {
            $this->warn('Operação cancelada: nada foi apagado.');

            return self::SUCCESS;
        }

        $deleted = 0;
        $failed = 0;
        foreach (array_keys($orphans) as $path) {
            try {
                $disk->delete($path);
                $deleted++;
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Prune orphans: could not delete file', ['path' => $path, 'error' => $e->getMessage()]);
            }
        }

        $this->info("Arquivos apagados: {$deleted}.");
        if ($failed > 0) {
            $this->warn("Falhas ao apagar: {$failed} (veja o log).");
        }

        return self::SUCCESS;
    }

    /**
     * Conjunto (chaves) dos caminhos do disco `public` referenciados por qualquer coluna conhecida.
     *
     * @return array<string, true>
     */
    private function referencedPaths(): array
    {
        $referenced = [];

        foreach (self::REFERENCE_COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                foreach (DB::table($table)->whereNotNull($column)->select($column)->cursor() as $row) {
                    foreach ($this->extractStrings($row->{$column}) as $value) {
                        $path = $this->relativePath($value);
                        if ($path !== null) {
                            $referenced[$path] = true;
                        }
                    }
                }
            }
        }

        return $referenced;
    }

    /**
     * Devolve todas as strings de um valor de coluna: ele mesmo, ou o conteúdo (em qualquer profundidade) de um JSON.
     *
     * @return list<string>
     */
    private function extractStrings(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $strings = [$value];
        $decoded = in_array(trim($value)[0], ['[', '{'], true) ? json_decode($value, true) : null;
        if (is_array($decoded)) {
            array_walk_recursive($decoded, function ($item) use (&$strings) {
                if (is_string($item)) {
                    $strings[] = $item;
                }
            });
        }

        return $strings;
    }

    /**
     * Converte uma URL (`https://host/storage/x/y.jpg`), `storage/x/y.jpg` ou `x/y.jpg` no caminho do disco `public`.
     */
    private function relativePath(string $value): ?string
    {
        $path = parse_url(trim($value), PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }

        $path = rawurldecode(ltrim($path, '/'));
        if (str_contains($path, 'storage/')) {
            $path = substr($path, strpos($path, 'storage/') + strlen('storage/'));
        }

        return $path === '' ? null : $path;
    }

    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $size = (float) $bytes;
        $unit = 0;
        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return number_format($size, $unit === 0 ? 0 : 2, ',', '.').' '.$units[$unit];
    }
}
