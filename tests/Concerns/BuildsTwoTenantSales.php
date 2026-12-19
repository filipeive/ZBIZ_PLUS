<?php

namespace Tests\Concerns;

use App\Models\Branch;
use App\Models\CashShift;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Cache;

/**
 * Cenário com dois tenants independentes (A e B), cada um com filial, caixa, carteira móvel,
 * gerente, caixa (operador) e produto. Usado pelos testes de integridade comercial e
 * financeira (Workstream C).
 */
trait BuildsTwoTenantSales
{
    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected User $cashierA;
    protected User $managerA;
    protected User $cashierB;
    protected User $managerB;
    protected Product $productA;   // 100.00 MT
    protected Product $productB;   // 100.00 MT
    protected FinancialAccount $cashA;
    protected FinancialAccount $walletA;
    protected FinancialAccount $cashB;
    protected FinancialAccount $walletB;

    protected function setUpTwoTenants(): void
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $cashierRole = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'manager'], ['guard_name' => 'web']);

        // O tenant B é criado primeiro: as suas contas têm os IDs mais baixos. O código antigo
        // escolhia "a primeira conta com o slug", isto é, a do tenant errado.
        [$this->tenantB, $this->branchB, $this->cashB, $this->walletB] = $this->makeTenantWithAccounts('Empresa B', 'fin-b', $plan);
        [$this->tenantA, $this->branchA, $this->cashA, $this->walletA] = $this->makeTenantWithAccounts('Empresa A', 'fin-a', $plan);

        $this->cashierA = $this->makeTenantUser($this->tenantA, $this->branchA, $cashierRole, 'caixa.a@fin.test', $this->cashA);
        $this->managerA = $this->makeTenantUser($this->tenantA, $this->branchA, $managerRole, 'gerente.a@fin.test', $this->cashA);
        $this->cashierB = $this->makeTenantUser($this->tenantB, $this->branchB, $cashierRole, 'caixa.b@fin.test', $this->cashB);
        $this->managerB = $this->makeTenantUser($this->tenantB, $this->branchB, $managerRole, 'gerente.b@fin.test', $this->cashB);

        $this->productA = $this->makeStockedProduct($this->tenantA, $this->branchA, 'Arroz A', '100.00');
        $this->productB = $this->makeStockedProduct($this->tenantB, $this->branchB, 'Arroz B', '100.00');

        Cache::flush();
        $this->useTenant($this->tenantA, $this->branchA);
    }

    protected function makeTenantWithAccounts(string $name, string $slug, Plan $plan): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'business_type' => 'retail', 'status' => 'active']);
        app(SubscriptionService::class)->startTrial($tenant, $plan);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede ' . $name, 'code' => strtoupper($slug), 'is_main' => true, 'is_active' => true]);

        $cash = $this->makeAccount($tenant, $branch, 'Caixa ' . $name, 'caixa-principal', 'cash');
        $wallet = $this->makeAccount($tenant, $branch, 'Carteira ' . $name, 'carteira-movel', 'mobile_money');

        return [$tenant, $branch, $cash, $wallet];
    }

    protected function makeAccount(Tenant $tenant, ?Branch $branch, string $name, string $slug, string $type = 'cash'): FinancialAccount
    {
        return FinancialAccount::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch?->id, 'name' => $name,
            'slug' => $slug, 'type' => $type, 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true,
        ]);
    }

    protected function makeTenantUser(Tenant $tenant, Branch $branch, Role $role, string $email, FinancialAccount $account): User
    {
        $user = User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => ucfirst($role->name) . ' ' . $tenant->name, 'email' => $email,
            'password' => bcrypt('password'), 'is_active' => true,
        ]);

        CashShift::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
            'financial_account_id' => $account->id, 'opened_at' => now(), 'opening_balance' => 0, 'status' => 'open',
        ]);

        return $user;
    }

    protected function makeStockedProduct(Tenant $tenant, Branch $branch, string $name, string $price): Product
    {
        $product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'name' => $name, 'type' => 'product',
            'purchase_price' => 10.00, 'selling_price' => $price, 'stock_quantity' => 50, 'is_active' => true,
        ]);

        ProductBranch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'product_id' => $product->id, 'branch_id' => $branch->id,
            'stock_quantity' => 50, 'min_stock_level' => 1,
        ]);

        return $product;
    }

    protected function useTenant(?Tenant $tenant, ?Branch $branch = null): void
    {
        app(TenantContext::class)->setTenant($tenant)->setBranch($branch);
    }

    protected function posSale(Product $product, $price = 100.00, $qty = 1, array $extra = []): array
    {
        return array_merge([
            'customer_name' => 'Cliente Balcão',
            'items' => [['product_id' => $product->id, 'quantity' => $qty, 'unit_price' => $price, 'discount' => 0]],
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'amount_paid' => $price * $qty,
        ], $extra);
    }

    protected function salesOf(Tenant $tenant)
    {
        return Sale::withoutGlobalScopes()->where('tenant_id', $tenant->id);
    }

    protected function activeSaleTransactions(?Sale $sale = null)
    {
        return FinancialTransaction::withoutGlobalScopes()
            ->where('reference_type', Sale::class)
            ->when($sale, fn ($q) => $q->where('reference_id', $sale->id))
            ->where('status', '!=', 'reversed')
            ->whereNull('deleted_at');
    }

    protected function balance(FinancialAccount $account): string
    {
        return number_format((float) FinancialAccount::withoutGlobalScopes()->whereKey($account->id)->value('current_balance'), 2, '.', '');
    }

    protected function productStock(Product $product): float
    {
        return (float) ProductBranch::withoutGlobalScopes()->where('product_id', $product->id)->value('stock_quantity');
    }
}
