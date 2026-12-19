<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Consola do dono vs modo suporte.
 *  - Fora do modo suporte: o super admin mantém acesso global.
 *  - Em modo suporte à Empresa A: nenhuma rota de dono (excepto sair do modo suporte)
 *    nem operação de controlador de tenant expõe dados da Empresa B.
 */
class OwnerConsoleSupportModeTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected User $adminA;
    protected User $adminB;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);

        $plan = Plan::create([
            'name' => 'Plano Consola', 'slug' => 'plano-consola', 'monthly_price' => 1000,
            'features' => ['sales', 'stock_basic', 'salaries'], 'max_users' => 0, 'is_active' => true,
        ]);

        [$this->tenantA, $this->branchA] = $this->makeTenant('Empresa Alfa', 'own-a', $plan);
        [$this->tenantB, $branchB] = $this->makeTenant('Empresa Beta', 'own-b', $plan);

        $this->adminA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'role_id' => $adminRole->id,
            'name' => 'Admin Alfa', 'email' => 'admin.alfa@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $this->adminB = User::create([
            'tenant_id' => $this->tenantB->id, 'branch_id' => $branchB->id, 'role_id' => $adminRole->id,
            'name' => 'Admin Beta', 'email' => 'admin.beta@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $this->owner = User::create([
            'tenant_id' => null, 'role_id' => $superRole->id, 'name' => 'Dono',
            'email' => 'dono.consola@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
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

    private function supportingA(): self
    {
        return $this->actingAs($this->owner)->withSession([
            'is_support_mode' => true,
            'support_owner_id' => $this->owner->id,
            'current_tenant_id' => $this->tenantA->id,
            'current_branch_id' => $this->branchA->id,
        ]);
    }

    // ---- Fora do modo suporte: acesso global mantido ----

    public function test_owner_outside_support_mode_keeps_global_console_access(): void
    {
        $this->actingAs($this->owner)->get(route('owner.tenants.index'))
            ->assertOk()->assertSee('Empresa Alfa')->assertSee('Empresa Beta');
        $this->actingAs($this->owner)->get(route('owner.tenants.show', $this->tenantB))
            ->assertOk()->assertSee('Empresa Beta');
        $this->actingAs($this->owner)->get(route('owner.cms.index'))->assertOk();
    }

    public function test_owner_outside_support_mode_can_run_global_operations(): void
    {
        $this->actingAs($this->owner)->post(route('owner.tenants.suspend', $this->tenantB))->assertRedirect();
        $this->assertNotSame('active', $this->tenantB->fresh()->status);
    }

    public function test_owner_outside_support_mode_can_start_support(): void
    {
        $this->actingAs($this->owner)->post(route('owner.tenants.impersonate', $this->tenantA))
            ->assertRedirect(route('dashboard.index'))
            ->assertSessionHas('current_tenant_id', $this->tenantA->id);
    }

    // ---- Em modo suporte à Empresa A: rotas de dono bloqueadas ----

    public function test_support_mode_blocks_owner_console_reads_of_other_tenants(): void
    {
        $this->supportingA()->get(route('owner.tenants.index'))->assertForbidden();
        $this->supportingA()->get(route('owner.tenants.show', $this->tenantB))->assertForbidden();
        $this->supportingA()->get(route('owner.cms.index'))->assertForbidden();
    }

    public function test_support_mode_blocks_owner_console_writes_on_other_tenants(): void
    {
        $this->supportingA()->post(route('owner.tenants.suspend', $this->tenantB))->assertForbidden();
        $this->supportingA()->put(route('owner.tenants.update', $this->tenantB), ['name' => 'Renomeada'])->assertForbidden();

        $this->assertSame('active', $this->tenantB->fresh()->status);
        $this->assertSame('Empresa Beta', $this->tenantB->fresh()->name);
    }

    public function test_support_mode_cannot_switch_directly_to_another_tenant(): void
    {
        // Mudar de tenant exige sair do modo suporte (operação explícita e registada).
        $this->supportingA()->post(route('owner.tenants.impersonate', $this->tenantB))
            ->assertForbidden()
            ->assertSessionHas('current_tenant_id', $this->tenantA->id);
    }

    public function test_leaving_support_mode_stays_allowed_and_restores_global_access(): void
    {
        $this->supportingA()->post(route('owner.tenants.leave-impersonate'))
            ->assertRedirect(route('owner.tenants.index'))
            ->assertSessionMissing('is_support_mode');

        $this->actingAs($this->owner)->get(route('owner.tenants.show', $this->tenantB))->assertOk();
    }

    // ---- Em modo suporte: operações dos controladores de tenant ----

    public function test_support_mode_user_listing_only_shows_supported_tenant(): void
    {
        $this->supportingA()->get(route('users.index'))
            ->assertOk()
            ->assertSee('admin.alfa@test.local')
            ->assertDontSee('admin.beta@test.local');
    }

    public function test_support_mode_payroll_only_shows_supported_tenant(): void
    {
        $cashierRole = Role::where('name', 'cashier')->first();
        User::create([
            'tenant_id' => $this->tenantB->id, 'role_id' => $cashierRole->id, 'name' => 'Caixa Beta Folha',
            'email' => 'caixa.beta@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        User::create([
            'tenant_id' => $this->tenantA->id, 'role_id' => $cashierRole->id, 'name' => 'Caixa Alfa Folha',
            'email' => 'caixa.alfa@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        $this->supportingA()->get(route('users.payroll'))
            ->assertOk()
            ->assertSee('Caixa Alfa Folha')
            ->assertDontSee('Caixa Beta Folha');
    }

    public function test_support_mode_cannot_edit_or_reset_users_of_other_tenant(): void
    {
        $this->supportingA()->get(route('users.edit', $this->adminB))->assertNotFound();
        $this->supportingA()->postJson(route('users.reset-password', $this->adminB))->assertNotFound();
        $this->supportingA()->post(route('users.toggle-status', $this->adminB))->assertNotFound();

        $this->assertTrue((bool) $this->adminB->fresh()->is_active);
    }

    public function test_owner_outside_support_mode_still_lists_users_of_all_tenants(): void
    {
        $this->actingAs($this->owner)->get(route('users.index'))
            ->assertOk()
            ->assertSee('admin.alfa@test.local')
            ->assertSee('admin.beta@test.local');
    }

    public function test_tenant_admin_cannot_use_owner_console(): void
    {
        $this->actingAs($this->adminA)->get(route('owner.tenants.index'))->assertForbidden();
        $this->actingAs($this->adminA)->post(route('owner.tenants.suspend', $this->tenantB))->assertForbidden();
    }

    public function test_support_mode_flag_does_not_leak_into_the_next_request(): void
    {
        $context = app(\App\Services\TenantContext::class);

        $this->supportingA()->get(route('owner.tenants.index'))->assertForbidden();
        $this->assertTrue($context->isSupportMode());

        // Pedido seguinte de outro utilizador no mesmo processo: sem modo suporte herdado.
        $this->flushSession();
        $this->actingAs($this->adminB)->get(route('users.index'))
            ->assertOk()
            ->assertSee('admin.beta@test.local')
            ->assertDontSee('admin.alfa@test.local');
        $this->assertFalse($context->isSupportMode());
        $this->assertSame($this->tenantB->id, $context->getTenantId());
    }

    public function test_support_mode_layout_offers_leave_action_but_not_owner_console_link(): void
    {
        $this->supportingA()->get(route('users.index'))
            ->assertOk()
            ->assertSee(route('owner.tenants.leave-impersonate'), false)
            ->assertDontSee('Control Center SaaS');
    }
}
