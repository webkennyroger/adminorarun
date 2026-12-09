<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;

/**
 * Cria o primeiro administrador do painel a partir de ADMIN_EMAIL e ADMIN_PASSWORD.
 *
 * Só age se ainda não existe nenhum administrador; a senha nunca é escrita em log nem na saída.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->command?->info('Já existe um administrador: nada a fazer.');

            return;
        }

        $email = trim((string) config('admin.email'));
        $password = (string) config('admin.password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'min:8']],
        );

        if ($validator->fails()) {
            $this->command?->warn('Primeiro administrador não criado: defina ADMIN_EMAIL (e-mail válido) e ADMIN_PASSWORD (mínimo de 8 caracteres) no ambiente.');

            return;
        }

        $admin = new User(['name' => 'Administrador', 'email' => strtolower($email), 'password' => $password, 'role' => User::ROLE_ADMIN]);
        $admin->email_verified_at = now();
        $admin->save();

        $this->command?->info("Administrador criado: {$admin->email}");
    }
}
