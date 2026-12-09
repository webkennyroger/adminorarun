<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

test('it creates the first administrator from the environment', function () {
    config(['admin.email' => 'Primeiro@Example.com', 'admin.password' => 'senha-segura-123']);

    $this->seed(AdminSeeder::class);

    $admin = User::firstWhere('email', 'primeiro@example.com');
    expect($admin)->not->toBeNull()
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('senha-segura-123', $admin->password))->toBeTrue()
        ->and($admin->password)->not->toBe('senha-segura-123');
});

test('it does nothing when an administrator already exists', function () {
    User::factory()->create(['email' => 'existente@example.com']);
    config(['admin.email' => 'novo@example.com', 'admin.password' => 'senha-segura-123']);

    $this->seed(AdminSeeder::class);

    expect(User::count())->toBe(1)
        ->and(User::where('email', 'novo@example.com')->exists())->toBeFalse();
});

test('a manager does not count as an administrator', function () {
    User::factory()->manager()->create();
    config(['admin.email' => 'novo@example.com', 'admin.password' => 'senha-segura-123']);

    $this->seed(AdminSeeder::class);

    expect(User::where('email', 'novo@example.com')->exists())->toBeTrue();
});

test('it creates nothing without valid credentials', function (?string $email, ?string $password) {
    config(['admin.email' => $email, 'admin.password' => $password]);

    $this->seed(AdminSeeder::class);

    expect(User::count())->toBe(0);
})->with([
    'no variables' => [null, null],
    'no password' => ['admin@example.com', null],
    'short password' => ['admin@example.com', '1234'],
    'invalid email' => ['not-an-email', 'senha-segura-123'],
]);

test('it never writes the password to the log or the output', function () {
    Log::spy();
    config(['admin.email' => 'admin@example.com', 'admin.password' => 'senha-super-secreta']);

    $this->artisan('db:seed', ['--class' => AdminSeeder::class])
        ->doesntExpectOutputToContain('senha-super-secreta')
        ->assertSuccessful();

    Log::shouldNotHaveReceived('info');
});

test('the default seeder runs the administrator seeder', function () {
    config(['admin.email' => 'admin@example.com', 'admin.password' => 'senha-segura-123']);

    $this->artisan('db:seed')->assertSuccessful();

    expect(User::where('email', 'admin@example.com')->exists())->toBeTrue();
});
