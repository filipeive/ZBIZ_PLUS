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

    /** C11 §9 (P3, expectativa alterada): no servidor multi-empresa o admin obtém só a exportação filtrada. */
    public function test_tenant_admin_gets_only_filtered_export_on_multi_tenant_server(): void
    {
        $this->buildSecurityTenants();
        $this->actAsTenantUser($this->adminA)->post('/settings/backups/create');
        $record = BackupRecord::firstOrFail();
        $this->assertSame(['tenant', $this->tenantA->id], [$record->scope, $record->tenant_id]);
        $sql = File::get($this->tmpStorage . '/app/backups/' . $record->filename);
        $this->assertStringNotContainsString($this->adminB->email, $sql);
        $this->assertStringNotContainsString($this->superAdmin->email, $sql);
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
     * C10-F08 (corrigido no C11.8): com uma só empresa, um ficheiro antigo sem registo fica
     * "unclassified" (só plataforma) e não é descarregável pelo administrador até ser classificado.
     */
    public function test_c10_f08_legacy_file_is_not_adopted_as_tenant_backup(): void
    {
        [, $admin] = $this->soleTenantInstall();
        File::put($this->tmpStorage . '/app/backups/backup_old_multi_company.sql', "-- dump com dados de OUTRA-EMPRESA-C10\n");

        $this->assertCount(0, app(BackupService::class)->visibleTo($admin));
        $record = \App\Models\BackupRecord::firstOrFail();
        $this->assertSame('unclassified', $record->scope);
        $this->assertNull($record->tenant_id);
        $this->actingAs($admin)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();
    }

    /**
     * C10-E4 (corrigido no C11.8): com linhas sem tenant (ex.: o super admin da plataforma) o
     * dump completo é um backup de plataforma; o administrador da empresa não o cria nem vê.
     */
    public function test_c10_e4_sole_tenant_backup_with_platform_rows_is_platform_scoped(): void
    {
        [, $admin] = $this->soleTenantInstall();
        User::create([
            'tenant_id' => null, 'branch_id' => null,
            'role_id' => Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web'])->id,
            'name' => 'Plataforma C10', 'email' => 'owner@c10.invalid', 'password' => Hash::make('owner-c10'), 'is_active' => true,
        ]);

        // C11 §9 (P3): o admin obtém a exportação filtrada (sem a conta de plataforma), nunca o dump completo.
        $this->assertNull(app(BackupService::class)->tenantOwningFullDump());
        $this->actingAs($admin)->post('/settings/backups/create')->assertSessionHas('success');
        $own = BackupRecord::firstOrFail();
        $this->assertStringContainsString('_empresa_', $own->filename);
        $this->assertStringNotContainsString('owner@c10.invalid', File::get($this->tmpStorage . '/app/backups/' . $own->filename));
        $own->delete();

        $record = app(BackupService::class)->create(null, 'cli');
        $this->assertSame('platform', $record->scope);
        $this->assertNull($record->tenant_id);
        $this->assertCount(0, app(BackupService::class)->visibleTo($admin));
    }
}
