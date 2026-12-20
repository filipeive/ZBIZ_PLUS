<?php

namespace App\Http\Resources\PublicApi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * C13 SEC-01: dados da empresa visíveis sem sessão. Telefone, e-mail, morada, NUIT, licença e
 * definições ficam de fora: não são necessários para identificar a loja e não houve consentimento.
 *
 * @mixin \App\Models\Tenant
 */
class PublicBusinessResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'name'          => $this->name,
            'slug'          => $this->slug,
            'business_type' => $this->business_type,
            'currency'      => $this->currency,
        ];
    }
}
