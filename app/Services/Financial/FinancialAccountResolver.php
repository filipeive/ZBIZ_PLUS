<?php

namespace App\Services\Financial;

use App\Models\FinancialAccount;
use Illuminate\Support\Facades\Log;

/**
 * Resolve a conta financeira de destino de um recebimento (Workstream C5).
 *
 * Regras, sempre com tenant explícito e sem depender do contexto HTTP (funciona igual
 * na consola, em filas e em modo suporte):
 *  1. Conta activa do tenant com o slug do meio de pagamento, na filial da operação.
 *  2. Conta activa do tenant com esse slug, ao nível do tenant (sem filial).
 *  3. Recurso: qualquer conta activa do tenant na filial da operação ou ao nível do tenant
 *     (comportamento anterior, mantido; fica registado em log).
 *
 * Nunca devolve contas de outro tenant nem de outra filial, e nunca cria contas.
 * Sem conta: devolve null e regista um erro; quem chama decide como falhar.
 */
class FinancialAccountResolver
{
    public const NON_RECEIPT_METHODS = ['credit', 'debt_settlement'];

    public function slugForPaymentMethod(?string $paymentMethod): ?string
    {
        if (in_array($paymentMethod, self::NON_RECEIPT_METHODS, true)) {
            return null;
        }

        return in_array($paymentMethod, ['mpesa', 'emola'], true) ? 'carteira-movel' : 'caixa-principal';
    }

    public function resolve(int $tenantId, ?int $branchId, ?string $paymentMethod, array $logContext = [], bool $log = true): ?FinancialAccount
    {
        $slug = $this->slugForPaymentMethod($paymentMethod);
        if ($slug === null) {
            return null;
        }

        $active = fn () => FinancialAccount::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('id');

        if ($branchId) {
            $account = $active()->where('slug', $slug)->where('branch_id', $branchId)->first();
            if ($account) {
                return $account;
            }
        }

        $account = $active()->where('slug', $slug)->whereNull('branch_id')->first();
        if ($account) {
            return $account;
        }

        $account = $active()
            ->where(function ($query) use ($branchId) {
                $query->whereNull('branch_id');
                if ($branchId) {
                    $query->orWhere('branch_id', $branchId);
                }
            })
            ->first();

        $context = array_merge([
            'tenant_id'      => $tenantId,
            'branch_id'      => $branchId,
            'payment_method' => $paymentMethod,
            'slug'           => $slug,
        ], $logContext);

        if (!$log) {
            return $account;
        }

        if ($account) {
            Log::warning('Conta financeira por omissão não encontrada; usada outra conta activa do mesmo tenant.', $context + [
                'financial_account_id' => $account->id,
            ]);

            return $account;
        }

        Log::error('Sem conta financeira activa para o recebimento: lançamento não efectuado.', $context);

        return null;
    }

    /**
     * Garante que a conta pertence ao tenant do lançamento (defesa contra lançamentos entre empresas).
     */
    public static function assertSameTenant(FinancialAccount $account, ?int $tenantId): void
    {
        if ($tenantId === null || (int) $account->tenant_id !== (int) $tenantId) {
            throw new \DomainException(
                "Lançamento recusado: a conta financeira #{$account->id} não pertence ao tenant da operação."
            );
        }
    }
}
