<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;

class TenantContext
{
    protected ?Tenant $tenant = null;
    protected ?Branch $branch = null;
    protected bool $bypass = false;

    /**
     * Quando activo (durante um pedido HTTP), o TenantScope falha "fechado":
     * sem tenant resolvido, as consultas a modelos com BelongsToTenant não devolvem linhas.
     * Fora de pedidos HTTP (consola, filas, seeders) mantém-se o comportamento anterior.
     */
    protected bool $enforcing = false;

    /**
     * Modo suporte validado pelo IdentifyTenant (super admin a operar um tenant).
     * Só o middleware o define; é reposto a false no início de cada pedido.
     */
    protected bool $supportMode = false;

    /**
     * C13 SEC-18: como o IdentifyTenant resolveu o tenant deste pedido (uma das constantes
     * RESOLVED_*), ou null sem tenant. A API pública usa-o para recusar o ID numérico.
     */
    protected ?string $resolvedBy = null;

    public const RESOLVED_SUPPORT = 'support';
    public const RESOLVED_USER = 'user';
    public const RESOLVED_SESSION = 'session';
    public const RESOLVED_HEADER_ID = 'header_id';
    public const RESOLVED_HEADER_SLUG = 'header_slug';
    public const RESOLVED_SUBDOMAIN = 'subdomain';

    public function setTenant(?Tenant $tenant): self
    {
        $this->tenant = $tenant;
        return $this;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function getTenantId(): ?int
    {
        return $this->tenant?->id;
    }

    public function setBranch(?Branch $branch): self
    {
        $this->branch = $branch;
        return $this;
    }

    public function getBranch(): ?Branch
    {
        return $this->branch;
    }

    public function getBranchId(): ?int
    {
        return $this->branch?->id;
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function setBypass(bool $bypass): self
    {
        $this->bypass = $bypass;
        return $this;
    }

    public function isBypassed(): bool
    {
        return $this->bypass;
    }

    public function setEnforcing(bool $enforcing): self
    {
        $this->enforcing = $enforcing;
        return $this;
    }

    public function isEnforcing(): bool
    {
        return $this->enforcing;
    }

    public function setSupportMode(bool $supportMode): self
    {
        $this->supportMode = $supportMode;
        return $this;
    }

    public function isSupportMode(): bool
    {
        return $this->supportMode;
    }

    public function setResolvedBy(?string $resolvedBy): self
    {
        $this->resolvedBy = $resolvedBy;
        return $this;
    }

    public function resolvedBy(): ?string
    {
        return $this->resolvedBy;
    }

    public function withoutTenant(callable $callback)
    {
        $previous = $this->bypass;
        $this->bypass = true;
        try {
            return $callback();
        } finally {
            $this->bypass = $previous;
        }
    }
}
