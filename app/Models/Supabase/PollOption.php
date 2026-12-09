<?php

namespace App\Models\Supabase;

/**
 * Opção de enquete (public.poll_options); votes_count é mantido por trigger a partir de poll_votes.
 */
class PollOption extends SupabaseModel
{
    protected $table = 'poll_options';
}
