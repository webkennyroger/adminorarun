<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barra na API quem teve a conta banida, suspensa ou desativada (profile.status), mesmo que ainda tenha um token.
 */
class EnsureUserIsActive
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isSuspended()) {
            return response()->json([
                'message' => 'Conta suspensa. Entre em contato com o suporte.',
                'error' => 'account_suspended',
            ], 403);
        }

        return $next($request);
    }
}
