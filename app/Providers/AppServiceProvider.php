<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load helpers
        if (file_exists(app_path('Helpers/helpers.php'))) {
            require_once app_path('Helpers/helpers.php');
        }

        // Cores das categorias (slug => cor), lidas uma vez por requisição; ver Category::colorFor().
        $this->app->scoped('category.colors', fn () => Category::query()->pluck('color', 'slug')->all());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        App::setLocale('pt_BR');
        Carbon::setLocale('pt_BR');
        setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'portuguese');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        Gate::define('access-admin-panel', function (User $user) {
            return $user->isAdmin() || $user->isManager();
        });

        Gate::define('access-goals', function (User $user) {
            return $user->isAdmin() || ! $user->isManager();
        });

        Gate::define('access-subscriptions', function (User $user) {
            return $user->isAdmin() || ! $user->isManager();
        });

        Gate::define('manage-subscriptions', function (User $user) {
            return $user->isSuperAdmin();
        });

        Gate::define('manage-roles', function (User $user) {
            return $user->isSuperAdmin();
        });

        Gate::define('manage-everything', function (User $user) {
            return $user->isSuperAdmin();
        });

        $this->configureApiRateLimiting();
    }

    /**
     * Limitadores nomeados da API do app (rotas em routes/api.php). O limite é
     * por usuário autenticado (ou por IP, nas rotas públicas) e o 429 sai em
     * JSON no mesmo formato dos demais erros da API.
     */
    protected function configureApiRateLimiting(): void
    {
        // Leituras em geral: generoso (o app faz polling do sino a cada 60 s).
        RateLimiter::for('api', fn (Request $request) => $this->apiLimit(240, 1, $request));

        // Login, cadastro, Google e recuperação de senha: por IP e, havendo
        // e-mail, também por IP + e-mail (contra tentativa de senha em uma conta).
        RateLimiter::for('api-auth', function (Request $request) {
            $limits = [$this->apiLimit(10, 1, $request, 'ip:'.$request->ip())];

            $email = $request->input('email');
            $email = is_string($email) ? mb_strtolower(trim($email)) : '';
            if ($email !== '') {
                $limits[] = $this->apiLimit(5, 1, $request, 'ip-email:'.$request->ip().'|'.$email);
            }

            return $limits;
        });

        // Escritas autenticadas (curtir, seguir, votar, comentar, postar, mensagens).
        RateLimiter::for('api-write', fn (Request $request) => $this->apiLimit(60, 1, $request));

        // Envio de arquivos.
        RateLimiter::for('api-upload', fn (Request $request) => $this->apiLimit(20, 1, $request));

        // Denúncias.
        RateLimiter::for('api-report', fn (Request $request) => $this->apiLimit(10, 60, $request));

        // Relatório de erros do app: poucos envios por minuto por IP.
        RateLimiter::for('client-errors', fn (Request $request) => $this->apiLimit(10, 1, $request, 'client-errors:'.$request->ip()));
    }

    /**
     * Limite por usuário (ou por IP sem login) com resposta 429 em JSON.
     */
    private function apiLimit(int $maxAttempts, int $decayMinutes, Request $request, ?string $key = null): Limit
    {
        return Limit::perMinutes($decayMinutes, $maxAttempts)
            ->by($key ?? (string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(fn (Request $request, array $headers) => response()->json([
                'success' => false,
                'message' => 'Muitas requisições. Aguarde um pouco e tente novamente.',
            ], 429, $headers));
    }
}
