<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PasswordResetSeeder extends Seeder
{
    public function run()
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('PasswordResetSeeder não pode rodar em produção: redefine a senha de uma conta para um valor fraco e conhecido.');
        }

        $email = config('app.super_admin_email');
        $user = User::where('email', $email)->first();

        if ($user) {
            $user->password = Hash::make('12345678');
            $user->save();
            $this->command->info("Password for $email reset to: 12345678");
        } else {
            $this->command->error("User $email not found!");
        }
    }
}
