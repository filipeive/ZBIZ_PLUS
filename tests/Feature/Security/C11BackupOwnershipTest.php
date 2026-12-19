<?php

namespace Tests\Feature\Security;

use App\Models\BackupRecord;
use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\Backups\BackupService;
use App\Services\Backups\DatabaseDumper;
use App\Services\Backups\TenantDumpEligibility;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\FakeDatabaseDumper;
use Tests\TestCase;

/**
 * C11.8 (C10-F08/E4): backups fail-closed. Storage temporário e dumper fictício:
 * nenhum backup real é lido, alterado ou criado.
 */
#[Group('c11-remediation')]
class C11BackupOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;
    private Tenant $tenant;
    private Branch $branch;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $plan = Plan::create(['name' => 'P', 'slug' => 'p-c11-bk', 'monthly_price' => 1, 'features' => ['sales'], 'max_users' => 0, 'is_active' => true]);
        $this->tenant = Tenant::create(['name' => 'Única C11', 'slug' => 'unica-c11', 'business_type' => 'retail', 'status' => 'active', 'installation_mode' => 'offline']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'U1', 'is_main' => true, 'is_active' => true]);
        Subscription::create(['tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);
        $this->admin = User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'role_id' => Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web'])->id,
            'name' => 'Admin', 'email' => 'admin@c11bk.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);

        $this->tmp = sys_get_temp_dir() . '/c11-bk-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmp . '/app/backups', 0700, true);
        $this->app->useStoragePath($this->tmp);
        $this->app->instance(DatabaseDumper::class, new FakeDatabaseDumper());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function service(): BackupService
    {
        return app(BackupService::class);
    }

    private function legacy(string $name, string $content = "-- legacy\n"): string
    {
        File::put($this->tmp . '/app/backups/' . $name, $content);

        return $name;
    }

    private function superAdmin(): User
    {
        return User::create([
            'tenant_id' => null, 'branch_id' => null,
            'role_id' => Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web'])->id,
            'name' => 'Plataforma', 'email' => 'owner@c11bk.invalid', 'password' => Hash::make('owner-c11'), 'is_active' => true,
        ]);
    }

    // ------------------------------------------------------------ E4: elegibilidade

    public function test_clean_single_company_install_keeps_offline_backups_working(): void
    {
        $this->assertGreaterThan(0, DB::table('financial_accounts')->whereNull('tenant_id')->count(), 'contas-modelo das migrações');
        $this->assertSame([], app(TenantDumpEligibility::class)->foreignRows($this->tenant));

        $this->actingAs($this->admin)->post('/settings/backups/create')->assertSessionHas('success');
        $record = BackupRecord::firstOrFail();
        $this->assertSame(['tenant', $this->tenant->id, 'web'], [$record->scope, $record->tenant_id, $record->source]);
        $this->assertNotNull($record->sha256);
        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertOk();
    }

    /**
     * C11 §9 (P3, expectativa alterada): com uma conta de plataforma na base de dados o dump
     * completo continua a ser da plataforma, mas o admin da empresa obtém uma exportação
     * filtrada só com os dados dela (sem a conta de plataforma).
     */
    public function test_platform_account_makes_full_dump_platform_and_tenant_gets_filtered_export(): void
    {
        $owner = $this->superAdmin();
        $this->assertSame(['users' => 1], app(TenantDumpEligibility::class)->foreignRows($this->tenant));
        $this->assertNull($this->service()->tenantOwningFullDump());

        $this->actingAs($this->admin)->post('/settings/backups/create')->assertSessionHas('success');
        $tenantRecord = BackupRecord::firstOrFail();
        $this->assertSame(['tenant', $this->tenant->id], [$tenantRecord->scope, $tenantRecord->tenant_id]);
        $this->assertStringContainsString('_empresa_', $tenantRecord->filename);
        $sql = File::get($this->service()->pathFor($tenantRecord));
        $this->assertStringContainsString('admin@c11bk.invalid', $sql);
        $this->assertStringNotContainsString('owner@c11bk.invalid', $sql);
        $this->assertStringNotContainsString('owner-c11', $sql);

        $record = $this->service()->create($owner, 'web');
        $this->assertSame('platform', $record->scope);
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();
        $this->actingAs($this->admin)->get("/settings/backups/{$tenantRecord->uuid}/download")->assertOk();
        $this->actingAs($owner)->get("/settings/backups/{$record->uuid}/download")->assertOk();
    }

    public function test_rows_of_another_tenant_make_full_dump_platform_and_export_excludes_them(): void
    {
        // Linha órfã de outra empresa (ex.: empresa apagada) numa tabela com tenant_id.
        DB::table('financial_accounts')->insert([
            'tenant_id' => $this->tenant->id + 100, 'name' => 'Conta de outra empresa', 'slug' => 'outra-' . Str::random(4),
            'type' => 'cash', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertArrayHasKey('financial_accounts', app(TenantDumpEligibility::class)->foreignRows($this->tenant));
        $this->assertNull($this->service()->tenantOwningFullDump());
        $this->assertTrue($this->service()->canCreate($this->admin));

        $record = $this->service()->create($this->admin, 'web');
        $this->assertSame(['tenant', $this->tenant->id], [$record->scope, $record->tenant_id]);
        $this->assertStringNotContainsString('Conta de outra empresa', File::get($this->service()->pathFor($record)));
    }

    public function test_multi_tenant_server_full_dump_is_always_platform(): void
    {
        Tenant::create(['name' => 'Outra', 'slug' => 'outra-c11', 'business_type' => 'retail', 'status' => 'active']);

        $this->assertTrue($this->service()->canCreate($this->admin), 'exportação filtrada da própria empresa');
        $this->assertSame('platform', $this->service()->create(null, 'cli')->scope);
    }

    public function test_unclassified_table_without_tenant_column_fails_closed(): void
    {
        $this->superAdmin(); // força a exportação filtrada
        \Illuminate\Support\Facades\Schema::create('c11_s9_unknown', fn ($t) => $t->id());

        $error = null;
        try {
            $this->service()->create($this->admin, 'web');
        } catch (\RuntimeException $e) {
            $error = $e->getMessage();
        }
        $this->assertNotNull($error, 'deveria recusar uma tabela não classificada');
        $this->assertStringContainsString('c11_s9_unknown', $error);
        $this->assertSame(0, BackupRecord::count());
        $this->assertSame([], File::glob($this->service()->directory() . '/*_empresa_*'));
    }

    // ------------------------------------------------------------ F08: ficheiros antigos

    public function test_legacy_files_are_unclassified_with_hash_and_untouched(): void
    {
        $name = $this->legacy('backup_t' . $this->tenant->id . '_2025-01-01.sql', "-- conteúdo antigo\n");
        $before = hash_file('sha256', $this->tmp . '/app/backups/' . $name);

        $this->assertCount(0, $this->service()->visibleTo($this->admin));
        $record = BackupRecord::firstOrFail();
        $this->assertSame(['unclassified', null, 'legacy', $before], [$record->scope, $record->tenant_id, $record->source, $record->sha256]);

        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();
        $this->actingAs($this->admin)->delete("/settings/backups/{$record->uuid}")->assertNotFound();
        $this->actingAs($this->admin)->post("/settings/backups/{$record->uuid}/cloud-push")->assertNotFound();
        $this->assertSame($before, hash_file('sha256', $this->tmp . '/app/backups/' . $name));

        $owner = $this->superAdmin();
        $this->assertCount(1, $this->service()->visibleTo($owner));
    }

    public function test_records_auto_adopted_as_tenant_by_c9_lose_tenant_access_until_classified(): void
    {
        $name = $this->legacy('backup_antigo_c9.sql');
        BackupRecord::create([
            'uuid' => (string) Str::uuid(), 'scope' => 'tenant', 'tenant_id' => $this->tenant->id,
            'filename' => $name, 'size_bytes' => 10, 'source' => 'legacy',
        ]);
        $record = BackupRecord::firstOrFail();

        $this->assertCount(0, $this->service()->visibleTo($this->admin));
        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();
        $this->artisan('zbiz:backup-cloud-push', ['filename' => $name])
            ->expectsOutputToContain('sem dono comprovado')->assertExitCode(1);
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------ classificação

    public function test_listing_shows_unclassified_backups(): void
    {
        $name = $this->legacy('backup_x.sql');

        $this->artisan('zbiz:backups:classify')->expectsOutputToContain($name)->assertExitCode(0);
    }

    public function test_classification_requires_target_note_and_attestation(): void
    {
        $this->legacy('backup_y.sql');
        $this->service()->adoptLegacyFiles();
        $uuid = BackupRecord::firstOrFail()->uuid;

        $this->artisan('zbiz:backups:classify', ['uuid' => $uuid, '--note' => 'x'])->assertExitCode(1);
        $this->artisan('zbiz:backups:classify', ['uuid' => $uuid, '--tenant' => $this->tenant->id, '--platform' => true, '--note' => 'x'])->assertExitCode(1);
        $this->artisan('zbiz:backups:classify', ['uuid' => $uuid, '--tenant' => $this->tenant->id, '--attest' => true])->assertExitCode(1);
        $this->artisan('zbiz:backups:classify', ['uuid' => $uuid, '--tenant' => $this->tenant->id, '--note' => 'x'])->assertExitCode(1);
        $this->artisan('zbiz:backups:classify', ['uuid' => $uuid, '--tenant' => 99999, '--attest' => true, '--note' => 'x'])->assertExitCode(1);

        $this->assertSame('unclassified', BackupRecord::firstOrFail()->scope);
    }

    public function test_cancelled_confirmation_changes_nothing(): void
    {
        $name = $this->legacy('backup_z.sql');
        $this->service()->adoptLegacyFiles();
        $uuid = BackupRecord::firstOrFail()->uuid;

        $this->artisan('zbiz:backups:classify', ['uuid' => $uuid, '--platform' => true, '--note' => 'verificado'])
            ->expectsConfirmation("Classificar {$name} como backup da plataforma?", 'no')
            ->assertExitCode(1);

        $this->assertSame('unclassified', BackupRecord::firstOrFail()->scope);
    }

    public function test_classification_is_audited_and_platform_target_stays_platform_only(): void
    {
        $name = $this->legacy('backup_w.sql');
        $this->service()->adoptLegacyFiles();
        $record = BackupRecord::firstOrFail();

        $this->artisan('zbiz:backups:classify', ['uuid' => $record->uuid, '--platform' => true, '--note' => 'dump multi-empresa', '--no-interaction' => true])
            ->assertExitCode(0);

        $record->refresh();
        $this->assertSame(['platform', 'legacy_classified'], [$record->scope, $record->source]);
        $this->assertTrue(UserActivity::where('action', 'backup_classified')->where('model_id', $record->id)->exists());
        $this->assertCount(0, $this->service()->visibleTo($this->admin));
    }

    public function test_classification_refuses_modified_files_and_non_legacy_records(): void
    {
        $name = $this->legacy('backup_v.sql', "-- original\n");
        $this->service()->adoptLegacyFiles();
        $record = BackupRecord::firstOrFail();
        File::put($this->tmp . '/app/backups/' . $name, "-- adulterado\n");

        $this->artisan('zbiz:backups:classify', ['uuid' => $record->uuid, '--tenant' => $this->tenant->id, '--attest' => true, '--note' => 'x', '--no-interaction' => true])
            ->assertExitCode(1);
        $this->assertSame('unclassified', $record->fresh()->scope);

        $fresh = $this->service()->create($this->admin, 'web');
        $this->artisan('zbiz:backups:classify', ['uuid' => $fresh->uuid, '--platform' => true, '--note' => 'x', '--no-interaction' => true])
            ->assertExitCode(1);
        $this->assertSame('tenant', $fresh->fresh()->scope);
    }
}
