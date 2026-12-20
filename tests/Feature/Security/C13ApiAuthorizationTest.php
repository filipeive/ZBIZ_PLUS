<?php

namespace Tests\Feature\Security;

use App\Models\Debt;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C13 SEC-04: 24 rotas autenticadas da API v1 não tinham permissões nem módulo do plano.
 * Na auditoria, um operador de caixa sem view_expenses era recusado em /expenses (web) mas
 * obtinha todas as despesas em GET /api/v1/expenses?per_page=100000.
 */
class C13ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase, BuildsTwoTenantSales;

    /** Rotas autenticadas que, de propósito, não exigem permissão: só operam sobre o próprio utilizador. */
    private const SELF_SERVICE_ROUTES = [
        'api/v1/auth/user', 'api/v1/auth/logout', 'api/v1/auth/tokens', 'api/v1/auth/tokens/{tokenId}',
        'api/v1/auth/update-profile', 'api/v1/auth/change-password',
        'api/v1/notifications', 'api/v1/notifications/{notification}/read',
        'api/v1/notifications/mark-all-read', 'api/v1/notifications/clear-all',
        // Filtra cada secção pela permissão correspondente dentro do controlador.
        'api/v1/search/global/{term}',
    ];

    private Expense $expenseA;
    private Expense $expenseB;
    private Debt $debtA;
    private Debt $debtB;
    private Order $orderA;
    private Order $orderB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();

        [$this->expenseA, $this->expenseB] = [$this->makeExpense('A'), $this->makeExpense('B')];
        [$this->debtA, $this->debtB] = [$this->makeDebt('A'), $this->makeDebt('B')];
        [$this->orderA, $this->orderB] = [$this->makeOrder('A'), $this->makeOrder('B')];
    }

    // ---- Fixtures ---------------------------------------------------------------------------

    private function side(string $s): array
    {
        return $s === 'A'
            ? [$this->tenantA, $this->branchA, $this->managerA, $this->cashA]
            : [$this->tenantB, $this->branchB, $this->managerB, $this->cashB];
    }

    private function makeExpense(string $s): Expense
    {
        [$tenant, $branch, $user, $account] = $this->side($s);
        $category = ExpenseCategory::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'name' => "Renda {$s}", 'is_operational' => true, 'is_active' => true,
        ]);

        return Expense::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
            'expense_category_id' => $category->id, 'financial_account_id' => $account->id,
            'payment_method' => 'cash', 'description' => "Salário confidencial {$s}",
            'amount' => 9000.00, 'expense_date' => now()->toDateString(),
        ]);
    }

    private function makeDebt(string $s): Debt
    {
        [$tenant, $branch] = $this->side($s);

        return Debt::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'customer_name' => "Cliente {$s}",
            'original_amount' => 500.00, 'remaining_amount' => 500.00,
            'debt_date' => now()->toDateString(), 'status' => 'active',
        ]);
    }

    private function makeOrder(string $s): Order
    {
        [$tenant, $branch, $user] = $this->side($s);

        return Order::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
            'customer_name' => "Cliente {$s}", 'customer_phone' => '840000000', 'description' => "Encomenda {$s}",
            'estimated_amount' => 100.00, 'advance_payment' => 0, 'priority' => 'medium',
            'status' => 'pending', 'payment_status' => 'pending',
        ]);
    }

    private function userWithoutPermissions(): User
    {
        $role = Role::firstOrCreate(['name' => 'sem_permissoes'], ['guard_name' => 'web']);

        return $this->makeTenantUser($this->tenantA, $this->branchA, $role, 'sem-permissoes@a.test', $this->cashA);
    }

    private function api(User $user, string $method, string $uri, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('c13')->plainTextToken;

        return $this->withToken($token)->json($method, $uri, $data);
    }

    // ---- Cenário da auditoria ---------------------------------------------------------------

    public function test_c13_scenario_cashier_without_view_expenses_cannot_list_expenses_through_the_api(): void
    {
        $this->actingAs($this->cashierA)->get('/expenses')->assertRedirect();
        auth()->logout();

        $this->api($this->cashierA, 'GET', '/api/v1/expenses?per_page=100000')->assertForbidden();
        $this->api($this->cashierA, 'GET', "/api/v1/expenses/{$this->expenseA->id}")->assertForbidden();
    }

    public function test_manager_with_view_expenses_still_lists_own_tenant_expenses(): void
    {
        $response = $this->api($this->managerA, 'GET', '/api/v1/expenses')->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($this->expenseA->id, $ids);
        $this->assertNotContains($this->expenseB->id, $ids);
    }

    // ---- Permissões por rota ----------------------------------------------------------------

    /** @return array<string, array{string, string}> */
    public static function protectedReadRoutes(): array
    {
        return [
            'dashboard/metrics'   => ['/api/v1/dashboard/metrics', 'view_dashboard'],
            'dashboard/counters'  => ['/api/v1/dashboard/counters', 'view_dashboard'],
            'dashboard/charts'    => ['/api/v1/dashboard/charts', 'view_dashboard'],
            'debts'               => ['/api/v1/debts', 'view_debts'],
            'debts/{debt}'        => ['/api/v1/debts/{debtA}', 'view_debts'],
            'debts/overdue/list'  => ['/api/v1/debts/overdue/list', 'view_debts'],
            'expenses'            => ['/api/v1/expenses', 'view_expenses'],
            'expenses/{expense}'  => ['/api/v1/expenses/{expenseA}', 'view_expenses'],
            'orders'              => ['/api/v1/orders', 'view_orders'],
            'orders/{order}'      => ['/api/v1/orders/{orderA}', 'view_orders'],
            'search/products'     => ['/api/v1/search/products/Arroz', 'view_products'],
            'search/customers'    => ['/api/v1/search/customers/Cliente', 'view_debts|create_debts'],
            'search/employees'    => ['/api/v1/search/employees/Manager', 'view_debts|create_debts'],
        ];
    }

    private function fill(string $uri): string
    {
        return strtr($uri, [
            '{debtA}' => $this->debtA->id, '{expenseA}' => $this->expenseA->id, '{orderA}' => $this->orderA->id,
        ]);
    }

    /** @dataProvider protectedReadRoutes */
    public function test_user_without_the_permission_is_refused(string $uri, string $permission): void
    {
        $response = $this->api($this->userWithoutPermissions(), 'GET', $this->fill($uri));

        $response->assertForbidden();
        $this->assertSame($permission, $response->json('required_permission'));
    }

    /** @dataProvider protectedReadRoutes */
    public function test_manager_with_the_permission_is_allowed(string $uri): void
    {
        $this->api($this->managerA, 'GET', $this->fill($uri))->assertOk();
    }

    public function test_denial_is_json_even_without_an_accept_header(): void
    {
        $this->app['auth']->forgetGuards();
        $token = $this->cashierA->createToken('c13')->plainTextToken;

        $this->withToken($token)->get('/api/v1/expenses')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    // ---- Módulo do plano --------------------------------------------------------------------

    public function test_debts_api_requires_the_debts_module_like_the_web(): void
    {
        app(SubscriptionService::class)->subscribe($this->tenantA, Plan::where('slug', 'starter')->firstOrFail(), 'mpesa', 'C13STARTER');
        Cache::flush();

        foreach (['/api/v1/debts', "/api/v1/debts/{$this->debtA->id}", '/api/v1/debts/overdue/list',
                  '/api/v1/search/customers/Cliente', '/api/v1/search/employees/Manager'] as $uri) {
            $this->api($this->managerA, 'GET', $uri)
                ->assertForbidden()
                ->assertJsonPath('error', 'feature_not_in_plan');
        }

        $this->api($this->managerA, 'POST', '/api/v1/debts', [])
            ->assertForbidden()
            ->assertJsonPath('error', 'feature_not_in_plan');

        $this->api($this->managerA, 'GET', '/api/v1/orders')->assertOk();
    }

    public function test_debts_api_works_on_a_plan_with_the_module(): void
    {
        $this->api($this->managerA, 'GET', '/api/v1/debts')->assertOk();
        $this->api($this->managerA, 'GET', '/api/v1/search/customers/Cliente')->assertOk();
    }

    // ---- Isolamento entre tenants -----------------------------------------------------------

    public function test_records_of_another_tenant_are_not_visible(): void
    {
        $this->api($this->managerA, 'GET', "/api/v1/expenses/{$this->expenseB->id}")->assertNotFound();
        $this->api($this->managerA, 'GET', "/api/v1/debts/{$this->debtB->id}")->assertNotFound();
        $this->api($this->managerA, 'GET', "/api/v1/orders/{$this->orderB->id}")->assertNotFound();

        foreach (['/api/v1/debts' => $this->debtB->id, '/api/v1/orders' => $this->orderB->id] as $uri => $foreignId) {
            $ids = collect($this->api($this->managerA, 'GET', $uri)->assertOk()->json('data'))->pluck('id');
            $this->assertNotContains($foreignId, $ids, "{$uri} devolveu um registo do tenant B.");
        }
    }

    public function test_notification_of_another_user_cannot_be_marked_as_read(): void
    {
        $foreign = Notification::create([
            'user_id' => $this->managerB->id, 'title' => 'Privada', 'message' => 'B', 'type' => 'info',
        ]);

        $this->api($this->managerA, 'PATCH', "/api/v1/notifications/{$foreign->id}/read")->assertNotFound();
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_own_notification_is_marked_as_read(): void
    {
        $own = Notification::create([
            'user_id' => $this->managerA->id, 'title' => 'Minha', 'message' => 'A', 'type' => 'info',
        ]);

        $this->api($this->managerA, 'PATCH', "/api/v1/notifications/{$own->id}/read")->assertOk();
        $this->assertNotNull($own->fresh()->read_at);
        $this->assertTrue((bool) $own->fresh()->read);
    }

    // ---- Pesquisa global e paginação --------------------------------------------------------

    public function test_global_search_only_returns_sections_the_user_may_read(): void
    {
        $restricted = $this->api($this->userWithoutPermissions(), 'GET', '/api/v1/search/global/Cliente')->assertOk();
        $this->assertSame(0, $restricted->json('total'));

        $manager = $this->api($this->managerA, 'GET', '/api/v1/search/global/' . rawurlencode($this->productA->name))->assertOk();
        $this->assertNotEmpty($manager->json('results.products'));
    }

    public function test_per_page_is_capped_at_one_hundred(): void
    {
        foreach (['/api/v1/expenses', '/api/v1/debts', '/api/v1/orders', '/api/v1/sales', '/api/v1/products', '/api/v1/stock-movements'] as $uri) {
            $this->api($this->managerA, 'GET', "{$uri}?per_page=100000")
                ->assertOk()
                ->assertJsonPath('per_page', 100);
        }
    }

    // ---- Guarda de paridade -----------------------------------------------------------------

    public function test_every_authenticated_api_route_requires_a_permission_unless_explicitly_self_service(): void
    {
        $unguarded = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => Str::startsWith($route->uri(), 'api/v1/'))
            ->filter(fn ($route) => in_array('auth:sanctum', $route->gatherMiddleware(), true))
            ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($m) => Str::startsWith($m, ['permission:', 'permissions:'])))
            ->map(fn ($route) => $route->uri())
            ->reject(fn ($uri) => in_array($uri, self::SELF_SERVICE_ROUTES, true))
            ->unique()->values()->all();

        $this->assertSame([], $unguarded, 'Rota da API autenticada sem permissão; acrescentar permission: ou justificá-la em SELF_SERVICE_ROUTES.');
    }
}
