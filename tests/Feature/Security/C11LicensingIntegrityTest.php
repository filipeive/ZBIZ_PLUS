<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\LicenseKey;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Services\TenantContext;
use App\Support\Licensing\LicenseMetaSignature;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * C11 §7 — integridade do licenciamento: renovação via sync só com metadados assinados
 * (ECDSA P-256, kid), sem PII no endpoint público. Chaves geradas no próprio teste.
 */
#[Group('c11-remediation')]
class C11LicensingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private array $currentMeta = [];
    private bool $faked = false;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.sync.token' => 'c11-fake-installation-token-0001',
            'services.sync.cloud_url' => 'https://mock-cloud.zbizplus.com/api/sync/ingest',
            'license.meta_signing.kid' => null,
            'license.meta_signing.private_key' => null,
            'license.meta_signing.public_keys' => '',
        ]);
        $this->seed(PlanSeeder::class);
        $this->tenant = Tenant::create(['name' => 'Loja Lic C11', 'slug' => 'loja-lic-c11', 'business_type' => 'retail', 'status' => 'active',
            'email' => 'contacto@lic-c11.invalid', 'phone' => '+258840000011', 'nuit' => '400000011']);
        app(SubscriptionService::class)->startTrial($this->tenant, Plan::where('slug', 'pro')->firstOrFail());
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'L1', 'is_main' => true, 'is_active' => true]);
        User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'role_id' => Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web'])->id,
            'name' => 'Admin', 'email' => 'admin@lic-c11.invalid', 'password' => bcrypt('x'), 'is_active' => true,
        ]);
        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
    }

    /** @return array{0: string, 1: string} [privatePemBase64, publicPemBase64] */
    private function keypair(): array
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($key, $priv);

        return [base64_encode($priv), base64_encode(openssl_pkey_get_details($key)['key'])];
    }

    private function meta(array $overrides = []): array
    {
        return array_merge([
            'tenant_slug' => $this->tenant->slug,
            'remote_license_status' => 'active',
            'remote_license_expires_at' => now()->addYear()->startOfSecond()->toIso8601String(),
            'remote_tenant_status' => 'active',
            'server_time' => now()->toIso8601String(),
        ], $overrides);
    }

    private function cloudSigns(string $kid, string $priv): void
    {
        config(['license.meta_signing.kid' => $kid, 'license.meta_signing.private_key' => $priv]);
    }

    // ------------------------------------------------------------ assinatura

    public function test_without_keys_nothing_is_signed_and_nothing_verifies(): void
    {
        $meta = LicenseMetaSignature::sign($this->meta());

        $this->assertArrayNotHasKey('signature', $meta);
        $this->assertFalse(LicenseMetaSignature::verify($meta, $this->tenant->slug));
    }

    public function test_valid_signature_verifies_and_any_tampering_fails(): void
    {
        [$priv, $pub] = $this->keypair();
        $this->cloudSigns('k1', $priv);
        config(['license.meta_signing.public_keys' => "k1:{$pub}"]);
        $signed = LicenseMetaSignature::sign($this->meta());

        $this->assertSame('k1', $signed['kid']);
        $this->assertTrue(LicenseMetaSignature::verify($signed, $this->tenant->slug));

        $this->assertFalse(LicenseMetaSignature::verify(['remote_license_expires_at' => '2099-12-31T00:00:00+00:00'] + $signed, $this->tenant->slug), 'expiração adulterada');
        $this->assertFalse(LicenseMetaSignature::verify(['remote_license_status' => 'revoked'] + $signed, $this->tenant->slug));
        $this->assertFalse(LicenseMetaSignature::verify($signed, 'outra-empresa'), 'metadados de outro tenant');
        $this->assertFalse(LicenseMetaSignature::verify(['kid' => 'k9'] + $signed, $this->tenant->slug), 'kid desconhecido');
        $this->assertFalse(LicenseMetaSignature::verify(['signature' => 'AAAA'] + $signed, $this->tenant->slug));
    }

    public function test_stale_or_future_metadata_is_refused(): void
    {
        [$priv, $pub] = $this->keypair();
        $this->cloudSigns('k1', $priv);
        config(['license.meta_signing.public_keys' => "k1:{$pub}"]);

        $old = LicenseMetaSignature::sign($this->meta(['server_time' => now()->subHours(73)->toIso8601String()]));
        $future = LicenseMetaSignature::sign($this->meta(['server_time' => now()->addHour()->toIso8601String()]));

        $this->assertFalse(LicenseMetaSignature::verify($old, $this->tenant->slug));
        $this->assertFalse(LicenseMetaSignature::verify($future, $this->tenant->slug));
    }

    public function test_key_rotation_accepts_every_listed_kid_and_drops_removed_ones(): void
    {
        [$priv1, $pub1] = $this->keypair();
        [$priv2, $pub2] = $this->keypair();
        $this->cloudSigns('old', $priv1);
        $byOld = LicenseMetaSignature::sign($this->meta());
        $this->cloudSigns('new', $priv2);
        $byNew = LicenseMetaSignature::sign($this->meta());

        config(['license.meta_signing.public_keys' => "old:{$pub1},new:{$pub2}"]);
        $this->assertTrue(LicenseMetaSignature::verify($byOld, $this->tenant->slug));
        $this->assertTrue(LicenseMetaSignature::verify($byNew, $this->tenant->slug));

        config(['license.meta_signing.public_keys' => "new:{$pub2}"]);
        $this->assertFalse(LicenseMetaSignature::verify($byOld, $this->tenant->slug), 'chave retirada');
        $this->assertTrue(LicenseMetaSignature::verify($byNew, $this->tenant->slug));

        // Uma chave privada no sítio da pública não é aceite como chave de verificação.
        config(['license.meta_signing.public_keys' => "new:{$priv2}"]);
        $this->assertFalse(LicenseMetaSignature::verify($byNew, $this->tenant->slug));
    }

    // ------------------------------------------------------------ servidor

    public function test_ingest_signs_license_meta_when_configured(): void
    {
        [$priv, $pub] = $this->keypair();
        $this->cloudSigns('k1', $priv);
        config(['license.meta_signing.public_keys' => "k1:{$pub}"]);

        $res = $this->postJson('/api/sync/ingest', ['tenant_slug' => $this->tenant->slug, 'sales' => []],
            ['X-Sync-Token' => 'c11-fake-installation-token-0001'])->assertOk();

        $meta = $res->json('license_meta');
        $this->assertSame('k1', $meta['kid']);
        $this->assertSame($this->tenant->slug, $meta['tenant_slug']);
        $this->assertTrue(LicenseMetaSignature::verify($meta, $this->tenant->slug));
    }

    public function test_public_verify_license_has_no_contact_data(): void
    {
        $key = 'ZBIZ-C11L-ICEN-SEXX-0007';
        LicenseKey::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'key_code' => $key, 'key_hash' => hash('sha256', $key),
            'mode' => 'local_online', 'status' => 'active', 'expires_at' => now()->addMonth(),
        ]);

        $body = $this->postJson('/api/sync/verify-license', ['license_key' => $key])->assertOk()->getContent();

        foreach (['contacto@lic-c11.invalid', '+258840000011', '400000011'] as $pii) {
            $this->assertStringNotContainsString($pii, $body);
        }
    }

    // ------------------------------------------------------------ cliente (sync-push)

    private function pushWithMeta(array $meta): void
    {
        Sale::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'customer_name' => 'C',
            'total_amount' => 10, 'amount_paid' => 10, 'payment_method' => 'cash', 'offline_id' => 'OFF-LIC-' . uniqid(),
        ]);
        $this->currentMeta = $meta;
        if (!$this->faked) {
            $this->faked = true;
            Http::fake(['https://mock-cloud.zbizplus.com/*' => fn ($request) => Http::response([
                'success' => true,
                'sales_results' => array_map(fn ($s) => ['offline_id' => $s['offline_id'], 'status' => 'created'], $request->data()['sales'] ?? []),
                'movements_results' => [],
                'license_meta' => $this->currentMeta,
            ])]);
        }

        $this->artisan('zbiz:sync-push', ['--tenant' => $this->tenant->id])->assertExitCode(0);
    }

    public function test_signed_renewal_is_applied(): void
    {
        [$priv, $pub] = $this->keypair();
        $this->cloudSigns('k1', $priv);
        config(['license.meta_signing.public_keys' => "k1:{$pub}"]);
        $this->tenant->forceFill(['license_expires_at' => now()->addDay()])->save();
        $meta = LicenseMetaSignature::sign($this->meta());
        config(['license.meta_signing.kid' => null, 'license.meta_signing.private_key' => null]); // instalação não tem a privada

        $this->pushWithMeta($meta);

        $this->assertSame(now()->addYear()->toDateString(), $this->tenant->fresh()->license_expires_at->toDateString());
    }

    public function test_unsigned_or_forged_renewal_is_ignored(): void
    {
        [$priv, $pub] = $this->keypair();
        [$attackerPriv] = $this->keypair();
        config(['license.meta_signing.public_keys' => "k1:{$pub}"]);
        $this->tenant->forceFill(['license_expires_at' => now()->addDay()])->save();
        $before = $this->tenant->fresh()->license_expires_at->toDateString();

        $this->pushWithMeta($this->meta());
        $this->assertSame($before, $this->tenant->fresh()->license_expires_at->toDateString(), 'sem assinatura');

        $this->cloudSigns('k1', $attackerPriv); // mesmo kid, chave errada
        $forged = LicenseMetaSignature::sign($this->meta());
        $this->pushWithMeta($forged);
        $this->assertSame($before, $this->tenant->fresh()->license_expires_at->toDateString(), 'assinatura forjada');
    }

    // ------------------------------------------------------------ geração de chaves (preparação)

    public function test_keygen_writes_private_key_0600_and_never_prints_it(): void
    {
        $dir = sys_get_temp_dir() . '/c11-keygen-' . bin2hex(random_bytes(4));
        mkdir($dir, 0700);
        $out = $dir . '/lm.pem';
        try {
            $this->artisan('zbiz:license:meta-keygen', ['--out' => $out, '--kid' => 'lm-test-1'])
                ->expectsOutputToContain('LICENSE_META_PUBLIC_KEYS=lm-test-1:')
                ->doesntExpectOutputToContain('PRIVATE KEY')
                ->assertExitCode(0);
            $this->assertSame('0600', substr(sprintf('%o', fileperms($out)), -4));
            $this->assertStringContainsString('PRIVATE KEY', (string) file_get_contents($out));

            $this->artisan('zbiz:license:meta-keygen', ['--out' => $out])->assertExitCode(1); // não sobrescreve
        } finally {
            @unlink($out);
            @rmdir($dir);
        }
    }

    // ------------------------------------------------------------ activação

    public function test_cloud_activation_without_valid_expiry_is_refused(): void
    {
        config(['services.sync.cloud_verify_url' => 'https://mock-cloud.zbizplus.com/api/sync/verify-license']);
        $base = ['valid' => true, 'tenant' => ['slug' => $this->tenant->slug], 'plan' => ['slug' => 'pro']];

        foreach ([
            'sem expires_at' => ['license' => ['status' => 'active']],
            'expires_at inválido' => ['license' => ['expires_at' => 'nunca']],
            'já expirada' => ['license' => ['expires_at' => now()->subDay()->toIso8601String()]],
        ] as $case => $extra) {
            Http::fake(['https://mock-cloud.zbizplus.com/*' => Http::response($base + $extra)]);
            try {
                app(\App\Services\Billing\LicenseService::class)->verifyToken('ZBIZ-C11N-OEXP-IRYX-0001');
                $this->fail("activação aceite: {$case}");
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('expiração', $e->getMessage(), $case);
            }
            Http::swap(new \Illuminate\Http\Client\Factory());
        }
    }

    public function test_cloud_activation_with_valid_expiry_still_works(): void
    {
        config(['services.sync.cloud_verify_url' => 'https://mock-cloud.zbizplus.com/api/sync/verify-license']);
        $expires = now()->addMonths(6)->startOfSecond();
        Http::fake(['https://mock-cloud.zbizplus.com/*' => Http::response([
            'valid' => true, 'tenant' => ['slug' => $this->tenant->slug], 'plan' => ['slug' => 'pro'],
            'license' => ['expires_at' => $expires->toIso8601String(), 'mode' => 'local_online'],
        ])]);

        $verified = app(\App\Services\Billing\LicenseService::class)->verifyToken('ZBIZ-C11V-ALID-EXPX-0002');

        $this->assertSame($expires->toIso8601String(), $verified['payload']['expires_at']);
    }
}
