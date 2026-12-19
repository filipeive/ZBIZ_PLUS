<?php

namespace App\Http\Middleware;

use App\Support\Settings\SecretSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * C9.2: os formulários gerais de definições não gravam credenciais de
 * integração. Essas chaves só são aceites pelo endpoint dedicado
 * (`admin.sync.settings.update`, permissão `manage_integrations`).
 */
class ProtectIntegrationSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (SecretSettings::INTEGRATION_KEYS as $key) {
            $request->request->remove($key);
            $request->query->remove($key);
            if ($request->isJson()) {
                $request->json()->remove($key);
            }
        }

        return $next($request);
    }
}
