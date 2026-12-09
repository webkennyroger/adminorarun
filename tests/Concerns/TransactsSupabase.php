<?php

namespace Tests\Concerns;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Testes que usam o banco do app (Supabase local): tudo roda dentro de uma transação da conexão
 * `supabase`, desfeita no fim, então nada fica no banco. Os dados entram por SQL direto.
 */
trait TransactsSupabase
{
    protected function setUpTransactsSupabase(): void
    {
        DB::connection('supabase')->beginTransaction();

        $this->beforeApplicationDestroyed(function () {
            $connection = DB::connection('supabase');
            while ($connection->transactionLevel() > 0) {
                $connection->rollBack();
            }
        });
    }

    protected function supabase(): Connection
    {
        return DB::connection('supabase');
    }

    /** Administrador do painel (banco sqlite). */
    protected function adminUser(): User
    {
        $admin = User::factory()->create();
        $admin->profile()->update(['role' => 'admin']);

        return $admin;
    }

    /** Gerente: passa pelo middleware do grupo de rotas, mas não administra o catálogo. */
    protected function managerUser(): User
    {
        $manager = User::factory()->create();
        $manager->profile()->update(['role' => 'manager']);

        return $manager;
    }

    /** Usuário do app: um insert em auth.users cria o perfil por trigger. Devolve o uuid. */
    protected function appUser(string $name = 'Atleta Teste'): string
    {
        $id = (string) Str::uuid();

        $this->supabase()->table('auth.users')->insert([
            'id' => $id,
            'email' => $id.'@teste.local',
            'raw_user_meta_data' => json_encode(['name' => $name]),
        ]);

        return $id;
    }

    /** Categoria de desafio (catálogo). Devolve o id. */
    protected function challengeCategory(string $name, ?string $slug = null, string $color = 'zinc'): int
    {
        return (int) $this->supabase()->table('challenge_categories')->insertGetId([
            'name' => $name,
            'slug' => $slug ?? Str::slug($name),
            'color' => $color,
        ]);
    }
}
