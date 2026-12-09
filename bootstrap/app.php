<?php

use App\Http\Middleware\CheckAdminOrManager;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Atrás do Caddy compartilhado (HTTPS): confia nos cabeçalhos X-Forwarded-*. Defina TRUSTED_PROXIES
        // (ex.: '*' ou uma lista de IPs/CIDRs); sem a variável nenhum proxy é confiável.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));

        $middleware->alias([
            'check.admin.or.manager' => CheckAdminOrManager::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
