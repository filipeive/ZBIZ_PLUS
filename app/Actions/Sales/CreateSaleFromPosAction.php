<?php

namespace App\Actions\Sales;

use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleAdjustmentAudit;
use App\Models\StockReview;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Financial\FinancialLedgerService;
use App\Services\Inventory\StockManagerService;
use App\Services\Pharmacy\PharmacyBatchService;
use App\Services\Sales\SalePaymentService;
use App\Services\Sales\SalePricingService;
use Illuminate\Support\Facades\DB;

class CreateSaleFromPosAction
{
    public function __construct(
        protected StockManagerService $stockService,
        protected FinancialLedgerService $ledgerService,
        protected PharmacyBatchService $pharmacyBatchService,
        protected SalePricingService $pricing
    ) {}

    /**
     * Executa o fluxo completo e atómico de checkout do POS:
     * faturação sequencial com lock, venda + itens, baixa de stock (e lotes FEFO),
     * registo de dívida (se fiado) e lançamento no Livro-Razão Financeiro.
     */
    public function execute(
        array $validated,
        int $tenantId,
        ?int $branchId,
        ?int $userId,
        bool $pricesIncludeTax = true,
        string $channel = 'pos'
    ): Sale {
        try {
            return DB::transaction(function () use ($validated, $tenantId, $branchId, $userId, $pricesIncludeTax, $channel): Sale {
                // Idempotência por offline_id dentro do mesmo tenant
                if (!empty($validated['offline_id'])) {
                    $existingSale = Sale::withoutGlobalScopes()
                        ->where('tenant_id', $tenantId)
                        ->where('offline_id', $validated['offline_id'])
                        ->first();

                    if ($existingSale) {
                        return $existingSale;
                    }
                }

            // 1. Carregar produtos com lock pessimista e calcular totais.
            //    O servidor é a autoridade do preço (C1) e dos descontos (C2); valores em bcmath.
            $user = $userId !== null ? User::find($userId) : null;
            $tenant = Tenant::find($tenantId);
            $subtotalDec = '0.00';
            $itemsData = [];

            foreach ($validated['items'] as $index => $item) {
                $product = Product::query()
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->findOrFail($item['product_id']);

                $qty = (float) $item['quantity'];
                $qtyDec = SalePricingService::quantity($item['quantity']);

                $resolved = $this->pricing->resolveUnitPrice(
                    $product,
                    $item['unit_price'] ?? null,
                    $user,
                    "items.{$index}.unit_price",
                    $item['price_override_reason'] ?? null,
                    "items.{$index}.price_override_reason"
                );

                $lineGross = SalePricingService::lineGross($resolved['price'], $qtyDec);
                $lineDiscount = SalePricingService::money($item['discount'] ?? 0);

                if (SalePricingService::compare($lineDiscount, '0') !== 0) {
                    $this->pricing->assertCanDiscount($user, $tenant, true, "items.{$index}.discount");
                    $this->pricing->assertLineDiscount($lineGross, $lineDiscount, "items.{$index}.discount");
                }

                $lineTotal = SalePricingService::sub($lineGross, $lineDiscount);
                $subtotalDec = SalePricingService::add($subtotalDec, $lineTotal);

                $itemsData[] = [
                    'product'          => $product,
                    'quantity'         => $qty,
                    'quantity_dec'     => $qtyDec,
                    'unit_price'       => (float) $resolved['price'],
                    'authorized_price' => $resolved['authorized'],
                    'price_overridden' => $resolved['overridden'],
                    'price_reason'     => $item['price_override_reason'] ?? null,
                    'discount'         => (float) $lineDiscount,
                    'discount_dec'     => $lineDiscount,
                    'discount_reason'  => $item['discount_reason'] ?? null,
                    'total_price'      => (float) $lineTotal,
                    'purchase_price'   => (float) $product->purchase_price,
                ];
            }

            $discountDec = SalePricingService::money($validated['discount_amount'] ?? 0);

            if (SalePricingService::compare($discountDec, '0') !== 0) {
                $this->pricing->assertCanDiscount($user, $tenant, true, 'discount_amount');
                $this->pricing->assertSaleDiscount($subtotalDec, $discountDec, 'discount_amount');
            }

            $subtotal = (float) $subtotalDec;
            $discountAmount = (float) $discountDec;
            $baseTotal = (float) SalePricingService::sub($subtotalDec, $discountDec);

            // Gestão de IVA Moçambique (Modelo A / Art. 9º CIVA)
            $taxRegime = $validated['tax_regime'] ?? 'normal';
            $taxRate = isset($validated['tax_rate'])
                ? (float) $validated['tax_rate']
                : ($taxRegime === 'normal' ? 16.00 : 0.00);
            $taxExemptionReason = null;
            $taxAmount = 0.00;
            $totalAmount = $baseTotal;

            if ($taxRegime === 'normal' && $taxRate > 0) {
                if ($pricesIncludeTax) {
                    $taxableBase = $baseTotal / (1 + ($taxRate / 100));
                    $taxAmount = round($baseTotal - $taxableBase, 2);
                    $totalAmount = $baseTotal;
                } else {
                    $taxAmount = round($baseTotal * ($taxRate / 100), 2);
                    $totalAmount = round($baseTotal + $taxAmount, 2);
                }
            } else {
                $taxRegime = 'exempt';
                $taxRate = 0.00;
                $taxAmount = 0.00;
                $taxExemptionReason = 'Isento nos termos do artigo 9 do CIVA';
            }

            // C3: o valor pago é validado contra o total calculado no servidor (sem elevação
            // silenciosa); pagamento insuficiente devolve 422 e nada é gravado.
            $settlement = app(SalePaymentService::class)->settle(
                $validated['payment_method'],
                $totalAmount,
                $validated['amount_paid']
            );
            $amountPaid = $settlement['amount_paid'];
            $changeAmount = $settlement['change_amount'];

            // 2. Resolver Cliente (escopo estrito por tenant)
            $customer = null;
            if (!empty($validated['customer_id'])) {
                $customer = Customer::query()
                    ->where('tenant_id', $tenantId)
                    ->find($validated['customer_id']);
            }

            $customerName = $customer ? $customer->name : ($validated['customer_name'] ?? 'Cliente Avulso');
            $customerNuit = $validated['customer_nuit'] ?? $customer?->nuit;

            // Determinar tipo e número sequencial de fatura (com lock pessimista)
            $invoiceType = ($validated['payment_method'] === 'credit') ? 'invoice' : 'cash_invoice';
            $invoiceNumber = Sale::generateNextInvoiceNumber($tenantId, $invoiceType);

            // Verificar turno de caixa aberto do operador
            $activeShift = CashShift::where('tenant_id', $tenantId)
                ->where('branch_id', $branchId)
                ->where('user_id', $userId)
                ->where('status', 'open')
                ->latest('opened_at')
                ->first();

            // 3. Criar Venda
            $sale = Sale::create([
                'tenant_id'            => $tenantId,
                'branch_id'            => $branchId,
                'cash_shift_id'        => $activeShift?->id,
                'user_id'              => $userId,
                'customer_id'          => $customer?->id,
                'customer_name'        => $customerName,
                'customer_nuit'        => $customerNuit,
                'customer_address'     => $customer?->address,
                'subtotal'             => $subtotal,
                'discount_amount'      => $discountAmount,
                'total_amount'         => $totalAmount,
                'amount_paid'          => $amountPaid,
                'change_amount'        => $changeAmount,
                'tax_regime'           => $taxRegime,
                'tax_rate'             => $taxRate,
                'tax_amount'           => $taxAmount,
                'tax_exemption_reason' => $taxExemptionReason,
                'prices_include_tax'   => $pricesIncludeTax,
                'invoice_type'         => $invoiceType,
                'invoice_number'       => $invoiceNumber,
                'payment_method'       => $validated['payment_method'],
                'sale_date'            => now(),
                'due_date'             => ($invoiceType === 'invoice') ? now()->addDays(30) : null,
                'notes'                => $validated['notes'] ?? null,
                'offline_id'           => $validated['offline_id'] ?? null,
                'synced_at'            => !empty($validated['offline_id']) ? now() : null,
            ]);

            // 4. Criar Itens e Deduzir Stock (incluindo FEFO quando existem lotes registados)
            foreach ($itemsData as $item) {
                $itemTaxRate = ($taxRegime === 'normal') ? $taxRate : 0.00;
                $itemTaxAmount = 0.00;
                if ($itemTaxRate > 0) {
                    if ($pricesIncludeTax) {
                        $itemBase = $item['total_price'] / (1 + ($itemTaxRate / 100));
                        $itemTaxAmount = round($item['total_price'] - $itemBase, 2);
                    } else {
                        $itemTaxAmount = round($item['total_price'] * ($itemTaxRate / 100), 2);
                    }
                }

                $saleItem = SaleItem::create([
                    'tenant_id'       => $tenantId,
                    'branch_id'       => $branchId,
                    'sale_id'         => $sale->id,
                    'product_id'      => $item['product']->id,
                    'product_name'    => $item['product']->name,
                    'quantity'        => $item['quantity'],
                    // Preço efectivamente praticado na linha antes do desconto de linha
                    // (base de Sale::calculateTotals em operações pós-venda).
                    'original_unit_price' => $item['unit_price'],
                    'unit_price'      => $item['unit_price'],
                    'purchase_price'  => $item['purchase_price'],
                    'discount_amount' => $item['discount'],
                    'total_price'     => $item['total_price'],
                    'tax_rate'        => $itemTaxRate,
                    'tax_amount'      => $itemTaxAmount,
                    'is_tax_exempt'   => ($taxRegime === 'exempt'),
                ]);

                $this->auditLine($item, $saleItem, $sale, $tenantId, $branchId, $userId, $channel);

                if ($item['product']->type === 'product' && $channel === 'pos_offline') {
                    // C12-B: a venda offline já ocorreu e é sempre registada; sem stock suficiente
                    // (e sem stock negativo permitido) desconta-se o existente e a falta fica em revisão.
                    $this->deductOfflineSaleItem($item, $saleItem, $sale, $tenantId, $branchId, $userId, $validated['offline_id'] ?? null);
                } elseif ($item['product']->type === 'product') {
                    $hasBatches = ProductBatch::where('tenant_id', $tenantId)
                        ->where('product_id', $item['product']->id)
                        ->when($branchId, fn ($q) => $q->where(function ($sub) use ($branchId) {
                            $sub->where('branch_id', $branchId)->orWhereNull('branch_id');
                        }))
                        ->exists();

                    if ($hasBatches) {
                        $this->pharmacyBatchService->dispenseFEFO(
                            $item['product'],
                            (float) $item['quantity'],
                            $branchId
                        );
                    }

                    $this->stockService->adjustStock(
                        $item['product']->id,
                        (float) $item['quantity'],
                        'out',
                        $branchId,
                        $userId,
                        "Venda POS #{$sale->id}",
                        $sale->id,
                        true
                    );
                }
            }

            if (SalePricingService::compare($discountDec, '0') > 0) {
                $this->pricing->audit([
                    'tenant_id'        => $tenantId,
                    'branch_id'        => $branchId,
                    'sale_id'          => $sale->id,
                    'user_id'          => $userId,
                    'type'             => SaleAdjustmentAudit::TYPE_SALE_DISCOUNT,
                    'channel'          => $channel,
                    'authorized_value' => $subtotalDec,
                    'applied_value'    => SalePricingService::sub($subtotalDec, $discountDec),
                    'amount'           => $discountDec,
                    'reason'           => $validated['discount_reason'] ?? null,
                ]);
            }

            // 5. Se for venda a crédito (Fiado), gerar Dívida e amortização inicial se aplicável
            if ($validated['payment_method'] === 'credit') {
                $initialPayment = min((float) $totalAmount, max(0, (float) $amountPaid));
                $remainingAmount = max(0, (float) $totalAmount - $initialPayment);
                $debtStatus = ($remainingAmount <= 0.01)
                    ? 'paid'
                    : (($initialPayment > 0) ? 'partially_paid' : 'active');

                $debt = Debt::create([
                    'tenant_id'        => $tenantId,
                    'branch_id'        => $branchId,
                    'user_id'          => $userId,
                    'customer_id'      => $customer?->id,
                    'customer_name'    => $customerName,
                    'sale_id'          => $sale->id,
                    'original_amount'  => $totalAmount,
                    'remaining_amount' => $remainingAmount,
                    'paid_amount'      => $initialPayment,
                    'debt_date'        => now()->toDateString(),
                    'due_date'         => now()->addDays(30)->toDateString(),
                    'status'           => $debtStatus,
                    'description'      => "Venda a crédito POS #{$sale->id}",
                ]);

                if ($initialPayment > 0) {
                    $payment = DebtPayment::create([
                        'debt_id'        => $debt->id,
                        'user_id'        => $userId,
                        'amount'         => $initialPayment,
                        'payment_method' => 'cash',
                        'payment_date'   => now(),
                        'notes'          => "Entrada inicial da venda a crédito POS #{$sale->id}",
                    ]);

                    $this->ledgerService->syncDebtPaymentTransaction($payment);
                }

                if ($customer) {
                    $customer->recalculateDebt();
                }
            } else {
                // 6. Sincronizar recebimento com o Livro-Razão Financeiro
                $this->ledgerService->syncSale($sale);
            }

            return $sale;
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException|\Illuminate\Database\QueryException $e) {
            if (!empty($validated['offline_id'])) {
                $existingSale = Sale::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('offline_id', $validated['offline_id'])
                    ->first();

                if ($existingSale) {
                    return $existingSale;
                }
            }

            throw $e;
        }
    }

    /**
     * C12-B: baixa de stock de uma linha de venda POS offline (pending_stock_review).
     */
    protected function deductOfflineSaleItem(array $item, SaleItem $saleItem, Sale $sale, int $tenantId, ?int $branchId, ?int $userId, ?string $offlineId): void
    {
        $quantity = (float) $item['quantity'];
        $result = $this->stockService->removeUpToAvailable($item['product']->id, $quantity, $branchId, $userId, "Venda POS #{$sale->id}", $sale->id);
        if (!$result['physical']) {
            return;
        }

        $batchShortfall = 0;
        $hasBatches = ProductBatch::where('tenant_id', $tenantId)
            ->where('product_id', $item['product']->id)
            ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->exists();
        if ($hasBatches && $result['deducted'] > 0) {
            $dispensed = $this->pharmacyBatchService->dispenseFEFO($item['product'], $result['deducted'], $branchId, true);
            $batchShortfall = $result['deducted'] - (float) array_sum(array_column($dispensed, 'quantity'));
        }

        if ($result['shortfall'] <= 0 && $batchShortfall <= 0) {
            return;
        }

        StockReview::withoutGlobalScopes()->create([
            'tenant_id'                => $tenantId,
            'branch_id'                => $branchId,
            'sale_id'                  => $sale->id,
            'sale_item_id'             => $saleItem->id,
            'product_id'               => $result['product_id'],
            'sold_product_id'          => $item['product']->id,
            'offline_id'               => $offlineId,
            'channel'                  => 'pos_offline',
            'user_id'                  => $userId,
            'quantity_sold'            => $quantity,
            'quantity_deducted'        => $result['deducted'],
            'shortfall_quantity'       => $result['shortfall'],
            'batch_shortfall_quantity' => max(0, $batchShortfall),
            'available_at_sync'        => $result['available'],
        ]);
        Sale::withoutGlobalScopes()->whereKey($sale->id)->update(['stock_review_status' => StockReview::SALE_PENDING]);
        $sale->setAttribute('stock_review_status', StockReview::SALE_PENDING);
        $sale->syncOriginalAttribute('stock_review_status');
    }

    /**
     * Regista alteração de preço e desconto de linha (quem, tenant, valores, motivo).
     */
    protected function auditLine(array $item, SaleItem $saleItem, Sale $sale, int $tenantId, ?int $branchId, ?int $userId, string $channel): void
    {
        $base = [
            'tenant_id'    => $tenantId,
            'branch_id'    => $branchId,
            'sale_id'      => $sale->id,
            'sale_item_id' => $saleItem->id,
            'product_id'   => $item['product']->id,
            'user_id'      => $userId,
            'channel'      => $channel,
            'quantity'     => $item['quantity_dec'],
        ];

        if ($item['price_overridden']) {
            $this->pricing->audit($base + [
                'type'             => SaleAdjustmentAudit::TYPE_PRICE_OVERRIDE,
                'authorized_value' => $item['authorized_price'],
                'applied_value'    => SalePricingService::money($item['unit_price']),
                'amount'           => SalePricingService::sub(SalePricingService::money($item['unit_price']), $item['authorized_price']),
                'reason'           => $item['price_reason'],
            ]);
        }

        if (SalePricingService::compare($item['discount_dec'], '0') > 0) {
            $this->pricing->audit($base + [
                'type'             => SaleAdjustmentAudit::TYPE_LINE_DISCOUNT,
                'authorized_value' => SalePricingService::lineGross(SalePricingService::money($item['unit_price']), $item['quantity_dec']),
                'applied_value'    => SalePricingService::money($item['total_price']),
                'amount'           => $item['discount_dec'],
                'reason'           => $item['discount_reason'],
            ]);
        }
    }
}
