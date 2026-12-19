<?php

namespace App\Console\Commands;

use App\Services\Financial\SaleLedgerBackfillService;
use Illuminate\Console\Command;

/**
 * Lança no razão as vendas sem recebimento registado.
 *
 * Workstream C5: cada venda é lançada numa conta do seu próprio tenant e filial; sem conta
 * aplicável a venda fica por lançar (erro em log e no resultado) e nenhuma conta é criada.
 * Idempotente: pode ser repetido sem duplicar lançamentos.
 */
class SyncMissingSaleTransactions extends Command
{
    protected $signature = 'finances:sync-missing-sales
        {--dry-run : Apenas mostrar o que seria feito, sem alterar dados}
        {--force : Executar sem pedir confirmação}
        {--tenant= : Limitar a um tenant (ID)}';

    protected $description = 'Sincroniza vendas que não têm transação financeira registada (vendas anteriores ao módulo financeiro)';

    public function handle(SaleLedgerBackfillService $backfill): int
    {
        $tenantOption = $this->option('tenant');
        if ($tenantOption !== null && !ctype_digit((string) $tenantOption)) {
            $this->error('O tenant deve ser um ID numérico.');

            return self::INVALID;
        }
        $tenantId = $tenantOption !== null ? (int) $tenantOption : null;

        $this->info('🔍 Procurando vendas sem transação financeira...');

        $missingSales = $backfill->missingSalesQuery($tenantId)->get();

        if ($missingSales->isEmpty()) {
            $this->info('✅ Todas as vendas já têm transação financeira registada. Nada a fazer.');

            return self::SUCCESS;
        }

        $this->warn("⚠️  Encontradas {$missingSales->count()} vendas sem transação financeira:");
        $this->newLine();

        $rows = [];
        $totalAmount = '0.00';
        foreach ($missingSales as $sale) {
            $account = $backfill->previewAccount($sale);
            $rows[] = [
                $sale->id,
                $sale->tenant_id ?? '—',
                $sale->branch_id ?? '—',
                $sale->payment_method,
                number_format((float) $sale->total_amount, 2) . ' MZN',
                optional($sale->sale_date)->format('d/m/Y') ?? 'N/A',
                $account ? "#{$account->id} {$account->name}" : 'SEM CONTA',
            ];
            $totalAmount = bcadd($totalAmount, (string) $sale->total_amount, 2);
        }

        $this->table(['ID', 'Tenant', 'Filial', 'Método', 'Total', 'Data', 'Conta de destino'], $rows);
        $this->info('💰 Total em falta: ' . number_format((float) $totalAmount, 2) . ' MZN');
        $this->newLine();

        if ($this->option('dry-run')) {
            $this->warn('🏁 Modo dry-run: nenhuma alteração foi feita.');

            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm('Deseja sincronizar estas vendas agora?')) {
            $this->info('Operação cancelada.');

            return self::SUCCESS;
        }

        $counts = [];
        $failures = 0;

        foreach ($missingSales as $sale) {
            try {
                $result = $backfill->syncSale($sale->id);
            } catch (\Throwable $e) {
                $result = 'error';
                report($e);
            }

            $counts[$result] = ($counts[$result] ?? 0) + 1;

            if (in_array($result, [SaleLedgerBackfillService::SYNCED, SaleLedgerBackfillService::ALREADY_SYNCED, SaleLedgerBackfillService::NOT_RECEIPT], true)) {
                $this->line("  ✅ Venda #{$sale->id} (tenant {$sale->tenant_id}): {$result}");
            } else {
                $failures++;
                $this->error("  ❌ Venda #{$sale->id} (tenant {$sale->tenant_id}): {$result}");
            }
        }

        $this->newLine();
        $summary = collect($counts)->map(fn ($n, $k) => "{$k}={$n}")->implode(', ');
        $this->info("🎯 Resultado: {$summary}.");

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }
}
