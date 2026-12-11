<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->logPath = sys_get_temp_dir().'/client_errors_'.uniqid().'.log';
    config(['logging.channels.client_errors' => [
        'driver' => 'single',
        'path' => $this->logPath,
        'level' => 'error',
    ]]);
    RateLimiter::clear('client-errors');
});

afterEach(function () {
    if (file_exists($this->logPath)) {
        unlink($this->logPath);
    }
});

function clientErrorPayload(array $overrides = []): array
{
    return array_merge([
        'message' => 'Null check operator used on a null value',
        'stack' => "#0 main (package:ora/main.dart:10)\n#1 run (package:ora/run.dart:2)",
        'app_version' => '1.0.3',
        'platform' => 'android',
        'os_version' => '14',
        'screen' => 'HomeScreen',
        'build_mode' => 'release',
    ], $overrides);
}

test('o canal client_errors grava em arquivo diário com retenção de 14 dias', function () {
    $channel = (require base_path('config/logging.php'))['channels']['client_errors'];

    expect($channel['driver'])->toBe('daily')
        ->and($channel['days'])->toBe(14)
        ->and($channel['path'])->toEndWith('client_errors.log');
});

test('aceita o erro sem autenticação e responde 204', function () {
    $this->postJson('/api/client-errors', clientErrorPayload())->assertNoContent();

    $log = file_get_contents($this->logPath);
    expect($log)->toContain('Null check operator used on a null value')
        ->and($log)->toContain('"app_version":"1.0.3"')
        ->and($log)->toContain('"platform":"android"')
        ->and($log)->toContain('"user_id":null');
});

test('com token válido grava só o id do usuário, sem dados pessoais', function () {
    $user = User::factory()->create(['email' => 'pessoa@example.com']);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/client-errors', clientErrorPayload())
        ->assertNoContent();

    $log = file_get_contents($this->logPath);
    expect($log)->toContain('"user_id":'.$user->id)
        ->and($log)->not->toContain('pessoa@example.com')
        ->and($log)->not->toContain($user->name)
        ->and($log)->not->toContain('127.0.0.1');
});

test('token inválido não impede o envio', function () {
    $this->withHeader('Authorization', 'Bearer token-invalido')
        ->postJson('/api/client-errors', clientErrorPayload())
        ->assertNoContent();

    expect(file_get_contents($this->logPath))->toContain('"user_id":null');
});

test('exige a mensagem e valida os campos', function () {
    $this->postJson('/api/client-errors', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);

    $this->postJson('/api/client-errors', clientErrorPayload(['build_mode' => 'x']))
        ->assertJsonValidationErrors(['build_mode']);

    $this->postJson('/api/client-errors', clientErrorPayload(['stack' => ['a']]))
        ->assertJsonValidationErrors(['stack']);

    $this->postJson('/api/client-errors', clientErrorPayload(['platform' => str_repeat('a', 33)]))
        ->assertJsonValidationErrors(['platform']);

    $this->postJson('/api/client-errors', clientErrorPayload(['message' => str_repeat('a', 5001)]))
        ->assertJsonValidationErrors(['message']);

    expect(file_exists($this->logPath))->toBeFalse();
});

test('trunca mensagem em 1000 e stack em 8000 caracteres', function () {
    $this->postJson('/api/client-errors', clientErrorPayload([
        'message' => str_repeat('m', 2000),
        'stack' => str_repeat('s', 12000),
    ]))->assertNoContent();

    $log = file_get_contents($this->logPath);
    expect(substr_count($log, 'm'))->toBeGreaterThanOrEqual(1000)
        ->and($log)->toContain(str_repeat('m', 1000))
        ->and($log)->not->toContain(str_repeat('m', 1001))
        ->and($log)->toContain(str_repeat('s', 8000))
        ->and($log)->not->toContain(str_repeat('s', 8001));
});

test('descarta campos extras', function () {
    $this->postJson('/api/client-errors', clientErrorPayload([
        'email' => 'vazado@example.com',
        'token' => 'segredo-xyz',
    ]))->assertNoContent();

    $log = file_get_contents($this->logPath);
    expect($log)->not->toContain('vazado@example.com')
        ->and($log)->not->toContain('segredo-xyz');
});

test('limita a 10 envios por minuto por IP', function () {
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/client-errors', clientErrorPayload())->assertNoContent();
    }

    $this->postJson('/api/client-errors', clientErrorPayload())
        ->assertTooManyRequests()
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['message']);
});
