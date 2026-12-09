<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Builder;

/**
 * Atividade esportiva (public.activities).
 *
 * Privacidade do trajeto: as colunas route e route_preview nunca são lidas pelo painel. O escopo global
 * restringe o select às colunas abaixo quando ninguém escolheu colunas, então nem um select * acidental as traz.
 */
class Activity extends SupabaseModel
{
    protected $table = 'activities';

    public const READABLE_COLUMNS = [
        'id', 'user_id', 'title', 'sport_type', 'start_time', 'distance_m', 'duration_s', 'calories',
        'has_route', 'privacy', 'scope', 'club_id', 'location', 'description', 'media_paths', 'created_at',
    ];

    /**
     * Colunas liberadas, qualificadas com a tabela (para quem monta o próprio select com subconsultas).
     *
     * @return list<string>
     */
    public static function readableColumns(): array
    {
        return array_map(fn (string $column) => "activities.{$column}", self::READABLE_COLUMNS);
    }

    protected static function booted(): void
    {
        static::addGlobalScope('sem_trajeto', function (Builder $query) {
            if ($query->getQuery()->columns === null) {
                $query->select(self::readableColumns());
            }
        });
    }

    protected function casts(): array
    {
        return [
            'media_paths' => PostgresArray::class,
            'start_time' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
