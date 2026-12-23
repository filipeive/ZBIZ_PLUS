<?php

namespace App\Actions\Inventory;

use App\Models\Branch;
use App\Models\InventoryCount;
use App\Models\InventoryCountItem;
use App\Models\Product;
use App\Services\Inventory\StockManagerService;
use Illuminate\Support\Facades\DB;

class InventoryCountAction
{
    public function __construct(
        private StockManagerService $stockManager,
    ) {
    }

    /**
     * Inicia uma sessão de inventário físico com snapshot do stock actual da filial.
     */
    public function createSnapshot(int $branchId, ?string $notes = null, ?int $userId = null): InventoryCount
    {
        return DB::transaction(function () use ($branchId, $notes, $userId): InventoryCount {
            $userId ??= auth()->id();
            $tenantId = (int) (current_tenant_id() ?? auth()->user()?->tenant_id);
            if ($tenantId <= 0) {
                throw new \InvalidArgumentException('Empresa não identificada.');
            }

            $branch = Branch::query()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->findOrFail($branchId);

            $countNumber = $this->generateCountNumber($tenantId);

            $count = InventoryCount::create([
                'tenant_id'    => $tenantId,
                'branch_id'    => $branch->id,
                'user_id'      => $userId,
                'count_number' => $countNumber,
                'status'       => 'draft',
                'count_date'   => now()->toDateString(),
                'notes'        => $notes,
            ]);

            $products = Product::query()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereIn('type', ['product', 'physical'])
                ->whereNull('linked_product_id')
                ->orderBy('name')
                ->get(['id', 'stock_quantity']);

            foreach ($products as $product) {
                $sysQty = $this->stockManager->getStock($product->id, $branch->id);

                InventoryCountItem::create([
                    'inventory_count_id' => $count->id,
                    'product_id'         => $product->id,
                    'system_quantity'    => $sysQty,
                    'counted_quantity'   => null,
                    'difference'         => 0,
                ]);
            }

            return $count->load('items.product');
        });
    }

    /**
     * Guarda as quantidades contadas em modo rascunho.
     *
     * @param  array<int, array{id:int, counted_quantity:float|string|null, notes?:string|null}>  $items
     */
    public function saveCounts(InventoryCount $count, array $items): void
    {
        DB::transaction(function () use ($count, $items): void {
            $tenantId = (int) (current_tenant_id() ?? auth()->user()?->tenant_id ?? $count->tenant_id);
            $locked = InventoryCount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($count->id);

            if ($locked->status !== 'draft') {
                throw new \InvalidArgumentException('Apenas contagens em rascunho podem ser editadas.');
            }

            foreach ($items as $row) {
                $itemId = (int) ($row['id'] ?? 0);
                if ($itemId <= 0) {
                    continue;
                }

                $item = InventoryCountItem::query()
                    ->where('inventory_count_id', $locked->id)
                    ->find($itemId);

                if (!$item) {
                    continue;
                }

                $raw = $row['counted_quantity'] ?? null;
                if ($raw === '' || $raw === null) {
                    $item->update([
                        'counted_quantity' => null,
                        'difference'       => 0,
                        'notes'            => $row['notes'] ?? $item->notes,
                    ]);
                    continue;
                }

                $counted = max(0, round((float) $raw, 3));
                $diff = round($counted - (float) $item->system_quantity, 3);

                $item->update([
                    'counted_quantity' => $counted,
                    'difference'       => $diff,
                    'notes'            => $row['notes'] ?? $item->notes,
                ]);
            }
        });
    }

    /**
     * Aprova e aplica os ajustes de divergência no stock (operação idempotente).
     */
    public function applyAdjustments(InventoryCount $count, ?int $userId = null): int
    {
        return DB::transaction(function () use ($count, $userId): int {
            $userId ??= auth()->id();
            $tenantId = (int) (current_tenant_id() ?? auth()->user()?->tenant_id ?? $count->tenant_id);
            $locked = InventoryCount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($count->id);

            if ($locked->status !== 'draft') {
                throw new \InvalidArgumentException('Esta contagem já foi aplicada ou cancelada.');
            }

            $adjusted = 0;

            foreach ($locked->items as $item) {
                if ($item->counted_quantity === null) {
                    continue;
                }

                $diff = round((float) $item->counted_quantity - (float) $item->system_quantity, 3);
                if (abs($diff) < 0.0001) {
                    continue;
                }

                $type = $diff > 0 ? 'in' : 'out';
                $qty = abs($diff);

                $this->stockManager->adjustStock(
                    productId: (int) $item->product_id,
                    quantity: $qty,
                    type: $type,
                    branchId: (int) $locked->branch_id,
                    userId: $userId,
                    reason: "Inventário físico {$locked->count_number}",
                    referenceId: $locked->id,
                    enforceAvailability: false,
                );

                $item->update(['difference' => $diff]);
                $adjusted++;
            }

            $locked->update([
                'status'      => 'applied',
                'approved_by' => $userId,
                'approved_at' => now(),
            ]);

            return $adjusted;
        });
    }

    public function cancel(InventoryCount $count): void
    {
        DB::transaction(function () use ($count): void {
            $tenantId = (int) (current_tenant_id() ?? auth()->user()?->tenant_id ?? $count->tenant_id);
            $locked = InventoryCount::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->findOrFail($count->id);

            if ($locked->status !== 'draft') {
                throw new \InvalidArgumentException('Apenas contagens em rascunho podem ser canceladas.');
            }

            $locked->update(['status' => 'cancelled']);
        });
    }

    private function generateCountNumber(int $tenantId): string
    {
        $year = now()->format('Y');
        $prefix = "INV-{$year}-";

        $last = InventoryCount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('count_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('count_number');

        $nextSeq = 1;
        if (is_string($last) && str_starts_with($last, $prefix)) {
            $nextSeq = ((int) substr($last, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
