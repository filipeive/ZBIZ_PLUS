<?php

namespace App\Services\Sales;

use Illuminate\Validation\ValidationException;

/**
 * Integridade do pagamento de uma venda (Workstream C3).
 *
 * O total é sempre calculado no servidor; o valor pago vem do operador e é validado aqui:
 *  - pago a pronto (numerário, cartão, M-Pesa, e-Mola, transferência, misto): o valor pago
 *    não pode ser inferior ao total (antes era elevado em silêncio até ao total);
 *    o troco é a diferença;
 *  - a crédito (fiado): a entrada vai de 0 ao total; acima do total é recusada
 *    (antes era limitada em silêncio);
 *  - nunca negativo. Aritmética decimal (bcmath).
 *
 * Nota: as vendas M-Pesa/e-Mola não têm confirmação do operador de pagamento (a integração
 * com o gateway existe só para subscrições); o recebimento é declarado pelo operador
 * autenticado e fica associado ao seu utilizador.
 */
class SalePaymentService
{
    /**
     * @return array{amount_paid: string, change_amount: string}
     *
     * @throws ValidationException
     */
    public function settle(string $paymentMethod, mixed $total, mixed $amountPaid, string $field = 'amount_paid'): array
    {
        $total = SalePricingService::money($total);
        $paid = SalePricingService::money($amountPaid);

        if (SalePricingService::compare($paid, '0') < 0) {
            throw ValidationException::withMessages([$field => 'O valor pago não pode ser negativo.']);
        }

        if ($paymentMethod === 'credit') {
            if (SalePricingService::compare($paid, $total) > 0) {
                throw ValidationException::withMessages([
                    $field => "Numa venda a crédito, a entrada ({$paid} MT) não pode exceder o total da venda ({$total} MT).",
                ]);
            }

            return ['amount_paid' => $paid, 'change_amount' => '0.00'];
        }

        if (SalePricingService::compare($paid, $total) < 0) {
            throw ValidationException::withMessages([
                $field => "Pagamento insuficiente: o total da venda é {$total} MT e foi indicado {$paid} MT.",
            ]);
        }

        return ['amount_paid' => $paid, 'change_amount' => SalePricingService::sub($paid, $total)];
    }
}
