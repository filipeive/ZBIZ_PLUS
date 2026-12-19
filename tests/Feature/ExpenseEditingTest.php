<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExpenseEditingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $adminUser;
    private User $cashierUser;
    private FinancialAccount $cashAccount;
    private FinancialAccount $mpesaAccount;
    private ExpenseCategory $catOps;
    private ExpenseCategory $catRent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'FDS Multiservices Teste',
            'slug' => 'fds-expense-edit-test',
            'business_type' => 'reprografia',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Loja Principal',
            'code' => 'LP-01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $plan = Plan::create([
            'name' => 'Enterprise Test',
            'slug' => 'enterprise-exp-test',
            'monthly_price' => 1500,
            'features' => ['sales', 'expenses', 'finances', 'reports'],
            'is_active' => true,
        ]);

        Subscription::create([
            'tenant_id' => $this->tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addYear(),
        ]);

        $adminRole = Role::firstOrCreate(
            ['name' => 'admin'],
            ['guard_name' => 'web', 'description' => 'Administrador']
        );

        $cashierRole = Role::firstOrCreate(
            ['name' => 'cashier'],
            ['guard_name' => 'web', 'description' => 'Operador de Caixa']
        );

        $this->adminUser = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_id' => $adminRole->id,
            'name' => 'Admin Reprografia',
            'username' => 'admin_exp_test',
            'email' => 'admin.exp@fds.mz',
            'password' => Hash::make('password123'),
            'is_active' => true,
            'is_super_admin' => false,
        ]);

        $this->cashierUser = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_id' => $cashierRole->id,
            'name' => 'Caixa Reprografia',
            'username' => 'caixa_exp_test',
            'email' => 'caixa.exp@fds.mz',
            'password' => Hash::make('password123'),
            'is_active' => true,
            'is_super_admin' => false,
        ]);

        $this->cashAccount = FinancialAccount::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Caixa Principal',
            'slug' => 'caixa-principal',
            'type' => 'cash',
            'current_balance' => 5000.00,
            'is_active' => true,
        ]);

        $this->mpesaAccount = FinancialAccount::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'M-Pesa Loja',
            'slug' => 'mpesa-loja',
            'type' => 'mobile_money',
            'current_balance' => 3000.00,
            'is_active' => true,
        ]);

        $this->catOps = ExpenseCategory::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Material de Escritório',
            'is_operational' => true,
            'is_active' => true,
        ]);

        $this->catRent = ExpenseCategory::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Energia e Água',
            'is_operational' => false,
            'is_active' => true,
        ]);
    }

    public function test_admin_sees_edit_button_on_expenses_index_and_can_update_expense_description_amount_account_and_balance(): void
    {
        $this->actingAs($this->adminUser)
            ->post('/expenses', [
                'expense_category_id' => $this->catOps->id,
                'financial_account_id' => $this->cashAccount->id,
                'description' => 'Compra de Resma A4',
                'amount' => '500.00',
                'expense_date' => now()->toDateString(),
                'receipt_number' => 'FT-001',
                'notes' => 'Nota inicial',
            ])
            ->assertRedirect(route('expenses.index'))
            ->assertSessionHas('success');

        $expense = Expense::withoutGlobalScopes()->where('description', 'Compra de Resma A4')->firstOrFail();
        $this->assertEquals(4500.00, (float) $this->cashAccount->fresh()->current_balance);

        // /expenses deve renderizar o botão e o modal de edição para o admin
        $indexResponse = $this->actingAs($this->adminUser)->get('/expenses');
        $indexResponse->assertStatus(200)
            ->assertSee('openEditModal')
            ->assertSee(route('expenses.update', $expense->id), false);

        // Página dedicada /expenses/{expense}/edit também funciona
        $this->actingAs($this->adminUser)
            ->get(route('expenses.edit', $expense))
            ->assertStatus(200)
            ->assertSee('Compra de Resma A4');

        // Submeter atualização trocando conta, categoria, descrição e valor
        $this->actingAs($this->adminUser)
            ->put(route('expenses.update', $expense), [
                'expense_category_id' => $this->catRent->id,
                'financial_account_id' => $this->mpesaAccount->id,
                'description' => 'Fatura EDM Atualizada',
                'amount' => '800.00',
                'expense_date' => now()->subDay()->toDateString(),
                'receipt_number' => 'EDM-900',
                'notes' => 'Atualizado pelo admin',
            ])
            ->assertRedirect(route('expenses.index'))
            ->assertSessionHas('success');

        $updated = $expense->fresh();
        $this->assertSame('Fatura EDM Atualizada', $updated->description);
        $this->assertSame('mpesa', $updated->payment_method);
        $this->assertEquals(800.00, (float) $updated->amount);
        $this->assertSame($this->catRent->id, (int) $updated->expense_category_id);
        $this->assertSame($this->mpesaAccount->id, (int) $updated->financial_account_id);
        $this->assertSame('EDM-900', $updated->receipt_number);

        // Saldo antigo restaurado (5000) e nova conta debitada (3000 - 800 = 2200)
        $this->assertEquals(5000.00, (float) $this->cashAccount->fresh()->current_balance);
        $this->assertEquals(2200.00, (float) $this->mpesaAccount->fresh()->current_balance);

        // Transação financeira confirmada reflete o novo valor, descrição e conta M-Pesa
        $confirmedTx = FinancialTransaction::where('reference_type', Expense::class)
            ->where('reference_id', $expense->id)
            ->where('status', '!=', 'reversed')
            ->first();

        $this->assertNotNull($confirmedTx);
        $this->assertSame($this->mpesaAccount->id, (int) $confirmedTx->financial_account_id);
        $this->assertEquals(800.00, (float) $confirmedTx->amount);
        $this->assertSame('Fatura EDM Atualizada', $confirmedTx->description);
    }

    public function test_cashier_without_edit_expenses_permission_cannot_update_expense(): void
    {
        $expense = Expense::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->adminUser->id,
            'expense_category_id' => $this->catOps->id,
            'financial_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'description' => 'Despesa Protegida',
            'amount' => 250.00,
            'expense_date' => now()->toDateString(),
        ]);

        // Cashier sem permissão edit_expenses não pode atualizar via PUT
        $response = $this->actingAs($this->cashierUser)
            ->put(route('expenses.update', $expense), [
                'expense_category_id' => $this->catRent->id,
                'financial_account_id' => $this->cashAccount->id,
                'description' => 'Tentativa Indevida',
                'amount' => '999.00',
                'expense_date' => now()->toDateString(),
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('permission');
        $this->assertSame('Despesa Protegida', $expense->fresh()->description);
        $this->assertEquals(250.00, (float) $expense->fresh()->amount);

        // Utilizador com view_expenses mas sem edit_expenses (stock_manager) não vê botão editar na listagem
        $stockRole = Role::firstOrCreate(
            ['name' => 'stock_manager'],
            ['guard_name' => 'web', 'description' => 'Gestor de Stock']
        );
        $stockUser = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role_id' => $stockRole->id,
            'name' => 'Stock Manager',
            'username' => 'stock_exp_test',
            'email' => 'stock.exp@fds.mz',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $indexResp = $this->actingAs($stockUser)->get('/expenses');
        $indexResp->assertStatus(200);
        $this->assertStringNotContainsString(route('expenses.update', $expense->id), $indexResp->getContent());
    }

    public function test_admin_can_edit_expense_created_by_another_user_in_the_same_tenant(): void
    {
        $expense = Expense::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'user_id' => $this->cashierUser->id,
            'expense_category_id' => $this->catOps->id,
            'financial_account_id' => $this->cashAccount->id,
            'payment_method' => 'cash',
            'description' => 'Despesa do Caixa',
            'amount' => 300.00,
            'expense_date' => now()->toDateString(),
        ]);

        app(\App\Services\TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
        app(FinancialService::class)->syncExpenseTransaction($expense, true);
        $this->assertEquals(4700.00, (float) $this->cashAccount->fresh()->current_balance);

        $this->actingAs($this->adminUser)
            ->get('/expenses')
            ->assertStatus(200)
            ->assertSee('Despesa do Caixa')
            ->assertSee(route('expenses.update', $expense->id), false);

        $this->actingAs($this->adminUser)
            ->put(route('expenses.update', $expense), [
                'expense_category_id' => $this->catOps->id,
                'financial_account_id' => $this->cashAccount->id,
                'description' => 'Despesa do Caixa Corrigida',
                'amount' => '450.00',
                'expense_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('expenses.index'))
            ->assertSessionHas('success');

        $this->assertSame('Despesa do Caixa Corrigida', $expense->fresh()->description);
        $this->assertEquals(4550.00, (float) $this->cashAccount->fresh()->current_balance);
    }

    public function test_admin_cannot_edit_expense_belonging_to_another_tenant(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Outra Empresa',
            'slug' => 'outra-empresa-exp',
            'business_type' => 'retail',
            'status' => 'active',
        ]);

        $otherBranch = Branch::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Filial B',
            'code' => 'FB-01',
            'is_main' => true,
            'is_active' => true,
        ]);

        $otherAccount = FinancialAccount::create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $otherBranch->id,
            'name' => 'Caixa B',
            'slug' => 'caixa-b',
            'type' => 'cash',
            'current_balance' => 2000.00,
            'is_active' => true,
        ]);

        $otherCategory = ExpenseCategory::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Categoria B',
            'is_operational' => true,
            'is_active' => true,
        ]);

        $otherExpense = Expense::create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $otherBranch->id,
            'user_id' => $this->adminUser->id,
            'expense_category_id' => $otherCategory->id,
            'financial_account_id' => $otherAccount->id,
            'payment_method' => 'cash',
            'description' => 'Despesa Tenant B',
            'amount' => 150.00,
            'expense_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->put(route('expenses.update', $otherExpense), [
                'expense_category_id' => $this->catOps->id,
                'financial_account_id' => $this->cashAccount->id,
                'description' => 'Tentativa Cross-Tenant',
                'amount' => '100.00',
                'expense_date' => now()->toDateString(),
            ]);

        $this->assertTrue(in_array($response->getStatusCode(), [403, 404], true));
        $this->assertSame('Despesa Tenant B', Expense::withoutGlobalScopes()->findOrFail($otherExpense->id)->description);
    }
}
