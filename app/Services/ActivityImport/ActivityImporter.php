<?php

namespace App\Services\ActivityImport;

use App\Models\Activity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Importa atividades de GPX/TCX avulsos (com ou sem .gz) e da exportação do
 * Strava (.zip). Processa de forma síncrona e devolve um item por atividade.
 */
class ActivityImporter
{
    public const MAX_ITEMS = 200;

    /** Privacidade das atividades importadas: histórico antigo não vai para o feed. */
    public const PRIVACY = 'private';

    private int $bytesRead = 0;

    /** Tipo do arquivo pelo nome: ['zip'|'gpx'|'tcx'|'fit', gz?] ou null se não suportado. */
    public static function kindOf(string $filename): ?array
    {
        if (! preg_match('/\.(zip|gpx|tcx|fit)(\.gz)?$/i', $filename, $m)) {
            return null;
        }
        $kind = strtolower($m[1]);
        $gz = ! empty($m[2]);
        if ($kind === 'zip' && $gz) {
            return null;
        }

        return [$kind, $gz];
    }

    /**
     * @return array{items: array, truncated: bool, next_offset: int|null}
     *
     * @throws ImportException quando o arquivo em si é inválido (vira 422)
     */
    public function import(User $user, string $path, string $originalName, int $offset = 0): array
    {
        $kind = self::kindOf($originalName);
        if ($kind === null || $kind[0] === 'fit') {
            throw new ImportException('Formato não suportado. Envie .gpx, .tcx, .gpx.gz, .tcx.gz ou .zip.');
        }
        [$type, $gz] = $kind;
        $name = $this->cleanName(basename(str_replace('\\', '/', $originalName)));

        if ($type === 'zip') {
            return $this->importZip($user, $path, $offset);
        }

        $size = filesize($path);
        if ($size === false || $size > StravaExportReader::MAX_ENTRY_BYTES) {
            throw new ImportException('Arquivo grande demais para importação direta.');
        }
        $data = (string) file_get_contents($path);
        if ($gz) {
            $data = $this->gunzip($data);
        }

        return [
            'items' => $this->importContent($user, $type, $data, $name, null),
            'truncated' => false,
            'next_offset' => null,
        ];
    }

    private function importZip(User $user, string $path, int $offset): array
    {
        $reader = new StravaExportReader($path);
        $rows = $reader->csvRows();

        // Fila de trabalho: linhas do CSV e, depois, arquivos que o CSV não citou.
        $queue = [];
        $used = [];
        foreach ($rows ?? [] as $row) {
            $entry = $row['filename'] !== '' ? $reader->resolve($row['filename']) : null;
            if ($entry !== null) {
                $used[$entry] = true;
            }
            $queue[] = ['row' => $row, 'entry' => $entry];
        }
        foreach ($reader->activityFiles($rows !== null) as $entry) {
            if (! isset($used[$entry])) {
                $queue[] = ['row' => null, 'entry' => $entry];
            }
        }

        $total = count($queue);
        $slice = array_slice($queue, $offset, self::MAX_ITEMS);
        $items = [];
        foreach ($slice as $work) {
            foreach ($this->importWork($user, $reader, $work['row'], $work['entry']) as $item) {
                $items[] = $item;
            }
        }
        $next = $offset + count($slice);

        return [
            'items' => $items,
            'truncated' => $next < $total,
            'next_offset' => $next < $total ? $next : null,
        ];
    }

    private function importWork(User $user, StravaExportReader $reader, ?array $row, ?string $entry): array
    {
        $label = $this->cleanName($row['name'] ?? '') ?: ($entry !== null ? $this->cleanName(basename($entry)) : 'Atividade');

        if ($entry === null) {
            // Atividade do CSV sem arquivo (entrada manual): usa só os números do CSV.
            return [$this->persist($user, $this->emptyTrack(), $row, $label)];
        }

        $kind = self::kindOf($entry);
        if ($kind === null || $kind[0] === 'fit' || $kind[0] === 'zip') {
            return [['name' => $label, 'status' => 'skipped', 'reason' => 'formato_nao_suportado']];
        }

        try {
            $data = $reader->read($entry);
            $this->spend(strlen($data));
            if ($kind[1]) {
                $data = $this->gunzip($data);
            }
        } catch (ImportException) {
            return [['name' => $label, 'status' => 'failed', 'reason' => 'erro']];
        }

        return $this->importContent($user, $kind[0], $data, $label, $row);
    }

    private function importContent(User $user, string $type, string $data, string $label, ?array $row): array
    {
        try {
            $tracks = $type === 'tcx' ? (new TcxParser)->parse($data) : (new GpxParser)->parse($data);
        } catch (ImportException $e) {
            return [['name' => $label, 'status' => 'failed', 'reason' => 'erro']];
        }
        if ($tracks === []) {
            return [['name' => $label, 'status' => 'failed', 'reason' => 'sem_pontos']];
        }

        $items = [];
        foreach ($tracks as $track) {
            $items[] = $this->persist($user, $track, $row, $label);
        }

        return $items;
    }

