<?php

namespace App\Actions\Inventory;

use App\Models\Branch;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;

class TransferStockBetweenBranchesAction
{
    /**
     * Transfere stock de um produto entre duas filiais do mesmo tenant com lock pessimista.
     */
    public function execute(
        int $productId,
        int $fromBranchId,
        int $toBranchId,
        float $quantity,
        ?string $notes = null,
        ?int $userId = null
    ): StockTransfer {
        if ($fromBranchId === $toBranchId) {
            throw new \InvalidArgumentException('A filial de origem e a filial de destino devem ser diferentes.');
        }

        if ($quantity <= 0) {
            throw new \InvalidArgumentException('A quantidade a transferir deve ser superior a zero.');
        }

        return DB::transaction(function () use ($productId, $fromBranchId, $toBranchId, $quantity, $notes, $userId): StockTransfer {
            $userId ??= auth()->id();
            $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
            if (!$tenantId) {
                throw new \InvalidArgumentException('Não foi possível identificar a empresa desta transferência.');
            }

            $product = Product::query()
                ->where('tenant_id', $tenantId)
                ->whereIn('type', ['product', 'physical'])
                ->where('is_active', true)
                ->findOrFail($productId);

            $branchIds = Branch::query()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereIn('id', [$fromBranchId, $toBranchId])
                ->pluck('id');

            if ($branchIds->count() !== 2) {
                throw new \InvalidArgumentException('As filiais devem estar activas e pertencer à mesma empresa.');
            }

            // 1. Lock na filial de origem e verificação de saldo disponível
            $source = ProductBranch::where('tenant_id', $tenantId)
                ->where('product_id', $productId)
                ->where('branch_id', $fromBranchId)
                ->lockForUpdate()
                ->first();

            if (!$source || $source->stock_quantity < $quantity) {
                throw new InsufficientStockException(
                    productName: $product->name,
                    available: (float) ($source?->stock_quantity ?? 0),
                    requested: $quantity,
                );
            }

            $source->decrement('stock_quantity', $quantity);

            // 2. Lock ou criação na filial de destino e incremento
            $dest = ProductBranch::where('tenant_id', $tenantId)
                ->where('product_id', $productId)
                ->where('branch_id', $toBranchId)
                ->lockForUpdate()
                ->first();

            if (!$dest) {
                $dest = ProductBranch::create([
                    'tenant_id'       => $tenantId,
                    'product_id'      => $productId,
                    'branch_id'       => $toBranchId,
                    'stock_quantity'  => 0,
                    'min_stock_level' => $product?->min_stock_level ?? 5,
                ]);
            }

            $dest->increment('stock_quantity', $quantity);

            // 3. Registar a transferência
            return StockTransfer::create([
                'tenant_id'      => $tenantId,
                'from_branch_id' => $fromBranchId,
                'to_branch_id'   => $toBranchId,
                'user_id'        => $userId,
                'product_id'     => $productId,
                'quantity'       => $quantity,
                'status'         => 'completed',
                'transfer_date'  => now()->toDateString(),
                'notes'          => $notes,
            ]);
        });
    }
}
