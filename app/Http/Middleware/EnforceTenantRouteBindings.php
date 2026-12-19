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
 *  - rotas da consola do dono (middleware `owner`) fora do modo suporte, que são de
 *    âmbito de plataforma (em modo suporte o EnsureOwnerAccess bloqueia-as);
 *  - modelos com `tenant_id` nulo (dados globais ou antigos sem tenant).
 */
class EnforceTenantRouteBindings
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $tenantId = $context->getTenantId();
        $route = $request->route();

        // Rotas da consola do dono só ficam isentas fora do modo suporte.
        $exempt = $route && !$context->isSupportMode() && $this->isOwnerConsoleRoute($route);

        if ($tenantId !== null && $route && !$exempt) {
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
