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
        return $this->scope === self::SCOPE_PLATFORM;
    }
}
