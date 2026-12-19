<?php

namespace App\Actions\Sales;

use App\Models\Sale;
use App\Models\SaleAdjustmentAudit;
use App\Services\DiscountService;
use App\Services\Sales\SalePricingService;
use App\Services\FinancialService;
use Illuminate\Support\Facades\DB;

class ApplySaleDiscountAction
{
    public function __construct(
        protected DiscountService $discountService,
        protected FinancialService $financialService,
        protected SalePricingService $pricing
    ) {}

    /**
     * Aplica desconto geral à venda ou a um item específico da venda dentro de transação atómica,
     * recalculando totais e sincronizando o Livro-Razão Financeiro.
     */
    public function execute(
        Sale $sale,
        float $discountValue,
        string $discountType = 'fixed',
        ?string $discountReason = null,
        ?int $itemId = null
    ): string {
        return DB::transaction(function () use ($sale, $discountValue, $discountType, $discountReason, $itemId): string {
            /** @var Sale $lockedSale */
            $lockedSale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            $this->assertRecalculable($lockedSale);

            if ($discountType === 'percentage' && ($discountValue < 0 || $discountValue > 100)) {
                throw new \DomainException('A percentagem de desconto tem de estar entre 0 e 100.');
            }

            $totalBefore = SalePricingService::money($lockedSale->total_amount);

            if ($itemId !== null) {
                $item = $lockedSale->items()->whereKey($itemId)->lockForUpdate()->firstOrFail();

                // C2: o desconto do item nunca excede o valor original da linha.
                $lineOriginal = SalePricingService::lineGross(
                    SalePricingService::money($item->original_unit_price),
                    SalePricingService::quantity($item->quantity)
                );
                $requested = $discountType === 'percentage'
                    ? SalePricingService::money(bcdiv(bcmul($lineOriginal, SalePricingService::money($discountValue), 6), '100', 6))
                    : SalePricingService::money($discountValue);

                if (SalePricingService::compare($requested, $lineOriginal) > 0) {
                    throw new \DomainException("O desconto ({$requested} MT) excede o valor da linha ({$lineOriginal} MT).");
                }

                $this->discountService->applyItemDiscount(
                    $item,
                    $discountValue,
                    $discountType,
                    $discountReason
                );

                $message = 'Desconto aplicado ao item com sucesso.';
                $auditType = SaleAdjustmentAudit::TYPE_LINE_DISCOUNT;
                $auditItem = $item;
            } else {
                // C2: o desconto geral nunca excede o subtotal ainda não descontado.
                $items = $lockedSale->items()->get();
                $subtotal = '0.00';
                $currentDiscount = '0.00';
                foreach ($items as $saleItem) {
                    $subtotal = SalePricingService::add($subtotal, SalePricingService::lineGross(
                        SalePricingService::money($saleItem->original_unit_price),
                        SalePricingService::quantity($saleItem->quantity)
                    ));
                    $currentDiscount = SalePricingService::add($currentDiscount, SalePricingService::money($saleItem->discount_amount));
                }
                $available = SalePricingService::sub($subtotal, $currentDiscount);
                $requested = $discountType === 'percentage'
                    ? SalePricingService::money(bcdiv(bcmul($subtotal, SalePricingService::money($discountValue), 6), '100', 6))
                    : SalePricingService::money($discountValue);

                if (SalePricingService::compare($requested, $available) > 0) {
                    throw new \DomainException("O desconto ({$requested} MT) excede o valor ainda não descontado da venda ({$available} MT).");
                }

                $this->discountService->applyGeneralDiscount(
                    $lockedSale,
                    $discountValue,
                    $discountType,
                    $discountReason
                );

                $message = 'Desconto geral aplicado à venda com sucesso.';
                $auditType = SaleAdjustmentAudit::TYPE_SALE_DISCOUNT;
                $auditItem = null;
            }

            $freshSale = $lockedSale->fresh();
            $this->financialService->syncSaleTransaction($freshSale);

            $this->pricing->audit([
                'tenant_id'        => $freshSale->tenant_id,
                'branch_id'        => $freshSale->branch_id,
                'sale_id'          => $freshSale->id,
                'sale_item_id'     => $auditItem?->id,
                'product_id'       => $auditItem?->product_id,
                'user_id'          => auth()->id(),
                'type'             => $auditType,
                'channel'          => 'post_sale',
                'authorized_value' => $totalBefore,
                'applied_value'    => SalePricingService::money($freshSale->total_amount),
                'amount'           => $requested,
                'reason'           => $discountReason,
            ]);

            return $message;
        });
    }

    /**
     * Remove desconto de um item específico ou o desconto geral da venda de forma atómica.
     */
    public function remove(Sale $sale, ?int $itemId = null): string
    {
        return DB::transaction(function () use ($sale, $itemId): string {
            /** @var Sale $lockedSale */
            $lockedSale = Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            $this->assertRecalculable($lockedSale);

            if ($itemId !== null) {
                $item = $lockedSale->items()->whereKey($itemId)->lockForUpdate()->firstOrFail();
                $this->discountService->removeItemDiscount($item);
                $message = 'Desconto removido do item com sucesso.';
            } else {
                $lockedSale->update([
                    'discount_amount'     => $lockedSale->items->sum('discount_amount'),
                    'discount_percentage' => null,
                    'discount_type'       => null,
                    'discount_reason'     => null,
                ]);
                $lockedSale->calculateTotals();
                $message = 'Desconto geral removido da venda com sucesso.';
            }

            $this->financialService->syncSaleTransaction($lockedSale->fresh());

            return $message;
        });
    }

    /**
     * Os descontos pós-venda recalculam os totais a partir dos itens (Sale::calculateTotals).
     * Vendas sem preço original nos itens (vendas POS antigas) ou com desconto global não
     * distribuído pelos itens (vendas POS) ficariam com o total errado: recusar.
     */
    protected function assertRecalculable(Sale $sale): void
    {
        // C3: numa venda a crédito o desconto alteraria o total sem acertar a dívida.
        if ($sale->payment_method === 'credit') {
            throw new \DomainException('Venda a crédito: o desconto pós-venda alteraria o total sem acertar a dívida. Ajuste através do módulo de dívidas.');
        }

        $items = $sale->items()->get();

        foreach ($items as $item) {
            if ((float) $item->original_unit_price <= 0 && (float) $item->unit_price > 0) {
                throw new \DomainException('Esta venda não tem o preço original registado nos itens; o desconto pós-venda não pode ser aplicado sem alterar indevidamente o total.');
            }
        }

        $itemsDiscount = SalePricingService::money($items->sum(fn ($item) => (float) $item->discount_amount));
        $saleDiscount = SalePricingService::money($sale->discount_amount);

        if (SalePricingService::compare($saleDiscount, $itemsDiscount) !== 0) {
            throw new \DomainException('Esta venda tem um desconto global não distribuído pelos itens; o desconto pós-venda não pode ser aplicado sem alterar indevidamente o total.');
        }
    }
}
