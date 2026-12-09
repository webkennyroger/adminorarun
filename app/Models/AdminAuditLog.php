<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ação feita por um administrador no painel (banco sqlite do painel, nunca no Supabase).
 */
class AdminAuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
