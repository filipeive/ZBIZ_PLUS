<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Tenant;
use App\Services\Financial\TenantFinancialAccountProvisioner;
use Illuminate\Console\Command;

/**
 * 2.4.7: provisiona as contas financeiras por omissão em instalações já existentes cujas
 * empresas/filiais ficaram sem contas (criadas pela consola do dono ou como filial nova).
 *
 * Por omissão é só leitura (lista o que falta). Só cria contas com --force. Nunca altera
 * contas existentes nem saldos. Criar contas em produção é uma alteração de dados: correr
 * com --force exige autorização.
 */
class EnsureFinancialAccounts extends Command
{
    protected $signature = 'finances:ensure-accounts {--tenant= : Limitar a um tenant (id ou slug)} {--force : Criar mesmo as contas em falta (senão só lista)}';

    protected $description = 'Garante as contas financeiras por omissão de cada empresa/filial (idempotente).';

    public function handle(TenantFinancialAccountProvisioner $provisioner): int
    {
        $force = (bool) $this->option('force');

        $tenants = Tenant::query()
            ->when($this->option('tenant'), function ($q, $value) {
                $q->where('id', $value)->orWhere('slug', $value);
            })
            ->orderBy('id')
            ->get();

        if ($tenants->isEmpty()) {
            $this->warn('Nenhuma empresa encontrada.');

            return self::SUCCESS;
        }

        $this->info($force ? 'A criar contas em falta...' : 'Pré-visualização (nada será escrito; use --force para criar):');

        $totalMissing = 0;
        $totalCreated = 0;

        foreach ($tenants as $tenant) {
            $branches = Branch::where('tenant_id', $tenant->id)->orderBy('id')->get();

            foreach ($branches as $branch) {
                $missing = $provisioner->missingSlugs($tenant->id, $branch->id);
                if ($missing === []) {
                    continue;
                }

                $totalMissing += count($missing);
                $this->line(sprintf(
                    '  empresa #%d (%s) / filial #%d (%s): em falta %s',
                    $tenant->id, $tenant->slug ?? $tenant->name, $branch->id, $branch->name, implode(', ', $missing)
                ));

                if ($force) {
                    $totalCreated += $provisioner->ensureDefaults($tenant, $branch);
                }
            }
        }

        if ($totalMissing === 0) {
            $this->info('Todas as empresas/filiais já têm as contas por omissão.');
        } elseif ($force) {
            $this->info("Contas criadas: {$totalCreated}.");
        } else {
            $this->warn("Contas em falta: {$totalMissing}. Corra novamente com --force para as criar.");
        }

        return self::SUCCESS;
    }
}
