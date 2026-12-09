<?php

namespace App\Models\Supabase;

/**
 * Membro de um clube (public.club_members), só leitura no painel.
 * Chave composta (club_id, user_id): não use find/save neste modelo.
 */
class ClubMember extends SupabaseModel
{
    protected $table = 'club_members';

    protected $primaryKey = 'club_id';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
