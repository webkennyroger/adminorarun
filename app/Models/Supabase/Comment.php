<?php

namespace App\Models\Supabase;

/**
 * Comentário de post ou atividade (public.comments); parent_id aponta a resposta para o comentário pai.
 */
class Comment extends SupabaseModel
{
    protected $table = 'comments';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
