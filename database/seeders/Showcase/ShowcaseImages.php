<?php

namespace Database\Seeders\Showcase;

use Closure;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Fotos do showcase: escolhe uma entrada do manifesto (`images.json`), baixa, redimensiona/comprime em JPEG,
 * grava no disco `public` na pasta que o app usa para aquele tipo e devolve o caminho relativo (o mesmo formato
 * que os controllers gravam no banco). Sem rede (ou com download inválido), gera uma imagem de reserva com GD:
 * o seeder nunca quebra por falta de rede.
 */
final class ShowcaseImages
{
    /** Categorias fixas do contrato. */
    public const CATEGORIES = [
        'avatar_male', 'avatar_female', 'cover_outdoor', 'run_road', 'run_trail', 'run_group', 'run_race', 'cycling',
        'walking', 'gym_strength', 'stretching_recovery', 'medal_finish', 'shoes_gear', 'food_healthy',
        'scenery_sunrise', 'club_group', 'event_meetup', 'chat_photo',
    ];

    /**
     * Nome lógico da pasta => pasta real do disco `public` que o app usa (e que o DeleteUserAccount e o
     * storage:prune-orphans conhecem). Um valor fora desta lista é usado como pasta literal.
     */
    public const FOLDERS = [
        'avatars' => 'profiles',
        'covers' => 'covers',
        'posts' => 'activities_media',
        'activities' => 'activities_media',
        'clubs' => 'clubs',
        'events' => 'events',
        'chat' => 'messages/images',
        'stories' => 'stories',
        'challenges' => 'challenges',
        'comments' => 'comments/media',
    ];

    private const USER_AGENT = 'OraRunShowcase/1.0';

    private const MAX_DOWNLOAD_BYTES = 15_000_000;

    private const MAX_PIXELS = 60_000_000;

    private const JPEG_QUALITY = 82;

    /** Falhas de rede seguidas (por escolha de foto) depois das quais o download é desligado nesta execução. */
    private const OFFLINE_AFTER = 3;

    private ?array $manifest = null;

    /** @var array<string, array<int, true>> índices já usados por categoria no módulo atual */
    private array $used = [];

    private int $networkFailures = 0;

    private bool $offline = false;

    private int $downloaded = 0;

    private int $cached = 0;

    private int $fallbacks = 0;

    public function __construct(
        private ?Closure $trackFile = null,
        private ?string $manifestPath = null,
        private ?string $cacheDirectory = null,
    ) {
        $this->manifestPath ??= __DIR__.'/images.json';
        $this->cacheDirectory ??= storage_path('app/showcase-cache');
    }

    /** Novo módulo: recomeça o controle de fotos repetidas. */
    public function beginModule(string $name): void
    {
        $this->used = [];
    }

    /**
     * Escolhe e grava uma foto da categoria.
     *
     * `$seed` decide qual entrada do manifesto (e dá o nome determinístico do arquivo); dentro do módulo, uma
     * entrada já usada é evitada enquanto houver outra. `$folder` é um nome lógico (`avatars`, `covers`, `posts`,
     * `activities`, `clubs`, `events`, `chat`, `stories`, `challenges`, `comments`) ou uma pasta literal do disco.
     * `$kind` (`avatar` 512x512, `cover` 1600x600, `photo` 1280 de largura máx.) é deduzido da pasta se omitido.
     *
     * @return array{path: string, url: string, storage: string, category: string, kind: string, folder: string, source: ?string, license: ?string, author: ?string, page: ?string, fallback: bool}
     */
    public function pick(string $category, int|string $seed, string $folder = 'posts', ?string $kind = null): array
    {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException("Categoria de imagem desconhecida: {$category}.");
        }

        $folder = self::FOLDERS[$folder] ?? trim($folder, '/');
        if ($folder === '' || str_contains($folder, '..')) {
            throw new InvalidArgumentException('Pasta de imagem inválida.');
        }
        $kind ??= match (true) {
            $folder === 'profiles', $folder === 'profile-photos' => 'avatar',
            $folder === 'covers' => 'cover',
            default => 'photo',
        };
        if (! in_array($kind, ['avatar', 'cover', 'photo'], true)) {
            throw new InvalidArgumentException("Tipo de imagem inválido: {$kind}.");
        }

        $entries = $this->entries($category);
        $entry = $entries === [] ? null : $entries[$this->chooseIndex($category, $seed, count($entries))];
        $url = (string) ($entry['url'] ?? '');

