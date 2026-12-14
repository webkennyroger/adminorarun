<?php

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\Hash;

test('there is no login shortcut in the local environment', function () {
    config(['app.env' => 'local']);

    $admin = User::factory()->create(['email' => 'chefe@example.com']);
    $admin->profile()->update(['role' => 'admin']);
    $user = User::factory()->create(['email' => 'corredor@example.com']);

    // Senha errada para uma conta existente não entra, mesmo em local.
    $this->postJson('/api/login', ['email' => 'corredor@example.com', 'password' => 'qualquer-coisa'])
        ->assertUnprocessable();

    // O antigo atalho admin@dev.com não existe mais.
    $this->postJson('/api/login', ['email' => 'admin@dev.com', 'password' => 'qualquer-coisa'])
        ->assertUnprocessable();

    expect($user->tokens()->count())->toBe(0)->and($admin->tokens()->count())->toBe(0);
});

test('login with the correct password still works', function () {
    $user = User::factory()->create(['email' => 'corredor@example.com']);

    $this->postJson('/api/login', ['email' => 'corredor@example.com', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonStructure(['access_token']);
});

test('suspend() stores the status and revokes every token', function () {
    $user = User::factory()->create();
    $user->createToken('a');
    $user->createToken('b');

    $user->suspend();

    expect($user->fresh()->profile->status)->toBe('banned')
        ->and($user->tokens()->count())->toBe(0)
        ->and($user->fresh()->isSuspended())->toBeTrue();
});

test('suspend() works for a user without a profile', function () {
    $user = User::factory()->create();
    Profile::where('user_id', $user->id)->delete();

    $user->fresh()->suspend();

    expect(Profile::where('user_id', $user->id)->value('status'))->toBe('banned');
});

test('a banned user cannot log in with the right password', function () {
    $user = User::factory()->create(['email' => 'banido@example.com']);
    $user->suspend();

    $this->postJson('/api/login', ['email' => 'banido@example.com', 'password' => 'password'])
        ->assertForbidden()
        ->assertJsonPath('message', fn ($m) => str_starts_with($m, 'Conta suspensa'));

    expect($user->tokens()->count())->toBe(0);
});

test('a token that survives a ban is refused by the api', function (string $status) {
    $user = User::factory()->create();
    $token = $user->createToken('app')->plainTextToken;
    $user->profile->update(['status' => $status]);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/user')
        ->assertForbidden()
        ->assertJsonPath('error', 'account_suspended');
})->with(['banned', 'suspended', 'inactive']);

test('an active user keeps using the api', function () {
    $user = User::factory()->create();
    $token = $user->createToken('app')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/user')->assertOk();
});

test('the super admin only counts with a verified e-mail', function () {
    config(['app.super_admin_email' => 'dono@example.com']);

    $unverified = User::factory()->unverified()->create(['email' => 'dono@example.com']);
    expect($unverified->isSuperAdmin())->toBeFalse()->and($unverified->isAdmin())->toBeFalse();

    $unverified->forceFill(['email_verified_at' => now()])->save();
    expect($unverified->isSuperAdmin())->toBeTrue()->and($unverified->isAdmin())->toBeTrue();

    expect(User::factory()->create(['email' => 'outro@example.com'])->isSuperAdmin())->toBeFalse();
});

test('the default super admin is the verified orarunbr e-mail and the old one is a regular account', function () {
    expect(config('app.super_admin_email'))->toBe('orarunbr@gmail.com');

    $owner = User::factory()->create(['email' => 'orarunbr@gmail.com']);
    $old = User::factory()->create(['email' => 'webkennyroger@gmail.com']);

    expect($owner->isSuperAdmin())->toBeTrue()->and($owner->isAdmin())->toBeTrue()
        ->and($old->isSuperAdmin())->toBeFalse()->and($old->isAdmin())->toBeFalse();
});

test('public registration refuses the super admin e-mail', function () {
    config(['app.super_admin_email' => 'dono@example.com']);

    $this->postJson('/api/register', [
        'name' => 'Intruso',
        'email' => ' Dono@Example.com',
        'password' => 'senha-forte-1',
        'password_confirmation' => 'senha-forte-1',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    expect(User::where('email', 'like', '%dono@example.com')->exists())->toBeFalse();
});

test('the admin seeder verifies the e-mail of the administrator', function () {
    putenv('ADMIN_EMAIL=dono@example.com');
    putenv('ADMIN_PASSWORD=uma-senha-forte-1');
    $_ENV['ADMIN_EMAIL'] = $_SERVER['ADMIN_EMAIL'] = 'dono@example.com';
    $_ENV['ADMIN_PASSWORD'] = $_SERVER['ADMIN_PASSWORD'] = 'uma-senha-forte-1';

    // Conta cadastrada antes por terceiros, sem verificação e com outra senha.
    User::factory()->unverified()->create(['email' => 'dono@example.com', 'password' => 'senha-do-intruso']);

    $this->seed(AdminSeeder::class);

    $user = User::where('email', 'dono@example.com')->first();
    expect($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('uma-senha-forte-1', $user->password))->toBeTrue()
        ->and(Hash::check('senha-do-intruso', $user->password))->toBeFalse()
        ->and($user->isAdmin())->toBeTrue();

    foreach (['ADMIN_EMAIL', 'ADMIN_PASSWORD'] as $key) {
        putenv($key);
        unset($_ENV[$key], $_SERVER[$key]);
    }
});
