<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function handleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Só confia no e-mail devolvido pelo Google se ele estiver verificado.
            if (! filter_var($googleUser->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return redirect('/login')->withErrors(['email' => 'Não foi possível entrar com o Google. Tente novamente.']);
            }

            $user = User::where('email', $googleUser->getEmail())->first();

            if (! $user) {
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => Hash::make(Str::random(24)),
                    'email_verified_at' => now(), // Auto-verify Google users
                ]);
            } else {
                if ($user->isSuspended()) {
                    return redirect('/login')->withErrors(['email' => 'Conta suspensa. Entre em contato com o suporte.']);
                }

                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
            }

            Auth::login($user);

            // /home nunca existiu como rota — o admin não é mais um site
            // público com feed, só o painel de gestão do app.
            $destination = ($user->isAdmin() || $user->isManager())
                ? route('dashboard')
                : '/billing';

            return redirect()->intended($destination);
        } catch (\Exception $e) {
            report($e);

            return redirect('/login')->withErrors(['email' => 'Não foi possível entrar com o Google. Tente novamente.']);
        }
    }
}
