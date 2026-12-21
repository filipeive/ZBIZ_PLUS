<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * 2.4.5: o servidor é a autoridade de preço também nas encomendas (OrderController).
 * Linhas com produto usam o preço autorizado; um preço diferente exige override_price + motivo.
 */
class OrderPricingAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Loja Ord', 'slug' => 'loja-ord', 'business_type' => 'retail', 'status' => 'active']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'LO', 'is_main' => true, 'is_active' => true]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro-ord', 'monthly_price' => 1, 'features' => ['sales'], 'is_active' => true, 'max_users' => 0]);
        Subscription::create(['tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);

        $this->product = Product::withoutGlobalScopes()->create([
            'tenant_id' => $this->tenant->id, 'name' => 'Arroz 5kg', 'type' => 'product',
            'purchase_price' => 50.00, 'selling_price' => 100.00, 'stock_quantity' => 50, 'is_active' => true,
        ]);

        app(TenantContext::class)->setTenant($this->tenant)->setBranch($this->branch);
    }

    private function cashier(): User
    {
        $role = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);

        return User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'role_id' => $role->id,
            'name' => 'Caixa', 'email' => 'caixa@ord.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    private function grantOverrideToCashier(): void
    {
        $known = array_keys(config('auth_permissions.all_permissions'));
        $perms = array_merge(config('auth_permissions.role_permissions.cashier'), ['override_price']);
        $this->tenant->forceFill([
            'settings' => array_merge($this->tenant->settings ?? [], [
                'role_permissions' => ['cashier' => array_values($perms), '_known' => $known],
            ]),
        ])->save();
        Cache::flush();
    }

    private function payload(array $itemOverrides = [], array $extra = []): array
    {
        return array_merge([
            'customer_name'    => 'Cliente Teste',
            'description'      => 'Encomenda de teste',
            'estimated_amount' => 200,
            'priority'         => 'medium',
            'items'            => [array_merge([
                'product_id' => $this->product->id,
                'item_name'  => $this->product->name,
                'quantity'   => 2,
                'unit_price' => 100,
            ], $itemOverrides)],
        ], $extra);
    }

    public function test_cashier_cannot_set_a_price_different_from_the_authorized_one(): void
    {
        $this->actingAs($this->cashier())
            ->post(route('orders.store'), $this->payload(['unit_price' => 90]))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::withoutGlobalScopes()->count());
    }

    public function test_cashier_can_create_an_order_at_the_authorized_price(): void
    {
        $this->actingAs($this->cashier())
            ->post(route('orders.store'), $this->payload(['unit_price' => 100]))
            ->assertRedirect();

        $this->assertSame(1, Order::withoutGlobalScopes()->count());
        $item = Order::withoutGlobalScopes()->first()->items()->withoutGlobalScopes()->first();
        $this->assertEquals(100.0, (float) $item->unit_price);
    }

    public function test_user_with_override_price_can_set_a_different_price_with_reason(): void
    {
        $this->grantOverrideToCashier();

        $this->actingAs($this->cashier())
            ->post(route('orders.store'), $this->payload([
                'unit_price' => 90,
                'price_override_reason' => 'Acordo comercial',
            ]))
            ->assertRedirect();

        $item = Order::withoutGlobalScopes()->first()->items()->withoutGlobalScopes()->first();
        $this->assertEquals(90.0, (float) $item->unit_price);
    }

    public function test_override_price_without_reason_is_rejected(): void
    {
        $this->grantOverrideToCashier();

        $this->actingAs($this->cashier())
            ->post(route('orders.store'), $this->payload(['unit_price' => 90]))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::withoutGlobalScopes()->count());
    }
}
