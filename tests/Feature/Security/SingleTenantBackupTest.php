<?php

namespace Tests\Feature\Security;

use App\Models\BackupRecord;
use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Backups\DatabaseDumper;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\FakeDatabaseDumper;
use Tests\TestCase;

/** C9.4 — instalação com uma só empresa (ex.: offline): o administrador gere os seus backups. */
#[Group('c9-security')]
class SingleTenantBackupTest extends TestCase
{
    use RefreshDatabase;

    protected string $tmpStorage;
    protected Tenant $tenant;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $plan = Plan::create(['name' => 'P', 'slug' => 'p-c9-single', 'monthly_price' => 1, 'features' => ['sales'], 'max_users' => 0, 'is_active' => true]);
        $this->tenant = Tenant::create(['name' => 'Única', 'slug' => 'unica-c9', 'business_type' => 'retail', 'status' => 'active', 'installation_mode' => 'offline']);
        $branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'U1', 'is_main' => true, 'is_active' => true]);
        Subscription::create(['tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);
        $this->admin = User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $branch->id,
            'role_id' => Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web'])->id,
            'name' => 'Admin', 'email' => 'admin@unica.invalid', 'password' => Hash::make('password-c9'), 'is_active' => true,
        ]);
        app(TenantContext::class)->setTenant($this->tenant)->setBranch($branch);

        $this->tmpStorage = sys_get_temp_dir() . '/c9-single-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmpStorage . '/app/backups', 0700, true);
        $this->app->useStoragePath($this->tmpStorage);
        $this->app->instance(DatabaseDumper::class, new FakeDatabaseDumper());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmpStorage);
        parent::tearDown();
    }

    public function test_admin_creates_lists_downloads_and_deletes_own_backups(): void
    {
        $this->actingAs($this->admin)->post('/settings/backups/create')->assertSessionHas('success');
        $record = BackupRecord::firstOrFail();

        $this->assertSame('tenant', $record->scope);
        $this->assertSame($this->tenant->id, $record->tenant_id);
        $this->actingAs($this->admin)->get('/settings?tab=backups')->assertSee($record->filename);
        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertOk();
        $this->actingAs($this->admin)->delete("/settings/backups/{$record->uuid}")->assertSessionHas('success');
        $this->assertSame(0, BackupRecord::count());
    }

    /**
     * C11.8 (C10-F08): um ficheiro antigo já não é atribuído automaticamente à empresa. Continua
     * recuperável: a plataforma classifica-o explicitamente e só então o administrador o vê.
     */
    public function test_existing_backups_of_a_single_tenant_installation_remain_recoverable(): void
    {
        $name = 'backup_t' . $this->tenant->id . '_2026-01-01.sql';
        File::put($this->tmpStorage . '/app/backups/' . $name, "-- old\n");
        $hash = hash_file('sha256', $this->tmpStorage . '/app/backups/' . $name);

        $this->actingAs($this->admin)->get('/settings?tab=backups')->assertDontSee($name);
        $record = BackupRecord::firstOrFail();
        $this->assertSame('unclassified', $record->scope);
        $this->assertSame('legacy', $record->source);
        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertNotFound();

        $this->artisan('zbiz:backups:classify', [
            'uuid' => $record->uuid, '--tenant' => $this->tenant->id, '--attest' => true, '--note' => 'conteúdo verificado',
        ])->expectsConfirmation("Classificar {$name} como backup da empresa {$this->tenant->id} ({$this->tenant->name})?", 'yes')
            ->assertExitCode(0);

        $this->actingAs($this->admin)->get('/settings?tab=backups')->assertSee($name);
        $this->actingAs($this->admin)->get("/settings/backups/{$record->uuid}/download")->assertOk();
        $this->assertSame($hash, hash_file('sha256', $this->tmpStorage . '/app/backups/' . $name), 'ficheiro inalterado');
    }

    public function test_cli_push_sends_tenant_backup_with_configured_destination(): void
    {
        config(['services.sync.cloud_url' => 'https://cloud.zbiz.test/api/sync/ingest', 'services.sync.token' => 'c9-fake-installation-token-0001']);
        Http::fake(['https://cloud.zbiz.test/*' => Http::response(['success' => true, 'message' => 'ok'], 200)]);

        $this->artisan('zbiz:backup-cloud-push', ['--create' => true])->assertExitCode(0);

        Http::assertSent(fn ($r) => $r->url() === 'https://cloud.zbiz.test/api/sync/backup-upload'
            && $r->header('X-Sync-Token')[0] === 'c9-fake-installation-token-0001');
    }
}
