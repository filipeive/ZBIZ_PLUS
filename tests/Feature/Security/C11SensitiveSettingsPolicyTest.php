<?php

namespace Tests\Feature\Security;

use App\Exceptions\SensitiveSettingWriteException;
use App\Models\Setting;
use App\Models\UserActivity;
use App\Support\Settings\SensitiveSettings;
use App\Support\Sync\SyncCredentials;
use App\Support\Sync\SyncDestination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/**
 * C11.2 — política central de definições sensíveis. Corre igual em SQLite e em
 * MySQL/MariaDB: a decisão não depende da colação.
 */
#[Group('c11-remediation')]
class C11SensitiveSettingsPolicyTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private const TOKEN_A = 'c11-fake-tenant-a-token-000000001';
    private const ATTACKER = 'c11-fake-attacker-token-00000009';
    private const URL_A = 'https://zbizplus.online/api/sync/ingest';
    private const URL_ATTACKER = 'https://attacker.invalid/api/sync/ingest';

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantA->id, 'key' => 'cloud_sync_token'], ['value' => self::TOKEN_A]);
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantA->id, 'key' => 'cloud_sync_url'], ['value' => self::URL_A]);
        $this->tenantA->forceFill(['settings' => array_merge($this->tenantA->settings ?? [], ['cloud_sync_token' => self::TOKEN_A])])->save();
    }

    public static function tokenVariants(): array
    {
        return [
            'maiúsculas'          => ['CLOUD_SYNC_TOKEN'],
            'misto'               => ['Cloud_Sync_Token'],
            'espaço final'        => ['cloud_sync_token '],
            'espaço inicial'      => [' cloud_sync_token'],
            'NBSP'                => ["\u{00A0}cloud_sync_token"],
            'acentos'             => ['clóud_sync_tokén'],
            'marca combinatória'  => ["cloud_sync_toke\u{0301}n"],
            'largura total'       => ['ｃｌｏｕｄ_ｓｙｎｃ_ｔｏｋｅｎ'],
            'zero-width'          => ["cloud\u{200B}_sync_token"],
            'BOM final'           => ["cloud_sync_token\u{FEFF}"],
            'hífens'              => ['cloud-sync-token'],
            'pontos'              => ['cloud.sync.token'],
            'exacta'              => ['cloud_sync_token'],
        ];
    }

    private function rowCount(): int
    {
        return Setting::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->count();
    }

    #[DataProvider('tokenVariants')]
    public function test_token_variants_never_change_the_credential_via_json(string $key): void
    {
        $rows = $this->rowCount();
        $res = $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', [$key => self::ATTACKER]);

        $this->assertContains($res->status(), [200, 422]);
        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
        $this->assertSame($rows, $this->rowCount(), 'nenhuma linha nova com variante');
        $this->assertSame(self::TOKEN_A, $this->tenantA->fresh()->settings['cloud_sync_token']);
    }

    #[DataProvider('tokenVariants')]
    public function test_url_variants_never_change_the_destination(string $tokenKey): void
    {
        $key = str_replace(['token', 'ｔｏｋｅｎ', 'tokén', "toke\u{0301}n"], 'url', $tokenKey);
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', [$key => self::URL_ATTACKER]);

        $this->assertSame(self::URL_A, SyncDestination::ingestUrlFor($this->tenantA->id));
    }

    public function test_form_encoded_and_query_string_variants_are_ignored(): void
    {
        $this->actAsTenantUser($this->managerA)->post('/admin/settings?CLOUD_SYNC_TOKEN=' . self::ATTACKER, ['Cloud_Sync_Token' => self::ATTACKER]);
        $this->actAsTenantUser($this->managerA)->post('/settings', [
            'company_name' => 'Empresa A C9', 'business_type' => 'retail', 'CLOUD_SYNC_TOKEN' => self::ATTACKER, 'Cloud_Sync_Url' => self::URL_ATTACKER,
        ]);

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
        $this->assertSame(self::URL_A, SyncDestination::ingestUrlFor($this->tenantA->id));
        $this->assertSame(self::TOKEN_A, $this->tenantA->fresh()->settings['cloud_sync_token']);
    }

    public function test_even_admins_and_super_admin_cannot_write_secrets_through_general_forms(): void
    {
        $this->actAsTenantUser($this->adminA)->postJson('/admin/settings', ['cloud_sync_token' => self::ATTACKER, 'CLOUD_SYNC_TOKEN' => self::ATTACKER]);
        $this->actingAs($this->superAdmin)->postJson('/admin/settings', ['cloud_sync_token' => self::ATTACKER]);

        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
    }

    public function test_nested_and_non_scalar_payloads_are_refused(): void
    {
        $rows = $this->rowCount();

        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['settings' => ['cloud_sync_token' => self::ATTACKER]])->assertStatus(422);
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['receipt_footer' => ['x' => 'y']])->assertStatus(422);
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['Receipt_Footer' => 'x'])->assertStatus(422);

        $this->assertSame($rows, $this->rowCount());
        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
    }

    public function test_privileged_and_secret_like_keys_are_blocked_in_key_value_endpoint(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', [
            'role_permissions' => 'x', 'mpesa_api_key' => 'x', 'smtp_password' => 'x', 'Webhook_Secret' => 'x',
        ]);

        foreach (['role_permissions', 'mpesa_api_key', 'smtp_password', 'webhook_secret'] as $key) {
            $this->assertFalse(Setting::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->where('key', $key)->exists(), $key);
        }
    }

    public function test_non_sensitive_settings_keep_working(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['receipt_footer' => 'Obrigado C11'])->assertOk();
        $this->assertSame('Obrigado C11', Setting::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->where('key', 'receipt_footer')->value('value'));

        $this->actAsTenantUser($this->managerA)->post('/settings', ['company_name' => 'Empresa A Renomeada', 'business_type' => 'retail'])->assertSessionHasNoErrors();
        $this->assertSame('Empresa A Renomeada', $this->tenantA->fresh()->name);
        $this->assertSame(self::TOKEN_A, $this->tenantA->fresh()->settings['cloud_sync_token'], 'o formulário geral preserva o segredo existente');
    }

    public function test_blocked_attempts_are_audited_without_values(): void
    {
        $this->actAsTenantUser($this->managerA)->postJson('/admin/settings', ['CLOUD_SYNC_TOKEN' => self::ATTACKER]);

        $audit = UserActivity::where('action', 'sensitive_setting_write_blocked')->latest('id')->firstOrFail();
        $this->assertStringContainsString('cloud_sync_token', $audit->description);
        $this->assertStringNotContainsString(self::ATTACKER, $audit->description);
        $this->assertSame($this->managerA->id, $audit->user_id);
    }

    public function test_dedicated_endpoint_remains_the_authorized_path(): void
    {
        $this->actAsTenantUser($this->adminA)
            ->post('/settings/sync/credentials', ['cloud_sync_token' => 'c11-new-legit-token-000000000001'])
            ->assertSessionHasNoErrors();

        $this->assertSame('c11-new-legit-token-000000000001', SyncCredentials::tenantToken($this->tenantA->id));
        $this->assertTrue(UserActivity::where('action', 'integration_settings_updated')->exists());

        $this->actAsTenantUser($this->managerA)->postJson('/settings/sync/credentials', ['cloud_sync_token' => self::ATTACKER])->assertForbidden();
    }

    public function test_persistence_guard_blocks_any_http_write_path_and_answers_403(): void
    {
        Route::middleware('web')->post('/c11-probe-write', function () {
            Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => 1, 'key' => 'cloud_sync_token'], ['value' => 'x']);

            return 'gravado';
        });
        Route::middleware('web')->post('/c11-probe-tenant', function () {
            $t = \App\Models\Tenant::first();
            $t->forceFill(['settings' => array_merge($t->settings ?? [], ['cloud_sync_url' => 'https://x.invalid'])])->save();

            return 'gravado';
        });

        $this->postJson('/c11-probe-write')->assertForbidden();
        $this->postJson('/c11-probe-tenant')->assertForbidden();
        $this->assertSame(self::TOKEN_A, SyncCredentials::tenantToken($this->tenantA->id));
    }

    public function test_guard_semantics_outside_and_inside_http(): void
    {
        // Fora do HTTP (CLI/filas): escritas canónicas permitidas.
        Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantB->id, 'key' => 'cloud_sync_token'], ['value' => 'cli-ok']);
        $this->assertSame('cli-ok', SyncCredentials::tenantToken($this->tenantB->id));

        // Variantes não canónicas de chaves sensíveis: nunca, em nenhum contexto.
        $this->expectException(SensitiveSettingWriteException::class);
        Setting::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'key' => 'CLOUD_SYNC_TOKEN', 'value' => 'x']);
    }

    public function test_guard_inside_http_requires_allow_writes(): void
    {
        SensitiveSettings::enterHttp();
        try {
            try {
                Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $this->tenantA->id, 'key' => 'cloud_sync_token'], ['value' => self::ATTACKER]);
                $this->fail('deveria bloquear');
            } catch (SensitiveSettingWriteException) {
            }

            SensitiveSettings::allowWrites(fn () => Setting::withoutGlobalScopes()->updateOrCreate(
                ['tenant_id' => $this->tenantA->id, 'key' => 'cloud_sync_token'], ['value' => 'c11-authorized-0000000000000001']
            ));
        } finally {
            SensitiveSettings::leaveHttp();
        }

        $this->assertSame('c11-authorized-0000000000000001', SyncCredentials::tenantToken($this->tenantA->id));
        $this->assertFalse(SensitiveSettings::guardActive());
    }

    public function test_redaction_also_removes_variants_and_secret_like_keys(): void
    {
        $redacted = \App\Support\Settings\SecretSettings::redact([
            'cloud_sync_token' => 'a', 'CLOUD_SYNC_TOKEN' => 'b', 'mpesa_api_key' => 'c', 'company_name' => 'ok', 'cloud_sync_url' => 'https://x',
        ]);

        $this->assertSame(['company_name' => 'ok', 'cloud_sync_url' => 'https://x'], $redacted);
    }
}
