<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsageSeeder;
use Database\Seeders\PasswordResetSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

dataset('weak-password-seeders', [
    'UserSeeder' => [UserSeeder::class],
    'PasswordResetSeeder' => [PasswordResetSeeder::class],
    'DemoUsageSeeder' => [DemoUsageSeeder::class],
    'DatabaseSeeder' => [DatabaseSeeder::class],
]);

test('demo seeders refuse to run in production', function (string $seeder) {
    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => $this->artisan('db:seed', ['--class' => $seeder, '--force' => true])->run())
        ->toThrow(RuntimeException::class, 'não pode rodar em produção');

    expect(User::count())->toBe(0);
})->with('weak-password-seeders');

test('the user seeder still runs outside production', function () {
    $this->seed(UserSeeder::class);

    expect(User::where('email', 'orarunbr@gmail.com')->exists())->toBeTrue();
});
