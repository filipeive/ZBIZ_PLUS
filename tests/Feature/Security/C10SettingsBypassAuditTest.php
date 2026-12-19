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
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/**
 * C10 — auditoria independente do C9.2 (separação manage_settings / manage_integrations).
 *
 * Os testes "CARACTERIZAÇÃO" registam o comportamento inseguro actual e devem ser
 * invertidos quando a correcção for autorizada. C10-F01 (variantes de chave que, em
 * MySQL/MariaDB, a colação utf8mb4_unicode_ci tratava como a chave canónica) foi
 * corrigido em C11.2 e os testes respectivos invertidos.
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

    /** C10-F01 — CORRIGIDO em C11.2 (expectativa invertida): variante em maiúsculas. */
    public function test_c10_f01_upper_case_key_variant_is_ignored(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['CLOUD_SYNC_TOKEN' => self::ATTACKER])->assertOk();

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
    }

    /** C10-F01 — CORRIGIDO em C11.2 (expectativa invertida): espaço final (JSON). */
    public function test_c10_f01_trailing_space_key_variant_is_ignored(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['cloud_sync_token ' => self::ATTACKER])->assertOk();

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
    }

    /** C10-F01 — CORRIGIDO em C11.2 (expectativa invertida): variante do URL. */
    public function test_c10_f01_mixed_case_url_variant_is_ignored(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['Cloud_Sync_Url' => self::URL_ATTACKER])->assertOk();

        $this->assertSame(self::URL_A, SyncDestination::ingestUrlFor($this->tenantA->id));
    }

    /**
     * C10-F02 — CORRIGIDO em C11.3 (expectativa invertida): quem tem manage_settings já
     * não concede a si próprio manage_integrations nem troca o token a seguir.
     */
    public function test_c10_f02_manage_settings_cannot_self_grant_manage_integrations(): void
    {
        $this->assertFalse($this->managerA->hasPermission('manage_integrations'));

        $perms = $this->tenantA->settings['role_permissions'];
        $perms['manager'][] = 'manage_integrations';
        $this->actAsTenantUser($this->managerA)->post('/settings', [
            'company_name' => 'Empresa A C9', 'business_type' => 'retail', 'role_permissions' => $perms,
        ])->assertSessionHasErrors('role_permissions');

        Cache::flush();
        $this->assertFalse($this->managerA->fresh()->hasPermission('manage_integrations'));

        $this->actAsTenantUser($this->managerA->fresh())
            ->postJson('/settings/sync/credentials', ['cloud_sync_token' => self::ATTACKER])
            ->assertForbidden();

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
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
