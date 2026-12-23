<?php

namespace App\Actions\Sales;

use App\Models\FinancialAccount;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Services\FinancialService;
use App\Services\Inventory\StockManagerService;
use Illuminate\Support\Facades\DB;

class CreateSaleReturnAction
{
    public function __construct(
        private StockManagerService $stockManager,
        private FinancialService $financialService,
    ) {
    }

    /**
     * Regista uma devolução parcial ou total de venda (Nota de Crédito interna).
     *
     * @param  array<int, array{sale_item_id:int, quantity:float, restock?:bool}>  $items
     */
    public function execute(
        Sale $sale,
        array $items,
        string $refundMethod,
        string $reason,
        ?string $notes = null,
        ?int $userId = null
    ): SaleReturn {
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Informe o motivo da devolução.');
        }

        if (empty($items)) {
            throw new \InvalidArgumentException('Seleccione pelo menos um artigo para devolver.');
        }

        return DB::transaction(function () use ($sale, $items, $refundMethod, $reason, $notes, $userId): SaleReturn {
            $userId ??= auth()->id();
            $tenantId = (int) (current_tenant_id() ?? auth()->user()?->tenant_id ?? $sale->tenant_id);

            $lockedSale = Sale::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->with('items.product')
                ->lockForUpdate()
                ->findOrFail($sale->id);

            $saleItems = $lockedSale->items->keyBy('id');

            // Quantidades já devolvidas em devoluções anteriores
            $alreadyReturned = SaleReturnItem::query()
                ->whereIn('sale_item_id', $saleItems->keys())
                ->selectRaw('sale_item_id, SUM(quantity) as returned_qty')
                ->groupBy('sale_item_id')
                ->pluck('returned_qty', 'sale_item_id');

            $returnNumber = $this->generateReturnNumber($tenantId);
            $prepared = [];
            $totalRefund = 0.0;

            foreach ($items as $row) {
                $saleItemId = (int) ($row['sale_item_id'] ?? 0);
                $qty = round((float) ($row['quantity'] ?? 0), 3);
                $restock = (bool) ($row['restock'] ?? true);

                if ($qty <= 0) {
                    continue;
                }

                /** @var SaleItem|null $saleItem */
                $saleItem = $saleItems->get($saleItemId);
                if (!$saleItem) {
                    throw new \InvalidArgumentException('Artigo inválido para esta venda.');
                }

                $soldQty = (float) $saleItem->quantity;
                $returnedQty = (float) ($alreadyReturned->get($saleItemId) ?? 0);
                $availableQty = round($soldQty - $returnedQty, 3);

                if ($qty > $availableQty) {
                    throw new \InvalidArgumentException(
                        "Quantidade devolvida superior ao saldo disponível para {$saleItem->product_name} (disponível: {$availableQty})."
                    );
                }

                // Preço unitário efetivo da linha (suporta descontos de linha)
                $lineTotal = (float) $saleItem->total_price;
                $effectiveUnitPrice = $soldQty > 0 ? round($lineTotal / $soldQty, 4) : (float) $saleItem->unit_price;
                $refundLine = round($effectiveUnitPrice * $qty, 2);

                $prepared[] = [
                    'sale_item'    => $saleItem,
                    'quantity'     => $qty,
                    'unit_price'   => round($effectiveUnitPrice, 2),
                    'total_amount' => $refundLine,
                    'restock'      => $restock,
                ];

                $totalRefund += $refundLine;
            }

            if (empty($prepared)) {
                throw new \InvalidArgumentException('Indique uma quantidade superior a zero em pelo menos um artigo.');
            }

            $saleReturn = SaleReturn::create([
                'tenant_id'     => $tenantId,
                'branch_id'     => $lockedSale->branch_id,
                'sale_id'       => $lockedSale->id,
                'user_id'       => $userId,
                'return_number' => $returnNumber,
                'refund_method' => $refundMethod,
                'total_refund'  => round($totalRefund, 2),
                'reason'        => $reason,
                'notes'         => $notes,
                'return_date'   => now()->toDateString(),
            ]);

            foreach ($prepared as $line) {
                /** @var SaleItem $saleItem */
                $saleItem = $line['sale_item'];

                SaleReturnItem::create([
                    'sale_return_id' => $saleReturn->id,
                    'sale_item_id'   => $saleItem->id,
                    'product_id'     => $saleItem->product_id,
                    'quantity'       => $line['quantity'],
                    'unit_price'     => $line['unit_price'],
                    'total_amount'   => $line['total_amount'],
                    'restock'        => $line['restock'],
                ]);

                if ($line['restock'] && $saleItem->product_id) {
                    $this->stockManager->adjustStock(
                        productId: (int) $saleItem->product_id,
                        quantity: (float) $line['quantity'],
                        type: 'in',
                        branchId: $lockedSale->branch_id,
                        userId: $userId,
                        reason: "Devolução {$returnNumber} (Venda #{$lockedSale->id})",
                        referenceId: $saleReturn->id,
                        enforceAvailability: false,
                    );
                }
            }

            // Registo no livro-razão quando há reembolso monetário direto
            if ($refundMethod !== 'store_credit' && $totalRefund > 0) {
                $this->recordLedgerRefund($tenantId, $lockedSale, $saleReturn, $refundMethod, round($totalRefund, 2));
            }

            return $saleReturn->load('items.product');
        });
    }

    private function generateReturnNumber(int $tenantId): string
    {
        $year = now()->format('Y');
        $prefix = "NC-{$year}-";

        $last = SaleReturn::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('return_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('return_number');

        $nextSeq = 1;
        if (is_string($last) && str_starts_with($last, $prefix)) {
            $nextSeq = ((int) substr($last, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function recordLedgerRefund(
        int $tenantId,
        Sale $sale,
        SaleReturn $saleReturn,
        string $refundMethod,
        float $amount
    ): void {
        try {
            $account = FinancialAccount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->when($refundMethod === 'cash', fn ($q) => $q->where('type', 'cash'))
                ->when(in_array($refundMethod, ['mpesa', 'emola'], true), fn ($q) => $q->where('type', 'mobile_money'))
                ->when(in_array($refundMethod, ['card', 'transfer'], true), fn ($q) => $q->where('type', 'bank'))
                ->when($sale->branch_id, fn ($q) => $q->orderByRaw('CASE WHEN branch_id = ? THEN 0 ELSE 1 END', [$sale->branch_id]))
                ->orderBy('sort_order')
                ->first();

            if (!$account) {
                return;
            }

            $this->financialService->recordTransaction([
                'tenant_id'        => $tenantId,
                'branch_id'        => $sale->branch_id,
                'account_id'       => $account->id,
                'type'             => 'refund',
                'direction'        => 'out',
                'amount'           => $amount,
                'description'      => "Reembolso devolução {$saleReturn->return_number} (Venda #{$sale->id})",
                'transaction_date' => now()->toDateString(),
                'reference_type'   => SaleReturn::class,
                'reference_id'     => $saleReturn->id,
                'notes'            => $saleReturn->reason,
            ]);
        } catch (\Throwable) {
            // Não bloqueia a devolução se a contabilidade do tenant não estiver configurada.
        }
    }
}
