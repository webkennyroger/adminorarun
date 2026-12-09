<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Cria o primeiro administrador a partir de ADMIN_EMAIL e ADMIN_PASSWORD (usado pelo contêiner de produção).
 * Idempotente: não faz nada se já existir um administrador, e nunca troca a senha de quem já existe.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('ADMIN_EMAIL')));
        $password = (string) env('ADMIN_PASSWORD');

        if (Profile::where('role', 'admin')->exists()) {
            return;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->command?->warn('Primeiro administrador não criado: defina ADMIN_EMAIL (e-mail válido) e ADMIN_PASSWORD (mínimo de 8 caracteres).');

            return;
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            ['name' => 'Administrador', 'password' => $password, 'email_verified_at' => now()]
        );

        Profile::updateOrCreate(['user_id' => $admin->id], ['role' => 'admin', 'plan' => 'free']);

        $this->command?->info("Administrador criado: {$email}");
    }
}
