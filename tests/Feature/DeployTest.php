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
