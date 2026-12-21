<?php
namespace App\Models;

use App\Traits\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToTenant;
    use SoftDeletes; 

    protected $dates = ['deleted_at']; 

    protected $fillable = [
        'tenant_id',
        'category_id',
        'supplier_id',
        'linked_product_id',
        'barcode',
        'sku',
        'name',
        'icon',
        'image_path',
        'description',
        'type',
        'purchase_price',
        'selling_price',
        'promotional_price',
        'is_on_promotion',
        'promotion_discount_percent',
        'promotion_ends_at',
        'stock_quantity',
        'min_stock_level',
        'unit',
        'is_active',
        'is_tax_exempt',
        'tax_rate',
        'deleted_at',
        'original_name',
    ];

    protected $casts = [
        // 2.3: stock passou a decimal(12,3) para suportar quantidades fraccionadas.
        'stock_quantity'              => 'decimal:3',
        'min_stock_level'             => 'decimal:3',
        'purchase_price'              => 'decimal:2',
        'selling_price'               => 'decimal:2',
        'promotional_price'           => 'decimal:2',
        'is_on_promotion'             => 'boolean',
        'promotion_discount_percent'  => 'decimal:2',
        'promotion_ends_at'           => 'datetime',
        'is_active'                   => 'boolean',
        'is_tax_exempt'               => 'boolean',
        'tax_rate'                    => 'decimal:2',
    ];

    /**
     * Verifica se o produto está atualmente com promoção ativa.
     */
    public function isOnPromotion(): bool
    {
        if (!$this->is_on_promotion) {
            return false;
        }

        if ($this->promotion_ends_at && $this->promotion_ends_at->isPast()) {
            return false;
        }

        return ($this->promotional_price !== null && $this->promotional_price < $this->selling_price)
            || ($this->promotion_discount_percent !== null && $this->promotion_discount_percent > 0);
    }

    /**
     * Retorna o preço de venda efetivo (com promoção se ativa).
     */
    public function getEffectivePriceAttribute(): float
    {
        if ($this->isOnPromotion()) {
            if ($this->promotional_price !== null && $this->promotional_price > 0) {
                return (float)$this->promotional_price;
            }
            if ($this->promotion_discount_percent !== null && $this->promotion_discount_percent > 0) {
                $discount = (float)$this->selling_price * ((float)$this->promotion_discount_percent / 100);
                return max(0, (float)$this->selling_price - $discount);
            }
        }
        return (float)$this->selling_price;
    }

    /**
     * Retorna o valor do desconto unitário automático em MT.
     */
    public function getAutomaticUnitDiscountAttribute(): float
    {
        return max(0, (float)$this->selling_price - (float)$this->effective_price);
    }

    /**
     * Retorna a percentagem do desconto promocional.
     */
    public function getAutomaticDiscountPercentAttribute(): float
    {
        if ((float)$this->selling_price <= 0 || !$this->isOnPromotion()) {
            return 0;
        }
        return round(($this->automatic_unit_discount / (float)$this->selling_price) * 100, 1);
    }

    
    
    public function batches(): HasMany
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function insumos(): HasMany
    {
        return $this->hasMany(ProductInsumo::class, 'parent_product_id');
    }
    public function productBranches(): HasMany
    {
        return $this->hasMany(ProductBranch::class);
    }

    public function getStockForBranch(?int $branchId = null): float
    {
        $branchId ??= current_branch_id();
        if ($branchId) {
            $pb = $this->productBranches()->where('branch_id', $branchId)->first();
            return $pb ? (float) $pb->stock_quantity : 0.0;
        }
        return (float) $this->stock_quantity;
    }
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function linkedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'linked_product_id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isPhysical(): bool
    {
        return in_array($this->type, ['product', 'physical']);
    }

    /**
     * URL pública da imagem do produto (se existir).
     */
    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://') || str_starts_with($this->image_path, 'data:')) {
            return $this->image_path;
        }
        return asset('storage/' . ltrim($this->image_path, '/'));
    }

    /**
     * Classe FontAwesome do ícone do produto (com fallback inteligente).
     */
    public function getDisplayIconAttribute(): string
    {
        if (!empty($this->icon)) {
            return str_contains($this->icon, 'fa-') && !str_contains($this->icon, ' ')
                ? 'fa-solid ' . $this->icon
                : $this->icon;
        }

        if ($this->type === 'service') {
            return 'fa-solid fa-screwdriver-wrench';
        }

        return 'fa-solid fa-box';
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->min_stock_level;
    }

    /**
     * Update stock, potentially delegating to a linked product.
     */
    public function updateStock(float $quantity, string $type = 'out', ?int $userId = null, string $reason = 'Ajuste', ?int $referenceId = null): void
    {
        // Se este produto tem um produto vinculado, o stock é reduzido do vinculado.
        if ($this->linked_product_id) {
            $targetProduct = $this->linkedProduct;
            if ($targetProduct) {
                $targetProduct->updateStock($quantity, $type, $userId, "$reason (via {$this->name})", $referenceId);
                return;
            }
        }

        if (! $this->isPhysical()) {
            return;
        }

        // 2.2: este caminho (vendas, cotações, pedidos, API) mexia SÓ no stock global e nunca
        // em `product_branches`, pelo que o stock por filial divergia a cada movimento. Passa a
        // manter o global E a linha de filial de forma consistente, mantendo intactas as
        // garantias C12 do stock global: redução atómica condicional (segura entre pedidos
        // concorrentes), `withoutGlobalScopes`, e a mesma `InsufficientStockException`. A
        // semântica 2.1 mantém-se: uma filial sem linha herda o global, e a primeira operação
        // cria a linha a partir do global de ANTES do movimento (sem dupla baixa). Tudo numa
        // transacção, para que uma falha na filial não deixe o global já alterado.
        $branchId = current_branch_id() ?? auth()->user()?->branch_id ?? $this->branch_id;
        $tenantId = $this->tenant_id ?? current_tenant_id() ?? auth()->user()?->tenant_id;

        \Illuminate\Support\Facades\DB::transaction(function () use ($quantity, $type, $userId, $reason, $referenceId, $branchId, $tenantId) {
            // Stock global de ANTES do ajuste (semente da linha de filial nova).
            $globalBefore = (float) (self::withoutGlobalScopes()->whereKey($this->id)->value('stock_quantity') ?? $this->stock_quantity);

            // --- Stock global (inalterado face à versão provada em C12) ---
            if ($type === 'out') {
                \App\Support\Inventory\StockAvailability::removeFromProduct($this, $quantity);
            } else {
                self::withoutGlobalScopes()->whereKey($this->id)->increment('stock_quantity', $quantity);
                $this->stock_quantity = $globalBefore + $quantity;
                $this->syncOriginalAttribute('stock_quantity');
            }

            // --- Linha de filial (2.2) ---
            if ($branchId) {
                $pb = \App\Models\ProductBranch::withoutGlobalScopes()
                    ->where('product_id', $this->id)
                    ->where('branch_id', $branchId)
                    ->first();

                if (! $pb) {
                    $pb = \App\Models\ProductBranch::withoutGlobalScopes()->create([
                        'tenant_id'       => $tenantId,
                        'product_id'      => $this->id,
                        'branch_id'       => $branchId,
                        'stock_quantity'  => $globalBefore,
                        'min_stock_level' => $this->min_stock_level ?? 5,
                    ]);
                }

                if ($type === 'out') {
                    \App\Support\Inventory\StockAvailability::removeFromBranch($pb, $this, $quantity);
                } else {
                    \App\Models\ProductBranch::withoutGlobalScopes()->whereKey($pb->getKey())->increment('stock_quantity', $quantity);
                }
            }

            // --- Movimento de stock (uma vez, só após o sucesso da baixa/entrada) ---
            StockMovement::create([
                'tenant_id'     => $tenantId,
                'branch_id'     => $branchId,
                'product_id'    => $this->id,
                'user_id'       => $userId ?? auth()->id(),
                'movement_type' => $type,
                'quantity'      => $quantity,
                'reason'        => $reason,
                'reference_id'  => $referenceId,
                'movement_date' => now()->toDateString(),
            ]);
        });
    }
    // Accessor para exibir o nome com marcação de exclusão
    public function getNameAttribute($value)
    {
        if ($this->is_deleted) {
            return $value . ' 🚫 (EXCLUÍDO)';
        }
        return $value;
    }
       // Mutator para salvar o nome original ao excluir
    public function markAsDeleted()
    {
        if (!$this->is_deleted) {
            $this->original_name = $this->name;
            $this->name = $this->name . ' (EXCLUÍDO)';
            $this->is_deleted = true;
            $this->deleted_at = now();
            $this->is_active = false;
            $this->save();
        }
    }
}
