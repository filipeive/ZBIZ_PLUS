<?php

namespace Tests\Feature\Security;

use App\Models\LicenseKey;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/** C11.4 — o serial de licença não é exposto a utilizadores do tenant e só autentica se utilizável. */
#[Group('c11-remediation')]
class C11LicenseKeyExposureTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    private const KEY = 'ZBIZ-C11F-AKEK-EYXX-Q9Z7';

    private User $cashierA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
        $this->cashierA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'role_id' => Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web'])->id,
            'name' => 'Caixa A', 'email' => 'caixa.a@c11.invalid', 'password' => Hash::make('password-c11'), 'is_active' => true,
        ]);
    }

    private function license(array $attrs = []): LicenseKey
    {
        return LicenseKey::withoutGlobalScopes()->create(array_merge([
            'tenant_id' => $this->tenantA->id, 'key_code' => self::KEY, 'key_hash' => hash('sha256', self::KEY),
            'mode' => 'local_online', 'status' => 'active', 'expires_at' => now()->addMonth(),
            'payload' => ['tenant_id' => $this->tenantA->id], 'signature' => 'c11-fake-signature',
        ], $attrs));
    }

    public static function tenantRoles(): array
    {
        return [['cashierA'], ['managerA'], ['adminA']];
    }

    #[DataProvider('tenantRoles')]
    public function test_profile_pages_never_show_the_full_key(string $who): void
    {
        $this->license();

        // /profile/show, /stats e /performance não têm vista (500 pré-existente, secção 6 do C11).
        $res = $this->actAsTenantUser($this->{$who})->get('/profile')->assertOk();
        $this->assertStringNotContainsString(self::KEY, (string) $res->getContent());
        $this->assertStringNotContainsString('AKEK', (string) $res->getContent());
        $this->app['auth']->forgetGuards();

        $this->actAsTenantUser($this->{$who})->get('/profile')->assertOk()
            ->assertSee('Q9Z7')->assertSee('activa');
    }

    public function test_profile_shows_expired_status_without_the_key(): void
    {
        $this->license(['expires_at' => now()->subDay()]);

        $this->actAsTenantUser($this->cashierA)->get('/profile')->assertOk()
            ->assertSee('expirada')->assertDontSee(self::KEY);
    }

    public function test_settings_page_and_json_show_only_the_suffix(): void
    {
        $this->license();

        $page = $this->actAsTenantUser($this->adminA)->get('/settings')->assertOk();
        $this->assertStringNotContainsString(self::KEY, $page->getContent());

        $json = $this->actAsTenantUser($this->adminA)->getJson('/api/admin/settings')->assertOk();
        $this->assertStringNotContainsString(self::KEY, $json->getContent());
    }

    public function test_license_key_is_never_serialized(): void
    {
        $license = $this->license();
        $tenantJson = $this->tenantA->fresh()->load(['latestLicenseKey', 'licenseKeys'])->toJson();

        foreach ([$license->toJson(), json_encode($license->toArray()), $tenantJson] as $json) {
            $this->assertStringNotContainsString(self::KEY, $json);
            $this->assertStringNotContainsString(hash('sha256', self::KEY), $json);
            $this->assertStringNotContainsString('c11-fake-signature', $json);
        }
        $this->assertSame('••••-••••-••••-Q9Z7', $license->maskedKeyCode());
    }

    public function test_platform_owner_console_keeps_full_key_and_tenant_admin_is_refused(): void
    {
        $this->license();

        $this->actingAs($this->superAdmin)->get("/owner/tenants/{$this->tenantA->id}")->assertOk()->assertSee(self::KEY);

        $this->app['auth']->forgetGuards();
        $this->actAsTenantUser($this->adminA)->get("/owner/tenants/{$this->tenantA->id}")->assertForbidden();
    }

    public static function unusableLicenses(): array
    {
        return [
            'expirada' => [['expires_at' => now()->subDay()]],
            'revogada' => [['status' => 'revoked', 'revoked_at' => now()]],
            'suspensa' => [['status' => 'suspended']],
        ];
    }

    #[DataProvider('unusableLicenses')]
    public function test_unusable_license_cannot_authenticate_ingest_or_backup_upload(array $attrs): void
    {
        Storage::fake('local');
        $this->license($attrs);

        $this->postJson('/api/sync/ingest', ['sales' => []], ['X-Sync-Token' => self::KEY])
            ->assertForbidden()->assertJsonPath('code', 'license_not_usable');

        $this->post('/api/sync/backup-upload', [
            'backup_file' => UploadedFile::fake()->createWithContent('c11.sql', '-- c11'),
        ], ['X-Sync-Token' => self::KEY, 'Accept' => 'application/json'])->assertForbidden();

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_usable_license_still_authenticates_ingest_and_unknown_key_is_401(): void
    {
        $this->license();

        $this->postJson('/api/sync/ingest', ['sales' => []], ['X-Sync-Token' => self::KEY])->assertOk();
        $this->postJson('/api/sync/ingest', ['sales' => []], ['X-Sync-Token' => 'ZBIZ-NAOE-XIST-EXXX-0000'])->assertUnauthorized();
        $this->postJson('/api/sync/ingest', ['sales' => []])->assertUnauthorized();
    }
}
