<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Clube criado por usuários do app (public.clubs). O painel só modera: remoção é soft delete (deleted_at).
 */
class Club extends SupabaseModel
{
    protected $table = 'clubs';

    public $incrementing = true;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'members_count' => 'integer',
            'deleted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClubMember::class, 'club_id');
    }
}
