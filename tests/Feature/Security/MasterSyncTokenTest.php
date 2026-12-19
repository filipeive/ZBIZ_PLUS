<?php

namespace Tests\Feature\Security;

use App\Models\LicenseKey;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\Billing\LicenseService;
use App\Support\Sync\MasterSyncToken;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * C9.1 — sem token mestre por omissão. Valores fictícios; sem HTTP real.
 */
#[Group('c9-security')]
class MasterSyncTokenTest extends TestCase
{
    use RefreshDatabase;

    /** Antigo valor por omissão, público no histórico do código: tem de ser sempre recusado. */
    private const LEGACY_PUBLIC_DEFAULT = 'zbiz_sync_default_token';
    private const FAKE_MASTER = 'c9-fake-master-token-0123456789abcdef';

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected ?string $tmpStorage = null;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed(PlanSeeder::class);
        $this->tenantA = Tenant::create(['name' => 'A', 'slug' => 'c9-a', 'business_type' => 'retail', 'status' => 'active']);
        $this->tenantB = Tenant::create(['name' => 'B', 'slug' => 'c9-b', 'business_type' => 'retail', 'status' => 'active']);
    }

    protected function tearDown(): void
    {
        if ($this->tmpStorage) {
            File::deleteDirectory($this->tmpStorage);
        }
        parent::tearDown();
    }

    private function isolateStorage(): void
    {
        $this->tmpStorage = sys_get_temp_dir() . '/c9-mst-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmpStorage . '/app', 0700, true);
        $this->app->useStoragePath($this->tmpStorage);
    }

    private function ingest(?string $token, array $payload = [])
    {
        $headers = $token === null ? [] : ['X-Sync-Token' => $token];
        return $this->postJson('/api/sync/ingest', $payload + ['tenant_id' => $this->tenantB->id, 'sales' => []], $headers);
    }

    public function test_config_has_no_default_master_token_when_env_is_unset(): void
    {
        $saved = [];
        foreach (['CLOUD_SYNC_TOKEN', 'SYNC_TOKEN'] as $k) {
            $saved[$k] = [getenv($k), $_ENV[$k] ?? null, $_SERVER[$k] ?? null];
            putenv($k); unset($_ENV[$k], $_SERVER[$k]);
        }
        try {
            $services = require base_path('config/services.php');
        } finally {
            foreach ($saved as $k => [$g, $e, $s]) {
                if ($g !== false) { putenv("$k=$g"); }
                if ($e !== null) { $_ENV[$k] = $e; }
                if ($s !== null) { $_SERVER[$k] = $s; }
            }
        }

        $this->assertNull($services['sync']['token']);
        $this->assertStringNotContainsString(self::LEGACY_PUBLIC_DEFAULT, file_get_contents(base_path('config/services.php')));
    }

    public function test_missing_master_token_rejects_every_request(): void
    {
        config(['services.sync.token' => null]);

        $this->assertFalse(MasterSyncToken::isConfigured());
        $this->ingest(null)->assertStatus(401);
        $this->ingest('')->assertStatus(401);
        $this->ingest(self::LEGACY_PUBLIC_DEFAULT)->assertStatus(401);
    }

    public function test_incomplete_or_legacy_configuration_disables_master_token(): void
    {
        foreach (['', '   ', self::LEGACY_PUBLIC_DEFAULT, ' ' . self::LEGACY_PUBLIC_DEFAULT . ' '] as $value) {
            config(['services.sync.token' => $value]);
            $this->assertFalse(MasterSyncToken::isConfigured(), 'Configuração recusada: ' . strlen($value) . ' caracteres');
            $this->ingest($value)->assertStatus(401);
        }
    }

    public function test_invalid_master_token_is_rejected(): void
    {
        config(['services.sync.token' => self::FAKE_MASTER]);

        $this->ingest('c9-wrong-token')->assertStatus(401);
        $this->ingest(self::FAKE_MASTER . 'x')->assertStatus(401);
        $this->ingest(self::LEGACY_PUBLIC_DEFAULT)->assertStatus(401);
    }

    public function test_correct_master_token_is_accepted(): void
    {
        config(['services.sync.token' => self::FAKE_MASTER]);

        $this->ingest(self::FAKE_MASTER)->assertOk();
    }

    public function test_tenant_license_token_cannot_write_into_another_tenant(): void
    {
        config(['services.sync.token' => self::FAKE_MASTER, 'license.signing_key' => 'c9-fake-signing-key-xxxxxxxxxxxxxxxxxxxx']);
        $plan = Plan::where('slug', 'pro')->firstOrFail();
        $issued = app(LicenseService::class)->issue($this->tenantA, $plan, now(), now()->addDays(30), 'offline');

        $this->ingest($issued['key_code'])->assertStatus(403);

        $this->isolateStorage();
        $this->post('/api/sync/backup-upload', [
            'backup_file' => UploadedFile::fake()->create('x.sql', 1),
            'tenant_id'   => $this->tenantB->id,
            'filename'    => 'c9_cross.sql',
        ], ['X-Sync-Token' => $issued['key_code'], 'Accept' => 'application/json'])->assertOk();

        $this->assertFileExists($this->tmpStorage . '/app/cloud_backups/tenant_' . $this->tenantA->id . '/c9_cross.sql');
        $this->assertFileDoesNotExist($this->tmpStorage . '/app/cloud_backups/tenant_' . $this->tenantB->id . '/c9_cross.sql');
    }

    public function test_backup_upload_with_master_token_requires_an_existing_tenant(): void
    {
        config(['services.sync.token' => self::FAKE_MASTER]);
        $this->isolateStorage();
        $headers = ['X-Sync-Token' => self::FAKE_MASTER, 'Accept' => 'application/json'];

        $this->post('/api/sync/backup-upload', ['backup_file' => UploadedFile::fake()->create('a.sql', 1)], $headers)
            ->assertStatus(422);
        $this->post('/api/sync/backup-upload', ['backup_file' => UploadedFile::fake()->create('a.sql', 1), 'tenant_id' => 999999], $headers)
            ->assertStatus(422);
        $this->assertDirectoryDoesNotExist($this->tmpStorage . '/app/cloud_backups/tenant_1');
    }

    public function test_production_without_master_token_fails_closed_and_does_not_log_tokens(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.env' => 'production', 'services.sync.token' => null]);
        Log::spy();

        $this->ingest(self::LEGACY_PUBLIC_DEFAULT)->assertStatus(401);
        $response = $this->ingest('c9-probe-token-value');
        $response->assertStatus(401);
        $this->assertStringNotContainsString('c9-probe-token-value', $response->getContent());

        Log::shouldNotHaveReceived('info', [\Mockery::on(fn ($m) => str_contains((string) $m, 'c9-probe'))]);
    }

    public function test_sync_push_refuses_to_send_without_a_configured_token(): void
    {
        config(['services.sync.token' => null, 'services.sync.cloud_url' => 'https://cloud.invalid/api/sync/ingest']);
        Http::fake();

        $this->artisan('zbiz:sync-push', ['--tenant' => $this->tenantA->id])->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_backup_cloud_push_refuses_to_send_without_a_configured_token(): void
    {
        config(['services.sync.token' => null, 'services.sync.cloud_url' => 'https://cloud.invalid/api/sync/ingest']);
        $this->isolateStorage();
        File::makeDirectory($this->tmpStorage . '/app/backups', 0700, true);
        File::put($this->tmpStorage . '/app/backups/backup_t1_fake.sql', "-- fake\n");
        \App\Models\BackupRecord::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(), 'scope' => 'tenant', 'tenant_id' => $this->tenantA->id,
            'filename' => 'backup_t1_fake.sql', 'size_bytes' => 8, 'source' => 'web',
        ]);
        Http::fake();

        $this->artisan('zbiz:backup-cloud-push', ['filename' => 'backup_t1_fake.sql', '--tenant' => $this->tenantA->id])
            ->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_offline_setup_does_not_write_a_default_token(): void
    {
        $env = sys_get_temp_dir() . '/c9_offline_' . bin2hex(random_bytes(4)) . '.env';
        file_put_contents($env, "APP_NAME=ZBIZ\nAPP_KEY=\nCLOUD_SYNC_TOKEN=c9-existing-installation-token\n");
        try {
            $this->artisan('zbiz:offline-setup', ['--db' => 'sqlite', '--env-path' => $env, '--no-migrate' => true])
                ->assertExitCode(0);
            $content = (string) file_get_contents($env);
            $this->assertStringNotContainsString(self::LEGACY_PUBLIC_DEFAULT, $content);
            $this->assertStringContainsString('CLOUD_SYNC_TOKEN=c9-existing-installation-token', $content);
        } finally {
            @unlink($env);
        }
    }
}
