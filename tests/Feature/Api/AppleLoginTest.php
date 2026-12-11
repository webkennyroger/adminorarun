<?php

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * O token é assinado aqui com um par RSA gerado no próprio teste; o endpoint de chaves da Apple
 * (appleid.apple.com/auth/keys) é simulado devolvendo a chave pública desse par.
 */
function appleKeyPair(): array
{
    $options = ['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048];
    $resource = openssl_pkey_new($options);

    if ($resource === false) {
        // Ambientes (ex.: Windows) com OPENSSL_CONF apontando para um arquivo que não existe.
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]\ndistinguished_name=req_dn\n[req_dn]\n");
        $options['config'] = $config;
        $resource = openssl_pkey_new($options);
    }

    openssl_pkey_export($resource, $privatePem, null, array_intersect_key($options, ['config' => 1]));
    $details = openssl_pkey_get_details($resource);

    return [
        'private' => $privatePem,
        'jwk' => [
            'kty' => 'RSA',
            'kid' => 'test-kid',
            'use' => 'sig',
            'alg' => 'RS256',
            'n' => rtrim(strtr(base64_encode($details['rsa']['n']), '+/', '-_'), '='),
            'e' => rtrim(strtr(base64_encode($details['rsa']['e']), '+/', '-_'), '='),
        ],
    ];
}

function fakeAppleKeys(array $jwk): void
{
    Http::fake(['appleid.apple.com/auth/keys' => Http::response(['keys' => [$jwk]], 200)]);
}

function appleToken(string $privatePem, array $overrides = []): string
{
    $payload = array_merge([
        'iss' => 'https://appleid.apple.com',
        'aud' => 'br.com.orarun.app',
        'sub' => '001234.apple.sub',
        'iat' => time() - 10,
        'exp' => time() + 600,
        'email' => 'corredor@example.com',
        'email_verified' => 'true',
    ], $overrides);

    return JWT::encode($payload, $privatePem, 'RS256', 'test-kid');
}

beforeEach(function () {
    config(['services.apple.client_id' => 'br.com.orarun.app']);
    Cache::flush();
    $this->keys = appleKeyPair();
    fakeAppleKeys($this->keys['jwk']);
});

test('a valid token creates the account and signs in', function () {
    $response = $this->postJson('/api/auth/apple', [
        'identity_token' => appleToken($this->keys['private']),
        'name' => 'Ana Corredora',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'corredor@example.com')
        ->assertJsonPath('user.name', 'Ana Corredora');

    $this->assertDatabaseHas('users', ['email' => 'corredor@example.com', 'apple_id' => '001234.apple.sub']);
    expect(User::where('apple_id', '001234.apple.sub')->first()->email_verified_at)->not->toBeNull();

    $me = $this->withHeader('Authorization', 'Bearer '.$response->json('access_token'))->getJson('/api/user');
    $me->assertOk()->assertJsonPath('email', 'corredor@example.com');
});

test('without a name the account is called Usuário and a private relay e-mail is accepted', function () {
    $token = appleToken($this->keys['private'], ['email' => 'abc123@privaterelay.appleid.com', 'email_verified' => true, 'sub' => 'sub-relay']);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])
        ->assertOk()
        ->assertJsonPath('user.name', 'Usuário')
        ->assertJsonPath('user.email', 'abc123@privaterelay.appleid.com');
});

test('a returning user is found by apple_id even when the token has no e-mail', function () {
    $user = User::factory()->create(['apple_id' => '001234.apple.sub']);

    $token = appleToken($this->keys['private'], ['email' => null]);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);

    expect(User::count())->toBe(1);
});

test('a suspended account cannot sign in with Apple', function () {
    $user = User::factory()->create(['apple_id' => '001234.apple.sub']);
    $user->suspend();

    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($this->keys['private'])])
        ->assertStatus(403)
        ->assertJsonPath('error', 'account_suspended');

    expect($user->tokens()->count())->toBe(0);
});

test('an existing account with the same verified e-mail is linked, not duplicated', function () {
    $user = User::factory()->create(['email' => 'corredor@example.com']);

    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($this->keys['private'])])
        ->assertOk()
        ->assertJsonPath('user.id', $user->id);

    expect($user->fresh()->apple_id)->toBe('001234.apple.sub');
    expect(User::count())->toBe(1);
});

test('an existing account is not linked when the e-mail is not verified', function () {
    $user = User::factory()->create(['email' => 'corredor@example.com']);

    $token = appleToken($this->keys['private'], ['email_verified' => 'false']);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])
        ->assertStatus(401)
        ->assertJsonPath('error', 'apple_auth_failed');

    expect($user->fresh()->apple_id)->toBeNull();
});

