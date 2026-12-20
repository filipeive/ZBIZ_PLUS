<?php

namespace App\Services\Sales;

use App\Models\Debt;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\SaleAdjustmentAudit;
use App\Models\StockMovement;
use App\Services\FinancialService;
use App\Services\Inventory\StockManagerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * C6.4 — eliminação de venda transaccional, idempotente e consistente entre módulos.
 *
 * Numa só transacção, com lock da venda:
 *  - recusa se a venda tem origem ou continuação noutro módulo (dívida, encomenda, cotação):
 *    eliminá-la deixaria esses registos a apontar para uma venda inexistente e os
 *    recebimentos de dívida no razão sem documento;
 *  - repõe exactamente as baixas de stock registadas para a venda (na filial, quando a baixa
 *    foi feita por filial — POS); sem baixa identificável para um produto físico, recusa;
 *  - estorna os lançamentos da venda no razão do próprio tenant;
 *  - regista quem eliminou, por que canal, o valor e o motivo;
 *  - um segundo pedido (duplo clique, reenvio) encontra a venda já eliminada e não repete nada.
 *
 * Não altera regras fiscais: a eliminação continua física, como antes (ver relatório C6.4).
 */
class SaleDeletionService
{
    public const TYPE_SALE_DELETED = 'sale_deleted';

    public function __construct(
        protected FinancialService $financialService,
        protected StockManagerService $stockService,
    ) {}

    /**
     * @return string 'deleted' | 'already_deleted'
     */
    public function delete(int $saleId, int $tenantId, ?int $userId, string $channel, ?string $reason = null): string
    {
        return DB::transaction(function () use ($saleId, $tenantId, $userId, $channel, $reason) {
            $sale = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->whereKey($saleId)
                ->lockForUpdate()
                ->first();

            if (! $sale) {
                return 'already_deleted';
            }

            $this->assertNoDependents($sale);
            $movements = $this->saleStockMovements($sale);

            foreach ($movements as $movement) {
                $this->restoreStock($sale, $movement, $userId);
            }

            $this->financialService->reverseTransactionsForReference(Sale::class, $sale->id, $sale->tenant_id);

            SaleAdjustmentAudit::withoutGlobalScopes()->create([
                'tenant_id'        => $sale->tenant_id,
                'branch_id'        => $sale->branch_id,
                'sale_id'          => $sale->id,
                'user_id'          => $userId,
                'type'             => self::TYPE_SALE_DELETED,
                'channel'          => $channel,
                'authorized_value' => $sale->total_amount,
                'applied_value'    => 0,
                'amount'           => $sale->total_amount,
                'reason'           => $reason !== null ? mb_substr($reason, 0, 255) : null,
            ]);

            $sale->items()->delete();
            $sale->delete();

            return 'deleted';
        });
    }

    protected function assertNoDependents(Sale $sale): void
    {
        $debt = Debt::withoutGlobalScopes()
            ->where('tenant_id', $sale->tenant_id)
            ->where(fn ($q) => $q->where('sale_id', $sale->id)->orWhere('generated_sale_id', $sale->id))
            ->exists();
        if ($debt) {
            $this->refuse('Esta venda está ligada a uma dívida (venda a crédito ou liquidação). Cancele ou regularize a dívida; a venda não pode ser eliminada isoladamente.');
        }

        if (Order::withoutGlobalScopes()->where('tenant_id', $sale->tenant_id)->where('sale_id', $sale->id)->exists()) {
            $this->refuse('Esta venda foi gerada a partir de uma encomenda e não pode ser eliminada isoladamente.');
        }

        if (Quotation::withoutGlobalScopes()->where('tenant_id', $sale->tenant_id)->where('converted_sale_id', $sale->id)->exists()) {
            $this->refuse('Esta venda foi gerada a partir de uma cotação e não pode ser eliminada isoladamente.');
        }

        // C12-B: com uma revisão de stock pendente a baixa da venda ainda não está fechada.
        if (\App\Models\StockReview::withoutGlobalScopes()->where('tenant_id', $sale->tenant_id)->where('sale_id', $sale->id)->where('status', 'pending')->exists()) {
            $this->refuse('Esta venda offline tem uma revisão de stock pendente. Regularize-a antes de eliminar a venda.');
        }
    }

    /**
     * Baixas de stock registadas para esta venda. O movimento guarda reference_id sem tipo, por
     * isso só contam saídas com o motivo dos canais de venda e de produtos da própria venda
     * (ou do produto a que estão vinculados).
     */
    protected function saleStockMovements(Sale $sale)
    {
        $sale->loadMissing('items.product');

        $productIds = [];
        $needsStock = false;
        foreach ($sale->items as $item) {
            if (! $item->product) {
                continue;
            }
            $productIds[] = $item->product->id;
            if ($item->product->linked_product_id) {
                $productIds[] = $item->product->linked_product_id;
                $needsStock = true;
            } elseif ($item->product->isPhysical()) {
                $needsStock = true;
            }
        }

        $movements = StockMovement::withoutGlobalScopes()
            ->where('tenant_id', $sale->tenant_id)
            ->where('reference_id', $sale->id)
            ->where('movement_type', 'out')
            ->whereIn('product_id', array_unique($productIds) ?: [0])
            ->where(fn ($q) => $q->where('reason', 'like', 'Venda%')->orWhere('reason', 'like', 'Conversão da Cotação%'))
            ->lockForUpdate()
            ->get();

        // C12-B: venda offline sem stock em que a divergência foi aceite sem movimento: nada a repor.
        $explainedByReview = \App\Models\StockReview::withoutGlobalScopes()->where('tenant_id', $sale->tenant_id)->where('sale_id', $sale->id)->exists();
        if ($needsStock && $movements->isEmpty() && !$explainedByReview) {
            $this->refuse('Não foi encontrada a baixa de stock desta venda. A eliminação foi recusada para não repor stock que não foi descontado; corrija o stock por ajuste manual.');
        }

        return $movements;
    }

    protected function restoreStock(Sale $sale, StockMovement $movement, ?int $userId): void
    {
        $reason = "Reversão da venda #{$sale->id} eliminada";

        // A venda POS desconta stock global e da filial (StockManagerService); os outros canais
        // só o stock global (Product::updateStock). A reposição segue o mesmo caminho.
        if (str_starts_with((string) $movement->reason, 'Venda POS #')) {
            $this->stockService->adjustStock((int) $movement->product_id, (int) $movement->quantity, 'in', $movement->branch_id ?: $sale->branch_id, $userId, $reason, $sale->id);

            return;
        }

        $product = Product::withoutGlobalScopes()->whereKey($movement->product_id)->lockForUpdate()->first();
        if ($product) {
            $product->increment('stock_quantity', (int) $movement->quantity);
            StockMovement::withoutGlobalScopes()->create([
                'tenant_id'     => $sale->tenant_id,
                'branch_id'     => $movement->branch_id,
                'product_id'    => $product->id,
                'user_id'       => $userId,
                'movement_type' => 'in',
                'quantity'      => (int) $movement->quantity,
                'reason'        => $reason,
                'reference_id'  => $sale->id,
                'movement_date' => now()->toDateString(),
            ]);
        }
    }

    protected function refuse(string $message): never
    {
        throw ValidationException::withMessages(['sale' => $message]);
    }
}
