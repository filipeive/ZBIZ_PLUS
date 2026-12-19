<?php

namespace Tests\Feature\Security;

use App\Models\BackupRecord;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\Backups\DatabaseDumper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\Support\FakeDatabaseDumper;
use Tests\TestCase;

/** C9.4 — servidor com várias empresas: dois tenants e um super admin. */
#[Group('c9-security')]
class BackupIsolationTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    protected string $tmpStorage;
    protected FakeDatabaseDumper $dumper;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->buildSecurityTenants();

        $this->tmpStorage = sys_get_temp_dir() . '/c9-bk-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmpStorage . '/app/backups', 0700, true);
        $this->app->useStoragePath($this->tmpStorage);
        $this->dumper = new FakeDatabaseDumper();
        $this->app->instance(DatabaseDumper::class, $this->dumper);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpStorage);
        parent::tearDown();
    }

    private function legacyFile(string $name, string $content = "-- legacy\n"): string
    {
        File::put($this->tmpStorage . '/app/backups/' . $name, $content);

        return $name;
    }

    private function tenantRecord(int $tenantId, string $name): BackupRecord
    {
        $this->legacyFile($name);

        return BackupRecord::create([
            'uuid' => (string) Str::uuid(), 'scope' => 'tenant', 'tenant_id' => $tenantId,
            'filename' => $name, 'size_bytes' => 10, 'source' => 'web',
        ]);
    }

    public function test_legacy_full_dumps_become_platform_backups_and_are_not_modified(): void
    {
        $files = [
            $this->legacyFile('backup_t' . $this->tenantA->id . '_2026-01-01.sql', "-- A\n"),
            $this->legacyFile('backup_t' . $this->tenantB->id . '_2026-01-01.sql', "-- B\n"),
            $this->legacyFile('backup_t0_2026-01-01.sql', "-- 0\n"),
        ];
        $hashes = array_map(fn ($f) => hash_file('sha256', $this->tmpStorage . '/app/backups/' . $f), $files);

        $this->actAsTenantUser($this->adminA)->get('/settings?tab=backups')->assertOk()
            ->assertViewHas('backups', []);

        // C11.8: sem prova de propriedade ficam "unclassified" (só plataforma), com sha256 registado.
        $this->assertSame(3, BackupRecord::where('scope', 'unclassified')->whereNull('tenant_id')->whereNotNull('sha256')->count());
        foreach ($files as $i => $f) {
            $this->assertSame($hashes[$i], hash_file('sha256', $this->tmpStorage . '/app/backups/' . $f), 'Ficheiro histórico alterado');
        }

        $html = $this->actingAs($this->superAdmin)->get('/settings?tab=backups')->assertOk()->getContent();
        foreach ($files as $f) {
            $this->assertStringContainsString($f, $html);
        }
    }

    public function test_tenant_admin_cannot_download_delete_or_push_platform_backups(): void
    {
        $this->legacyFile('backup_t' . $this->tenantA->id . '_own_name.sql');
        app(\App\Services\Backups\BackupService::class)->adoptLegacyFiles();
        $record = BackupRecord::firstOrFail();

        $this->actAsTenantUser($this->adminA)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();
        $this->actAsTenantUser($this->adminA)->delete("/settings/backups/{$record->uuid}")->assertNotFound();
        $this->actAsTenantUser($this->adminA)->post("/settings/backups/{$record->uuid}/cloud-push")->assertNotFound();

        $this->assertFileExists($this->tmpStorage . '/app/backups/' . $record->filename);
        $this->assertTrue(UserActivity::where('action', 'backup_access_denied')->where('user_id', $this->adminA->id)->exists());
    }

    public function test_backup_ids_of_another_tenant_cannot_be_used(): void
    {
        $recordB = $this->tenantRecord($this->tenantB->id, 'backup_tB_owned.sql');

        $this->actAsTenantUser($this->adminA)->get("/settings/backups/{$recordB->uuid}/download")->assertNotFound();
        $this->actAsTenantUser($this->adminA)->delete("/settings/backups/{$recordB->uuid}")->assertNotFound();
        $this->actAsTenantUser($this->managerA)->get("/settings/backups/{$recordB->uuid}/download")->assertNotFound();
        $this->assertFileExists($this->tmpStorage . '/app/backups/backup_tB_owned.sql');

        $this->actAsTenantUser($this->adminB)->get("/settings/backups/{$recordB->uuid}/download")->assertOk();
        $this->actAsTenantUser($this->adminA)->get('/settings?tab=backups')->assertDontSee('backup_tB_owned.sql');
        $this->actAsTenantUser($this->adminB)->get('/settings?tab=backups')->assertSee('backup_tB_owned.sql');
    }

    public function test_filenames_and_traversal_are_not_accepted_as_identifiers(): void
    {
        $this->tenantRecord($this->tenantA->id, 'backup_tA_owned.sql');

        foreach (['backup_tA_owned.sql', '..%2F..%2F.env', 'not-a-uuid', (string) Str::uuid()] as $id) {
            $this->actAsTenantUser($this->adminA)->get("/settings/backups/{$id}/download")->assertNotFound();
        }
    }

    /**
     * C11 §9 (P3, expectativa alterada): num servidor com várias empresas o admin nunca obtém
     * o dump completo; obtém uma exportação filtrada só com os dados da sua empresa.
     */
    public function test_tenant_admin_gets_filtered_export_never_full_dump_on_multi_tenant_server(): void
    {
        $this->actAsTenantUser($this->adminA)->post('/settings/backups/create')->assertSessionHas('success');

        $this->assertSame(0, $this->dumper->calls, 'o dump completo nunca é gerado para o tenant');
        $record = BackupRecord::firstOrFail();
        $this->assertSame(['tenant', $this->tenantA->id], [$record->scope, $record->tenant_id]);
        $sql = File::get($this->tmpStorage . '/app/backups/' . $record->filename);
        $this->assertStringContainsString($this->adminA->email, $sql);
        $this->assertStringNotContainsString($this->adminB->email, $sql);
        $this->assertStringNotContainsString($this->superAdmin->email, $sql);
        $this->assertStringNotContainsString($this->tenantB->slug, $sql);

        $this->app['auth']->forgetGuards();
        $this->actAsTenantUser($this->adminB)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();
    }

    public function test_super_admin_manages_platform_backups(): void
    {
        $this->actingAs($this->superAdmin)->post('/settings/backups/create')->assertSessionHas('success');
        $record = BackupRecord::firstOrFail();

        $this->assertSame('platform', $record->scope);
        $this->assertNull($record->tenant_id);
        $this->assertSame(64, strlen((string) $record->sha256));

        $this->actingAs($this->superAdmin)->get("/settings/backups/{$record->uuid}/download")->assertOk();
        $this->actingAs($this->superAdmin)->post("/settings/backups/{$record->uuid}/cloud-push")->assertSessionHas('error');
        $this->actingAs($this->superAdmin)->delete("/settings/backups/{$record->uuid}")->assertSessionHas('success');
        $this->assertFileDoesNotExist($this->tmpStorage . '/app/backups/' . $record->filename);

        foreach (['backup_created', 'backup_downloaded', 'backup_deleted'] as $action) {
            $this->assertTrue(UserActivity::where('action', $action)->where('user_id', $this->superAdmin->id)->exists(), $action);
        }
    }

    public function test_user_without_backup_permission_is_refused(): void
    {
        $recordA = $this->tenantRecord($this->tenantA->id, 'backup_tA_perm.sql');
        $cashier = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'role_id' => Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web'])->id,
            'name' => 'Caixa', 'email' => 'caixa.a@c9.invalid', 'password' => Hash::make('x-c9-password'), 'is_active' => true,
        ]);

        $this->actAsTenantUser($cashier)->getJson("/settings/backups/{$recordA->uuid}/download")->assertForbidden();
        $this->actAsTenantUser($cashier)->deleteJson("/settings/backups/{$recordA->uuid}")->assertForbidden();
        $this->assertFileExists($this->tmpStorage . '/app/backups/backup_tA_perm.sql');
    }

    public function test_guest_cannot_access_backups(): void
    {
        $recordA = $this->tenantRecord($this->tenantA->id, 'backup_tA_guest.sql');

        $this->get("/settings/backups/{$recordA->uuid}/download")->assertRedirect();
        $this->delete("/settings/backups/{$recordA->uuid}")->assertRedirect();
        $this->assertFileExists($this->tmpStorage . '/app/backups/backup_tA_guest.sql');
    }
}
