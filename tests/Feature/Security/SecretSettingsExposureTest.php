<?php

namespace Tests\Feature\Security;

use App\Models\Setting;
use App\Models\Tenant;
use App\Models\UserActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/** C9.2 — segredos de integração nunca devolvidos e só configuráveis com manage_integrations. */
#[Group('c9-security')]
class SecretSettingsExposureTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private const FAKE_MASTER = 'c9-fake-master-token-should-never-render';
    private const TOKEN_A = 'c9-fake-tenant-a-token-0000000001';
    private const TOKEN_B = 'c9-fake-tenant-b-token-0000000002';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sync.token' => self::FAKE_MASTER]);
        $this->buildSecurityTenants();
        foreach ([[$this->tenantA, self::TOKEN_A], [$this->tenantB, self::TOKEN_B]] as [$tenant, $token]) {
            Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'cloud_sync_token'], ['value' => $token]);
            $tenant->forceFill(['settings' => array_merge($tenant->settings ?? [], ['cloud_sync_token' => $token])])->save();
        }
    }

    private function storedToken(Tenant $tenant): ?string
    {
        return Setting::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('key', 'cloud_sync_token')->value('value');
    }

    public function test_settings_page_never_renders_master_or_tenant_tokens_for_any_profile(): void
    {
        foreach ([$this->adminA, $this->managerA, $this->adminB] as $user) {
            $html = $this->actAsTenantUser($user)->get('/settings?tab=sync')->assertOk()->getContent();
            $this->assertStringNotContainsString(self::FAKE_MASTER, $html, $user->email);
            $this->assertStringNotContainsString(self::TOKEN_A, $html, $user->email);
            $this->assertStringNotContainsString(self::TOKEN_B, $html, $user->email);
        }

        $html = $this->actingAs($this->superAdmin)->get('/settings?tab=sync')->assertOk()->getContent();
        $this->assertStringNotContainsString(self::FAKE_MASTER, $html);
        $this->assertStringNotContainsString(self::TOKEN_A, $html);
    }

    public function test_settings_page_shows_only_configuration_status(): void
    {
        $this->actAsTenantUser($this->adminA)->get('/settings?tab=sync')
            ->assertOk()
            ->assertViewHas('secretStatus', ['cloud_sync_token_configured' => true])
            ->assertSee('Configurado');

        Setting::withoutGlobalScopes()->where('tenant_id', $this->tenantB->id)->where('key', 'cloud_sync_token')->update(['value' => '']);
        $this->tenantB->forceFill(['settings' => ['cloud_sync_token' => '']])->save();

        $this->actAsTenantUser($this->adminB)->get('/settings?tab=sync')
            ->assertViewHas('secretStatus', ['cloud_sync_token_configured' => false]);
    }

    public function test_settings_json_endpoint_does_not_return_tokens(): void
    {
        $json = $this->actAsTenantUser($this->adminA)->getJson('/api/admin/settings')->assertOk();

        $json->assertJsonMissingPath('cloud_sync_token');
        $json->assertJsonPath('cloud_sync_token_configured', true);
        $this->assertStringNotContainsString(self::TOKEN_A, $json->getContent());
        $this->assertStringNotContainsString(self::FAKE_MASTER, $json->getContent());
    }

    public function test_tenant_model_never_serializes_settings(): void
    {
        $this->assertArrayNotHasKey('settings', $this->tenantA->fresh()->toArray());
        $this->assertStringNotContainsString(self::TOKEN_A, $this->tenantA->fresh()->toJson());
    }

    public function test_general_settings_forms_cannot_write_integration_credentials(): void
    {
        $this->actAsTenantUser($this->adminA)->post('/settings', [
            'company_name' => 'Empresa A C9', 'business_type' => 'retail',
            'cloud_sync_token' => 'c9-injected-token-via-general-form',
            'cloud_sync_url'   => 'https://attacker.invalid/x',
        ])->assertRedirect();

        $this->actAsTenantUser($this->adminA)->postJson('/admin/settings', [
            'cloud_sync_token' => 'c9-injected-token-via-json-form',
            'cloud_sync_url'   => 'https://attacker.invalid/y',
        ])->assertOk();

        $this->assertSame(self::TOKEN_A, $this->storedToken($this->tenantA));
        $this->assertNotSame('https://attacker.invalid/x', Setting::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->where('key', 'cloud_sync_url')->value('value'));
        $this->assertNotSame('https://attacker.invalid/y', Setting::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->where('key', 'cloud_sync_url')->value('value'));
    }

    public function test_manager_with_manage_settings_cannot_configure_integration_credentials(): void
    {
        // Pedido JSON: 403. Pedido de formulário: redirect com erro (comportamento do middleware de permissões).
        $this->actAsTenantUser($this->managerA)->postJson('/settings/sync/credentials', [
            'cloud_sync_token' => 'c9-manager-attempt-token-000000',
        ])->assertForbidden();
        $this->actAsTenantUser($this->managerA)->post('/settings/sync/credentials', [
            'cloud_sync_token' => 'c9-manager-attempt-token-000001',
        ])->assertRedirect()->assertSessionHasErrors();

        // A página continua acessível ao gerente (manage_settings), sem o formulário activo.
        $this->actAsTenantUser($this->managerA)->get('/settings?tab=sync')->assertOk()->assertViewHas('canManageIntegrations', false);

        $this->assertSame(self::TOKEN_A, $this->storedToken($this->tenantA));
    }

    public function test_admin_can_replace_keep_and_clear_only_its_own_tenant_token(): void
    {
        $this->actAsTenantUser($this->adminA)->post('/settings/sync/credentials', [
            'cloud_sync_token' => 'c9-new-tenant-a-token-000000000',
        ])->assertRedirect(route('admin.settings', ['tab' => 'sync']));
        $this->assertSame('c9-new-tenant-a-token-000000000', $this->storedToken($this->tenantA));
        $this->assertSame(self::TOKEN_B, $this->storedToken($this->tenantB));

        // Campo vazio mantém o valor.
        $this->actAsTenantUser($this->adminA)->post('/settings/sync/credentials', ['cloud_sync_token' => ''])->assertRedirect();
        $this->assertSame('c9-new-tenant-a-token-000000000', $this->storedToken($this->tenantA));

        // Remoção explícita.
        $this->actAsTenantUser($this->adminA)->post('/settings/sync/credentials', ['clear_cloud_sync_token' => '1'])->assertRedirect();
        $this->assertSame('', $this->storedToken($this->tenantA));
        $this->assertSame(self::TOKEN_B, $this->storedToken($this->tenantB));
    }

    public function test_audit_and_logs_never_contain_the_token(): void
    {
        Log::spy();
        $secret = 'c9-audit-probe-token-9999999999';

        $this->actAsTenantUser($this->adminA)->post('/settings/sync/credentials', ['cloud_sync_token' => $secret])->assertRedirect();

        $activity = UserActivity::where('action', 'integration_settings_updated')->latest('id')->first();
        $this->assertNotNull($activity);
        $this->assertStringNotContainsString($secret, json_encode($activity->toArray()));
        $this->assertStringContainsString('cloud_sync_token', $activity->description);
        foreach (['info', 'warning', 'error', 'debug', 'notice'] as $level) {
            Log::shouldNotHaveReceived($level, [\Mockery::on(fn ($m, $c = []) => str_contains($m . json_encode($c), $secret))]);
        }
    }

    public function test_guest_cannot_read_or_write_settings(): void
    {
        $this->get('/settings')->assertRedirect();
        $this->getJson('/api/admin/settings')->assertUnauthorized();
        $this->post('/settings/sync/credentials', ['cloud_sync_token' => 'c9-guest-token-0000000000'])->assertRedirect();
        $this->assertSame(self::TOKEN_A, $this->storedToken($this->tenantA));
    }
}
