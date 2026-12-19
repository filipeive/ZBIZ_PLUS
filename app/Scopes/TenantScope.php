<?php

namespace App\Scopes;

use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Isolamento por tenant.
 *
 * Ordem de decisão:
 *  1. Bypass explícito (TenantContext::withoutTenant) → sem filtro.
 *  2. Tenant resolvido (contexto ou utilizador autenticado) → filtra por tenant_id.
 *  3. Super admin autenticado sem tenant (consola do dono) → sem filtro (âmbito de plataforma).
 *  4. Pedido HTTP sem tenant (contexto em modo "enforcing") → falha fechado: nenhuma linha.
 *  5. Consola, filas e seeders fora de pedido HTTP → sem filtro (comportamento anterior;
 *     esses caminhos devem filtrar tenant_id explicitamente).
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isBypassed()) {
            return;
        }

        $user = auth()->check() ? auth()->user() : null;
        $tenantId = $context->getTenantId() ?? $user?->tenant_id;

        if ($tenantId !== null) {
            $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
            return;
        }

        if ($user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return;
        }

        if ($context->isEnforcing()) {
            $builder->whereRaw('1 = 0');
        }
    }
}
