<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Route model binding limitado ao tenant activo (web e API), incluindo o super admin
 * em modo suporte. O binding corre depois da resolução do tenant e um guarda genérico
 * rejeita qualquer modelo vinculado com tenant_id de outro tenant.
 */
class TenantRouteBindingTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected Product $productA;
    protected Product $productB;
    protected User $adminA;
    protected User $adminB;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $superRole = Role::firstOrCreate(['name' => 'super_admin'], ['guard_name' => 'web']);

        $plan = Plan::create([
            'name' => 'Plano Binding', 'slug' => 'plano-binding', 'monthly_price' => 1000,
            'features' => ['sales', 'stock_basic', 'reports'], 'max_users' => 0, 'is_active' => true,
        ]);

        [$this->tenantA, $this->branchA] = $this->makeTenant('Empresa A', 'bind-a', $plan);
        [$this->tenantB, $this->branchB] = $this->makeTenant('Empresa B', 'bind-b', $plan);

        $this->productA = Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantA->id, 'name' => 'Produto Alfa', 'type' => 'product']);
        $this->productB = Product::withoutGlobalScopes()->create(['tenant_id' => $this->tenantB->id, 'name' => 'Produto Beta', 'type' => 'product']);

        $this->adminA = $this->makeUser($this->tenantA, $this->branchA, $adminRole, 'admin.bind.a@test.local');
        $this->adminB = $this->makeUser($this->tenantB, $this->branchB, $adminRole, 'admin.bind.b@test.local');
        $this->owner = User::create([
            'tenant_id' => null, 'role_id' => $superRole->id, 'name' => 'Dono',
            'email' => 'dono.bind@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        // Rotas-sonda de API sem qualquer verificação no controlador: provam que a
        // protecção vem do mecanismo genérico (ordem de middleware + guarda de bindings).
        Route::middleware(['api', 'auth:sanctum'])->group(function () {
            Route::get('/api/__probe/products/{product}', fn (Product $product) => ['name' => $product->name]);
            Route::get('/api/__probe/users/{user}', fn (User $user) => ['email' => $user->email]);
        });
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
            'name' => 'User '.$email, 'email' => $email, 'password' => Hash::make('password'), 'is_active' => true,
        ]);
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

    // ---- Super admin em modo suporte (web) ----

    public function test_support_mode_allows_resources_of_the_supported_tenant(): void
    {
        $this->supportingA()->get(route('products.show', $this->productA))
            ->assertOk()
            ->assertSee('Produto Alfa');
    }

    public function test_support_mode_denies_scoped_model_of_another_tenant(): void
    {
        $this->supportingA()->get(route('products.show', $this->productB))
            ->assertNotFound();
    }

    public function test_support_mode_denies_unscoped_model_of_another_tenant(): void
    {
        // User não tem BelongsToTenant e o controller deixa passar o super admin:
        // a protecção tem de vir do guarda genérico de bindings.
        $this->supportingA()->get(route('users.show', $this->adminB))
            ->assertNotFound();

        $this->supportingA()->get(route('users.show', $this->adminA))
            ->assertOk();
    }

    // ---- API ----

    public function test_api_super_admin_bound_to_tenant_by_header_cannot_bind_other_tenant_resources(): void
    {
        Sanctum::actingAs($this->owner);
        $headers = ['X-Tenant-ID' => (string) $this->tenantA->id];

        $this->withHeaders($headers)->getJson('/api/__probe/products/'.$this->productA->id)
            ->assertOk()->assertJsonPath('name', 'Produto Alfa');
        $this->withHeaders($headers)->getJson('/api/__probe/products/'.$this->productB->id)
            ->assertNotFound();

        // Modelo sem BelongsToTenant: bloqueado pelo guarda genérico.
        $this->withHeaders($headers)->getJson('/api/__probe/users/'.$this->adminA->id)->assertOk();
        $this->withHeaders($headers)->getJson('/api/__probe/users/'.$this->adminB->id)->assertNotFound();

        // Controladores reais da API v1: o recurso de outro tenant nunca é devolvido.
        $this->withHeaders($headers)->getJson(route('api.v1.products.show', $this->productB))
            ->assertNotFound();
    }

    public function test_api_tenant_user_cannot_bind_other_tenant_resources(): void
    {
        Sanctum::actingAs($this->adminA);

        $this->getJson(route('api.v1.products.show', $this->productA))->assertOk();
        $this->getJson(route('api.v1.products.show', $this->productB))->assertNotFound();
        $this->getJson('/api/__probe/users/'.$this->adminB->id)->assertNotFound();
    }

    // ---- Consola do dono fora do modo suporte ----

    public function test_owner_console_outside_support_mode_still_reaches_every_tenant(): void
    {
        $this->actingAs($this->owner)->get(route('owner.tenants.index'))
            ->assertOk()
            ->assertSee('Empresa A')
            ->assertSee('Empresa B');

        $this->actingAs($this->owner)->get(route('owner.tenants.show', $this->tenantB))
            ->assertOk()
            ->assertSee('Empresa B');
    }

    // ---- Manipulação de sessão ----

    public function test_tenant_admin_forging_support_session_cannot_bind_other_tenant_resources(): void
    {
        $forged = [
            'is_support_mode' => true,
            'support_owner_id' => $this->adminA->id,
            'current_tenant_id' => $this->tenantB->id,
            'current_branch_id' => $this->branchB->id,
        ];

        $this->actingAs($this->adminA)->withSession($forged)
            ->get(route('products.show', $this->productB))
            ->assertNotFound();

        $this->actingAs($this->adminA)->withSession($forged)
            ->get(route('users.show', $this->adminB))
            ->assertNotFound();

        $this->actingAs($this->adminA)->withSession($forged)
            ->get(route('products.show', $this->productA))
            ->assertOk();
    }

    public function test_support_session_claimed_for_another_owner_does_not_grant_tenant_b(): void
    {
        $otherOwner = User::create([
            'tenant_id' => null, 'role_id' => $this->owner->role_id, 'name' => 'Outro Dono',
            'email' => 'outro.bind@test.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        // Sessão de suporte de outro dono, apontada para B: descartada, sem tenant B no contexto.
        $this->actingAs($this->owner)->withSession([
            'is_support_mode' => true,
            'support_owner_id' => $otherOwner->id,
            'current_tenant_id' => $this->tenantB->id,
        ])->get(route('dashboard.index'))
            ->assertRedirect(route('owner.tenants.index'))
            ->assertSessionMissing('is_support_mode')
            ->assertSessionMissing('current_tenant_id');
    }
}
