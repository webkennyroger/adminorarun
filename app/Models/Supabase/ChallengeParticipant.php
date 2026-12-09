<?php

namespace App\Models\Supabase;

/**
 * Participação em desafio (public.challenge_participants), só leitura no painel.
 * Chave composta (challenge_id, user_id): não use find/save neste modelo.
 */
class ChallengeParticipant extends SupabaseModel
{
    protected $table = 'challenge_participants';

    protected $primaryKey = 'challenge_id';
}
