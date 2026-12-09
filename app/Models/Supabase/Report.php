<?php

namespace App\Models\Supabase;

/**
 * Denúncia feita pelo app (public.reports). O snapshot guarda a cópia do conteúdo no momento da denúncia.
 */
class Report extends SupabaseModel
{
    protected $table = 'reports';

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
