<?php

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function withAdminEnv(?string $email, ?string $password): void
{
    foreach (['ADMIN_EMAIL' => $email, 'ADMIN_PASSWORD' => $password] as $key => $value) {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv("$key=$value");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }
}

afterEach(fn () => withAdminEnv(null, null));

test('creates the first administrator from ADMIN_EMAIL and ADMIN_PASSWORD', function () {
    withAdminEnv('Dono@Exemplo.com', 'uma-senha-forte-1');

    $this->seed(AdminSeeder::class);

    $user = User::where('email', 'dono@exemplo.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->isAdmin())->toBeTrue()
        ->and(password_verify('uma-senha-forte-1', $user->password))->toBeTrue();
});

test('does nothing when an administrator already exists', function () {
    $existing = User::factory()->create();
    Profile::create(['user_id' => $existing->id, 'role' => 'admin', 'plan' => 'free']);
    withAdminEnv('outro@exemplo.com', 'uma-senha-forte-1');

    $this->seed(AdminSeeder::class);

    expect(User::where('email', 'outro@exemplo.com')->exists())->toBeFalse();
});

test('refuses an invalid e-mail or a short password', function () {
    withAdminEnv('nao-e-email', 'uma-senha-forte-1');
    $this->seed(AdminSeeder::class);
    withAdminEnv('ok@exemplo.com', 'curta');
    $this->seed(AdminSeeder::class);

    expect(User::count())->toBe(0);
});
