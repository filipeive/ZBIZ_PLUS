<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Quotation;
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
 * 2.4.5: o servidor é a autoridade de preço/desconto também nas cotações.
 * O preço autorizado é o preço efectivo do produto; um preço diferente exige
 * override_price + motivo; descontos exigem apply_discount e não excedem a linha.
 */
class QuotationPricingAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Loja Cot', 'slug' => 'loja-cot', 'business_type' => 'retail', 'status' => 'active']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'LC', 'is_main' => true, 'is_active' => true]);
        $plan = Plan::create(['name' => 'Pro', 'slug' => 'pro-cot', 'monthly_price' => 1, 'features' => ['sales'], 'is_active' => true, 'max_users' => 0]);
        Subscription::create(['tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);

        // selling_price 100, sem promoção → preço autorizado 100.00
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
            'name' => 'Caixa', 'email' => 'caixa@cot.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    private function setCashierPermissions(array $permissions): void
    {
        $known = array_keys(config('auth_permissions.all_permissions'));
        $this->tenant->forceFill([
            'settings' => array_merge($this->tenant->settings ?? [], [
                'role_permissions' => ['cashier' => array_values($permissions), '_known' => $known],
            ]),
        ])->save();
        Cache::flush();
    }

    private function payload(array $itemOverrides = []): array
    {
        return [
            'customer_name' => 'Cliente Teste',
            'date'          => now()->toDateString(),
            'tax_regime'    => 'exempt',
            'items'         => [array_merge([
                'product_id' => $this->product->id,
                'item_name'  => $this->product->name,
                'quantity'   => 2,
                'unit_price' => 100,
                'discount'   => 0,
            ], $itemOverrides)],
        ];
    }

    public function test_cashier_cannot_set_a_price_different_from_the_authorized_one(): void
    {
        $this->actingAs($this->cashier())
            ->post(route('quotations.store'), $this->payload(['unit_price' => 90]))
            ->assertSessionHasErrors('items.0.unit_price');

        $this->assertSame(0, Quotation::withoutGlobalScopes()->count());
    }

    public function test_cashier_can_create_a_quotation_at_the_authorized_price(): void
    {
        $this->actingAs($this->cashier())
            ->post(route('quotations.store'), $this->payload(['unit_price' => 100]))
            ->assertRedirect();

        $this->assertSame(1, Quotation::withoutGlobalScopes()->count());
        $item = Quotation::withoutGlobalScopes()->first()->items()->withoutGlobalScopes()->first();
        $this->assertEquals(100.0, (float) $item->unit_price);
    }

    public function test_user_with_override_price_can_set_a_different_price_with_reason(): void
    {
        $this->setCashierPermissions(array_merge(config('auth_permissions.role_permissions.cashier'), ['override_price']));

        $this->actingAs($this->cashier())
            ->post(route('quotations.store'), $this->payload([
                'unit_price' => 90,
                'price_override_reason' => 'Acordo comercial',
            ]))
            ->assertRedirect();

        $item = Quotation::withoutGlobalScopes()->first()->items()->withoutGlobalScopes()->first();
        $this->assertEquals(90.0, (float) $item->unit_price);
    }

    public function test_override_price_without_reason_is_rejected(): void
    {
        $this->setCashierPermissions(array_merge(config('auth_permissions.role_permissions.cashier'), ['override_price']));

        $this->actingAs($this->cashier())
            ->post(route('quotations.store'), $this->payload(['unit_price' => 90]))
            ->assertSessionHasErrors('items.0.price_override_reason');

        $this->assertSame(0, Quotation::withoutGlobalScopes()->count());
    }

    public function test_discount_requires_apply_discount_permission(): void
    {
        $this->setCashierPermissions(array_values(array_diff(config('auth_permissions.role_permissions.cashier'), ['apply_discount'])));

        $this->actingAs($this->cashier())
            ->post(route('quotations.store'), $this->payload(['unit_price' => 100, 'discount' => 5]))
            ->assertSessionHasErrors('items.0.discount');

        $this->assertSame(0, Quotation::withoutGlobalScopes()->count());
    }

    public function test_line_discount_cannot_exceed_the_line_total(): void
    {
        // cashier tem apply_discount por omissão; 2 × 100 = 200 de linha, desconto 250 excede.
        $this->actingAs($this->cashier())
            ->post(route('quotations.store'), $this->payload(['unit_price' => 100, 'discount' => 250]))
            ->assertSessionHasErrors('items.0.discount');

        $this->assertSame(0, Quotation::withoutGlobalScopes()->count());
    }
}
