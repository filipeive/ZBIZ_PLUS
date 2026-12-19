<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Notification;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Category;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Regression tests for cross-tenant user management and data exposure.
 * Two tenants, each with an admin and a cashier, plus a platform super admin.
 */
class CrossTenantUserAccessTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected User $adminA;
    protected User $cashierA;
    protected User $adminB;
    protected User $superAdmin;
    protected Role $superRole;
    protected Role $adminRole;
    protected Role $cashierRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superRole = Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web']);
        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $this->cashierRole = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'manager'], ['guard_name' => 'web']);

        $plan = Plan::create([
            'name' => 'Plano Teste', 'slug' => 'plano-teste-sec', 'monthly_price' => 1000,
            'features' => ['sales', 'reports', 'reports_advanced', 'stock_basic', 'debts'], 'max_users' => 0,
            'is_active' => true,
        ]);

        [$this->tenantA, $this->branchA] = $this->makeTenant('Empresa A', 'empresa-a', $plan);
        [$this->tenantB, $this->branchB] = $this->makeTenant('Empresa B', 'empresa-b', $plan);

        $this->adminA = $this->makeUser($this->tenantA, $this->branchA, $this->adminRole, 'admin.a@test.local');
        $this->cashierA = $this->makeUser($this->tenantA, $this->branchA, $this->cashierRole, 'caixa.a@test.local');
        $this->adminB = $this->makeUser($this->tenantB, $this->branchB, $this->adminRole, 'admin.b@test.local');
        $this->superAdmin = User::create([
            'tenant_id' => null, 'branch_id' => null, 'role_id' => $this->superRole->id,
            'name' => 'Platform Owner', 'email' => 'owner@test.local',
            'password' => Hash::make('owner-secret'), 'is_active' => true,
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

    private function makeUser(Tenant $tenant, Branch $branch, Role $role, string $email): User
    {
        return User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => 'User '.$email, 'email' => $email,
            'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    public function test_tenant_admin_can_still_edit_own_tenant_user_including_password(): void
    {
        $this->actingAs($this->adminA)->put(route('users.update', $this->cashierA), [
            'name' => 'Caixa Renomeado', 'email' => 'caixa.a@test.local', 'role_id' => $this->cashierRole->id,
            'password' => 'novasenha123', 'password_confirmation' => 'novasenha123', 'is_active' => 1,
        ])->assertRedirect();

        $fresh = $this->cashierA->fresh();
        $this->assertSame('Caixa Renomeado', $fresh->name);
        $this->assertTrue(Hash::check('novasenha123', $fresh->password));
    }

    public function test_tenant_admin_cannot_view_user_of_another_tenant(): void
    {
        $this->actingAs($this->adminA)->get(route('users.show', $this->adminB))->assertNotFound();
        $this->actingAs($this->adminA)->get(route('users.edit', $this->adminB))->assertNotFound();
    }

    public function test_tenant_admin_cannot_update_user_of_another_tenant(): void
    {
        $this->actingAs($this->adminA)->put(route('users.update', $this->adminB), [
            'name' => 'Hijacked', 'email' => 'hijacked@test.local', 'role_id' => $this->adminRole->id,
            'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertNotFound();

        $this->assertSame('admin.b@test.local', $this->adminB->fresh()->email);
    }

    public function test_tenant_admin_cannot_take_over_the_platform_super_admin(): void
    {
        $this->actingAs($this->adminA)->put(route('users.update', $this->superAdmin), [
            'name' => 'Owner', 'email' => 'attacker@test.local', 'role_id' => $this->superRole->id,
            'password' => 'attackerpass', 'password_confirmation' => 'attackerpass',
        ])->assertNotFound();

        $owner = $this->superAdmin->fresh();
        $this->assertSame('owner@test.local', $owner->email);
        $this->assertTrue(Hash::check('owner-secret', $owner->password));
    }

    public function test_tenant_admin_cannot_reset_password_or_toggle_users_of_another_tenant(): void
    {
        $this->actingAs($this->adminA)->post(route('users.reset-password', $this->adminB))->assertNotFound();
        $this->actingAs($this->adminA)->post(route('users.toggle-status', $this->adminB))->assertNotFound();
        $cashierB = $this->makeUser($this->tenantB, $this->branchB, $this->cashierRole, 'caixa.b@test.local');
        $this->actingAs($this->adminA)->delete(route('users.destroy', $cashierB))->assertNotFound();

        $this->assertTrue((bool) $this->adminB->fresh()->is_active);
        $this->assertNotNull($cashierB->fresh());
    }

    public function test_tenant_admin_cannot_create_a_super_admin(): void
    {
        $this->actingAs($this->adminA)->post(route('users.store'), [
            'name' => 'Escalated', 'email' => 'escalated@test.local', 'role_id' => $this->superRole->id,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role_id');

        $this->assertDatabaseMissing('users', ['email' => 'escalated@test.local']);
    }

    public function test_tenant_admin_cannot_promote_own_tenant_user_to_super_admin(): void
    {
        $this->actingAs($this->adminA)->put(route('users.update', $this->cashierA), [
            'name' => 'Caixa', 'email' => 'caixa.a@test.local', 'role_id' => $this->superRole->id,
        ])->assertSessionHasErrors('role_id');

        $this->assertFalse($this->cashierA->fresh()->isSuperAdmin());
    }

    public function test_tenant_admin_cannot_move_a_user_into_another_tenant(): void
    {
        $this->actingAs($this->adminA)->put(route('users.update', $this->cashierA), [
            'name' => 'Caixa', 'email' => 'caixa.a@test.local', 'role_id' => $this->cashierRole->id,
            'tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id,
        ]);

        $fresh = $this->cashierA->fresh();
        $this->assertSame($this->tenantA->id, (int) $fresh->tenant_id);
        $this->assertSame($this->branchA->id, (int) $fresh->branch_id);
    }

    public function test_admin_cannot_promote_self_to_super_admin_via_profile(): void
    {
        $this->actingAs($this->adminA)->patch(route('profile.update'), [
            'name' => 'Admin A', 'email' => 'admin.a@test.local', 'role_id' => $this->superRole->id,
        ]);

        $this->assertFalse($this->adminA->fresh()->isSuperAdmin());
    }

    public function test_employee_search_only_returns_users_of_current_tenant(): void
    {
        $response = $this->actingAs($this->cashierA)->getJson(route('debts.search-employees', ['q' => 'User']));

        $emails = collect($response->json())->pluck('email');
        $this->assertNotContains('admin.b@test.local', $emails);
    }

    public function test_low_stock_notification_is_not_sent_to_other_tenants(): void
    {
        app(TenantContext::class)->setTenant($this->tenantA)->setBranch($this->branchA);
        $category = Category::create(['name' => 'Geral', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Produto Secreto A', 'type' => 'product',
            'purchase_price' => 10, 'selling_price' => 20, 'stock_quantity' => 10,
            'min_stock_level' => 5, 'is_active' => true,
        ]);

        // ProductObserver is not registered in AppServiceProvider today; exercise it directly so the
        // recipient query stays tenant-scoped if it is ever wired up.
        $product->stock_quantity = 2;
        app(\App\Observers\ProductObserver::class)->updated($product);

        $this->assertSame(0, Notification::where('user_id', $this->adminB->id)->count());
        $this->assertGreaterThan(0, Notification::where('user_id', $this->adminA->id)->count());
    }
}
