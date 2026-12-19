<?php

namespace App\Http\Middleware;

use App\Models\UserActivity;
use App\Support\Settings\SensitiveSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Formulários gerais de definições (C9.2, reforçado em C11.2).
 *
 * - Remove qualquer chave sensível, incluindo variantes (maiúsculas, espaços,
 *   acentos, largura total, separadores, caracteres invisíveis), decidido pela
 *   política central {@see SensitiveSettings}, nunca pela colação SQL.
 * - Recusa (422) nomes de campo não canónicos.
 * - Modo `kv` (endpoint genérico chave/valor): também bloqueia definições
 *   privilegiadas (`role_permissions`) e valores que não sejam escalares.
 * - Regista as tentativas bloqueadas só com os nomes normalizados, nunca valores.
 *
 * As credenciais de integração só são gravadas pelo endpoint dedicado
 * (`admin.sync.settings.update`, permissão `manage_integrations`).
 */
class ProtectIntegrationSettings
{
    private const FRAMEWORK_FIELDS = ['_token', '_method'];

    public function handle(Request $request, Closure $next, string $mode = 'form'): Response
    {
        $bags = [$request->request, $request->query];
        if ($request->isJson()) {
            $bags[] = $request->json();
        }

        $blocked = [];
        $invalid = false;

        foreach ($bags as $bag) {
            foreach ($bag->all() as $key => $value) {
                $key = (string) $key;
                if (in_array($key, self::FRAMEWORK_FIELDS, true)) {
                    continue;
                }

                $isBlocked = $mode === 'kv'
                    ? SensitiveSettings::isBlockedForGeneralForms($key)
                    : SensitiveSettings::isSensitive($key);

                if ($isBlocked) {
                    $bag->remove($key);
                    $blocked[] = SensitiveSettings::fold($key);
                    continue;
                }

                if (!SensitiveSettings::isCanonical($key)) {
                    $invalid = true;
                }

                if ($mode === 'kv' && !is_scalar($value) && $value !== null) {
                    $invalid = true;
                }
            }
        }

        if ($blocked !== []) {
            $this->auditBlocked($request, array_values(array_unique($blocked)));
        }

        if ($invalid) {
            $message = 'Pedido recusado: nomes de definição inválidos ou valores não suportados.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->back()->withErrors(['settings' => $message]);
        }

        return $next($request);
    }

    /** @param list<string> $keys nomes normalizados (nunca valores) */
    private function auditBlocked(Request $request, array $keys): void
    {
        $user = $request->user();

        Log::warning('Tentativa de gravar definições protegidas por formulário geral', [
            'user_id' => $user?->id,
            'tenant_id' => $user?->tenant_id,
            'keys' => $keys,
            'route' => $request->route()?->getName(),
        ]);

        if ($user) {
            UserActivity::create([
                'user_id'     => $user->id,
                'tenant_id'   => $user->tenant_id,
                'action'      => 'sensitive_setting_write_blocked',
                'description' => 'Definições protegidas ignoradas: ' . implode(', ', $keys),
                'ip_address'  => $request->ip(),
                'user_agent'  => $request->userAgent(),
            ]);
        }
    }
}
