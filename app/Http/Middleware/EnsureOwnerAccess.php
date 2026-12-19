<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwnerAccess
{
    /**
     * Rotas da consola do dono permitidas durante o modo suporte.
     * Todas as outras (leitura ou escrita sobre qualquer tenant, CMS, licenças,
     * iniciar suporte noutro tenant) exigem sair primeiro do modo suporte.
     */
    public const SUPPORT_MODE_ALLOWED_ROUTES = [
        'owner.tenants.leave-impersonate',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->isSuperAdmin()) {
            abort(403, 'Acesso restrito ao super administrador do sistema.');
        }

        // Em modo suporte o super admin está limitado ao tenant suportado: a consola
        // global do dono fica indisponível até sair explicitamente do modo suporte.
        if (app(TenantContext::class)->isSupportMode()
            && !$request->routeIs(self::SUPPORT_MODE_ALLOWED_ROUTES)) {
            abort(403, 'Termine o modo suporte para aceder à consola do dono.');
        }

        return $next($request);
    }
}