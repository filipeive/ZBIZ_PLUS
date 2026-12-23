<?php

namespace App\Jobs;

use App\Models\Debt;
use App\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class UpdateOverdueDebtsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ?int $tenantId = null
    ) {
    }

    /**
     * Marks overdue debts for a single tenant in an idempotent, tenant-scoped query.
     */
    public static function markOverdueForTenant(int $tenantId): int
    {
        $today = now()->toDateString();

        return Debt::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['active', 'partially_paid'])
            ->where('remaining_amount', '>', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'overdue']);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->tenantId !== null) {
            $updated = self::markOverdueForTenant($this->tenantId);
            if ($updated > 0) {
                Log::info('UpdateOverdueDebtsJob: dívidas marcadas como vencidas.', [
                    'tenant_id' => $this->tenantId,
                    'updated'   => $updated,
                ]);
            }

            return;
        }

        $totalUpdated = 0;
        Tenant::query()
            ->whereIn('status', ['active', 'trial'])
            ->pluck('id')
            ->each(function (int $tenantId) use (&$totalUpdated): void {
                $totalUpdated += self::markOverdueForTenant($tenantId);
            });

        if ($totalUpdated > 0) {
            Log::info('UpdateOverdueDebtsJob: execução agendada concluída.', [
                'updated' => $totalUpdated,
            ]);
        }
    }
}
