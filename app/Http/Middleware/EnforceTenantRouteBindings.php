<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarda genérico de route model binding.
 *
 * Corre logo depois do SubstituteBindings (ver prioridade em bootstrap/app.php).
 * Quando há tenant activo, qualquer modelo vinculado à rota que tenha `tenant_id`
 * de outro tenant devolve 404 — incluindo modelos sem BelongsToTenant (User, Branch,
 * linhas filhas) e o super admin em modo suporte. Não depende de verificações nos
 * controladores.
 *
 * Excepções:
 *  - sem tenant activo (consola do dono fora do modo suporte, rotas públicas);
 *  - rotas da consola do dono (middleware `owner`), que são de âmbito de plataforma;
 *  - modelos com `tenant_id` nulo (dados globais ou antigos sem tenant).
 */
class EnforceTenantRouteBindings
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = app(TenantContext::class)->getTenantId();
        $route = $request->route();

        if ($tenantId !== null && $route && !$this->isOwnerConsoleRoute($route)) {
            foreach ($route->parameters() as $parameter) {
                if (!$parameter instanceof Model) {
                    continue;
                }

                $attributes = $parameter->getAttributes();

                if (array_key_exists('tenant_id', $attributes)
                    && $attributes['tenant_id'] !== null
                    && (int) $attributes['tenant_id'] !== (int) $tenantId) {
                    abort(404);
                }
            }
        }

        return $next($request);
    }

    protected function isOwnerConsoleRoute($route): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if ($middleware === 'owner' || $middleware === EnsureOwnerAccess::class) {
                return true;
            }
        }

        return false;
    }
}
