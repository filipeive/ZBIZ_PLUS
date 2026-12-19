<?php

namespace Tests\Feature\Finance;

use App\Models\Branch;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Plan;
use App\Models\Sale;
use App\Models\Tenant;
use App\Services\Financial\SaleLedgerBackfillService;
use App\Services\FinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * Workstream C5: finances:sync-missing-sales com isolamento financeiro.
 *
 * Corre apenas na base de dados de teste descartável; nunca em produção nem desenvolvimento.
 */
class SyncMissingSaleTransactionsIsolationTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    protected Tenant $tenantC;
    protected Branch $branchC;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();

        // Tenant C sem qualquer conta financeira.
        $this->tenantC = Tenant::create(['name' => 'Empresa C', 'slug' => 'fin-c', 'business_type' => 'retail', 'status' => 'active']);
        $this->branchC = Branch::create(['tenant_id' => $this->tenantC->id, 'name' => 'Sede C', 'code' => 'FIN-C', 'is_main' => true, 'is_active' => true]);

        // Simula a consola: sem tenant no contexto.
        $this->useTenant(null);
    }

    /** Venda antiga, sem lançamento no razão. */
    private function legacySale(Tenant $tenant, ?Branch $branch, string $method, string $total): Sale
    {
        return Sale::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch?->id, 'customer_name' => 'Cliente',
            'subtotal' => $total, 'discount_amount' => 0, 'total_amount' => $total, 'amount_paid' => $total,
            'payment_method' => $method, 'sale_date' => now(),
        ]);
    }

    private function runSync(array $options = []): int
    {
        return Artisan::call('finances:sync-missing-sales', array_merge(['--force' => true], $options));
    }

    public function test_each_tenant_sale_is_posted_only_to_its_own_accounts(): void
    {
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '150.00');
        $saleB = $this->legacySale($this->tenantB, $this->branchB, 'cash', '70.00');
        $mobileA = $this->legacySale($this->tenantA, $this->branchA, 'mpesa', '25.50');

        $this->assertSame(0, $this->runSync());

        $txA = $this->activeSaleTransactions($saleA)->sole();
        $this->assertSame($this->tenantA->id, (int) $txA->tenant_id);
        $this->assertSame($this->branchA->id, (int) $txA->branch_id);
        $this->assertSame($this->cashA->id, (int) $txA->financial_account_id);

        $txB = $this->activeSaleTransactions($saleB)->sole();
        $this->assertSame($this->tenantB->id, (int) $txB->tenant_id);
        $this->assertSame($this->cashB->id, (int) $txB->financial_account_id);

        $this->assertSame($this->walletA->id, (int) $this->activeSaleTransactions($mobileA)->sole()->financial_account_id);

        $this->assertSame('150.00', $this->balance($this->cashA));
        $this->assertSame('25.50', $this->balance($this->walletA));
        $this->assertSame('70.00', $this->balance($this->cashB));
        $this->assertSame('0.00', $this->balance($this->walletB));

        // Nenhum lançamento numa conta de outra empresa.
        $crossTenant = FinancialTransaction::withoutGlobalScopes()
            ->join('financial_accounts', 'financial_accounts.id', '=', 'financial_transactions.financial_account_id')
            ->whereColumn('financial_accounts.tenant_id', '!=', 'financial_transactions.tenant_id')
            ->count();
        $this->assertSame(0, $crossTenant);
    }

    public function test_tenant_context_left_over_does_not_redirect_postings(): void
    {
        // Contexto "poluído" com o tenant B (ex.: worker persistente): a venda A continua em A.
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '40.00');
        $this->useTenant($this->tenantB, $this->branchB);

        $this->assertSame(0, $this->runSync());

        $this->assertSame($this->cashA->id, (int) $this->activeSaleTransactions($saleA)->sole()->financial_account_id);
        $this->assertSame('0.00', $this->balance($this->cashB));
    }

    public function test_account_is_resolved_by_branch(): void
    {
        $branchA2 = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'Filial 2', 'code' => 'FIN-A2', 'is_main' => false, 'is_active' => true]);
        $cashA2 = $this->makeAccount($this->tenantA, $branchA2, 'Caixa Filial 2', 'caixa-principal');
        $tenantLevel = $this->makeAccount($this->tenantA, null, 'Caixa Central', 'caixa-principal');
        $branchA3 = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'Filial 3', 'code' => 'FIN-A3', 'is_main' => false, 'is_active' => true]);

        $sale2 = $this->legacySale($this->tenantA, $branchA2, 'cash', '10.00');
        $sale3 = $this->legacySale($this->tenantA, $branchA3, 'cash', '5.00');

        $this->assertSame(0, $this->runSync());

        $this->assertSame($cashA2->id, (int) $this->activeSaleTransactions($sale2)->sole()->financial_account_id);
        // Filial sem conta própria: conta do tenant (sem filial), nunca a de outra filial.
        $this->assertSame($tenantLevel->id, (int) $this->activeSaleTransactions($sale3)->sole()->financial_account_id);
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_no_valid_account_fails_safely_logs_and_creates_nothing(): void
    {
        Log::spy();
        $saleC = $this->legacySale($this->tenantC, $this->branchC, 'cash', '33.00');
        $accountsBefore = FinancialAccount::withoutGlobalScopes()->count();
        $balancesBefore = [$this->balance($this->cashA), $this->balance($this->cashB)];

        $this->assertSame(1, $this->runSync());
        $this->assertStringContainsString('no_account', Artisan::output());

        $this->assertSame(0, $this->activeSaleTransactions($saleC)->count());
        $this->assertSame($accountsBefore, FinancialAccount::withoutGlobalScopes()->count());
        $this->assertSame($balancesBefore, [$this->balance($this->cashA), $this->balance($this->cashB)]);
        $this->assertSame(0, FinancialTransaction::withoutGlobalScopes()->where('tenant_id', $this->tenantC->id)->count());

        Log::shouldHaveReceived('error')
            ->withArgs(fn ($message, $context = []) => str_contains($message, 'Sem conta financeira') && ($context['sale_id'] ?? null) === $saleC->id && ($context['tenant_id'] ?? null) === $this->tenantC->id)
            ->once();
    }

    public function test_rerun_is_idempotent_and_partial_failure_can_be_retried(): void
    {
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '100.00');
        $saleC = $this->legacySale($this->tenantC, $this->branchC, 'cash', '33.00');

        $this->assertSame(1, $this->runSync()); // C falha, A é lançada
        $this->assertSame(1, $this->activeSaleTransactions($saleA)->count());

        $this->assertSame(1, $this->runSync()); // repetição: A não duplica
        $this->assertSame(1, $this->activeSaleTransactions($saleA)->count());
        $this->assertSame('100.00', $this->balance($this->cashA));

        // O tenant C cria a sua conta; nova execução lança só a venda em falta.
        $cashC = $this->makeAccount($this->tenantC, $this->branchC, 'Caixa C', 'caixa-principal');
        $this->assertSame(0, $this->runSync());

        $this->assertSame($cashC->id, (int) $this->activeSaleTransactions($saleC)->sole()->financial_account_id);
        $this->assertSame('33.00', $this->balance($cashC));
        $this->assertSame(1, $this->activeSaleTransactions($saleA)->count());
        $this->assertSame('100.00', $this->balance($this->cashA));

        $this->assertSame(0, $this->runSync());
        $this->assertSame(2, $this->activeSaleTransactions()->count());
    }

    public function test_service_is_idempotent_per_sale(): void
    {
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '12.00');
        $service = app(SaleLedgerBackfillService::class);

        $this->assertSame(SaleLedgerBackfillService::SYNCED, $service->syncSale($saleA->id));
        $this->assertSame(SaleLedgerBackfillService::ALREADY_SYNCED, $service->syncSale($saleA->id));
        $this->assertSame('12.00', $this->balance($this->cashA));
    }

    public function test_legacy_transaction_without_tenant_counts_as_synced(): void
    {
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '20.00');
        FinancialTransaction::withoutGlobalScopes()->create([
            'tenant_id' => null, 'financial_account_id' => $this->cashA->id, 'type' => 'sale_receipt',
            'direction' => 'in', 'amount' => 20, 'transaction_date' => now()->toDateString(),
            'description' => 'Antigo', 'reference_type' => Sale::class, 'reference_id' => $saleA->id,
            'payment_method' => 'cash', 'status' => 'confirmed',
        ]);

        $this->assertSame(0, $this->runSync());
        $this->assertSame(1, $this->activeSaleTransactions($saleA)->count());
    }

    public function test_dry_run_and_tenant_option_do_not_touch_other_data(): void
    {
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '10.00');
        $saleB = $this->legacySale($this->tenantB, $this->branchB, 'cash', '20.00');

        $this->assertSame(0, $this->runSync(['--dry-run' => true]));
        $this->assertSame(0, $this->activeSaleTransactions()->count());

        $this->assertSame(0, $this->runSync(['--tenant' => $this->tenantB->id]));
        $this->assertSame(0, $this->activeSaleTransactions($saleA)->count());
        $this->assertSame(1, $this->activeSaleTransactions($saleB)->count());
    }

    public function test_credit_and_debt_settlement_sales_are_not_posted(): void
    {
        $credit = $this->legacySale($this->tenantA, $this->branchA, 'credit', '10.00');
        $settlement = $this->legacySale($this->tenantA, $this->branchA, 'debt_settlement', '10.00');

        $this->assertSame(0, $this->runSync());
        $this->assertSame(0, $this->activeSaleTransactions()->count());
    }

    public function test_posting_is_atomic_when_transaction_creation_fails(): void
    {
        $saleA = $this->legacySale($this->tenantA, $this->branchA, 'cash', '55.00');

        FinancialTransaction::creating(function () {
            throw new \RuntimeException('Falha simulada');
        });

        $this->assertSame(1, $this->runSync());
        FinancialTransaction::flushEventListeners();

        // O saldo foi incrementado antes da falha; o rollback repõe-no.
        $this->assertSame('0.00', $this->balance($this->cashA));
        $this->assertSame(0, $this->activeSaleTransactions($saleA)->count());
    }

    public function test_cross_tenant_posting_is_refused_by_the_ledger_guard(): void
    {
        $this->expectException(\DomainException::class);

        app(FinancialService::class)->createTransaction([
            'tenant_id' => $this->tenantA->id,
            'financial_account_id' => $this->cashB->id,
            'type' => 'sale_receipt', 'direction' => 'in', 'amount' => 1,
            'description' => 'Tentativa entre empresas',
        ]);
    }
}