        $bytes = $url !== '' ? $this->fetch($url) : null;
        $jpeg = $bytes !== null ? $this->render($bytes, $kind) : null;
        $fallback = $jpeg === null;

        $name = substr(sha1($category.'|'.$seed.'|'.($fallback ? 'fallback' : $url)), 0, 40).'.jpg';
        $path = $folder.'/'.$name;

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $disk->put($path, $jpeg ?? $this->fallbackImage($category, $seed, $kind));
        }
        if ($fallback) {
            $this->fallbacks++;
        }

        if ($this->trackFile !== null) {
            ($this->trackFile)($path);
        }

        return [
            'path' => $path,
            'url' => asset('storage/'.$path),
            'storage' => 'storage/'.$path,
            'category' => $category,
            'kind' => $kind,
            'folder' => $folder,
            'source' => $fallback ? null : ($entry['source'] ?? null),
            'license' => $fallback ? null : ($entry['license'] ?? null),
            'author' => $fallback ? null : ($entry['author'] ?? null),
            'page' => $fallback ? null : ($entry['page'] ?? null),
            'fallback' => $fallback,
        ];
    }

    /**
     * Quantas fotos reais o manifesto tem na categoria (para o módulo saber a variedade disponível).
     */
    public function variations(string $category): int
    {
        return count($this->entries($category));
    }

    /** True se o manifesto atual é o provisório (picsum). */
    public function isPlaceholder(): bool
    {
        return (bool) ($this->manifest()['placeholder'] ?? false);
    }

    /** @return array{downloaded: int, cached: int, fallbacks: int, offline: bool} */
    public function stats(): array
    {
        return ['downloaded' => $this->downloaded, 'cached' => $this->cached, 'fallbacks' => $this->fallbacks, 'offline' => $this->offline];
    }

    // -- Manifesto e escolha ---------------------------------------------------------------------------------------

    /** @return list<array<string, mixed>> */
    private function entries(string $category): array
    {
        $entries = $this->manifest()['categories'][$category] ?? [];

        return array_values(array_filter(is_array($entries) ? $entries : [], fn ($entry) => is_array($entry) && is_string($entry['url'] ?? null) && $this->isHttpUrl($entry['url'])));
    }

    /** @return array<string, mixed> */
    private function manifest(): array
    {
        if ($this->manifest === null) {
            $decoded = is_file($this->manifestPath) ? json_decode((string) file_get_contents($this->manifestPath), true) : null;
            $this->manifest = is_array($decoded) ? $decoded : ['categories' => []];
        }

        return $this->manifest;
    }

    private function chooseIndex(string $category, int|string $seed, int $count): int
    {
        $index = crc32($category.'|'.$seed) % $count;

        if (count($this->used[$category] ?? []) >= $count) {
            $this->used[$category] = [];
        }
        while (isset($this->used[$category][$index])) {
            $index = ($index + 1) % $count;
        }
        $this->used[$category][$index] = true;

        return $index;
    }

    private function isHttpUrl(string $url): bool
    {
        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    // -- Download com cache ----------------------------------------------------------------------------------------

    private function fetch(string $url): ?string
    {
        $cacheFile = rtrim($this->cacheDirectory, '/\\').'/'.sha1($url).'.src';
        if (is_file($cacheFile)) {
            $cached = file_get_contents($cacheFile);
            if (is_string($cached) && $cached !== '') {
                $this->cached++;

                return $cached;
            }
        }

        if ($this->offline) {
            return null;
        }

        $transportFailure = false;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = Http::withUserAgent(self::USER_AGENT)
                    ->connectTimeout(4)
                    ->timeout(10)
                    ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https']]])
                    ->get($url);
            } catch (\Throwable) {
                $transportFailure = true;
                usleep(200_000);

                continue;
            }

            $transportFailure = $response->serverError() || $response->status() === 429;
            $body = $this->validBody($response);
            if ($body !== null) {
                $this->networkFailures = 0;
                $this->store($cacheFile, $body);
                $this->downloaded++;

                return $body;
            }

            if (! $transportFailure) {
                // 404 e similares: a URL é que não presta, não adianta tentar de novo.
                return null;
            }
            usleep(200_000);
        }

        if ($transportFailure && ++$this->networkFailures >= self::OFFLINE_AFTER) {
            $this->offline = true;
        }

        return null;
    }

    private function validBody(Response $response): ?string
    {
        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > self::MAX_DOWNLOAD_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($body);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        return $body;
    }

    private function store(string $cacheFile, string $body): void
    {
        try {
            if (! is_dir(dirname($cacheFile))) {
                mkdir(dirname($cacheFile), 0775, true);
            }
            file_put_contents($cacheFile, $body);
        } catch (\Throwable) {
            // Sem cache o download só se repete na próxima execução.
        }
    }

    // -- GD --------------------------------------------------------------------------------------------------------

    /** Redimensiona/recorta conforme o tipo e devolve os bytes do JPEG; null se a imagem não puder ser lida. */
    private function render(string $bytes, string $kind): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return null;
        }

        [$width, $height] = [imagesx($source), imagesy($source)];

        if ($kind === 'avatar') {
            [$targetWidth, $targetHeight] = [512, 512];
        } elseif ($kind === 'cover') {
            [$targetWidth, $targetHeight] = [1600, 600];
        } else {
            $targetWidth = min($width, 1280);
            $targetHeight = (int) round($height * $targetWidth / $width);
        }

        // Recorte central com a proporção do destino.
        $ratio = $targetWidth / $targetHeight;
        if ($width / $height > $ratio) {
            $cropHeight = $height;
            $cropWidth = (int) round($height * $ratio);
        } else {
            $cropWidth = $width;
            $cropHeight = (int) round($width / $ratio);
        }
        $cropX = intdiv($width - $cropWidth, 2);
        $cropY = intdiv($height - $cropHeight, 2);

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, $cropX, $cropY, $targetWidth, $targetHeight, max(1, $cropWidth), max(1, $cropHeight));

        return $this->encode($canvas);
    }

    private function encode(\GdImage $image): string
    {
        imageinterlace($image, true);
        ob_start();
        imagejpeg($image, null, self::JPEG_QUALITY);

        return (string) ob_get_clean();
    }

    /**
     * Imagem de reserva: gradiente nas cores do tema (dourado e azul) com uma silhueta (pessoa, para avatar;
     * sol, colinas e estrada, para o resto). Determinística para a mesma categoria e semente.
     */
    private function fallbackImage(string $category, int|string $seed, string $kind): string
    {
        [$width, $height] = match ($kind) {
            'avatar' => [512, 512],
            'cover' => [1600, 600],
            default => [1280, 853],
        };

        $hash = crc32($category.'|'.$seed);
        $palettes = [
            [[193, 154, 61], [58, 107, 208]],
            [[217, 184, 102], [40, 76, 150]],
            [[169, 132, 40], [90, 130, 220]],
            [[133, 100, 28], [58, 107, 208]],
        ];
        [$from, $to] = $palettes[$hash % count($palettes)];
        if (($hash >> 3) % 2 === 1) {
            [$from, $to] = [$to, $from];
        }

        $image = imagecreatetruecolor($width, $height);
        for ($y = 0; $y < $height; $y++) {
            $t = $y / max(1, $height - 1);
            $color = imagecolorallocate(
                $image,
                (int) round($from[0] + ($to[0] - $from[0]) * $t),
                (int) round($from[1] + ($to[1] - $from[1]) * $t),
                (int) round($from[2] + ($to[2] - $from[2]) * $t),
            );
            imageline($image, 0, $y, $width, $y, $color);
        }

        $light = imagecolorallocatealpha($image, 255, 255, 255, 70);
        $dark = imagecolorallocatealpha($image, 20, 24, 40, 70);

        if ($kind === 'avatar') {
            imagefilledellipse($image, intdiv($width, 2), (int) ($height * 0.38), (int) ($width * 0.34), (int) ($width * 0.34), $light);
            imagefilledellipse($image, intdiv($width, 2), (int) ($height * 0.92), (int) ($width * 0.78), (int) ($height * 0.62), $light);
        } else {
            imagefilledellipse($image, (int) ($width * (0.2 + ($hash % 50) / 100)), (int) ($height * 0.28), (int) ($height * 0.22), (int) ($height * 0.22), $light);
            imagefilledpolygon($image, [0, $height, 0, (int) ($height * 0.7), (int) ($width * 0.3), (int) ($height * 0.52), (int) ($width * 0.62), (int) ($height * 0.72), $width, (int) ($height * 0.6), $width, $height], $dark);
            imagefilledpolygon($image, [(int) ($width * 0.42), $height, (int) ($width * 0.48), (int) ($height * 0.7), (int) ($width * 0.52), (int) ($height * 0.7), (int) ($width * 0.62), $height], $light);
        }

        return $this->encode($image);
    }
}
