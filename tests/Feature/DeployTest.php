<?php

use Illuminate\Http\Middleware\TrustProxies;

afterEach(function () {
    putenv('TRUSTED_PROXIES');
    unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
    TrustProxies::flushState();
});

/**
 * Sobe uma nova aplicação com TRUSTED_PROXIES definido (o bootstrap lê a variável ao montar o app).
 */
function bootWithTrustedProxies(?string $value): void
{
    if ($value === null) {
        putenv('TRUSTED_PROXIES');
        unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
    } else {
        putenv("TRUSTED_PROXIES={$value}");
        $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = $value;
    }

    TrustProxies::flushState();
    test()->refreshApplication();
}

test('the health check answers', function () {
    $this->get('/up')->assertOk();
});

test('behind a trusted proxy the panel sees the original https request', function () {
    bootWithTrustedProxies('*');

    $this->get('/up', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'orarun.example.test'])->assertOk();

    $request = request();
    expect($request->isSecure())->toBeTrue()
        ->and($request->getHost())->toBe('orarun.example.test');
});

test('forwarded headers are ignored when no proxy is trusted', function () {
    bootWithTrustedProxies(null);

    $this->get('/up', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'evil.example.test'])->assertOk();

    $request = request();
    expect($request->isSecure())->toBeFalse()
        ->and($request->getHost())->not->toBe('evil.example.test');
});

test('forwarded headers are ignored for a caller outside the trusted list', function () {
    bootWithTrustedProxies('10.0.0.1');

    $this->get('/up', ['X-Forwarded-Proto' => 'https'])->assertOk();

    expect(request()->isSecure())->toBeFalse();
});

test('the production env example is safe and complete', function () {
    $example = file_get_contents(base_path('.env.docker.example'));
    $values = [];
    foreach (preg_split('/\R/', $example) as $line) {
        if (preg_match('/^([A-Z0-9_]+)=(.*)$/', $line, $m)) {
            $values[$m[1]] = trim($m[2], "\"'");
        }
    }

    expect($values)->toHaveKeys([
        'APP_KEY', 'APP_URL', 'TRUSTED_PROXIES', 'DB_DATABASE', 'ADMIN_EMAIL', 'ADMIN_PASSWORD',
    ])
        ->and($values['APP_ENV'])->toBe('production')
        ->and($values['APP_DEBUG'])->toBe('false')
        ->and($values['APP_URL'])->toStartWith('https://')
        ->and($values['LOG_CHANNEL'])->toBe('stderr');

    // Nenhum segredo no exemplo.
    foreach (['APP_KEY', 'ADMIN_EMAIL', 'ADMIN_PASSWORD'] as $secret) {
        expect($values[$secret])->toBe('');
    }
});

test('the sqlite connection uses WAL, a busy timeout and synchronous NORMAL by default', function () {
    $sqlite = require config_path('database.php');
    $sqlite = $sqlite['connections']['sqlite'];

    expect($sqlite['journal_mode'])->toBe('WAL')
        ->and((int) $sqlite['busy_timeout'])->toBe(5000)
        ->and($sqlite['synchronous'])->toBe('NORMAL');
});

test('the sqlite backup, media backup and restore scripts round-trip fake data', function () {
    $probe = new Symfony\Component\Process\Process(['bash', '-c', 'command -v php && command -v tar']);
    $probe->run();
    if (! $probe->isSuccessful()) {
        $this->markTestSkipped('bash com php e tar não disponível.');
    }

    $process = new Symfony\Component\Process\Process(['bash', base_path('scripts/test-backup-restore.sh')]);
    $process->setTimeout(120)->run();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());
});
