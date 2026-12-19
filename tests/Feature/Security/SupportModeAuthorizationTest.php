<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Workstream B — o modo suporte só é aceite para o super admin que o iniciou.
 */
class SupportModeAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchB;
    protected User $adminA;
    protected User $owner;
    protected User $otherOwner;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web']);

        $plan = Plan::create([
            'name' => 'Plano Suporte', 'slug' => 'plano-suporte-sec', 'monthly_price' => 1000,
            'features' => ['sales', 'stock_basic'], 'max_users' => 0, 'is_active' => true,
        ]);

        [$this->tenantA, $branchA] = $this->makeTenant('Empresa A', 'sup-a', $plan);
        [$this->tenantB, $this->branchB] = $this->makeTenant('Empresa B', 'sup-b', $plan);

        Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantA->id, 'name' => 'Produto A', 'type' => 'product']);
        Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'name' => 'Produto B', 'type' => 'product']);

        $this->adminA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $branchA->id, 'role_id' => $adminRole->id,
            'name' => 'Admin A', 'email' => 'admin.sup.a@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $this->owner = User::create([
            'tenant_id' => null, 'role_id' => $superRole->id,
            'name' => 'Dono', 'email' => 'dono.sup@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $this->otherOwner = User::create([
            'tenant_id' => null, 'role_id' => $superRole->id,
            'name' => 'Outro Dono', 'email' => 'outro.dono.sup@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        Route::middleware('web')->get('/__probe/support-tenant', fn () => response()->json([
            'tenant' => app(TenantContext::class)->getTenantId(),
            'products' => Product::pluck('name')->all(),
        ]));
    }

    private function makeTenant(string $name, string $slug, Plan $plan): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'business_type' => 'retail', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => strtoupper($slug), 'is_main' => true, 'is_active' => true]);
        Subscription::create([
            'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'active',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
        ]);

        return [$tenant, $branch];
    }

    private function supportSession(int $tenantId, int $ownerId): array
    {
        return [
            'is_support_mode' => true,
            'support_owner_id' => $ownerId,
            'current_tenant_id' => $tenantId,
            'current_branch_id' => $this->branchB->id,
        ];
    }

    public function test_super_admin_in_valid_support_mode_resolves_the_selected_tenant(): void
    {
        $this->actingAs($this->owner)
            ->withSession($this->supportSession($this->tenantB->id, $this->owner->id))
            ->getJson('/__probe/support-tenant')
            ->assertOk()
            ->assertJson(['tenant' => $this->tenantB->id, 'products' => ['Produto B']])
            ->assertSessionHas('is_support_mode', true);
    }

    public function test_tenant_admin_with_forged_support_session_stays_in_own_tenant(): void
    {
        $this->actingAs($this->adminA)
            ->withSession($this->supportSession($this->tenantB->id, $this->adminA->id))
            ->getJson('/__probe/support-tenant')
            ->assertOk()
            ->assertJson(['tenant' => $this->tenantA->id, 'products' => ['Produto A']])
            ->assertSessionMissing('is_support_mode')
            ->assertSessionMissing('support_owner_id');
    }

    public function test_tenant_admin_with_forged_support_session_cannot_reach_other_tenant_pages(): void
    {
        $this->actingAs($this->adminA)
            ->withSession($this->supportSession($this->tenantB->id, $this->adminA->id))
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSessionMissing('is_support_mode');

        $this->assertSame($this->tenantA->id, app(TenantContext::class)->getTenantId());
    }

    public function test_support_session_started_by_another_super_admin_is_discarded(): void
    {
        $this->actingAs($this->owner)
            ->withSession($this->supportSession($this->tenantB->id, $this->otherOwner->id))
            ->getJson('/__probe/support-tenant')
            ->assertJson(['tenant' => null])
            ->assertSessionMissing('is_support_mode')
            ->assertSessionMissing('current_tenant_id');
    }

    public function test_support_session_without_user_is_discarded(): void
    {
        $this->withSession($this->supportSession($this->tenantB->id, $this->owner->id))
            ->getJson('/__probe/support-tenant')
            ->assertJson(['tenant' => null, 'products' => []])
            ->assertSessionMissing('is_support_mode');
    }

    public function test_support_session_for_missing_tenant_is_discarded(): void
    {
        $this->actingAs($this->owner)
            ->withSession($this->supportSession(999999, $this->owner->id))
            ->getJson('/__probe/support-tenant')
            ->assertJson(['tenant' => null])
            ->assertSessionMissing('is_support_mode');
    }

    public function test_non_super_admin_cannot_start_support_mode(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('owner.tenants.impersonate', $this->tenantB))
            ->assertForbidden();
    }

    public function test_starting_and_leaving_support_mode_is_logged_without_secrets(): void
    {
        Log::spy();

        $this->actingAs($this->owner)->post(route('owner.tenants.impersonate', $this->tenantB))
            ->assertRedirect(route('dashboard.index'));
        $this->actingAs($this->owner)->post(route('owner.tenants.leave-impersonate'))
            ->assertRedirect(route('owner.tenants.index'));

        Log::shouldHaveReceived('info')->withArgs(fn ($message, $context) => $message === 'Modo suporte iniciado.'
            && $context['support_owner_id'] === $this->owner->id
            && $context['tenant_id'] === $this->tenantB->id)->once();
        Log::shouldHaveReceived('info')->withArgs(fn ($message, $context) => $message === 'Modo suporte terminado.'
            && $context['tenant_id'] === $this->tenantB->id)->once();
    }
}
