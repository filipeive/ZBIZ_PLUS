<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Propriedade de um ficheiro de backup (C9.4). Sem TenantScope de propósito:
 * inclui backups de plataforma (tenant_id nulo). A autorização é sempre feita
 * por App\Services\Backups\BackupService.
 */
class BackupRecord extends Model
{
    public const SCOPE_PLATFORM = 'platform';
    public const SCOPE_TENANT = 'tenant';
    /** C11.8: ficheiro antigo sem prova de propriedade; só a plataforma o vê até ser classificado. */
    public const SCOPE_UNCLASSIFIED = 'unclassified';

    public const SOURCE_LEGACY = 'legacy';
    public const SOURCE_LEGACY_CLASSIFIED = 'legacy_classified';

    protected $fillable = [
        'uuid', 'scope', 'tenant_id', 'filename', 'size_bytes', 'sha256', 'source', 'created_by',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isPlatform(): bool
    {
        return $this->scope !== self::SCOPE_TENANT;
    }

    /**
     * C11.8: um backup só é da empresa se for tenant, tiver dono e — sendo antigo — tiver sido
     * classificado explicitamente pela plataforma (as adopções automáticas do C9.4 não contam).
     */
    public function isTenantOwned(): bool
    {
        return $this->scope === self::SCOPE_TENANT
            && $this->tenant_id !== null
            && $this->source !== self::SOURCE_LEGACY;
    }
}
