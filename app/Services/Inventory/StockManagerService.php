<?php

namespace App\Services\Inventory;

use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;

class StockManagerService
{
    /**
     * Obter quantidade em stock para produto em uma filial específica.
     */
    public function getStock(int $productId, ?int $branchId = null): float
    {
        $product = Product::find($productId);
        if (!$product) {
            return 0.0;
        }

        // Se for serviço, stock físico não se aplica (permite venda contínua)
        if ($product->type === 'service') {
            return 999999.0;
        }

        // Se o produto consome stock de outro produto vinculado
        if ($product->linked_product_id) {
            return $this->getStock($product->linked_product_id, $branchId);
        }

        $branchId ??= current_branch_id();

        if ($branchId) {
            $pb = ProductBranch::where('product_id', $productId)
                ->where('branch_id', $branchId)
                ->first();
            if ($pb) {
                return (float) $pb->stock_quantity;
            }
        }

        return (float) $product->stock_quantity;
    }

    /**
     * Ajustar stock em filial (entrada, saída, ajuste).
     */
    public function adjustStock(int $productId, float $quantity, string $type = 'out', ?int $branchId = null, ?int $userId = null, string $reason = 'Ajuste', ?int $referenceId = null, bool $enforceAvailability = true): ?StockMovement
    {
        $branchId ??= current_branch_id();
        $userId ??= auth()->id();

        return DB::transaction(function () use ($productId, $quantity, $type, $branchId, $userId, $reason, $referenceId, $enforceAvailability): ?StockMovement {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $tenantId = $product->tenant_id ?: current_tenant_id();

            // Se for serviço, não movimenta stock físico
            if ($product->type === 'service') {
                return null;
            }

            // Se for produto com vínculo de insumo
            if ($product->linked_product_id) {
                return $this->adjustStock($product->linked_product_id, $quantity, $type, $branchId, $userId, "$reason (via {$product->name})", $referenceId, $enforceAvailability);
            }

            // S9 (P4): sem stock negativo (stock da filial quando existe), salvo permissão da empresa.
            if ($type === 'out' && $enforceAvailability) {
                \App\Support\Inventory\StockAvailability::assertCanRemove($product, $quantity, $branchId, true);
            }

            // 2.1: guardar o stock global ANTES do ajuste. Uma filial sem linha ainda herda
            // o global (getStock/assertCanRemove fazem fallback), por isso uma nova linha de
            // filial tem de partir do global de ANTES deste movimento e ser ajustada UMA só
            // vez. Antes copiava-se o global JÁ decrementado e voltava-se a decrementar (dupla baixa).
            $globalStockBeforeAdjust = (float) $product->stock_quantity;

            // Atualizar stock global do produto
            if ($type === 'out') {
                $product->decrement('stock_quantity', $quantity);
            } else {
                $product->increment('stock_quantity', $quantity);
            }

            // Atualizar stock específico da filial se branchId existir
            if ($branchId) {
                $pb = ProductBranch::where('tenant_id', $tenantId)
                    ->where('product_id', $productId)
                    ->where('branch_id', $branchId)
                    ->lockForUpdate()
                    ->first();

                if (!$pb) {
                    $pb = ProductBranch::create([
                        'tenant_id'       => $tenantId,
                        'product_id'      => $productId,
                        'branch_id'       => $branchId,
                        'stock_quantity'  => $globalStockBeforeAdjust,
                        'min_stock_level' => $product->min_stock_level ?? 5,
                    ]);
                }

                if ($type === 'out') {
                    $pb->decrement('stock_quantity', $quantity);
                } else {
                    $pb->increment('stock_quantity', $quantity);
                }
            }

            // Registar movimentação no log
            return StockMovement::create([
                'tenant_id'     => $tenantId,
                'branch_id'     => $branchId,
                'product_id'    => $productId,
                'user_id'       => $userId,
                'movement_type' => $type,
                'quantity'      => $quantity,
                'reason'        => $reason,
                'reference_id'  => $referenceId,
                'movement_date' => now()->toDateString(),
            ]);
        });
    }

    /**
     * C12-B: saída de uma venda que JÁ ocorreu (POS offline). Com o stock negativo desactivado,
     * desconta apenas o que existe (stock da filial quando há registo por filial, senão o global),
     * com as linhas bloqueadas, e devolve a falta para revisão. Nunca deixa o stock abaixo de zero.
     *
     * @return array{product_id:int, physical:bool, available:int, deducted:int, shortfall:int}
     */
    public function removeUpToAvailable(int $productId, float $quantity, ?int $branchId, ?int $userId, string $reason, ?int $referenceId): array
    {
        $branchId ??= current_branch_id();

        return DB::transaction(function () use ($productId, $quantity, $branchId, $userId, $reason, $referenceId): array {
            $product = Product::withoutGlobalScopes()->whereKey($productId)->lockForUpdate()->firstOrFail();
            if ($product->linked_product_id) {
                return $this->removeUpToAvailable((int) $product->linked_product_id, $quantity, $branchId, $userId, "$reason (via {$product->name})", $referenceId);
            }
            if (!in_array($product->type ?? 'product', ['product', 'physical'], true)) {
                return ['product_id' => $product->id, 'physical' => false, 'available' => 0, 'deducted' => 0, 'shortfall' => 0];
            }

            if (\App\Support\Inventory\StockAvailability::negativeAllowed($product->tenant_id)) {
                $this->adjustStock($product->id, $quantity, 'out', $branchId, $userId, $reason, $referenceId, false);

                return ['product_id' => $product->id, 'physical' => true, 'available' => (float) $product->stock_quantity, 'deducted' => $quantity, 'shortfall' => 0];
            }

            $available = null;
            if ($branchId) {
                $available = ProductBranch::withoutGlobalScopes()->where('product_id', $product->id)
                    ->where('branch_id', $branchId)->lockForUpdate()->value('stock_quantity');
            }
            $available = (float) ($available ?? $product->stock_quantity);
            $deducted = max(0, min($quantity, $available));

            if ($deducted > 0) {
                $this->adjustStock($product->id, $deducted, 'out', $branchId, $userId, $reason, $referenceId, true);
            }

            return ['product_id' => $product->id, 'physical' => true, 'available' => $available, 'deducted' => $deducted, 'shortfall' => $quantity - $deducted];
        });
    }

    /**
     * Transferir stock entre filiais.
     */
    public function transferStock(int $productId, int $fromBranchId, int $toBranchId, float $quantity, ?string $notes = null, ?int $userId = null): StockTransfer
    {
        return app(\App\Actions\Inventory\TransferStockBetweenBranchesAction::class)->execute(
            productId: $productId,
            fromBranchId: $fromBranchId,
            toBranchId: $toBranchId,
            quantity: $quantity,
            notes: $notes,
            userId: $userId
        );
    }
}
