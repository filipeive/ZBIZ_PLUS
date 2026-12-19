<?php

namespace Tests\Feature\Security;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/**
 * C10 — autenticação, ciclo de vida de credenciais e rotas (E2, E3, A1, A5).
 * Testes "CARACTERIZAÇÃO" registam comportamento actual inseguro; nenhum valor
 * secreto é impresso (o valor por omissão do seeder é lido da fonte e só usado em Hash::check).
 */
#[Group('c10-audit')]
class C10AuthLifecycleAuditTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
    }

    private function apiToken(User $user): string
    {
        return $user->createToken('c10')->plainTextToken;
    }

    // ------------------------------------------------------------------ A5

    public function test_api_login_gives_same_answer_for_unknown_email_and_wrong_password(): void
    {
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'nao-existe@c10.invalid', 'password' => 'x-wrong-c10']);
        $wrong = $this->postJson('/api/v1/auth/login', ['email' => $this->adminA->email, 'password' => 'x-wrong-c10']);

        $unknown->assertStatus(422);
        $wrong->assertStatus(422);
        $this->assertSame($unknown->json('errors'), $wrong->json('errors'));
    }

    public function test_api_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'rl@c10.invalid', 'password' => 'x']);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'rl@c10.invalid', 'password' => 'x'])->assertStatus(429);
    }

    public function test_api_update_profile_cannot_change_tenant_role_or_status(): void
    {
        $superRole = Role::where('name', 'super_admin')->first();
        $this->withToken($this->apiToken($this->managerA))->patchJson('/api/v1/auth/update-profile', [
            'name' => 'Gerente C10', 'tenant_id' => $this->tenantB->id, 'role_id' => $superRole->id, 'is_active' => false,
        ])->assertOk()->assertJsonMissingPath('user.password');

        $fresh = $this->managerA->fresh();
        $this->assertSame('Gerente C10', $fresh->name);
        $this->assertSame($this->tenantA->id, $fresh->tenant_id);
        $this->assertNotSame($superRole->id, $fresh->role_id);
        $this->assertTrue((bool) $fresh->is_active);
    }

    // ------------------------------------------------------------------ E2

    /**
     * C10-E2 (corrigido no C11.6): a expiração global continua null (sem logout em massa dos
     * tokens existentes), mas os tokens novos têm expires_at e todos expiram por inactividade.
     */
    public function test_c10_e2_sanctum_tokens_have_expiry_policy(): void
    {
        $this->assertNull(config('sanctum.expiration'));
        $this->assertGreaterThan(0, (int) config('sanctum.token_ttl_minutes'));
        $this->assertGreaterThan(0, (int) config('sanctum.token_idle_minutes'));
    }

    /** C10-E2b (corrigido no C11.6): mudar a palavra-passe revoga os outros tokens. */
    public function test_c10_e2b_password_change_revokes_other_tokens(): void
    {
        $old = $this->apiToken($this->adminA);
        $other = $this->apiToken($this->adminA);

        $this->withToken($other)->patchJson('/api/v1/auth/change-password', [
            'current_password' => 'password-c9', 'password' => 'new-password-c10', 'password_confirmation' => 'new-password-c10',
        ])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($old)->getJson('/api/v1/auth/user')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($other)->getJson('/api/v1/auth/user')->assertOk();
        $this->assertSame(1, $this->adminA->tokens()->count());
    }

    /**
     * C10-E2c (corrigido no C11.6): desactivar a conta revoga os tokens; nenhuma rota
     * responde 500 nem continua acessível.
     */
    public function test_c10_e2c_deactivated_user_token_is_revoked(): void
    {
        $token = $this->apiToken($this->managerA);
        $this->managerA->forceFill(['is_active' => false])->save();
        $this->assertSame(0, $this->managerA->tokens()->count());

        foreach (['/api/v1/products', '/api/v1/auth/user', '/api/v1/dashboard/counters'] as $uri) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->getJson($uri)->assertUnauthorized();
        }
    }

    // ------------------------------------------------------------------ A1

    /**
     * C10-F07 — CORRIGIDO na C11 §9 (expectativa invertida): o token na query string é
     * ignorado (401); no corpo JSON e no cabeçalho continua aceite.
     */
    public function test_c10_f07_ingest_ignores_token_in_query_string(): void
    {
        config(['services.sync.token' => 'c10-fake-master-token-query-000001']);
        $payload = ['tenant_id' => $this->tenantA->id, 'tenant_slug' => $this->tenantA->slug, 'sales' => []];

        $this->postJson('/api/sync/ingest?sync_token=c10-fake-master-token-query-000001', $payload)->assertStatus(401);
        $this->postJson('/api/sync/backup-upload?sync_token=c10-fake-master-token-query-000001', [])->assertStatus(401);
        $this->postJson('/api/sync/verify-license?license_key=ZBIZ-AAAA-BBBB-CCCC-DDDD', [])->assertStatus(422);

        $this->assertNotSame(401, $this->postJson('/api/sync/ingest', $payload + ['sync_token' => 'c10-fake-master-token-query-000001'])->status());
        $this->assertNotSame(401, $this->withHeader('X-Sync-Token', 'c10-fake-master-token-query-000001')->postJson('/api/sync/ingest', $payload)->status());
    }

    public function test_ingest_rejects_missing_and_wrong_tokens_when_master_unset(): void
    {
        config(['services.sync.token' => null]);

        $this->postJson('/api/sync/ingest', ['tenant_id' => $this->tenantA->id, 'sales' => []])->assertStatus(401);
        $this->withHeader('X-Sync-Token', '')->postJson('/api/sync/ingest', ['tenant_id' => $this->tenantA->id])->assertStatus(401);
        $this->withHeader('X-Sync-Token', 'qualquer-coisa-c10')->postJson('/api/sync/ingest', ['tenant_id' => $this->tenantA->id])->assertStatus(401);
    }

    // ------------------------------------------------------------------ E3

    /** C10-E3a (corrigido no C11 §6): a rota pública sem método foi removida (404). */
    public function test_c10_e3a_register_verify_admin_route_removed(): void
    {
        $this->assertFalse(method_exists(\App\Http\Controllers\Auth\RegisterController::class, 'verifyAdminPasswordAjax'));
        $this->postJson('/register/verify-admin', ['password' => 'x'])->assertNotFound();
    }

    /**
     * C10-F03 — CORRIGIDO em C11.1 (expectativa invertida): o seeder já não tem palavra-passe
     * por omissão, falha sem credenciais explícitas e nunca repõe a palavra-passe existente.
     */
    public function test_c10_f03_super_admin_seeder_has_no_default_password_and_never_resets(): void
    {
        $source = file_get_contents(database_path('seeders/SuperAdminSeeder.php'));
        $this->assertSame(0, preg_match("/env\('SUPERADMIN_PASSWORD',\s*'([^']+)'\)/", $source), 'sem valor por omissão no código');

        $saved = [];
        foreach (['SUPERADMIN_PASSWORD', 'SUPERADMIN_EMAIL'] as $k) {
            $saved[$k] = [getenv($k), $_ENV[$k] ?? null, $_SERVER[$k] ?? null];
            putenv($k);
            unset($_ENV[$k], $_SERVER[$k]);
        }

        try {
            // Já existe um super admin (fixture): o seeder não lhe toca.
            $hash = $this->superAdmin->fresh()->password;
            (new SuperAdminSeeder())->run();
            $this->assertSame($hash, $this->superAdmin->fresh()->password);

            // Sem nenhum super admin e sem credenciais explícitas: falha sem criar nada.
            $this->superAdmin->delete();
            try {
                (new SuperAdminSeeder())->run();
                $this->fail('deveria falhar sem SUPERADMIN_PASSWORD');
            } catch (\RuntimeException) {
            }
            $this->assertFalse(User::whereHas('role', fn ($q) => $q->where('name', 'super_admin'))->exists());
        } finally {
            foreach ($saved as $k => [$g, $e, $s]) {
                if ($g !== false) {
                    putenv("{$k}={$g}");
                }
                if ($e !== null) {
                    $_ENV[$k] = $e;
                }
                if ($s !== null) {
                    $_SERVER[$k] = $s;
                }
            }
        }
    }

    /**
     * C10-F10 (corrigido no C11.5): /admin/logs é exclusivo da plataforma; o admin de A já
     * não lê nem limpa o laravel.log global. Usa armazenamento temporário: o log real nunca
     * é lido nem limpo.
     */
    public function test_c10_f10_tenant_admin_cannot_read_or_clear_platform_wide_log(): void
    {
        $tmp = sys_get_temp_dir() . '/c10-logs-' . bin2hex(random_bytes(6));
        \Illuminate\Support\Facades\File::makeDirectory($tmp . '/logs', 0700, true);
        $this->app->useStoragePath($tmp);
        $line = "[2026-12-19] local.ERROR: falha tenant_id={$this->tenantB->id} cliente-b@c10.invalid\n";
        file_put_contents($tmp . '/logs/laravel.log', $line);

        try {
            $this->actAsTenantUser($this->adminA)->getJson('/admin/logs')->assertForbidden()->assertDontSee('cliente-b@c10.invalid');
            $this->actAsTenantUser($this->adminA)->deleteJson('/admin/logs/clear')->assertForbidden();
            $this->assertSame($line, file_get_contents($tmp . '/logs/laravel.log'));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmp);
        }
    }
}
