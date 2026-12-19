<?php

namespace Tests\Feature\Sync;

use App\Models\Tenant;
use App\Services\Billing\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OfflineSetupAndSyncModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_setup_writes_offline_env_configuration_to_isolated_env_file(): void
    {
        $tempEnv = sys_get_temp_dir() . '/zbiz_offline_setup_test_' . uniqid() . '.env';

        try {
            $this->artisan('zbiz:offline-setup', [
                '--db' => 'sqlite',
                '--cloud-url' => 'https://zbizplus.online/api/sync/ingest',
                '--sync-token' => 'test_offline_sync_tok',
                '--sync-mode' => 'manual',
                '--env-path' => $tempEnv,
                '--no-migrate' => true,
            ])->assertExitCode(0);

            $content = (string) file_get_contents($tempEnv);
            $this->assertStringContainsString('INSTALLATION_MODE=offline', $content);
            $this->assertStringContainsString('DB_CONNECTION=sqlite', $content);
            $this->assertStringContainsString('CLOUD_SYNC_URL=https://zbizplus.online/api/sync/ingest', $content);
            $this->assertStringContainsString('CLOUD_SYNC_TOKEN=test_offline_sync_tok', $content);
            $this->assertStringContainsString('SYNC_MODE=manual', $content);
            $this->assertMatchesRegularExpression('/^APP_KEY=base64:.+/m', $content);
        } finally {
            @unlink($tempEnv);
        }
    }

    public function test_sync_push_auto_skips_when_sync_mode_is_manual(): void
    {
        Tenant::create([
            'name' => 'Loja Offline Manual',
            'slug' => 'loja-offline-manual',
            'business_type' => 'retail',
            'status' => 'active',
            'installation_mode' => 'offline',
        ]);

        config(['services.sync.mode' => 'manual']);
        Http::fake();

        $this->artisan('zbiz:sync-push', ['--auto' => true])
            ->expectsOutputToContain('SYNC_MODE=manual ativo')
            ->assertExitCode(0);

        Http::assertNothingSent();
    }

    public function test_sync_push_auto_exits_cleanly_when_offline_without_internet(): void
    {
        Tenant::create([
            'name' => 'Farmácia Offline Sem Net',
            'slug' => 'farmacia-offline-sem-net',
            'business_type' => 'pharmacy',
            'status' => 'active',
            'installation_mode' => 'offline',
        ]);

        config([
            'services.sync.mode' => 'auto',
            'services.sync.cloud_url' => 'https://zbizplus.online/api/sync/ingest',
            // C9.1: já não há token por omissão; o cenário aqui é "sem internet", não "sem token".
            'services.sync.token' => 'c9-fake-installation-token',
        ]);

        Http::fake(function () {
            throw new ConnectionException('Could not resolve host: zbizplus.online');
        });

        $this->artisan('zbiz:sync-push', ['--auto' => true])
            ->expectsOutputToContain('Sem ligação à internet')
            ->assertExitCode(0);
    }

    public function test_verify_token_preserves_cloud_tenant_metadata_for_offline_provisioning(): void
    {
        config([
            'services.sync.cloud_url' => 'https://zbizplus.online/api/sync/ingest',
        ]);

        Http::fake([
            'https://zbizplus.online/api/sync/verify-license' => Http::response([
                'valid' => true,
                'license' => [
                    'mode' => 'offline',
                    'starts_at' => '2026-12-05T00:00:00+00:00',
                    'expires_at' => '2027-12-05T00:00:00+00:00',
                    'signature' => 'sig_test_123',
                ],
                'tenant' => [
                    'id' => 1,
                    'slug' => 'fdsmultiservices',
                    'name' => 'fdsmultiservices',
                    'email' => 'filipedomingos198@gmail.com',
                    'phone' => '862134230',
                    'nuit' => '400123456',
                    'business_type' => 'reprography',
                ],
                'plan' => [
                    'id' => 5,
                    'slug' => 'enterprise',
                    'name' => 'ZBIZ Enterprise',
                    'features' => ['*'],
                    'max_branches' => 0,
                    'max_users' => 0,
                    'max_products' => 0,
                ],
                'sync_config' => [
                    'ingest_url' => 'https://zbizplus.online/api/sync/ingest',
                    'sync_token' => 'ZBIZ-TEST-1111-2222-3333',
                ],
            ], 200),
        ]);

        $verified = app(LicenseService::class)->verifyToken('ZBIZ-TEST-1111-2222-3333');

        $this->assertSame('fdsmultiservices', $verified['payload']['tenant']['slug']);
        $this->assertSame('filipedomingos198@gmail.com', $verified['payload']['tenant']['email']);
        $this->assertSame('862134230', $verified['payload']['tenant']['phone']);
        $this->assertSame('400123456', $verified['payload']['tenant']['nuit']);
        $this->assertSame('reprography', $verified['payload']['tenant']['business_type']);
    }
}
