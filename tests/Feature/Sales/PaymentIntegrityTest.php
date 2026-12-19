<?php

namespace Tests\Feature\Sales;

use App\Models\Debt;
use App\Models\FinancialTransaction;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * Workstream C3: integridade dos pagamentos de vendas em todos os canais.
 */
class PaymentIntegrityTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();
    }

    // ------------------------------------------------------------------ POS

    public function test_pos_rejects_insufficient_cash_payment_without_side_effects(): void
    {
        $this->actingAs($this->cashierA);

        $response = $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 2, ['amount_paid' => 199.99]));

        $response->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        $this->assertStringContainsString('Pagamento insuficiente', $response->json('errors.amount_paid.0'));
        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
        $this->assertSame(50.0, $this->productStock($this->productA));
        $this->assertSame(0, $this->activeSaleTransactions()->count());
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_pos_no_longer_silently_raises_electronic_payments(): void
    {
        $this->actingAs($this->cashierA);

        foreach (['mpesa', 'emola', 'card', 'split'] as $method) {
            $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => $method, 'amount_paid' => 1]))
                ->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        }

        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
    }

    public function test_pos_change_is_computed_on_server_with_decimal_precision(): void
    {
        $this->actingAs($this->managerA);

        $this->postJson('/pos/sale', $this->posSale($this->productA, 99.99, 1, [
            'amount_paid' => 100,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 99.99, 'discount' => 0, 'price_override_reason' => 'Arredondar']],
        ]))->assertOk();

        $sale = $this->salesOf($this->tenantA)->sole();
        $this->assertSame('100.00', number_format((float) $sale->amount_paid, 2, '.', ''));
        $this->assertSame('0.01', number_format((float) $sale->change_amount, 2, '.', ''));
        // O razão regista o total da venda (não o valor entregue).
        $this->assertSame('99.99', $this->balance($this->cashA));
    }

    public function test_pos_mobile_money_goes_to_own_tenant_wallet(): void
    {
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => 'mpesa']))->assertOk();

        $this->assertSame('100.00', $this->balance($this->walletA));
        $this->assertSame('0.00', $this->balance($this->walletB));
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_credit_entry_cannot_exceed_total_and_valid_credit_creates_debt_without_receipt(): void
    {
        $this->actingAs($this->cashierA);

        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => 'credit', 'customer_name' => 'João', 'amount_paid' => 100.01]))
            ->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        $this->assertSame(0, $this->salesOf($this->tenantA)->count());

        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => 'credit', 'customer_name' => 'João', 'amount_paid' => 0]))
            ->assertOk();

        $sale = $this->salesOf($this->tenantA)->sole();
        $this->assertSame(0, $this->activeSaleTransactions($sale)->count());
        $this->assertSame(1, Debt::withoutGlobalScopes()->where('sale_id', $sale->id)->count());
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_duplicate_pos_submission_creates_one_sale_and_one_receipt(): void
    {
        $this->actingAs($this->cashierA);
        $payload = $this->posSale($this->productA, 100.00, 1, ['offline_id' => 'chk-dup-1']);

        $first = $this->postJson('/pos/sale', $payload)->assertOk();
        $second = $this->postJson('/pos/sale', $payload)->assertOk();

        $this->assertSame(1, $this->salesOf($this->tenantA)->count());
        $this->assertSame(1, $this->activeSaleTransactions()->count());
        $this->assertSame('100.00', $this->balance($this->cashA));
        $this->assertSame(49.0, $this->productStock($this->productA));
    }

    // ------------------------------------------------------ dívidas (repetição)

    public function test_repeated_debt_payments_cannot_exceed_balance(): void
    {
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => 'credit', 'customer_name' => 'Maria', 'amount_paid' => 0]))->assertOk();
        $debt = Debt::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->sole();

        $this->actingAs($this->managerA);
        $payment = ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => now()->toDateString()];

        $this->post("/debts/{$debt->id}/add-payment", $payment)->assertSessionHasNoErrors();
        // Segunda submissão (duplo clique / reenvio): a dívida já está liquidada.
        $this->post("/debts/{$debt->id}/add-payment", $payment)->assertSessionHasErrors('amount');
        $this->post("/debts/{$debt->id}/add-payment", ['amount' => 0.01] + $payment)->assertSessionHasErrors('amount');

        $this->assertSame('paid', $debt->fresh()->status);
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    // -------------------------------------------------- browser não declara pago

    private function apiSale(array $extra = []): Sale
    {
        Sanctum::actingAs($this->managerA);
        $this->postJson('/api/v1/sales', array_merge([
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1]],
        ], $extra))->assertSuccessful();

        return $this->salesOf($this->tenantA)->latest('id')->firstOrFail();
    }

    public function test_api_cannot_turn_credit_sale_into_paid_sale(): void
    {
        $sale = $this->apiSale(['payment_method' => 'credit', 'customer_name' => 'Rui']);
        $this->assertSame(1, Debt::withoutGlobalScopes()->where('sale_id', $sale->id)->count());

        $this->patchJson("/api/v1/sales/{$sale->id}/payment-status", ['payment_method' => 'cash'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->putJson("/api/v1/sales/{$sale->id}", ['payment_method' => 'cash'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');

        $this->assertSame('credit', $sale->fresh()->payment_method);
        $this->assertSame(0, $this->activeSaleTransactions($sale)->count());
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_api_rejects_unknown_payment_method_values(): void
    {
        $sale = $this->apiSale();

        $this->patchJson("/api/v1/sales/{$sale->id}/payment-status", ['payment_method' => 'paid'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_api_method_change_between_paid_methods_moves_receipt_to_correct_account(): void
    {
        $sale = $this->apiSale();
        $this->assertSame('100.00', $this->balance($this->cashA));

        $this->patchJson("/api/v1/sales/{$sale->id}/payment-status", ['payment_method' => 'mpesa'])->assertOk();

        $this->assertSame('0.00', $this->balance($this->cashA));
        $this->assertSame('100.00', $this->balance($this->walletA));
        $this->assertSame(1, $this->activeSaleTransactions($sale)->count());
    }

    public function test_web_edit_cannot_switch_credit_sale_to_paid(): void
    {
        $this->actingAs($this->cashierA);
        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => 'credit', 'customer_name' => 'Ana', 'amount_paid' => 0]))->assertOk();
        $sale = $this->salesOf($this->tenantA)->sole();

        $this->actingAs($this->managerA);
        $this->put("/sales/{$sale->id}", ['payment_method' => 'cash', 'customer_name' => 'Ana'])
            ->assertSessionHasErrors('payment_method');

        $this->assertSame('credit', $sale->fresh()->payment_method);
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    // ------------------------------------------------------------------ API v1

    public function test_api_sale_validates_payment_and_posts_to_ledger(): void
    {
        Sanctum::actingAs($this->managerA);

        $this->postJson('/api/v1/sales', [
            'payment_method' => 'cash', 'amount_paid' => 50,
            'items' => [['product_id' => $this->productA->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('amount_paid');
        $this->assertSame(0, $this->salesOf($this->tenantA)->count());
        $this->assertSame(50.0, $this->productStock($this->productA));

        $sale = $this->apiSale(['amount_paid' => 120]);
        $this->assertSame('20.00', number_format((float) $sale->change_amount, 2, '.', ''));

        $tx = $this->activeSaleTransactions($sale)->sole();
        $this->assertSame($this->tenantA->id, (int) $tx->tenant_id);
        $this->assertSame($this->cashA->id, (int) $tx->financial_account_id);
        $this->assertSame('100.00', $this->balance($this->cashA));
        $this->assertSame('0.00', $this->balance($this->cashB));
    }

    public function test_api_discount_resyncs_ledger_and_is_refused_on_credit_sales(): void
    {
        $sale = $this->apiSale();

        $this->patchJson("/api/v1/sales/{$sale->id}/discount", ['discount_amount' => 10])->assertOk();
        $this->assertSame('90.00', $this->balance($this->cashA));
        $this->assertSame(1, $this->activeSaleTransactions($sale)->count());

        $this->deleteJson("/api/v1/sales/{$sale->id}/discount")->assertOk();
        $this->assertSame('100.00', $this->balance($this->cashA));
        $this->assertSame(1, $this->activeSaleTransactions($sale)->count());

        $credit = $this->apiSale(['payment_method' => 'credit', 'customer_name' => 'Rita']);
        $this->patchJson("/api/v1/sales/{$credit->id}/discount", ['discount_amount' => 10])
            ->assertUnprocessable()->assertJsonValidationErrors('discount_amount');
        $this->assertEquals(100.00, (float) $credit->fresh()->total_amount);
    }

    public function test_api_sale_deletion_reverses_its_receipt(): void
    {
        $sale = $this->apiSale();
        $this->assertSame('100.00', $this->balance($this->cashA));

        $adminRole = \App\Models\Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $admin = $this->makeTenantUser($this->tenantA, $this->branchA, $adminRole, 'admin.a@fin.test', $this->cashA);
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/sales/{$sale->id}")->assertOk();

        $this->assertSame('0.00', $this->balance($this->cashA));
        $this->assertSame(0, $this->activeSaleTransactions($sale)->count());
    }

    // ------------------------------------------------------------ venda manual

    public function test_manual_sale_rejects_insufficient_cash_and_post_sale_discount_on_credit(): void
    {
        $this->actingAs($this->cashierA);

        $this->post('/sales', [
            'customer_name' => 'Cliente', 'payment_method' => 'cash', 'amount_paid' => 99.99,
            'items' => json_encode([['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100]]),
        ])->assertSessionHasErrors('amount_paid');
        $this->assertSame(0, $this->salesOf($this->tenantA)->count());

        // Valor omitido = pagamento exacto
        $this->post('/sales', [
            'customer_name' => 'Cliente', 'payment_method' => 'mpesa',
            'items' => json_encode([['product_id' => $this->productA->id, 'quantity' => 1, 'unit_price' => 100]]),
        ])->assertSessionHasNoErrors();
        $this->assertSame('100.00', $this->balance($this->walletA));

        // Desconto pós-venda numa venda a crédito: recusado (a dívida não seria acertada).
        $this->postJson('/pos/sale', $this->posSale($this->productA, 100.00, 1, ['payment_method' => 'credit', 'customer_name' => 'Zé', 'amount_paid' => 0]))->assertOk();
        $credit = $this->salesOf($this->tenantA)->where('payment_method', 'credit')->sole();
        SaleItem::where('sale_id', $credit->id)->update(['original_unit_price' => 100]);

        $this->actingAs($this->managerA);
        $this->post("/sales/{$credit->id}/discount/apply", ['discount_value' => 10, 'discount_type' => 'fixed'])
            ->assertSessionHas('error');
        $this->assertEquals(100.00, (float) $credit->fresh()->total_amount);
    }
}
