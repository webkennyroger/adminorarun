<?php

namespace Tests\Support;

/**
 * Testes que tocam o banco do app (Supabase local, porta 54322): tudo roda dentro de uma transação na conexão
 * `supabase`, desfeita no fim do teste, então nada fica gravado. Dados de teste entram por SQL direto.
 */
trait SupabaseTransaction
{
    public function setUpSupabaseTransaction(): void
    {
        $database = $this->app->make('db');
        $database->connection('supabase')->beginTransaction();

        $this->beforeApplicationDestroyed(function () use ($database) {
            $connection = $database->connection('supabase');

            while ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        });
    }
}
