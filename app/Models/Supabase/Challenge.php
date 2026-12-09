<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Desafio do catálogo (public.challenges). O app só lê os não arquivados (deleted_at nulo).
 */
class Challenge extends SupabaseModel
{
    protected $table = 'challenges';

    public $incrementing = true;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'goal_km' => 'decimal:2',
            'is_featured' => 'boolean',
            'deleted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ChallengeCategory::class, 'category_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChallengeParticipant::class, 'challenge_id');
    }
}
