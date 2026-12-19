<?php

namespace Tests\Feature\Security;

use App\Models\Setting;
use App\Support\Sync\HostResolver;
use App\Support\Sync\SyncTargetPolicy;
use App\Support\Sync\UnsafeSyncTargetException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** C9.3 — destinos de "testar ligação", sync e envio de backups. Sem rede real. */
#[Group('c9-security')]
class SyncTargetPolicyTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private const FAKE_MASTER = 'c9-fake-master-token-never-leaves-0001';
    private const TOKEN_A = 'c9-fake-tenant-a-token-0000000001';

    protected ?string $tmpStorage = null;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.sync.token'         => self::FAKE_MASTER,
            'services.sync.cloud_url'     => 'https://cloud.zbiz.test/api/sync/ingest',
            // Hosts internos autorizados de propósito: prova que o bloqueio vem da verificação de IP, não só da lista.
            'services.sync.allowed_hosts' => 'backup.zbiz.test, internal.zbiz.test, rebind.zbiz.test, mapped.zbiz.test, localhost, 127.0.0.1, ::1, 10.1.2.3, 192.168.0.10, 169.254.169.254, 100.64.1.1',
        ]);
        $this->app->instance(HostResolver::class, new FakeHostResolver([
            'internal.zbiz.test' => ['10.0.0.5'],
            'rebind.zbiz.test'   => ['93.184.216.34', '127.0.0.1'],
            'mapped.zbiz.test'   => ['::ffff:169.254.169.254'],
            'localhost'          => ['127.0.0.1', '::1'],
        ]));
        $this->buildSecurityTenants();
    }

    protected function tearDown(): void
    {
        if ($this->tmpStorage) {
            File::deleteDirectory($this->tmpStorage);
        }
        parent::tearDown();
    }

    private function policy(): SyncTargetPolicy
    {
        return app(SyncTargetPolicy::class);
    }

    private function setTenantSetting(string $key, string $value): void
    {
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantA->id, 'key' => $key], ['value' => $value]);
    }

    public static function blockedUrls(): array
    {
        return [
            'http sem autorização'     => ['http://cloud.zbiz.test/api/sync/ingest'],
            'host não autorizado'      => ['https://attacker.invalid/collect'],
            'localhost'                => ['https://localhost/api/sync/ingest'],
            'loopback literal'         => ['https://127.0.0.1/api/sync/ingest'],
            'ipv6 loopback'            => ['https://[::1]/api/sync/ingest'],
            'privado 10/8'             => ['https://10.1.2.3/api/sync/ingest'],
            'privado 192.168'          => ['https://192.168.0.10/api/sync/ingest'],
            'link-local metadata'      => ['https://169.254.169.254/latest/meta-data'],
            'cgnat'                    => ['https://100.64.1.1/x'],
            'credenciais no url'       => ['https://user:pass@cloud.zbiz.test/api/sync/ingest'],
            'protocolo ftp'            => ['ftp://cloud.zbiz.test/x'],
            'protocolo file'           => ['file:///etc/passwd'],
            'url inválido'             => ['not a url'],
            'vazio'                    => [''],
            'host autorizado → ip privado'  => ['https://internal.zbiz.test/api/sync/ingest'],
            'dns com um ip interno'         => ['https://rebind.zbiz.test/api/sync/ingest'],
            'ipv4 mapeado link-local'       => ['https://mapped.zbiz.test/api/sync/ingest'],
        ];
    }

    #[DataProvider('blockedUrls')]
    public function test_policy_blocks_internal_insecure_and_unknown_destinations(string $url): void
    {
        $this->expectException(UnsafeSyncTargetException::class);
        $this->policy()->resolve($url);
    }

    public function test_policy_allows_configured_public_https_destinations_and_pins_ip(): void
    {
        $target = $this->policy()->resolve('https://cloud.zbiz.test/api/sync/ingest');
        $this->assertSame('cloud.zbiz.test', $target->host);
        $this->assertSame(FakeHostResolver::DEFAULT_PUBLIC_IP, $target->pinnedIp);

        $this->assertSame('backup.zbiz.test', $this->policy()->resolve('https://backup.zbiz.test:8443/x')->host);
    }

    public function test_http_client_pins_ip_and_disables_redirects(): void
    {
        $target = $this->policy()->resolve('https://cloud.zbiz.test/api/sync/ingest');
        $options = \App\Support\Sync\SyncHttp::for($target, 6, 'c9-x')->getOptions();

        $this->assertFalse($options['allow_redirects']);
        $this->assertSame(['cloud.zbiz.test:443:' . FakeHostResolver::DEFAULT_PUBLIC_IP], $options['curl'][CURLOPT_RESOLVE]);
        $this->assertSame(CURLPROTO_HTTPS, $options['curl'][CURLOPT_PROTOCOLS]);
        $this->assertSame(6, $options['timeout']);
        $this->assertIsCallable($options['on_headers']);
    }

    public function test_operator_can_explicitly_allow_http_or_private_targets(): void
    {
        config(['services.sync.insecure_http_hosts' => 'cloud.zbiz.test']);
        $this->assertSame('http', $this->policy()->resolve('http://cloud.zbiz.test/api/sync/ingest')->scheme);

        config(['services.sync.allow_private_targets' => true]);
        $this->assertSame('10.0.0.5', $this->policy()->resolve('https://internal.zbiz.test/x')->pinnedIp);
    }

    public function test_test_connection_ignores_request_url_and_token(): void
    {
        $this->setTenantSetting('cloud_sync_token', self::TOKEN_A);
        Http::fake(['https://cloud.zbiz.test/*' => Http::response(['success' => true], 200)]);

        $this->actAsTenantUser($this->adminA)->postJson('/settings/sync/test-connection', [
            'cloud_url'  => 'https://attacker.invalid/collect',
            'sync_token' => 'c9-attacker-token',
        ])->assertOk()->assertJson(['success' => true]);

        Http::assertSent(fn ($r) => $r->url() === 'https://cloud.zbiz.test/api/sync/ingest' && $r->header('X-Sync-Token')[0] === self::TOKEN_A);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), 'attacker.invalid'));
    }

    public function test_test_connection_refuses_a_stored_internal_destination(): void
    {
        foreach (['https://127.0.0.1/api/sync/ingest', 'https://internal.zbiz.test/api/sync/ingest', 'http://cloud.zbiz.test/api/sync/ingest', 'https://attacker.invalid/x'] as $url) {
            $this->setTenantSetting('cloud_sync_url', $url);
            Http::fake();
            $this->actAsTenantUser($this->adminA)->postJson('/settings/sync/test-connection')->assertStatus(422)->assertJson(['success' => false]);
            Http::assertNothingSent();
        }
    }

    public function test_environment_master_token_is_never_sent_to_a_tenant_chosen_host(): void
    {
        // Tenant sem token próprio e com um destino autorizado que não é o do operador.
        $this->setTenantSetting('cloud_sync_url', 'https://backup.zbiz.test/api/sync/ingest');
        Http::fake();

        $this->actAsTenantUser($this->adminA)->postJson('/settings/sync/test-connection')
            ->assertStatus(422)->assertJsonPath('message', 'Token de sincronização não configurado.');

        Http::assertNothingSent();
    }

    public function test_redirect_responses_are_not_followed(): void
    {
        $this->setTenantSetting('cloud_sync_token', self::TOKEN_A);
        Http::fake([
            'https://cloud.zbiz.test/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data']),
            '*' => Http::response('should not be called', 200),
        ]);

        $this->actAsTenantUser($this->adminA)->postJson('/settings/sync/test-connection')
            ->assertStatus(502)->assertJson(['success' => false]);

        Http::assertSentCount(1);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '169.254'));
    }

    public function test_saving_an_internal_or_unlisted_url_is_rejected(): void
    {
        foreach (['https://127.0.0.1/x', 'https://attacker.invalid/x', 'http://cloud.zbiz.test/x', 'https://u:p@cloud.zbiz.test/x'] as $url) {
            $this->actAsTenantUser($this->adminA)->post('/settings/sync/credentials', ['cloud_sync_url' => $url])
                ->assertSessionHasErrors('cloud_sync_url');
        }

        $this->actAsTenantUser($this->adminA)->post('/settings/sync/credentials', ['cloud_sync_url' => 'https://backup.zbiz.test/api/sync/ingest'])
            ->assertSessionHasNoErrors();
    }

    private function tenantBackup(string $filename): \App\Models\BackupRecord
    {
        $this->tmpStorage ??= sys_get_temp_dir() . '/c9-sync-' . bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->tmpStorage . '/app/backups');
        $this->app->useStoragePath($this->tmpStorage);
        File::put($this->tmpStorage . '/app/backups/' . $filename, "-- fake\n");

        return \App\Models\BackupRecord::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(), 'scope' => 'tenant', 'tenant_id' => $this->tenantA->id,
            'filename' => $filename, 'size_bytes' => 8, 'source' => 'web',
        ]);
    }

    public function test_web_backup_push_uses_only_configured_destination(): void
    {
        $record = $this->tenantBackup('backup_t' . $this->tenantA->id . '_x.sql');

        // Destino interno guardado: nada é enviado.
        $this->setTenantSetting('cloud_sync_url', 'https://internal.zbiz.test/api/sync/ingest');
        $this->setTenantSetting('cloud_sync_token', self::TOKEN_A);
        Http::fake();
        $this->actAsTenantUser($this->adminA)->post('/settings/backups/' . $record->uuid . '/cloud-push', [
            'cloud_url' => 'https://attacker.invalid/x',
        ])->assertSessionHas('error');
        Http::assertNothingSent();

        // Destino autorizado: enviado para o host configurado, nunca para o do pedido.
        $this->setTenantSetting('cloud_sync_url', 'https://cloud.zbiz.test/api/sync/ingest');
        Http::fake(['https://cloud.zbiz.test/*' => Http::response(['success' => true, 'message' => 'ok'], 200)]);
        $this->actAsTenantUser($this->adminA)->post('/settings/backups/' . $record->uuid . '/cloud-push', [
            'cloud_url' => 'https://attacker.invalid/x',
        ])->assertSessionHas('success');
        Http::assertSent(fn ($r) => $r->url() === 'https://cloud.zbiz.test/api/sync/backup-upload');
    }

    public function test_sync_push_command_refuses_internal_destination(): void
    {
        $this->setTenantSetting('cloud_sync_url', 'https://internal.zbiz.test/api/sync/ingest');
        $this->setTenantSetting('cloud_sync_token', self::TOKEN_A);
        Http::fake();

        $this->artisan('zbiz:sync-push', ['--tenant' => $this->tenantA->id])->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_backup_cloud_push_command_refuses_unlisted_destination(): void
    {
        $this->tenantBackup('b.sql');
        $this->setTenantSetting('cloud_sync_url', 'https://attacker.invalid/api/sync/ingest');
        $this->setTenantSetting('cloud_sync_token', self::TOKEN_A);
        Http::fake();

        $this->artisan('zbiz:backup-cloud-push', ['filename' => 'b.sql', '--tenant' => $this->tenantA->id])->assertExitCode(1);
        Http::assertNothingSent();
    }
}
