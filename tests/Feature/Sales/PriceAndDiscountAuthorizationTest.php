<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\CashShift;
use App\Models\FinancialAccount;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleAdjustmentAudit;
use App\Models\SaleItem;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Services\PermissionService;
use App\Services\Sales\SalePricingService;
use App\Services\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Workstream C1/C2: o servidor é a autoridade do preço e do desconto.
 *
 * - Preço diferente do preço efectivo (promoção incluída) exige override_price e fica auditado.
 * - Descontos exigem apply_discount, nunca excedem a linha/subtotal e ficam auditados.
 * - Cobre POS online, sincronização offline, API v1, venda manual e desconto pós-venda,
 *   com dois tenants para garantir que auditorias e permissões não se cruzam.
 */
class PriceAndDiscountAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Branch $branchB;
    protected User $cashierA;
    protected User $managerA;
    protected User $adminA;
    protected User $cashierB;
    protected Product $productA;   // 100.00 MT
    protected Product $promoA;     // 80.00 MT, promoção a 60.00
    protected Product $cheapA;     // 33.33 MT
    protected Product $productB;   // tenant B

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PlanSeeder::class);
        $plan = Plan::where('slug', 'pro')->firstOrFail();

        $cashierRole = Role::firstOrCreate(['name' => 'cashier'], ['guard_name' => 'web']);
        $managerRole = Role::firstOrCreate(['name' => 'manager'], ['guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);

        [$this->tenantA, $this->branchA] = $this->makeTenant('Loja A', 'precos-a', $plan);
        [$this->tenantB, $this->branchB] = $this->makeTenant('Loja B', 'precos-b', $plan);

        $this->cashierA = $this->makeUser($this->tenantA, $this->branchA, $cashierRole, 'caixa.a@precos.test');
        $this->managerA = $this->makeUser($this->tenantA, $this->branchA, $managerRole, 'gerente.a@precos.test');
        $this->adminA = $this->makeUser($this->tenantA, $this->branchA, $adminRole, 'admin.a@precos.test');
        $this->cashierB = $this->makeUser($this->tenantB, $this->branchB, $cashierRole, 'caixa.b@precos.test');

        $this->productA = $this->makeProduct($this->tenantA, $this->branchA, 'Arroz 5kg', '100.00');
        $this->promoA = $this->makeProduct($this->tenantA, $this->branchA, 'Óleo 1L', '80.00', [
            'is_on_promotion' => true,
            'promotional_price' => 60.00,
            'promotion_ends_at' => now()->addWeek(),
        ]);
        $this->cheapA = $this->makeProduct($this->tenantA, $this->branchA, 'Sabão', '33.33');
        $this->productB = $this->makeProduct($this->tenantB, $this->branchB, 'Arroz 5kg', '100.00');

        Cache::flush();
        $this->useTenant($this->tenantA, $this->branchA);
    }

    // ------------------------------------------------------------------ helpers

    private function makeTenant(string $name, string $slug, Plan $plan): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'business_type' => 'retail', 'status' => 'active']);
        app(SubscriptionService::class)->startTrial($tenant, $plan);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Sede', 'code' => strtoupper($slug), 'is_main' => true, 'is_active' => true]);

        FinancialAccount::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Caixa ' . $name,
            'slug' => 'caixa-principal', 'type' => 'cash', 'current_balance' => 0, 'is_active' => true,
        ]);

        return [$tenant, $branch];
    }

    private function makeUser(Tenant $tenant, Branch $branch, Role $role, string $email): User
    {
        $user = User::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'role_id' => $role->id,
            'name' => ucfirst($role->name) . ' ' . $tenant->name, 'email' => $email,
            'password' => bcrypt('password'), 'is_active' => true,
        ]);

        CashShift::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'user_id' => $user->id,
            'financial_account_id' => FinancialAccount::withoutGlobalScopes()->where('tenant_id', $tenant->id)->value('id'),
            'opened_at' => now(), 'opening_balance' => 0, 'status' => 'open',
        ]);

        return $user;
    }

    private function makeProduct(Tenant $tenant, Branch $branch, string $name, string $price, array $extra = []): Product
    {
        $product = Product::withoutGlobalScopes()->create(array_merge([
            'tenant_id' => $tenant->id, 'name' => $name, 'type' => 'product',
            'purchase_price' => 10.00, 'selling_price' => $price, 'stock_quantity' => 50, 'is_active' => true,
        ], $extra));

        ProductBranch::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'product_id' => $product->id, 'branch_id' => $branch->id,
            'stock_quantity' => 50, 'min_stock_level' => 1,
        ]);

        return $product;
    }

    private function useTenant(Tenant $tenant, Branch $branch): void
    {
        app(TenantContext::class)->setTenant($tenant)->setBranch($branch);
    }

    private function setTenantSettings(Tenant $tenant, array $settings): void
    {
        $tenant->forceFill(['settings' => array_merge($tenant->settings ?? [], $settings)])->save();
        Cache::flush();
    }

    private function posPayload(array $items, array $extra = []): array
    {
        return array_merge([
            'customer_name' => 'Cliente Balcão',
            'items' => $items,
            'discount_amount' => 0,
            'payment_method' => 'cash',
            'amount_paid' => 10000,
        ], $extra);
    }

    private function item(Product $product, $price, $qty = 1, array $extra = []): array
    {
        return array_merge(['product_id' => $product->id, 'quantity' => $qty, 'unit_price' => $price, 'discount' => 0], $extra);
    }

    private function salesCount(Tenant $tenant): int
    {
        return Sale::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count();
    }

    private function branchStock(Product $product): float
    {
        return (float) ProductBranch::withoutGlobalScopes()->where('product_id', $product->id)->value('stock_quantity');
    }

    // ------------------------------------------------------------- C1: POS online

    public function test_cashier_cannot_lower_price_through_pos_http(): void
    {
        $this->actingAs($this->cashierA);

        $response = $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 1.00, 2)]));

        $response->assertUnprocessable()->assertJsonValidationErrors('items.0.unit_price');
        $this->assertStringContainsString('preço autorizado (100.00 MT)', $response->json('errors')['items.0.unit_price'][0]);
        $this->assertSame(0, $this->salesCount($this->tenantA));
        $this->assertSame(50.0, $this->branchStock($this->productA));
        $this->assertSame(0, SaleAdjustmentAudit::withoutGlobalScopes()->count());
    }

    public function test_cashier_cannot_raise_price_either(): void
    {
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 150.00)]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.unit_price');

        $this->assertSame(0, $this->salesCount($this->tenantA));
    }

    public function test_active_promotion_price_is_accepted_and_table_price_is_not_forced(): void
    {
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->promoA, 60.00, 2)]))->assertOk();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $this->assertEquals(120.00, (float) $sale->total_amount);
        $this->assertEquals(60.00, (float) SaleItem::where('sale_id', $sale->id)->value('unit_price'));
        $this->assertSame(0, SaleAdjustmentAudit::withoutGlobalScopes()->count());

        // Com promoção activa, o preço de tabela (80) já não é o preço autorizado.
        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->promoA, 80.00)]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.unit_price');
    }

    public function test_manager_with_override_price_can_change_price_and_it_is_audited(): void
    {
        $this->actingAs($this->managerA);

        $this->postJson('/pos/sale', $this->posPayload([
            $this->item($this->productA, 90.00, 2, ['price_override_reason' => 'Cliente habitual']),
        ]))->assertOk();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $this->assertEquals(180.00, (float) $sale->total_amount);

        $audit = SaleAdjustmentAudit::withoutGlobalScopes()->sole();
        $this->assertSame(SaleAdjustmentAudit::TYPE_PRICE_OVERRIDE, $audit->type);
        $this->assertSame('pos', $audit->channel);
        $this->assertSame($this->tenantA->id, (int) $audit->tenant_id);
        $this->assertSame($this->managerA->id, (int) $audit->user_id);
        $this->assertSame($sale->id, (int) $audit->sale_id);
        $this->assertSame($this->productA->id, (int) $audit->product_id);
        $this->assertEquals('100.00', $audit->authorized_value);
        $this->assertEquals('90.00', $audit->applied_value);
        $this->assertEquals('-10.00', $audit->amount);
        $this->assertSame('Cliente habitual', $audit->reason);
    }

    public function test_override_price_granted_to_cashier_by_tenant_is_honoured(): void
    {
        $known = array_keys(config('auth_permissions.all_permissions'));
        $cashierPerms = array_merge(config('auth_permissions.role_permissions.cashier'), ['override_price']);
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['cashier' => $cashierPerms, '_known' => $known]]);

        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 95.00, 1, ['price_override_reason' => 'Acordo comercial'])]))->assertOk();

        $this->assertSame(1, SaleAdjustmentAudit::withoutGlobalScopes()->where('type', 'price_override')->count());
    }

    public function test_line_total_uses_exact_decimal_arithmetic(): void
    {
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->cheapA, 33.33, 3)]))->assertOk();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $this->assertSame('99.99', number_format((float) $sale->total_amount, 2, '.', ''));
        $this->assertSame('99.99', number_format((float) SaleItem::where('sale_id', $sale->id)->value('total_price'), 2, '.', ''));
    }

    public function test_pricing_service_money_helpers_are_decimal_safe(): void
    {
        $this->assertSame('0.30', SalePricingService::add('0.1', '0.2'));
        $this->assertSame('1.01', SalePricingService::money('1.005'));
        $this->assertSame('-1.01', SalePricingService::money('-1.005'));
        $this->assertSame('99.99', SalePricingService::lineGross('33.33', '3.000'));
        $this->assertSame('0.00', SalePricingService::money('-0.001'));
    }

    // ------------------------------------------------------------- C2: POS online

    public function test_cashier_without_apply_discount_cannot_discount(): void
    {
        $known = array_keys(config('auth_permissions.all_permissions'));
        $withoutDiscount = array_values(array_diff(config('auth_permissions.role_permissions.cashier'), ['apply_discount']));
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['cashier' => $withoutDiscount, '_known' => $known]]);

        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 100.00)], ['discount_amount' => 10]))
            ->assertUnprocessable()->assertJsonValidationErrors('discount_amount');

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 100.00, 1, ['discount' => 5])]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.discount');

        $this->assertSame(0, $this->salesCount($this->tenantA));

        // Sem desconto continua a vender normalmente.
        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 100.00)]))->assertOk();
    }

    public function test_line_discount_greater_than_line_is_rejected_even_for_admin(): void
    {
        $this->actingAs($this->adminA);

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 100.00, 2, ['discount' => 200.01])]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.discount');

        $this->assertSame(0, $this->salesCount($this->tenantA));
        $this->assertSame(50.0, $this->branchStock($this->productA));
    }

    public function test_sale_discount_that_would_make_total_negative_is_rejected(): void
    {
        $this->actingAs($this->managerA);

        $this->postJson('/pos/sale', $this->posPayload(
            [$this->item($this->productA, 100.00, 1, ['discount' => 20])],
            ['discount_amount' => 80.01]
        ))->assertUnprocessable()->assertJsonValidationErrors('discount_amount');

        $this->assertSame(0, $this->salesCount($this->tenantA));
    }

    public function test_full_discount_up_to_subtotal_is_allowed_without_arbitrary_cap(): void
    {
        $this->actingAs($this->managerA);

        $this->postJson('/pos/sale', $this->posPayload(
            [$this->item($this->productA, 100.00, 1, ['discount' => 20])],
            ['discount_amount' => 80.00, 'discount_reason' => 'Oferta']
        ))->assertOk();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $this->assertEquals(0.00, (float) $sale->total_amount);
        $this->assertGreaterThanOrEqual(0, (float) $sale->total_amount);
    }

    public function test_discounts_are_audited_with_user_tenant_and_values(): void
    {
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posPayload(
            [$this->item($this->productA, 100.00, 2, ['discount' => 15, 'discount_reason' => 'Embalagem danificada'])],
            ['discount_amount' => 5, 'discount_reason' => 'Arredondamento']
        ))->assertOk();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();

        $line = SaleAdjustmentAudit::withoutGlobalScopes()->where('type', 'line_discount')->sole();
        $this->assertSame($this->cashierA->id, (int) $line->user_id);
        $this->assertSame($this->tenantA->id, (int) $line->tenant_id);
        $this->assertSame($sale->id, (int) $line->sale_id);
        $this->assertEquals('200.00', $line->authorized_value);
        $this->assertEquals('185.00', $line->applied_value);
        $this->assertEquals('15.00', $line->amount);
        $this->assertSame('Embalagem danificada', $line->reason);

        $global = SaleAdjustmentAudit::withoutGlobalScopes()->where('type', 'sale_discount')->sole();
        $this->assertEquals('185.00', $global->authorized_value);
        $this->assertEquals('180.00', $global->applied_value);
        $this->assertEquals('5.00', $global->amount);
        $this->assertSame('Arredondamento', $global->reason);
    }

    public function test_tenant_discount_switch_off_blocks_pos_discounts_even_for_admin(): void
    {
        $this->setTenantSettings($this->tenantA, ['allow_discount' => '0']);
        $this->actingAs($this->adminA);

        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 100.00)], ['discount_amount' => 1]))
            ->assertUnprocessable()->assertJsonValidationErrors('discount_amount');

        $this->assertSame(0, $this->salesCount($this->tenantA));
    }

    // ------------------------------------------------------- permissões (compat.)

    public function test_legacy_tenant_customisation_without_known_keeps_new_default_permissions(): void
    {
        // Personalização gravada antes de apply_discount existir: o caixa mantém o comportamento anterior.
        $legacy = array_values(array_diff(config('auth_permissions.role_permissions.cashier'), ['apply_discount']));
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['cashier' => $legacy]]);

        $this->assertTrue((new PermissionService($this->cashierA->fresh()))->hasPermission('apply_discount'));
        $this->assertFalse((new PermissionService($this->cashierA->fresh()))->hasPermission('override_price'));
    }

    public function test_customisation_that_knew_the_permission_and_unchecked_it_removes_it(): void
    {
        $known = array_keys(config('auth_permissions.all_permissions'));
        $without = array_values(array_diff(config('auth_permissions.role_permissions.cashier'), ['apply_discount']));
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['cashier' => $without, '_known' => $known]]);

        $this->assertFalse((new PermissionService($this->cashierA->fresh()))->hasPermission('apply_discount'));
        // O outro tenant mantém os valores por defeito.
        $this->assertTrue((new PermissionService($this->cashierB->fresh()))->hasPermission('apply_discount'));
    }

    // --------------------------------------------------------------- offline

    public function test_offline_sale_with_stale_price_is_not_synced_and_nothing_is_created(): void
    {
        $this->actingAs($this->cashierA);

        $response = $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posPayload([$this->item($this->productA, 90.00)], ['offline_id' => 'off-stale']),
            $this->posPayload([$this->item($this->productA, 100.00)], ['offline_id' => 'off-ok']),
        ]]);

        // C4: rejeição devolve 422; o resultado por venda permite ao POS manter a rejeitada na fila.
        $response->assertStatus(422);
        $results = collect($response->json('results'))->keyBy('offline_id');
        $this->assertFalse($results['off-stale']['synced']);
        $this->assertStringContainsString('não corresponde ao preço autorizado', $results['off-stale']['error']);
        $this->assertTrue($results['off-ok']['synced']);

        $this->assertSame(1, $this->salesCount($this->tenantA));
        $this->assertSame(49.0, $this->branchStock($this->productA));
    }

    public function test_offline_override_by_manager_is_audited_with_offline_channel(): void
    {
        $this->actingAs($this->managerA);

        $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posPayload([$this->item($this->productA, 90.00, 1, ['price_override_reason' => 'Preço do dia'])], ['offline_id' => 'off-mgr']),
        ]])->assertOk()->assertJsonPath('results.0.synced', true);

        $this->assertSame('pos_offline', SaleAdjustmentAudit::withoutGlobalScopes()->sole()->channel);
    }

    // ------------------------------------------------------------------ API v1

    public function test_api_rejects_manipulated_price_and_uses_authorised_price_when_omitted(): void
    {
        Sanctum::actingAs($this->cashierA);

        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.unit_price');
        $this->assertSame(0, $this->salesCount($this->tenantA));

        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 2]],
        ])->assertSuccessful();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $this->assertEquals(200.00, (float) $sale->total_amount);
    }

    public function test_api_discount_requires_apply_discount_and_cannot_exceed_subtotal(): void
    {
        Sanctum::actingAs($this->managerA);
        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1]],
        ])->assertSuccessful();
        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();

        $this->patchJson("/api/v1/sales/{$sale->id}/discount", ['discount_amount' => 100.01])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_amount');
        $this->assertEquals(100.00, (float) $sale->fresh()->total_amount);

        $this->patchJson("/api/v1/sales/{$sale->id}/discount", ['discount_amount' => 10])->assertOk();
        $this->assertEquals(90.00, (float) $sale->fresh()->total_amount);
        $this->assertSame('api', SaleAdjustmentAudit::withoutGlobalScopes()->where('type', 'sale_discount')->sole()->channel);

        // Gerente sem apply_discount (personalização do tenant) é recusado.
        $known = array_keys(config('auth_permissions.all_permissions'));
        $without = array_values(array_diff(config('auth_permissions.role_permissions.manager'), ['apply_discount']));
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['manager' => $without, '_known' => $known]]);

        $this->patchJson("/api/v1/sales/{$sale->id}/discount", ['discount_amount' => 5])->assertForbidden();
        $this->assertEquals(90.00, (float) $sale->fresh()->total_amount);
    }

    // ------------------------------------------------------------ venda manual

    private function manualPayload(array $items, array $extra = []): array
    {
        return array_merge([
            // Sem customer_phone nem notes: campos opcionais (antes davam erro).
            'customer_name' => 'Cliente Manual',
            'payment_method' => 'cash',
            'amount_paid' => 10000,
            'items' => json_encode($items),
        ], $extra);
    }

    public function test_manual_sale_price_change_requires_override_price(): void
    {
        $this->actingAs($this->cashierA);

        $this->post('/sales', $this->manualPayload([['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 50]]))
            ->assertSessionHasErrors('items.0.unit_price');
        $this->assertSame(0, $this->salesCount($this->tenantA));

        $this->actingAs($this->managerA);
        $this->post('/sales', $this->manualPayload([[
            'product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 50, 'price_override_reason' => 'Fim de stock',
        ]]))->assertSessionHasNoErrors();

        $this->assertSame(1, $this->salesCount($this->tenantA));
        $audit = SaleAdjustmentAudit::withoutGlobalScopes()->sole();
        $this->assertSame('manual', $audit->channel);
        $this->assertSame($this->managerA->id, (int) $audit->user_id);
        $this->assertEquals('100.00', $audit->authorized_value);
        $this->assertEquals('50.00', $audit->applied_value);
        $this->assertSame('Fim de stock', $audit->reason);
    }

    public function test_manual_sale_general_discount_requires_apply_discount_and_is_capped(): void
    {
        $known = array_keys(config('auth_permissions.all_permissions'));
        $without = array_values(array_diff(config('auth_permissions.role_permissions.cashier'), ['apply_discount']));
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['cashier' => $without, '_known' => $known]]);

        $this->actingAs($this->cashierA);
        $this->post('/sales', $this->manualPayload(
            [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100]],
            ['general_discount' => 10, 'general_discount_type' => 'fixed']
        ))->assertSessionHasErrors('general_discount');
        $this->assertSame(0, $this->salesCount($this->tenantA));

        $this->actingAs($this->managerA);
        $this->post('/sales', $this->manualPayload(
            [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100]],
            ['general_discount' => 100.01, 'general_discount_type' => 'fixed']
        ))->assertSessionHasErrors('general_discount');
        $this->assertSame(0, $this->salesCount($this->tenantA));
    }

    // -------------------------------------------------------------- pós-venda

    private function manualSaleByManager(): Sale
    {
        $this->actingAs($this->managerA);
        $this->post('/sales', $this->manualPayload([['product_id' => $this->productA->id, 'quantity' => 2, 'unit_price' => 100]]))
            ->assertSessionHasNoErrors();

        return Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->latest('id')->firstOrFail();
    }

    public function test_post_sale_item_discount_above_line_is_rejected_and_valid_one_is_audited(): void
    {
        $sale = $this->manualSaleByManager();
        $item = SaleItem::where('sale_id', $sale->id)->firstOrFail();

        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 200.01, 'discount_type' => 'fixed', 'item_id' => $item->id])
            ->assertSessionHas('error');
        $this->assertEquals(0.0, (float) $item->fresh()->discount_amount);
        $this->assertEquals(200.00, (float) $sale->fresh()->total_amount);

        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 150, 'discount_type' => 'percentage'])
            ->assertSessionHas('error');

        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 30, 'discount_type' => 'fixed', 'item_id' => $item->id, 'discount_reason' => 'Defeito'])
            ->assertSessionHas('success');
        $this->assertEquals(170.00, (float) $sale->fresh()->total_amount);

        $audit = SaleAdjustmentAudit::withoutGlobalScopes()->where('channel', 'post_sale')->sole();
        $this->assertSame('line_discount', $audit->type);
        $this->assertEquals('200.00', $audit->authorized_value);
        $this->assertEquals('170.00', $audit->applied_value);
        $this->assertEquals('30.00', $audit->amount);

        // Desconto geral acima do valor ainda não descontado: recusado, sem limitação silenciosa.
        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 170.01, 'discount_type' => 'fixed'])
            ->assertSessionHas('error');
        $this->assertEquals(170.00, (float) $sale->fresh()->total_amount);
    }

    public function test_post_sale_discount_requires_apply_discount(): void
    {
        $sale = $this->manualSaleByManager();

        $known = array_keys(config('auth_permissions.all_permissions'));
        $without = array_values(array_diff(config('auth_permissions.role_permissions.manager'), ['apply_discount']));
        $this->setTenantSettings($this->tenantA, ['role_permissions' => ['manager' => $without, '_known' => $known]]);

        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 10, 'discount_type' => 'fixed']);
        $this->assertEquals(200.00, (float) $sale->fresh()->total_amount);
        $this->assertSame(0, SaleAdjustmentAudit::withoutGlobalScopes()->count());
    }

    public function test_post_sale_discount_refuses_legacy_sale_without_original_price(): void
    {
        $sale = $this->manualSaleByManager();
        // Simula uma venda POS antiga: original_unit_price = 0.
        SaleItem::where('sale_id', $sale->id)->update(['original_unit_price' => 0]);

        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 10, 'discount_type' => 'fixed'])
            ->assertSessionHas('error');

        $this->assertEquals(200.00, (float) $sale->fresh()->total_amount);
        $this->assertEquals(200.00, (float) $sale->fresh()->subtotal);
    }

    public function test_post_sale_discount_refuses_pos_sale_with_undistributed_global_discount(): void
    {
        $this->actingAs($this->managerA);
        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 100.00)], ['discount_amount' => 10]))->assertOk();
        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->firstOrFail();
        $totalBefore = (float) $sale->total_amount;

        $this->post("/sales/{$sale->id}/discount/apply", ['discount_value' => 5, 'discount_type' => 'fixed'])
            ->assertSessionHas('error');

        $this->assertEquals($totalBefore, (float) $sale->fresh()->total_amount);
    }

    // ------------------------------------------------------- isolamento tenant

    public function test_audit_records_are_isolated_per_tenant(): void
    {
        $this->actingAs($this->managerA);
        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 90.00, 1, ['price_override_reason' => 'Cliente VIP'])]))->assertOk();

        $this->useTenant($this->tenantB, $this->branchB);
        $this->actingAs($this->cashierB);
        $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productB, 90.00)]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.unit_price');

        $this->assertSame(0, SaleAdjustmentAudit::count(), 'Tenant B não vê auditorias do tenant A');
        $this->assertSame(1, SaleAdjustmentAudit::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->count());
        $this->assertSame(0, $this->salesCount($this->tenantB));
    }

    // --------------------------------------------- C1/C2 fecho: motivo obrigatório

    public function test_price_override_without_reason_is_rejected_on_every_channel(): void
    {
        $this->actingAs($this->managerA);

        foreach (['', '   '] as $blank) {
            $this->postJson('/pos/sale', $this->posPayload([$this->item($this->productA, 90.00, 1, ['price_override_reason' => $blank])]))
                ->assertUnprocessable()->assertJsonValidationErrors('items.0.price_override_reason');
        }

        $offline = $this->postJson('/pos/sync-offline', ['sales' => [
            $this->posPayload([$this->item($this->productA, 90.00)], ['offline_id' => 'off-noreason']),
        ]]);
        $offline->assertStatus(422)->assertJsonPath('results.0.synced', false);
        $this->assertStringContainsString('motivo', $offline->json('results.0.error'));

        $this->post('/sales', $this->manualPayload([['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 50]]))
            ->assertSessionHasErrors('items.0.price_override_reason');

        Sanctum::actingAs($this->managerA);
        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 90]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.price_override_reason');

        $this->assertSame(0, $this->salesCount($this->tenantA));
        $this->assertSame(0, SaleAdjustmentAudit::withoutGlobalScopes()->count());
        $this->assertSame(50.0, $this->branchStock($this->productA));
    }

    public function test_api_override_with_reason_is_audited(): void
    {
        Sanctum::actingAs($this->managerA);
        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 90, 'price_override_reason' => 'Negociado']],
        ])->assertSuccessful();

        $audit = SaleAdjustmentAudit::withoutGlobalScopes()->sole();
        $this->assertSame('api', $audit->channel);
        $this->assertSame('Negociado', $audit->reason);
    }

    // ------------------------------------- C1/C2 fecho: venda manual em decimal

    public function test_manual_sale_without_optional_phone_and_notes_succeeds(): void
    {
        $this->actingAs($this->cashierA);

        $this->post('/sales', $this->manualPayload([['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100]]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->sole();
        $this->assertNull($sale->customer_phone);
        $this->assertEquals(100.00, (float) $sale->total_amount);
    }

    private function assertSaleConsistent(Sale $sale): void
    {
        $items = SaleItem::where('sale_id', $sale->id)->get();
        $sumTotals = '0.00';
        $sumDiscounts = '0.00';
        foreach ($items as $item) {
            $sumTotals = SalePricingService::add($sumTotals, SalePricingService::money($item->total_price));
            $sumDiscounts = SalePricingService::add($sumDiscounts, SalePricingService::money($item->discount_amount));
            $this->assertGreaterThanOrEqual(0, (float) $item->total_price);
        }

        $this->assertSame(SalePricingService::money($sale->total_amount), $sumTotals, 'Soma das linhas = total da venda');
        $this->assertSame(SalePricingService::money($sale->discount_amount), $sumDiscounts, 'Soma dos descontos das linhas = desconto da venda');
        $this->assertSame(
            SalePricingService::money($sale->total_amount),
            SalePricingService::sub(SalePricingService::money($sale->subtotal), SalePricingService::money($sale->discount_amount))
        );
    }

    public function test_manual_general_discount_distribution_preserves_total_to_the_cent(): void
    {
        $this->actingAs($this->managerA);

        // Subtotal 3 × 33,33 + 100 + 60 (promoção) = 259,99; desconto fixo 10,00 em 3 linhas.
        $this->post('/sales', $this->manualPayload([
            ['product_id' => $this->cheapA->id, 'quantity' => 3, 'unit_price' => 33.33],
            ['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100],
            ['product_id' => $this->promoA->id, 'quantity' => 1, 'unit_price' => 60],
        ], ['general_discount' => 10, 'general_discount_type' => 'fixed']))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->sole();
        $this->assertSame('249.99', SalePricingService::money($sale->total_amount));
        $this->assertSaleConsistent($sale);
    }

    public function test_manual_general_discount_residual_cent_is_not_lost(): void
    {
        $this->actingAs($this->managerA);

        // Com float, 1,00 repartido por 33,33 / 100 / 80(60) dava 0,16 + 0,47 + 0,38 = 1,01.
        $this->post('/sales', $this->manualPayload([
            ['product_id' => $this->cheapA->id, 'quantity' => 1, 'unit_price' => 33.33],
            ['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100],
            ['product_id' => $this->promoA->id, 'quantity' => 1, 'unit_price' => 60],
        ], ['general_discount' => 1, 'general_discount_type' => 'fixed']))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->sole();
        $this->assertSame('213.33', SalePricingService::money($sale->subtotal));
        $this->assertSame('21.00', SalePricingService::money($sale->discount_amount));
        $this->assertSame('192.33', SalePricingService::money($sale->total_amount));
        $this->assertSaleConsistent($sale);
    }

    public function test_manual_percentage_discount_with_item_override_is_exact(): void
    {
        $this->actingAs($this->managerA);

        // Linha 1 com preço reduzido (desconto de item), mais 7% de desconto geral.
        $this->post('/sales', $this->manualPayload([
            ['product_id' => $this->productA->id, 'quantity' => 3, 'unit_price' => 99.99, 'price_override_reason' => 'Arredondamento'],
            ['product_id' => $this->cheapA->id, 'quantity' => 1, 'unit_price' => 33.33],
        ], ['general_discount' => 7, 'general_discount_type' => 'percentage']))->assertSessionHasNoErrors();

        $sale = Sale::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->sole();
        // Subtotal (tabela) 333,33; desconto de item 0,03; geral 7% × 333,33 = 23,33.
        $this->assertSame('333.33', SalePricingService::money($sale->subtotal));
        $this->assertSame('23.36', SalePricingService::money($sale->discount_amount));
        $this->assertSame('309.97', SalePricingService::money($sale->total_amount));
        $this->assertSaleConsistent($sale);
    }

    public function test_allocate_distributes_cents_exactly_and_never_exceeds_a_line(): void
    {
        $shares = SalePricingService::allocate('0.05', ['0.01', '0.01', '0.01', '0.01', '0.01']);
        $this->assertSame(['0.01', '0.01', '0.01', '0.01', '0.01'], $shares);

        $shares = SalePricingService::allocate('10.00', ['33.33', '33.33', '33.34']);
        $this->assertSame('10.00', array_reduce($shares, fn ($c, $s) => SalePricingService::add($c, $s), '0.00'));
        $this->assertSame(['3.33', '3.33', '3.34'], $shares);

        $shares = SalePricingService::allocate('1.00', ['0.00', '3.00', '0.00']);
        $this->assertSame(['0.00', '1.00', '0.00'], $shares);

        $weights = ['0.07', '12.34', '999.99', '0.50'];
        $shares = SalePricingService::allocate('1012.90', $weights);
        foreach ($shares as $i => $share) {
            $this->assertLessThanOrEqual(0, SalePricingService::compare($share, $weights[$i]));
        }
        $this->assertSame('1012.90', array_reduce($shares, fn ($c, $s) => SalePricingService::add($c, $s), '0.00'));

        $this->expectException(\DomainException::class);
        SalePricingService::allocate('5.01', ['5.00']);
    }
}
