<?php

namespace App\Models\Supabase;

/**
 * Post ou enquete do app (public.posts, type = post|poll).
 */
class Post extends SupabaseModel
{
    protected $table = 'posts';

    public function options()
    {
        return $this->hasMany(PollOption::class, 'post_id')->orderBy('position');
    }

    protected function casts(): array
    {
        return [
            'media_paths' => PostgresArray::class,
            'poll_expires_at' => 'datetime',
            'is_multiple' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
