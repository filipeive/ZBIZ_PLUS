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
use Illuminate\Support\Facades\Schema;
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
    public function __construct(
        private readonly DatabaseDumper $dumper,
        private readonly TenantDumpEligibility $eligibility,
        private readonly TenantScopedDumper $scopedDumper,
    ) {
    }

    /**
     * C11.8: a empresa a que um dump completo pertence, ou null se o dump for da plataforma
     * (várias empresas, nenhuma, ou dados de plataforma/outras empresas na base de dados).
     */
    public function tenantOwningFullDump(): ?Tenant
    {
        $sole = $this->soleTenant();

        return $sole && $this->eligibility->isEligible($sole) ? $sole : null;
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

        // C11 §9 (P3): um utilizador de empresa tem sempre o backup da sua empresa
        // (completo se a base de dados só tiver os dados dela; caso contrário, filtrado).
        return $user->tenant_id !== null
            && Tenant::withoutGlobalScopes()->whereKey($user->tenant_id)->exists();
    }

    /**
     * Regista ficheiros existentes sem registo. Não altera os ficheiros.
     * C11.8 (C10-F08): sem prova de propriedade, ficam "unclassified" (só a plataforma os vê)
     * até serem classificados explicitamente com `zbiz:backups:classify`.
     */
    public function adoptLegacyFiles(): void
    {
        if (!Schema::hasTable('backup_records')) {
            return;
        }

        $dir = $this->directory();
        if (!File::isDirectory($dir)) {
            return;
        }

        $known = BackupRecord::query()->pluck('filename')->all();

        foreach (File::files($dir) as $file) {
            $name = $file->getFilename();
            if (in_array($name, $known, true) || str_starts_with($name, '.') || strlen($name) > 191) {
                continue;
            }

            BackupRecord::query()->firstOrCreate(['filename' => $name], [
                'uuid'       => (string) Str::uuid(),
                'scope'      => BackupRecord::SCOPE_UNCLASSIFIED,
                'tenant_id'  => null,
                'size_bytes' => $file->getSize(),
                'sha256'     => hash_file('sha256', $file->getPathname()) ?: null,
                'source'     => BackupRecord::SOURCE_LEGACY,
            ]);
        }
    }

    /**
     * C11.8: classificação explícita de um backup antigo pela plataforma (CLI).
     * Não altera o ficheiro; verifica que o conteúdo não mudou desde o registo.
     */
    public function classifyLegacy(BackupRecord $record, string $scope, ?Tenant $tenant, string $note): BackupRecord
    {
        if (!in_array($record->source, [BackupRecord::SOURCE_LEGACY, BackupRecord::SOURCE_LEGACY_CLASSIFIED], true)) {
            throw new \InvalidArgumentException('Só backups antigos (legacy) são classificados manualmente.');
        }
        if (!in_array($scope, [BackupRecord::SCOPE_PLATFORM, BackupRecord::SCOPE_TENANT], true)
            || ($scope === BackupRecord::SCOPE_TENANT) !== ($tenant !== null)) {
            throw new \InvalidArgumentException('Classificação inválida.');
        }
        $path = $this->pathFor($record);
        if (!File::isFile($path)) {
            throw new \RuntimeException('Ficheiro de backup inexistente.');
        }
        $sha = hash_file('sha256', $path);
        if ($record->sha256 !== null && !hash_equals($record->sha256, (string) $sha)) {
            throw new \RuntimeException('O conteúdo do ficheiro mudou desde o registo; classificação recusada.');
        }

        $record->forceFill([
            'scope'     => $scope,
            'tenant_id' => $tenant?->id,
            'sha256'    => $sha,
            'source'    => BackupRecord::SOURCE_LEGACY_CLASSIFIED,
        ])->save();

        $this->audit(null, 'backup_classified', $record, sprintf(
            'Backup antigo %s classificado como %s%s (sha256 %s). Nota: %s',
            $record->filename, $scope, $tenant ? " do tenant {$tenant->id}" : '', substr((string) $sha, 0, 16), Str::limit($note, 200)
        ));

        return $record;
    }

    /** @return Collection<int, BackupRecord> */
    public function visibleTo(User $user): Collection
    {
        if (!Schema::hasTable('backup_records')) {
            return collect();
        }

        $this->adoptLegacyFiles();

        $query = BackupRecord::query()->latest('id');
        if (!$user->isSuperAdmin()) {
            $query->where('scope', BackupRecord::SCOPE_TENANT)->where('tenant_id', $user->tenant_id)
                ->where('source', '<>', BackupRecord::SOURCE_LEGACY);
        }

        return $query->get()
            ->filter(fn (BackupRecord $r) => ($user->isSuperAdmin() || $r->isTenantOwned()) && File::isFile($this->pathFor($r)))
            ->values();
    }

    public function canAccess(User $user, BackupRecord $record): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $record->isTenantOwned()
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
            throw new AuthorizationException('Esta base de dados contém dados de outras empresas ou da plataforma: os backups completos são geridos pela plataforma.');
        }

        // C11.8 (C10-E4): o dump completo só é do tenant se a base de dados só tiver dados dele.
        $fullOwner = $this->tenantOwningFullDump();
        $scopedTenant = null;
        if ($user !== null && !$user->isSuperAdmin()) {
            $userTenant = Tenant::withoutGlobalScopes()->findOrFail($user->tenant_id);
            if (!$fullOwner || (int) $fullOwner->id !== (int) $userTenant->id) {
                // C11 §9 (P3): exportação filtrada só com os dados desta empresa.
                $scopedTenant = $userTenant;
            }
        }
        $tenant = $scopedTenant ?? $fullOwner;
        $scope = $tenant ? BackupRecord::SCOPE_TENANT : BackupRecord::SCOPE_PLATFORM;

        File::ensureDirectoryExists($this->directory(), 0750);
        $ext = $scopedTenant === null
            && config('database.connections.' . config('database.default') . '.driver') === 'sqlite' ? 'sqlite' : 'sql';
        $filename = sprintf('backup_%s%s_%s_%s_%s.%s',
            $scope === BackupRecord::SCOPE_TENANT ? 't' . $tenant->id : 'platform',
            $scopedTenant ? '_empresa' : '',
            date('Y-m-d_H-i-s'), Str::lower(Str::random(6)), $source, $ext);
        $path = $this->directory() . '/' . $filename;

        try {
            $scopedTenant ? $this->scopedDumper->dump($scopedTenant, $path) : $this->dumper->dump($path);
        } catch (\Throwable $e) {
            File::delete($path);
            throw $e;
        }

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

        $this->audit($user, 'backup_created', $record, 'Backup criado (' . $scope . ($scopedTenant ? ', exportação filtrada da empresa' : '') . ')');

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
            // C11.8: operações de CLI (sem utilizador) ficam associadas ao dono do backup.
            'tenant_id'   => $user ? $user->tenant_id : $record?->tenant_id,
            'action'      => $action,
            'model_type'  => $record ? BackupRecord::class : null,
            'model_id'    => $record?->id,
            'description' => $description,
            'ip_address'  => request()?->ip(),
            'user_agent'  => request()?->userAgent(),
        ]);
    }
}
