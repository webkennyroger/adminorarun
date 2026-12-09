<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Estado da conta de um usuário do app (private.account_flags).
 *
 * O trigger do banco espelha o status em auth.users.banned_until: conta banida não loga nem renova o token.
 */
class AccountStatus
{
    /**
     * Suspende (status banned) a conta de um usuário comum e registra a ação.
     *
     * @param  array<string, mixed>  $context  ex.: ['report_id' => 12]
     * @return bool false se a conta já estava suspensa
     *
     * @throws RuntimeException se a conta não existe ou é de administrador/moderador
     */
    public static function suspend(string $userId, string $reason, array $context = []): bool
    {
        if (! Str::isUuid($userId)) {
            throw new RuntimeException('Usuário não encontrado.');
        }

        $flags = DB::connection('supabase')->table('private.account_flags')->where('user_id', $userId)->first(['role', 'status']);

        if ($flags === null) {
            throw new RuntimeException('Usuário não encontrado.');
        }

        if ($flags->role !== 'user') {
            throw new RuntimeException('Contas de administradores e moderadores não podem ser suspensas por aqui.');
        }

        if ($flags->status === 'banned') {
            return false;
        }

        DB::connection('supabase')->table('private.account_flags')->where('user_id', $userId)->update(['status' => 'banned']);

        AuditLogger::record('user.suspend', 'user', $userId, ['reason' => $reason, 'previous_status' => $flags->status] + $context);

        return true;
    }
}
