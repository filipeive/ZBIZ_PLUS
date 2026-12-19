<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\UserActivity;
use App\Services\PermissionService;
use App\Support\Auth\PermissionDelegation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * C11.3: alterações a `role_permissions` (formulário geral de definições) só
 * passam se o actor puder delegar cada permissão alterada. Sem violações, o
 * controlador corre no âmbito autorizado e a alteração efectiva é auditada.
 */
class EnforceRolePermissionDelegation
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->exists('role_permissions')) {
            return $next($request);
        }

        $actor = $request->user();
        $tenant = current_tenant() ?? ($actor?->isSuperAdmin() ? Tenant::first() : null);
        $requested = $request->input('role_permissions');

        $violations = $actor ? PermissionDelegation::rolePermissionsViolations($actor, $tenant, $requested) : ['Não autenticado.'];

        if ($violations !== []) {
            $this->audit($request, 'privilege_escalation_blocked', 'Alteração de permissões recusada: ' . implode(' ', $violations));
            Log::warning('Alteração de permissões de perfis recusada', ['user_id' => $actor?->id, 'tenant_id' => $tenant?->id, 'violations' => $violations]);

            $message = 'Sem autorização para esta alteração de permissões: ' . implode(' ', $violations);

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect()->back()->withErrors(['role_permissions' => $message])->setStatusCode(302);
        }

        $before = PermissionService::getRolePermissionsMap($tenant);
        $diff = is_array($requested) ? PermissionDelegation::rolePermissionsDiff($tenant, $requested) : [];

        $response = PermissionDelegation::allowRolePermissionWrites(fn () => $next($request));

        if ($diff !== [] && $tenant && PermissionService::getRolePermissionsMap($tenant->fresh()) !== $before) {
            $summary = collect($diff)->map(fn ($d, $role) => $role . ' +[' . implode(',', $d['added']) . '] -[' . implode(',', $d['removed']) . ']')->implode('; ');
            $this->audit($request, 'role_permissions_updated', 'Permissões de perfis alteradas: ' . $summary);
        }

        return $response;
    }

    private function audit(Request $request, string $action, string $description): void
    {
        if (!$request->user()) {
            return;
        }

        UserActivity::create([
            'user_id'     => $request->user()->id,
            'tenant_id'   => $request->user()->tenant_id,
            'action'      => $action,
            'description' => mb_substr($description, 0, 1000),
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);
    }
}
