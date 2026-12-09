<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Segmento criado por usuários do app (public.segments). O painel só modera; não edita a geometria.
 */
class Segment extends SupabaseModel
{
    protected $table = 'segments';

    public $incrementing = true;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'start_lat' => 'float',
            'start_lng' => 'float',
            'end_lat' => 'float',
            'end_lng' => 'float',
            'radius_m' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function efforts(): HasMany
    {
        return $this->hasMany(SegmentEffort::class, 'segment_id');
    }
}
