<?php

namespace Tests\Feature\Security;

use App\Models\BackupRecord;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Backups\BackupService;
use App\Services\Backups\DatabaseDumper;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\Support\FakeDatabaseDumper;
use Tests\TestCase;

/**
 * C10 — auditoria independente do C9.4 (isolamento de backups). Usa um
 * directório de armazenamento temporário: nenhum backup real é lido ou alterado.
 */
#[Group('c10-audit')]
class C10BackupAuditTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    protected string $tmpStorage;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->tmpStorage = sys_get_temp_dir() . '/c10-bk-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmpStorage . '/app/backups', 0700, true);
        File::put($this->tmpStorage . '/secret.env', "NOT_A_BACKUP=1\n");
        $this->app->useStoragePath($this->tmpStorage);
        $this->app->instance(DatabaseDumper::class, new FakeDatabaseDumper());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpStorage);
        parent::tearDown();
    }

    private function record(?int $tenantId, string $scope, string $name): BackupRecord
    {
        File::put($this->tmpStorage . '/app/backups/' . $name, "-- {$name}\n");

        return BackupRecord::create([
            'uuid' => (string) Str::uuid(), 'scope' => $scope, 'tenant_id' => $tenantId,
            'filename' => $name, 'size_bytes' => 10, 'source' => 'web',
        ]);
    }

    /** Matriz: identificadores alheios, nomes de ficheiro e travessia devolvem 404 e nada é alterado. */
    public function test_foreign_identifiers_filenames_and_traversal_are_rejected_on_every_action(): void
    {
        $this->buildSecurityTenants();
        $b = $this->record($this->tenantB->id, 'tenant', 'backup_tB_c10.sql');
        $p = $this->record(null, 'platform', 'backup_platform_c10.sql');

        $ids = [
            $b->uuid, $p->uuid, $b->filename, $p->filename,
            '..%2F..%2Fsecret.env', '..%2Fsecret.env', urlencode('../../secret.env'),
            strtoupper($b->uuid), (string) $b->id, (string) Str::uuid(),
        ];

        foreach ($ids as $id) {
            $this->actAsTenantUser($this->adminA)->get("/settings/backups/{$id}/download")->assertNotFound();
            $this->actAsTenantUser($this->adminA)->delete("/settings/backups/{$id}")->assertNotFound();
            $this->actAsTenantUser($this->adminA)->post("/settings/backups/{$id}/cloud-push")->assertNotFound();
        }

        $this->assertFileExists($this->tmpStorage . '/app/backups/backup_tB_c10.sql');
        $this->assertFileExists($this->tmpStorage . '/app/backups/backup_platform_c10.sql');
        $this->assertSame(2, BackupRecord::count());
    }

    public function test_tenant_admin_cannot_create_backup_on_multi_tenant_server(): void
    {
        $this->buildSecurityTenants();
        $this->actAsTenantUser($this->adminA)->post('/settings/backups/create');
        $this->assertSame(0, BackupRecord::count());
    }

    private function soleTenantInstall(): array
    {
        $tenant = Tenant::create(['name' => 'Única C10', 'slug' => 'unica-c10', 'business_type' => 'retail', 'status' => 'active', 'installation_mode' => 'offline']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'U10', 'is_main' => true, 'is_active' => true]);
        $admin = User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id,
            'role_id' => Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web'])->id,
            'name' => 'Admin C10', 'email' => 'admin@unica-c10.invalid', 'password' => Hash::make('password-c10'), 'is_active' => true,
        ]);
        app(TenantContext::class)->setTenant($tenant)->setBranch($branch);

        return [$tenant, $admin];
    }

    /**
     * CARACTERIZAÇÃO C10-F08: com uma só empresa, um ficheiro antigo sem registo é adoptado
     * como backup do tenant sem inspecção do conteúdo (pode ser um dump de quando havia
     * várias empresas, ou copiado de outro servidor) e fica descarregável pelo administrador.
     */
    public function test_characterization_legacy_file_is_adopted_as_tenant_backup_without_content_proof(): void
    {
        [$tenant, $admin] = $this->soleTenantInstall();
        File::put($this->tmpStorage . '/app/backups/backup_old_multi_company.sql', "-- dump com dados de OUTRA-EMPRESA-C10\n");

        $records = app(BackupService::class)->visibleTo($admin);

        $this->assertCount(1, $records);
        $this->assertSame('tenant', $records[0]->scope);
        $this->assertSame($tenant->id, $records[0]->tenant_id);
        $this->actingAs($admin)->get("/settings/backups/{$records[0]->uuid}/download")->assertOk();
    }

    /**
     * CARACTERIZAÇÃO C10-E4: a classificação "tenant" ignora linhas sem tenant_id (ex.: o
     * super admin da plataforma, definições globais) que o dump completo também contém.
     */
    public function test_characterization_sole_tenant_backup_ignores_tenantless_rows(): void
    {
        [$tenant, $admin] = $this->soleTenantInstall();
        User::create([
            'tenant_id' => null, 'branch_id' => null,
            'role_id' => Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web'])->id,
            'name' => 'Plataforma C10', 'email' => 'owner@c10.invalid', 'password' => Hash::make('owner-c10'), 'is_active' => true,
        ]);

        $record = app(BackupService::class)->create($admin);

        $this->assertSame('tenant', $record->scope);
        $this->assertSame($tenant->id, $record->tenant_id);
        $this->assertGreaterThan(0, User::whereNull('tenant_id')->count());
    }
}
