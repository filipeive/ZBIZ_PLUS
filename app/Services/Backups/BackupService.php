<?php

namespace App\Services\Backups;

use App\Models\BackupRecord;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Propriedade e autorização dos backups (C9.4).
 *
 * - Um dump da base de dados contém TODAS as empresas: num servidor com várias
 *   empresas é um backup de plataforma, visível e gerível só pelo super admin.
 * - Numa instalação com uma única empresa (ex.: instalação offline) o dump só
 *   contém essa empresa e é um backup do tenant, gerível pelo seu administrador.
 * - Ficheiros antigos sem registo são adoptados com a mesma regra; nenhum é
 *   apagado, movido ou alterado.
 * - Toda a autorização é feita aqui, no servidor; identificadores (uuid) de
 *   backups de outra empresa devolvem 404.
 */
class BackupService
{
    public function __construct(private readonly DatabaseDumper $dumper)
    {
    }

    public function directory(): string
    {
        return storage_path('app/backups');
    }

    /** A única empresa desta instalação, ou null se houver várias (ou nenhuma). */
    public function soleTenant(): ?Tenant
    {
        $ids = Tenant::withoutGlobalScopes()->limit(2)->pluck('id');

        return $ids->count() === 1 ? Tenant::withoutGlobalScopes()->find($ids->first()) : null;
    }

    public function canCreate(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }
        $sole = $this->soleTenant();

        return $sole !== null && (int) $user->tenant_id === (int) $sole->id;
    }

    /** Regista ficheiros existentes sem registo. Não altera os ficheiros. */
    public function adoptLegacyFiles(): void
    {
        $dir = $this->directory();
        if (!File::isDirectory($dir)) {
            return;
        }

        $known = BackupRecord::query()->pluck('filename')->all();
        $sole = null;
        $soleResolved = false;

        foreach (File::files($dir) as $file) {
            $name = $file->getFilename();
            if (in_array($name, $known, true) || str_starts_with($name, '.')) {
                continue;
            }
            if (!$soleResolved) {
                $sole = $this->soleTenant();
                $soleResolved = true;
            }

            BackupRecord::query()->firstOrCreate(['filename' => $name], [
                'uuid'       => (string) Str::uuid(),
                'scope'      => $sole ? BackupRecord::SCOPE_TENANT : BackupRecord::SCOPE_PLATFORM,
                'tenant_id'  => $sole?->id,
                'size_bytes' => $file->getSize(),
                'sha256'     => null,
                'source'     => 'legacy',
            ]);
        }
    }

    /** @return Collection<int, BackupRecord> */
    public function visibleTo(User $user): Collection
    {
        $this->adoptLegacyFiles();

        $query = BackupRecord::query()->latest('id');
        if (!$user->isSuperAdmin()) {
            $query->where('scope', BackupRecord::SCOPE_TENANT)->where('tenant_id', $user->tenant_id);
        }

        return $query->get()->filter(fn (BackupRecord $r) => File::isFile($this->pathFor($r)))->values();
    }

    public function canAccess(User $user, BackupRecord $record): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $record->scope === BackupRecord::SCOPE_TENANT
            && $record->tenant_id !== null
            && (int) $record->tenant_id === (int) $user->tenant_id;
    }

    /** Resolve um uuid autorizado; caso contrário 404 (sem revelar se existe). */
    public function findForUser(User $user, string $uuid, string $action): BackupRecord
    {
        $this->adoptLegacyFiles();
        $record = Str::isUuid($uuid) ? BackupRecord::query()->where('uuid', $uuid)->first() : null;

        if (!$record || !$this->canAccess($user, $record) || !File::isFile($this->pathFor($record))) {
            $this->audit($user, 'backup_access_denied', $record, "Acesso recusado ({$action})");
            Log::warning('Acesso a backup recusado', [
                'user_id' => $user->id, 'tenant_id' => $user->tenant_id, 'action' => $action,
                'backup_id' => $record?->id,
            ]);
            throw new NotFoundHttpException();
        }

        return $record;
    }

    public function pathFor(BackupRecord $record): string
    {
        return $this->directory() . '/' . basename($record->filename);
    }

    public function create(?User $user, string $source = 'web'): BackupRecord
    {
        if ($user !== null && !$this->canCreate($user)) {
            throw new AuthorizationException('Em servidores com várias empresas os backups da base de dados são geridos pela plataforma.');
        }

        $sole = $this->soleTenant();
        $tenant = $sole;
        $scope = $tenant ? BackupRecord::SCOPE_TENANT : BackupRecord::SCOPE_PLATFORM;

        File::ensureDirectoryExists($this->directory(), 0750);
        $ext = config('database.connections.' . config('database.default') . '.driver') === 'sqlite' ? 'sqlite' : 'sql';
        $filename = sprintf('backup_%s_%s_%s_%s.%s',
            $scope === BackupRecord::SCOPE_TENANT ? 't' . $tenant->id : 'platform',
            date('Y-m-d_H-i-s'), Str::lower(Str::random(6)), $source, $ext);
        $path = $this->directory() . '/' . $filename;

        $this->dumper->dump($path);

        $record = BackupRecord::query()->create([
            'uuid'       => (string) Str::uuid(),
            'scope'      => $scope,
            'tenant_id'  => $tenant?->id,
            'filename'   => $filename,
            'size_bytes' => File::size($path),
            'sha256'     => hash_file('sha256', $path),
            'source'     => $source,
            'created_by' => $user?->id,
        ]);

        $this->audit($user, 'backup_created', $record, 'Backup criado (' . $scope . ')');

        return $record;
    }

    public function delete(User $user, BackupRecord $record): void
    {
        File::delete($this->pathFor($record));
        $this->audit($user, 'backup_deleted', $record, 'Backup eliminado: ' . $record->filename);
        $record->delete();
    }

    public function audit(?User $user, string $action, ?BackupRecord $record, string $description): void
    {
        UserActivity::create([
            'user_id'     => $user?->id,
            'tenant_id'   => $user?->tenant_id,
            'action'      => $action,
            'model_type'  => $record ? BackupRecord::class : null,
            'model_id'    => $record?->id,
            'description' => $description,
            'ip_address'  => request()?->ip(),
            'user_agent'  => request()?->userAgent(),
        ]);
    }
}
