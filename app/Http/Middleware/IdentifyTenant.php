<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Tenant;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    /** Chaves de sessão que só um super admin pode ter. */
    public const SUPPORT_SESSION_KEYS = ['is_support_mode', 'support_owner_id'];

    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);

        // O TenantContext é um singleton: num processo persistente (worker, servidor de
        // longa duração, testes) mantém-se entre pedidos. Cada pedido começa sem tenant
        // nem filial, para não herdar o contexto do pedido anterior.
        $context->setTenant(null)->setBranch(null)->setSupportMode(false)->setResolvedBy(null);

        // Durante o pedido HTTP o TenantScope falha "fechado" sem tenant resolvido.
        // O estado anterior é sempre reposto no fim, mesmo com excepção (finally).
        $previousEnforcing = $context->isEnforcing();
        $context->setEnforcing(true);

        try {
            $this->resolve($request, $context);

            return $next($request);
        } finally {
            $context->setEnforcing($previousEnforcing);
        }
    }

    protected function resolve(Request $request, TenantContext $context): void
    {
        $tenant = null;
        $resolvedBy = null;
        $user = $request->user() ?? auth('sanctum')->user() ?? auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        // Modo suporte: só é válido para o super admin que o iniciou.
        // Qualquer outro utilizador (ou sessão sem utilizador) perde as chaves de suporte.
        if (session('is_support_mode')) {
            $validSupport = $isSuperAdmin
                && (int) session('support_owner_id') === (int) $user->id
                && session()->has('current_tenant_id');

            if ($validSupport) {
                $tenant = Tenant::find(session()->get('current_tenant_id'));
                $context->setSupportMode($tenant !== null);
                $resolvedBy = $tenant ? TenantContext::RESOLVED_SUPPORT : null;
            }

            if (!$validSupport || !$tenant) {
                $this->clearSupportSession($user);
            }
        } elseif (session()->has('support_owner_id')) {
            session()->forget('support_owner_id');
        }

        // 1. Resolve from Authenticated User (Web or Sanctum API)
        if (!$tenant && $user && $user->tenant_id) {
            $tenant = Tenant::find($user->tenant_id);
            $resolvedBy = $tenant ? TenantContext::RESOLVED_USER : null;
        }

        // 2. Resolve from Session: apenas para super admin. Um utilizador ligado a um tenant
        //    resolve sempre pelo seu tenant_id; um utilizador sem tenant não herda tenant da sessão.
        if (!$tenant && $isSuperAdmin && session()->has('current_tenant_id')) {
            $tenant = Tenant::find(session()->get('current_tenant_id'));
            $resolvedBy = $tenant ? TenantContext::RESOLVED_SESSION : null;
        }

        // 3. Resolve from Header (API calls: X-Tenant-ID / X-Tenant-Slug) — only when not bound to a regular tenant user
        if (!$tenant && (!$user || $isSuperAdmin)) {
            if ($request->hasHeader('X-Tenant-ID')) {
                $tenant = Tenant::find($request->header('X-Tenant-ID'));
                $resolvedBy = $tenant ? TenantContext::RESOLVED_HEADER_ID : null;
            } elseif ($request->hasHeader('X-Tenant-Slug')) {
                $tenant = Tenant::where('slug', $request->header('X-Tenant-Slug'))->first();
                $resolvedBy = $tenant ? TenantContext::RESOLVED_HEADER_SLUG : null;
            }
        }

        // 4. Resolve from Subdomain (e.g. farmacia.zbizplus.co.mz)
        if (!$tenant) {
            $host = $request->getHost();
            $parts = explode('.', $host);
            if (count($parts) >= 3 && $parts[0] !== 'www' && $parts[0] !== 'app') {
                $tenant = Tenant::where('subdomain', $parts[0])
                    ->orWhere('slug', $parts[0])
                    ->first();
                $resolvedBy = $tenant ? TenantContext::RESOLVED_SUBDOMAIN : null;
            }
        }

        if ($tenant) {
            $context->setTenant($tenant)->setResolvedBy($resolvedBy);

            // Resolve branch
            $branch = null;

            // 1. Session selection has precedence (allows Admin/Manager to switch branches)
            if (session()->has('current_branch_id')) {
                $branch = Branch::where('tenant_id', $tenant->id)
                    ->where('is_active', true)
                    ->find(session()->get('current_branch_id'));
                if (!$branch) {
                    session()->forget('current_branch_id');
                }
            }

            // 2. User assigned branch (default for the user if not switched via session)
            if (!$branch && $user && $user->branch_id) {
                $branch = Branch::where('tenant_id', $tenant->id)
                    ->where('is_active', true)
                    ->find($user->branch_id);
            }

            // 3. Fallback to main branch or first active branch
            if (!$branch) {
                $branch = $tenant->mainBranch ?? $tenant->branches()->where('is_active', true)->first();
            }

            if ($branch) {
                $context->setBranch($branch);
                session()->put('current_branch_id', $branch->id);
            }
        }
    }

    protected function clearSupportSession($user): void
    {
        $hadTenant = session('current_tenant_id');

        session()->forget(array_merge(self::SUPPORT_SESSION_KEYS, ['current_tenant_id', 'current_branch_id']));

        Log::warning('Sessão de modo suporte inválida descartada.', [
            'user_id' => $user?->id,
            'session_tenant_id' => $hadTenant,
        ]);
    }
}
