<?php

namespace App\Providers;

use App\Services\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
        $this->app->singleton(TenantContext::class, function () {
            return new TenantContext();
        });

        $this->app->bind(\App\Support\Sync\HostResolver::class, \App\Support\Sync\DnsHostResolver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // C12 §6: o dompdf usa base_path('public') por omissão; no alojamento a pasta pública é outra
        // (index.php chama usePublicPath) e toda a geração de PDF falhava com "Cannot resolve public path".
        if (!config('dompdf.public_path')) {
            config(['dompdf.public_path' => $this->app->publicPath()]);
        }

        // C11.6: expiração, inactividade e conta activa para tokens Sanctum.
        \Laravel\Sanctum\Sanctum::authenticateAccessTokensUsing(
            [\App\Support\Auth\ApiTokenPolicy::class, 'accepts']
        );

        // C13 (SEC-02/SEC-09): limites por IP na recuperação de palavra-passe. Limitadores com nome,
        // porque o throttle:N,M simples partilha a mesma chave (domínio|IP) entre rotas.
        RateLimiter::for('password-reset-request', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('password-reset-verify', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // C13 SEC-01: api/v1/public/* sem sessão. O IP é o da ligação: TRUSTED_PROXIES vazio
        // por omissão, por isso X-Forwarded-For não altera a chave.
        RateLimiter::for('public-api', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
