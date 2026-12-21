<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Role;
use App\Models\SaleAdjustmentAudit;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 2.4: quando um utilizador com override_price aplica um preço diferente do autorizado,
 * o motivo/override fica persistido em sale_adjustment_audits (source_type/source_id),
 * para cotações, encomendas e dívidas — não só para vendas.
 */
class OverrideAuditPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Loja Aud', 'slug' => 'loja-aud', 'business_type' => 'retail', 'status' => 'active']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'LA', 'is_main' => true, 'is_active' => true]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro-aud', 'monthly_price' => 1, 'features' => ['sales', 'debts'], 'is_active' => true, 'max_users' => 0]);
        Subscription::create(['tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'name' => 'Arroz 5kg', 'type' => 'product',
            'purchase_price' => 50.00, 'selling_price' => 100.00, 'stock_quantity' => 50, 'is_active' => true,
        ]);

        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
    }

    private function managerWithOverride(): User
    {
        $role = Role::firstOrCreate(['name' => 'manager'], ['guard_name' => 'web']);

        $known = array_keys(config('auth_permissions.all_permissions'));
        $perms = array_merge(config('auth_permissions.role_permissions.manager'), ['override_price']);
        $this->tenant->forceFill([
            'settings' => array_merge($this->tenant->settings ?? [], [
                'role_permissions' => ['manager' => array_values($perms), '_known' => $known],
            ]),
        ])->save();
        Cache::flush();

        return User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'role_id' => $role->id,
            'name' => 'Gestor', 'email' => 'gestor@aud.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    public function test_order_price_override_is_persisted_as_an_audit_row(): void
    {
        $this->actingAs($this->managerWithOverride())
            ->post(route('orders.store'), [
                'customer_name'    => 'Cliente Teste',
                'description'      => 'Encomenda com override',
                'estimated_amount' => 180,
                'priority'         => 'medium',
                'items'            => [[
                    'product_id'            => $this->product->id,
                    'item_name'             => $this->product->name,
                    'quantity'              => 2,
                    'unit_price'            => 90,
                    'price_override_reason' => 'Acordo comercial',
                ]],
            ])
            ->assertRedirect();

        $order = Order::withoutGlobalScopes()->firstOrFail();

        $audit = SaleAdjustmentAudit::withoutGlobalScopes()
            ->where('source_type', SaleAdjustmentAudit::SOURCE_ORDER)
            ->where('source_id', $order->id)
            ->first();

        $this->assertNotNull($audit, 'Esperava uma linha de auditoria para o override da encomenda.');
        $this->assertSame(SaleAdjustmentAudit::TYPE_PRICE_OVERRIDE, $audit->type);
        $this->assertSame($this->product->id, $audit->product_id);
        $this->assertEquals(100.0, (float) $audit->authorized_value);
        $this->assertEquals(90.0, (float) $audit->applied_value);
        $this->assertSame('Acordo comercial', $audit->reason);
    }

    public function test_order_at_authorized_price_writes_no_audit_row(): void
    {
        $this->actingAs($this->managerWithOverride())
            ->post(route('orders.store'), [
                'customer_name'    => 'Cliente Teste',
                'description'      => 'Encomenda sem override',
                'estimated_amount' => 200,
                'priority'         => 'medium',
                'items'            => [[
                    'product_id' => $this->product->id,
                    'item_name'  => $this->product->name,
                    'quantity'   => 2,
                    'unit_price' => 100,
                ]],
            ])
            ->assertRedirect();

        $this->assertSame(0, SaleAdjustmentAudit::withoutGlobalScopes()
            ->where('source_type', SaleAdjustmentAudit::SOURCE_ORDER)->count());
    }
}
