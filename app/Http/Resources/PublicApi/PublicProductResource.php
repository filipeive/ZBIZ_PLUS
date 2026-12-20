<?php

namespace App\Http\Resources\PublicApi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * C13 SEC-01: produto visível sem sessão. Lista fechada de campos: o preço de custo, o stock,
 * o stock mínimo, o fornecedor, os códigos internos (SKU/código de barras), o produto ligado,
 * o nome original, os impostos e o tenant_id nunca saem. A categoria aninhada usa a mesma regra.
 *
 * @mixin \App\Models\Product
 */
class PublicProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'                         => $this->id,
            'name'                       => $this->name,
            'description'                => $this->description,
            'type'                       => $this->type,
            'unit'                       => $this->unit,
            'selling_price'              => $this->selling_price,
            'promotional_price'          => $this->promotional_price,
            'is_on_promotion'            => $this->is_on_promotion,
            'promotion_discount_percent' => $this->promotion_discount_percent,
            'promotion_ends_at'          => $this->promotion_ends_at?->toIso8601String(),
            'image_url'                  => $this->image_url,
            'category'                   => $this->whenLoaded('category', fn () => $this->category
                ? new PublicCategoryResource($this->category)
                : null),
        ];
    }
}
