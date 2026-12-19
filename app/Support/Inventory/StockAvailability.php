<?php

namespace App\Support\Inventory;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\ProductBranch;
use App\Models\Tenant;

/**
 * S9 (P4): uma saída de stock (venda, dívida, pedido, ajuste) não pode deixar o stock negativo,
 * salvo se a empresa o permitir (`settings.allow_negative_stock`) ou o servidor
 * (`INVENTORY_ALLOW_NEGATIVE_STOCK`). Serviços não têm stock físico.
 * As vendas registadas offline (já ocorridas) não passam por aqui: ver o canal pos_offline.
 */
final class StockAvailability
{
    /**
     * Verifica, com a linha bloqueada, se há stock para a saída.
     * Com $branchId e registo por filial, vale o stock da filial; caso contrário, o global.
     */
    public static function assertCanRemove(Product $product, int $quantity, ?int $branchId = null, bool $useBranchStock = false): void
    {
        if ($quantity <= 0 || !self::isPhysical($product) || self::negativeAllowed($product->tenant_id)) {
            return;
        }

        $available = null;
        if ($useBranchStock && $branchId) {
            $available = ProductBranch::withoutGlobalScopes()
                ->where('product_id', $product->id)
                ->where('branch_id', $branchId)
                ->lockForUpdate()
                ->value('stock_quantity');
        }
        if ($available === null) {
            $available = Product::withoutGlobalScopes()->whereKey($product->id)->lockForUpdate()->value('stock_quantity');
        }
        $available = (int) $available;

        if ($available < $quantity) {
            throw new InsufficientStockException((string) $product->name, $available, $quantity);
        }
    }

    public static function negativeAllowed(?int $tenantId): bool
    {
        if ((bool) config('inventory.allow_negative_stock', false)) {
            return true;
        }
        if (!$tenantId) {
            return false;
        }
        $settings = Tenant::withoutGlobalScopes()->whereKey($tenantId)->value('settings');
        $settings = is_array($settings) ? $settings : (json_decode((string) $settings, true) ?: []);

        return filter_var($settings['allow_negative_stock'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    private static function isPhysical(Product $product): bool
    {
        return in_array($product->type ?? 'product', ['product', 'physical'], true);
    }
}
