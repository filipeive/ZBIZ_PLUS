<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registo de alteração de preço ou desconto numa venda: quem, onde, valores e motivo.
 */
class SaleAdjustmentAudit extends Model
{
    use BelongsToTenant;

    public const TYPE_PRICE_OVERRIDE = 'price_override';
    public const TYPE_LINE_DISCOUNT = 'line_discount';
    public const TYPE_SALE_DISCOUNT = 'sale_discount';

    protected $fillable = [
        'tenant_id', 'branch_id', 'sale_id', 'sale_item_id', 'source_type', 'source_id',
        'product_id', 'user_id',
        'type', 'channel', 'quantity', 'authorized_value', 'applied_value', 'amount', 'reason',
    ];

    // Alvos genéricos para source_type (cotação, encomenda, dívida); as vendas usam sale_id.
    public const SOURCE_QUOTATION = 'quotation';
    public const SOURCE_ORDER = 'order';
    public const SOURCE_DEBT = 'debt';

    protected $casts = [
        'quantity' => 'decimal:3',
        'authorized_value' => 'decimal:2',
        'applied_value' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
