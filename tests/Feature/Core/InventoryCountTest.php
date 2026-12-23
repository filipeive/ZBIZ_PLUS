<?php

namespace Tests\Feature\Core;

use App\Actions\Inventory\InventoryCountAction;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Inventory\StockManagerService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_save_apply_adjustments_and_idempotency(): void
    {
        $tenant = Tenant::create([
            'name' => 'Loja Inventário',
            'slug' => 'loja-inventario',
            'business_type' => 'retail',
            'status' => 'active',
        ]);
        app(TenantContext::class)->setTenant($tenant);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sede',
            'code' => 'INV',
            'is_main' => true,
            'is_active' => true,
        ]);
        app(TenantContext::class)->setBranch($branch);

        $role = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'role_id' => $role->id,
            'name' => 'Admin Inv',
            'email' => 'admin@inventario.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $shortageProduct = Product::create([
            'tenant_id' => $tenant->id,
            'name' => 'Produto Quebra',
            'type' => 'product',
            'purchase_price' => 10,
            'selling_price' => 20,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);
        $surplusProduct = Product::create([
            'tenant_id' => $tenant->id,
            'name' => 'Produto Sobra',
            'type' => 'product',
            'purchase_price' => 10,
            'selling_price' => 20,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);
        ProductBranch::create(['tenant_id' => $tenant->id, 'product_id' => $shortageProduct->id, 'branch_id' => $branch->id, 'stock_quantity' => 10]);
        ProductBranch::create(['tenant_id' => $tenant->id, 'product_id' => $surplusProduct->id, 'branch_id' => $branch->id, 'stock_quantity' => 5]);

        $action = app(InventoryCountAction::class);
        $stock = app(StockManagerService::class);

        $count = $action->createSnapshot($branch->id, 'Contagem mensal', $user->id);
        $this->assertStringStartsWith('INV-', $count->count_number);
        $this->assertCount(2, $count->items);

        $shortItem = $count->items->firstWhere('product_id', $shortageProduct->id);
        $surplusItem = $count->items->firstWhere('product_id', $surplusProduct->id);

        $action->saveCounts($count, [
            ['id' => $shortItem->id, 'counted_quantity' => 7],   // -3
            ['id' => $surplusItem->id, 'counted_quantity' => 8], // +3
        ]);

        $adjusted = $action->applyAdjustments($count, $user->id);
        $this->assertSame(2, $adjusted);
        $this->assertEquals(7.0, $stock->getStock($shortageProduct->id, $branch->id));
        $this->assertEquals(8.0, $stock->getStock($surplusProduct->id, $branch->id));
        $this->assertSame('applied', $count->fresh()->status);

        // Idempotency: reapplying must fail
        $this->expectException(\InvalidArgumentException::class);
        $action->applyAdjustments($count, $user->id);
    }
}
