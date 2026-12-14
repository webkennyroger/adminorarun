<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Validação e gravação segura de anexos enviados pelo app.
 *
 * Só passa o que está na lista branca de extensões, com o MIME detectado pelo conteúdo (não o informado pelo
 * cliente) compatível e sem marcas de código executável. A extensão gravada em disco sai sempre desta lista,
 * nunca do nome enviado pelo cliente, e o nome do arquivo é aleatório.
 */
class SafeUpload implements ValidationRule
{
    /** MIMEs dos contêineres ISO (mp4, m4a, 3gp, mov...): o libmagic varia o rótulo conforme a versão e a marca. */
    private const ISO_MIMES = [
        'video/mp4', 'audio/mp4', 'audio/x-m4a', 'audio/m4a', 'video/x-m4v', 'video/3gpp', 'video/3gpp2',
        'audio/3gpp', 'audio/3gpp2', 'video/quicktime', 'application/mp4',
    ];

    private const OGG_MIMES = ['audio/ogg', 'video/ogg', 'application/ogg', 'audio/opus', 'audio/x-opus+ogg'];

    private const OFFICE_MIMES = [
        'application/zip', 'application/x-zip-compressed', 'application/msword', 'application/vnd.ms-excel',
        'application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2', 'application/cdfv2',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    private const HEIC_MIMES = ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence'];

    /** Extensão permitida => MIMEs detectados aceitos para ela. */
    private const EXTENSIONS = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'heic' => self::HEIC_MIMES,
        'heif' => self::HEIC_MIMES,
        'mp4' => self::ISO_MIMES,
        'mov' => self::ISO_MIMES,
        'qt' => self::ISO_MIMES,
        'm4v' => self::ISO_MIMES,
        'webm' => ['video/webm', 'audio/webm'],
        'avi' => ['video/x-msvideo', 'video/avi', 'video/msvideo'],
        'wmv' => ['video/x-ms-wmv', 'video/x-ms-asf', 'application/vnd.ms-asf'],
        'm4a' => self::ISO_MIMES,
        '3gp' => self::ISO_MIMES,
        'aac' => ['audio/aac', 'audio/x-aac', 'audio/x-hx-aac-adts'],
        'mp3' => ['audio/mpeg', 'audio/mp3'],
        'wav' => ['audio/x-wav', 'audio/wav', 'audio/wave', 'audio/vnd.wave'],
        'ogg' => self::OGG_MIMES,
        'oga' => self::OGG_MIMES,
        'opus' => self::OGG_MIMES,
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'doc' => self::OFFICE_MIMES,
        'docx' => self::OFFICE_MIMES,
        'xls' => self::OFFICE_MIMES,
        'xlsx' => self::OFFICE_MIMES,
        'ppt' => self::OFFICE_MIMES,
        'pptx' => self::OFFICE_MIMES,
    ];

    /** Tipo de anexo => extensões permitidas. */
    private const KINDS = [
        'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif'],
        'video' => ['mp4', 'mov', 'qt', 'm4v', 'webm', 'avi', 'wmv', 'ogg'],
        'audio' => ['m4a', 'aac', 'mp3', 'wav', 'ogg', 'oga', 'opus', '3gp'],
        'document' => ['pdf', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
    ];

    /** Marcas que não têm lugar em mídia/documento: PHP, HTML e SVG (vetores de execução e XSS). */
    private const HEAD_MARKERS = ['<?php', '<script', '<html', '<!doctype html', '<svg', '<iframe', '<body'];

    private const HEAD_BYTES = 65536;

    private const CHUNK_BYTES = 1048576;

    /** @param  list<string>  $kinds  Tipos aceitos: image, video, audio, document. */
    public function __construct(private array $kinds) {}

    /** @param  string|list<string>  $kinds */
    public static function of(string|array $kinds): self
    {
        return new self((array) $kinds);
    }

