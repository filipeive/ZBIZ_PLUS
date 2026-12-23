<?php

namespace Tests\Feature\Sales;

use App\Actions\Sales\CreateSaleReturnAction;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Inventory\StockManagerService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SaleReturnTest extends TestCase
{
    use RefreshDatabase;

    private function setupSaleContext(): array
    {
        $tenant = Tenant::create([
            'name' => 'Loja Retorno',
            'slug' => 'loja-retorno',
            'business_type' => 'retail',
            'status' => 'active',
        ]);
        app(TenantContext::class)->setTenant($tenant);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sede',
            'code' => 'RET',
            'is_main' => true,
            'is_active' => true,
        ]);
        app(TenantContext::class)->setBranch($branch);

        $role = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'role_id' => $role->id,
            'name' => 'Admin Ret',
            'email' => 'admin@retorno.test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $product = Product::create([
            'tenant_id' => $tenant->id,
            'name' => 'Camiseta M',
            'type' => 'product',
            'purchase_price' => 200,
            'selling_price' => 500,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);
        ProductBranch::create([
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'branch_id' => $branch->id,
            'stock_quantity' => 10,
        ]);

        $sale = Sale::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'user_id' => $user->id,
            'subtotal' => 2000,
            'total_amount' => 2000,
            'amount_paid' => 2000,
            'payment_method' => 'cash',
            'sale_date' => now(),
        ]);

        $saleItem = SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 4,
            'unit_price' => 500,
            'total_price' => 2000,
        ]);

        return compact('tenant', 'branch', 'user', 'product', 'sale', 'saleItem');
    }

    public function test_partial_return_restocks_and_prevents_over_returning(): void
    {
        $ctx = $this->setupSaleContext();
        $action = app(CreateSaleReturnAction::class);
        $stock = app(StockManagerService::class);

        $firstReturn = $action->execute(
            sale: $ctx['sale'],
            items: [['sale_item_id' => $ctx['saleItem']->id, 'quantity' => 2, 'restock' => true]],
            refundMethod: 'store_credit',
            reason: 'Troca de tamanho',
            userId: $ctx['user']->id,
        );

        $this->assertStringStartsWith('NC-', $firstReturn->return_number);
        $this->assertEquals(1000.00, (float) $firstReturn->total_refund);
        $this->assertEquals(12.0, $stock->getStock($ctx['product']->id, $ctx['branch']->id));

        // Damaged return: does not restock
        $damagedReturn = $action->execute(
            sale: $ctx['sale'],
            items: [['sale_item_id' => $ctx['saleItem']->id, 'quantity' => 1, 'restock' => false]],
            refundMethod: 'store_credit',
            reason: 'Artigo danificado',
            userId: $ctx['user']->id,
        );

        $this->assertEquals(500.00, (float) $damagedReturn->total_refund);
        $this->assertEquals(12.0, $stock->getStock($ctx['product']->id, $ctx['branch']->id));

        // Trying to return 2 more when only 1 remains must fail
        $this->expectException(\InvalidArgumentException::class);
        $action->execute(
            sale: $ctx['sale'],
            items: [['sale_item_id' => $ctx['saleItem']->id, 'quantity' => 2, 'restock' => true]],
            refundMethod: 'store_credit',
            reason: 'Tentativa acima do saldo',
            userId: $ctx['user']->id,
        );
    }

    public function test_return_rejects_sale_from_another_tenant(): void
    {
        $ctx = $this->setupSaleContext();

        $otherTenant = Tenant::create([
            'name' => 'Outra Loja',
            'slug' => 'outra-loja-ret',
            'business_type' => 'retail',
            'status' => 'active',
        ]);
        app(TenantContext::class)->setTenant($otherTenant);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        app(CreateSaleReturnAction::class)->execute(
            sale: $ctx['sale'],
            items: [['sale_item_id' => $ctx['saleItem']->id, 'quantity' => 1, 'restock' => true]],
            refundMethod: 'store_credit',
            reason: 'Cross tenant',
            userId: $ctx['user']->id,
        );
    }
}
