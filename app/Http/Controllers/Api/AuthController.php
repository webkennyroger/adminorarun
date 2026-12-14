<?php

namespace App\Http\Controllers\Api;

use App\Actions\Users\DeleteUserAccount;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (User::isSuperAdminEmail($request->email)) {
            throw ValidationException::withMessages([
                'email' => ['Este e-mail não pode ser usado no cadastro.'],
            ]);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check((string) $request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credenciais inválidas'],
            ]);
        }

        if ($user->isSuspended()) {
            return $this->suspendedResponse();
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user,
        ]);
    }

    /**
     * Login pelo app com o id_token do Google (o app só envia id_token). O token é validado no endpoint
     * oficial tokeninfo e precisa ser emitido para o client_id configurado e ter e-mail verificado.
     */
    public function googleLogin(Request $request)
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        $clientId = config('services.google.client_id');

        if (! $clientId) {
            \Log::error('Google Login: GOOGLE_CLIENT_ID is not configured, refusing to validate the token');

            return response()->json([
                'message' => 'Login com Google indisponível no momento. Tente novamente mais tarde.',
                'error' => 'google_auth_unavailable',
            ], 500);
        }

        try {
            $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $request->id_token,
            ]);

            if ($response->failed()) {
                return $this->googleFailure('Google tokeninfo rejected the id_token', ['status' => $response->status()]);
            }

            $tokenData = (array) $response->json();

            if (($tokenData['aud'] ?? null) !== $clientId) {
                return $this->googleFailure('Google id_token audience mismatch', ['aud' => $tokenData['aud'] ?? null]);
            }

            if (! in_array($tokenData['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)) {
                return $this->googleFailure('Google id_token issuer mismatch', ['iss' => $tokenData['iss'] ?? null]);
            }

            $emailVerified = filter_var($tokenData['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $email = $tokenData['email'] ?? null;
            $googleId = $tokenData['sub'] ?? null;

            if (! $email || ! $googleId || ! $emailVerified) {
                return $this->googleFailure('Google id_token without a verified e-mail or subject');
            }

            $user = User::where('email', $email)->first();

            if (! $user) {
                $user = User::create([
                    'email' => $email,
                    'name' => $tokenData['name'] ?? explode('@', $email)[0],
                    'google_id' => $googleId,
                    'avatar' => $tokenData['picture'] ?? null,
                    'password' => Hash::make(str()->random(24)),
                    'email_verified_at' => now(),
                ]);
            } else {
                // Conta já vinculada a outra conta Google não é reaproveitada só pelo e-mail.
                if ($user->google_id && $user->google_id !== $googleId) {
                    return $this->googleFailure('Google account does not match the one linked to this user', ['user_id' => $user->id]);
                }

                if ($user->isSuspended()) {
                    return $this->suspendedResponse();
                }

                $user->update([
                    'google_id' => $googleId,
                    'avatar' => $tokenData['picture'] ?? $user->avatar,
                ]);

                if (! $user->email_verified_at) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user,
            ]);

        } catch (\Exception $e) {
            return $this->googleFailure('Google login raised an exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    private function googleFailure(string $reason, array $context = [])
    {
        \Log::warning('Google Login: '.$reason, $context);

        return response()->json([
            'message' => 'Não foi possível entrar com o Google. Tente novamente.',
            'error' => 'google_auth_failed',
        ], 401);
    }

    private function suspendedResponse()
    {
        return response()->json([
            'message' => 'Conta suspensa. Entre em contato com o suporte.',
            'error' => 'account_suspended',
        ], 403);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    /**
     * Exclui a conta do usuário autenticado e os arquivos que ele enviou.
     *
     * Confirmação: conta com senha própria envia `password`; conta social (Google ou Apple: tem `google_id`/`apple_id` e a senha
     * é um valor aleatório que o usuário nunca viu) pode enviar, no lugar, o `email` da conta digitado.
     * Admin e manager não podem se excluir por aqui, para não derrubar o acesso ao painel.
     */
    public function deleteAccount(Request $request, DeleteUserAccount $deleteUserAccount)
    {
        $user = $request->user();

        if ($user->isAdmin() || $user->isManager()) {
            return response()->json([
                'message' => 'Contas de administrador ou gerente não podem ser excluídas pelo aplicativo. Fale com a administração.',
            ], 403);
        }

        $request->validate([
            'password' => 'nullable|string',
            'email' => 'nullable|string',
        ]);

        $passwordOk = $request->filled('password') && Hash::check($request->input('password'), $user->password);
        $isSocial = $user->google_id || $user->apple_id;
        $emailOk = $isSocial
            && $request->filled('email')
            && strtolower(trim($request->input('email'))) === strtolower(trim($user->email));

        if (! $passwordOk && ! $emailOk) {
            $field = $isSocial ? 'email' : 'password';

            throw ValidationException::withMessages([
                $field => [$isSocial ? 'O e-mail informado não é o da conta.' : 'A senha informada está incorreta.'],
            ]);
        }

        try {
            $deleteUserAccount->execute($user);
        } catch (ApiErrorException $e) {
            \Log::error('Account deletion: could not cancel the subscription', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return response()->json([
                'message' => 'Não foi possível cancelar a assinatura agora. Tente novamente em instantes.',
            ], 502);
        }

        return response()->json(['message' => 'Conta excluída com sucesso']);
    }
}