    private function persist(User $user, array $track, ?array $row, string $fallbackName): array
    {
        $name = $this->cleanName($row['name'] ?? '') ?: ($this->cleanName($track['name'] ?? '') ?: $fallbackName);

        try {
            $points = $track['points'];
            $hasRoute = count($points) >= 2;

            $range = TrackMetrics::timeRange($points);
            if ($hasRoute) {
                $distance = TrackMetrics::distance($points);
                $elevation = TrackMetrics::elevationGain($points) ?? ($row['elevation'] ?? null);
            } else {
                $distance = (float) ($row['distance'] ?? 0);
                $elevation = $row['elevation'] ?? null;
            }

            if ($range !== null && $range[1] > $range[0]) {
                $duration = $range[1] - $range[0];
            } elseif (! empty($track['lap_seconds'])) {
                $duration = (int) round($track['lap_seconds']);
            } else {
                $duration = (int) round($row['elapsed'] ?? 0);
            }

            if (! $hasRoute && $distance <= 0 && $duration <= 0) {
                return ['name' => $name, 'status' => 'failed', 'reason' => 'sem_pontos'];
            }

            $start = $track['start'] ?? ($row['date'] ?? null);
            $startKey = $start !== null
                ? (string) $start
                : 'sem_data:'.($hasRoute ? $points[0]['lat'].','.$points[0]['lng'] : $name);
            $appId = 'import_'.substr(hash('sha256', implode('|', [$user->id, $startKey, (int) round($distance)])), 0, 32);

            if (Activity::where('user_id', $user->id)->where('app_id', $appId)->exists()) {
                return ['name' => $name, 'status' => 'skipped', 'reason' => 'duplicada'];
            }

            $polylines = null;
            if ($hasRoute) {
                $stored = TrackMetrics::downsample($points);
                $polylines = [
                    'points' => TrackMetrics::toRoutePoints($stored),
                    'summary_polyline' => TrackMetrics::encodePolyline($stored),
                ];
            }

            $meta = ['source' => 'import'];
            if ($elevation !== null) {
                $meta['elevationGain'] = round($elevation, 1);
            }
            if ($duration > 0 && $distance > 0) {
                $meta['avgSpeed'] = round($distance / $duration, 3); // m/s
                $meta['avgPace'] = round($duration / ($distance / 1000), 1); // s/km
            }

            $sport = SportMapper::map(($row['type'] ?? '') !== '' ? $row['type'] : ($track['type'] ?? null));

            $activity = new Activity;
            $activity->mergeCasts(['meta' => 'array']);
            $activity->fill([
                'user_id' => $user->id,
                'app_id' => $appId,
                'title' => $name,
                'sport_type' => $sport,
                'start_time' => Carbon::createFromTimestamp($start ?? time(), config('app.timezone')),
                'distance' => round($distance, 2),
                'duration' => $duration,
                'calories' => (int) round($row['calories'] ?? $track['calories'] ?? 0),
                'polylines' => $polylines,
                'privacy' => self::PRIVACY,
                'location' => '',
                'feed_type' => 'personal',
                'description' => $this->cleanText($row['description'] ?? ''),
                'media' => [],
                'tagged_users' => [],
            ]);
            $activity->forceFill(['meta' => $meta]);
            $activity->save();

            return ['name' => $name, 'status' => 'imported'];
        } catch (Throwable $e) {
            Log::warning('Falha ao importar atividade: '.$e->getMessage());

            return ['name' => $name, 'status' => 'failed', 'reason' => 'erro'];
        }
    }

    private function emptyTrack(): array
    {
        return ['name' => null, 'type' => null, 'start' => null, 'lap_seconds' => null, 'calories' => null, 'points' => []];
    }

    /** Descompacta .gz respeitando o teto por arquivo e o orçamento total. */
    private function gunzip(string $data): string
    {
        if (! str_starts_with($data, "\x1f\x8b")) {
            throw new ImportException('Arquivo .gz inválido.');
        }
        $out = @gzdecode($data, StravaExportReader::MAX_ENTRY_BYTES + 1);
        if ($out === false || strlen($out) > StravaExportReader::MAX_ENTRY_BYTES) {
            throw new ImportException('Arquivo .gz inválido ou grande demais.');
        }
        $this->spend(strlen($out));

        return $out;
    }

    private function spend(int $bytes): void
    {
        $this->bytesRead += $bytes;
        if ($this->bytesRead > StravaExportReader::MAX_TOTAL_BYTES) {
            throw new ImportException('Limite total de dados descompactados excedido.');
        }
    }

    private function cleanName(string $value): string
    {
        return mb_substr(trim($this->cleanText($value)), 0, 255);
    }

    private function cleanText(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }
}
