<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dados públicos de autores do app (perfil e estado da conta) para as telas de moderação.
 */
class AuthorLookup
{
    /**
     * @param  iterable<string|null>  $ids  uuids de usuários do app
     * @return array<string, array{id: string, name: string, nickname: ?string, avatar_url: ?string, status: ?string, role: ?string}>
     */
    public static function find(iterable $ids): array
    {
        $ids = collect($ids)
            ->filter(fn ($id) => is_string($id) && Str::isUuid($id))
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        return DB::connection('supabase')->table('profiles as p')
            ->leftJoin('private.account_flags as f', 'f.user_id', '=', 'p.id')
            ->whereIn('p.id', $ids->all())
            ->get(['p.id', 'p.name', 'p.last_name', DB::raw('p.nickname::text as nickname'), 'p.avatar_path', 'p.avatar_external_url', 'f.status', 'f.role'])
            ->mapWithKeys(fn ($row) => [$row->id => [
                'id' => $row->id,
                'name' => trim($row->name.' '.$row->last_name) ?: ($row->nickname ?: 'Sem nome'),
                'nickname' => $row->nickname,
                'avatar_url' => SupabaseStorage::publicUrl('avatars', $row->avatar_path) ?: $row->avatar_external_url,
                'status' => $row->status,
                'role' => $row->role,
            ]])
            ->all();
    }

    /**
     * Nome para exibir; o app apaga o perfil junto com a conta, então o autor pode não existir mais.
     *
     * @param  array<string, array<string, mixed>>  $authors
     */
    public static function label(array $authors, ?string $id): string
    {
        return $authors[$id]['name'] ?? 'Usuário removido';
    }
}
