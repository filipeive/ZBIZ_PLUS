<?php

namespace Tests\Feature\Sync;

use App\Models\Tenant;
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
        ]);

        Http::fake(function () {
            throw new ConnectionException('Could not resolve host: zbizplus.online');
        });

        $this->artisan('zbiz:sync-push', ['--auto' => true])
            ->expectsOutputToContain('Sem ligação à internet')
            ->assertExitCode(0);
    }
}
