<?php

namespace Tests\Feature\Sales;

use App\Models\Debt;
use App\Models\Product;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleAdjustmentAudit;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Sales\SaleDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C6.4 — eliminar uma venda não pode deixar stock, razão, dívidas ou auditoria inconsistentes.
 */
class SaleDeletionConsistencyTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    protected User $adminA;
    protected User $adminB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $this->adminA = $this->makeTenantUser($this->tenantA, $this->branchA, $adminRole, 'admin.a@del.test', $this->cashA);
        $this->adminB = $this->makeTenantUser($this->tenantB, $this->branchB, $adminRole, 'admin.b@del.test', $this->cashB);
    }

    private function posSaleOf(array $payload): Sale
    {
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sale', $payload)->assertOk();

        return $this->salesOf($this->tenantA)->latest('id')->firstOrFail();
    }

    private function globalStock(Product $product): float
    {
        return (float) Product::withoutGlobalScopes()->whereKey($product->id)->value('stock_quantity');
    }

    public function test_web_deletion_restores_branch_and_global_stock_reverses_ledger_and_audits(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 3));
        $this->assertSame(47.0, $this->productStock($this->productA));
        $this->assertSame('300.00', $this->balance($this->cashA));

        $this->actingAs($this->adminA);
        $this->delete("/sales/{$sale->id}", ['reason' => 'Erro de digitação'])->assertRedirect(route('sales.index'));

        $this->assertNull(Sale::withoutGlobalScopes()->find($sale->id));
        $this->assertSame(50.0, $this->productStock($this->productA), 'stock da filial reposto');
        $this->assertSame(50.0, $this->globalStock($this->productA), 'stock global reposto');
        $this->assertSame('0.00', $this->balance($this->cashA));
        $this->assertSame(0, $this->activeSaleTransactions($sale)->count());

        $audit = SaleAdjustmentAudit::withoutGlobalScopes()->where('type', SaleDeletionService::TYPE_SALE_DELETED)->sole();
        $this->assertSame($sale->id, (int) $audit->sale_id);
        $this->assertSame($this->adminA->id, (int) $audit->user_id);
        $this->assertSame('web', $audit->channel);
        $this->assertSame('300.00', (string) $audit->amount);
        $this->assertSame('Erro de digitação', $audit->reason);
    }

    public function test_repeated_deletion_does_not_restore_stock_twice(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 2));
        $service = app(SaleDeletionService::class);

        // Dois pedidos que carregaram a venda antes de qualquer um terminar (duplo clique).
        $this->assertSame('deleted', $service->delete($sale->id, $this->tenantA->id, $this->adminA->id, 'web'));
        $this->assertSame('already_deleted', $service->delete($sale->id, $this->tenantA->id, $this->adminA->id, 'web'));

        $this->assertSame(50.0, $this->productStock($this->productA));
        $this->assertSame(50.0, $this->globalStock($this->productA));
        $this->assertSame('0.00', $this->balance($this->cashA));
        $this->assertSame(1, SaleAdjustmentAudit::withoutGlobalScopes()->where('type', SaleDeletionService::TYPE_SALE_DELETED)->count());
    }

    public function test_api_deletion_restores_stock_too(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 4));

        Sanctum::actingAs($this->adminA);
        $this->deleteJson("/api/v1/sales/{$sale->id}")->assertOk()->assertJsonPath('replayed', false);
        $this->deleteJson("/api/v1/sales/{$sale->id}")->assertNotFound();

        $this->assertSame(50.0, $this->productStock($this->productA));
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_credit_sale_with_debt_cannot_be_deleted_from_any_channel(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 1, [
            'payment_method' => 'credit', 'customer_name' => 'João', 'amount_paid' => 30,
        ]));
        $debt = Debt::withoutGlobalScopes()->where('sale_id', $sale->id)->firstOrFail();
        $stockBefore = $this->productStock($this->productA);

        $this->actingAs($this->adminA);
        $this->from('/sales')->delete("/sales/{$sale->id}")->assertRedirect('/sales')->assertSessionHas('error');

        Sanctum::actingAs($this->adminA);
        $this->deleteJson("/api/v1/sales/{$sale->id}")->assertUnprocessable()->assertJsonValidationErrors('sale');

        $this->assertNotNull(Sale::withoutGlobalScopes()->find($sale->id));
        $this->assertNotNull($debt->fresh());
        $this->assertSame($stockBefore, $this->productStock($this->productA));
        $this->assertSame('30.00', $this->balance($this->cashA), 'o recebimento inicial continua no razão com o seu documento');
    }

    public function test_sale_without_identifiable_stock_deduction_is_refused(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 1));
        StockMovement::withoutGlobalScopes()->where('reference_id', $sale->id)->delete();

        Sanctum::actingAs($this->adminA);
        $this->deleteJson("/api/v1/sales/{$sale->id}")->assertUnprocessable()->assertJsonValidationErrors('sale');

        $this->assertNotNull(Sale::withoutGlobalScopes()->find($sale->id));
        $this->assertSame(49.0, $this->productStock($this->productA));
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    public function test_other_tenant_cannot_delete_the_sale(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 1));

        $this->useTenant($this->tenantB, $this->branchB);
        $this->actingAs($this->adminB);
        $this->delete("/sales/{$sale->id}")->assertNotFound();
        Sanctum::actingAs($this->adminB);
        $this->deleteJson("/api/v1/sales/{$sale->id}")->assertNotFound();

        // O serviço também filtra pelo tenant indicado.
        $this->assertSame('already_deleted', app(SaleDeletionService::class)->delete($sale->id, $this->tenantB->id, $this->adminB->id, 'api'));

        $this->assertNotNull(Sale::withoutGlobalScopes()->find($sale->id));
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    public function test_api_debt_cancel_and_destroy_follow_web_rules(): void
    {
        $sale = $this->posSaleOf($this->posSale($this->productA, 100.00, 1, [
            'payment_method' => 'credit', 'customer_name' => 'Maria', 'amount_paid' => 0,
        ]));
        $debt = Debt::withoutGlobalScopes()->where('sale_id', $sale->id)->firstOrFail();

        Sanctum::actingAs($this->adminA);
        // Activa: não pode ser eliminada sem cancelar primeiro.
        $this->deleteJson("/api/v1/debts/{$debt->id}")->assertUnprocessable();

        $this->postJson("/api/v1/debts/{$debt->id}/payments", ['amount' => 100, 'payment_method' => 'cash'])->assertCreated();
        $this->assertSame('paid', $debt->fresh()->status);

        // Paga: não pode ser cancelada; com pagamentos: não pode ser eliminada.
        $this->patchJson("/api/v1/debts/{$debt->id}/cancel")->assertUnprocessable();
        $this->deleteJson("/api/v1/debts/{$debt->id}")->assertUnprocessable();

        $this->assertSame('paid', $debt->fresh()->status);
        $this->assertNotNull($debt->fresh());
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    public function test_api_debt_cancel_is_idempotent(): void
    {
        $debt = Debt::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'debt_type' => 'money',
            'customer_name' => 'Ana', 'original_amount' => '50.00', 'remaining_amount' => '50.00',
            'debt_date' => now()->toDateString(), 'due_date' => now()->addMonth()->toDateString(),
            'status' => 'active', 'description' => 'Empréstimo',
        ]);

        Sanctum::actingAs($this->adminA);
        $this->patchJson("/api/v1/debts/{$debt->id}/cancel")->assertOk()->assertJsonPath('replayed', false);
        $this->patchJson("/api/v1/debts/{$debt->id}/cancel")->assertOk()->assertJsonPath('replayed', true);
        $this->deleteJson("/api/v1/debts/{$debt->id}")->assertOk();
        $this->assertSoftDeleted('debts', ['id' => $debt->id]);
    }
}
