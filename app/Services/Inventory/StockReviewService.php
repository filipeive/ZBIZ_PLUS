<?php

namespace App\Services\Inventory;

use App\Models\Sale;
use App\Models\StockReview;
use App\Models\User;
use App\Models\UserActivity;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * C12-B: regularização de uma revisão de stock (pending_stock_review).
 * Nunca altera a venda, os itens nem os movimentos originais: acrescenta movimentos e o registo
 * da decisão (quem, quando, porquê). Idempotente: uma revisão regularizada não volta a sê-lo.
 */
class StockReviewService
{
    public function __construct(private readonly StockManagerService $stock) {}

    public function resolve(StockReview $review, string $resolution, string $reason, User $user, ?string $ip = null): StockReview
    {
        if (!array_key_exists($resolution, StockReview::RESOLUTIONS)) {
            throw new DomainException('Tipo de regularização inválido.');
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new DomainException('Indique o motivo da regularização (pelo menos 5 caracteres).');
        }

        return DB::transaction(function () use ($review, $resolution, $reason, $user, $ip): StockReview {
            $locked = StockReview::withoutGlobalScopes()->whereKey($review->id)
                ->where('tenant_id', $review->tenant_id)->lockForUpdate()->firstOrFail();
            if (!$locked->isPending()) {
                throw new DomainException('Esta revisão de stock já foi regularizada.');
            }

            $in = $out = null;
            if ($resolution === StockReview::RESOLUTION_MISSING_ENTRY && $locked->shortfall_quantity > 0) {
                $in = $this->stock->adjustStock(
                    $locked->product_id, $locked->shortfall_quantity, 'in', $locked->branch_id, $user->id,
                    mb_substr("Regularização da revisão de stock #{$locked->id} (venda #{$locked->sale_id}): {$reason}", 0, 255),
                    $locked->sale_id
                );
                $out = $this->stock->adjustStock(
                    $locked->product_id, $locked->shortfall_quantity, 'out', $locked->branch_id, $user->id,
                    "Venda POS #{$locked->sale_id} (regularização da revisão #{$locked->id})",
                    $locked->sale_id, true
                );
            }

            $locked->forceFill([
                'status'                     => StockReview::STATUS_RESOLVED,
                'resolution'                 => $resolution,
                'resolution_reason'          => $reason,
                'resolved_by'                => $user->id,
                'resolved_at'                => now(),
                'resolution_in_movement_id'  => $in?->id,
                'resolution_out_movement_id' => $out?->id,
            ])->save();

            if ($locked->sale_id && !StockReview::withoutGlobalScopes()->where('sale_id', $locked->sale_id)->where('status', StockReview::STATUS_PENDING)->exists()) {
                Sale::withoutGlobalScopes()->whereKey($locked->sale_id)->update(['stock_review_status' => StockReview::SALE_RESOLVED]);
            }

            UserActivity::create([
                'tenant_id'   => $locked->tenant_id,
                'user_id'     => $user->id,
                'action'      => 'stock_review_resolved',
                'model_type'  => StockReview::class,
                'model_id'    => $locked->id,
                'description' => mb_substr("Revisão de stock #{$locked->id} (venda #{$locked->sale_id}, falta {$locked->shortfall_quantity}) regularizada: {$resolution}. Motivo: {$reason}", 0, 1000),
                'ip_address'  => $ip,
            ]);

            return $locked;
        });
    }
}
