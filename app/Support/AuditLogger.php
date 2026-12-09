<?php

namespace App\Support;

use App\Models\AdminAuditLog;

/**
 * Registra toda ação de escrita do administrador sobre os dados do app.
 */
class AuditLogger
{
    /**
     * @param  string  $action  ex.: 'user.suspend', 'report.resolve', 'post.remove'
     * @param  string  $targetType  ex.: 'user', 'post', 'club'
     * @param  array<string, mixed>  $details
     */
    public static function record(string $action, string $targetType, string|int $targetId, array $details = []): AdminAuditLog
    {
        return AdminAuditLog::create([
            'admin_id' => auth()->id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => (string) $targetId,
            'details' => $details ?: null,
            'created_at' => now(),
        ]);
    }
}
