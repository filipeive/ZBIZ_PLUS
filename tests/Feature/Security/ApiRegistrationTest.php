<?php

namespace Tests\Feature\Security;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsSecurityTenants;
use Tests\TestCase;

/** C9.5 — registo público da API desactivado; provisionamento interno mantém-se. */
#[Group('c9-security')]
class ApiRegistrationTest extends TestCase
{
    use RefreshDatabase, BuildsSecurityTenants;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildSecurityTenants();
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Intruso', 'email' => 'intruso@c9.invalid',
            'password' => 'password-c9-x', 'password_confirmation' => 'password-c9-x',
            'tenant_id' => $this->tenantB->id,
        ];
    }

    private function assertRefused($response): void
    {
        $response->assertForbidden()->assertJsonMissingPath('token')->assertJsonMissingPath('user');
    }

    public function test_anonymous_registration_is_refused_and_creates_nothing(): void
    {
        $before = User::count();

        $this->assertRefused($this->postJson('/api/v1/auth/register', $this->payload()));
        $this->assertRefused($this->postJson('/api/v1/auth/register', $this->payload(['tenant_id' => null])));

        $this->assertSame($before, User::count());
        $this->assertDatabaseMissing('users', ['email' => 'intruso@c9.invalid']);
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('personal_access_tokens')->count());
    }

    public function test_cannot_create_an_admin_in_an_arbitrary_tenant(): void
    {
        $adminRole = Role::where('name', 'admin')->first();

        $this->assertRefused($this->postJson('/api/v1/auth/register', $this->payload([
            'role_id' => $adminRole->id, 'is_active' => true, 'tenant_id' => $this->tenantA->id,
        ])));

        $this->assertSame(1, User::where('tenant_id', $this->tenantA->id)->where('role_id', $adminRole->id)->count());
    }

    public function test_authenticated_users_cannot_use_it_to_cross_tenants(): void
    {
        $token = $this->adminA->createToken('c9')->plainTextToken;

        $this->assertRefused($this->withToken($token)->postJson('/api/v1/auth/register', $this->payload()));
        $this->assertDatabaseMissing('users', ['email' => 'intruso@c9.invalid']);
    }

    public function test_invitation_style_payloads_are_not_a_bypass(): void
    {
        // Não existe mecanismo de convites: qualquer "convite" (válido ou inventado) é recusado igualmente.
        foreach (['', 'c9-invented-invitation', str_repeat('a', 64)] as $invitation) {
            $this->assertRefused($this->postJson('/api/v1/auth/register', $this->payload(['invitation_token' => $invitation])));
        }
        $this->assertDatabaseMissing('users', ['email' => 'intruso@c9.invalid']);
    }

    public function test_response_does_not_allow_user_or_tenant_enumeration(): void
    {
        $existing = $this->postJson('/api/v1/auth/register', $this->payload(['email' => $this->adminA->email, 'tenant_id' => $this->tenantA->id]));
        $missing = $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'ninguem@c9.invalid', 'tenant_id' => 999999]));
        $invalid = $this->postJson('/api/v1/auth/register', ['email' => 'not-an-email']);

        $this->assertSame($existing->status(), $missing->status());
        $this->assertSame($existing->json(), $missing->json());
        $this->assertSame($existing->json(), $invalid->json());
    }

    public function test_attempts_are_logged_without_secrets(): void
    {
        Log::spy();

        $this->postJson('/api/v1/auth/register', $this->payload());

        Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) {
            $json = json_encode($context);

            return str_contains($message, 'registo público')
                && $context['tenant_requested'] === true
                && !str_contains($json, 'password-c9-x')
                && !str_contains($json, 'intruso@c9.invalid');
        })->once();
    }

    public function test_registration_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/register', $this->payload())->assertForbidden();
        }
        $this->postJson('/api/v1/auth/register', $this->payload())->assertStatus(429);
    }

    public function test_api_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $this->adminA->email, 'password' => 'wrong-c9'])->assertStatus(422);
        }
        $this->postJson('/api/v1/auth/login', ['email' => $this->adminA->email, 'password' => 'wrong-c9'])->assertStatus(429);
    }

    public function test_internal_provisioning_by_tenant_admin_still_works_and_stays_in_tenant(): void
    {
        $role = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);

        $this->actAsTenantUser($this->adminA)->post('/users', [
            'name' => 'Novo Caixa', 'email' => 'novo.caixa@c9.invalid', 'role_id' => $role->id,
            'password' => 'password-c9-new', 'password_confirmation' => 'password-c9-new',
            'tenant_id' => $this->tenantB->id,
        ])->assertRedirect();

        $this->assertSame($this->tenantA->id, (int) User::where('email', 'novo.caixa@c9.invalid')->value('tenant_id'));
    }

    public function test_existing_api_login_still_issues_tokens_for_valid_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => $this->adminA->email, 'password' => 'password-c9'])
            ->assertOk()->assertJsonStructure(['token', 'user' => ['tenant_id']]);
    }
}
