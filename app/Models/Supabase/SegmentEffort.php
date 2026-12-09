<?php

namespace App\Models\Supabase;

/**
 * Esforço de uma atividade num segmento (public.segment_efforts), só leitura no painel.
 */
class SegmentEffort extends SupabaseModel
{
    protected $table = 'segment_efforts';

    public $incrementing = true;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'achieved_at' => 'datetime',
        ];
    }
}
