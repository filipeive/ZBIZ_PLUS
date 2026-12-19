<?php

namespace Tests\Feature\Security;

use App\Models\LicenseKey;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Sync\SyncCredentials;
use App\Support\Sync\SyncDestination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/**
 * C10 — auditoria independente do C9.2 (separação manage_settings / manage_integrations).
 *
 * Os testes "CARACTERIZAÇÃO" registam o comportamento inseguro actual (achados
 * C10-F01 e C10-F02) e devem ser invertidos quando a correcção for autorizada.
 * C10-F01 depende do motor: em MySQL/MariaDB (colação utf8mb4_unicode_ci, insensível a
 * maiúsculas e PAD SPACE) a variante da chave sobrescreve a credencial; em SQLite não.
 */
#[Group('c10-audit')]
class C10SettingsBypassAuditTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private const TOKEN_A = 'c10-fake-tenant-a-token-000000001';
    private const ATTACKER = 'c10-fake-attacker-token-00000009';
    private const URL_A = 'https://zbizplus.online/api/sync/ingest';
    private const URL_ATTACKER = 'https://attacker.invalid/api/sync/ingest';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantA->id, 'key' => 'cloud_sync_token'], ['value' => self::TOKEN_A]);
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantA->id, 'key' => 'cloud_sync_url'], ['value' => self::URL_A]);
    }

    private function isMysqlFamily(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    /** Controlo positivo: as chaves exactas continuam a ser removidas pelo middleware. */
    public function test_exact_integration_keys_are_stripped_from_general_settings_forms(): void
    {
        $this->actAsTenantUser($this->managerA)
            ->postJson('/admin/settings', ['cloud_sync_token' => self::ATTACKER, 'cloud_sync_url' => self::URL_ATTACKER])
            ->assertOk();

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
        $this->assertSame(self::URL_A, SyncDestination::ingestUrlFor($this->tenantA->id));
    }

    /** Controlo positivo: sem manage_integrations o endpoint dedicado recusa. */
    public function test_dedicated_endpoint_still_requires_manage_integrations(): void
    {
        $this->actAsTenantUser($this->managerA)
            ->postJson('/settings/sync/credentials', ['cloud_sync_token' => self::ATTACKER])
            ->assertForbidden();

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
    }

    /** CARACTERIZAÇÃO C10-F01 (variante em maiúsculas). */
    public function test_characterization_upper_case_key_variant(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['CLOUD_SYNC_TOKEN' => self::ATTACKER])->assertOk();

        $this->assertSame(
            $this->isMysqlFamily() ? self::ATTACKER : self::TOKEN_A,
            SyncCredentials::tenantToken($this->tenantA->id)
        );
    }

    /** CARACTERIZAÇÃO C10-F01 (espaço final, só possível em JSON). */
    public function test_characterization_trailing_space_key_variant(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['cloud_sync_token ' => self::ATTACKER])->assertOk();

        $this->assertSame(
            $this->isMysqlFamily() ? self::ATTACKER : self::TOKEN_A,
            SyncCredentials::tenantToken($this->tenantA->id)
        );
    }

    /** CARACTERIZAÇÃO C10-F01 (URL). O destino continua sujeito à allowlist C9.3 no envio. */
    public function test_characterization_mixed_case_url_variant(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['Cloud_Sync_Url' => self::URL_ATTACKER])->assertOk();

        $this->assertSame(
            $this->isMysqlFamily() ? self::URL_ATTACKER : self::URL_A,
            SyncDestination::ingestUrlFor($this->tenantA->id)
        );
    }

    /**
     * CARACTERIZAÇÃO C10-F02 (todos os motores): quem tem manage_settings concede a
     * si próprio manage_integrations via role_permissions e depois troca o token.
     */
    public function test_characterization_manage_settings_can_self_grant_manage_integrations(): void
    {
        $this->assertFalse($this->managerA->hasPermission('manage_integrations'));

        $perms = $this->tenantA->settings['role_permissions'];
        $perms['manager'][] = 'manage_integrations';
        $this->actAsTenantUser($this->managerA)->post('/settings', [
            'company_name' => 'Empresa A C9', 'business_type' => 'retail', 'role_permissions' => $perms,
        ])->assertRedirect();

        Cache::flush();
        $this->assertTrue($this->managerA->fresh()->hasPermission('manage_integrations'));

        $this->actAsTenantUser($this->managerA->fresh())
            ->post('/settings/sync/credentials', ['cloud_sync_token' => self::ATTACKER])
            ->assertSessionHasNoErrors();

        $this->assertSame(self::ATTACKER, SyncCredentials::tenantToken($this->tenantA->id));
    }

    /**
     * CARACTERIZAÇÃO C10-F09: a página de perfil (sem permissão específica) mostra a chave
     * de licença completa a qualquer utilizador do tenant; essa chave autentica o ingest da
     * nuvem para o tenant, mesmo expirada (R9).
     */
    public function test_characterization_profile_page_reveals_license_key_that_authenticates_ingest(): void
    {
        $keyCode = 'C10-FAKE-LICENSE-KEY-0000-000000000001';
        LicenseKey::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'key_code' => $keyCode, 'key_hash' => hash('sha256', $keyCode),
            'mode' => 'local_online', 'status' => 'active', 'expires_at' => now()->subYear(),
        ]);
        $cashier = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'role_id' => Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web'])->id,
            'name' => 'Caixa C10', 'email' => 'caixa.a@c10.invalid', 'password' => Hash::make('password-c10'), 'is_active' => true,
        ]);
        $this->assertFalse($cashier->hasPermission('manage_integrations'));
        $this->assertFalse($cashier->hasPermission('manage_settings'));

        $this->actAsTenantUser($cashier)->get('/profile')->assertOk()->assertSee($keyCode);

        $this->app['auth']->forgetGuards();
        $res = $this->withHeader('X-Sync-Token', $keyCode)->postJson('/api/sync/ingest', [
            'tenant_id' => $this->tenantA->id, 'tenant_slug' => $this->tenantA->slug, 'sales' => [],
        ]);
        $this->assertNotSame(401, $res->status(), 'chave expirada aceite como credencial de ingest');
    }
}
