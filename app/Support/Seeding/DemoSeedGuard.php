<?php

namespace App\Support\Seeding;

use RuntimeException;

/**
 * Os seeders de demonstração criam contas com palavras-passe conhecidas.
 * Só correm em `local`/`testing`, ou quando o operador o pede explicitamente
 * com ZBIZ_ALLOW_DEMO_SEEDERS=true (ex.: servidor de demonstração).
 * Contas de plataforma (super admin) de demonstração só existem em local/testing.
 */
final class DemoSeedGuard
{
    public static function assertAllowed(string $seeder): void
    {
        if (self::isDevelopment() || filter_var(env('ZBIZ_ALLOW_DEMO_SEEDERS', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        throw new RuntimeException(
            "{$seeder} cria dados e contas de demonstração e está bloqueado neste ambiente (" . app()->environment() . '). '
            . 'Defina ZBIZ_ALLOW_DEMO_SEEDERS=true apenas num servidor de demonstração.'
        );
    }

    public static function mayCreateDemoPlatformAccounts(): bool
    {
        return self::isDevelopment();
    }

    private static function isDevelopment(): bool
    {
        return app()->environment(['local', 'testing']);
    }
}
