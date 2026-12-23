<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Sale extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'cash_shift_id',
        'user_id',
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_nuit',
        'customer_address',
        'subtotal',
        'discount_amount',
        'discount_percentage',
        'discount_type',
        'discount_reason',
        'total_amount',
        'amount_paid',
        'change_amount',
        'tax_regime',
        'tax_rate',
        'tax_amount',
        'tax_exemption_reason',
        'prices_include_tax',
        'invoice_type',
        'invoice_number',
        'due_date',
        'quotation_id',
        'payment_method',
        'notes',
        'sale_date',
        'offline_id',
        'synced_at',
    ];

    protected $casts = [
        'subtotal'            => 'decimal:2',
        'discount_amount'     => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'total_amount'        => 'decimal:2',
        'amount_paid'         => 'decimal:2',
        'change_amount'       => 'decimal:2',
        'tax_rate'            => 'decimal:2',
        'tax_amount'          => 'decimal:2',
        'prices_include_tax'  => 'boolean',
        'due_date'            => 'date',
        'sale_date'           => 'datetime',
        'synced_at'           => 'datetime',
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function debt(): HasOne
    {
        return $this->hasOne(Debt::class, 'sale_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function getCustomerDisplayNameAttribute(): string
    {
        return $this->customer?->name ?? $this->customer_name ?? 'Cliente Avulso';
    }

    /**
     * Obter nome amigável e oficial da forma de pagamento
     */
    public function getFormattedPaymentMethodAttribute(): string
    {
        return match ($this->payment_method) {
            'cash'     => 'Dinheiro',
            'mpesa'    => 'M-Pesa',
            'emola'    => 'e-Mola',
            'card'     => 'Cartão / POS',
            'credit'   => 'Crédito (Fiado)',
            'transfer' => 'Transferência Bancária',
            'split'    => 'Pagamento Misto',
            default    => ucfirst($this->payment_method ?? 'Dinheiro'),
        };
    }

    /**
     * Obter valor pago pelo cliente (com fallback inteligente se não gravado)
     */
    public function getDisplayAmountPaidAttribute(): float
    {
        if ($this->amount_paid !== null && (float) $this->amount_paid > 0) {
            return (float) $this->amount_paid;
        }

        // Se for crédito (fiado), retorna entrada inicial se houver
        if ($this->payment_method === 'credit') {
            return (float) ($this->debt?->paid_amount ?? ($this->amount_paid ?? 0.00));
        }

        // Se for venda liquidada (Dinheiro, M-Pesa, etc.), o valor pago foi o total da venda
        return (float) $this->total_amount;
    }

    /**
     * Obter troco devolvido ao cliente
     */
    public function getDisplayChangeAmountAttribute(): float
    {
        if ($this->change_amount !== null) {
            return (float) $this->change_amount;
        }

        return 0.00;
    }

    /**
     * Calcular totais da venda com base nos seus itens.
     * Esta função deve ser a única fonte de verdade para os totais.
     */
    public function calculateTotals(): void
    {
        $items = $this->items()->get();

        // 1. Subtotal é sempre a soma dos preços originais dos itens
        $this->subtotal = $items->sum(function ($item) {
            return $item->getOriginalTotal(); // Usa o método do SaleItem
        });

        // 2. Desconto total é sempre a soma dos descontos dos itens
        $itemsDiscountTotal = (float) $items->sum('discount_amount');
        $this->discount_amount = min((float) $this->subtotal, $itemsDiscountTotal);

        // 3. Total final = subtotal - desconto total
        $this->total_amount = max(0, (float) $this->subtotal - (float) $this->discount_amount);
        
        // 4. Percentagem total
        if ($this->subtotal > 0) {
            $this->discount_percentage = ($this->discount_amount / $this->subtotal) * 100;
        } else {
            $this->discount_percentage = 0;
        }

        $this->save();
    }
    /**
     * Aplicar desconto geral à venda
     */
    public function applyGeneralDiscount(float $discountValue, string $discountType = 'fixed', string $reason = null): void
    {
        $items = $this->items()->get();
        $discountableItems = $items->filter(fn ($item) => (float) $item->getOriginalTotal() > 0)->values();
        $subtotal = (float) $discountableItems->sum(fn ($item) => $item->getOriginalTotal());
        $currentDiscountTotal = (float) $discountableItems->sum('discount_amount');
        $availableDiscount = max(0, $subtotal - $currentDiscountTotal);

        if ($discountableItems->isEmpty() || $subtotal <= 0 || $availableDiscount <= 0) {
            return;
        }

        $requestedDiscount = $discountType === 'percentage'
            ? ($subtotal * $discountValue) / 100
            : $discountValue;

        $generalDiscountAmount = min($availableDiscount, max(0, $requestedDiscount));

        if ($generalDiscountAmount <= 0) {
            return;
        }

        $remainingDiscount = round($generalDiscountAmount, 2);
        $lastItemId = $discountableItems->last()->id;

        foreach ($discountableItems as $item) {
            $itemOriginalTotal = (float) $item->getOriginalTotal();
            $currentItemDiscount = (float) $item->discount_amount;

            $allocatedDiscount = $item->id === $lastItemId
                ? $remainingDiscount
                : round($generalDiscountAmount * ($itemOriginalTotal / $subtotal), 2);

            $allocatedDiscount = min($allocatedDiscount, $itemOriginalTotal - $currentItemDiscount);
            $allocatedDiscount = max(0, $allocatedDiscount);
            $remainingDiscount = round($remainingDiscount - $allocatedDiscount, 2);

            $newItemDiscount = $currentItemDiscount + $allocatedDiscount;
            $newUnitPrice = $item->quantity > 0
                ? max(0, $item->original_unit_price - ($newItemDiscount / $item->quantity))
                : (float) $item->original_unit_price;

            $item->update([
                'discount_amount' => $newItemDiscount,
                'discount_percentage' => $itemOriginalTotal > 0 ? ($newItemDiscount / $itemOriginalTotal) * 100 : null,
                'discount_type' => $currentItemDiscount > 0 ? 'mixed' : 'general',
                'discount_reason' => $this->mergeDiscountReason($item->discount_reason, $reason),
                'unit_price' => $newUnitPrice,
                'total_price' => $newUnitPrice * $item->quantity,
            ]);
        }

        $this->discount_type = $discountType;
        $this->discount_reason = $reason;
        
        $this->calculateTotals();
    }

    private function mergeDiscountReason(?string $existingReason, ?string $generalReason): ?string
    {
        $generalLabel = $generalReason ?: 'Desconto geral';

        if (blank($existingReason)) {
            return $generalLabel;
        }

        if (Str::contains($existingReason, $generalLabel)) {
            return $existingReason;
        }

        return "{$existingReason} + {$generalLabel}";
    }

    /**
     * Obter margem de lucro real considerando descontos
     */
    public function getRealProfit(): float
    {
        $totalCost = $this->items->sum(function ($item) {
            return $item->product->purchase_price * $item->quantity;
        });

        return $this->total_amount - $totalCost;
    }

    /**
     * Obter margem de lucro percentual real
     */
    public function getRealProfitMargin(): float
    {
        $totalCost = $this->items->sum(function ($item) {
            return $item->product->purchase_price * $item->quantity;
        });

        if ($totalCost == 0) return 0;

        return (($this->total_amount - $totalCost) / $totalCost) * 100;
    }

    /**
     * Verificar se a venda teve desconto
     */
    public function hasDiscount(): bool
    {
        return $this->discount_amount > 0;
    }

    /**
     * Obter percentual total de desconto da venda
     */
    public function getTotalDiscountPercentage(): float
    {
        if ($this->subtotal == 0) return 0;
        return ($this->discount_amount / $this->subtotal) * 100;
    }

    /**
     * Obter o título formal do documento de faturação
     */
    public function getOfficialInvoiceTitleAttribute(): string
    {
        return match ($this->invoice_type) {
            'invoice', 'credit_invoice' => 'Factura Comercial',
            'proforma'                  => 'Factura Proforma',
            default                     => 'Factura-Recibo',
        };
    }

    /**
     * Gerar próximo número sequencial anual de faturação para o tenant.
     * Formatos: FR-YYYY/0001 (Factura-Recibo), FT-YYYY/0001 (Factura a Prazo), FP-YYYY/0001 (Proforma)
     */
    public static function generateNextInvoiceNumber(int $tenantId, string $type = 'cash_invoice'): string
    {
        $year = date('Y');
        $seriesCode = match ($type) {
            'invoice', 'credit_invoice' => 'FT',
            'proforma'                  => 'FP',
            default                     => 'FR',
        };

        $prefix = "{$seriesCode}-{$year}/";

        // Lock pessimista por tenant para serializar emissões concorrentes na mesma transação
        DB::table('tenants')->where('id', $tenantId)->lockForUpdate()->value('id');

        $lastSale = self::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderBy('id', 'desc')
            ->first();

        $nextSeq = 1;
        if ($lastSale && preg_match("/{$seriesCode}-{$year}\/(\d+)/", $lastSale->invoice_number, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
