<?php

namespace Tests\Feature\Core;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Tenant;
use App\Services\Inventory\StockManagerService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiBranchStockTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branchMaputo;
    protected Branch $branchMatola;
    protected StockManagerService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name'          => 'Distribuidora Moçambique',
            'slug'          => 'dist-moz',
            'business_type' => 'retail',
            'status'        => 'active',
        ]);

        $this->branchMaputo = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Armazém Maputo',
            'code'      => 'MPM',
            'is_main'   => true,
            'is_active' => true,
        ]);

        $this->branchMatola = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Loja Matola',
            'code'      => 'MAT',
            'is_main'   => false,
            'is_active' => true,
        ]);

        $this->stockService = app(StockManagerService::class);
        app(TenantContext::class)->setTenant($this->tenant);
    }

    public function test_stock_can_be_tracked_independently_per_branch(): void
    {
        $product = Product::create([
            'name'           => 'Arroz 25kg Nacional',
            'type'           => 'product',
            'purchase_price' => 1200.00,
            'selling_price'  => 1600.00,
            'stock_quantity' => 100,
        ]);

        // Maputo has 80 bags
        ProductBranch::create([
            'product_id'     => $product->id,
            'branch_id'      => $this->branchMaputo->id,
            'stock_quantity' => 80,
            'min_stock_level'=> 10,
        ]);

        // Matola has 20 bags
        ProductBranch::create([
            'product_id'     => $product->id,
            'branch_id'      => $this->branchMatola->id,
            'stock_quantity' => 20,
            'min_stock_level'=> 5,
        ]);

        $this->assertEquals(80, $this->stockService->getStock($product->id, $this->branchMaputo->id));
        $this->assertEquals(20, $this->stockService->getStock($product->id, $this->branchMatola->id));
    }

    public function test_stock_transfer_moves_inventory_between_branches(): void
    {
        $product = Product::create([
            'name'           => 'Óleo de Cozinha 5L',
            'type'           => 'product',
            'purchase_price' => 450.00,
            'selling_price'  => 600.00,
            'stock_quantity' => 50,
        ]);

        ProductBranch::create([
            'product_id'     => $product->id,
            'branch_id'      => $this->branchMaputo->id,
            'stock_quantity' => 50,
        ]);

        // Transfer 15 units from Maputo to Matola
        $transfer = $this->stockService->transferStock(
            $product->id,
            $this->branchMaputo->id,
            $this->branchMatola->id,
            15,
            'Reposição de stock na filial Matola'
        );

        $this->assertEquals('completed', $transfer->status);
        $this->assertEquals(35, $this->stockService->getStock($product->id, $this->branchMaputo->id));
        $this->assertEquals(15, $this->stockService->getStock($product->id, $this->branchMatola->id));
    }

    public function test_stock_transfer_rejects_a_branch_from_another_tenant(): void
    {
        $product = Product::create([
            'name' => 'Produto protegido',
            'type' => 'product',
            'purchase_price' => 10,
            'selling_price' => 15,
            'stock_quantity' => 10,
        ]);
        ProductBranch::create([
            'product_id' => $product->id,
            'branch_id' => $this->branchMaputo->id,
            'stock_quantity' => 10,
        ]);

        $otherTenant = Tenant::create([
            'name' => 'Outra empresa',
            'slug' => 'outra-empresa',
            'business_type' => 'retail',
            'status' => 'active',
        ]);
        $otherBranch = Branch::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Filial externa',
            'code' => 'EXT',
            'is_main' => true,
            'is_active' => true,
        ]);

        try {
            $this->stockService->transferStock($product->id, $this->branchMaputo->id, $otherBranch->id, 2);
            $this->fail('A transferência para outra empresa devia ser recusada.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString('mesma empresa', $exception->getMessage());
        }

        $this->assertEquals(10, $this->stockService->getStock($product->id, $this->branchMaputo->id));
    }

    public function test_stock_transfer_rejects_a_product_from_another_tenant(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Outra empresa',
            'slug' => 'outra-empresa',
            'business_type' => 'retail',
            'status' => 'active',
        ]);
        $otherProduct = Product::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Produto externo',
            'type' => 'product',
            'purchase_price' => 10,
            'selling_price' => 15,
            'stock_quantity' => 10,
        ]);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->stockService->transferStock($otherProduct->id, $this->branchMaputo->id, $this->branchMatola->id, 2);
    }

    public function test_dispatch_guide_creates_pending_transfers_and_notifies_destination(): void
    {
        $productA = Product::create([
            'name' => 'Arroz 25kg',
            'type' => 'product',
            'purchase_price' => 1000,
            'selling_price' => 1300,
            'stock_quantity' => 20,
        ]);
        $productB = Product::create([
            'name' => 'Óleo 5L',
            'type' => 'product',
            'purchase_price' => 450,
            'selling_price' => 600,
            'stock_quantity' => 10,
        ]);
        ProductBranch::create(['product_id' => $productA->id, 'branch_id' => $this->branchMaputo->id, 'stock_quantity' => 20]);
        ProductBranch::create(['product_id' => $productB->id, 'branch_id' => $this->branchMaputo->id, 'stock_quantity' => 10]);

        $destUser = \App\Models\User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchMatola->id,
            'is_active' => true,
        ]);

        $action = app(\App\Actions\Inventory\TransferStockBetweenBranchesAction::class);
        $result = $action->dispatchGuide(
            items: [
                ['product_id' => $productA->id, 'quantity' => 5],
                ['product_id' => $productB->id, 'quantity' => 3],
            ],
            fromBranchId: $this->branchMaputo->id,
            toBranchId: $this->branchMatola->id,
            notes: 'Guia teste',
            userId: $destUser->id,
        );

        $this->assertStringStartsWith('GR-', $result['guide_number']);
        $this->assertCount(2, $result['transfers']);
        $this->assertEquals(15, $this->stockService->getStock($productA->id, $this->branchMaputo->id));
        $this->assertEquals(7, $this->stockService->getStock($productB->id, $this->branchMaputo->id));

        // Destination stock is NOT incremented yet (still in transit)
        $this->assertNull(ProductBranch::where('product_id', $productA->id)->where('branch_id', $this->branchMatola->id)->first());

        $this->assertDatabaseHas('notifications', [
            'tenant_id' => $this->tenant->id,
            'user_id' => $destUser->id,
            'type' => 'info',
        ]);
    }

    public function test_confirm_receipt_increments_destination_and_blocks_duplicate_confirmation(): void
    {
        $product = Product::create([
            'name' => 'Açúcar 1kg',
            'type' => 'product',
            'purchase_price' => 60,
            'selling_price' => 85,
            'stock_quantity' => 30,
        ]);
        ProductBranch::create(['product_id' => $product->id, 'branch_id' => $this->branchMaputo->id, 'stock_quantity' => 30]);

        $originUser = \App\Models\User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchMaputo->id,
            'is_active' => true,
        ]);

        $action = app(\App\Actions\Inventory\TransferStockBetweenBranchesAction::class);
        $result = $action->dispatchGuide(
            items: [['product_id' => $product->id, 'quantity' => 8]],
            fromBranchId: $this->branchMaputo->id,
            toBranchId: $this->branchMatola->id,
            userId: $originUser->id,
        );

        $confirmedCount = $action->confirmReceipt($result['guide_number'], $originUser->id);
        $this->assertSame(1, $confirmedCount);
        $this->assertEquals(22, $this->stockService->getStock($product->id, $this->branchMaputo->id));
        $this->assertEquals(8, $this->stockService->getStock($product->id, $this->branchMatola->id));

        $this->assertDatabaseHas('stock_transfers', [
            'guide_number' => $result['guide_number'],
            'status' => 'completed',
            'received_by' => $originUser->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'tenant_id' => $this->tenant->id,
            'user_id' => $originUser->id,
            'type' => 'success',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $action->confirmReceipt($result['guide_number'], $originUser->id);
    }

    public function test_cancel_guide_restores_source_stock_and_marks_cancelled(): void
    {
        $product = Product::create([
            'name' => 'Farinha Trigo',
            'type' => 'product',
            'purchase_price' => 50,
            'selling_price' => 75,
            'stock_quantity' => 12,
        ]);
        ProductBranch::create(['product_id' => $product->id, 'branch_id' => $this->branchMaputo->id, 'stock_quantity' => 12]);

        $user = \App\Models\User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branchMaputo->id,
            'is_active' => true,
        ]);

        $action = app(\App\Actions\Inventory\TransferStockBetweenBranchesAction::class);
        $result = $action->dispatchGuide(
            items: [['product_id' => $product->id, 'quantity' => 4]],
            fromBranchId: $this->branchMaputo->id,
            toBranchId: $this->branchMatola->id,
            userId: $user->id,
        );

        $this->assertEquals(8, $this->stockService->getStock($product->id, $this->branchMaputo->id));

        $cancelled = $action->cancelGuide($result['guide_number'], 'Erro de lançamento', $user->id);
        $this->assertSame(1, $cancelled);
        $this->assertEquals(12, $this->stockService->getStock($product->id, $this->branchMaputo->id));

        $this->assertDatabaseHas('stock_transfers', [
            'guide_number' => $result['guide_number'],
            'status' => 'cancelled',
            'cancelled_by' => $user->id,
            'cancellation_reason' => 'Erro de lançamento',
        ]);
    }

    /**
     * 2.1: a primeira saída numa filial sem linha ProductBranch não pode descontar duas vezes.
     * Antes: global 10, venda 2 → global 8, filial 6 (a linha nascia já com o global decrementado
     * e voltava a decrementar). Esperado: global 8, filial 8 (a filial espelha o global).
     */
    public function test_first_out_movement_on_a_fresh_branch_does_not_double_decrement(): void
    {
        $product = Product::create([
            'name'           => 'Sabão Azul',
            'type'           => 'product',
            'purchase_price' => 20.00,
            'selling_price'  => 30.00,
            'stock_quantity' => 10,
        ]);

        // Nenhuma linha ProductBranch ainda: a filial herda o global (10).
        $this->assertNull(
            ProductBranch::where('product_id', $product->id)->where('branch_id', $this->branchMatola->id)->first()
        );
        $this->assertEquals(10, $this->stockService->getStock($product->id, $this->branchMatola->id));

        $this->stockService->adjustStock($product->id, 2, 'out', $this->branchMatola->id, null, 'Venda teste');

        $this->assertEquals(8, (int) $product->fresh()->stock_quantity, 'stock global');
        $this->assertEquals(8, $this->stockService->getStock($product->id, $this->branchMatola->id), 'stock da filial');
        $this->assertEquals(
            8,
            (int) ProductBranch::where('product_id', $product->id)->where('branch_id', $this->branchMatola->id)->value('stock_quantity')
        );
    }

    /**
     * 2.1 (simétrico): a primeira ENTRADA numa filial sem linha também não pode contar a dobrar.
     * Global 10 + entrada 5 → global 15, filial 15.
     */
    public function test_first_in_movement_on_a_fresh_branch_does_not_double_count(): void
    {
        $product = Product::create([
            'name'           => 'Vela Grande',
            'type'           => 'product',
            'purchase_price' => 10.00,
            'selling_price'  => 15.00,
            'stock_quantity' => 10,
        ]);

        $this->stockService->adjustStock($product->id, 5, 'in', $this->branchMatola->id, null, 'Entrada teste');

        $this->assertEquals(15, (int) $product->fresh()->stock_quantity, 'stock global');
        $this->assertEquals(15, $this->stockService->getStock($product->id, $this->branchMatola->id), 'stock da filial');
    }

    /**
     * Uma filial que JÁ tem linha própria (stock divergente do global) não é afectada:
     * desconta só a sua linha, sem herdar o global.
     */
    public function test_out_movement_on_an_existing_branch_row_is_unaffected(): void
    {
        $product = Product::create([
            'name'           => 'Açúcar 1kg',
            'type'           => 'product',
            'purchase_price' => 50.00,
            'selling_price'  => 70.00,
            'stock_quantity' => 100,
        ]);

        ProductBranch::create([
            'product_id'     => $product->id,
            'branch_id'      => $this->branchMatola->id,
            'stock_quantity' => 20,
            'min_stock_level'=> 5,
        ]);

        $this->stockService->adjustStock($product->id, 3, 'out', $this->branchMatola->id, null, 'Venda teste');

        $this->assertEquals(97, (int) $product->fresh()->stock_quantity, 'stock global desce 3');
        $this->assertEquals(17, $this->stockService->getStock($product->id, $this->branchMatola->id), 'filial 20 → 17');
    }
}
