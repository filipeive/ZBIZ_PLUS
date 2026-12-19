<?php

namespace App\Services\Financial;

use App\Models\FinancialTransaction;
use App\Models\Sale;
use App\Services\FinancialService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Lançamento de vendas que não têm recebimento no razão (comando finances:sync-missing-sales).
 *
 * Workstream C5:
 *  - cada venda é tratada no seu próprio tenant e filial, sem depender de contexto HTTP;
 *  - a conta é resolvida por FinancialAccountResolver (nunca de outra empresa, nunca criada);
 *  - cada venda numa transacção própria, com lock e nova verificação dentro da transacção,
 *    pelo que repetir o comando (ou correr dois em paralelo) não duplica lançamentos;
 *  - uma falha numa venda não afecta as outras; vendas sem conta ficam por lançar e em log.
 */
class SaleLedgerBackfillService
{
    public const SYNCED = 'synced';
    public const ALREADY_SYNCED = 'already_synced';
    public const NO_ACCOUNT = 'no_account';
    public const NOT_RECEIPT = 'not_receipt';
    public const NO_TENANT = 'no_tenant';
    public const NOT_FOUND = 'not_found';

    public function __construct(
        protected FinancialService $financialService,
        protected FinancialAccountResolver $resolver
    ) {}

    /** Vendas com meio de recebimento e sem lançamento activo. */
    public function missingSalesQuery(?int $tenantId = null): Builder
    {
        return Sale::withoutGlobalScopes()
            ->whereNotNull('payment_method')
            ->whereNotIn('payment_method', FinancialAccountResolver::NON_RECEIPT_METHODS)
            ->when($tenantId !== null, fn (Builder $query) => $query->where('tenant_id', $tenantId))
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('financial_transactions')
                    ->where('financial_transactions.reference_type', Sale::class)
                    ->whereColumn('financial_transactions.reference_id', 'sales.id')
                    ->where('financial_transactions.status', '!=', 'reversed')
                    ->whereNull('financial_transactions.deleted_at');
            })
            ->orderBy('id');
    }

    /** Conta que seria usada (para pré-visualização), sem efeitos. */
    public function previewAccount(Sale $sale): ?\App\Models\FinancialAccount
    {
        if (!$sale->tenant_id) {
            return null;
        }

        return $this->resolver->resolve(
            (int) $sale->tenant_id,
            $sale->branch_id ? (int) $sale->branch_id : null,
            $sale->payment_method,
            ['sale_id' => $sale->id],
            false
        );
    }

    /**
     * Lança uma venda, se ainda não estiver lançada. Atómico e idempotente.
     */
    public function syncSale(int $saleId): string
    {
        return DB::transaction(function () use ($saleId): string {
            /** @var Sale|null $sale */
            $sale = Sale::withoutGlobalScopes()->whereKey($saleId)->lockForUpdate()->first();

            if (!$sale) {
                return self::NOT_FOUND;
            }

            if (!$sale->tenant_id) {
                Log::error('Venda sem tenant: lançamento financeiro não efectuado.', ['sale_id' => $sale->id]);

                return self::NO_TENANT;
            }

            if ($sale->payment_method === null
                || in_array($sale->payment_method, FinancialAccountResolver::NON_RECEIPT_METHODS, true)) {
                return self::NOT_RECEIPT;
            }

            if ($this->hasActiveTransaction($sale)) {
                return self::ALREADY_SYNCED;
            }

            $transaction = $this->financialService->syncSaleTransaction($sale);

            return $transaction ? self::SYNCED : self::NO_ACCOUNT;
        });
    }

    protected function hasActiveTransaction(Sale $sale): bool
    {
        return FinancialTransaction::withoutGlobalScopes()
            ->where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)
            ->where('status', '!=', 'reversed')
            ->whereNull('deleted_at')
            ->exists();
    }
}
