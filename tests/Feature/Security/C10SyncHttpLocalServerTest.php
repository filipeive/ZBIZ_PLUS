<?php

namespace Tests\Feature\Security;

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
use App\Support\Sync\SyncHttp;
use App\Support\Sync\SyncTargetPolicy;
use App\Support\Sync\UnsafeSyncTargetException;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/**
 * C10 — validação de SSRF/fixação de IP/redireccionamentos com curl real contra
 * servidores HTTP locais controlados (php -S 127.0.0.1). Os nomes `*.c10.test`
 * não existem no DNS (TLD reservado .test): um pedido só os alcança se o IP
 * validado for fixado via CURLOPT_RESOLVE. Nenhum serviço externo é contactado.
 *
 * Testes marcados "CARACTERIZAÇÃO" registam comportamento actual inseguro ou
 * incompleto (achados C10) e devem ser invertidos quando a correcção for autorizada.
 */
#[Group('c10-audit')]
class C10SyncHttpLocalServerTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'c10-fake-tenant-token-local-000001';
    private const HOST1 = 'sync.c10.test';
    private const HOST2 = 'sync2.c10.test';

    /** @var list<Process> */
    private array $servers = [];
    private int $port1;
    private int $port2;
    private string $log1;
    private string $log2;

    protected function setUp(): void
    {
        parent::setUp();

        // Isolamento (Prioridade Zero): a suite bloqueia pedidos HTTP por omissão
        // (preventStrayRequests). Este teste de SSRF/pinning precisa de pedidos reais
        // a servidores php -S em 127.0.0.1 (loopback controlado), por isso autoriza-os
        // só para esta classe. Nenhum serviço externo é contactado (.test → 127.0.0.1).
        \Illuminate\Support\Facades\Http::allowStrayRequests();

        $this->port1 = $this->freePort();
        $this->port2 = $this->freePort();
        $this->log1 = tempnam(sys_get_temp_dir(), 'c10s1');
        $this->log2 = tempnam(sys_get_temp_dir(), 'c10s2');
        $this->startServer($this->port1, $this->log1, 'http://' . self::HOST2 . ':' . $this->port2 . '/steal');
        $this->startServer($this->port2, $this->log2, '');

        $this->app->instance(HostResolver::class, new FakeHostResolver([
            self::HOST1 => ['127.0.0.1'],
            self::HOST2 => ['127.0.0.1'],
        ]));

        config([
            'services.sync.token'               => null,
            'services.sync.cloud_url'           => $this->url('ok'),
            'services.sync.allowed_hosts'       => self::HOST1 . ',' . self::HOST2,
            'services.sync.insecure_http_hosts' => self::HOST1 . ',' . self::HOST2,
            'services.sync.allow_private_targets' => true,
            'services.sync.max_response_bytes'  => 1048576,
        ]);
    }

    protected function tearDown(): void
    {
        foreach ($this->servers as $p) {
            $p->stop(0);
        }
        @unlink($this->log1);
        @unlink($this->log2);
        parent::tearDown();
    }

    private function freePort(): int
    {
        $s = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
        fclose($s);

        return $port;
    }

    private function startServer(int $port, string $log, string $redirectTo): void
    {
        $p = new Process(
            [PHP_BINARY, '-S', "127.0.0.1:{$port}", base_path('tests/Support/C10/sync-router.php')],
            base_path(),
            ['C10_SYNC_LOG' => $log, 'C10_REDIRECT_TO' => $redirectTo, 'HTTP_PROXY' => '', 'HTTPS_PROXY' => '']
        );
        $p->start();
        $this->servers[] = $p;
        for ($i = 0; $i < 50; $i++) {
            if (@fsockopen('127.0.0.1', $port, $e, $s, 0.1)) {
                return;
            }
            usleep(50000);
        }
        $this->fail("Servidor local {$port} não arrancou.");
    }

    private function url(string $segment, string $host = self::HOST1, ?int $port = null, string $scheme = 'http'): string
    {
        return "{$scheme}://{$host}:" . ($port ?? $this->port1) . "/{$segment}/api/sync/ingest";
    }

    /** @return list<array<string, mixed>> */
    private function hits(string $log): array
    {
        clearstatcache();
        $lines = array_filter(explode("\n", (string) @file_get_contents($log)));

        return array_values(array_map(fn ($l) => json_decode($l, true), $lines));
    }

    private function policy(): SyncTargetPolicy
    {
        return app(SyncTargetPolicy::class);
    }

    public function test_synthetic_names_do_not_resolve_in_real_dns(): void
    {
        $this->assertFalse(@gethostbynamel(self::HOST1), 'pré-condição: .test não resolve no DNS real');
    }

    public function test_request_uses_the_validated_pinned_ip_and_carries_token_only_in_header(): void
    {
        $target = $this->policy()->resolve($this->url('ok'));
        $this->assertSame('127.0.0.1', $target->pinnedIp);

        $res = SyncHttp::for($target, 5, self::TOKEN)->post($target->url, ['x' => 1]);

        $this->assertSame(200, $res->status());
        $hits = $this->hits($this->log1);
        $this->assertCount(1, $hits);
        $this->assertSame(self::HOST1 . ':' . $this->port1, $hits[0]['host']);
        $this->assertSame(hash('sha256', self::TOKEN), $hits[0]['token_sha']);
        $this->assertStringNotContainsString(self::TOKEN, $target->url);
    }

    public function test_default_policy_blocks_loopback_before_any_connection(): void
    {
        config(['services.sync.allow_private_targets' => false]);

        try {
            $this->policy()->resolve($this->url('ok'));
            $this->fail('loopback deveria ser recusado');
        } catch (UnsafeSyncTargetException) {
        }
        $this->assertSame([], $this->hits($this->log1));
    }

    public function test_redirect_is_not_followed_and_token_never_reaches_second_host(): void
    {
        $target = $this->policy()->resolve($this->url('redirect'));
        $res = SyncHttp::for($target, 5, self::TOKEN)->post($target->url, ['x' => 1]);

        $this->assertSame(302, $res->status());
        $this->assertTrue(SyncHttp::isRedirect($res->status()));
        $this->assertCount(1, $this->hits($this->log1));
        $this->assertSame([], $this->hits($this->log2), 'o segundo servidor não pode receber nada');
    }

    public function test_https_target_does_not_downgrade_to_plain_http(): void
    {
        $target = $this->policy()->resolve($this->url('ok', scheme: 'https'));

        $this->expectException(\Throwable::class);
        try {
            SyncHttp::for($target, 3, self::TOKEN)->post($target->url, ['x' => 1]);
        } finally {
            foreach ($this->hits($this->log1) as $hit) {
                $this->assertNull($hit['token_sha'], 'token não pode ir em texto claro');
            }
        }
    }

    public function test_declared_content_length_above_limit_is_refused(): void
    {
        $target = $this->policy()->resolve($this->url('bigcl'));

        $this->expectException(\Throwable::class);
        SyncHttp::for($target, 5)->get($target->url);
    }

    /**
     * C10-F05 — CORRIGIDO na C11 §9 (expectativa invertida): sem Content-Length o limite
     * é aplicado ao que é recebido (callback de progresso) e o pedido é abortado.
     */
    public function test_c10_f05_body_without_content_length_respects_size_limit(): void
    {
        $target = $this->policy()->resolve($this->url('bigchunked'));

        $this->expectException(\Throwable::class);
        SyncHttp::for($target, 10)->get($target->url);
    }

    public function test_total_timeout_is_enforced(): void
    {
        $target = $this->policy()->resolve($this->url('slow'));
        $start = microtime(true);
        try {
            SyncHttp::for($target, 2)->get($target->url);
            $this->fail('deveria expirar');
        } catch (\Throwable) {
        }
        $this->assertLessThan(5, microtime(true) - $start);
    }

    /**
     * C10-F06 — CORRIGIDO na C11 §9 (expectativa invertida): HTTP_PROXY no ambiente é
     * ignorado; a ligação é directa ao IP fixado e o proxy nunca recebe o token.
     */
    public function test_c10_f06_proxy_environment_is_ignored_and_pinning_holds(): void
    {
        $previous = getenv('HTTP_PROXY');
        putenv('HTTP_PROXY=http://127.0.0.1:' . $this->port2);
        $_SERVER['HTTP_PROXY'] = 'http://127.0.0.1:' . $this->port2;
        try {
            $target = $this->policy()->resolve($this->url('ok'));
            SyncHttp::for($target, 5, self::TOKEN)->post($target->url, ['x' => 1]);
        } finally {
            $previous === false ? putenv('HTTP_PROXY') : putenv('HTTP_PROXY=' . $previous);
            unset($_SERVER['HTTP_PROXY']);
        }

        $this->assertSame([], $this->hits($this->log2), 'o proxy não recebe nenhum pedido');
        $this->assertCount(1, $this->hits($this->log1), 'o pedido segue directo para o destino');
    }

    // ---------------------------------------------------------------- sync-push ponta a ponta

    private function pendingSale(): array
    {
        $this->seed(PlanSeeder::class);
        $tenant = Tenant::create(['name' => 'Loja C10', 'slug' => 'loja-c10', 'business_type' => 'retail', 'status' => 'active']);
        app(SubscriptionService::class)->startTrial($tenant, Plan::where('slug', 'pro')->firstOrFail());
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => 'C10', 'is_main' => true, 'is_active' => true]);
        $role = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $admin = User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => 'Admin C10', 'email' => 'admin@c10.invalid', 'password' => bcrypt('password-c10'), 'is_active' => true,
        ]);
        app(TenantContext::class)->setTenant($tenant)->setBranch($branch);
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'cloud_sync_token'], ['value' => self::TOKEN]);
        $sale = Sale::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'customer_name' => 'Cliente C10',
            'total_amount' => 10, 'amount_paid' => 10, 'payment_method' => 'cash',
            'offline_id' => 'OFF-C10-' . uniqid(), 'synced_at' => null,
        ]);

        return [$tenant, $branch, $admin, $sale];
    }

    private function useTenantUrl(Tenant $tenant, string $url): void
    {
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'cloud_sync_url'], ['value' => $url]);
    }

    public function test_sync_push_success_marks_records_as_synced(): void
    {
        [$tenant, , , $sale] = $this->pendingSale();
        $this->useTenantUrl($tenant, $this->url('ok'));

        $this->artisan('zbiz:sync-push', ['--tenant' => $tenant->id])->assertExitCode(0);

        $this->assertNotNull($sale->fresh()->synced_at);
        $this->assertSame(hash('sha256', self::TOKEN), $this->hits($this->log1)[0]['token_sha']);
    }

    /** As falhas não perdem dados: os registos continuam pendentes para reenvio. */
    public function test_sync_push_failures_keep_records_pending(): void
    {
        [$tenant, , , $sale] = $this->pendingSale();

        foreach (['fail500', 'reject422', 'redirect'] as $segment) {
            $this->useTenantUrl($tenant, $this->url($segment));
            $this->artisan('zbiz:sync-push', ['--tenant' => $tenant->id]);
            $this->assertNull($sale->fresh()->synced_at, $segment);
        }

        $closed = $this->freePort();
        $this->useTenantUrl($tenant, $this->url('ok', port: $closed));
        $this->artisan('zbiz:sync-push', ['--tenant' => $tenant->id]);
        $this->assertNull($sale->fresh()->synced_at, 'ligação recusada');

        $this->assertSame([], $this->hits($this->log2), 'o redireccionamento não foi seguido');
    }

    /**
     * C10-F04 (corrigido no C11.7): um lote rejeitado (HTTP 500) termina com código 1 e o
     * ecrã de definições mostra erro; o registo continua pendente.
     */
    public function test_c10_f04_rejected_push_is_reported_as_failure(): void
    {
        [$tenant, $branch, $admin, $sale] = $this->pendingSale();
        $this->useTenantUrl($tenant, $this->url('fail500'));

        $this->artisan('zbiz:sync-push', ['--tenant' => $tenant->id])->assertExitCode(1);

        $this->actingAs($admin)->post('/settings/sync/push')
            ->assertSessionHas('error')->assertSessionMissing('success');
        $this->assertNull($sale->fresh()->synced_at);
    }

    /**
     * C10-E1 (corrigido no C11 §7): `license_meta` sem assinatura válida já não prolonga a
     * licença local (renovação ignorada; o lote é sincronizado normalmente).
     */
    public function test_c10_e1_unsigned_license_meta_does_not_extend_local_license(): void
    {
        [$tenant] = $this->pendingSale();
        $tenant->forceFill(['license_expires_at' => now()->addDay()])->save();
        $before = $tenant->fresh()->license_expires_at->toDateString();
        $this->useTenantUrl($tenant, $this->url('license'));

        $this->artisan('zbiz:sync-push', ['--tenant' => $tenant->id])
            ->expectsOutputToContain('sem assinatura válida')
            ->assertExitCode(0);

        $this->assertSame($before, $tenant->fresh()->license_expires_at->toDateString());
    }
}
