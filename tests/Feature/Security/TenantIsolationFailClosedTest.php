<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\Setting;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Workstream A — o TenantScope falha "fechado" durante pedidos HTTP sem tenant resolvido.
 */
class TenantIsolationFailClosedTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected User $adminA;
    protected User $superAdmin;
    protected Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web']);

        $plan = Plan::create([
            'name' => 'Plano Isolamento', 'slug' => 'plano-isolamento', 'monthly_price' => 1000,
            'features' => ['sales', 'stock_basic'], 'max_users' => 0, 'is_active' => true,
        ]);

        [$this->tenantA, $branchA] = $this->makeTenant('Empresa A', 'iso-a', $plan);
        [$this->tenantB, $branchB] = $this->makeTenant('Empresa B', 'iso-b', $plan);

        Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantA->id, 'name' => 'Produto A', 'type' => 'product']);
        Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'name' => 'Produto B1', 'type' => 'product']);
        Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'name' => 'Produto B2', 'type' => 'product']);

        RestaurantTable::withoutGlobalScopes()->create(['tenant_id' => $this->tenantA->id, 'branch_id' => $branchA->id, 'name' => 'Mesa A']);
        RestaurantTable::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'branch_id' => $branchB->id, 'name' => 'Mesa B']);

        $this->adminA = User::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $branchA->id, 'role_id' => $this->adminRole->id,
            'name' => 'Admin A', 'email' => 'admin.iso.a@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $this->superAdmin = User::create([
            'tenant_id' => null, 'branch_id' => null, 'role_id' => $superRole->id,
            'name' => 'Dono', 'email' => 'dono.iso@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        // Rota de sonda: passa pelo grupo "web" (IdentifyTenant) e conta apenas via scope global.
        Route::middleware('web')->get('/__probe/tenant-scope', fn () => response()->json([
            'products' => Product::count(),
            'tables' => RestaurantTable::pluck('name')->all(),
            'tenant' => app(TenantContext::class)->getTenantId(),
        ]));
        Route::middleware('web')->get('/__probe/explode', function () {
            throw new \RuntimeException('falha simulada');
        });
    }

    private function makeTenant(string $name, string $slug, Plan $plan): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'business_type' => 'restaurant', 'status' => 'active']);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => strtoupper($slug), 'is_main' => true, 'is_active' => true]);
        Subscription::create([
            'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'active',
            'starts_at' => now()->subDay(), 'ends_at' => now()->addYear(),
        ]);

        return [$tenant, $branch];
    }

    private function tenantlessUser(): User
    {
        return User::create([
            'tenant_id' => null, 'branch_id' => null, 'role_id' => $this->adminRole->id,
            'name' => 'Sem Empresa', 'email' => 'sem.empresa@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    public function test_anonymous_http_request_without_tenant_sees_no_tenant_rows(): void
    {
        $this->getJson('/__probe/tenant-scope')
            ->assertOk()
            ->assertJson(['products' => 0, 'tables' => [], 'tenant' => null]);
    }

    public function test_authenticated_user_without_tenant_sees_no_tenant_rows(): void
    {
        $this->actingAs($this->tenantlessUser())
            ->getJson('/__probe/tenant-scope')
            ->assertOk()
            ->assertJson(['products' => 0, 'tables' => []]);
    }

    public function test_authenticated_user_without_tenant_gets_403_on_tenant_routes(): void
    {
        $this->actingAs($this->tenantlessUser())
            ->get(route('dashboard.index'))
            ->assertForbidden();
    }

    public function test_tenant_user_only_sees_own_tenant_rows_including_restaurant_tables(): void
    {
        $this->actingAs($this->adminA)
            ->getJson('/__probe/tenant-scope')
            ->assertOk()
            ->assertJson(['products' => 1, 'tables' => ['Mesa A'], 'tenant' => $this->tenantA->id]);
    }

    public function test_tenant_user_cannot_switch_tenant_through_forged_session_key(): void
    {
        $this->actingAs($this->adminA)
            ->withSession(['current_tenant_id' => $this->tenantB->id])
            ->getJson('/__probe/tenant-scope')
            ->assertJson(['products' => 1, 'tables' => ['Mesa A'], 'tenant' => $this->tenantA->id]);
    }

    public function test_tenantless_user_does_not_inherit_tenant_from_session(): void
    {
        $this->actingAs($this->tenantlessUser())
            ->withSession(['current_tenant_id' => $this->tenantB->id])
            ->getJson('/__probe/tenant-scope')
            ->assertJson(['products' => 0, 'tables' => [], 'tenant' => null]);
    }

    public function test_tenant_user_cannot_select_tenant_by_header(): void
    {
        $this->actingAs($this->adminA)
            ->withHeaders(['X-Tenant-ID' => (string) $this->tenantB->id])
            ->getJson('/__probe/tenant-scope')
            ->assertJson(['products' => 1, 'tenant' => $this->tenantA->id]);
    }

    public function test_super_admin_outside_support_mode_keeps_platform_scope(): void
    {
        $this->actingAs($this->superAdmin)
            ->getJson('/__probe/tenant-scope')
            ->assertOk()
            ->assertJson(['products' => 3, 'tenant' => null]);
    }

    public function test_enforcement_is_limited_to_the_http_request(): void
    {
        $context = app(TenantContext::class);

        $this->getJson('/__probe/tenant-scope')->assertJson(['products' => 0]);

        // Depois do pedido (consola, filas, seeders) o comportamento anterior mantém-se.
        $this->assertFalse($context->isEnforcing());
        $this->assertSame(3, Product::count());
    }

    public function test_explicit_bypass_still_works_inside_enforced_context(): void
    {
        $context = app(TenantContext::class);
        $context->setEnforcing(true);

        try {
            $this->assertSame(0, Product::count());
            $this->assertSame(3, $context->withoutTenant(fn () => Product::count()));
        } finally {
            $context->setEnforcing(false);
        }
    }

    public function test_setting_get_never_returns_another_tenants_value(): void
    {
        Setting::create(['tenant_id' => $this->tenantB->id, 'key' => 'rent_contract_landlord_name', 'value' => 'Senhorio da Empresa B']);

        $context = app(TenantContext::class);
        $context->setTenant($this->tenantA);
        $this->assertSame('padrão', Setting::get('rent_contract_landlord_name', 'padrão'));

        Setting::create(['tenant_id' => null, 'key' => 'rent_contract_landlord_name', 'value' => 'Valor global']);
        $this->assertSame('Valor global', Setting::get('rent_contract_landlord_name'));

        Setting::set('rent_contract_landlord_name', 'Senhorio da Empresa A');
        $this->assertSame('Senhorio da Empresa A', Setting::get('rent_contract_landlord_name'));

        $context->setTenant($this->tenantB);
        $this->assertSame('Senhorio da Empresa B', Setting::get('rent_contract_landlord_name'));
        $this->assertSame(3, Setting::where('key', 'rent_contract_landlord_name')->count());
    }

    // ---- Ciclo de vida do TenantContext (processos persistentes) ----

    public function test_context_from_previous_request_does_not_leak_into_next_guest_request(): void
    {
        // Mesma instância da aplicação e do singleton TenantContext, como num worker persistente.
        $this->actingAs($this->adminA)->getJson('/__probe/tenant-scope')
            ->assertJson(['tenant' => $this->tenantA->id, 'products' => 1]);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->getJson('/__probe/tenant-scope')
            ->assertJson(['tenant' => null, 'products' => 0, 'tables' => []]);
    }

    public function test_context_from_previous_request_does_not_leak_into_tenantless_user_request(): void
    {
        $this->actingAs($this->adminA)->getJson('/__probe/tenant-scope')
            ->assertJson(['tenant' => $this->tenantA->id]);

        $this->actingAs($this->tenantlessUser())->getJson('/__probe/tenant-scope')
            ->assertJson(['tenant' => null, 'products' => 0]);
    }

    public function test_enforcing_is_disabled_even_when_the_request_throws(): void
    {
        $context = app(TenantContext::class);

        $this->actingAs($this->adminA)->get('/__probe/explode')->assertStatus(500);

        $this->assertFalse($context->isEnforcing());
        $this->assertFalse($context->isBypassed());
    }

    public function test_bypass_flag_is_restored_when_callback_throws(): void
    {
        $context = app(TenantContext::class);

        try {
            $context->withoutTenant(function () {
                throw new \RuntimeException('falha dentro do bypass');
            });
        } catch (\RuntimeException) {
        }

        $this->assertFalse($context->isBypassed());
    }

    public function test_demo_login_user_without_tenant_cannot_read_any_tenant_data(): void
    {
        // DemoUserSeeder cria demo@reprosys.com como admin SEM tenant. Antes do fail-closed,
        // o login público /demo-login dava acesso aos dados de todos os tenants.
        User::create([
            'tenant_id' => null, 'branch_id' => null, 'role_id' => $this->adminRole->id,
            'name' => 'Visitante Demonstrativo', 'email' => 'demo@reprosys.com',
            'password' => Hash::make('demo123'), 'is_active' => true,
        ]);

        $this->post('/demo-login')->assertRedirect();
        $this->assertAuthenticated();

        $this->getJson('/__probe/tenant-scope')->assertJson(['products' => 0, 'tables' => [], 'tenant' => null]);
        $this->get(route('dashboard.index'))->assertForbidden();
    }

    public function test_request_ending_in_exception_does_not_leak_context_into_next_request(): void
    {
        $context = app(TenantContext::class);

        $this->actingAs($this->adminA)->get('/__probe/explode')->assertStatus(500);

        // Fim do pedido com excepção: enforcing reposto; o tenant fica até ao próximo pedido,
        // que o repõe a null logo no início.
        $this->assertFalse($context->isEnforcing());

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->getJson('/__probe/tenant-scope')
            ->assertJson(['tenant' => null, 'products' => 0, 'tables' => []]);
        $this->assertFalse($context->isSupportMode());
    }
}
