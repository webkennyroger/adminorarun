<?php

namespace App\Models\Supabase;

/**
 * Story (public.stories); mídia no bucket público `stories`.
 */
class Story extends SupabaseModel
{
    protected $table = 'stories';

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
