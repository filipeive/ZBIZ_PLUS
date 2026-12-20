<?php

namespace App\Http\Resources\PublicApi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * C13 SEC-01: categoria visível sem sessão (sem tenant_id, branch_id nem datas internas).
 *
 * @mixin \App\Models\Category
 */
class PublicCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'color'       => $this->color,
            'icon'        => $this->icon,
        ];
    }
}
