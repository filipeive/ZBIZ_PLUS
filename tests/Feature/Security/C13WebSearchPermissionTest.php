<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Debt;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C13 SEC-15 (achado durante a correcção de SEC-04): SearchController::userCan() e
 * userCanAny() devolviam sempre true. Qualquer utilizador autenticado via, na pesquisa
 * global e na pesquisa rápida do topo, vendas, encomendas, dívidas, utilizadores e
 * categorias do seu tenant, mesmo sem as permissões de leitura dessas áreas.
 */
class C13WebSearchPermissionTest extends TestCase
{
    use RefreshDatabase, BuildsTwoTenantSales;

    private const TERM = 'Alfa';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();

        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update(['name' => 'Alfa Arroz']);

        $this->actingAs($this->cashierA)
            ->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['customer_name' => 'Alfa Cliente']))
            ->assertSuccessful();
        auth()->logout();

        Debt::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'customer_name' => 'Alfa Devedor',
            'original_amount' => 50, 'remaining_amount' => 50, 'debt_date' => now()->toDateString(), 'status' => 'active',
        ]);
        Order::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'user_id' => $this->managerA->id,
            'customer_name' => 'Alfa Encomenda', 'customer_phone' => '840000000', 'description' => 'x',
            'estimated_amount' => 10, 'advance_payment' => 0, 'priority' => 'medium',
            'status' => 'pending', 'payment_status' => 'pending',
        ]);
        Category::withoutGlobalScopes()->create(['tenant_id' => $this->tenantA->id, 'name' => 'Alfa Categoria']);
        User::where('id', $this->managerA->id)->update(['name' => 'Alfa Gestor']);
    }

    private function userWithoutPermissions(): User
    {
        $role = Role::firstOrCreate(['name' => 'sem_permissoes'], ['guard_name' => 'web']);

        return $this->makeTenantUser($this->tenantA, $this->branchA, $role, 'sem-permissoes@a.test', $this->cashA);
    }

    private function adminA(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);

        return $this->makeTenantUser($this->tenantA, $this->branchA, $role, 'admin-search@a.test', $this->cashA);
    }

    /** @return list<string> */
    private function sectionsFor(User $user): array
    {
        return $this->actingAs($user)->get('/search?q=' . self::TERM)->assertOk()->viewData('results')->keys()->sort()->values()->all();
    }

    public function test_user_without_read_permissions_sees_no_section(): void
    {
        $this->assertSame([], $this->sectionsFor($this->userWithoutPermissions()));
    }

    public function test_user_without_read_permissions_gets_nothing_from_the_quick_search(): void
    {
        $response = $this->actingAs($this->userWithoutPermissions())->getJson('/api/search?q=' . self::TERM)->assertOk();

        $this->assertSame([], $response->json('results'));
    }

    public function test_cashier_does_not_see_users_or_categories(): void
    {
        $sections = $this->sectionsFor($this->cashierA);

        $this->assertNotContains('users', $sections, 'O caixa não tem manage_users.');
        $this->assertNotContains('categories', $sections, 'O caixa não tem manage_categories.');
        $this->assertContains('products', $sections, 'O caixa continua a encontrar produtos (view_products).');
    }

    public function test_admin_still_sees_every_section(): void
    {
        $this->assertSame(
            ['categories', 'debts', 'orders', 'products', 'sales', 'users'],
            $this->sectionsFor($this->adminA())
        );
    }

    public function test_quick_search_still_works_for_a_user_with_permissions(): void
    {
        $results = $this->actingAs($this->managerA)->getJson('/api/search?q=' . self::TERM)->assertOk()->json('results');

        $this->assertArrayHasKey('products', $results);
        $this->assertArrayHasKey('orders', $results);
    }

    public function test_search_never_returns_the_other_tenant(): void
    {
        Product::withoutGlobalScopes()->whereKey($this->productB->id)->update(['name' => 'Alfa Produto B']);

        $products = $this->actingAs($this->adminA())->get('/search?q=' . self::TERM)->viewData('results')->get('products');

        $this->assertNotContains($this->productB->id, collect($products)->pluck('id')->all());
    }

    public function test_inactive_products_and_categories_are_not_listed(): void
    {
        Product::withoutGlobalScopes()->whereKey($this->productA->id)->update(['is_active' => false]);
        Category::withoutGlobalScopes()->where('name', 'Alfa Categoria')->update(['is_active' => false]);

        $sections = $this->sectionsFor($this->adminA());

        $this->assertNotContains('products', $sections);
        $this->assertNotContains('categories', $sections);
    }
}
