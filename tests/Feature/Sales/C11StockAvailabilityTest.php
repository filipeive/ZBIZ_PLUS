<?php

namespace Tests\Feature\Sales;

use App\Models\ProductBranch;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C11 §9 (P4): na validação hospedada uma venda de 9999 unidades foi aceite com 53 em stock
 * (stock final −9946). As saídas passam a respeitar o stock disponível, salvo permissão da
 * empresa; as vendas offline (já ocorridas) continuam a ser aceites.
 */
class C11StockAvailabilityTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
    }

    public function test_api_sale_above_available_stock_is_refused_without_side_effects(): void
    {
        Sanctum::actingAs($this->managerA);

        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash', 'amount_paid' => 999900,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 9999]],
        ])->assertUnprocessable()->assertJsonPath('code', 'insufficient_stock');

        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
        $this->assertSame(50, (int) $this->productA->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count());
    }

    public function test_api_sale_within_stock_still_works(): void
    {
        Sanctum::actingAs($this->managerA);

        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash', 'amount_paid' => 5000,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 50]],
        ])->assertCreated();

        $this->assertSame(0, (int) $this->productA->fresh()->stock_quantity);
    }

    public function test_pos_sale_above_branch_stock_is_refused(): void
    {
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 51))->assertStatus(422);

        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
        $this->assertSame(50.0, $this->productStock($this->productA));
    }

    public function test_tenant_can_explicitly_allow_negative_stock(): void
    {
        $this->tenantA->forceFill(['settings' => array_merge((array) $this->tenantA->settings, ['allow_negative_stock' => true])])->saveQuietly();
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 51))->assertOk();

        $this->assertSame(-1.0, $this->productStock($this->productA));
    }

    public function test_offline_pos_sales_already_made_are_not_refused_for_stock(): void
    {
        $this->actingAs($this->managerA);

        $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posSale($this->productA, 100.00, 60, ['offline_id' => 'off-s9-stock']),
        ]])->assertOk()->assertJsonPath('results.0.synced', true);

        // C12-B (decisão do dono): a venda é aceite, mas o stock não fica negativo; a falta
        // (10) fica em revisão de stock (ver C12OfflineStockReviewTest).
        $this->assertSame(0.0, $this->productStock($this->productA));
        $this->assertSame(1, \App\Models\StockReview::withoutGlobalScopes()->where('shortfall_quantity', 10)->count());
    }

    public function test_manual_stock_out_cannot_exceed_stock(): void
    {
        $this->actingAs($this->managerA);
        $this->useTenant($this->tenantA, $this->branchA);

        $this->post('/stock-movements', [
            'product_id' => $this->productA->id, 'movement_type' => 'out', 'quantity' => 51, 'reason' => 'S9',
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(50, (int) $this->productA->fresh()->stock_quantity);
        $this->assertSame(0, StockMovement::withoutGlobalScopes()->where('product_id', $this->productA->id)->count());
    }
}
