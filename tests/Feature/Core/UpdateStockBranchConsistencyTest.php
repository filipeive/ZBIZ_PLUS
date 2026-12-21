<?php

namespace Tests\Feature\Core;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 2.2: `Product::updateStock()` (usado por vendas, cotações, pedidos e API) mexia só no stock
 * global e nunca em `product_branches`. Passou a delegar em `StockManagerService::adjustStock`,
 * pelo que mantém o global E a filial de forma consistente (semântica 2.1), sem dupla baixa.
 */
class UpdateStockBranchConsistencyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Loja 22', 'slug' => 'loja-22', 'business_type' => 'retail', 'status' => 'active']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'L22', 'is_main' => true, 'is_active' => true]);
        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
    }

    private function product(int $stock = 10): Product
    {
        return Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'name' => 'Arroz', 'type' => 'product',
            'purchase_price' => 50, 'selling_price' => 100, 'stock_quantity' => $stock, 'is_active' => true,
        ]);
    }

    public function test_out_on_a_fresh_branch_decrements_global_and_seeds_branch_without_double_baixa(): void
    {
        $product = $this->product(10);

        $product->updateStock(2, 'out', null, 'Venda');

        $this->assertSame(8, (int) $product->fresh()->stock_quantity, 'stock global');

        $pb = ProductBranch::withoutGlobalScopes()
            ->where('product_id', $product->id)->where('branch_id', $this->branch->id)->first();
        $this->assertNotNull($pb, 'linha de filial criada');
        $this->assertSame(8, (int) $pb->stock_quantity, 'filial espelha o global (sem dupla baixa)');

        // Um único movimento de stock.
        $this->assertSame(1, StockMovement::withoutGlobalScopes()->where('product_id', $product->id)->count());
    }

    public function test_out_on_an_existing_branch_row_decrements_both(): void
    {
        $product = $this->product(10);
        ProductBranch::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'product_id' => $product->id,
            'branch_id' => $this->branch->id, 'stock_quantity' => 6, 'min_stock_level' => 5,
        ]);

        $product->updateStock(2, 'out', null, 'Venda');

        $this->assertSame(8, (int) $product->fresh()->stock_quantity, 'stock global');
        $pb = ProductBranch::withoutGlobalScopes()
            ->where('product_id', $product->id)->where('branch_id', $this->branch->id)->first();
        $this->assertSame(4, (int) $pb->stock_quantity, 'filial existente decrementada uma vez');
    }

    public function test_in_movement_increments_global_and_branch(): void
    {
        $product = $this->product(10);

        $product->updateStock(5, 'in', null, 'Entrada');

        $this->assertSame(15, (int) $product->fresh()->stock_quantity);
        $pb = ProductBranch::withoutGlobalScopes()
            ->where('product_id', $product->id)->where('branch_id', $this->branch->id)->first();
        $this->assertNotNull($pb);
        $this->assertSame(15, (int) $pb->stock_quantity);
    }
}
