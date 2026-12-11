<?php

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Http;

/**
 * Estes testes simulam exatamente o que o app mobile faz: enviar um
 * id_token real do Google para /api/auth/google. Não temos (nem devemos
 * ter) uma senha real de Gmail para testar isso ao vivo — em vez disso,
 * simulamos a resposta que o endpoint oficial do Google
 * (oauth2.googleapis.com/tokeninfo) devolveria para um token válido,
 * exercitando o mesmo código que roda em produção a partir desse ponto.
 */
function fakeGoogleTokenInfo(string $email, string $name, string $sub = 'google-sub-123', array $overrides = []): void
{
    config(['services.google.client_id' => 'test-client-id']);

    Http::fake([
        'oauth2.googleapis.com/tokeninfo*' => Http::response(array_merge([
            'iss' => 'https://accounts.google.com',
            'email' => $email,
            'email_verified' => 'true',
            'name' => $name,
            'sub' => $sub,
            'picture' => 'https://example.com/avatar.png',
            'aud' => 'test-client-id',
        ], $overrides), 200),
    ]);
}

test('logging in with google using the existing admin email logs into that same admin account', function () {
    $this->seed(UserSeeder::class);

    $admin = User::where('email', 'orarunbr@gmail.com')->first();
    expect($admin)->not->toBeNull();
    expect($admin->isAdmin())->toBeTrue();
    expect($admin->google_id)->toBeNull();

    $countBefore = User::count();

    fakeGoogleTokenInfo('orarunbr@gmail.com', 'Kenny Roger');

    $response = $this->postJson('/api/auth/google', ['id_token' => 'fake-valid-token']);

    $response->assertOk()
        ->assertJsonPath('user.id', $admin->id)
        ->assertJsonPath('user.email', 'orarunbr@gmail.com');

    // No duplicate account was created — same row, now linked to Google.
    expect(User::count())->toBe($countBefore);

    $admin->refresh();
    expect($admin->google_id)->toBe('google-sub-123');
    expect($admin->isAdmin())->toBeTrue();

    // The issued token actually authenticates as this admin for a protected route.
    $token = $response->json('access_token');
    $me = $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/user');
    $me->assertOk()->assertJsonPath('id', $admin->id);
});

test('signing up with google using a brand new email creates a real account', function () {
    $email = 'nova.corredora.google@example.com';
    expect(User::where('email', $email)->exists())->toBeFalse();

    fakeGoogleTokenInfo($email, 'Nova Corredora', 'google-sub-456');

    $response = $this->postJson('/api/auth/google', ['id_token' => 'fake-valid-token']);

    $response->assertOk()
        ->assertJsonPath('user.email', $email)
        ->assertJsonPath('user.name', 'Nova Corredora');

    $this->assertDatabaseHas('users', [
        'email' => $email,
        'google_id' => 'google-sub-456',
    ]);

    $newUser = User::where('email', $email)->first();
    // A brand new Google sign-up gets a regular (non-admin) account.
    expect($newUser->isAdmin())->toBeFalse();

    $token = $response->json('access_token');
    $me = $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/user');
    $me->assertOk()->assertJsonPath('email', $email);
});

test('an invalid google token is rejected', function () {
    config(['services.google.client_id' => 'test-client-id']);

    Http::fake([
        'oauth2.googleapis.com/tokeninfo*' => Http::response(['error' => 'invalid_token'], 400),
    ]);

    $response = $this->postJson('/api/auth/google', ['id_token' => 'not-a-real-token']);

    $response->assertStatus(401)->assertJsonPath('error', 'google_auth_failed');
});

test('a google token issued for another client id is rejected', function () {
    fakeGoogleTokenInfo('alguem@example.com', 'Alguém', overrides: ['aud' => 'outro-app']);

    $this->postJson('/api/auth/google', ['id_token' => 'token'])
        ->assertStatus(401)
        ->assertJsonPath('error', 'google_auth_failed');

    expect(User::where('email', 'alguem@example.com')->exists())->toBeFalse();
});

test('google login is refused when the client id is not configured', function () {
    fakeGoogleTokenInfo('alguem@example.com', 'Alguém');
    config(['services.google.client_id' => null]);

    $this->postJson('/api/auth/google', ['id_token' => 'token'])
        ->assertStatus(500)
        ->assertJsonPath('error', 'google_auth_unavailable');

    Http::assertNothingSent();
    expect(User::where('email', 'alguem@example.com')->exists())->toBeFalse();
});

test('a google token with an unverified e-mail is refused and does not link the existing account', function (mixed $verified) {
    $user = User::factory()->create(['email' => 'existente@example.com']);
    fakeGoogleTokenInfo('existente@example.com', 'Existente', overrides: ['email_verified' => $verified]);

    $this->postJson('/api/auth/google', ['id_token' => 'token'])->assertStatus(401);

    expect($user->fresh()->google_id)->toBeNull();
})->with(['false', false, null]);

test('the old access_token path is gone', function () {
    $this->postJson('/api/auth/google', ['access_token' => 'qualquer'])->assertStatus(422);
});

test('google errors do not leak the exception message to the client', function () {
    config(['services.google.client_id' => 'test-client-id']);
    Http::fake(['oauth2.googleapis.com/tokeninfo*' => fn () => throw new RuntimeException('segredo-interno-xyz')]);

    $response = $this->postJson('/api/auth/google', ['id_token' => 'token'])->assertStatus(401);

    expect($response->getContent())->not->toContain('segredo-interno-xyz');
});

test('a google account already linked to another google id is not reused by e-mail', function () {
    User::factory()->create(['email' => 'vinculada@example.com', 'google_id' => 'sub-original']);
    fakeGoogleTokenInfo('vinculada@example.com', 'Outra', 'sub-diferente');

    $this->postJson('/api/auth/google', ['id_token' => 'token'])->assertStatus(401);
});

test('a banned user cannot log in with google', function () {
    $user = User::factory()->create(['email' => 'banida@example.com']);
    $user->suspend();
    fakeGoogleTokenInfo('banida@example.com', 'Banida');

    $this->postJson('/api/auth/google', ['id_token' => 'token'])
        ->assertForbidden()
        ->assertJsonPath('error', 'account_suspended');

    expect($user->tokens()->count())->toBe(0);
});
