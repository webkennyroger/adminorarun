<?php

namespace App\Services\ActivityImport;

use Carbon\CarbonImmutable;
use ZipArchive;

/**
 * Lê a exportação de dados do Strava (ZIP com activities.csv e a pasta
 * activities/). Nada é extraído em disco: as entradas são lidas em memória,
 * com limites de tamanho, e o ZIP inteiro é recusado se tiver nomes
 * suspeitos (zip-slip) ou tamanho descompactado absurdo (zip-bomb).
 */
class StravaExportReader
{
    public const MAX_ENTRIES = 20000;

    public const MAX_TOTAL_BYTES = 500 * 1024 * 1024;

    public const MAX_ENTRY_BYTES = 25 * 1024 * 1024;

    private ZipArchive $zip;

    /** @var array<string, string> nome em minúsculas => nome real da entrada */
    private array $names = [];

    public function __construct(string $path)
    {
        $this->zip = new ZipArchive;
        if ($this->zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new ImportException('Arquivo ZIP inválido.');
        }

        if ($this->zip->numFiles > self::MAX_ENTRIES) {
            throw new ImportException('ZIP com arquivos demais.');
        }

        $total = 0;
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $stat = $this->zip->statIndex($i);
            if ($stat === false) {
                throw new ImportException('ZIP corrompido.');
            }
            $name = (string) $stat['name'];
            if ($this->isUnsafeName($name)) {
                throw new ImportException('ZIP com nomes de arquivo inseguros.');
            }
            $total += (int) $stat['size'];
            if ($total > self::MAX_TOTAL_BYTES) {
                throw new ImportException('ZIP descompactado excede o limite permitido.');
            }
            if (! str_ends_with($name, '/')) {
                $this->names[strtolower($name)] = $name;
            }
        }
    }

    public function __destruct()
    {
        $this->zip->close();
    }

    private function isUnsafeName(string $name): bool
    {
        if ($name === '' || str_contains($name, "\0") || preg_match('#^([/\\\\]|[A-Za-z]:)#', $name)) {
            return true;
        }

        return in_array('..', preg_split('#[/\\\\]#', $name), true);
    }

    /** Entradas de atividades (GPX/TCX/FIT, com ou sem .gz), fora de routes/. */
    public function activityFiles(bool $onlyActivitiesFolder): array
    {
        $files = [];
        foreach ($this->names as $lower => $name) {
            if (! preg_match('/\.(gpx|tcx|fit)(\.gz)?$/', $lower) || str_contains($lower, 'routes/')) {
                continue;
            }
            if ($onlyActivitiesFolder && ! str_contains('/'.$lower, '/activities/')) {
                continue;
            }
            $files[] = $name;
        }
        sort($files);

        return $files;
    }

    /** Nome real da entrada para um "Filename" do CSV, ou null se não existir no ZIP. */
    public function resolve(string $filename): ?string
    {
        $key = strtolower(str_replace('\\', '/', trim($filename)));
        if ($key === '') {
            return null;
        }
        if (isset($this->names[$key])) {
            return $this->names[$key];
        }
        foreach ($this->names as $lower => $name) {
            if (str_ends_with($lower, '/'.$key)) {
                return $name;
            }
        }

        return null;
    }

    /** Conteúdo bruto de uma entrada, lido em blocos com teto de tamanho. */
    public function read(string $name): string
    {
        $stat = $this->zip->statName($name);
        if ($stat === false || (int) $stat['size'] > self::MAX_ENTRY_BYTES) {
            throw new ImportException('Arquivo grande demais.');
        }
        $stream = $this->zip->getStream($name);
        if ($stream === false) {
            throw new ImportException('Não foi possível ler o arquivo.');
        }

        $data = '';
        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false) {
                    break;
                }
                $data .= $chunk;
                if (strlen($data) > self::MAX_ENTRY_BYTES) {
                    throw new ImportException('Arquivo grande demais.');
                }
            }
        } finally {
            fclose($stream);
        }

        return $data;
    }

    /**
     * Linhas de activities.csv normalizadas, ou null se o ZIP não tem o CSV.
     * Cada linha: id, date (epoch), name, type, description, elapsed (s),
     * distance (m), filename, calories, elevation.
     */
    public function csvRows(): ?array
    {
        $csv = null;
        foreach ($this->names as $lower => $name) {
            if ($lower === 'activities.csv' || str_ends_with($lower, '/activities.csv')) {
                $csv = $name;
                break;
            }
        }
        if ($csv === null) {
            return null;
        }

        $content = $this->read($csv);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $header = fgetcsv($handle, 0, ',', '"', '');
        if (! is_array($header)) {
            fclose($handle);

            return [];
        }
        $columns = [];
        foreach ($header as $i => $title) {
            $columns[$this->headerKey((string) $title)][] = $i;
        }

        $rows = [];
        while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($cells === [null]) {
                continue;
            }
            $text = fn (string $key) => isset($columns[$key]) ? trim((string) ($cells[$columns[$key][0]] ?? '')) : '';

            $distance = null;
            if (isset($columns['distance'])) {
                // O export tem "Distance" duas vezes: a 1ª em km, a última em metros.
                $last = $this->number((string) ($cells[end($columns['distance'])] ?? ''));
                $first = $this->number((string) ($cells[$columns['distance'][0]] ?? ''));
                $distance = count($columns['distance']) > 1 ? $last : ($first !== null ? $first * 1000 : null);
            }

            $rows[] = [
                'id' => $text('id'),
                'date' => $this->parseDate($text('date')),
                'name' => $text('name'),
                'type' => $text('type'),
                'description' => $text('description'),
                'elapsed' => $this->number($text('elapsed')),
                'distance' => $distance,
                'filename' => $text('filename'),
                'calories' => $this->number($text('calories')),
                'elevation' => $this->number($text('elevation')),
            ];
        }
        fclose($handle);

        return $rows;
    }

    private function headerKey(string $title): string
    {
        return match (mb_strtolower(trim($title))) {
            'activity id', 'id da atividade' => 'id',
            'activity date', 'data da atividade' => 'date',
            'activity name', 'nome da atividade' => 'name',
            'activity type', 'tipo de atividade' => 'type',
            'activity description', 'descrição da atividade' => 'description',
            'elapsed time', 'tempo decorrido' => 'elapsed',
            'distance', 'distância', 'distancia' => 'distance',
            'filename', 'nome do arquivo' => 'filename',
            'calories', 'calorias' => 'calories',
            'elevation gain', 'ganho de elevação' => 'elevation',
            default => '_'.mb_strtolower(trim($title)),
        };
    }

    private function number(string $value): ?float
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace(',', '', $value);
        } elseif (str_contains($value, ',')) {
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function parseDate(string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        // O Strava grava em UTC, ex.: "Jan 5, 2020, 6:30:00 AM".
        $date = CarbonImmutable::createFromFormat('M j, Y, g:i:s A', $value, 'UTC');
        if ($date === false) {
            try {
                $date = CarbonImmutable::parse($value, 'UTC');
            } catch (\Throwable) {
                return null;
            }
        }

        return $date->getTimestamp();
    }
}
