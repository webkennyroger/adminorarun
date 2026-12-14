<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Entrar com a Apple (iOS). Mesmo contrato do /auth/google: devolve `access_token`, `token_type` e `user`.
 *
 * O app envia o `identity_token` (JWT RS256 assinado pela Apple). Ele é validado aqui: assinatura com as chaves
 * públicas da Apple (JWKS, em cache por 24 h), emissor, audiência (APPLE_CLIENT_ID), expiração e `sub`.
 * A biblioteca firebase/php-jwt já está no composer.lock (dependência do Socialite).
 */
class AppleAuthController extends Controller
{
    private const ISSUER = 'https://appleid.apple.com';

    private const KEYS_URL = 'https://appleid.apple.com/auth/keys';

    private const KEYS_CACHE_KEY = 'apple_auth_jwks';

    private const KEYS_CACHE_SECONDS = 86400;

    private const KEYS_REFRESH_LOCK = 'apple_auth_jwks_refresh';

    private const KEYS_REFRESH_SECONDS = 300;

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'identity_token' => 'required|string|max:8192',
            // A Apple só entrega o nome na primeira autorização, e quem o repassa é o app: dado não confiável,
            // usado apenas como nome de exibição de uma conta nova. O e-mail vem sempre do token assinado.
            'name' => 'nullable|string|max:255',
        ]);

        $clientId = config('services.apple.client_id');

        if (! $clientId) {
            Log::error('Apple Login: APPLE_CLIENT_ID is not configured');

            return $this->failure();
        }

        try {
            $claims = $this->verify($request->input('identity_token'), $clientId);
        } catch (Throwable $e) {
            Log::warning('Apple Login: identity token rejected', ['error' => $e->getMessage()]);

            return $this->failure();
        }

        $sub = $claims['sub'] ?? null;
        $email = isset($claims['email']) && is_string($claims['email']) ? strtolower(trim($claims['email'])) : null;
        $emailVerified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $user = User::where('apple_id', $sub)->first();

        if (! $user) {
            if (! $email) {
                Log::warning('Apple Login: new account without e-mail in the token');

                return $this->failure();
            }

            $user = User::where('email', $email)->first();

            if ($user) {
                // Só vincula uma conta existente quando a Apple garante que o e-mail é do dono do login.
                if (! $emailVerified || $user->apple_id) {
                    Log::warning('Apple Login: refused to link an existing account', ['user_id' => $user->id]);

                    return $this->failure();
                }

                $user->update(['apple_id' => $sub]);
            } else {
                $name = trim((string) $request->input('name'));

                $user = new User([
                    'email' => $email,
                    'name' => $name !== '' ? $name : 'Usuário',
                    'apple_id' => $sub,
                    'password' => Hash::make(str()->random(24)),
                ]);
                // email_verified_at não é atribuível em massa.
                $user->email_verified_at = $emailVerified ? now() : null;
                $user->save();
            }
        }

        if ($user->isSuspended()) {
            return response()->json([
                'message' => 'Conta suspensa. Entre em contato com o suporte.',
                'error' => 'account_suspended',
            ], 403);
        }

        return response()->json([
            'access_token' => $user->createToken('auth_token')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    /**
     * Valida o identity token e devolve as claims.
     *
     * @return array<string, mixed>
     */
    private function verify(string $identityToken, string $clientId): array
    {
        $keys = $this->keys();

        // Chave desconhecida pode ser uma rotação da Apple: renova o JWKS (no máximo a cada 5 minutos).
        if (! isset($keys[$this->keyId($identityToken)])) {
            $keys = $this->keys(refresh: true);
        }

        // JWT::decode confere a assinatura RS256 e a expiração (exp, nbf, iat).
        $claims = (array) JWT::decode($identityToken, $keys);

        if (($claims['iss'] ?? null) !== self::ISSUER) {
            throw new RuntimeException('invalid issuer');
        }

        $audience = $claims['aud'] ?? null;
        if (! in_array($clientId, (array) $audience, true)) {
            throw new RuntimeException('invalid audience');
        }

        if (! isset($claims['sub']) || ! is_string($claims['sub']) || $claims['sub'] === '') {
            throw new RuntimeException('missing subject');
        }

        // `exp` é conferido por JWT::decode (token expirado lança ExpiredException); aqui só exigimos que exista.
        if (! isset($claims['exp'])) {
            throw new RuntimeException('missing expiration');
        }

        return $claims;
    }

    private function keyId(string $identityToken): string
    {
        $header = explode('.', $identityToken)[0];
        $decoded = json_decode(JWT::urlsafeB64Decode($header), true);

        return is_array($decoded) && is_string($decoded['kid'] ?? null) ? $decoded['kid'] : '';
    }

    /**
     * Chaves públicas da Apple, em cache por 24 h.
     *
     * @return array<string, Key>
     */
    private function keys(bool $refresh = false): array
    {
        // Sem o add, o JWKS já foi renovado há pouco: um token com `kid` falso não pode gerar requisições à Apple.
        if ($refresh && Cache::add(self::KEYS_REFRESH_LOCK, true, self::KEYS_REFRESH_SECONDS)) {
            Cache::forget(self::KEYS_CACHE_KEY);
        }

        $jwks = Cache::get(self::KEYS_CACHE_KEY);

        if (! is_array($jwks) || empty($jwks['keys'])) {
            $response = Http::timeout(10)->get(self::KEYS_URL);

            if ($response->failed() || ! is_array($response->json('keys'))) {
                throw new RuntimeException('could not fetch the Apple public keys');
            }

            $jwks = $response->json();
            Cache::put(self::KEYS_CACHE_KEY, $jwks, self::KEYS_CACHE_SECONDS);
        }

        // O algoritmo é fixado em RS256: o do cabeçalho do token precisa ser igual ao da chave.
        return JWK::parseKeySet($jwks, 'RS256');
    }

    private function failure(): JsonResponse
    {
        return response()->json([
            'message' => 'Não foi possível entrar com a Apple. Tente novamente.',
            'error' => 'apple_auth_failed',
        ], 401);
    }
}
