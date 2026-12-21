<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * C12-B: divergência de stock de uma venda offline (pending_stock_review).
 * A venda e os movimentos originais nunca são alterados; a regularização acrescenta registos.
 */
class StockReview extends Model
{
    use BelongsToTenant;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RESOLVED = 'resolved';

    /** Existia stock que não estava registado: entrada + saída em falta (stock líquido inalterado). */
    public const RESOLUTION_MISSING_ENTRY = 'register_missing_entry';
    /** Divergência aceite sem movimento de stock (ex.: acerto por contagem física). */
    public const RESOLUTION_ACCEPT = 'accept_divergence';

    public const RESOLUTIONS = [
        self::RESOLUTION_MISSING_ENTRY => 'Registar a entrada em falta (existia stock não registado)',
        self::RESOLUTION_ACCEPT        => 'Aceitar a divergência sem movimento de stock',
    ];

    /** Estados em sales.stock_review_status. */
    public const SALE_PENDING = 'pending';
    public const SALE_RESOLVED = 'resolved';

    protected $fillable = [
        'tenant_id', 'branch_id', 'sale_id', 'sale_item_id', 'product_id', 'sold_product_id', 'offline_id',
        'channel', 'user_id', 'quantity_sold', 'quantity_deducted', 'shortfall_quantity',
        'batch_shortfall_quantity', 'available_at_sync',
    ];

    protected $casts = [
        'quantity_sold' => 'decimal:3',
        'quantity_deducted' => 'decimal:3',
        'shortfall_quantity' => 'decimal:3',
        'batch_shortfall_quantity' => 'decimal:3',
        'available_at_sync' => 'decimal:3',
        'resolved_at' => 'datetime',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function soldProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'sold_product_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
