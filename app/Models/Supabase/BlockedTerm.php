<?php

namespace App\Models\Supabase;

/**
 * Termo do filtro de texto do app (private.blocked_terms). O banco normaliza o termo ao gravar
 * (trigger blocked_terms_normalize): a normalização daqui é a mesma, para o painel prever o que será gravado.
 */
class BlockedTerm extends SupabaseModel
{
    public const CATEGORIES = [
        'hate' => 'Ódio',
        'sexual' => 'Sexual',
        'violence' => 'Violência',
        'spam' => 'Spam',
        'other' => 'Outro',
    ];

    protected $table = 'private.blocked_terms';

    public $incrementing = true;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** Igual a private.normalize_text: sem acento, minúsculas, só [a-z0-9] separados por um espaço. */
    public static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower($text), [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ]);

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $text));
    }
}
