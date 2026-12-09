<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Testes que usam o banco do app rodam contra o Supabase local, sempre dentro de uma transação
 * desfeita no fim: nada fica no banco. Usuários de teste entram por SQL (o trigger de signup
 * cria perfil, perfil privado e account_flags).
 */
trait InteractsWithSupabase
{
    protected function setUpInteractsWithSupabase(): void
    {
        DB::connection('supabase')->beginTransaction();

        $this->beforeApplicationDestroyed(function () {
            $connection = DB::connection('supabase');

            while ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        });
    }

    /**
     * Cria um usuário do app e devolve o id (uuid).
     *
     * @param  array{name?: string, last_name?: string, nickname?: string, status?: string, role?: string, last_sign_in_at?: string, created_at?: string}  $attributes
     */
    protected function createAppUser(string $email, array $attributes = []): string
    {
        $db = DB::connection('supabase');
        $id = (string) Str::uuid();

        $db->table('auth.users')->insert([
            'id' => $id,
            'email' => $email,
            'aud' => 'authenticated',
            'role' => 'authenticated',
            'last_sign_in_at' => $attributes['last_sign_in_at'] ?? null,
        ]);

        $profile = array_filter([
            'name' => $attributes['name'] ?? null,
            'last_name' => $attributes['last_name'] ?? null,
            'nickname' => $attributes['nickname'] ?? null,
            'created_at' => $attributes['created_at'] ?? null,
        ], fn ($value) => $value !== null);

        if ($profile !== []) {
            $db->table('profiles')->where('id', $id)->update($profile);
        }

        $flags = array_filter(['status' => $attributes['status'] ?? null, 'role' => $attributes['role'] ?? null]);
        if ($flags !== []) {
            $db->table('private.account_flags')->where('user_id', $id)->update($flags);
        }

        return $id;
    }

    /** Denúncia pendente contra um usuário. */
    protected function createReportAgainst(string $reportedId, ?string $reporterId, string $reason = 'Spam', string $status = 'pending'): int
    {
        return (int) DB::connection('supabase')->table('reports')->insertGetId([
            'reporter_id' => $reporterId,
            'reported_user_id' => $reportedId,
            'target_type' => 'user',
            'target_id' => $reportedId,
            'reason' => $reason,
            'snapshot' => '{}',
            'status' => $status,
        ]);
    }
}