test('an account already linked to another apple id is not taken over by e-mail', function () {
    $user = User::factory()->create(['email' => 'corredor@example.com', 'apple_id' => 'outra-conta']);

    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($this->keys['private'])])
        ->assertStatus(401);

    expect($user->fresh()->apple_id)->toBe('outra-conta');
});

test('rejects a token for another audience', function () {
    $token = appleToken($this->keys['private'], ['aud' => 'outro.app']);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])
        ->assertStatus(401)
        ->assertJsonPath('error', 'apple_auth_failed');

    expect(User::count())->toBe(0);
});

test('rejects a token from another issuer', function () {
    $token = appleToken($this->keys['private'], ['iss' => 'https://evil.example.com']);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('rejects an expired token', function () {
    $token = appleToken($this->keys['private'], ['iat' => time() - 7200, 'exp' => time() - 3600]);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('rejects a token without sub', function () {
    $token = appleToken($this->keys['private'], ['sub' => null]);

    $this->postJson('/api/auth/apple', ['identity_token' => $token])->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('rejects a token signed with another key', function () {
    $other = appleKeyPair();

    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($other['private'])])
        ->assertStatus(401)
        ->assertJsonPath('error', 'apple_auth_failed');

    expect(User::count())->toBe(0);
});

test('rejects a token whose signature was tampered with', function () {
    [$header, $payload, $signature] = explode('.', appleToken($this->keys['private']));
    $forged = rtrim(strtr(base64_encode(json_encode([
        'iss' => 'https://appleid.apple.com', 'aud' => 'br.com.orarun.app', 'sub' => 'invasor',
        'exp' => time() + 600, 'email' => 'invasor@example.com', 'email_verified' => 'true',
    ])), '+/', '-_'), '=');

    $this->postJson('/api/auth/apple', ['identity_token' => "{$header}.{$forged}.{$signature}"])->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('rejects an HS256 token signed with the public key as secret', function () {
    $token = JWT::encode([
        'iss' => 'https://appleid.apple.com', 'aud' => 'br.com.orarun.app', 'sub' => 'x',
        'exp' => time() + 600, 'email' => 'x@example.com', 'email_verified' => 'true',
    ], str_repeat('k', 32), 'HS256', 'test-kid');

    $this->postJson('/api/auth/apple', ['identity_token' => $token])->assertStatus(401);

    expect(User::count())->toBe(0);
});

test('refuses to work when APPLE_CLIENT_ID is not configured and logs it', function () {
    config(['services.apple.client_id' => null]);
    Log::spy();

    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($this->keys['private'])])
        ->assertStatus(401)
        ->assertJsonPath('error', 'apple_auth_failed');

    Log::shouldHaveReceived('error')->once();
    expect(User::count())->toBe(0);
    Http::assertNothingSent();
});

test('the identity token is required and a garbage token gets the generic error', function () {
    $this->postJson('/api/auth/apple', [])->assertStatus(422);

    $this->postJson('/api/auth/apple', ['identity_token' => 'lixo'])
        ->assertStatus(401)
        ->assertJsonPath('error', 'apple_auth_failed');
});

test('the Apple public keys are cached and not fetched on every login', function () {
    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($this->keys['private'])])->assertOk();
    $this->postJson('/api/auth/apple', ['identity_token' => appleToken($this->keys['private'], ['sub' => 'outro', 'email' => 'outro@example.com'])])->assertOk();

    Http::assertSentCount(1);
});

test('a token with an unknown kid triggers at most one key refresh in five minutes', function () {
    $stranger = appleKeyPair();
    $token = JWT::encode(['sub' => 'x', 'exp' => time() + 600], $stranger['private'], 'RS256', 'kid-desconhecido');

    $this->postJson('/api/auth/apple', ['identity_token' => $token])->assertStatus(401);
    $this->postJson('/api/auth/apple', ['identity_token' => $token])->assertStatus(401);

    // 1 busca inicial + 1 renovação; a segunda tentativa não gera nova requisição à Apple.
    Http::assertSentCount(2);
});

test('an Apple account deletes itself confirming by e-mail, like a Google account', function () {
    $user = User::factory()->create(['email' => 'corredor@example.com', 'apple_id' => 'sub-1']);
    $user->forceFill(['password' => str()->random(24)])->save();
    $this->actingAs($user, 'sanctum');

    $this->deleteJson('/api/user', ['email' => 'errado@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->deleteJson('/api/user', ['email' => 'Corredor@Example.com'])->assertOk();

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});
