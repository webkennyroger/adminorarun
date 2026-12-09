<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoria de desafio (public.challenge_categories). O app só lê; o painel escreve.
 */
class ChallengeCategory extends SupabaseModel
{
    protected $table = 'challenge_categories';

    // O id é bigint gerado pelo banco: o Eloquent precisa lê-lo de volta após o insert.
    public $incrementing = true;

    protected $keyType = 'int';

    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class, 'category_id');
    }
}
