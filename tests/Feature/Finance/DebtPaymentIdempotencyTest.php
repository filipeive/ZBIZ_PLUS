<?php

namespace Tests\Feature\Finance;

use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\FinancialTransaction;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsTwoTenantSales;
use Tests\TestCase;

/**
 * C6.3: pagamentos de dívidas — um pedido, um pagamento, um recebimento.
 */
class DebtPaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;
    use BuildsTwoTenantSales;

    protected Debt $debtA;
    protected Debt $debtB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTwoTenants();

        $this->debtA = $this->makeDebt($this->tenantA, $this->branchA->id, '100.00');
        $this->debtB = $this->makeDebt($this->tenantB, $this->branchB->id, '100.00');
    }

    private function makeDebt(Tenant $tenant, int $branchId, string $amount): Debt
    {
        return Debt::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branchId, 'debt_type' => 'money',
            'customer_name' => 'Cliente ' . $tenant->name, 'original_amount' => $amount,
            'remaining_amount' => $amount, 'debt_date' => now()->toDateString(),
            'due_date' => now()->addMonth()->toDateString(), 'status' => 'active',
            'description' => 'Dívida de teste',
        ]);
    }

    private function webPay(Debt $debt, $amount, ?string $key = null, string $method = 'cash')
    {
        return $this->post("/debts/{$debt->id}/add-payment", array_filter([
            'amount' => $amount, 'payment_method' => $method,
            'payment_date' => now()->toDateString(), 'idempotency_key' => $key,
        ], fn ($v) => $v !== null));
    }

    private function receipts(Debt $debt)
    {
        return FinancialTransaction::withoutGlobalScopes()
            ->where('reference_type', DebtPayment::class)
            ->whereIn('reference_id', DebtPayment::where('debt_id', $debt->id)->pluck('id'))
            ->where('status', '!=', 'reversed')->whereNull('deleted_at');
    }

    public function test_repeated_web_request_with_same_key_creates_one_payment_and_one_receipt(): void
    {
        $this->actingAs($this->managerA);

        $this->webPay($this->debtA, 40, 'form-key-1')->assertSessionHasNoErrors()->assertSessionHas('success', 'Pagamento registrado com sucesso!');
        $this->webPay($this->debtA, 40, 'form-key-1')->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Este pagamento já tinha sido registado (pedido repetido ignorado).');

        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame(1, $this->receipts($this->debtA)->count());
        $this->assertSame('40.00', $this->balance($this->cashA));
        $this->assertEquals(60.00, (float) $this->debtA->fresh()->remaining_amount);
    }

    public function test_repeat_after_full_settlement_is_answered_consistently(): void
    {
        $this->actingAs($this->managerA);

        $this->webPay($this->debtA, 100, 'full-1')->assertSessionHasNoErrors();
        // O saldo é agora 0: sem a chave, o reenvio seria recusado pela validação.
        $this->webPay($this->debtA, 100, 'full-1')->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame('paid', $this->debtA->fresh()->status);
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    public function test_same_key_with_different_amount_is_rejected(): void
    {
        $this->actingAs($this->managerA);

        $this->webPay($this->debtA, 40, 'k-x')->assertSessionHasNoErrors();
        $this->webPay($this->debtA, 30, 'k-x')->assertSessionHasErrors('idempotency_key');

        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertEquals(60.00, (float) $this->debtA->fresh()->remaining_amount);
    }

    public function test_valid_partial_payments_without_key_still_work(): void
    {
        $this->actingAs($this->managerA);

        $this->webPay($this->debtA, 40)->assertSessionHasNoErrors();
        $this->webPay($this->debtA, 25.5, null, 'mpesa')->assertSessionHasNoErrors();

        $debt = $this->debtA->fresh();
        $this->assertSame('partially_paid', $debt->status);
        $this->assertEquals(34.50, (float) $debt->remaining_amount);
        $this->assertSame('40.00', $this->balance($this->cashA));
        $this->assertSame('25.50', $this->balance($this->walletA));
        $this->assertSame(2, $this->receipts($this->debtA)->count());
    }

    public function test_payment_above_balance_is_rejected(): void
    {
        $this->actingAs($this->managerA);
        $this->webPay($this->debtA, 100.01, 'over-1')->assertSessionHasErrors('amount');

        Sanctum::actingAs($this->managerA);
        $this->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 100.01, 'payment_method' => 'cash'])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');

        $this->assertSame(0, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame('0.00', $this->balance($this->cashA));
    }

    public function test_settled_debt_rejects_new_payments(): void
    {
        $this->actingAs($this->managerA);
        $this->webPay($this->debtA, 100, 'a')->assertSessionHasNoErrors();
        $this->webPay($this->debtA, 1, 'b')->assertSessionHasErrors('amount');

        Sanctum::actingAs($this->managerA);
        $this->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 1, 'payment_method' => 'cash'])
            ->assertUnprocessable();

        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    public function test_api_payment_is_idempotent_with_header_and_posts_to_ledger(): void
    {
        Sanctum::actingAs($this->managerA);

        $first = $this->withHeader('Idempotency-Key', 'api-1')
            ->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 30, 'payment_method' => 'emola']);
        $first->assertCreated()->assertJsonPath('replayed', false);

        $second = $this->withHeader('Idempotency-Key', 'api-1')
            ->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 30, 'payment_method' => 'emola']);
        $second->assertOk()->assertJsonPath('replayed', true)->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame('30.00', $this->balance($this->walletA));
        $this->assertSame('partially_paid', $this->debtA->fresh()->status);
    }

    public function test_api_rejects_unknown_payment_method(): void
    {
        Sanctum::actingAs($this->managerA);
        $this->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 10, 'payment_method' => 'pago'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_api_mark_as_paid_records_payment_and_receipt(): void
    {
        Sanctum::actingAs($this->managerA);

        $this->patchJson("/api/v1/debts/{$this->debtA->id}/mark-as-paid", [])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->assertSame('active', $this->debtA->fresh()->status);

        $this->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 20, 'payment_method' => 'cash'])->assertCreated();
        $this->patchJson("/api/v1/debts/{$this->debtA->id}/mark-as-paid", ['payment_method' => 'cash'])->assertOk();

        $this->assertSame('paid', $this->debtA->fresh()->status);
        $this->assertSame('100.00', $this->balance($this->cashA));
        $this->assertSame(2, $this->receipts($this->debtA)->count());

        // Repetição sem chave: a dívida já está liquidada.
        $this->patchJson("/api/v1/debts/{$this->debtA->id}/mark-as-paid", ['payment_method' => 'cash'])->assertUnprocessable();
        $this->assertSame('100.00', $this->balance($this->cashA));
    }

    public function test_failure_while_creating_receipt_rolls_back_everything(): void
    {
        $this->actingAs($this->managerA);

        FinancialTransaction::creating(function () {
            throw new \RuntimeException('Falha simulada no razão');
        });

        $this->webPay($this->debtA, 40, 'fail-1');
        FinancialTransaction::flushEventListeners();

        $this->assertSame(0, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertEquals(100.00, (float) $this->debtA->fresh()->remaining_amount);
        $this->assertSame('active', $this->debtA->fresh()->status);
        $this->assertSame('0.00', $this->balance($this->cashA));

        // Nova tentativa com a mesma chave funciona (nada ficou gravado da primeira).
        $this->webPay($this->debtA, 40, 'fail-1')->assertSessionHasNoErrors();
        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame('40.00', $this->balance($this->cashA));
    }

    public function test_tenants_are_isolated(): void
    {
        // Gerente B não paga dívidas de A (web e API) e a mesma chave em tenants diferentes é independente.
        $this->useTenant($this->tenantB, $this->branchB);
        $this->actingAs($this->managerB);
        $this->webPay($this->debtA, 10, 'shared')->assertNotFound();
        $this->webPay($this->debtB, 10, 'shared')->assertSessionHasNoErrors();

        Sanctum::actingAs($this->managerB);
        $this->postJson("/api/v1/debts/{$this->debtA->id}/payments", ['amount' => 10, 'payment_method' => 'cash'])->assertNotFound();

        $this->useTenant($this->tenantA, $this->branchA);
        $this->actingAs($this->managerA);
        $this->webPay($this->debtA, 10, 'shared')->assertSessionHasNoErrors();

        $this->assertSame('10.00', $this->balance($this->cashA));
        $this->assertSame('10.00', $this->balance($this->cashB));
        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtA->id)->count());
        $this->assertSame(1, DebtPayment::where('debt_id', $this->debtB->id)->count());
        $this->assertSame($this->tenantB->id, (int) $this->receipts($this->debtB)->sole()->tenant_id);
    }
}
