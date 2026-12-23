<?php

namespace App\Actions\Inventory;

use App\Exceptions\InsufficientStockException;
use App\Models\Branch;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransferStockBetweenBranchesAction
{
    /**
     * Transfere stock imediato de um único produto (compatibilidade com chamadas diretas/testes).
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
            $tenantId = $this->resolveTenantId();

            $product = $this->findActiveTransferableProduct($tenantId, $productId);
            $this->assertActiveTenantBranches($tenantId, $fromBranchId, $toBranchId);

            $this->decrementSourceStock($tenantId, $product, $fromBranchId, $quantity);
            $this->incrementDestinationStock($tenantId, $product, $toBranchId, $quantity);

            return StockTransfer::create([
                'tenant_id'      => $tenantId,
                'guide_number'   => $this->generateGuideNumber($tenantId),
                'from_branch_id' => $fromBranchId,
                'to_branch_id'   => $toBranchId,
                'user_id'        => $userId,
                'product_id'     => $productId,
                'quantity'       => $quantity,
                'status'         => 'completed',
                'received_by'    => $userId,
                'received_at'    => now(),
                'transfer_date'  => now()->toDateString(),
                'notes'          => $notes,
            ]);
        });
    }

    /**
     * Emite uma Guia de Remessa com vários produtos em estado "pending" (em trânsito).
     * Abate o stock na origem imediatamente e notifica a filial de destino.
     *
     * @param  array<int, array{product_id:int, quantity:float}>  $items
     * @return array{guide_number: string, transfers: Collection<int, StockTransfer>}
     */
    public function dispatchGuide(
        array $items,
        int $fromBranchId,
        int $toBranchId,
        ?string $notes = null,
        ?int $userId = null
    ): array {
        if ($fromBranchId === $toBranchId) {
            throw new \InvalidArgumentException('A filial de origem e a filial de destino devem ser diferentes.');
        }

        if (empty($items)) {
            throw new \InvalidArgumentException('Adicione pelo menos um produto à guia de remessa.');
        }

        // Consolidar quantidades se o mesmo produto aparecer repetido
        $consolidated = [];
        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (float) ($item['quantity'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                throw new \InvalidArgumentException('Todos os itens devem ter produto e quantidade válida.');
            }
            $consolidated[$productId] = ($consolidated[$productId] ?? 0.0) + $qty;
        }

        return DB::transaction(function () use ($consolidated, $fromBranchId, $toBranchId, $notes, $userId): array {
            $userId ??= auth()->id();
            $tenantId = $this->resolveTenantId();
            $branches = $this->assertActiveTenantBranches($tenantId, $fromBranchId, $toBranchId);

            $guideNumber = $this->generateGuideNumber($tenantId);
            $transfers = collect();

            foreach ($consolidated as $productId => $quantity) {
                $product = $this->findActiveTransferableProduct($tenantId, (int) $productId);
                $this->decrementSourceStock($tenantId, $product, $fromBranchId, (float) $quantity);

                $transfers->push(StockTransfer::create([
                    'tenant_id'      => $tenantId,
                    'guide_number'   => $guideNumber,
                    'from_branch_id' => $fromBranchId,
                    'to_branch_id'   => $toBranchId,
                    'user_id'        => $userId,
                    'product_id'     => $product->id,
                    'quantity'       => $quantity,
                    'status'         => 'pending',
                    'transfer_date'  => now()->toDateString(),
                    'notes'          => $notes,
                ]));
            }

            $fromName = $branches->get($fromBranchId)?->name ?? "#{$fromBranchId}";
            $toName = $branches->get($toBranchId)?->name ?? "#{$toBranchId}";

            $this->notifyBranchUsers(
                tenantId: $tenantId,
                branchId: $toBranchId,
                excludeUserId: null,
                title: __('stock_transfers.notif_dispatched_title', ['guide' => $guideNumber]),
                message: __('stock_transfers.notif_dispatched_body', [
                    'guide' => $guideNumber,
                    'from'  => $fromName,
                    'to'    => $toName,
                    'count' => $transfers->count(),
                ]),
                type: 'info',
                icon: 'fa-solid fa-truck-fast',
                actionUrl: route('stock-transfers.show', $guideNumber),
            );

            return [
                'guide_number' => $guideNumber,
                'transfers'    => $transfers,
            ];
        });
    }

    /**
     * Confirma o recebimento de uma guia em trânsito na filial de destino.
     * Soma o stock no destino e notifica a filial de origem.
     */
    public function confirmReceipt(string $guideNumber, ?int $userId = null): int
    {
        return DB::transaction(function () use ($guideNumber, $userId): int {
            $userId ??= auth()->id();
            $tenantId = $this->resolveTenantId();

            $rows = StockTransfer::query()
                ->where('tenant_id', $tenantId)
                ->where('guide_number', $guideNumber)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                throw new \InvalidArgumentException('Guia de remessa não encontrada.');
            }

            $pending = $rows->where('status', 'pending');
            if ($pending->isEmpty()) {
                throw new \InvalidArgumentException('Esta guia já foi processada anteriormente.');
            }

            foreach ($pending as $transfer) {
                $product = Product::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->findOrFail($transfer->product_id);

                $this->incrementDestinationStock($tenantId, $product, (int) $transfer->to_branch_id, (float) $transfer->quantity);

                $transfer->update([
                    'status'      => 'completed',
                    'received_by' => $userId,
                    'received_at' => now(),
                ]);
            }

            $first = $pending->first();
            $fromBranch = Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($first->from_branch_id);
            $toBranch = Branch::withoutGlobalScopes()->where('tenant_id', $tenantId)->find($first->to_branch_id);

            $this->notifyBranchUsers(
                tenantId: $tenantId,
                branchId: (int) $first->from_branch_id,
                excludeUserId: null,
                title: __('stock_transfers.notif_received_title', ['guide' => $guideNumber]),
                message: __('stock_transfers.notif_received_body', [
                    'guide' => $guideNumber,
                    'from'  => $fromBranch?->name ?? "#{$first->from_branch_id}",
                    'to'    => $toBranch?->name ?? "#{$first->to_branch_id}",
                ]),
                type: 'success',
                icon: 'fa-solid fa-circle-check',
                actionUrl: route('stock-transfers.show', $guideNumber),
            );

            return $pending->count();
        });
    }

    /**
     * Cancela uma guia em trânsito, devolvendo o stock à filial de origem.
     */
    public function cancelGuide(string $guideNumber, ?string $reason = null, ?int $userId = null): int
    {
        return DB::transaction(function () use ($guideNumber, $reason, $userId): int {
            $userId ??= auth()->id();
            $tenantId = $this->resolveTenantId();

            $rows = StockTransfer::query()
                ->where('tenant_id', $tenantId)
                ->where('guide_number', $guideNumber)
                ->lockForUpdate()
                ->get();

            if ($rows->isEmpty()) {
                throw new \InvalidArgumentException('Guia de remessa não encontrada.');
            }

            $pending = $rows->where('status', 'pending');
            if ($pending->isEmpty()) {
                throw new \InvalidArgumentException('Apenas guias em trânsito podem ser canceladas.');
            }

            foreach ($pending as $transfer) {
                $product = Product::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->findOrFail($transfer->product_id);

                $this->incrementDestinationStock($tenantId, $product, (int) $transfer->from_branch_id, (float) $transfer->quantity);

                $transfer->update([
                    'status'              => 'cancelled',
                    'cancelled_by'        => $userId,
                    'cancelled_at'        => now(),
                    'cancellation_reason' => $reason,
                ]);
            }

            $first = $pending->first();
            $msg = __('stock_transfers.notif_cancelled_body', ['guide' => $guideNumber]);
            $title = __('stock_transfers.notif_cancelled_title', ['guide' => $guideNumber]);

            foreach (array_unique([(int) $first->from_branch_id, (int) $first->to_branch_id]) as $branchId) {
                $this->notifyBranchUsers(
                    tenantId: $tenantId,
                    branchId: $branchId,
                    excludeUserId: null,
                    title: $title,
                    message: $msg,
                    type: 'warning',
                    icon: 'fa-solid fa-ban',
                    actionUrl: route('stock-transfers.show', $guideNumber),
                );
            }

            return $pending->count();
        });
    }

    private function resolveTenantId(): int
    {
        $tenantId = current_tenant_id() ?? auth()->user()?->tenant_id;
        if (!$tenantId) {
            throw new \InvalidArgumentException('Não foi possível identificar a empresa desta transferência.');
        }

        return (int) $tenantId;
    }

    private function findActiveTransferableProduct(int $tenantId, int $productId): Product
    {
        return Product::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('type', ['product', 'physical'])
            ->where('is_active', true)
            ->findOrFail($productId);
    }

    /** @return Collection<int, Branch> */
    private function assertActiveTenantBranches(int $tenantId, int $fromBranchId, int $toBranchId): Collection
    {
        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereIn('id', [$fromBranchId, $toBranchId])
            ->get()
            ->keyBy('id');

        if ($branches->count() !== 2) {
            throw new \InvalidArgumentException('As filiais devem estar activas e pertencer à mesma empresa.');
        }

        return $branches;
    }

    private function decrementSourceStock(int $tenantId, Product $product, int $fromBranchId, float $quantity): void
    {
        $source = ProductBranch::where('tenant_id', $tenantId)
            ->where('product_id', $product->id)
            ->where('branch_id', $fromBranchId)
            ->lockForUpdate()
            ->first();

        if (!$source || (float) $source->stock_quantity < $quantity) {
            throw new InsufficientStockException(
                productName: $product->name,
                available: (float) ($source?->stock_quantity ?? 0),
                requested: $quantity,
            );
        }

        $source->decrement('stock_quantity', $quantity);
    }

    private function incrementDestinationStock(int $tenantId, Product $product, int $branchId, float $quantity): void
    {
        $dest = ProductBranch::where('tenant_id', $tenantId)
            ->where('product_id', $product->id)
            ->where('branch_id', $branchId)
            ->lockForUpdate()
            ->first();

        if (!$dest) {
            $dest = ProductBranch::create([
                'tenant_id'       => $tenantId,
                'product_id'      => $product->id,
                'branch_id'       => $branchId,
                'stock_quantity'  => 0,
                'min_stock_level' => $product->min_stock_level ?? 5,
            ]);
        }

        $dest->increment('stock_quantity', $quantity);
    }

    private function generateGuideNumber(int $tenantId): string
    {
        $year = now()->format('Y');
        $prefix = "GR-{$year}-";

        $last = StockTransfer::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('guide_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('guide_number');

        $nextSeq = 1;
        if (is_string($last) && str_starts_with($last, $prefix)) {
            $nextSeq = ((int) substr($last, strlen($prefix))) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function notifyBranchUsers(
        int $tenantId,
        int $branchId,
        ?int $excludeUserId,
        string $title,
        string $message,
        string $type,
        string $icon,
        string $actionUrl
    ): void {
        try {
            $users = User::withoutGlobalScopes()
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->where(function ($q) use ($branchId) {
                    $q->where('branch_id', $branchId)
                        ->orWhereNull('branch_id');
                })
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->pluck('id');

            foreach ($users as $targetUserId) {
                Notification::create([
                    'tenant_id'  => $tenantId,
                    'user_id'    => $targetUserId,
                    'title'      => $title,
                    'message'    => $message,
                    'type'       => $type,
                    'icon'       => $icon,
                    'read'       => false,
                    'action_url' => $actionUrl,
                ]);
            }
        } catch (\Throwable) {
            // Non-blocking: transfer state is already committed safely inside the transaction.
        }
    }
}
