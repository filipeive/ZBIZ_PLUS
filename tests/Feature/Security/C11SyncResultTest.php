<?php

namespace Tests\Feature\Security;

use App\Console\Commands\SyncPushCommand;
use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Services\TenantContext;
use App\Support\Sync\HostResolver;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/**
 * C11.7 (C10-F04): o resultado mostrado e o exit code do sync-push correspondem ao
 * resultado real. Servidor HTTP local controlado (php -S 127.0.0.1, router C10);
 * nenhum serviço externo é contactado.
 */
#[Group('c11-remediation')]
class C11SyncResultTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'c11-fake-tenant-token-local-000001';
    private const HOST = 'sync.c11.test';

    private ?Process $server = null;
    private int $port;
    private string $log;
    private Tenant $tenant;
    private Branch $branch;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Isolamento (Prioridade Zero): loopback real controlado (php -S 127.0.0.1).
        // Autoriza pedidos reais só para esta classe; o default-deny mantém-se no resto.
        Http::allowStrayRequests();

        $this->port = $this->freePort();
        $this->log = tempnam(sys_get_temp_dir(), 'c11s');
        $this->server = new Process(
            [PHP_BINARY, '-S', "127.0.0.1:{$this->port}", base_path('tests/Support/C10/sync-router.php')],
            base_path(),
            ['C10_SYNC_LOG' => $this->log, 'C10_REDIRECT_TO' => '', 'HTTP_PROXY' => '', 'HTTPS_PROXY' => '']
        );
        $this->server->start();
        for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $this->port, $e, $s, 0.1); $i++) {
            usleep(50000);
        }

        $this->app->instance(HostResolver::class, new FakeHostResolver([self::HOST => ['127.0.0.1']]));
        config([
            'services.sync.token'                 => null,
            'services.sync.cloud_url'             => $this->url('ok'),
            'services.sync.allowed_hosts'         => self::HOST,
            'services.sync.insecure_http_hosts'   => self::HOST,
            'services.sync.allow_private_targets' => true,
            'services.sync.max_response_bytes'    => 1048576,
        ]);

        $this->seed(PlanSeeder::class);
        $this->tenant = Tenant::create(['name' => 'Loja C11', 'slug' => 'loja-c11', 'business_type' => 'retail', 'status' => 'active']);
        app(SubscriptionService::class)->startTrial($this->tenant, Plan::where('slug', 'pro')->firstOrFail());
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'C11', 'is_main' => true, 'is_active' => true]);
        $this->admin = User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'role_id' => Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web'])->id,
            'name' => 'Admin C11', 'email' => 'admin@c11.invalid', 'password' => bcrypt('password-c11'), 'is_active' => true,
        ]);
        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenant->id, 'key' => 'cloud_sync_token'], ['value' => self::TOKEN]);
    }

    protected function tearDown(): void
    {
        $this->server?->stop(0);
        @unlink($this->log);
        parent::tearDown();
    }

    private function freePort(): int
    {
        $s = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
        fclose($s);

        return $port;
    }

    private function url(string $segment): string
    {
        return 'http://' . self::HOST . ':' . $this->port . "/{$segment}/api/sync/ingest";
    }

    private function useSegment(string $segment): void
    {
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenant->id, 'key' => 'cloud_sync_url'], ['value' => $this->url($segment)]);
    }

    /** @return list<Sale> */
    private function sales(int $n): array
    {
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $out[] = Sale::create([
                'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'customer_name' => "Cliente {$i}",
                'total_amount' => 10, 'amount_paid' => 10, 'payment_method' => 'cash',
                'offline_id' => "OFF-C11-{$i}-" . uniqid(), 'synced_at' => null,
            ]);
        }

        return $out;
    }

    private function push(): int
    {
        return Artisan::call('zbiz:sync-push', ['--tenant' => $this->tenant->id]);
    }

    private function outcome(): array
    {
        return Cache::get(SyncPushCommand::outcomeCacheKey($this->tenant->id));
    }

    // ------------------------------------------------------------------ comando

    public function test_full_success(): void
    {
        [$a, $b] = $this->sales(2);
        $this->useSegment('ok');

        $this->assertSame(0, $this->push());
        $this->assertNotNull($a->fresh()->synced_at);
        $this->assertNotNull($b->fresh()->synced_at);
        $this->assertSame('success', $this->outcome()['status']);
        $this->assertSame(0, $this->outcome()['pending']);
    }

    public function test_already_existing_records_count_as_confirmed(): void
    {
        [$a] = $this->sales(1);
        $this->useSegment('exists');

        $this->assertSame(0, $this->push());
        $this->assertNotNull($a->fresh()->synced_at);
    }

    public function test_full_rejection_keeps_everything_pending(): void
    {
        [$a, $b] = $this->sales(2);
        $this->useSegment('allerror');

        $this->assertSame(1, $this->push());
        $this->assertNull($a->fresh()->synced_at);
        $this->assertNull($b->fresh()->synced_at);
        $this->assertSame('rejected', $this->outcome()['status']);
        $this->assertStringContainsString('produto inexistente', Artisan::output());
    }

    public function test_partial_success_marks_only_confirmed_and_retry_completes(): void
    {
        [$a, $b, $c] = $this->sales(3);
        $this->useSegment('partial');

        $this->assertSame(2, $this->push(), 'parcial = exit 2');
        $this->assertNotNull($a->fresh()->synced_at);
        $this->assertNull($b->fresh()->synced_at);
        $this->assertNull($c->fresh()->synced_at);
        $this->assertSame(['status' => 'partial', 'pending' => 2], array_intersect_key($this->outcome(), ['status' => 1, 'pending' => 1]));
        $this->assertStringContainsString('PARCIAL', Artisan::output());

        // Reenvio seguro: os pendentes mantêm o mesmo offline_id e são confirmados.
        $offline = [$b->offline_id, $c->offline_id];
        $this->useSegment('ok');
        $this->assertSame(0, $this->push());
        $this->assertNotNull($b->fresh()->synced_at);
        $this->assertNotNull($c->fresh()->synced_at);
        $this->assertSame($offline, [$b->fresh()->offline_id, $c->fresh()->offline_id]);
    }

    public static function failures(): array
    {
        return [
            '401'               => ['unauth401', 'auth_error'],
            '403 licença'       => ['forbid403', 'auth_error'],
            '422'               => ['reject422', 'validation_error'],
            '500'               => ['fail500', 'server_error'],
            'não JSON'          => ['nojson', 'invalid_response'],
            'success=false'     => ['successfalse', 'rejected'],
            'sem resultados'    => ['noresults', 'invalid_response'],
            'resultados vazios' => ['incomplete', 'invalid_response'],
        ];
    }

    #[DataProvider('failures')]
    public function test_failures_exit_1_and_keep_records_pending(string $segment, string $status): void
    {
        [$a] = $this->sales(1);
        $this->useSegment($segment);

        $this->assertSame(1, $this->push());
        $this->assertNull($a->fresh()->synced_at);
        $this->assertSame($status, $this->outcome()['status']);
        $this->assertStringNotContainsString('<html>', Artisan::output(), 'o corpo da resposta não é impresso');
        $this->assertStringNotContainsString('concluída', Artisan::output());
    }

    public function test_403_reports_the_license_code(): void
    {
        $this->sales(1);
        $this->useSegment('forbid403');

        $this->push();
        $this->assertStringContainsString('license_not_usable', $this->outcome()['message']);
    }

    public function test_timeout_and_connection_refused_are_network_errors(): void
    {
        [$a] = $this->sales(1);
        $this->useSegment('ok');
        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 15001 milliseconds')]);

        $this->assertSame(1, $this->push());
        $this->assertNull($a->fresh()->synced_at);
        $this->assertSame('network_error', $this->outcome()['status']);
        $this->assertStringContainsString('Tempo limite', $this->outcome()['message']);
    }

    public function test_connection_refused_on_closed_port(): void
    {
        [$a] = $this->sales(1);
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenant->id, 'key' => 'cloud_sync_url'],
            ['value' => 'http://' . self::HOST . ':' . $this->freePort() . '/ok/api/sync/ingest']);

        $this->assertSame(1, $this->push());
        $this->assertNull($a->fresh()->synced_at);
        $this->assertSame('network_error', $this->outcome()['status']);
    }

    public function test_missing_credentials_exit_1(): void
    {
        $this->sales(1);
        Setting::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->where('key', 'cloud_sync_token')->delete();

        $this->assertSame(1, $this->push());
    }

    // ------------------------------------------------------------------ ecrã de definições

    public static function screens(): array
    {
        return [
            'sucesso' => ['ok', 'success', 'Sincronização concluída'],
            'parcial' => ['partial', 'warning', 'PARCIAL'],
            'rejeição' => ['allerror', 'error', 'rejeitado'],
            'servidor' => ['fail500', 'error', 'erro no servidor central'],
            'autenticação' => ['unauth401', 'error', 'autenticação'],
        ];
    }

    #[DataProvider('screens')]
    public function test_settings_screen_shows_the_real_result(string $segment, string $flash, string $text): void
    {
        $this->sales(2);
        $this->useSegment($segment);

        $res = $this->actingAs($this->admin)->post('/settings/sync/push')->assertRedirect();
        $res->assertSessionHas($flash);
        $this->assertStringContainsString($text, session($flash));
        foreach (array_diff(['success', 'warning', 'error'], [$flash]) as $other) {
            $res->assertSessionMissing($other);
        }
    }

    public function test_settings_screen_without_credentials_is_an_error(): void
    {
        $this->sales(1);
        Setting::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->where('key', 'cloud_sync_token')->delete();

        $this->actingAs($this->admin)->post('/settings/sync/push')->assertSessionHas('error')->assertSessionMissing('success');
    }
}
