<?php

namespace App\Providers;

use App\Services\TenantContext;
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
        // C11.6: expiração, inactividade e conta activa para tokens Sanctum.
        \Laravel\Sanctum\Sanctum::authenticateAccessTokensUsing(
            [\App\Support\Auth\ApiTokenPolicy::class, 'accepts']
        );

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