    /** Tipos aceitos para um anexo de chat conforme o `type` enviado pelo app. */
    public static function kindsForChatType(?string $type): array
    {
        return match ($type) {
            'image' => ['image'],
            'video' => ['video'],
            'audio' => ['audio'],
            'document' => ['document'],
            default => array_keys(self::KINDS),
        };
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('O arquivo enviado é inválido.');

            return;
        }

        if (self::resolveExtension($value, $this->kinds) === null) {
            $fail('Tipo de arquivo não permitido.');
        }
    }

    /**
     * Grava o arquivo no disco `public` com nome e extensão gerados pelo servidor.
     * Devolve o caminho relativo ao disco ou null se o arquivo não passar na validação.
     */
    public function store(UploadedFile $file, string $directory): ?string
    {
        $extension = self::resolveExtension($file, $this->kinds);
        if ($extension === null) {
            return null;
        }

        return $file->storeAs($directory, Str::random(40).'.'.$extension, 'public') ?: null;
    }

    /**
     * Extensão final (sempre da lista branca) ou null quando o arquivo não é aceito.
     *
     * @param  list<string>  $kinds
     */
    public static function resolveExtension(UploadedFile $file, array $kinds): ?string
    {
        $allowed = [];
        foreach ($kinds as $kind) {
            $allowed = array_merge($allowed, self::KINDS[$kind] ?? []);
        }

        $path = $file->getRealPath();
        if ($path === false || $allowed === []) {
            return null;
        }

        // A extensão do cliente só escolhe entre as permitidas; precisa estar na lista.
        $clientExtension = strtolower($file->getClientOriginalExtension());
        if (! in_array($clientExtension, $allowed, true)) {
            return null;
        }

        $mime = strtolower((string) $file->getMimeType());
        $candidates = array_values(array_filter(
            $allowed,
            fn (string $extension) => in_array($mime, array_map('strtolower', self::EXTENSIONS[$extension]), true),
        ));

        // libmagic antigo devolve octet-stream para HEIC e contêineres ISO: confere a marca `ftyp` no cabeçalho.
        if ($candidates === [] && $mime === 'application/octet-stream') {
            $brand = self::ftypBrand($path);
            $family = match (true) {
                $brand === null => [],
                in_array($brand, ['heic', 'heix', 'hevc', 'hevx', 'heim', 'heis', 'mif1', 'msf1'], true) => ['heic', 'heif'],
                default => ['mp4', 'mov', 'qt', 'm4v', 'm4a', '3gp'],
            };
            $candidates = array_values(array_intersect($allowed, $family));
        }

        if ($candidates === []) {
            return null;
        }

        if (self::containsExecutableContent($path)) {
            return null;
        }

        // Prefere a extensão do cliente quando compatível com o conteúdo (mp4 x m4a x 3gp compartilham o contêiner).
        return in_array($clientExtension, $candidates, true) ? $clientExtension : $candidates[0];
    }

    /** Marca do contêiner ISO (bytes 8-12 após `ftyp`), ou null se o arquivo não for um. */
    private static function ftypBrand(string $path): ?string
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }
        $header = (string) fread($handle, 16);
        fclose($handle);

        return strlen($header) >= 12 && substr($header, 4, 4) === 'ftyp' ? substr($header, 8, 4) : null;
    }

    private static function containsExecutableContent(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return true;
        }

        try {
            $head = strtolower((string) fread($handle, self::HEAD_BYTES));
            foreach (self::HEAD_MARKERS as $marker) {
                if (str_contains($head, $marker)) {
                    return true;
                }
            }

            // `<?php` no arquivo inteiro (polyglot com o código no meio de uma imagem), lendo em blocos com sobreposição.
            rewind($handle);
            $tail = '';
            while (! feof($handle)) {
                $chunk = fread($handle, self::CHUNK_BYTES);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                if (str_contains(strtolower($tail.$chunk), '<?php')) {
                    return true;
                }
                $tail = substr($chunk, -4);
            }
        } finally {
            fclose($handle);
        }

        return false;
    }
}
