<?php

namespace App\Models\Supabase;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Lê uma coluna text[] do Postgres ("{a,b}") como array do PHP. Só leitura: o painel não grava arrays.
 *
 * @implements CastsAttributes<list<string>, never>
 */
class PostgresArray implements CastsAttributes
{
    /**
     * @return list<string>
     */
    public static function parse(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        $inner = trim((string) $value, '{}');

        return $inner === '' ? [] : array_values(str_getcsv($inner, ',', '"', '\\'));
    }

    /**
     * @return list<string>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return self::parse($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }
}
