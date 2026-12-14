<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $fillable = [
        'name',
        'slug',
        'color',
    ];

    /** Cores de esportes que ainda não têm uma categoria cadastrada (clubes usam "Trilha", por exemplo). */
    private const FALLBACK_COLORS = ['trilha' => 'emerald', 'outros' => 'zinc'];

    /**
     * Cor da categoria pelo nome (ex.: "Corrida" -> red), para etiquetas fora da tela de desafios (clubes,
     * segmentos). Sem categoria com esse nome, usa a cor padrão do esporte ou zinc. Uma consulta por requisição.
     */
    public static function colorFor(?string $name): string
    {
        $slug = Str::slug((string) $name);
        $colors = app('category.colors');

        return $colors[$slug] ?? self::FALLBACK_COLORS[$slug] ?? 'zinc';
    }

    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class);
    }
}
