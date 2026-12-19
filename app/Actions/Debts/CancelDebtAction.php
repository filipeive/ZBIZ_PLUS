<?php

namespace App\Actions\Debts;

use App\Models\Debt;
use App\Models\DebtItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancelamento de dívida, partilhado pela web e pela API (C6.4).
 *
 * Mantém a regra que a web já aplicava (só dívidas activas ou parcialmente pagas; dívidas de
 * produtos devolvem o stock) e acrescenta lock: dois pedidos simultâneos não devolvem o
 * stock duas vezes. Os pagamentos já recebidos não são estornados (regra existente).
 */
class CancelDebtAction
{
    /**
     * @return string 'cancelled' | 'already_cancelled'
     */
    public function execute(Debt $debt, ?int $userId): string
    {
        return DB::transaction(function () use ($debt, $userId) {
            $locked = Debt::withoutGlobalScopes()->whereKey($debt->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'cancelled') {
                return 'already_cancelled';
            }
            if (! $locked->canBeCancelled()) {
                throw ValidationException::withMessages(['debt' => 'Esta dívida não pode ser cancelada.']);
            }

            if ($locked->isProductDebt()) {
                $items = DebtItem::where('debt_id', $locked->id)->with('product')->get();

                foreach ($items as $item) {
                    if ($item->product && $item->product->type === 'product') {
                        $item->product->increment('stock_quantity', $item->quantity);

                        StockMovement::withoutGlobalScopes()->create([
                            'tenant_id' => $locked->tenant_id,
                            'branch_id' => $locked->branch_id,
                            'product_id' => $item->product_id,
                            'user_id' => $userId,
                            'movement_type' => 'in',
                            'quantity' => $item->quantity,
                            'reason' => "Cancelamento dívida #$locked->id",
                            'reference_id' => $locked->id,
                            'movement_date' => now()->toDateString(),
                        ]);
                    }
                }
            }

            $locked->update(['status' => 'cancelled']);
            $debt->setRawAttributes($locked->getAttributes(), true);

            return 'cancelled';
        });
    }
}
