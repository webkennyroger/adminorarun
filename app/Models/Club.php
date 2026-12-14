<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Club extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $fillable = [
        'name',
        'description',
        'city',
        'state',
        'image',
        'avatar',
        'category',
        'is_public',
        'creator_id',
        'creator_name',
        'members_count',
        'followers_count',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'members_count' => 'integer',
        'followers_count' => 'integer',
    ];

    /**
     * O painel grava capa e avatar como caminho no disco público ("clubs/x.jpg"), mas o app só entende URL
     * (http) ou asset. Na API (JSON) o caminho vira URL absoluta; o atributo no banco e o painel não mudam.
     */
    public static function publicMediaUrl(?string $value): ?string
    {
        if ($value === null || $value === '' || str_starts_with($value, 'http') || str_starts_with($value, 'assets/')) {
            return $value;
        }

        return asset('storage/'.ltrim($value, '/'));
    }

    public function toArray(): array
    {
        $data = parent::toArray();

        foreach (['image', 'avatar'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = self::publicMediaUrl($data[$field]);
            }
        }

        return $data;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'club_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(ClubJoinRequest::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ClubEvent::class);
    }

    /**
     * Clubes públicos para todos; privados só para membros, para o criador e para admin do sistema.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('is_public', true)
            ->orWhere('creator_id', $user->id)
            ->orWhereHas('members', fn ($m) => $m->where('users.id', $user->id)));
    }

    /** O usuário pode ver os dados do clube (lista de membros, detalhes completos)? */
    public function isVisibleTo(User $user): bool
    {
        return $this->is_public
            || $user->isAdmin()
            || (string) $this->creator_id === (string) $user->id
            || $this->isMember($user->id);
    }

    /** Criador ou administrador do clube (e admin do sistema) decidem as solicitações de entrada. */
    public function canModerate(User $user): bool
    {
        return $user->isAdmin()
            || (string) $this->creator_id === (string) $user->id
            || in_array($this->getMemberRole($user->id), ['creator', 'admin'], true);
    }

    public function isMember($userId): bool
    {
        return $this->members()->where('user_id', $userId)->exists();
    }

    public function getMemberRole($userId): ?string
    {
        $pivot = $this->members()->where('user_id', $userId)->first();

        return $pivot?->pivot?->role;
    }
}
