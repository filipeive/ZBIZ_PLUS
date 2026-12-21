<?php

namespace Tests\Feature\Core;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Services\Inventory\StockManagerService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 2.3: quantidades e stock passaram a decimal(12,3). Vender 1,5 kg baixa 1,5 (antes baixava 1)
 * e 0,25 baixa 0,25 (antes 0), no stock global e na linha de filial.
 */
class FractionalQuantityStockTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Loja 23', 'slug' => 'loja-23', 'business_type' => 'retail', 'status' => 'active']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'L23', 'is_main' => true, 'is_active' => true]);
        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
    }

    private function product(float $stock = 10): Product
    {
        return Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'name' => 'Arroz a granel', 'type' => 'product',
            'purchase_price' => 50, 'selling_price' => 100, 'stock_quantity' => $stock, 'is_active' => true,
        ]);
    }

    public function test_updateStock_out_handles_fractional_quantities_on_global_and_branch(): void
    {
        $product = $this->product(10);

        $product->updateStock(1.5, 'out', null, 'Venda');
        $this->assertEquals(8.5, (float) $product->fresh()->stock_quantity);

        $product->updateStock(0.25, 'out', null, 'Venda');
        $this->assertEquals(8.25, (float) $product->fresh()->stock_quantity);

        $pb = ProductBranch::withoutGlobalScopes()
            ->where('product_id', $product->id)->where('branch_id', $this->branch->id)->first();
        $this->assertEquals(8.25, (float) $pb->stock_quantity, 'filial acompanha o fraccionado');

        // O movimento regista o decimal, não um inteiro truncado.
        $this->assertEqualsWithDelta(1.5, (float) StockMovement::withoutGlobalScopes()
            ->where('product_id', $product->id)->orderBy('id')->value('quantity'), 0.0001);
    }

    public function test_adjustStock_in_handles_fractional_quantities(): void
    {
        $product = $this->product(10);

        app(StockManagerService::class)->adjustStock($product->id, 2.75, 'in', $this->branch->id, null, 'Entrada');

        $this->assertEquals(12.75, (float) $product->fresh()->stock_quantity);
        $this->assertEquals(12.75, app(StockManagerService::class)->getStock($product->id, $this->branch->id));
    }

    public function test_fractional_out_cannot_take_stock_below_zero(): void
    {
        $product = $this->product(1);

        $this->expectException(\App\Exceptions\InsufficientStockException::class);
        $product->updateStock(1.5, 'out', null, 'Venda');
    }
}
