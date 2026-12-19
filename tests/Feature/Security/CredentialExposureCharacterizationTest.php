<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\LicenseAuditLog;
use App\Models\LicenseKey;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\LicenseService;
use App\Services\Billing\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/**
 * C8 — Testes de CARACTERIZAÇÃO (não são testes de correcção).
 *
 * Cada teste fixa o comportamento ACTUAL de um ponto de exposição de
 * credenciais documentado em docs/SECURITY-CREDENTIAL-ROTATION.md.
 * Passam hoje porque o defeito existe. Quando a correcção correspondente
 * for aprovada e implementada, o teste deve ser invertido (ver o ID Cx-nn
 * no nome) para passar a proteger a correcção.
 *
 * Regras: só valores fictícios; nenhuma chamada HTTP real (Http::fake);
 * ficheiros de backup escritos num storage_path temporário.
 */
#[Group('c8-characterization')]
class CredentialExposureCharacterizationTest extends TestCase
{
    use RefreshDatabase;

    private const FAKE_MASTER = 'c8-fake-master-sync-token-not-real';
    private const FAKE_SIGNING_KEY = 'c8-fake-signing-key-AAAAAAAAAAAAAAAAAAAA';

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected User $adminA;
    protected Plan $plan;
    protected ?string $tmpStorage = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'license.signing_key'    => self::FAKE_SIGNING_KEY,
            'services.sync.token'    => self::FAKE_MASTER,
            'services.sync.cloud_url' => 'https://cloud.invalid/api/sync/ingest',
        ]);
        Http::preventStrayRequests();

        $this->seed(PlanSeeder::class);
        $this->plan = Plan::where('slug', 'pro')->firstOrFail();

        $this->tenantA = Tenant::create([
            'name' => 'Loja A C8', 'slug' => 'loja-a-c8', 'business_type' => 'retail',
            'status' => 'active', 'email' => 'a@c8.invalid', 'phone' => '840000001', 'nuit' => '400000001',
        ]);
        $this->tenantB = Tenant::create([
            'name' => 'Loja B C8', 'slug' => 'loja-b-c8', 'business_type' => 'retail',
            'status' => 'active', 'email' => 'b@c8.invalid', 'phone' => '840000002', 'nuit' => '400000002',
        ]);
        app(SubscriptionService::class)->startTrial($this->tenantA, $this->plan);
        app(SubscriptionService::class)->startTrial($this->tenantB, $this->plan);

        $branchA = Branch::create([
            'tenant_id' => $this->tenantA->id, 'name' => 'Sede', 'code' => 'A1', 'is_main' => true, 'is_active' => true,
        ]);
        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $this->adminA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $branchA->id, 'name' => 'Admin A',
            'email' => 'admin-a@c8.invalid', 'password' => bcrypt('password-c8'), 'role_id' => $role->id,
        ]);
        app(TenantContext::class)->setTenant($this->tenantA)->setBranch($branchA);
    }

    protected function tearDown(): void
    {
        if ($this->tmpStorage && is_dir($this->tmpStorage)) {
            File::deleteDirectory($this->tmpStorage);
        }
        parent::tearDown();
    }

    private function issueFor(Tenant $tenant, $starts = null, $expires = null): array
    {
        return app(LicenseService::class)->issue(
            $tenant, $this->plan, $starts ?? now(), $expires ?? now()->addDays(30), 'offline'
        );
    }

    /**
     * C8-01 — CORRIGIDO em C9.1 (expectativa invertida): sem CLOUD_SYNC_TOKEN/SYNC_TOKEN
     * não existe token mestre e o antigo valor por omissão é recusado.
     */
    public function test_c8_01_master_sync_token_has_no_hardcoded_fallback(): void
    {
        $saved = [];
        foreach (['CLOUD_SYNC_TOKEN', 'SYNC_TOKEN'] as $k) {
            $saved[$k] = [getenv($k), $_ENV[$k] ?? null, $_SERVER[$k] ?? null];
            putenv($k); unset($_ENV[$k], $_SERVER[$k]);
        }
        try {
            $services = require base_path('config/services.php');
            $fallback = $services['sync']['token'];
        } finally {
            foreach ($saved as $k => [$g, $e, $s]) {
                if ($g !== false) { putenv("$k=$g"); }
                if ($e !== null) { $_ENV[$k] = $e; }
                if ($s !== null) { $_SERVER[$k] = $s; }
            }
        }

        $this->assertNull($fallback, 'Não pode existir token mestre por omissão.');

        config(['services.sync.token' => $fallback]);
        $this->postJson('/api/sync/ingest', ['tenant_id' => $this->tenantB->id, 'sales' => []], [
            'X-Sync-Token' => 'zbiz_sync_default_token',
        ])->assertStatus(401);
    }

    /** C8-02 — CORRIGIDO em C9.2 (expectativa invertida): o token mestre nunca aparece nas definições. */
    public function test_c8_02_settings_page_does_not_render_platform_master_token(): void
    {
        $this->actingAs($this->adminA)->get('/settings')
            ->assertOk()
            ->assertDontSee(self::FAKE_MASTER, false);
    }

    /**
     * C8-03 — CORRIGIDO em C9.3 (expectativa invertida): o URL e o token do pedido são
     * ignorados; nada é enviado para o destino escolhido pelo browser.
     */
    public function test_c8_03_test_connection_ignores_user_supplied_url_and_token(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $this->actingAs($this->adminA)->postJson('/settings/sync/test-connection', [
            'cloud_url'  => 'https://attacker.invalid/collect',
            'sync_token' => 'c8-attacker-chosen-token',
        ]);

        Http::assertNotSent(fn ($req) => str_starts_with($req->url(), 'https://attacker.invalid/'));
        Http::assertNotSent(fn ($req) => ($req->header('X-Sync-Token')[0] ?? null) === 'c8-attacker-chosen-token');
    }

    /**
     * C8-04 (corrigido no C11 §7): o endpoint público verify-license já não devolve e-mail,
     * telefone nem NUIT. O serial continua a ser a credencial de sync durante a transição
     * documentada (secção C11.4).
     */
    public function test_c8_04_public_verify_license_returns_no_pii(): void
    {
        $issued = $this->issueFor($this->tenantA);

        $res = $this->postJson('/api/sync/verify-license', ['license_key' => $issued['key_code']])->assertOk();

        $json = json_encode($res->json());
        $this->assertStringNotContainsString('a@c8.invalid', $json);
        $this->assertStringNotContainsString('400000001', $json);
        $this->assertNull(data_get($res->json(), 'tenant.email'));
        $this->assertNull(data_get($res->json(), 'tenant.phone'));
        $this->assertNull(data_get($res->json(), 'tenant.nuit'));
        $this->assertSame($this->tenantA->slug, data_get($res->json(), 'tenant.slug'));
        $this->assertSame($issued['key_code'], data_get($res->json(), 'sync_config.sync_token'));
    }

    /** C8-05 (corrigido no C11.4): o key_code de uma licença EXPIRADA já não autentica o ingest. */
    public function test_c8_05_ingest_rejects_expired_license_key_code(): void
    {
        $issued = $this->issueFor($this->tenantA, now()->subDays(60), now()->subDays(30));
        $this->assertSame('issued', $issued['license']->fresh()->status);

        $this->postJson('/api/sync/ingest', ['sales' => []], ['X-Sync-Token' => $issued['key_code']])
            ->assertForbidden()
            ->assertJsonPath('code', 'license_not_usable');
    }

    /** C8-06: o key_code é guardado em claro na BD e repetido no log de auditoria. */
    public function test_c8_06_key_code_is_stored_in_plaintext_and_in_audit_log(): void
    {
        $issued = $this->issueFor($this->tenantA);

        $this->assertDatabaseHas('license_keys', ['key_code' => $issued['key_code']]);
        $this->assertTrue(
            LicenseAuditLog::where('key_code', $issued['key_code'])->exists(),
            'O log de auditoria guarda o key_code completo.'
        );
    }

    /** C8-07: uma tentativa de activação falhada grava a chave tentada completa no log. */
    public function test_c8_07_failed_activation_logs_full_attempted_key(): void
    {
        Http::fake(['*' => Http::response(['valid' => false, 'message' => 'not found'], 404)]);
        $attempt = 'ZBIZ-FAKE-C8XX-NOPE-0000';

        $this->actingAs($this->adminA)->post('/license/activate', ['license_key' => $attempt]);

        $this->assertTrue(LicenseAuditLog::where('event', 'verify_failed')->where('key_code', $attempt)->exists());
    }

    /** C8-08: mudar a chave de assinatura invalida tokens assinados já emitidos (sem kid nem chave anterior). */
    public function test_c8_08_signing_key_change_breaks_previously_issued_signed_tokens(): void
    {
        $issued = $this->issueFor($this->tenantA);
        $this->assertNotEmpty(app(LicenseService::class)->verifyToken($issued['token'])['payload']);

        config(['license.signing_key' => 'c8-fake-ROTATED-signing-key-BBBBBBBBBBBB']);

        $this->expectException(RuntimeException::class);
        app(LicenseService::class)->verifyToken($issued['token']);
    }

    /** C8-09: o serial ZBIZ- não depende da chave de assinatura (continua válido após a mudança). */
    public function test_c8_09_serial_key_code_survives_signing_key_change(): void
    {
        $issued = $this->issueFor($this->tenantA);
        config(['license.signing_key' => 'c8-fake-ROTATED-signing-key-BBBBBBBBBBBB']);

        $this->assertNotEmpty(app(LicenseService::class)->verifyToken($issued['key_code'])['payload']);
    }

    /**
     * C8-10 — CORRIGIDO em C9.4 (expectativa invertida): o dump antigo de outra empresa
     * (que contém toda a base de dados) não é listado nem descarregável por um tenant.
     */
    public function test_c8_10_backups_are_not_listed_or_downloadable_across_tenants(): void
    {
        $this->tmpStorage = sys_get_temp_dir() . '/c8-storage-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->tmpStorage . '/app/backups', 0700, true);
        $this->app->useStoragePath($this->tmpStorage);

        $foreign = 'backup_t' . $this->tenantB->id . '_20260101_000000.sql';
        File::put($this->tmpStorage . '/app/backups/' . $foreign, "-- fake dump C8\n");

        $this->actingAs($this->adminA)->get('/settings')->assertOk()->assertDontSee($foreign, false);
        $this->actingAs($this->adminA)->get('/settings/backups/' . $foreign . '/download')->assertNotFound();
        $this->assertFileExists($this->tmpStorage . '/app/backups/' . $foreign);
    }

    /** C8-11 — CORRIGIDO em C9.5 (expectativa invertida): o registo público da API está desactivado. */
    public function test_c8_11_public_api_register_is_disabled(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Intruso', 'email' => 'intruso@c8.invalid',
            'password' => 'password-c8-x', 'password_confirmation' => 'password-c8-x',
            'tenant_id' => $this->tenantB->id,
        ])->assertForbidden()->assertJsonMissingPath('token');

        $this->assertDatabaseMissing('users', ['email' => 'intruso@c8.invalid']);
    }

    /** C8-12 (corrigido no C11.6): a mudança de senha revoga os outros tokens; o actual mantém-se. */
    public function test_c8_12_password_change_revokes_other_api_tokens(): void
    {
        $other = $this->adminA->createToken('outro-dispositivo')->plainTextToken;
        $current = $this->adminA->createToken('este-dispositivo')->plainTextToken;

        $this->withToken($current)->patchJson('/api/v1/auth/change-password', [
            'current_password' => 'password-c8',
            'password' => 'nova-password-c8', 'password_confirmation' => 'nova-password-c8',
        ])->assertOk();

        $this->assertSame(1, $this->adminA->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($current)->getJson('/api/v1/auth/user')->assertOk();
    }
}
