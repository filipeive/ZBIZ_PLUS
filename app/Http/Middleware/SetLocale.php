<?php

namespace App\Http\Middleware;

use App\Services\TenantContext;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 4.4 (passo 2): resolve o idioma do pedido e aplica-o à aplicação e ao Carbon.
 *
 * Precedência (doc 09 §3, com a escolha explícita do browser no topo):
 *   1. sessão `app_locale`  — escolha explícita no selector (vale para convidados)
 *   2. preferência do utilizador (`users.locale`)
 *   3. idioma por omissão do tenant (`tenants.settings['locale']`)
 *   4. `config('app.locale')` (pt)
 *
 * Corre depois de IdentifyTenant, para o tenant já estar resolvido.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolve($request);

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        $supported = array_keys((array) config('app.supported_locales', []));
        $fallback = (string) config('app.locale', 'pt');

        // O tenant pode vir do contexto (resolvido por IdentifyTenant) ou da relação
        // do utilizador; assim a ordem do middleware não altera o resultado.
        $tenant = app(TenantContext::class)->getTenant() ?? $request->user()?->tenant;

        $candidates = [
            $request->hasSession() ? $request->session()->get('app_locale') : null,
            $request->user()?->locale,
            is_array($tenant?->settings ?? null) ? ($tenant->settings['locale'] ?? null) : null,
            $fallback,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && in_array($candidate, $supported, true)) {
                return $candidate;
            }
        }

        // Se o fallback não estiver na lista suportada, usa-o na mesma (config é soberano).
        return $fallback;
    }
}
