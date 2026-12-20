<?php

namespace App\Support\PublicApi;

use App\Models\Tenant;
use App\Services\TenantContext;

/**
 * C13 SEC-01: um único ponto de decisão para os endpoints públicos (api/v1/public/*).
 *
 * O tenant é o que o IdentifyTenant resolveu para o pedido (utilizador autenticado, ou, para
 * visitantes, X-Tenant-ID / X-Tenant-Slug / subdomínio). Os controladores deixam de ler os
 * cabeçalhos por conta própria, o que dava ao utilizador de um tenant os dados de outro.
 *
 * C13 SEC-18: o ID numérico (X-Tenant-ID) é sequencial e permitia percorrer todas as empresas
 * activas. A API pública só aceita identificadores que já são públicos: o slug (X-Tenant-Slug),
 * que é também o subdomínio, o subdomínio, ou o tenant do utilizador autenticado.
 */
final class PublicTenant
{
    /** Estados em que a empresa está a operar; pendentes, suspensas, canceladas e expiradas não são públicas. */
    public const PUBLIC_STATUSES = ['active', 'trial'];

    /** Formas de resolução aceites; o X-Tenant-ID numérico (RESOLVED_HEADER_ID) fica de fora. */
    public const ACCEPTED_RESOLUTIONS = [
        TenantContext::RESOLVED_USER,
        TenantContext::RESOLVED_SUPPORT,
        TenantContext::RESOLVED_SESSION,
        TenantContext::RESOLVED_HEADER_SLUG,
        TenantContext::RESOLVED_SUBDOMAIN,
    ];

    public static function current(): ?Tenant
    {
        $tenant = current_tenant();

        if (!$tenant instanceof Tenant) {
            return null;
        }

        if (!in_array(app(TenantContext::class)->resolvedBy(), self::ACCEPTED_RESOLUTIONS, true)) {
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
