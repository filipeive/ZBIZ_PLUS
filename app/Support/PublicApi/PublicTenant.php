<?php

namespace App\Support\PublicApi;

use App\Models\Tenant;

/**
 * C13 SEC-01: um único ponto de decisão para os endpoints públicos (api/v1/public/*).
 *
 * O tenant é o que o IdentifyTenant resolveu para o pedido (utilizador autenticado, ou, para
 * visitantes, X-Tenant-ID / X-Tenant-Slug / subdomínio). Os controladores deixam de ler os
 * cabeçalhos por conta própria, o que dava ao utilizador de um tenant os dados de outro.
 */
final class PublicTenant
{
    /** Estados em que a empresa está a operar; pendentes, suspensas, canceladas e expiradas não são públicas. */
    public const PUBLIC_STATUSES = ['active', 'trial'];

    public static function current(): ?Tenant
    {
        $tenant = current_tenant();

        if (!$tenant instanceof Tenant) {
            return null;
        }

        if (!in_array($tenant->status, self::PUBLIC_STATUSES, true)) {
            return null;
        }

        if (($tenant->license_status ?? 'active') === 'suspended') {
            return null;
        }

        return $tenant;
    }
}
