<?php

namespace App\Models\Supabase;

use App\Support\SupabaseStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Usuário do app Ora: public.profiles + e-mail de auth.users + estado da conta (private.account_flags).
 *
 * A conta é suspensa/reativada pelo painel só pelo status em account_flags; o banco espelha em
 * auth.users.banned_until por trigger (ver supabase/CONVENCOES.md, seção 14, no repositório do app).
 */
class AppUser extends SupabaseModel
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_BANNED = 'banned';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => 'Ativa',
        self::STATUS_INACTIVE => 'Inativa',
        self::STATUS_BANNED => 'Suspensa',
    ];

    protected $table = 'profiles';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'last_sign_in_at' => 'datetime',
        ];
    }

    /** Junta e-mail, último acesso e estado da conta ao perfil. */
    public function scopeWithAccount(Builder $query): Builder
    {
        return $query
            ->join('private.admin_auth_users as u', 'u.id', '=', 'profiles.id')
            ->leftJoin('private.account_flags as f', 'f.user_id', '=', 'profiles.id')
            ->select([
                'profiles.*',
                'u.email',
                'u.last_sign_in_at',
                'f.status as account_status',
                'f.role as account_role',
            ]);
    }

    /** Busca por nome, sobrenome, apelido ou e-mail (o termo não é interpretado como padrão LIKE). */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%'.addcslashes($term, '\%_').'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->whereRaw("concat_ws(' ', profiles.name, profiles.last_name) ilike ?", [$like])
                ->orWhereRaw('profiles.nickname::text ilike ?', [$like])
                ->orWhere('u.email', 'ilike', $like);
        });
    }

    public function scopeWithAccountStatus(Builder $query, ?string $status): Builder
    {
        return in_array($status, array_keys(self::STATUS_LABELS), true)
            ? $query->where('f.status', $status)
            : $query;
    }

    public function fullName(): string
    {
        return trim($this->name.' '.($this->last_name ?? ''));
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_external_url ?: SupabaseStorage::publicUrl('avatars', $this->avatar_path);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->account_status] ?? 'Sem registro';
    }

    public function isSuspended(): bool
    {
        return $this->account_status === self::STATUS_BANNED;
    }

    /**
     * Altera o estado da conta. O painel só escreve em account_flags; devolve false se a conta
     * não tem linha lá (nada é criado às escondidas).
     */
    public static function changeStatus(string $userId, string $status): bool
    {
        return DB::connection('supabase')
            ->table('private.account_flags')
            ->where('user_id', $userId)
            ->update(['status' => $status]) > 0;
    }
}
