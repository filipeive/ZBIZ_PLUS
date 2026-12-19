<?php

namespace App\Actions\Debts;

use App\Models\Debt;
use App\Models\DebtItem;
use App\Models\DebtPayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\FinancialService;
use App\Services\Sales\SalePricingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterDebtPaymentAction
{
    public function __construct(
        protected FinancialService $financialService
    ) {}

    /**
     * Regista uma amortização (parcial ou total) de dívida.
     *
     * C6.3 — uma operação, um recebimento:
     *  - lock pessimista da dívida; saldo validado dentro da transacção, em decimal;
     *  - chave de idempotência opcional: um pedido repetido com a mesma chave devolve o
     *    pagamento original (sem novo recebimento); a mesma chave com valores diferentes é recusada;
     *  - pedidos concorrentes com a mesma chave: o índice único (debt_id, idempotency_key)
     *    garante um só registo e o pedido perdedor devolve o original;
     *  - pagamento, lançamento no razão e actualização da dívida na mesma transacção: se o
     *    lançamento falhar, nada fica gravado.
     *
     * @param  bool  $settleRemaining  liquidar o saldo em aberto (o valor é lido sob lock).
     */
    public function execute(
        Debt $debt,
        array $data,
        ?int $userId = null,
        bool $createSaleWhenPaid = false,
        ?string $idempotencyKey = null,
        bool $settleRemaining = false
    ): DebtPayment {
        $idempotencyKey = $idempotencyKey !== null && trim($idempotencyKey) !== '' ? trim($idempotencyKey) : null;

        try {
            return DB::transaction(function () use ($debt, $data, $userId, $createSaleWhenPaid, $idempotencyKey, $settleRemaining): DebtPayment {
                $userId ??= auth()->id();

                /** @var Debt $lockedDebt */
                $lockedDebt = Debt::whereKey($debt->id)->lockForUpdate()->firstOrFail();

                if ($idempotencyKey !== null) {
                    $existing = $this->findByKey($lockedDebt->id, $idempotencyKey);
                    if ($existing) {
                        return $this->replay($existing, $data, $settleRemaining);
                    }
                }

                if (!$lockedDebt->canReceivePayment()) {
                    throw ValidationException::withMessages([
                        'amount' => 'Esta dívida já se encontra liquidada ou cancelada e não pode receber novos pagamentos.',
                    ]);
                }

                $remaining = SalePricingService::money($lockedDebt->remaining_amount);
                $amount = $settleRemaining ? $remaining : SalePricingService::money($data['amount'] ?? 0);

                if (SalePricingService::compare($amount, '0') <= 0) {
                    throw ValidationException::withMessages(['amount' => 'O valor da amortização deve ser superior a zero.']);
                }

                if (SalePricingService::compare($amount, $remaining) > 0) {
                    throw ValidationException::withMessages([
                        'amount' => "O valor da amortização ({$amount} MT) excede o saldo em aberto da dívida ({$remaining} MT).",
                    ]);
                }

                $payment = DebtPayment::create([
                    'debt_id'         => $lockedDebt->id,
                    'user_id'         => $userId,
                    'amount'          => $amount,
                    'payment_method'  => $data['payment_method'] ?? 'cash',
                    'payment_date'    => $data['payment_date'] ?? now()->toDateString(),
                    'notes'           => $data['notes'] ?? null,
                    'idempotency_key' => $idempotencyKey,
                ]);

                $this->financialService->syncDebtPaymentTransaction($payment);

                $newRemaining = SalePricingService::sub($remaining, $amount);

                if (SalePricingService::compare($newRemaining, '0') <= 0) {
                    $lockedDebt->status = 'paid';
                    $lockedDebt->remaining_amount = '0.00';

                    if ($lockedDebt->isProductDebt() && !$lockedDebt->generated_sale_id && $createSaleWhenPaid) {
                        $this->createSaleFromDebt($lockedDebt, $userId);
                    }
                } else {
                    $lockedDebt->remaining_amount = $newRemaining;
                    $lockedDebt->status = 'partially_paid';
                }

                $lockedDebt->save();

                if ($lockedDebt->customer) {
                    $lockedDebt->customer->recalculateDebt();
                }

                return $payment;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Corrida: outro pedido com a mesma chave gravou primeiro.
            if ($idempotencyKey !== null && ($existing = $this->findByKey($debt->id, $idempotencyKey))) {
                return $this->replay($existing, $data, $settleRemaining);
            }

            throw $e;
        }
    }

    protected function findByKey(int $debtId, string $key): ?DebtPayment
    {
        return DebtPayment::where('debt_id', $debtId)->where('idempotency_key', $key)->first();
    }

    /**
     * Pedido repetido: devolve o pagamento original. A mesma chave com outro valor ou meio
     * de pagamento é um erro do cliente e é recusada.
     */
    protected function replay(DebtPayment $existing, array $data, bool $settleRemaining): DebtPayment
    {
        $sameAmount = $settleRemaining
            || !isset($data['amount'])
            || SalePricingService::compare(SalePricingService::money($data['amount']), SalePricingService::money($existing->amount)) === 0;
        $sameMethod = !isset($data['payment_method']) || $data['payment_method'] === $existing->payment_method;

        if (!$sameAmount || !$sameMethod) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Esta chave de idempotência já foi usada noutro pagamento com valores diferentes.',
            ]);
        }

        $existing->wasReplayed = true;

        return $existing;
    }

    protected function createSaleFromDebt(Debt $debt, ?int $userId): ?Sale
    {
        $items = DebtItem::where('debt_id', $debt->id)->with('product')->get();

        if ($items->isEmpty()) {
            return null;
        }

        $sale = Sale::create([
            'tenant_id'      => $debt->tenant_id,
            'branch_id'      => $debt->branch_id,
            'user_id'        => $userId ?? auth()->id(),
            'customer_id'    => $debt->customer_id,
            'customer_name'  => $debt->customer_name,
            'customer_phone' => $debt->customer_phone,
            'subtotal'       => $debt->original_amount,
            'total_amount'   => $debt->original_amount,
            'payment_method' => 'debt_settlement',
            'sale_date'      => now(),
            'notes'          => "Venda da dívida #{$debt->id}",
        ]);

        foreach ($items as $item) {
            SaleItem::create([
                'tenant_id'           => $debt->tenant_id,
                'branch_id'           => $debt->branch_id,
                'sale_id'             => $sale->id,
                'product_id'          => $item->product_id,
                'product_name'        => $item->product?->name,
                'quantity'            => $item->quantity,
                'original_unit_price' => $item->unit_price,
                'unit_price'          => $item->unit_price,
                'total_price'         => $item->total_price,
            ]);
        }

        $debt->generated_sale_id = $sale->id;

        return $sale;
    }
}
