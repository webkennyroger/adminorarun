<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDocument extends Model
{
    /** Chaves que o app pode sincronizar. */
    public const KEYS = ['shoes', 'goals', 'saved_workouts'];

    /** Tamanho máximo do documento (JSON codificado), em bytes. */
    public const MAX_BYTES = 262144;

    // `updated_at` é a data da versão enviada pelo app (decide o conflito), não a da gravação no servidor.
    public $timestamps = false;

    // Com milissegundos: duas versões no mesmo segundo precisam continuar distintas.
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = [
        'user_id',
        'key',
        'data',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
