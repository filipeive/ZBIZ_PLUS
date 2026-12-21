<?php

namespace App\Services\Financial;

use App\Models\Branch;
use App\Models\FinancialAccount;
use App\Models\Tenant;

/**
 * 2.4.7: provisionamento idempotente das contas financeiras por omissão de um tenant/filial.
 *
 * Antes, a consola do dono e a criação de filiais não criavam contas, pelo que (desde o C5)
 * uma venda nessas empresas ou filiais não encontrava conta e o recebimento não era lançado
 * no razão (ficava um erro no log). Este serviço cria as contas em falta sem nunca alterar
 * contas existentes nem saldos.
 */
class TenantFinancialAccountProvisioner
{
    /** slug => [name, type, sort_order] */
    private const DEFAULTS = [
        'caixa-principal' => ['Caixa Principal', 'cash', 1],
        'carteira-movel'  => ['Carteira Móvel M-Pesa / e-Mola', 'mobile_money', 2],
    ];

    /**
     * Garante as contas por omissão do par (tenant, filial). Idempotente: `firstOrCreate` por
     * `(tenant_id, branch_id, slug)`, saldo 0, sem tocar em contas já existentes.
     *
     * @return int Quantas contas foram criadas.
     */
    public function ensureDefaults(Tenant $tenant, Branch $branch): int
    {
        $created = 0;

        foreach ($this->missingSlugs($tenant->id, $branch->id) as $slug) {
            [$name, $type, $sortOrder] = self::DEFAULTS[$slug];

            FinancialAccount::withoutGlobalScopes()->create([
                'tenant_id'       => $tenant->id,
                'branch_id'       => $branch->id,
                'name'            => $name,
                'slug'            => $slug,
                'type'            => $type,
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_active'       => true,
                'sort_order'      => $sortOrder,
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Slugs das contas por omissão que ainda não existem para o par (tenant, filial).
     *
     * @return list<string>
     */
    public function missingSlugs(int $tenantId, int $branchId): array
    {
        $present = FinancialAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->whereIn('slug', array_keys(self::DEFAULTS))
            ->pluck('slug')
            ->all();

        return array_values(array_diff(array_keys(self::DEFAULTS), $present));
    }
}
