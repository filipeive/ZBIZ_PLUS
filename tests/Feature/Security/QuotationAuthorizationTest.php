<?php

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Plan;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Sale;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QuotationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Loja Q', 'slug' => 'loja-q', 'business_type' => 'retail', 'status' => 'active']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Sede', 'code' => 'LQ', 'is_main' => true, 'is_active' => true]);
        $plan = Plan::create(['name' => 'P', 'slug' => 'p-q', 'monthly_price' => 1, 'features' => ['sales'], 'is_active' => true, 'max_users' => 0]);
        Subscription::create(['tenant_id' => $this->tenant->id, 'plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addYear()]);
    }

    private function user(string $role): User
    {
        $r = Role::firstOrCreate(['name' => $role], ['guard_name' => 'web']);

        return User::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'role_id' => $r->id,
            'name' => ucfirst($role), 'email' => $role.'@q.local', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
    }

    private function quotation(): Quotation
    {
        return Quotation::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'quotation_number' => 'COT-2026/0001',
            'customer_name' => 'Cliente', 'date' => now(), 'valid_until' => now()->addDays(15),
            'subtotal' => 100, 'discount_amount' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'total_amount' => 100,
            'tax_regime' => 'exempt', 'prices_include_tax' => true, 'status' => 'pending',
        ]);
    }

    public function test_stock_manager_without_sales_permissions_cannot_convert_quotation(): void
    {
        $q = $this->quotation();

        $this->actingAs($this->user('stock_manager'))
            ->post(route('quotations.convert', $q), ['invoice_type' => 'cash_invoice', 'payment_method' => 'cash'])
            ->assertSessionHasErrors('permission');

        $this->assertSame(0, Sale::withoutGlobalScopes()->count());
    }

    public function test_cashier_keeps_access_to_quotations(): void
    {
        $this->actingAs($this->user('cashier'))->get(route('quotations.index'))->assertOk();
    }

    public function test_quotation_cannot_be_converted_twice(): void
    {
        $q = $this->quotation();
        $admin = $this->user('admin');
        $payload = ['invoice_type' => 'cash_invoice', 'payment_method' => 'cash'];

        $this->actingAs($admin)->post(route('quotations.convert', $q), $payload)->assertRedirect();
        // Second submission with a stale model instance (simulates a double click).
        $this->actingAs($admin)->post(route('quotations.convert', $q), $payload);

        $this->assertSame(1, Sale::withoutGlobalScopes()->where('quotation_id', $q->id)->count());
    }
}
