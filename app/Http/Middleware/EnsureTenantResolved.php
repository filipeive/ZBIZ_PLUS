<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rotas de tenant exigem um tenant resolvido.
 *
 * Um utilizador autenticado que não é super admin e para o qual não foi possível
 * resolver um tenant (tenant_id nulo ou tenant inexistente) recebe 403 em vez de
 * ver páginas vazias ou, no pior caso, dados de outro tenant.
 */
class EnsureTenantResolved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->isSuperAdmin() && !app(TenantContext::class)->hasTenant()) {
            abort(403, 'Conta sem empresa associada. Contacte o administrador.');
        }

        return $next($request);
    }
}
